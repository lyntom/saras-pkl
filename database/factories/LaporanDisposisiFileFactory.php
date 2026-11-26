<?php

namespace Database\Factories;

use App\Models\LaporanDisposisi;
use App\Models\LaporanDisposisiFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaporanDisposisiFile>
 */
class LaporanDisposisiFileFactory extends Factory
{
    protected $model = LaporanDisposisiFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'laporan_disposisi_id' => LaporanDisposisi::factory(),
            'file_path' => 'laporan-disposisi/'.fake()->uuid().'.pdf',
            'keterangan' => fake()->optional()->words(3, true),
        ];
    }
}
