<?php

namespace Database\Factories;

use App\Enums\JenisPelaksanaan;
use App\Enums\KategoriSurat;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Undangan>
 */
class UndanganFactory extends Factory
{
    protected $model = Undangan::class;

    /**
     * State default = acara offline (tatap muka) tanpa surat masuk induk.
     * Undangan mandiri memang berdiri sendiri; pakai denganSurat() untuk
     * fixtures yang menempel pada surat masuk kategori undangan.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'surat_masuk_id' => null,
            'nama_acara' => fake()->sentence(3),
            'tanggal_pelaksanaan' => fake()->dateTimeBetween('+1 day', '+1 month')->format('Y-m-d'),
            'waktu_mulai' => fake()->time('H:i:s'),
            'tempat_acara' => fake()->address(),
            'jenis_pelaksanaan' => JenisPelaksanaan::Offline,
            'nama_platform' => null,
            'link_acara' => null,
            'meeting_id' => null,
            'passcode' => null,
        ];
    }

    /**
     * Lampirkan undangan ke surat masuk kategori undangan.
     */
    public function denganSurat(): static
    {
        return $this->state(fn (array $attributes) => [
            'surat_masuk_id' => SuratMasuk::factory()->state(['kategori' => KategoriSurat::Undangan]),
        ]);
    }

    /**
     * Jadikan acara online: isi platform, link, meeting id, & passcode.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis_pelaksanaan' => JenisPelaksanaan::Online,
            'nama_platform' => 'Zoom',
            'link_acara' => fake()->url(),
            'meeting_id' => fake()->numerify('### #### ####'),
            'passcode' => fake()->bothify('??##'),
        ]);
    }
}
