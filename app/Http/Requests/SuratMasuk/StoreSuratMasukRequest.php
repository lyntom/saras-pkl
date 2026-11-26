<?php

namespace App\Http\Requests\SuratMasuk;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\StatusUser;
use App\Support\BatasTanggalSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratMasukRequest extends FormRequest
{
    /**
     * Otorisasi lewat Gate 'kelola-surat' (khusus Arsiparis).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('nomor_surat') && ! $this->has('nomor_surat_asal')) {
            $this->merge(['nomor_surat_asal' => $this->input('nomor_surat')]);
        }
        if ($this->hasFile('file_surat') && ! $this->hasFile('file_scan')) {
            $this->files->set('file_scan', $this->file('file_surat'));
        }
        $this->siapkanKategori();
    }

    protected function siapkanKategori(): void
    {
        // Pencatatan surat masuk selalu Umum; agenda memakai alur Undangan.
        $this->merge(['kategori' => KategoriSurat::Umum->value]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('kelola-surat') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = config('saras.upload.max_size_kb');
        $hariIni = BatasTanggalSurat::hariIni();
        $tanggalSurat = ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$hariIni];
        if (! $this->boolean('dokumen_lama')) {
            $tanggalSurat[] = 'after_or_equal:'.BatasTanggalSurat::minimalMasuk();
        }

        return [
            'nomor_surat_asal' => ['required', 'string', 'max:100'],
            'tanggal_surat' => $tanggalSurat,
            'tanggal_diterima' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$hariIni, 'after_or_equal:tanggal_surat'],
            'dokumen_lama' => ['sometimes', 'boolean'],
            'asal_instansi' => ['required', 'string', 'max:150'],
            'perihal' => ['required', 'string'],
            'kategori' => ['required', Rule::in([KategoriSurat::Umum->value])],
            // PDF, maks 5 MB (PRD Bagian 7). File opsional saat pencatatan awal.
            'file_scan' => ['nullable', 'file', 'mimes:pdf', "max:$maxKb"],
            // Kadis tujuan penerusan; harus benar-benar Kepala Dinas bila diisi.
            // Dibatasi role agar surat tak nyangkut: hanya Kadis yang bisa
            // membuat disposisi awal (lihat SuratMasukPolicy::buatDisposisiAwal).
            'diteruskan_ke' => ['nullable', Rule::exists('users', 'id')
                ->where('role', Role::KepalaDinas->value)
                ->where('status', StatusUser::Aktif->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_surat.date_format' => 'Tanggal surat harus berupa tanggal yang valid (tahun-bulan-hari).',
            'tanggal_surat.before_or_equal' => 'Tanggal surat tidak boleh melewati hari ini (WITA).',
            'tanggal_surat.after_or_equal' => 'Tanggal surat paling lama '.config('saras.tanggal_surat.masuk_toleransi_tahun', 2).' tahun ke belakang. Pilih Dokumen lama untuk mencatat arsip yang lebih lama.',
            'tanggal_diterima.date_format' => 'Tanggal diterima harus berupa tanggal yang valid (tahun-bulan-hari).',
            'tanggal_diterima.before_or_equal' => 'Tanggal diterima tidak boleh melewati hari ini (WITA).',
            'tanggal_diterima.after_or_equal' => 'Tanggal diterima tidak boleh sebelum tanggal surat.',
            'dokumen_lama.boolean' => 'Pilihan Dokumen lama tidak valid.',
            'file_scan.mimes' => 'File scan harus berformat PDF.',
            'file_scan.max' => 'Ukuran file scan maksimal 5 MB.',
            'diteruskan_ke.exists' => 'Tujuan penerusan harus seorang Kepala Dinas yang aktif.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nomor_surat_asal' => 'nomor surat asal',
            'tanggal_surat' => 'tanggal surat',
            'tanggal_diterima' => 'tanggal diterima',
            'asal_instansi' => 'asal instansi',
            'diteruskan_ke' => 'tujuan penerusan',
        ];
    }
}
