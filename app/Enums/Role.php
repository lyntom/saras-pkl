<?php

namespace App\Enums;

/** Role inti; status definitif/Plt/Plh disimpan terpisah di users. */
enum Role: string
{
    case Admin = 'admin';
    case Arsiparis = 'arsiparis';
    case KepalaDinas = 'kepala_dinas';
    case Sekretaris = 'sekretaris';
    case KepalaBidang = 'kepala_bidang';
    case KepalaSubBagian = 'kepala_sub_bagian';
    case Jafung = 'jafung';
    case Staf = 'staf';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Arsiparis => 'Arsiparis',
            self::KepalaDinas => 'Kepala Dinas',
            self::Sekretaris => 'Sekretaris',
            self::KepalaBidang => 'Kepala Bidang',
            self::KepalaSubBagian => 'Kepala Sub Bagian',
            self::Jafung => 'Jafung',
            self::Staf => 'Staf',
        };
    }

    public function isPelaksana(): bool
    {
        return $this === self::Jafung || $this === self::Staf;
    }

    public function mendukungStatusJabatan(): bool
    {
        return in_array($this, [self::KepalaDinas, self::Sekretaris, self::KepalaBidang, self::KepalaSubBagian], true);
    }

    /** @return array<int, self> */
    public function teruskanKe(): array
    {
        return match ($this) {
            self::KepalaDinas => [self::Sekretaris],
            self::Sekretaris => [self::KepalaBidang, self::KepalaSubBagian],
            self::KepalaBidang, self::KepalaSubBagian => [self::Jafung, self::Staf],
            default => [],
        };
    }

    public function bisaMeneruskan(): bool
    {
        return $this->teruskanKe() !== [];
    }
}
