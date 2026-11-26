<?php

namespace App\Http\Requests\Disposisi;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Validasi pembuatan disposisi awal (node akar) oleh Kepala Dinas.
 *
 * Kadis memilih satu Sekretaris aktif sebagai penerima node akar.
 */
class StoreDisposisiAwalRequest extends FormRequest
{
    use ValidasiInstruksi;

    protected function prepareForValidation(): void
    {
        $this->siapkanInstruksi();
    }

    /**
     * Otorisasi per-instance lewat SuratMasukPolicy::buatDisposisiAwal
     * (Kadis + surat memang ditujukan padanya + belum ada disposisi awal).
     */
    public function authorize(): bool
    {
        $suratMasuk = $this->route('suratMasuk');

        return $suratMasuk instanceof SuratMasuk
            && ($this->user()?->can('buatDisposisiAwal', $suratMasuk) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tujuanIds = User::query()
            ->bawahanDisposisi($this->user())
            ->pluck('id')
            ->all();

        if ($this->user()?->role === Role::KepalaDinas) {
            $tujuanIds[] = $this->user()->id;
        }

        return [
            // Kadis menetapkan sifat surat sekali di sini (disimpan ke surat_masuks).
            'sifat_surat' => ['required', new Enum(SifatSurat::class)],
            'kepada_user_id' => [
                'bail', 'required', 'integer',
                // Harus user aktif pada jenjang bawahan disposisi (Kadis→Sekretaris).
                Rule::exists('users', 'id')->whereIn('id', $tujuanIds),
            ],
            'catatan_arahan' => ['nullable', 'string'],
        ] + $this->aturanInstruksi();
    }

    public function withValidator($validator): void
    {
        $this->validasiInstruksi($validator);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kepada_user_id.required' => 'Pilih satu tujuan disposisi.',
            'kepada_user_id.integer' => 'Pilih satu tujuan disposisi.',
            'kepada_user_id.exists' => 'Tujuan disposisi harus Sekretaris aktif atau Kadis yang sedang login.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sifat_surat' => 'sifat surat',
            'kepada_user_id' => 'tujuan disposisi',
            'catatan_arahan' => 'catatan arahan',
            'instruksi_lainnya' => 'instruksi Lainnya',
        ];
    }
}
