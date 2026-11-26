<?php

namespace App\Services\Wa;

use App\Enums\StatusKirim;
use App\Models\WaLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Circuit breaker & batas harian untuk pengiriman WhatsApp (anti-banned).
 *
 * Dua lapisan proteksi:
 *   1. Batas harian — mencegah melebihi kuota wajar provider per hari.
 *   2. Circuit breaker — bila N kegagalan beruntun terdeteksi, hentikan
 *      pengiriman selama M menit agar provider tidak memblokir nomor/device.
 *
 * State breaker disimpan di cache (sementara & cepat, bukan DB).
 */
class WaCircuitBreaker
{
    private const CACHE_KEY_OPEN = 'wa_circuit_breaker_open';

    private const CACHE_KEY_FAILURES = 'wa_consecutive_failures';

    /**
     * Apakah pengiriman diizinkan saat ini?
     *
     * @return string|null Alasan penolakan, atau null bila boleh kirim.
     */
    public function bolehKirim(): ?string
    {
        // 1. Cek circuit breaker (cepat: hanya baca cache).
        if (Cache::has(self::CACHE_KEY_OPEN)) {
            return 'Circuit breaker aktif: terlalu banyak kegagalan beruntun. Pengiriman dihentikan sementara.';
        }

        // 2. Cek batas harian.
        $maxPerHari = (int) config('saras.wa.max_per_day', 100);
        if ($maxPerHari > 0) {
            $terkirimHariIni = WaLog::query()
                ->where('status_kirim', StatusKirim::Berhasil)
                ->whereDate('waktu_kirim', today())
                ->count();

            if ($terkirimHariIni >= $maxPerHari) {
                return "Batas harian tercapai ({$terkirimHariIni}/{$maxPerHari}). Pengiriman ditunda hingga besok.";
            }
        }

        return null;
    }

    /**
     * Catat hasil pengiriman untuk memperbarui state circuit breaker.
     */
    public function catatHasil(bool $berhasil): void
    {
        if ($berhasil) {
            // Reset counter kegagalan beruntun.
            Cache::forget(self::CACHE_KEY_FAILURES);

            return;
        }

        // Tambah counter kegagalan beruntun.
        $failures = (int) Cache::get(self::CACHE_KEY_FAILURES, 0) + 1;
        Cache::put(self::CACHE_KEY_FAILURES, $failures, now()->addHours(1));

        $threshold = (int) config('saras.wa.circuit_breaker_threshold', 5);
        if ($failures >= $threshold) {
            $cooldown = (int) config('saras.wa.circuit_breaker_cooldown_minutes', 30);

            Cache::put(self::CACHE_KEY_OPEN, true, now()->addMinutes($cooldown));
            Cache::forget(self::CACHE_KEY_FAILURES);

            Log::warning("[WA circuit breaker] AKTIF — {$failures} kegagalan beruntun. Pengiriman dihentikan {$cooldown} menit.", [
                'threshold' => $threshold,
                'cooldown_minutes' => $cooldown,
            ]);
        }
    }
}
