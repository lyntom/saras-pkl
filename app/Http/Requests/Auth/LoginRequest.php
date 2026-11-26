<?php

namespace App\Http\Requests\Auth;

use App\Enums\StatusUser;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validasi & proses percobaan login.
 * Menaruh logika auth di Form Request (bukan controller) supaya controller tetap ramping,
 * sekaligus menampung rate-limiting anti brute force (PRD Bagian 7).
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = $this->input('username') ?? $this->input('email');
        if (is_string($input)) {
            $this->merge(['username' => strtolower(trim($input))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'username atau email',
            'password' => 'kata sandi',
        ];
    }

    /**
     * Coba autentikasi kredensial pada request ini.
     */
    public function authenticate(): void
    {
        // Cegah brute force: batasi 5 percobaan gagal per identitas login + IP.
        $this->ensureIsNotRateLimited();

        $kolom = str_contains($this->input('username'), '@') ? 'email' : 'username';
        $kredensial = [$kolom => $this->input('username'), 'password' => $this->input('password')];

        if (! Auth::attempt($kredensial, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            $pesan = 'Email, username, atau kata sandi salah.';
            throw ValidationException::withMessages([
                'username' => $pesan,
            ]);
        }

        // Blokir akun nonaktif walau kredensial benar.
        if (Auth::user()->status === StatusUser::Nonaktif) {
            Auth::logout();

            $pesan = 'Akun Anda nonaktif. Hubungi Arsiparis/Admin.';
            throw ValidationException::withMessages([
                'username' => $pesan,
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Pastikan request belum melewati batas percobaan login.
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $pesan = "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.";

        throw ValidationException::withMessages([
            'username' => $pesan,
        ]);
    }

    /**
     * Kunci throttle unik per identitas login + IP.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('username')).'|'.$this->ip());
    }
}
