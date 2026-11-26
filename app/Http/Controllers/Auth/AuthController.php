<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Auth login custom (tanpa registrasi publik).
 * Akun pegawai dibuat lewat CRUD Arsiparis, bukan self-register.
 */
class AuthController extends Controller
{
    /** Tampilkan form login. */
    public function showLogin(): View|RedirectResponse
    {
        // Sudah login? Langsung ke dashboard.
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /** Proses login. Validasi + autentikasi ditangani di LoginRequest. */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Regenerate session untuk cegah session fixation.
        $request->session()->regenerate();

        if ($request->user()->wajib_ganti_sandi) {
            return redirect()->route('profil.password.edit');
        }

        return redirect()->intended(route('dashboard'));
    }

    /** Logout & bersihkan session. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
