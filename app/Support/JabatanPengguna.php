<?php

namespace App\Support;

use App\Enums\Role;

class JabatanPengguna
{
    public static function buat(Role $role, string $status, ?string $bidang, ?string $subBagian): string
    {
        $jabatan = $role->label();

        if ($role === Role::KepalaSubBagian && $subBagian) {
            $jabatan .= ' '.$subBagian;
        } elseif (($role === Role::KepalaBidang || $role->isPelaksana()) && $bidang) {
            $jabatan .= ' '.$bidang;
        }

        $prefix = $role->mendukungStatusJabatan() ? match ($status) {
            'plt' => 'Plt. ',
            'plh' => 'Plh. ',
            default => '',
        } : '';

        return $prefix.$jabatan;
    }
}
