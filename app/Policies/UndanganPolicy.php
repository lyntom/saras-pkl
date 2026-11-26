<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Undangan;
use App\Models\User;

class UndanganPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::KepalaDinas);
    }

    public function kelolaPeserta(User $user, Undangan $undangan): bool
    {
        return $user->hasRole(Role::KepalaDinas)
            && (int) $undangan->diteruskan_ke === $user->id;
    }
}
