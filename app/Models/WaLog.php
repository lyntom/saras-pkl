<?php

namespace App\Models;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusKirim;
use Database\Factories\WaLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaLog extends Model
{
    /** @use HasFactory<WaLogFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nomor_tujuan',
        'isi_pesan',
        'jenis_notifikasi',
        'status_kirim',
        'waktu_kirim',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_notifikasi' => JenisNotifikasi::class,
            'status_kirim' => StatusKirim::class,
            'waktu_kirim' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
