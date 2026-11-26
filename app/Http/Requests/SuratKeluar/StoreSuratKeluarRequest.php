<?php

namespace App\Http\Requests\SuratKeluar;

use App\Support\BatasTanggalSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratKeluarRequest extends FormRequest
{
    /**
     * Otorisasi lewat Gate 'kelola-surat' (khusus Arsiparis).
     */
    protected function prepareForValidation(): void
    {
        if ($this->hasFile('file_surat') && ! $this->hasFile('file_dokumen')) {
            $this->files->set('file_dokumen', $this->file('file_surat'));
        }
        if ($this->has('bidang') && ! $this->has('bidang_pembuat_id')) {
            $this->merge(['bidang_pembuat_id' => $this->input('bidang')]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('kelola-surat') ?? false;
    }

    /**
     * Nomor surat diisi manual oleh user dan wajib unik.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = config('saras.upload.max_size_kb');

        return [
            'nomor_surat' => ['required', 'string', 'max:100', Rule::unique('surat_keluars', 'nomor_surat')],
            'tanggal_surat' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$this->tanggalMinimal(), 'before_or_equal:'.BatasTanggalSurat::hariIni()],
            'instansi_tujuan' => ['required', 'string', 'max:150'],
            'perihal' => ['required', 'string'],
            'bidang_pembuat_id' => ['required', Rule::exists('bidangs', 'id')],
            'diminta_oleh' => ['nullable', Rule::exists('users', 'id')],
            // Dokumen final bertanda tangan; PDF maks 5 MB. Opsional saat registrasi.
            'file_dokumen' => ['nullable', 'file', 'mimes:pdf', "max:$maxKb"],
        ];
    }

    protected function tanggalMinimal(): string
    {
        return BatasTanggalSurat::minimalKeluar();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_surat.required' => 'Nomor surat keluar wajib diisi.',
            'nomor_surat.unique' => 'Nomor surat keluar sudah digunakan, silakan masukkan nomor lain.',
            'tanggal_surat.date_format' => 'Tanggal surat harus berupa tanggal yang valid (tahun-bulan-hari).',
            'tanggal_surat.after_or_equal' => 'Tanggal surat keluar paling lama '.config('saras.tanggal_surat.keluar_toleransi_bulan', 3).' bulan ke belakang.',
            'tanggal_surat.before_or_equal' => 'Tanggal surat keluar tidak boleh melewati hari ini (WITA).',
            'file_dokumen.mimes' => 'Dokumen surat keluar harus berformat PDF.',
            'file_dokumen.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nomor_surat' => 'nomor surat',
            'tanggal_surat' => 'tanggal surat',
            'instansi_tujuan' => 'instansi tujuan',
            'bidang_pembuat_id' => 'bidang pembuat',
            'diminta_oleh' => 'peminta surat',
        ];
    }
}
