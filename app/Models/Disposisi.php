<?php

namespace App\Models;

use App\Enums\StatusDisposisi;
use Database\Factories\DisposisiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Satu baris Disposisi = satu node/langkah dalam pohon disposisi.
 *
 * Pohon dibentuk lewat kolom parent_id yang menunjuk ke Disposisi lain:
 *   - parent_id = null  → disposisi awal dari Kadis (node akar)
 *   - parent_id = X     → sub-disposisi, hasil penerusan dari node X
 *
 * Rantai khas: Kadis (akar) → Sekretaris → Kabid/Kasubbag → Jafung/Staf.
 * Relasi parent()/children() di bawah memodelkan pohon ini secara eksplisit.
 */
class Disposisi extends Model
{
    /** @use HasFactory<DisposisiFactory> */
    use HasFactory;

    protected $fillable = [
        'surat_masuk_id',
        'parent_id',
        'dari_user_id',
        'kepada_user_id',
        'catatan_arahan',
        'wajib_dihadiri',
        'instruksi_lainnya',
        'status',
        'tanggal_disposisi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusDisposisi::class,
            'wajib_dihadiri' => 'boolean',
            'tanggal_disposisi' => 'datetime',
        ];
    }

    // ---------- Relasi pohon (self-referencing) ----------

    /** Label instruksi yang sama untuk pohon, cetak, dan notifikasi. */
    public function labelInstruksi(): array
    {
        $labels = $this->instruksis->pluck('nama_instruksi')->all();
        if ($this->wajib_dihadiri) {
            $labels[] = 'Wajib dihadiri';
        }
        if (filled($this->instruksi_lainnya)) {
            $labels[] = 'Lainnya: '.$this->instruksi_lainnya;
        }

        return $labels;
    }

    /** Node akar yang dipilih Kadis untuk ditangani sendiri. */
    public function ditanganiLangsung(): bool
    {
        return $this->dari_user_id === $this->kepada_user_id;
    }

    /** Node induk (disposisi yang meneruskan ke node ini). Null bila ini disposisi awal Kadis. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Disposisi::class, 'parent_id');
    }

    /** Node-node anak (sub-disposisi yang diteruskan dari node ini). */
    public function children(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'parent_id');
    }

    /**
     * Muat seluruh subtree secara rekursif dalam satu relasi, lengkap dengan
     * data tampilan tiap node (pengirim, penerima, instruksi). Berguna untuk
     * merender pohon disposisi penuh tanpa query berulang (hindari N+1).
     */
    public function childrenRecursive(): HasMany
    {
        return $this->children()->with(['dariUser', 'kepadaUser', 'instruksis', 'laporan.files', 'laporan.dilaporkanOleh', 'childrenRecursive']);
    }

    // ---------- Relasi lain ----------

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function dariUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dari_user_id');
    }

    public function kepadaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kepada_user_id');
    }

    /** Checklist instruksi yang dipilih pimpinan pada node ini. */
    public function instruksis(): BelongsToMany
    {
        return $this->belongsToMany(Instruksi::class, 'disposisi_instruksi');
    }

    /** Laporan hasil pelaksanaan (1-1); ada begitu staf mengisi laporan. */
    public function laporan(): HasOne
    {
        return $this->hasOne(LaporanDisposisi::class);
    }
}
