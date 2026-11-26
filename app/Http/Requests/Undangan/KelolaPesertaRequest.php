<?php

namespace App\Http\Requests\Undangan;

use App\Models\Undangan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelolaPesertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $undangan = $this->route('undangan');

        return $undangan instanceof Undangan && ($this->user()?->can('kelolaPeserta', $undangan) ?? false);
    }

    public function rules(): array
    {
        return [
            'peserta' => ['present', 'array'],
            'peserta.*' => ['bail', 'required', 'integer', 'distinct', Rule::exists('users', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('_daftar_peserta') === '1' && ! $this->has('peserta')) {
            $this->merge(['peserta' => []]);
        }
    }

    public function messages(): array
    {
        return [
            'peserta.present' => 'Kirim daftar peserta yang dipilih.',
            'peserta.*.distinct' => 'Ada peserta yang terpilih lebih dari sekali.',
            'peserta.*.exists' => 'Peserta yang dipilih tidak ditemukan.',
        ];
    }
}
