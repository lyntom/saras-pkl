<?php

namespace App\Http\Requests\Undangan;

/**
 * Pengelola surat hanya mengubah detail agenda; peserta dan tujuan tetap.
 */
class UpdateUndanganRequest extends StoreUndanganRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'diteruskan_ke' => ['missing']];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'diteruskan_ke.missing' => 'Tujuan penerusan undangan tidak dapat diubah.'];
    }
}
