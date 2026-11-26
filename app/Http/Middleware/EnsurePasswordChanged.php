<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ganti_sandi
            && ! $request->routeIs('profil.password.edit', 'profil.password', 'logout')) {
            return redirect()->route('profil.password.edit');
        }

        return $next($request);
    }
}
