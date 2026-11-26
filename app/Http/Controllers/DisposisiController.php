<?php

namespace App\Http\Controllers;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Enums\StatusKehadiran;
use App\Enums\StatusSurat;
use App\Http\Requests\Disposisi\StoreDisposisiAwalRequest;
use App\Http\Requests\Disposisi\TeruskanDisposisiRequest;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Alur disposisi berjenjang (PRD Modul 4.5).
 *
 * Rantai: Kadis (disposisi awal) -> Sekretaris -> Kabid/Kasubbag -> Jafung/Staf.
 * Setiap langkah memilih satu penerima aktif pada jenjang berikutnya.
 *
 * Otorisasi halus ditegakkan lewat policy (SuratMasukPolicy, DisposisiPolicy)
 * pada middleware route & Form Request, bukan di dalam method ini.
 */
class DisposisiController extends Controller
{
    /** Resolusi data URL lama tetap melewati policy pada action utama. */
    public function createLegacy(Request $request, ?SuratMasuk $suratMasuk = null): View
    {
        $suratMasuk ??= SuratMasuk::where('diteruskan_ke', $request->user()->id)
            ->whereDoesntHave('disposisiAwal')->latest('tanggal_diterima')->first();
        abort_unless($suratMasuk, 404, 'Tidak ada surat masuk yang memerlukan disposisi awal.');

        return $this->create($request, $suratMasuk);
    }

    public function storeLegacy(Request $request): RedirectResponse
    {
        $suratMasuk = $request->filled('surat_masuk_id')
            ? SuratMasuk::find($request->input('surat_masuk_id'))
            : SuratMasuk::where('diteruskan_ke', $request->user()->id)
                ->whereDoesntHave('disposisiAwal')->latest('tanggal_diterima')->first();
        abort_unless($suratMasuk, 404, 'Data surat masuk tidak ditemukan.');
        $request->route()->setParameter('suratMasuk', $suratMasuk);

        return $this->store(app(StoreDisposisiAwalRequest::class), $suratMasuk);
    }

    public function teruskanLegacy(Request $request, ?Disposisi $disposisi = null): View
    {
        $disposisi ??= Disposisi::where('kepada_user_id', $request->user()->id)
            ->where('status', '!=', StatusDisposisi::Selesai)->latest('tanggal_disposisi')->first();
        abort_unless($disposisi, 404, 'Tidak ada tugas disposisi untuk diteruskan.');

        return $this->teruskanForm($request, $disposisi);
    }

    public function treeLegacy(Request $request, ?SuratMasuk $suratMasuk = null): View
    {
        $user = $request->user();
        if (! $suratMasuk) {
            $query = SuratMasuk::query();
            if (! $user->hasRole(Role::Admin) && ! $user->hasRole(Role::Arsiparis)) {
                $query->where(fn ($q) => $q->where('diteruskan_ke', $user->id)
                    ->orWhereHas('disposisis', fn ($node) => $node->where('dari_user_id', $user->id)
                        ->orWhere('kepada_user_id', $user->id)));
            }
            $suratMasuk = $query->latest('tanggal_diterima')->first();
        }
        abort_unless($suratMasuk, 404, 'Data disposisi tidak ditemukan.');

        return $this->tree($suratMasuk);
    }

    public function teruskanUndanganLegacy(Request $request, ?Undangan $undangan = null): View
    {
        $undangan ??= Undangan::with('suratMasuk')->latest('tanggal_pelaksanaan')->first();
        abort_unless($undangan?->suratMasuk, 404, 'Data undangan tidak ditemukan.');
        $node = $undangan->suratMasuk->disposisis()
            ->where('kepada_user_id', $request->user()->id)
            ->where('status', '!=', StatusDisposisi::Selesai)->latest('tanggal_disposisi')->first();
        abort_unless($node, 403, 'Anda tidak memegang lembar disposisi aktif untuk undangan ini.');

        return $this->teruskanForm($request, $node);
    }

