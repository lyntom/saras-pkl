<?php

namespace App\Enums;

/**
 * Status tiap node disposisi.
 * diteruskan → ditindaklanjuti → selesai (otomatis begitu laporan hasil disimpan).
 */
enum StatusDisposisi: string
{
    case Diteruskan = 'diteruskan';
    case Ditindaklanjuti = 'ditindaklanjuti';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Diteruskan => 'Diteruskan',
            self::Ditindaklanjuti => 'Ditindaklanjuti',
            self::Selesai => 'Selesai',
        };
    }
}
