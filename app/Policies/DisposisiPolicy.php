<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Models\Disposisi;
use App\Models\User;

/**
 * Otorisasi per-node disposisi.
 *
 * Policy ini dipetakan otomatis ke model Disposisi (konvensi Laravel:
 * App\Models\Disposisi -> App\Policies\DisposisiPolicy), jadi bisa dipanggil
 * lewat $this->authorize('teruskan', $disposisi) di controller atau
 *
 * @can('teruskan', $disposisi) di Blade.
 */
class DisposisiPolicy
{
    /**
     * Boleh meneruskan (membuat sub-disposisi) dari node ini?
     * - Hanya penerima node tersebut (kepada_user_id) yang boleh meneruskan.
     * - Hanya Sekretaris, Kabid, dan Kasubbag (+ Plt/Plh) yang berhak meneruskan.
     * - Staf (ujung rantai) dan Kadis (hanya buat disposisi awal) tidak bisa meneruskan.
     * - Node belum berstatus selesai.
     * - Sekretaris yang diwajibkan hadir oleh Kadis hanya boleh melaporkan.
     *
     * Percabangan diperbolehkan: satu node boleh diteruskan ke lebih dari satu
     * penerima (mis. Sekretaris meneruskan ke beberapa Kepala Bidang), jadi di
     * sini tidak dicek "sudah pernah diteruskan atau belum".
     */
    public function teruskan(User $user, Disposisi $disposisi): bool
    {
        return $disposisi->kepada_user_id === $user->id
            && ! $disposisi->ditanganiLangsung()
            && $user->bisaMeneruskan()
            && ! ($user->role === Role::Sekretaris && $disposisi->wajib_dihadiri)
            && $disposisi->status !== StatusDisposisi::Selesai;
    }

    /**
     * Boleh mengisi laporan hasil pelaksanaan untuk node ini?
     * - Hanya penerima node (kepada_user_id) yang melaksanakan tugasnya.
     * - Hanya Sekretaris, Jafung, dan Staf.
     * - Node belum berstatus selesai (laporan mengunci node -> Selesai, jadi
     *   sekali laporan tersimpan, tombol/route ini otomatis tertutup).
     * - Node biasa yang sudah diteruskan menunggu laporan bawahan.
     *   Sekretaris yang diwajibkan hadir tetap melaporkan tugasnya sendiri.
     */
    public function lapor(User $user, Disposisi $disposisi): bool
    {
        $wajibDihadiri = $user->role === Role::Sekretaris && $disposisi->wajib_dihadiri;
        $kadisMenanganiLangsung = $user->role === Role::KepalaDinas
            && $disposisi->ditanganiLangsung()
            && $disposisi->dari_user_id === $user->id;

        return $disposisi->kepada_user_id === $user->id
            && ($user->role === Role::Sekretaris || $user->role->isPelaksana() || $kadisMenanganiLangsung)
            && $disposisi->status !== StatusDisposisi::Selesai
            && ($wajibDihadiri || ! $disposisi->children()->exists());
    }

    /**
     * Boleh mengirim pengingat "belum lapor hasil" untuk node ini? (PRD Modul 4.7 trigger d)
     * - Hanya PENGIRIM node (dari_user_id) yang berhak menegur bawahannya.
     * - Hanya selama node belum Selesai (kalau sudah dilaporkan, tak perlu diingatkan).
     *
     * Pengingat dikirim ke penerima node (kepada_user_id) lewat WaNotifier.
     */
    public function ingatkanLaporan(User $user, Disposisi $disposisi): bool
    {
        return $disposisi->dari_user_id === $user->id
            && ! $disposisi->ditanganiLangsung()
            && $disposisi->status !== StatusDisposisi::Selesai;
    }

    /**
     * Boleh mencetak lembar disposisi (PDF resmi) untuk node ini? (PRD Modul 4.8)
     *
     * Aturannya sama dengan "boleh melihat pohon disposisi surat ini":
     * Arsiparis (pengelola arsip), Kadis tujuan, atau siapa pun yang terlibat
     * sebagai pengirim/penerima di salah satu node surat tersebut. Karena itu
     * kita delegasikan ke SuratMasukPolicy::lihatDisposisi pada surat induknya.
     */
    public function cetak(User $user, Disposisi $disposisi): bool
    {
        return $user->can('lihatDisposisi', $disposisi->suratMasuk);
    }
}