    /**
     * "Kotak masuk" disposisi milik user yang login.
     * Isinya bergantung peran:
     *   - Kadis: daftar surat yang diteruskan Arsiparis & belum dibuatkan disposisi awal.
     *   - Semua peran: daftar disposisi yang ditujukan ke saya (tugas saya).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Surat yang menunggu disposisi awal (hanya relevan untuk Kadis tujuan).
        $perluDisposisiAwal = SuratMasuk::query()
            ->where('diteruskan_ke', $user->id)
            ->whereDoesntHave('disposisiAwal')
            ->latest('tanggal_diterima')
            ->get();

        // Disposisi yang ditujukan ke saya (perlu diteruskan / ditindaklanjuti).
        $tugasSaya = Disposisi::query()
            ->where('kepada_user_id', $user->id)
            ->with(['suratMasuk', 'dariUser', 'instruksis', 'laporan.files'])
            ->latest('tanggal_disposisi')
            ->get();

        // Riwayat instruksi/disposisi yang pernah saya keluarkan
        // (Solusi UX agar pengirim, terutama Kadis, tidak kehilangan akses melihat tree disposisi)
        $riwayatDisposisi = Disposisi::query()
            ->where('dari_user_id', $user->id)
            ->whereColumn('dari_user_id', '!=', 'kepada_user_id')
            ->with(['suratMasuk', 'kepadaUser'])
            ->latest('tanggal_disposisi')
            ->get();

        $prefix = $user->viewPrefix();
        $viewName = match ($prefix) {
            'staf' => view()->exists('staf.tugas') ? 'staf.tugas' : 'disposisi.index',
            default => view()->exists("{$prefix}.disposisi") ? "{$prefix}.disposisi" : (view()->exists('kadis.disposisi') && $user->hasRole(Role::KepalaDinas) ? 'kadis.disposisi' : 'disposisi.index'),
        };

        return view($viewName, compact('perluDisposisiAwal', 'tugasSaya', 'riwayatDisposisi'));
    }

    /**
     * Tampilkan pohon disposisi lengkap untuk sebuah surat.
     * Akses dijaga policy 'lihatDisposisi' (middleware route).
     */
    public function tree(SuratMasuk $suratMasuk): View
    {
        Gate::authorize('lihatDisposisi', $suratMasuk);

        $suratMasuk->load([
            'dicatatOleh',
            'diteruskanKe',
            // Node akar + seluruh subtree beserta data tampilannya.
            'disposisiAkar.dariUser',
            'disposisiAkar.kepadaUser',
            'disposisiAkar.instruksis',
            'disposisiAkar.laporan.files',
            'disposisiAkar.laporan.dilaporkanOleh',
            'disposisiAkar.childrenRecursive',
        ]);

        return view('disposisi.tree', compact('suratMasuk'));
    }

    /**
     * Form pembuatan disposisi awal oleh Kadis.
     * Akses dijaga policy 'buatDisposisiAwal' (middleware route).
     */
    public function create(Request $request, SuratMasuk $suratMasuk): View
    {
        Gate::authorize('buatDisposisiAwal', $suratMasuk);

        $suratMasuk->load('diteruskanKe');
        $prefix = $request->user()->viewPrefix();
        $viewName = "{$prefix}.disposisi-buat";
        if (! view()->exists($viewName)) {
            $viewName = 'kadis.disposisi-buat';
        }

        return view($viewName, [
            'suratMasuk' => $suratMasuk,
            'instruksis' => $this->instruksiAktif(),
            'tujuanOptions' => $this->pegawaiBawahan($request->user()),
            'sifatOptions' => SifatSurat::cases(),
        ]);
    }

