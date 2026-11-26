<?php

namespace App\Jobs;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusKirim;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Models\WaLog;
use App\Services\Wa\WaNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use InvalidArgumentException;
use Throwable;

/**
 * Job pengiriman notifikasi WhatsApp (async).
 *
 * Memindahkan pemanggilan WaNotifier keluar dari siklus request user: begitu
 * aksi utama (simpan surat, buat disposisi, tekan reminder) selesai, job ini
 * di-dispatch ke queue, worker yang menghubungi provider WA. Dengan begitu
 * request user tak pernah menunggu HTTP provider — dan provider yang macet
 * (dijaga timeout pendek di driver) tak menggantung pengalaman pengguna.
 *
 * Job menyimpan JENIS pemicu + ID model (bukan objek besar) agar payload queue
 * ringan & selalu memakai data terbaru saat diproses. Model di-resolve di
 * handle(); bila sudah terhapus sebelum job jalan, job berakhir diam-diam.
 *
 * Isolasi kegagalan: WaNotifier sendiri menelan kegagalan kirim & mencatat ke
 * wa_logs, jadi job normal tak melempar. Bila terjadi error tak terduga,
 * mekanisme retry queue ($tries/$backoff) berlaku.
 */
class KirimNotifikasiWa implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** Pemicu yang didukung — dipetakan ke method WaNotifier di handle(). */
    public const SURAT_MASUK_BARU = 'surat_masuk_baru';

    public const UNDANGAN_BARU = 'undangan_baru';

    public const DISPOSISI_BARU = 'disposisi_baru';

    public const REMINDER_KEHADIRAN = 'reminder_kehadiran';

    public const REMINDER_LAPORAN = 'reminder_laporan';

    /**
     * Maksimal exception (bukan tries) agar job yang di-release oleh
     * RateLimited middleware tidak mengurangi kuota percobaan.
     */
    public int $maxExceptions = 3;

    /** Jeda antar percobaan (detik). */
    public array $backoff = [10, 30];

    /**
     * Middleware queue: rate-limit pengiriman WA agar tidak membanjiri provider.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited('wa')];
    }

    public function __construct(
        private string $pemicu,
        private int $modelId,
    ) {}

    // ---------- Factory ringkas per pemicu (dipanggil controller) ----------

    public static function suratMasukBaru(SuratMasuk $surat): self
    {
        return new self(self::SURAT_MASUK_BARU, $surat->id);
    }

    public static function disposisiBaru(Disposisi $disposisi): self
    {
        return new self(self::DISPOSISI_BARU, $disposisi->id);
    }

    public static function undanganBaru(UndanganPeserta $peserta): self
    {
        return new self(self::UNDANGAN_BARU, $peserta->id);
    }

    public static function reminderKehadiran(UndanganPeserta $peserta): self
    {
        return new self(self::REMINDER_KEHADIRAN, $peserta->id);
    }

    public static function reminderLaporan(Disposisi $disposisi): self
    {
        return new self(self::REMINDER_LAPORAN, $disposisi->id);
    }

    /**
     * Kirim job ini sesuai config: async ke queue (default) atau sinkron.
     *
     * Menyembunyikan keputusan queue/sync dari controller — pemanggil cukup
     * KirimNotifikasiWa::disposisiBaru($d)->kirim(). Saat 'wa.queue' = false
     * (mis. debugging), job dijalankan segera lewat dispatchSync.
     *
     * @param  int  $delaySeconds  Jeda sebelum job diproses (untuk stagger massal).
     */
    public function kirim(int $delaySeconds = 0): void
    {
        $this->onQueue('wa');

        if ($delaySeconds > 0) {
            $this->delay(now()->addSeconds($delaySeconds));
        }

        try {
            config('saras.wa.queue') ? Bus::dispatch($this) : Bus::dispatchSync($this);
        } catch (Throwable $e) {
            // Data utama sudah tersimpan; kegagalan antrean tetap harus terisolasi.
            report($e);
            $this->catatGagalAntrean();
        }
    }

    private function catatGagalAntrean(): void
    {
        try {
            [$userId, $jenis] = match ($this->pemicu) {
                self::SURAT_MASUK_BARU => [SuratMasuk::find($this->modelId)?->diteruskan_ke, JenisNotifikasi::SuratMasukBaru],
                self::UNDANGAN_BARU => [UndanganPeserta::find($this->modelId)?->user_id, JenisNotifikasi::UndanganBaru],
                self::DISPOSISI_BARU => [Disposisi::find($this->modelId)?->kepada_user_id, JenisNotifikasi::DisposisiBaru],
                self::REMINDER_KEHADIRAN => [UndanganPeserta::find($this->modelId)?->user_id, JenisNotifikasi::ReminderKehadiran],
                self::REMINDER_LAPORAN => [Disposisi::find($this->modelId)?->kepada_user_id, JenisNotifikasi::ReminderLaporan],
                default => [null, null],
            };

            if ($userId && $user = User::find($userId)) {
                WaLog::create([
                    'user_id' => $user->id,
                    'nomor_tujuan' => $user->no_whatsapp ?: '-',
                    'isi_pesan' => '['.config('saras.wa.pengirim').'] Notifikasi gagal dijadwalkan. Periksa layanan antrean.',
                    'jenis_notifikasi' => $jenis,
                    'status_kirim' => StatusKirim::Gagal,
                    'waktu_kirim' => now(),
                ]);
            }
        } catch (Throwable $e) {
            // Saat database log juga gagal, jangan ubah hasil operasi surat/disposisi.
            report($e);
        }
    }

    /**
     * Resolve model dari id lalu panggil pemicu WaNotifier yang sesuai.
     * Bila model sudah tak ada (terhapus sebelum job jalan), berhenti diam-diam.
     */
    public function handle(WaNotifier $wa): void
    {
        switch ($this->pemicu) {
            case self::UNDANGAN_BARU:
                if ($peserta = UndanganPeserta::find($this->modelId)) {
                    $wa->undanganBaru($peserta);
                }
                break;

            case self::SURAT_MASUK_BARU:
                if ($surat = SuratMasuk::find($this->modelId)) {
                    $wa->suratMasukBaru($surat);
                }
                break;

            case self::DISPOSISI_BARU:
                if ($disposisi = Disposisi::find($this->modelId)) {
                    $wa->disposisiBaru($disposisi);
                }
                break;

            case self::REMINDER_KEHADIRAN:
                if ($peserta = UndanganPeserta::find($this->modelId)) {
                    $wa->reminderKehadiran($peserta);
                }
                break;

            case self::REMINDER_LAPORAN:
                if ($disposisi = Disposisi::find($this->modelId)) {
                    $wa->reminderLaporan($disposisi);
                }
                break;

            default:
                throw new InvalidArgumentException("Pemicu WA tidak dikenal: {$this->pemicu}");
        }
    }
}
