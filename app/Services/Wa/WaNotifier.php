<?php

namespace App\Services\Wa;

use App\Enums\JenisNotifikasi;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Enums\StatusKirim;
use App\Enums\StatusUser;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Models\WaLog;
use App\Support\NomorWhatsapp;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Layanan notifikasi WhatsApp (PRD Modul 4.7 & Alur C).
 *
 * Satu tempat untuk menyusun isi pesan tiap pemicu, memanggil WaGateway, dan
 * MENCATAT hasilnya ke wa_logs. Controller cukup memanggil salah satu method
 * pemicu (mis. $wa->disposisiBaru($node)) — detail teks & pencatatan di sini.
 *
 * Prinsip penting — ISOLASI KEGAGALAN: kegagalan kirim WA (nomor kosong,
 * gateway error/exception) TIDAK boleh membatalkan aksi utama (simpan surat,
 * buat disposisi). Karena itu kirimKe() menelan error, mencatat status 'gagal',
 * dan tak pernah melempar keluar.
 *
 * Pengaman anti-banned:
 *   - Validasi nomor (format 62xxxxxxxxxx) sebelum menghubungi gateway.
 *   - Circuit breaker & batas harian (delegasi ke WaCircuitBreaker).
 *   - Surat RAHASIA: perihal & catatan tidak dimuat dalam pesan WA.
 *
 * Bergantung pada interface WaGateway (bukan provider tertentu) → driver bisa
 * ditukar lewat config tanpa mengubah kelas ini.
 */
class WaNotifier
{
    public function __construct(
        private WaGateway $gateway,
        private WaCircuitBreaker $circuitBreaker,
    ) {}

    /**
     * Trigger a: surat masuk baru dicatat → WA ke Kepala Dinas tujuan.
     * Mengembalikan null bila surat belum diarahkan ke Kadis (tak ada tujuan).
     */
    public function suratMasukBaru(SuratMasuk $surat): ?WaLog
    {
        $surat->loadMissing('diteruskanKe');
        $kadis = $surat->diteruskanKe;

        if (! $kadis) {
            return null;
        }

        $rahasia = $surat->sifat_surat === SifatSurat::Rahasia;

        $pesan = $rahasia
            ? implode("\n", [
                'Surat masuk baru (RAHASIA) perlu disposisi.',
                'Silakan cek melalui aplikasi SARAS.',
            ])
            : implode("\n", [
                'Surat masuk baru perlu disposisi:',
                "No. {$surat->nomor_surat_asal} dari {$surat->asal_instansi}",
                "Perihal: {$surat->perihal}",
            ]);

        return $this->kirimKe($kadis, JenisNotifikasi::SuratMasukBaru, $pesan);
    }

    /**
     * Trigger b: disposisi dibuat/diteruskan → WA ke penerima node.
     * Isi: nomor surat, pengirim, perihal, checklist instruksi, catatan pimpinan.
     * Surat RAHASIA: hanya pemberitahuan umum tanpa perihal maupun catatan.
     */
    public function disposisiBaru(Disposisi $disposisi): ?WaLog
    {
        if ($disposisi->ditanganiLangsung()) {
            return null;
        }

        $disposisi->loadMissing(['suratMasuk', 'dariUser', 'kepadaUser', 'instruksis']);
        $penerima = $disposisi->kepadaUser;

        if (! $penerima) {
            return null;
        }

        return $this->kirimKe($penerima, JenisNotifikasi::DisposisiBaru, $this->pesanDisposisi($disposisi));
    }

