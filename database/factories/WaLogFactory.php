<?php

namespace Database\Factories;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusKirim;
use App\Models\User;
use App\Models\WaLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaLog>
 */
class WaLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nomor_tujuan' => fake()->numerify('08##########'),
            'isi_pesan' => fake()->sentence(),
            'jenis_notifikasi' => fake()->randomElement(JenisNotifikasi::cases()),
            'status_kirim' => fake()->randomElement(StatusKirim::cases()),
            'waktu_kirim' => now(),
        ];
    }

    /** State: pengiriman berhasil. */
    public function berhasil(): static
    {
        return $this->state(fn () => ['status_kirim' => StatusKirim::Berhasil]);
    }

    /** State: pengiriman gagal. */
    public function gagal(): static
    {
        return $this->state(fn () => ['status_kirim' => StatusKirim::Gagal]);
    }
}
