<?php

namespace App\Http\Requests\SuratMasuk;

use App\Enums\KategoriSurat;
use App\Models\SuratMasuk;
use Illuminate\Validation\Rules\Enum;

/**
 * Aturan update sama dengan store (nomor surat asal boleh berulang antar
 * pengirim, jadi tidak ada unique). Mewarisi rules/messages/authorize
 * dari StoreSuratMasukRequest supaya tidak duplikasi.
 *
 * Override kategori: edit boleh mengirim kategori apa pun (termasuk undangan),
 * karena surat yang sudah ada bisa berkategori undangan dan dikirim read-only.
 */
class UpdateSuratMasukRequest extends StoreSuratMasukRequest
{
    protected function siapkanKategori(): void
    {
        if (! $this->has('kategori')) {
            $suratMasuk = $this->route('suratMasuk');
            $this->merge(['kategori' => $suratMasuk instanceof SuratMasuk
                ? $suratMasuk->kategori->value
                : KategoriSurat::Umum->value]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['kategori'] = ['required', new Enum(KategoriSurat::class)];

        return $rules;
    }
}
