<?php

namespace App\Http\Controllers;

use App\Enums\JenisPelaksanaan;
use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Http\Requests\Undangan\StoreUndanganMandiriRequest;
use App\Http\Requests\Undangan\StoreUndanganRequest;
use App\Http\Requests\Undangan\UpdateUndanganRequest;
use App\Jobs\KirimNotifikasiWa;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengelolaan agenda undangan & pembentukan daftar peserta (PRD Modul 4.3).
 *
 * Undangan mandiri berdiri sendiri (tanpa surat masuk). Agenda untuk surat
 * masuk kategori 'undangan' tetap tersedia lewat alur lengkapi.
 * Pengelola surat meneruskan undangan ke Kadis; Kadis tujuan memilih peserta.
 */
class UndanganController extends Controller
{
    public function createLegacy(?SuratMasuk $suratMasuk = null): View|RedirectResponse
    {
        return $suratMasuk ? $this->create($suratMasuk) : redirect()->route('undangan.create-mandiri');
    }

    public function showLegacy(Request $request, ?Undangan $undangan = null): View|RedirectResponse
    {
        $undangan ??= Undangan::latest()->first();

        return $undangan ? $this->show($undangan) : redirect('/'.$request->segment(1).'/undangan');
    }

    public function editLegacy(Request $request, ?Undangan $undangan = null): View|RedirectResponse
    {
        $undangan ??= Undangan::latest()->first();

        return $undangan ? $this->edit($undangan) : redirect('/'.$request->segment(1).'/undangan');
    }

    /**
     * Daftar agenda undangan yang sudah dibuat.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', $request->query('cari', '')));

        $undangans = Undangan::query()
            ->with(['suratMasuk', 'pesertas.user'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(fn ($sub) => $sub->where('nama_acara', 'like', "%$q%")
                    ->orWhere('tempat_acara', 'like', "%$q%"));
            })
            ->latest('tanggal_pelaksanaan')
            ->paginate(10)
            ->withQueryString();

        $prefix = $request->user()?->viewPrefix() ?? 'admin';
        $view = $request->is('arsiparis/*') ? 'arsiparis.undangan' : (view()->exists("{$prefix}.undangan") ? "{$prefix}.undangan" : (view()->exists('admin.undangan') ? 'admin.undangan' : 'undangan.index'));

        return view($view, compact('undangans'));
    }

    /**
     * Form mandiri pembuatan undangan: detail agenda dan Kadis tujuan.
     */
    public function createMandiri(Request $request): View
    {
        $prefix = $request->user()?->viewPrefix() ?? 'admin';
        $view = $request->is('arsiparis/*') ? 'arsiparis.undangan-create-mandiri' : (view()->exists("{$prefix}.undangan-create-mandiri") ? "{$prefix}.undangan-create-mandiri" : 'admin.undangan-create-mandiri');

        return view($view, [
            'jenisOptions' => JenisPelaksanaan::cases(),
            'kadisOptions' => $this->kadisTujuan(),
        ]);
    }

    /**
     * Halaman pemilihan surat masuk kategori undangan yang belum memiliki agenda.
     */
    public function pilihSurat(Request $request): View
    {
        $suratMasuks = SuratMasuk::query()
            ->where('kategori', KategoriSurat::Undangan)
            ->doesntHave('undangan')
            ->latest('tanggal_diterima')
            ->paginate(10);

        return view('undangan.pilih-surat', compact('suratMasuks'));
    }

