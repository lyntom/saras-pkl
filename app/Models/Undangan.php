<?php

namespace App\Models;

use App\Enums\JenisPelaksanaan;
use Database\Factories\UndanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Undangan extends Model
{
    /** @use HasFactory<UndanganFactory> */
    use HasFactory;

    protected $fillable = [
        'surat_masuk_id',
        'diteruskan_ke',
        'nama_acara',
        'tanggal_pelaksanaan',
        'waktu_mulai',
        'tempat_acara',
        'jenis_pelaksanaan',
        'nama_platform',
        'link_acara',
        'meeting_id',
        'passcode',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pelaksanaan' => 'date',
            'jenis_pelaksanaan' => JenisPelaksanaan::class,
            'pesertas_count' => 'integer',
        ];
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function diteruskanKe(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diteruskan_ke');
    }

    /** Daftar peserta yang ditugaskan hadir + status konfirmasinya. */
    public function pesertas(): HasMany
    {
        return $this->hasMany(UndanganPeserta::class)->chaperone();
    }

    /** Waktu mulai acara selalu ditafsirkan dalam WITA. */
    public function mulaiPada(): ?Carbon
    {
        if (! $this->tanggal_pelaksanaan || ! $this->waktu_mulai) {
            return null;
        }

        return Carbon::parse($this->tanggal_pelaksanaan->format('Y-m-d').' '.$this->waktu_mulai, 'Asia/Makassar');
    }

    public function sudahLewat(): bool
    {
        $mulai = $this->mulaiPada();

        return $mulai !== null && Carbon::now('Asia/Makassar')->greaterThan($mulai);
    }

    /**
     * Acara ini butuh detail daring (platform/link)? True untuk online & hybrid.
     * Dipakai untuk menampilkan/mewajibkan field platform di form & tampilan.
     */
    public function daring(): bool
    {
        return $this->jenis_pelaksanaan !== JenisPelaksanaan::Offline;
    }
}
