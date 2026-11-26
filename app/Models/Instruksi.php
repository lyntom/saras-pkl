<?php

namespace App\Models;

use Database\Factories\InstruksiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Instruksi extends Model
{
    /** @use HasFactory<InstruksiFactory> */
    use HasFactory;

    protected $fillable = [
        'nama_instruksi',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /** Disposisi yang memakai instruksi ini (via pivot disposisi_instruksi). */
    public function disposisis(): BelongsToMany
    {
        return $this->belongsToMany(Disposisi::class, 'disposisi_instruksi');
    }
}
