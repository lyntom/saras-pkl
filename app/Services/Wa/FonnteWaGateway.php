<?php

namespace App\Services\Wa;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Driver WhatsApp Fonnte (provider asli).
 *
 * Mengirim pesan lewat HTTP API Fonnte: POST {endpoint} dengan header
 * Authorization berisi token perangkat, body form 'target' + 'message'.
 * Lihat dokumentasi Fonnte (https://docs.fonnte.com) — payload minimal.
 *
 * Prinsip kontrak WaGateway: TIDAK melempar exception untuk kegagalan kirim
 * biasa (nomor invalid, saldo habis, provider menolak) — cukup kembalikan
 * false; WaNotifier yang mencatat hasil ke wa_logs. Timeout pendek dipasang
 * agar provider yang macet tidak menggantung worker/queue.
 */
class FonnteWaGateway implements WaGateway
{
    public function __construct(
        private string $token,
        private string $endpoint,
        private int $timeout,
    ) {}

    public function kirim(string $nomorTujuan, string $isiPesan): bool
    {
        // Tanpa token, jangan menghubungi provider — anggap gagal & catat jejak.
        if ($this->token === '') {
            Log::warning('[WA fonnte] token kosong, pesan tidak dikirim.', [
                'nomor_tujuan' => $nomorTujuan,
            ]);

            return false;
        }

        try {
            $response = Http::withHeaders(['Authorization' => $this->token])
                // Timeout pendek: provider macet tak boleh menggantung proses.
                ->timeout($this->timeout)
                ->asForm()
                ->post($this->endpoint, [
                    'target' => $nomorTujuan,
                    'message' => $isiPesan,
                ]);

            // Fonnte membalas 200 + JSON {"status": true, ...} bila diterima.
            return $response->successful() && ($response->json('status') === true);
        } catch (\Throwable $e) {
            // Timeout/koneksi gagal: laporkan ke log, kembalikan false (bukan lempar).
            report($e);

            return false;
        }
    }
}
