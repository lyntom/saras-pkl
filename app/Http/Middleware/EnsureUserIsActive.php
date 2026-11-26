<?php

namespace App\Http\Middleware;

use App\Enums\StatusUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /** Cabut sesi dan login remember-me milik akun yang dinonaktifkan. */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status === StatusUser::Nonaktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $pesan = 'Akun Anda nonaktif. Hubungi Admin.';
            abort_if($request->expectsJson(), 403, $pesan);

            return redirect()->route('login')->withErrors(['username' => $pesan]);
        }

        return $next($request);
    }
}
