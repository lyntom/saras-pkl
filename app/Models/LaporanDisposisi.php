<?php

namespace App\Models;

use Database\Factories\LaporanDisposisiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanDisposisi extends Model
{
    /** @use HasFactory<LaporanDisposisiFactory> */
    use HasFactory;

    protected $fillable = [
        'disposisi_id',
        'uraian_hasil',
        'dilaporkan_oleh',
    ];

    public function disposisi(): BelongsTo
    {
        return $this->belongsTo(Disposisi::class);
    }

    public function dilaporkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilaporkan_oleh');
    }

    /** Lampiran bukti (boleh lebih dari satu file). */
    public function files(): HasMany
    {
        return $this->hasMany(LaporanDisposisiFile::class);
    }
}
