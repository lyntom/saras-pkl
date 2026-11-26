<?php

namespace App\Http\Requests\Disposisi;

use App\Enums\Role;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidasiInstruksi
{
    protected function siapkanInstruksi(): void
    {
        $this->merge([
            'lainnya' => $this->input('lainnya', false),
            'wajib_dihadiri' => $this->user()?->role === Role::KepalaDinas
                ? $this->input('wajib_dihadiri', false)
                : false,
        ]);

        // Abaikan teks yang dikirim bila checkbox Lainnya tidak dicentang.
        if (! $this->boolean('lainnya')) {
            $this->merge(['instruksi_lainnya' => null]);
        }
    }

    protected function aturanInstruksi(): array
    {
        return [
            'instruksi' => ['nullable', 'array'],
            'instruksi.*' => ['required', 'distinct', Rule::exists('instruksis', 'id')->where('aktif', true)],
            'lainnya' => ['boolean'],
            'instruksi_lainnya' => ['bail', Rule::requiredIf($this->boolean('lainnya')), 'nullable', 'string', 'max:255'],
            'wajib_dihadiri' => ['boolean'],
        ];
    }

    protected function validasiInstruksi(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['instruksi', 'instruksi.*', 'lainnya', 'instruksi_lainnya'])) {
                return;
            }

            if (empty($this->input('instruksi')) && ! ($this->boolean('lainnya') && $this->filled('instruksi_lainnya'))) {
                $validator->errors()->add('instruksi', 'Pilih minimal satu instruksi atau isi instruksi Lainnya.');
            }
        });
    }
}
