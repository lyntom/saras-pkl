<?php

namespace App\Models;

use Database\Factories\SuratKeluarFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeluar extends Model
{
    /** @use HasFactory<SuratKeluarFactory> */
    use HasFactory;

    protected $fillable = [
        'nomor_surat',
        'tanggal_surat',
        'instansi_tujuan',
        'perihal',
        'bidang_pembuat_id',
        'diminta_oleh',
        'file_dokumen',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
        ];
    }

    public function bidangPembuat(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_pembuat_id');
    }

    public function dimintaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diminta_oleh');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * URL streaming/unduh berkas fisik surat keluar.
     */
    public function getFileUrlAttribute(): ?string
    {
        return ($this->file_dokumen && $this->getKey()) ? route('dokumen.surat-keluar', $this) : null;
    }

    /**
     * Cek apakah berkas dokumen surat keluar tersedia.
     */
    public function hasFile(): bool
    {
        return ! empty($this->file_dokumen);
    }
}
