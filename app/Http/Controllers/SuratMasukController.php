<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Http\Requests\SuratMasuk\StoreSuratMasukRequest;
use App\Http\Requests\SuratMasuk\UpdateSuratMasukRequest;
use App\Jobs\KirimNotifikasiWa;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\PenyimpananBerkas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuratMasukController extends Controller
{
    /** Detail lewat URL lama; tanpa ID memakai surat terbaru. */
    public function showLegacy(Request $request, ?SuratMasuk $suratMasuk = null): View|RedirectResponse
    {
        $suratMasuk ??= SuratMasuk::latest()->first();

        return $suratMasuk ? $this->show($suratMasuk) : redirect('/'.$request->segment(1).'/surat-masuk');
    }

    public function editLegacy(Request $request, ?SuratMasuk $suratMasuk = null): View|RedirectResponse
    {
        $suratMasuk ??= SuratMasuk::latest()->first();

        return $suratMasuk ? $this->edit($suratMasuk) : redirect('/'.$request->segment(1).'/surat-masuk');
    }

    public function disposisiLegacy(Request $request, ?SuratMasuk $suratMasuk = null): View|RedirectResponse
    {
        $suratMasuk ??= SuratMasuk::latest()->first();

        return $suratMasuk
            ? app(DisposisiController::class)->tree($suratMasuk)
            : redirect('/'.$request->segment(1).'/surat-masuk');
    }

    /**
     * Daftar surat masuk + pencarian (nomor asal, asal instansi, perihal)
     * dan filter (status, rentang tanggal).
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $suratMasuks = SuratMasuk::query()
            ->with('dicatatOleh', 'diteruskanKe')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nomor_surat_asal', 'like', "%$q%")
                        ->orWhere('asal_instansi', 'like', "%$q%")
                        ->orWhere('perihal', 'like', "%$q%");
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($dari, fn ($query) => $query->whereDate('tanggal_diterima', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal_diterima', '<=', $sampai))
            ->latest('tanggal_diterima')
            ->paginate(10)
            ->appends($request->except(['kategori', 'page']));

        $viewName = $request->user()->viewPrefix().'.surat-masuk';

        return view($viewName, compact('suratMasuks', 'q', 'status', 'dari', 'sampai'));
    }

    /**
     * Form input surat masuk baru.
     */
    public function create(): View
    {
        $kepalaDinas = User::query()
            ->where('role', Role::KepalaDinas->value)
            ->where('status', StatusUser::Aktif->value)
            ->orderBy('name')
            ->get();

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $viewName = request()->is('arsiparis/*') ? 'arsiparis.surat-masuk-create' : (view()->exists("{$prefix}.surat-masuk-tambah") ? "{$prefix}.surat-masuk-tambah" : (view()->exists("{$prefix}.surat-masuk-create") ? "{$prefix}.surat-masuk-create" : 'admin.surat-masuk-tambah'));

        return view($viewName, compact('kepalaDinas'));
    }

    /**
     * Simpan surat masuk baru.
     */
    public function store(StoreSuratMasukRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['file_scan', 'file_surat', 'dokumen_lama']);
        $data['dicatat_oleh'] = $request->user()->id;

        $suratMasuk = app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $data) {
            if ($file = $request->file('file_scan') ?? $request->file('file_surat')) {
                $data['file_scan'] = $berkas->simpan($file, 'surat-masuk', 'file_scan');
            }

            return SuratMasuk::create($data);
        });

        if ($suratMasuk->diteruskan_ke) {
            KirimNotifikasiWa::suratMasukBaru($suratMasuk)->kirim();
        }

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/surat-masuk')->with('status', 'Surat masuk berhasil dicatat.');
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/surat-masuk')->with('status', 'Surat masuk berhasil dicatat.');
        }

        return redirect()->route('surat-masuk.index')->with('status', 'Surat masuk berhasil dicatat.');
    }

    /**
     * Detail surat masuk beserta riwayat disposisi & undangan (bila ada).
     */
    public function show(SuratMasuk $suratMasuk): View
    {
        $suratMasuk->load('dicatatOleh', 'diteruskanKe', 'undangan.pesertas.user', 'disposisiAwal');

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $viewName = request()->is('arsiparis/*') ? 'arsiparis.surat-masuk-detail' : (view()->exists("{$prefix}.surat-masuk-detail") ? "{$prefix}.surat-masuk-detail" : 'admin.surat-masuk-detail');

        return view($viewName, compact('suratMasuk'));
    }

    /**
     * Form edit metadata / file surat masuk.
     */
    public function edit(SuratMasuk $suratMasuk): View
    {
        $kepalaDinas = User::query()
            ->where('role', Role::KepalaDinas->value)
            ->where('status', StatusUser::Aktif->value)
            ->orderBy('name')
            ->get();

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $viewName = request()->is('arsiparis/*') ? 'arsiparis.surat-masuk-edit' : (view()->exists("{$prefix}.surat-masuk-edit") ? "{$prefix}.surat-masuk-edit" : 'admin.surat-masuk-edit');

        return view($viewName, compact('suratMasuk', 'kepalaDinas'));
    }

    /**
     * Perbarui surat masuk.
     */
    public function update(UpdateSuratMasukRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $data = $request->safe()->except(['file_scan', 'file_surat', 'dokumen_lama']);
        $suratMasuk = app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $suratMasuk, $data) {
            $suratMasuk = SuratMasuk::whereKey($suratMasuk->id)->lockForUpdate()->firstOrFail();
            if ($file = $request->file('file_scan') ?? $request->file('file_surat')) {
                $data['file_scan'] = $berkas->ganti($suratMasuk->file_scan, $file, 'surat-masuk', 'file_scan');
            }

            return $suratMasuk->update($data) ? $suratMasuk : false;
        });

        if ($suratMasuk->wasChanged('diteruskan_ke') && $suratMasuk->diteruskan_ke) {
            KirimNotifikasiWa::suratMasukBaru($suratMasuk)->kirim();
        }

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/surat-masuk')->with('status', 'Surat masuk berhasil diperbarui.');
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/surat-masuk')->with('status', 'Surat masuk berhasil diperbarui.');
        }

        return redirect()->route('surat-masuk.show', $suratMasuk)->with('status', 'Surat masuk berhasil diperbarui.');
    }

    /**
     * Hapus surat masuk beserta file fisiknya.
     */
    public function destroy(SuratMasuk $suratMasuk): RedirectResponse
    {
        $hasil = app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($suratMasuk) {
            $suratMasuk = SuratMasuk::whereKey($suratMasuk->id)->lockForUpdate()->firstOrFail();
            if ($suratMasuk->disposisis()->exists() || $suratMasuk->undangan()->exists()) {
                $redirect = request()->is('arsiparis/*') ? '/arsiparis/surat-masuk' : (request()->is('admin/*') ? '/admin/surat-masuk' : route('surat-masuk.index'));

                return redirect($redirect)->with('error', 'Surat masuk tidak dapat dihapus karena sudah memiliki riwayat disposisi atau agenda undangan.');
            }
            $berkas->hapusSetelahSimpan($suratMasuk->file_scan);

            return $suratMasuk->delete();
        });

        if ($hasil instanceof RedirectResponse) {
            return $hasil;
        }

        if (request()->is('arsiparis/*')) {
            return redirect('/arsiparis/surat-masuk')->with('status', 'Surat masuk berhasil dihapus.');
        }
        if (request()->is('admin/*')) {
            return redirect('/admin/surat-masuk')->with('status', 'Surat masuk berhasil dihapus.');
        }

        return redirect()->route('surat-masuk.index')->with('status', 'Surat masuk berhasil dihapus.');
    }
}
