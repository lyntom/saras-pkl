<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SuratMasuk;
use App\Models\User;

/**
 * Otorisasi per-surat masuk yang berkaitan dengan alur disposisi.
 *
 * CRUD surat masuk sendiri dijaga oleh Gate 'kelola-surat' (khusus Arsiparis);
 * policy ini menampung keputusan halus seputar disposisi yang bergantung pada
 * data surat (siapa tujuan penerusan, apakah sudah ada disposisi awal, siapa
 * yang terlibat di pohon). Dipetakan otomatis ke model SuratMasuk lewat
 * konvensi Laravel (App\Models\SuratMasuk → App\Policies\SuratMasukPolicy).
 */
class SuratMasukPolicy
{
    /**
     * Boleh membuka berkas scan dokumen surat masuk (/dokumen/surat-masuk/*)?
     * — Arsiparis atau Admin selalu boleh.
     * — User pencatat surat (dicatat_oleh) atau tujuan penerusan (diteruskan_ke).
     * — User yang terlibat di rantai disposisi (pengirim atau penerima disposisi).
     * — Peserta undangan yang ditugaskan (jika surat masuk berupa undangan).
     */
    public function view(User $user, SuratMasuk $suratMasuk): bool
    {
        if ($user->hasRole(Role::Arsiparis) || $user->hasRole(Role::Admin)) {
            return true;
        }

        if ($suratMasuk->dicatat_oleh === $user->id || $suratMasuk->diteruskan_ke === $user->id) {
            return true;
        }

        // Terlibat dalam rantai disposisi surat ini (pengirim / penerima di node mana pun)
        $terlibatDisposisi = $suratMasuk->disposisis()
            ->where(fn ($q) => $q->where('dari_user_id', $user->id)->orWhere('kepada_user_id', $user->id))
            ->exists();

        if ($terlibatDisposisi) {
            return true;
        }

        // Terlibat sebagai peserta undangan
        $undangan = $suratMasuk->undangan;
        if ($undangan && $undangan->pesertas()->where('user_id', $user->id)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Boleh melihat pohon disposisi surat ini?
     * — Arsiparis (pengelola arsip) selalu boleh memantau.
     * — Kadis tujuan penerusan surat boleh.
     * — Siapa pun yang terlibat di salah satu node (pengirim/penerima) boleh.
     */
    public function lihatDisposisi(User $user, SuratMasuk $suratMasuk): bool
    {
        if ($user->hasRole(Role::Arsiparis) || $user->hasRole(Role::Admin)) {
            return true;
        }

        if ($suratMasuk->diteruskan_ke === $user->id) {
            return true;
        }

        // Terlibat sebagai pengirim atau penerima di node mana pun pada surat ini.
        return $suratMasuk->disposisis()
            ->where(fn ($q) => $q->where('dari_user_id', $user->id)->orWhere('kepada_user_id', $user->id))
            ->exists();
    }

    /**
     * Boleh membuat disposisi awal (node akar) untuk surat ini?
     * — Hanya Kepala Dinas.
     * — Hanya bila surat memang diteruskan kepadanya oleh Arsiparis.
     * — Belum ada disposisi awal sebelumnya (cegah dobel node akar).
     */
    public function buatDisposisiAwal(User $user, SuratMasuk $suratMasuk): bool
    {
        return $user->hasRole(Role::KepalaDinas)
            && $suratMasuk->diteruskan_ke === $user->id
            && ! $suratMasuk->disposisiAwal()->exists();
    }
}
