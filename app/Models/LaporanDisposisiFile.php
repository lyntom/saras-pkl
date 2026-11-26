<?php

namespace App\Models;

use Database\Factories\LaporanDisposisiFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanDisposisiFile extends Model
{
    /** @use HasFactory<LaporanDisposisiFileFactory> */
    use HasFactory;

    protected $fillable = [
        'laporan_disposisi_id',
        'file_path',
        'keterangan',
    ];

    public function laporanDisposisi(): BelongsTo
    {
        return $this->belongsTo(LaporanDisposisi::class);
    }

    /**
     * URL streaming/unduh berkas bukti laporan.
     */
    public function getFileUrlAttribute(): ?string
    {
        return ($this->file_path && $this->getKey()) ? route('dokumen.laporan-file', $this) : null;
    }

    /**
     * Apakah berkas ini merupakan gambar (foto dokumentasi, dsb).
     */
    public function isImage(): bool
    {
        $ext = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true);
    }

    /**
     * Apakah berkas ini merupakan dokumen PDF.
     */
    public function isPdf(): bool
    {
        $ext = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));

        return $ext === 'pdf';
    }

    /**
     * Ekstensi file huruf kecil.
     */
    public function extension(): string
    {
        return strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));
    }
}
