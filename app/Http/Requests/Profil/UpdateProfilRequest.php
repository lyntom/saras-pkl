<?php

namespace App\Http\Requests\Profil;

use App\Support\NomorWhatsapp;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi perbarui profil sendiri (PRD Modul 4.1).
 *
 * Setiap user yang login boleh menyunting datanya sendiri: nama, NIP,
 * nomor WhatsApp, dan foto profil. Role, bidang, dan status SENGAJA tidak
 * ada di sini — itu wewenang Arsiparis (lihat PenggunaController), bukan
 * sesuatu yang boleh diubah pegawai atas dirinya sendiri.
 *
 * Email juga tidak disunting di sini: itu identitas login, penggantiannya
 * dilakukan Arsiparis lewat kelola akun agar tetap terkendali.
 */
class UpdateProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Cukup terautentikasi: user hanya mengubah profilnya sendiri
        // (route tidak menerima parameter user — selalu $request->user()).
        return $this->user() !== null;
    }

    /**
     * Normalisasi nomor WhatsApp sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('no_whatsapp')) {
            $this->merge(['no_whatsapp' => NomorWhatsapp::normalisasi($this->input('no_whatsapp'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('saras.upload.max_size_kb', 5120);

        return [
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:30'],
            'no_whatsapp' => ['nullable', 'string', 'regex:'.NomorWhatsapp::PATTERN],
            // Foto profil opsional; hanya gambar. Batas ukuran ikut config upload.
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:$maxKb"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'no_whatsapp' => 'nomor WhatsApp',
            'foto_profil' => 'foto profil',
        ];
    }
}
