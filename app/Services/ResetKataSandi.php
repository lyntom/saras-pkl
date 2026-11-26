<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class ResetKataSandi
{
    /** Request null hanya dipakai oleh command pemulihan Admin di console. */
    public function reset(User $target, string $password, ?Request $request): void
    {
        DB::transaction(function () use ($target, $password, $request) {
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            if ($request) {
                Gate::authorize('reset-kata-sandi', $target);
            } elseif ($target->role !== Role::Admin) {
                throw new AuthorizationException('Pemulihan melalui console hanya untuk akun Admin.');
            }
            if (! $target->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
                'wajib_ganti_sandi' => true,
            ])->save()) {
                throw new RuntimeException('Kata sandi tidak dapat diubah.');
            }
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
        });
    }
}
