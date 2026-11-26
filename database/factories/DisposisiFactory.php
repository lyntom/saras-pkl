<?php

namespace Database\Factories;

use App\Enums\StatusDisposisi;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Disposisi>
 */
class DisposisiFactory extends Factory
{
    protected $model = Disposisi::class;

    /**
     * State default = disposisi awal (node akar): parent_id null, status diteruskan.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'surat_masuk_id' => SuratMasuk::factory(),
            'parent_id' => null,
            'dari_user_id' => User::factory(),
            'kepada_user_id' => User::factory(),
            'catatan_arahan' => fake()->optional()->sentence(),
            'status' => StatusDisposisi::Diteruskan,
            'tanggal_disposisi' => now(),
        ];
    }

    /**
     * Jadikan node ini sub-disposisi (anak) dari node lain.
     * Surat masuk otomatis ikut parent agar tetap satu pohon.
     */
    public function anakDari(Disposisi $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
            'surat_masuk_id' => $parent->surat_masuk_id,
        ]);
    }
}
