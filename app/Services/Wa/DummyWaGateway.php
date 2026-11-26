<?php

namespace App\Services\Wa;

use Illuminate\Support\Facades\Log;

/**
 * Driver WhatsApp dummy — dipakai selama tahap pengembangan/PKL.
 *
 * Tidak benar-benar menghubungi provider apa pun: pesan hanya dicatat ke log
 * aplikasi lalu dianggap "terkirim" (return true). Berguna agar seluruh alur
 * pemicu → WaNotifier → wa_logs bisa dites end-to-end tanpa biaya/kuota.
 *
 * Saat provider asli sudah dipilih, cukup buat driver baru yang meng-implement
 * WaGateway (mis. FonnteWaGateway) dan daftarkan di config('saras.wa.driver').
 */
class DummyWaGateway implements WaGateway
{
    public function kirim(string $nomorTujuan, string $isiPesan): bool
    {
        // Catat ke log aplikasi supaya terlihat saat pengembangan; tidak mengirim
        // sungguhan. Nomor kosong tidak akan sampai ke sini (dijaga WaNotifier).
        Log::info('[WA dummy] pesan "terkirim"', [
            'nomor_tujuan' => $nomorTujuan,
            'isi_pesan' => $isiPesan,
        ]);

        return true;
    }
}
