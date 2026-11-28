<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Stok;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    protected $model = Batch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stok_id' => Stok::factory(),
            'nomor_batch' => 'BTH'.fake()->unique()->numerify('######'),
            'tanggal_expired' => now()->addYear()->toDateString(),
            'jumlah' => fake()->numberBetween(1, 500),
            'harga_satuan' => fake()->randomFloat(2, 500, 100000),
            'diterima_at' => now()->subMonths(2)->toDateString(),
        ];
    }

    public function kedaluwarsa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tanggal_expired' => now()->subDay()->toDateString(),
        ]);
    }

    public function hampirKedaluwarsa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tanggal_expired' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function habis(): static
    {
        return $this->state(fn (array $attributes): array => ['jumlah' => 0]);
    }
}
