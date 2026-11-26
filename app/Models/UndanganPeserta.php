<?php

namespace App\Models;

use App\Enums\StatusKehadiran;
use Database\Factories\UndanganPesertaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UndanganPeserta extends Model
{
    /** @use HasFactory<UndanganPesertaFactory> */
    use HasFactory;

    protected $table = 'undangan_pesertas';

    protected $fillable = [
        'undangan_id',
        'user_id',
        'status_kehadiran',
        'alasan_tidak_hadir',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_kehadiran' => StatusKehadiran::class,
        ];
    }

    public function undangan(): BelongsTo
    {
        return $this->belongsTo(Undangan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Sudah konfirmasi (menghadiri / tidak), bukan lagi menunggu? */
    public function sudahKonfirmasi(): bool
    {
        return $this->status_kehadiran !== StatusKehadiran::MenungguKonfirmasi;
    }

    /** Alpa hanya status tampilan; status asli dan alasan tidak diubah. */
    public function statusTampilan(): StatusKehadiran
    {
        if ($this->status_kehadiran === StatusKehadiran::MenungguKonfirmasi && $this->undangan?->sudahLewat()) {
            return StatusKehadiran::Alpa;
        }

        return $this->status_kehadiran;
    }
}
