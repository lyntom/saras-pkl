<?php

namespace App\Enums;

/** Kategori surat masuk. `undangan` memicu relasi 1-1 ke tabel undangans. */
enum KategoriSurat: string
{
    case Umum = 'umum';
    case Undangan = 'undangan';

    public function label(): string
    {
        return match ($this) {
            self::Umum => 'Umum',
            self::Undangan => 'Undangan',
        };
    }
}
