<?php

namespace Database\Factories;

use App\Models\Disposisi;
use App\Models\LaporanDisposisi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaporanDisposisi>
 */
class LaporanDisposisiFactory extends Factory
{
    protected $model = LaporanDisposisi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'disposisi_id' => Disposisi::factory(),
            'uraian_hasil' => fake()->paragraph(),
            'dilaporkan_oleh' => User::factory(),
        ];
    }
}
