<?php

namespace App\Enums;

/** Status konfirmasi kehadiran peserta undangan. */
enum StatusKehadiran: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Menghadiri = 'menghadiri';
    case TidakMenghadiri = 'tidak_menghadiri';
    // Status turunan untuk tampilan, bukan pilihan konfirmasi yang disimpan.
    case Alpa = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi',
            self::Menghadiri => 'Menghadiri',
            self::TidakMenghadiri => 'Tidak Menghadiri',
            self::Alpa => 'Alpa',
        };
    }
}
