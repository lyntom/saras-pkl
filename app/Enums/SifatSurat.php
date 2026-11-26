<?php

namespace App\Enums;

/**
 * Sifat/urgensi surat. Ditentukan sekali oleh Kepala Dinas saat membuat
 * disposisi awal, lalu disimpan di kolom surat_masuks.sifat_surat (bukan
 * di tiap node disposisi). Tetap null selama surat masih berstatus baru.
 */
enum SifatSurat: string
{
    case Biasa = 'biasa';
    case Penting = 'penting';
    case Rahasia = 'rahasia';
    case SangatSegera = 'sangat_segera';

    public function label(): string
    {
        return match ($this) {
            self::Biasa => 'Biasa',
            self::Penting => 'Penting',
            self::Rahasia => 'Rahasia',
            self::SangatSegera => 'Sangat Segera',
        };
    }
}
