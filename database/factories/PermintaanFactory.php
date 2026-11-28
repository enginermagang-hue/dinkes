<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permintaan>
 */
class PermintaanFactory extends Factory
{
    protected $model = Permintaan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'PMT'.fake()->unique()->numerify('######'),
            'fasilitas_id' => Fasilitas::factory(),
            'periode' => now()->startOfMonth()->toDateString(),
            'status' => Permintaan::STATUS_DRAF,
            'prioritas' => fake()->numberBetween(1, 4),
            'diajukan_oleh' => User::factory(),
            'disetujui_oleh' => null,
        ];
    }

    public function diajukan(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Permintaan::STATUS_DIAJUKAN]);
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Permintaan::STATUS_DISETUJUI,
            'disetujui_oleh' => User::factory(),
        ]);
    }
}
