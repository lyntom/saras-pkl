<?php

namespace App\Enums;

/** Status hasil pengiriman pesan WhatsApp. */
enum StatusKirim: string
{
    case Berhasil = 'berhasil';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
        };
    }
}