    /**
     * Trigger c: reminder belum konfirmasi kehadiran → WA ke peserta terkait.
     * Dipanggil per-peserta oleh tombol manual (Arsiparis).
     */
    public function reminderKehadiran(UndanganPeserta $peserta): ?WaLog
    {
        $peserta->loadMissing(['user', 'undangan.suratMasuk']);
        $penerima = $peserta->user;

        if (! $penerima || $peserta->undangan?->sudahLewat() || $peserta->sudahKonfirmasi()) {
            return null;
        }

        $undangan = $peserta->undangan;
        $rahasia = $undangan?->suratMasuk?->sifat_surat === SifatSurat::Rahasia;
        $pesan = implode("\n", array_filter([
            $rahasia ? 'Pengingat konfirmasi kehadiran (RAHASIA):' : 'Pengingat konfirmasi kehadiran:',
            $undangan && ! $rahasia ? "Acara: {$undangan->nama_acara}" : null,
            $undangan && ! $rahasia ? 'Tanggal: '.$undangan->tanggal_pelaksanaan->format('d M Y') : null,
            'Mohon segera konfirmasi kehadiran Anda melalui aplikasi SARAS.',
        ]));

        return $this->kirimKe($penerima, JenisNotifikasi::ReminderKehadiran, $pesan);
    }

    /** Pemberitahuan awal untuk Kadis tujuan maupun peserta yang baru ditunjuk. */
    public function undanganBaru(UndanganPeserta $peserta): ?WaLog
    {
        $peserta->loadMissing(['user', 'undangan.suratMasuk']);
        $undangan = $peserta->undangan;
        if (! $peserta->user || ! $undangan) {
            return null;
        }

        $rahasia = $undangan->suratMasuk?->sifat_surat === SifatSurat::Rahasia;
        $pesan = implode("\n", array_filter([
            $rahasia ? 'Undangan baru (RAHASIA) untuk Anda.' : 'Undangan baru untuk Anda:',
            ! $rahasia ? "Acara: {$undangan->nama_acara}" : null,
            ! $rahasia ? 'Tanggal: '.$undangan->tanggal_pelaksanaan->format('d M Y') : null,
            (int) $undangan->diteruskan_ke === $peserta->user_id
                ? 'Silakan kelola peserta dan konfirmasi kehadiran Anda melalui aplikasi SARAS.'
                : 'Silakan konfirmasi kehadiran Anda melalui aplikasi SARAS.',
        ]));

        return $this->kirimKe($peserta->user, JenisNotifikasi::UndanganBaru, $pesan);
    }

    /**
     * Trigger d: reminder belum lapor hasil → WA ke penerima disposisi.
     * Surat RAHASIA: perihal tidak dimuat.
     */
    public function reminderLaporan(Disposisi $disposisi): ?WaLog
    {
        if ($disposisi->status === StatusDisposisi::Selesai || $disposisi->laporan()->exists()) {
            return null;
        }

        $disposisi->loadMissing(['suratMasuk', 'kepadaUser']);
        $penerima = $disposisi->kepadaUser;

        if (! $penerima) {
            return null;
        }

        $rahasia = $disposisi->suratMasuk?->sifat_surat === SifatSurat::Rahasia;

        $pesan = $rahasia
            ? implode("\n", [
                'Pengingat: laporan hasil disposisi (RAHASIA) belum diisi.',
                'Mohon segera isi laporan hasil pelaksanaannya di aplikasi SARAS.',
            ])
            : implode("\n", [
                'Pengingat: laporan hasil disposisi belum diisi.',
                'Perihal: '.($disposisi->suratMasuk?->perihal ?? '-'),
                'Mohon segera isi laporan hasil pelaksanaannya di aplikasi SARAS.',
            ]);

        return $this->kirimKe($penerima, JenisNotifikasi::ReminderLaporan, $pesan);
    }

