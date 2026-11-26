<?php

namespace App\Http\Requests\SuratKeluar;

use App\Models\SuratKeluar;
use Illuminate\Validation\Rule;

class UpdateSuratKeluarRequest extends StoreSuratKeluarRequest
{
    protected function tanggalMinimal(): string
    {
        $suratKeluar = $this->route('suratKeluar') ?? $this->route('surat_keluar');
        $tanggalAsli = $suratKeluar instanceof SuratKeluar ? $suratKeluar->tanggal_surat?->toDateString() : null;

        // Edit metadata arsip tidak boleh memaksa penggantian tanggal terbit asli.
        if ($tanggalAsli && $this->input('tanggal_surat') === $tanggalAsli && $tanggalAsli < parent::tanggalMinimal()) {
            return $tanggalAsli;
        }

        return parent::tanggalMinimal();
    }

    /**
     * Aturan update surat keluar: nomor surat wajib dan unik mengabaikan record saat ini.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $suratKeluar = $this->route('suratKeluar') ?? $this->route('surat_keluar');
        $id = $suratKeluar instanceof SuratKeluar ? $suratKeluar->id : $suratKeluar;

        $rules['nomor_surat'] = [
            'required',
            'string',
            'max:100',
            Rule::unique('surat_keluars', 'nomor_surat')->ignore($id),
        ];

        return $rules;
    }
}
