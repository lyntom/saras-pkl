<?php

namespace App\Http\Requests\Undangan;

use App\Enums\JenisPelaksanaan;
use App\Enums\Role;
use App\Enums\StatusUser;
use App\Support\BatasTanggalUndangan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Validasi detail undangan dan penerusan ke Kepala Dinas aktif.
 *
 * Dipakai bersama oleh store & update (UpdateUndanganRequest mewarisi kelas ini).
 * Otorisasi: hanya Arsiparis (Gate 'kelola-surat'). Precondition surat
 * (kategori = undangan, belum ada undangan) dicek di controller karena itu
 * soal keadaan data, bukan hak akses.
 */
class StoreUndanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-surat') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('nama_agenda') && ! $this->filled('nama_acara')) {
            $merge['nama_acara'] = $this->nama_agenda;
        }

        if ($this->has('jenis_agenda') && ! $this->filled('jenis_pelaksanaan')) {
            $merge['jenis_pelaksanaan'] = strtolower((string) $this->jenis_agenda);
        }

        if ($this->has('tempat_pelaksanaan') && ! $this->filled('tempat_acara')) {
            $merge['tempat_acara'] = $this->tempat_pelaksanaan;
        }

        if ($this->has('link_pertemuan') && ! $this->filled('link_acara')) {
            $merge['link_acara'] = $this->link_pertemuan;
        }

        if ($this->has('tanggal_waktu') && $this->tanggal_waktu) {
            $parts = explode('T', (string) $this->tanggal_waktu);
            if (count($parts) === 2) {
                if (! $this->filled('tanggal_pelaksanaan')) {
                    $merge['tanggal_pelaksanaan'] = $parts[0];
                }
                if (! $this->filled('waktu_mulai')) {
                    $merge['waktu_mulai'] = substr($parts[1], 0, 5);
                }
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_acara' => ['required', 'string', 'max:150'],
            'tanggal_pelaksanaan' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.BatasTanggalUndangan::hariIni(), 'before_or_equal:'.BatasTanggalUndangan::maksimal()],
            // Jam bebas 00:00–23:59, termasuk jam yang sudah lewat hari ini.
            'waktu_mulai' => ['bail', 'required', 'date_format:H:i'],
            'tempat_acara' => ['required', 'string', 'max:200'],
            'jenis_pelaksanaan' => ['required', new Enum(JenisPelaksanaan::class)],

            // Field daring wajib bila acara online/hybrid, opsional bila offline.
            'nama_platform' => ['nullable', 'required_if:jenis_pelaksanaan,online,hybrid', 'string', 'max:50'],
            'link_acara' => ['nullable', 'required_if:jenis_pelaksanaan,online,hybrid', 'url', 'max:255'],
            'meeting_id' => ['nullable', 'string', 'max:50'],
            'passcode' => ['nullable', 'string', 'max:50'],

            'diteruskan_ke' => ['bail', 'required', 'integer', Rule::exists('users', 'id')
                ->where('status', StatusUser::Aktif->value)
                ->where('role', Role::KepalaDinas->value)],
            'peserta' => ['missing'],
            'peserta_user_ids' => ['missing'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_pelaksanaan.date_format' => 'Tanggal pelaksanaan harus berupa tanggal yang valid (YYYY-MM-DD).',
            'tanggal_pelaksanaan.after_or_equal' => 'Tanggal pelaksanaan tidak boleh sebelum hari ini (WITA).',
            'tanggal_pelaksanaan.before_or_equal' => 'Tanggal pelaksanaan maksimal '.config('saras.tanggal_undangan.toleransi_bulan', 6).' bulan ke depan dari hari ini (WITA).',
            'waktu_mulai.date_format' => 'Waktu mulai harus menggunakan format 24 jam (00:00–23:59).',
            'nama_platform.required_if' => 'Nama platform wajib diisi untuk acara online/hybrid.',
            'link_acara.required_if' => 'Link acara wajib diisi untuk acara online/hybrid.',
            'diteruskan_ke.required' => 'Pilih Kepala Dinas tujuan penerusan undangan.',
            'diteruskan_ke.exists' => 'Undangan hanya dapat diteruskan ke Kepala Dinas yang aktif.',
            'peserta.missing' => 'Peserta hanya dapat dikelola oleh Kepala Dinas tujuan undangan.',
            'peserta_user_ids.missing' => 'Peserta hanya dapat dikelola oleh Kepala Dinas tujuan undangan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_acara' => 'nama acara',
            'tanggal_pelaksanaan' => 'tanggal pelaksanaan',
            'waktu_mulai' => 'waktu mulai',
            'tempat_acara' => 'tempat acara',
            'jenis_pelaksanaan' => 'jenis pelaksanaan',
            'nama_platform' => 'nama platform',
            'link_acara' => 'link acara',
            'diteruskan_ke' => 'teruskan ke',
        ];
    }
}
