<?php

namespace App\Http\Controllers;

use App\Enums\StatusKehadiran;
use App\Http\Requests\Kehadiran\KonfirmasiKehadiranRequest;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Konfirmasi kehadiran undangan oleh peserta (PRD Modul 4.3).
 *
 * Setiap pegawai melihat daftar undangan yang ditujukan padanya ("Undangan
 * Saya") lalu menyatakan hadir / tidak hadir. Otorisasi per-baris (hanya
 * pemilik baris kehadiran) ditegakkan lewat UndanganPesertaPolicy::konfirmasi
 * pada authorize() KonfirmasiKehadiranRequest.
 */
class KehadiranController extends Controller
{
    /**
     * Daftar undangan yang ditujukan ke user yang login, beserta status
     * konfirmasinya. Diurut acara terjadwal paling dekat lebih dulu.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', $request->query('cari', '')));
        $status = $request->query('status');
        $dari = $request->query('dari', $request->query('dari_tanggal'));
        $sampai = $request->query('sampai', $request->query('sampai_tanggal'));

        $undanganSaya = $request->user()
            ->undanganPesertas()
            ->with(['undangan.suratMasuk'])
            ->when($q || $dari || $sampai, function ($query) use ($q, $dari, $sampai) {
                $query->whereHas('undangan', function ($sub) use ($q, $dari, $sampai) {
                    if ($q) {
                        $sub->where('nama_acara', 'like', "%$q%");
                    }
                    if ($dari) {
                        $sub->whereDate('tanggal_pelaksanaan', '>=', $dari);
                    }
                    if ($sampai) {
                        $sub->whereDate('tanggal_pelaksanaan', '<=', $sampai);
                    }
                });
            })
            ->get()
            ->when($status, fn ($pesertas) => $pesertas->filter(fn ($peserta) => $peserta->statusTampilan()->value === $status))
            // Urut berdasarkan tanggal acara (relasi) ?" lakukan di koleksi
            // agar tetap sederhana tanpa join manual.
            ->sortBy(fn (UndanganPeserta $p) => $p->undangan?->tanggal_pelaksanaan)
            ->values();

        $prefix = $request->user()->viewPrefix();
        $viewName = ! $request->user()->can('kelola-surat') && view()->exists("{$prefix}.undangan")
            ? "{$prefix}.undangan"
            : 'kehadiran.index';
        $indexUrl = $request->user()->can('kelola-surat')
            ? route('kehadiran.index')
            : url('/'.$prefix.'/undangan');

        return view($viewName, compact('undanganSaya', 'q', 'status', 'dari', 'sampai', 'indexUrl'));
    }

    /**
     * Simpan konfirmasi kehadiran untuk satu baris peserta.
     * Alasan hanya disimpan bila peserta menyatakan TIDAK hadir.
     */
    public function konfirmasi(KonfirmasiKehadiranRequest $request, UndanganPeserta $undanganPeserta): RedirectResponse
    {
        abort_if($undanganPeserta->undangan?->sudahLewat(), 403, 'Konfirmasi kehadiran ditutup karena waktu mulai acara sudah lewat (WITA).');

        $data = $request->validated();
        $tidakHadir = $data['status_kehadiran'] === StatusKehadiran::TidakMenghadiri->value;

        DB::transaction(function () use ($undanganPeserta, $data, $tidakHadir) {
            Undangan::whereKey($undanganPeserta->undangan_id)->lockForUpdate()->firstOrFail();
            $peserta = UndanganPeserta::whereKey($undanganPeserta->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('konfirmasi', $peserta);
            $peserta->update([
                'status_kehadiran' => $data['status_kehadiran'],
                // Bersihkan alasan bila akhirnya menyatakan hadir.
                'alasan_tidak_hadir' => $tidakHadir ? $data['alasan_tidak_hadir'] : null,
            ]);
        });

        return redirect()
            ->route('kehadiran.index')
            ->with('status', 'Konfirmasi kehadiran berhasil disimpan.');
    }
}
