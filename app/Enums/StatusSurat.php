<?php

namespace App\Enums;

/**
 * Status siklus hidup surat masuk.
 * baru → proses (begitu Kadis membuat disposisi awal) → selesai.
 */
enum StatusSurat: string
{
    case Baru = 'baru';
    case Proses = 'proses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Proses => 'Proses',
            self::Selesai => 'Selesai',
        };
    }
}
