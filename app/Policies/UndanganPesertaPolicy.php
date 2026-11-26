<?php

namespace App\Policies;

use App\Models\UndanganPeserta;
use App\Models\User;

/**
 * Otorisasi konfirmasi kehadiran undangan.
 *
 * Dipetakan otomatis ke model UndanganPeserta (konvensi Laravel:
 * App\Models\UndanganPeserta -> App\Policies\UndanganPesertaPolicy).
 */
class UndanganPesertaPolicy
{
    /**
     * Boleh konfirmasi kehadiran pada baris ini?
     * - Hanya peserta yang bersangkutan (user_id baris = user login).
     * - Konfirmasi ditutup setelah waktu mulai acara lewat dalam WITA.
     */
    public function konfirmasi(User $user, UndanganPeserta $peserta): bool
    {
        return $peserta->user_id === $user->id
            && ! ($peserta->undangan?->sudahLewat() ?? false);
    }
}
