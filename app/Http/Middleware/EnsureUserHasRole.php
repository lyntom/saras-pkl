<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware RBAC: batasi akses route hanya untuk role tertentu.
 *
 * Dipakai di route lewat alias 'role' (didaftarkan di bootstrap/app.php), contoh:
 *   Route::get('/surat-masuk', ...)->middleware('role:arsiparis');
 *   Route::get('/disposisi', ...)->middleware('role:kepala_dinas,sekretaris');
 *
 * Bisa menerima beberapa role (dipisah koma) — user lolos kalau punya salah satunya.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Belum login → lempar ke halaman login.
        if (! $user) {
            return redirect()->route('login');
        }

        // Cocokkan role user (enum) dengan daftar role yang diizinkan (string dari definisi route).
        $userRole = $user->role instanceof Role ? $user->role->value : $user->role;

        if (! in_array($userRole, $roles, true)) {
            abort(403, 'Anda tidak punya hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
