<?php

namespace App\Http\Requests\Kehadiran;

use App\Models\UndanganPeserta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi konfirmasi kehadiran oleh peserta undangan.
 *
 * Otorisasi per-baris lewat UndanganPesertaPolicy::konfirmasi (hanya pemilik
 * baris kehadiran, yaitu pegawai yang bersangkutan).
 */
class KonfirmasiKehadiranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $peserta = $this->route('undanganPeserta');

        return $peserta instanceof UndanganPeserta
            && ($this->user()?->can('konfirmasi', $peserta) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Konfirmasi hanya ke keputusan pasti; tidak bisa balik ke "menunggu".
            'status_kehadiran' => ['required', Rule::in(['menghadiri', 'tidak_menghadiri'])],
            // Alasan wajib bila menyatakan tidak hadir (PRD Modul 4.3).
            'alasan_tidak_hadir' => ['nullable', 'required_if:status_kehadiran,tidak_menghadiri', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_kehadiran.required' => 'Pilih konfirmasi kehadiran Anda.',
            'status_kehadiran.in' => 'Pilihan konfirmasi tidak valid.',
            'alasan_tidak_hadir.required_if' => 'Alasan wajib diisi bila Anda tidak menghadiri.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status_kehadiran' => 'konfirmasi kehadiran',
            'alasan_tidak_hadir' => 'alasan tidak hadir',
        ];
    }
}
