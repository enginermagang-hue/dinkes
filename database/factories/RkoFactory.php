<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Rko;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rko>
 */
class RkoFactory extends Factory
{
    protected $model = Rko::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'RKO'.fake()->unique()->numerify('######'),
            'fasilitas_id' => Fasilitas::factory(),
            'periode' => now()->startOfQuarter()->toDateString(),
            'status' => Rko::STATUS_DRAF,
            'versi' => 1,
            'diajukan_oleh' => User::factory(),
            'disetujui_oleh' => null,
        ];
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Rko::STATUS_DISETUJUI,
            'disetujui_oleh' => User::factory(),
        ]);
    }
}
