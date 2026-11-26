<?php

namespace Database\Factories;

use App\Enums\KategoriSurat;
use App\Enums\StatusSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuratMasuk>
 */
class SuratMasukFactory extends Factory
{
    protected $model = SuratMasuk::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggalSurat = fake()->dateTimeBetween('-1 month', 'now');

        return [
            'nomor_surat_asal' => fake()->numerify('###/UND/####'),
            'tanggal_surat' => $tanggalSurat,
            'tanggal_diterima' => fake()->dateTimeBetween($tanggalSurat, 'now'),
            'asal_instansi' => fake()->company(),
            'perihal' => fake()->sentence(),
            'kategori' => KategoriSurat::Umum,
            'file_scan' => null,
            'sifat_surat' => null,
            'status' => StatusSurat::Baru,
            'diteruskan_ke' => null,
            // Pencatat default: arsiparis dibuat on-the-fly bila tidak dioverride.
            'dicatat_oleh' => User::factory(),
        ];
    }
}
