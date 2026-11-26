<?php

namespace App\Http\Controllers;

use App\Enums\StatusKehadiran;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Undangan;
use App\Models\WaLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Notifikasi WhatsApp yang dipicu manual + riwayat log (PRD Modul 4.7 trigger c & d).
 *
 * Trigger otomatis (a: surat masuk baru, b: disposisi baru) tidak di sini —
 * keduanya menempel langsung di SuratMasukController/DisposisiController.
 * Controller ini menampung tombol manual dan halaman riwayat wa_logs.
 *
 * Otorisasi:
 *   - index & reminderKehadiran → grup route 'can:kelola-surat' (Arsiparis / Admin).
 *   - reminderLaporan           → 'can:ingatkanLaporan,disposisi' (pengirim node).
 */
class NotifikasiWaController extends Controller
{
    /**
     * Riwayat semua notifikasi WA: nomor tujuan, isi pesan, waktu kirim, status.
     */
    public function index(): View
    {
        $logs = WaLog::query()
            ->with('user')
            ->latest('waktu_kirim')
            ->paginate(20);

        $view = request()->is('arsiparis/*') ? 'arsiparis.log-whatsapp' : 'admin.log-whatsapp';

        return view($view, compact('logs'));
    }

    /**
     * Trigger c: kirim pengingat kehadiran ke SEMUA peserta yang belum konfirmasi.
     * Peserta yang sudah menghadiri/tidak menghadiri di-skip.
     */
    public function reminderKehadiran(Undangan $undangan): RedirectResponse
    {
        if ($undangan->sudahLewat()) {
            return back()->with('status', 'Pengingat kehadiran dilewati karena waktu mulai acara sudah lewat (WITA).');
        }

        $undangan->load('pesertas.user');

        $belumKonfirmasi = $undangan->pesertas
            ->filter(fn ($p) => $p->status_kehadiran === StatusKehadiran::MenungguKonfirmasi)
            ->values();

        $staggerDelay = (int) config('saras.wa.stagger_delay_seconds', 6);

        foreach ($belumKonfirmasi as $index => $peserta) {
            KirimNotifikasiWa::reminderKehadiran($peserta)->kirim($index * $staggerDelay);
        }

        return back()->with('status', 'Pengingat kehadiran berhasil dikirim ke '.$belumKonfirmasi->count().' peserta.');
    }

    /**
     * Trigger d: pengirim instruksi mengingatkan penerima yang belum melapor.
     * Hanya boleh bila disposisi belum Selesai.
     */
    public function reminderLaporan(Disposisi $disposisi): RedirectResponse
    {
        KirimNotifikasiWa::reminderLaporan($disposisi)->kirim();

        return back()->with('status', 'Pengingat laporan hasil berhasil dikirim ke '.($disposisi->kepadaUser->name ?? 'penerima disposisi').'.');
    }
}
