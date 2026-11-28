<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\PenggunaFasilitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PenggunaFasilitas>
 */
class PenggunaFasilitasFactory extends Factory
{
    protected $model = PenggunaFasilitas::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'fasilitas_id' => Fasilitas::factory(),
            'aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
