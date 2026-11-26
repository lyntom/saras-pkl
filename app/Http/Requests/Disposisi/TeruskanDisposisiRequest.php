<?php

namespace App\Http\Requests\Disposisi;

use App\Models\Disposisi;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Validasi penerusan disposisi (membuat sub-disposisi/node anak).
 *
 * Setiap penerusan memilih satu pegawai aktif pada jenjang di bawah pengirim.
 */
class TeruskanDisposisiRequest extends FormRequest
{
    use ValidasiInstruksi;

    protected function prepareForValidation(): void
    {
        $this->siapkanInstruksi();
    }

    /**
     * Otorisasi per-instance lewat DisposisiPolicy::teruskan
     * (hanya penerima node, role masih punya jenjang bawah, node belum selesai).
     */
    public function authorize(): bool
    {
        $disposisi = $this->route('disposisi');

        return $disposisi instanceof Disposisi
            && ($this->user()?->can('teruskan', $disposisi) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $disposisiId = $this->route('disposisi')?->id;

        // Kumpulkan user yang sudah pernah diteruskan dari node ini (cegah duplikat).
        $sudahDiteruskan = Disposisi::where('parent_id', $disposisiId)
            ->pluck('kepada_user_id')
            ->all();

        return [
            'kepada_user_id' => [
                'bail', 'required', 'integer',
                $this->aturanTujuan(),
                function (string $attribute, mixed $value, \Closure $fail) use ($sudahDiteruskan) {
                    if (in_array($value, $sudahDiteruskan)) {
                        $fail('Anda sudah pernah meneruskan disposisi ini ke pegawai tersebut.');
                    }
                },
            ],
            'catatan_arahan' => ['nullable', 'string'],
        ] + $this->aturanInstruksi();
    }

    /**
     * Aturan exists untuk kepada_user_id: user aktif pada jenjang di bawah pengirim.
     *
     * Scope bawahanDisposisi menggunakan rantai Role::teruskanKe().
     */
    private function aturanTujuan(): Exists
    {
        $user = $this->user();

        // Ambil ID user yang valid sebagai bawahan disposisi.
        $bawahanIds = User::query()
            ->bawahanDisposisi($user)
            ->pluck('id')
            ->all();

        return Rule::exists('users', 'id')->whereIn('id', $bawahanIds);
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
            'kepada_user_id.required' => 'Pilih satu tujuan penerusan.',
            'kepada_user_id.integer' => 'Pilih satu tujuan penerusan.',
            'kepada_user_id.exists' => 'Tujuan penerusan harus pegawai aktif pada jenjang di bawah Anda.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kepada_user_id' => 'tujuan penerusan',
            'catatan_arahan' => 'catatan arahan',
            'instruksi_lainnya' => 'instruksi Lainnya',
        ];
    }
}
