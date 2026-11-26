<?php

namespace App\Services\Wa;

/**
 * Kontrak pengirim pesan WhatsApp (PRD Modul 4.7 & Alur C).
 *
 * WaNotifier bergantung pada interface ini, BUKAN pada provider tertentu.
 * Dengan begitu driver bisa ditukar (dummy → Fonnte/Wablas/dll.) hanya lewat
 * config('saras.wa.driver') tanpa menyentuh pemanggil. Binding konkret dipilih
 * di AppServiceProvider::register().
 *
 * Kontrak sederhana: satu method kirim. Implementasi TIDAK boleh melempar
 * exception untuk kegagalan kirim biasa — cukup kembalikan false; WaNotifier
 * yang bertugas mencatat hasilnya ke wa_logs.
 */
interface WaGateway
{
    /**
     * Kirim satu pesan WhatsApp.
     *
     * @param  string  $nomorTujuan  Nomor WA tujuan (format bebas, mis. 08xxxx).
     * @param  string  $isiPesan  Isi pesan yang sudah jadi.
     * @return bool true bila terkirim, false bila gagal.
     */
    public function kirim(string $nomorTujuan, string $isiPesan): bool;
}
