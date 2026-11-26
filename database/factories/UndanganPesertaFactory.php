<?php

namespace Database\Factories;

use App\Enums\StatusKehadiran;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UndanganPeserta>
 */
class UndanganPesertaFactory extends Factory
{
    protected $model = UndanganPeserta::class;

    /**
     * State default = peserta baru ditunjuk, belum konfirmasi kehadiran.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'undangan_id' => Undangan::factory(),
            'user_id' => User::factory(),
            'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi,
            'alasan_tidak_hadir' => null,
        ];
    }

    /** Peserta yang sudah konfirmasi menghadiri. */
    public function menghadiri(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_kehadiran' => StatusKehadiran::Menghadiri,
        ]);
    }

    /** Peserta yang menyatakan tidak hadir beserta alasannya. */
    public function tidakMenghadiri(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_kehadiran' => StatusKehadiran::TidakMenghadiri,
            'alasan_tidak_hadir' => fake()->sentence(),
        ]);
    }
}
