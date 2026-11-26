<?php

namespace App\Models;

use Database\Factories\BidangFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bidang extends Model
{
    /** @use HasFactory<BidangFactory> */
    use HasFactory;

    protected $fillable = [
        'nama_bidang',
        'kode_bidang',
    ];

    public function subBagians(): HasMany
    {
        return $this->hasMany(SubBagian::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function suratKeluars(): HasMany
    {
        return $this->hasMany(SuratKeluar::class, 'bidang_pembuat_id');
    }
}
