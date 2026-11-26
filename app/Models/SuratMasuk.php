<?php

namespace App\Models;

use App\Enums\KategoriSurat;
use App\Enums\SifatSurat;
use App\Enums\StatusSurat;
use Database\Factories\SuratMasukFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SuratMasuk extends Model
{
    /** @use HasFactory<SuratMasukFactory> */
    use HasFactory;

    protected $fillable = [
        'nomor_surat_asal',
        'tanggal_surat',
        'tanggal_diterima',
        'asal_instansi',
        'perihal',
        'kategori',
        'file_scan',
        'sifat_surat',
        'status',
        'diteruskan_ke',
        'dicatat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_diterima' => 'date',
            'kategori' => KategoriSurat::class,
            'sifat_surat' => SifatSurat::class,
            'status' => StatusSurat::class,
        ];
    }

    // ---------- Relasi ----------

    /** Arsiparis pencatat surat. */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /** Kadis tujuan penerusan. */
    public function diteruskanKe(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diteruskan_ke');
    }

    /** Detail undangan (hanya ada bila kategori = undangan). */
    public function undangan(): HasOne
    {
        return $this->hasOne(Undangan::class);
    }

    /** Semua node disposisi terkait surat ini (seluruh pohon). */
    public function disposisis(): HasMany
    {
        return $this->hasMany(Disposisi::class);
    }

    /** Disposisi awal dari Kadis (node akar: parent_id null). */
    public function disposisiAwal(): HasOne
    {
        return $this->hasOne(Disposisi::class)->whereNull('parent_id');
    }

    /** Semua penerima disposisi awal, termasuk percabangan dari Kadis. */
    public function disposisiAkar(): HasMany
    {
        return $this->hasMany(Disposisi::class)->whereNull('parent_id')->orderBy('id');
    }

    // ---------- Accessor & Helper Berkas ----------

    /**
     * Alias accessor agar $suratMasuk->file_surat kompatibel dengan kolom file_scan.
     */
    public function getFileSuratAttribute(): ?string
    {
        return $this->file_scan;
    }

    /**
     * URL streaming/unduh berkas fisik surat masuk.
     */
    public function getFileUrlAttribute(): ?string
    {
        return ($this->file_scan && $this->getKey()) ? route('dokumen.surat-masuk', $this) : null;
    }

    /**
     * Cek apakah berkas fisik scan tersedia.
     */
    public function hasFile(): bool
    {
        return ! empty($this->file_scan);
    }
}
