<?php

namespace App\Http\Requests\Pengguna;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Support\NomorWhatsapp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi pembuatan akun pegawai oleh Arsiparis (PRD Modul 4.1).
 *
 * Otorisasi lewat Gate 'kelola-akun' (khusus Arsiparis yang bertindak sebagai admin).
 * Registrasi publik tidak ada — akun hanya lahir dari sini.
 */
class StorePenggunaRequest extends FormRequest
{
    use ValidasiPenempatan;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => strtolower(trim($this->input('username')))]);
        }
        if ($this->has('nama') && ! $this->has('name')) {
            $this->merge(['name' => $this->input('nama')]);
        }
        if ($this->has('whatsapp') && ! $this->has('no_whatsapp')) {
            $this->merge(['no_whatsapp' => $this->input('whatsapp')]);
        }
        if ($this->has('bidang') && ! $this->has('bidang_id') && is_numeric($this->input('bidang'))) {
            $this->merge(['bidang_id' => (int) $this->input('bidang')]);
        }
        if ($this->has('sub_bagian') && ! $this->has('sub_bagian_id') && is_numeric($this->input('sub_bagian'))) {
            $this->merge(['sub_bagian_id' => (int) $this->input('sub_bagian')]);
        }
        if (! $this->filled('sub_bagian_id')) {
            $this->merge(['sub_bagian_id' => null]);
        }
        if (! $this->has('status')) {
            $this->merge(['status' => StatusUser::Aktif->value]);
        }
        if ($this->has('password') && ! $this->has('password_confirmation')) {
            $this->merge(['password_confirmation' => $this->input('password')]);
        }

        $this->siapkanPenempatan();

        // Normalisasi nomor WA ke format 62xxxxxxxxxx sebelum validasi.
        if ($this->filled('no_whatsapp')) {
            $this->merge(['no_whatsapp' => NomorWhatsapp::normalisasi($this->input('no_whatsapp'))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('kelola-akun') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['bail', 'required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/D', Rule::unique('users', 'username')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            // Password awal ditetapkan Arsiparis; pegawai bisa menggantinya nanti.
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
            'nip' => ['nullable', 'string', 'max:30'],
            'no_whatsapp' => ['nullable', 'string', 'regex:'.NomorWhatsapp::PATTERN],
            'status' => ['required', new Enum(StatusUser::class)],
        ] + $this->aturanPenempatan();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username harus 3–30 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
            'sub_bagian_id.exists' => 'Sub Bagian yang dipilih harus milik bidang yang dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'jabatan_lengkap' => 'jabatan lengkap',
            'no_whatsapp' => 'nomor WhatsApp',
            'bidang_id' => 'bidang',
            'sub_bagian_id' => 'sub bagian',
        ];
    }
}
