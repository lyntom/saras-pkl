<?php

namespace Database\Factories;

use App\Models\Instruksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instruksi>
 */
class InstruksiFactory extends Factory
{
    protected $model = Instruksi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_instruksi' => fake()->unique()->words(3, true),
            'aktif' => true,
        ];
    }

    /** Instruksi yang di-nonaktifkan (disembunyikan dari checklist). */
    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => ['aktif' => false]);
    }
}
