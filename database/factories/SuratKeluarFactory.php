<?php

namespace Database\Factories;

use App\Models\Bidang;
use App\Models\SuratKeluar;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuratKeluar>
 */
class SuratKeluarFactory extends Factory
{
    protected $model = SuratKeluar::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Nomor unik acak untuk keperluan test; di aplikasi nyata diisi generator.
            'nomor_surat' => fake()->unique()->numerify('005/###/KP-DISPERKIM/IX/2026'),
            'tanggal_surat' => fake()->dateTimeBetween('-1 month', 'now'),
            'instansi_tujuan' => fake()->company(),
            'perihal' => fake()->sentence(),
            'bidang_pembuat_id' => Bidang::factory(),
            'diminta_oleh' => null,
            'file_dokumen' => null,
            'dibuat_oleh' => User::factory(),
        ];
    }
}