    /**
     * Simpan undangan mandiri: hanya Undangan + peserta, tanpa SuratMasuk.
     */
    public function storeMandiri(StoreUndanganMandiriRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $undanganFields = ['nama_acara', 'tanggal_pelaksanaan', 'waktu_mulai', 'tempat_acara', 'jenis_pelaksanaan', 'nama_platform', 'link_acara', 'meeting_id', 'passcode', 'diteruskan_ke'];
        $undanganData = array_intersect_key($data, array_flip($undanganFields));
        $undanganData['surat_masuk_id'] = null;

        if (($undanganData['jenis_pelaksanaan'] ?? '') === 'offline') {
            $undanganData['nama_platform'] = null;
            $undanganData['link_acara'] = null;
            $undanganData['meeting_id'] = null;
            $undanganData['passcode'] = null;
        }

        $peserta = DB::transaction(function () use ($undanganData) {
            $undangan = Undangan::create($undanganData);

            return $undangan->pesertas()->create([
                'user_id' => $undangan->diteruskan_ke,
                'status_kehadiran' => 'menunggu_konfirmasi',
            ]);
        });

        KirimNotifikasiWa::undanganBaru($peserta)->kirim();

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/undangan')->with('status', 'Undangan berhasil disimpan.');
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/undangan')->with('status', 'Undangan berhasil disimpan.');
        }

