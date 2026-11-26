<?php

namespace App\Enums;

/** Jenis pelaksanaan acara pada undangan. */
enum JenisPelaksanaan: string
{
    case Offline = 'offline';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Offline => 'Offline (Tatap Muka)',
            self::Online => 'Online',
            self::Hybrid => 'Hybrid',
        };
    }
}