    /**
     * Kirim satu pesan ke seorang user & catat hasilnya ke wa_logs.
     *
     * Jaring pengaman berlapis:
     *   1. Nomor kosong → catat gagal, skip gateway.
     *   2. Nomor tidak valid (bukan format 62xxx) → catat gagal, skip gateway.
     *   3. Circuit breaker aktif / batas harian tercapai → catat gagal, skip gateway.
     *   4. Gateway exception → tangkap, catat gagal, lanjutkan.
     *
     * Selalu mengembalikan WaLog (tak pernah melempar exception keluar).
     */
    private function kirimKe(User $user, JenisNotifikasi $jenis, string $isiPesan): WaLog
    {
        $isiFinal = '['.config('saras.wa.pengirim').'] '.$isiPesan;
        $nomor = $user->no_whatsapp;

        if ($user->status !== StatusUser::Aktif) {
            return $this->catatLog($user, $nomor ?: '-', '[Akun nonaktif] '.$isiFinal, $jenis, false);
        }

        // --- 1. Nomor kosong ---
        if (blank($nomor)) {
            return $this->catatLog($user, '-', $isiFinal, $jenis, false);
        }

        // --- 2. Validasi format nomor ---
        if (! NomorWhatsapp::valid($nomor)) {
            Log::info('[WA] Nomor tidak valid, pesan dilewati.', [
                'user_id' => $user->id,
                'nomor' => $nomor,
            ]);

            return $this->catatLog($user, $nomor, "[Nomor tidak valid] {$isiFinal}", $jenis, false);
        }

        // --- 3. Circuit breaker & batas harian ---
        $alasanBlokir = $this->circuitBreaker->bolehKirim();
        if ($alasanBlokir !== null) {
            Log::warning("[WA] Pengiriman diblokir: {$alasanBlokir}", [
                'user_id' => $user->id,
            ]);

            return $this->catatLog($user, $nomor, "[Diblokir] {$isiFinal}", $jenis, false);
        }

        // --- 4. Kirim pesan lewat gateway ---
        $berhasil = false;

        try {
            $berhasil = $this->gateway->kirim($nomor, $isiFinal);
        } catch (Throwable $e) {
            report($e); // catat exception ke log, tapi jangan hentikan aksi utama
            $berhasil = false;
        }

        // Perbarui state circuit breaker setelah hasil.
        $this->circuitBreaker->catatHasil($berhasil);

        return $this->catatLog($user, $nomor, $isiFinal, $jenis, $berhasil);
    }

    /**
     * Simpan satu baris wa_logs.
     */
    private function catatLog(User $user, string $nomor, string $isiPesan, JenisNotifikasi $jenis, bool $berhasil): WaLog
    {
        return WaLog::create([
            'user_id' => $user->id,
            'nomor_tujuan' => $nomor,
            'isi_pesan' => $isiPesan,
            'jenis_notifikasi' => $jenis,
            'status_kirim' => $berhasil ? StatusKirim::Berhasil : StatusKirim::Gagal,
            'waktu_kirim' => now(),
        ]);
    }

    /**
     * Susun isi pesan disposisi sesuai PRD.
     * Surat RAHASIA: hanya pemberitahuan umum, tanpa perihal maupun catatan.
     */
    private function pesanDisposisi(Disposisi $disposisi): string
    {
        $surat = $disposisi->suratMasuk;
        $rahasia = $surat?->sifat_surat === SifatSurat::Rahasia;

        if ($rahasia) {
            return implode("\n", array_filter([
                'Disposisi baru (RAHASIA) untuk Anda.',
                'Dari: '.($disposisi->dariUser?->name ?? '-'),
                'Silakan cek detail melalui aplikasi SARAS.',
            ]));
        }

        $instruksi = $disposisi->labelInstruksi();

        return implode("\n", array_filter([
            'Disposisi baru untuk Anda:',
            $surat ? "No. {$surat->nomor_surat_asal} dari {$surat->asal_instansi}" : null,
            $surat ? "Perihal: {$surat->perihal}" : null,
            'Dari: '.($disposisi->dariUser?->name ?? '-'),
            ! empty($instruksi) ? 'Instruksi: '.implode(', ', $instruksi) : null,
            filled($disposisi->catatan_arahan) ? 'Catatan: '.$disposisi->catatan_arahan : null,
        ]));
    }
}