    /**
     * Simpan disposisi awal: buat satu node akar untuk penerima yang dipilih,
     * tetapkan sifat surat, dan tandai surat mulai diproses.
     *
     * Setelah transaksi selesai, kirim satu WA ke penerima (PRD Modul 4.7 trigger b).
     */
    public function store(StoreDisposisiAwalRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        Gate::authorize('buatDisposisiAwal', $suratMasuk);

        $data = $request->validated();

        $disposisi = DB::transaction(function () use ($request, $suratMasuk, $data) {
            $suratMasuk = SuratMasuk::whereKey($suratMasuk->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('buatDisposisiAwal', $suratMasuk);
            $disposisi = $suratMasuk->disposisis()->create([
                'parent_id' => null, // node akar (disposisi awal Kadis)
                'dari_user_id' => $request->user()->id,
                'kepada_user_id' => $data['kepada_user_id'],
                'catatan_arahan' => $data['catatan_arahan'] ?? null,
                'wajib_dihadiri' => $request->user()->role === Role::KepalaDinas && $data['wajib_dihadiri'],
                'instruksi_lainnya' => $data['instruksi_lainnya'] ?? null,
                'status' => StatusDisposisi::Diteruskan,
                'tanggal_disposisi' => now(),
            ]);

            $disposisi->instruksis()->attach($data['instruksi'] ?? []);

            $undangan = $suratMasuk->undangan;
            // Agenda lama tetap mengikuti disposisi; agenda baru dikelola hanya oleh Kadis tujuan.
            if ($undangan && $undangan->diteruskan_ke === null) {
                UndanganPeserta::firstOrCreate(
                    [
                        'undangan_id' => $undangan->id,
                        'user_id' => $data['kepada_user_id'],
                    ],
                    [
                        'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi,
                    ]
                );
            }

            // Kadis menetapkan sifat surat & surat resmi masuk tahap "proses".
            $suratMasuk->update([
                'sifat_surat' => $data['sifat_surat'],
                'status' => StatusSurat::Proses,
            ]);

            return $disposisi;
        });

        if (! $disposisi->ditanganiLangsung()) {
            KirimNotifikasiWa::disposisiBaru($disposisi)->kirim();
        }

        return redirect()
            ->route('surat-masuk.disposisi', $suratMasuk)
            ->with('status', 'Disposisi awal berhasil dibuat dan diteruskan.');
    }

    /**
     * Form penerusan (sub-disposisi) dari sebuah node.
     * Akses dijaga policy 'teruskan' (middleware route).
     */
    public function teruskanForm(Request $request, Disposisi $disposisi): View
    {
        Gate::authorize('teruskan', $disposisi);

        $disposisi->load(['suratMasuk', 'dariUser', 'kepadaUser', 'instruksis']);

        // Kumpulkan user yang sudah pernah diteruskan dari node ini (untuk disable di UI).
        $sudahDiteruskan = Disposisi::where('parent_id', $disposisi->id)
            ->pluck('kepada_user_id')
            ->all();

        $prefix = $request->user()->viewPrefix();
        $viewName = "{$prefix}.disposisi-teruskan";
        if (! view()->exists($viewName)) {
            $viewName = 'sekre.disposisi-teruskan';
        }

        $defaultInstruksiIds = [];
        if ($disposisi->suratMasuk?->undangan || $disposisi->suratMasuk?->kategori === KategoriSurat::Undangan || $request->has('undangan')) {
            $hadiri = Instruksi::where('nama_instruksi', 'Hadiri/Wakili')->first();
            if ($hadiri) {
                $defaultInstruksiIds[] = $hadiri->id;
            }
        }

        return view($viewName, [
            'disposisi' => $disposisi,
            'suratMasuk' => $disposisi->suratMasuk,
            'instruksis' => $this->instruksiAktif(),
            'tujuanOptions' => $this->pegawaiBawahan($request->user()),
            'sudahDiteruskan' => $sudahDiteruskan,
            'sifatOptions' => SifatSurat::cases(),
            'defaultInstruksiIds' => $defaultInstruksiIds,
        ]);
    }

    /**
     * Simpan penerusan: buat satu node anak untuk penerima yang dipilih &
     * tandai node induk sudah ditindaklanjuti.
     * Sesudah transaksi selesai, kirim satu WA ke penerima node anak (PRD Modul 4.7 trigger b).
     */
    public function teruskan(TeruskanDisposisiRequest $request, Disposisi $disposisi): RedirectResponse
    {
        Gate::authorize('teruskan', $disposisi);

        $data = $request->validated();

        $anak = DB::transaction(function () use ($request, $disposisi, $data) {
            // Semua penulisan pohon memakai urutan lock surat -> node yang sama.
            $suratMasuk = SuratMasuk::whereKey($disposisi->surat_masuk_id)->lockForUpdate()->firstOrFail();
            $disposisi = Disposisi::whereKey($disposisi->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('teruskan', $disposisi);
            if ($disposisi->children()->where('kepada_user_id', $data['kepada_user_id'])->exists()) {
                throw ValidationException::withMessages(['kepada_user_id' => 'Anda sudah pernah meneruskan disposisi ini ke pegawai tersebut.']);
            }
            $anak = $disposisi->children()->create([
                'surat_masuk_id' => $disposisi->surat_masuk_id,
                'dari_user_id' => $request->user()->id,
                'kepada_user_id' => $data['kepada_user_id'],
                'catatan_arahan' => $data['catatan_arahan'] ?? null,
                'wajib_dihadiri' => $request->user()->role === Role::KepalaDinas && $data['wajib_dihadiri'],
                'instruksi_lainnya' => $data['instruksi_lainnya'] ?? null,
                'status' => StatusDisposisi::Diteruskan,
                'tanggal_disposisi' => now(),
            ]);

            $anak->instruksis()->attach($data['instruksi'] ?? []);

            $undangan = $suratMasuk->undangan;
            // Agenda baru tidak menambah peserta lewat penerusan disposisi.
            if ($undangan && $undangan->diteruskan_ke === null) {
                UndanganPeserta::firstOrCreate(
                    [
                        'undangan_id' => $undangan->id,
                        'user_id' => $data['kepada_user_id'],
                    ],
                    [
                        'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi,
                    ]
                );
            }

            // Node induk yang baru pertama kali diteruskan -> ditindaklanjuti.
            // (Percabangan: penerusan berikutnya tidak mengubah status lagi.)
            if ($disposisi->status === StatusDisposisi::Diteruskan) {
                $disposisi->update(['status' => StatusDisposisi::Ditindaklanjuti]);
            }

            // Percabangan tambahan berarti ada tugas aktif lagi pada surat ini.
            $suratMasuk->update(['status' => StatusSurat::Proses]);

            return $anak;
        });

        KirimNotifikasiWa::disposisiBaru($anak)->kirim();

        return redirect()
            ->route('surat-masuk.disposisi', $disposisi->surat_masuk_id)
            ->with('status', 'Disposisi berhasil diteruskan.');
    }

    /**
     * Pegawai bawahan sesuai jenjang rantai disposisi.
     *
     * Menggunakan scope bawahanDisposisi dan rantai Role::teruskanKe(). Jika tidak ada bawahan pada
     * jenjang berikutnya, mengembalikan koleksi kosong (tidak fallback ke semua pegawai).
     */
    public function pegawaiBawahan(User $user)
    {
        $pegawai = User::query()
            ->bawahanDisposisi($user)
            ->orderBy('name')
            ->get();

        if ($pegawai->isEmpty() && $user->role !== Role::KepalaDinas) {
            // Pesan ditampilkan di view agar user tahu mengapa daftar kosong.
            session()->flash('warning', 'Tidak ada pegawai di jenjang berikutnya. Hubungi Admin untuk mendaftarkan pegawai.');
        }

        return $pegawai;
    }

    /** Daftar instruksi yang masih aktif untuk checklist. */
    public function instruksiAktif()
    {
        return Instruksi::query()
            ->where('aktif', true)
            ->orderBy('nama_instruksi')
            ->get();
    }
}