        return redirect()->route('undangan.index')->with('status', 'Undangan berhasil disimpan.');
    }

    /**
     * Detail agenda undangan, termasuk daftar peserta & status konfirmasi mereka.
     */
    public function show(Undangan $undangan): View
    {
        $undangan->load(['suratMasuk', 'pesertas.user']);

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $view = request()->is('arsiparis/*') ? 'arsiparis.undangan-detail' : (view()->exists("{$prefix}.undangan-detail") ? "{$prefix}.undangan-detail" : (view()->exists('admin.undangan-detail') ? 'admin.undangan-detail' : 'undangan.show'));

        return view($view, compact('undangan'));
    }

    /**
     * Form pembuatan agenda undangan untuk surat masuk tertentu.
     */
    public function create(SuratMasuk $suratMasuk): View|RedirectResponse
    {
        if ($suratMasuk->kategori !== KategoriSurat::Undangan) {
            $redirect = request()->is('arsiparis/*') ? '/arsiparis/undangan' : (request()->is('admin/*') ? '/admin/undangan' : route('surat-masuk.show', $suratMasuk));

            return redirect($redirect)->with('error', 'Hanya surat dengan kategori undangan yang dapat dibuatkan agenda.');
        }

        if ($suratMasuk->undangan()->exists()) {
            $redirect = request()->is('arsiparis/*') ? '/arsiparis/undangan' : (request()->is('admin/*') ? '/admin/undangan' : route('surat-masuk.show', $suratMasuk));

            return redirect($redirect)->with('error', 'Agenda undangan untuk surat ini sudah ada.');
        }

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $view = request()->is('arsiparis/*') ? 'arsiparis.undangan-tambah' : (view()->exists("{$prefix}.undangan-tambah") ? "{$prefix}.undangan-tambah" : (view()->exists('admin.undangan-tambah') ? 'admin.undangan-tambah' : 'undangan.create'));

        return view($view, [
            'suratMasuk' => $suratMasuk,
            'jenisOptions' => JenisPelaksanaan::cases(),
            'kadisOptions' => $this->kadisTujuan(),
        ]);
    }

    /**
     * Simpan agenda undangan + buat baris peserta (UndanganPeserta) awal
     * dengan status default 'menunggu_konfirmasi'.
     */
    public function store(StoreUndanganRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        if ($suratMasuk->kategori !== KategoriSurat::Undangan) {
            $redirect = $request->is('arsiparis/*') ? '/arsiparis/undangan' : ($request->is('admin/*') ? '/admin/undangan' : route('surat-masuk.show', $suratMasuk));

            return redirect($redirect)->with('error', 'Hanya surat dengan kategori undangan yang dapat dibuatkan agenda.');
        }

        if ($suratMasuk->undangan()->exists()) {
            $redirect = $request->is('arsiparis/*') ? '/arsiparis/undangan' : ($request->is('admin/*') ? '/admin/undangan' : route('surat-masuk.show', $suratMasuk));

            return redirect($redirect)->with('error', 'Agenda undangan untuk surat ini sudah ada.');
        }

        $data = $request->validated();
        if (($data['jenis_pelaksanaan'] ?? '') === 'offline') {
            $data['nama_platform'] = null;
            $data['link_acara'] = null;
            $data['meeting_id'] = null;
            $data['passcode'] = null;
        }

        $data['surat_masuk_id'] = $suratMasuk->id;

        $peserta = DB::transaction(function () use ($suratMasuk, $data) {
            $suratMasuk = SuratMasuk::whereKey($suratMasuk->id)->lockForUpdate()->firstOrFail();
            if ($suratMasuk->kategori !== KategoriSurat::Undangan) {
                throw ValidationException::withMessages(['nama_acara' => 'Hanya surat dengan kategori undangan yang dapat dibuatkan agenda.']);
            }
            if ($suratMasuk->undangan()->exists()) {
                throw ValidationException::withMessages(['nama_acara' => 'Agenda undangan untuk surat ini sudah ada.']);
            }
            $undangan = Undangan::create($data);

            return $undangan->pesertas()->create([
                'user_id' => $undangan->diteruskan_ke,
                'status_kehadiran' => 'menunggu_konfirmasi',
            ]);
        });

        KirimNotifikasiWa::undanganBaru($peserta)->kirim();

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/undangan')->with('status', 'Agenda undangan berhasil disimpan.');
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/undangan')->with('status', 'Agenda undangan berhasil disimpan.');
        }

        return redirect()->route('surat-masuk.show', $suratMasuk)->with('status', 'Agenda undangan berhasil disimpan.');
    }

    /** Route lama mengirim ID surat di body, bukan lewat model binding URL. */
    public function storeLegacy(StoreUndanganRequest $request): RedirectResponse
    {
        $data = $request->validate([
            'surat_masuk_id' => ['required', 'integer', 'exists:surat_masuks,id'],
        ]);

        return $this->store($request, SuratMasuk::findOrFail($data['surat_masuk_id']));
    }

    /**
     * Form edit detail agenda; peserta hanya ditampilkan beserta konfirmasinya.
     */
    public function edit(Undangan $undangan): View
    {
        $undangan->load('suratMasuk', 'pesertas.user', 'diteruskanKe');

        return view('undangan.edit', [
            'undangan' => $undangan,
            'jenisOptions' => JenisPelaksanaan::cases(),
        ]);
    }

    /**
     * Perbarui detail agenda tanpa mengubah peserta maupun tujuan.
     */
    public function update(UpdateUndanganRequest $request, Undangan $undangan): RedirectResponse
    {
        $data = $request->validated();
        if (($data['jenis_pelaksanaan'] ?? '') === 'offline') {
            $data['nama_platform'] = null;
            $data['link_acara'] = null;
            $data['meeting_id'] = null;
            $data['passcode'] = null;
        }

        $undangan->update($data);

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/undangan')->with('status', 'Agenda undangan berhasil diperbarui.');
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/undangan')->with('status', 'Agenda undangan berhasil diperbarui.');
        }

        $redirect = $undangan->surat_masuk_id
            ? redirect()->route('surat-masuk.show', $undangan->surat_masuk_id)
            : redirect()->route('undangan.index');

        return $redirect->with('status', 'Agenda undangan berhasil diperbarui.');
    }

    /**
     * Hapus agenda undangan beserta relasi pesertanya (cascade via FK).
     */
    public function destroy(Undangan $undangan): RedirectResponse
    {
        $suratMasukId = $undangan->surat_masuk_id;
        $undangan->delete();

        if (request()->is('arsiparis/*')) {
            return redirect('/arsiparis/undangan')->with('status', 'Agenda undangan berhasil dihapus.');
        }
        if (request()->is('admin/*')) {
            return redirect('/admin/undangan')->with('status', 'Agenda undangan berhasil dihapus.');
        }

        $redirect = $suratMasukId
            ? redirect()->route('surat-masuk.show', $suratMasukId)
            : redirect()->route('undangan.index');

        return $redirect->with('status', 'Agenda undangan berhasil dihapus.');
    }

    /**
     * Kepala Dinas aktif, termasuk akun Plt/Plh, yang dapat menerima undangan.
     */
    private function kadisTujuan()
    {
        return User::query()
            ->where('role', Role::KepalaDinas->value)
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get();
    }
}
