<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi atur ulang kata sandi akun pegawai oleh Admin.
 *
 * Alur terpisah dari edit data agar aksi sensitif ini eksplisit & tidak
 * tercampur dengan penyuntingan biasa.
 */
class ResetPasswordRequest extends FormRequest
{
    protected $errorBag = 'resetPassword';

    protected function getRedirectUrl(): string
    {
        return route('pengguna.edit', $this->route('pengguna'));
    }

    public function authorize(): bool
    {
        return Gate::authorize('reset-kata-sandi', $this->route('pengguna'))->allowed();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'admin_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'admin_password' => 'kata sandi Anda (Admin)',
            'password' => 'kata sandi baru',
        ];
    }

    public function messages(): array
    {
        return ['admin_password.current_password' => 'Kata sandi Anda (Admin) salah.'];
    }
}
