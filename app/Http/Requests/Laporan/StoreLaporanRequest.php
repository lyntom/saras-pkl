<?php

namespace App\Http\Requests\Laporan;

use App\Models\Disposisi;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengisian laporan hasil pelaksanaan disposisi (PRD Modul 4.6).
 *
 * Diisi oleh penerima sebuah node disposisi setelah tugas dikerjakan:
 * uraian tertulis + berkas bukti (boleh lebih dari satu file). Setelah
 * tersimpan, controller menandai node itu → Selesai.
 */
class StoreLaporanRequest extends FormRequest
{
    /**
     * Otorisasi per-instance lewat DisposisiPolicy::lapor
     * (hanya penerima node & node belum selesai).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('isi_laporan') && ! $this->has('uraian_hasil')) {
            $this->merge(['uraian_hasil' => $this->input('isi_laporan')]);
        }

        $uploaded = $this->file('lampiran')
            ?? $this->file('files')
            ?? $this->file('file_laporan')
            ?? $this->file('file');

        if ($uploaded !== null) {
            $files = is_array($uploaded) ? $uploaded : [$uploaded];
            $validFiles = array_filter($files, fn ($f) => $f && $f->isValid());
            if (! empty($validFiles)) {
                $this->files->set('lampiran', array_values($validFiles));
            }
        }
    }

    public function authorize(): bool
    {
        $disposisi = $this->route('disposisi')
            ?? ($this->has('disposisi_id') ? Disposisi::find($this->input('disposisi_id')) : null)
            ?? Disposisi::where('kepada_user_id', $this->user()?->id)->latest('tanggal_disposisi')->first();

        return $disposisi instanceof Disposisi
            && ($this->user()?->can('lapor', $disposisi) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Batas & tipe berkas mengikuti config bersama (PDF, maks 5 MB).
        $maxKb = config('saras.upload.max_size_kb');
        $mime = implode(',', config('saras.upload.mime'));

        return [
            'uraian_hasil' => ['required', 'string'],
            // Lampiran bukti wajib (Skenario 5), tapi boleh banyak file sekaligus.
            'lampiran' => ['nullable', 'array'],
            'lampiran.*' => ['file', "mimes:$mime", "max:$maxKb"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lampiran.*.mimes' => 'Setiap berkas bukti harus berformat PDF.',
            'lampiran.*.max' => 'Ukuran tiap berkas bukti maksimal 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'uraian_hasil' => 'uraian hasil',
            'lampiran' => 'berkas bukti',
        ];
    }
}
