<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Http\Requests\Laporan\StoreLaporanRequest;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\PenyimpananBerkas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Laporan hasil pelaksanaan disposisi (PRD Modul 4.6).
 *
 * Penerima sebuah node disposisi mengisi uraian hasil + berkas bukti.
 * Begitu laporan tersimpan, node itu otomatis berstatus Selesai.
 * Otorisasi halus ("penerima node & belum selesai") ditegakkan lewat
 * DisposisiPolicy::lapor ?" via middleware route (create) & Form Request (store).
 */
class LaporanController extends Controller
{
    public function createLegacy(Request $request, ?Disposisi $disposisi = null): View|RedirectResponse
    {
        $disposisi ??= $this->tugasAktif($request->user());
        abort_unless($disposisi, 404, 'Tidak ada tugas disposisi yang perlu dilaporkan.');

        return $this->create($disposisi);
    }

    public function storeLegacy(Request $request): RedirectResponse
    {
        $disposisi = $request->filled('disposisi_id')
            ? Disposisi::find($request->input('disposisi_id'))
            : $this->tugasAktif($request->user());
        abort_unless($disposisi, 404, 'Data tugas disposisi tidak ditemukan.');
        $request->route()->setParameter('disposisi', $disposisi);

        return $this->store(app(StoreLaporanRequest::class), $disposisi);
    }

    private function tugasAktif(User $user): ?Disposisi
    {
        return Disposisi::where('kepada_user_id', $user->id)
            ->where('status', '!=', StatusDisposisi::Selesai)
            ->where(function ($query) use ($user) {
                $query->whereDoesntHave('children');
                if ($user->role === Role::Sekretaris) {
                    $query->orWhere('wajib_dihadiri', true);
                }
            })
            ->latest('tanggal_disposisi')->first();
    }

    /**
     * Form pengisian laporan hasil untuk sebuah node disposisi.
     * Akses dijaga policy 'lapor' (middleware route).
     */
    public function create(Disposisi $disposisi): View|RedirectResponse
    {
        Gate::authorize('lapor', $disposisi);

        if ($gagal = $this->cegahLaporanGanda($disposisi)) {
            return $gagal;
        }

        $disposisi->load(['suratMasuk', 'dariUser', 'instruksis']);

        $suratMasuk = $disposisi->suratMasuk;

        return view('laporan.create', compact('disposisi', 'suratMasuk'));
    }

    /**
     * Simpan laporan hasil: buat laporan + lampiran, lalu tandai node Selesai.
     * Semua dalam satu transaksi agar konsisten.
     */
    public function store(StoreLaporanRequest $request, Disposisi $disposisi): RedirectResponse
    {
        Gate::authorize('lapor', $disposisi);

        if ($gagal = $this->cegahLaporanGanda($disposisi)) {
            return $gagal;
        }

        $data = $request->validated();

        app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $disposisi, $data) {
            $suratMasuk = SuratMasuk::whereKey($disposisi->surat_masuk_id)->lockForUpdate()->firstOrFail();
            $disposisi = Disposisi::whereKey($disposisi->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('lapor', $disposisi);
            if ($disposisi->laporan()->exists()) {
                throw ValidationException::withMessages(['uraian_hasil' => 'Laporan untuk disposisi ini sudah pernah diisi.']);
            }
            $laporan = $disposisi->laporan()->create([
                'uraian_hasil' => $data['uraian_hasil'],
                'dilaporkan_oleh' => $request->user()->id,
            ]);

            $files = $request->file('lampiran')
                ?? $request->file('files')
                ?? $request->file('file_laporan')
                ?? $request->file('file')
                ?? [];

            if (! is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $index => $file) {
                if ($file && $file->isValid()) {
                    $laporan->files()->create([
                        'file_path' => $berkas->simpan($file, 'laporan-disposisi', 'lampiran.'.$index),
                        'keterangan' => $file->getClientOriginalName(),
                    ]);
                }
            }

            // PENTING: Ubah status disposisi INI menjadi selesai dulu
            $disposisi->update(['status' => StatusDisposisi::Selesai]);

            // Cek apakah SEMUA disposisi ujung sudah selesai
            $semuaUjungSelesai = Disposisi::where('surat_masuk_id', $disposisi->surat_masuk_id)
                ->whereDoesntHave('children') // Hanya cek node terakhir
                ->where('status', '!=', StatusDisposisi::Selesai)
                ->doesntExist();

            if ($semuaUjungSelesai) {
                $suratMasuk->update([
                    'status' => StatusSurat::Selesai,
                ]);
            }
        });

        return redirect()
            ->route('surat-masuk.disposisi', $disposisi->surat_masuk_id)
            ->with('status', 'Laporan hasil berhasil disimpan. Disposisi ditandai selesai.');
    }

    /**
     * Cegah laporan ganda: satu node hanya boleh punya satu laporan (relasi 1-1).
     * Normalnya sudah dicegah policy (node yang sudah dilaporkan berstatus
     * Selesai), ini lapis pengaman terakhir agar tidak menabrak unique constraint.
     */
    private function cegahLaporanGanda(Disposisi $disposisi): ?RedirectResponse
    {
        if ($disposisi->laporan()->exists()) {
            return redirect()
                ->route('surat-masuk.disposisi', $disposisi->surat_masuk_id)
                ->with('error', 'Laporan untuk disposisi ini sudah pernah diisi.');
        }

        return null;
    }
}
