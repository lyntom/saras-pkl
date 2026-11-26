<?php

namespace App\Http\Requests\Profil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi ganti kata sandi sendiri (PRD Modul 4.1).
 *
 * User membuktikan sandi miliknya sendiri lewat rule 'current_password'.
 * ResetPasswordRequest terpisah memverifikasi sandi Admin yang melakukan reset.
 */
class UpdatePasswordProfilRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        return $this->user()?->wajib_ganti_sandi ? route('profil.password.edit') : parent::getRedirectUrl();
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // 'current_password' mencocokkan input dengan hash sandi user login.
            'current_password' => ['required', 'current_password'],
            // Sandi baru wajib konfirmasi & memenuhi kebijakan default.
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
        ];
    }
}
