<?php

namespace Database\Factories;

use App\Models\Kontrak;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kontrak>
 */
class KontrakFactory extends Factory
{
    protected $model = Kontrak::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'KTR'.fake()->unique()->numerify('#####'),
            'supplier_id' => Supplier::factory(),
            'tanggal_mulai' => now()->startOfYear()->toDateString(),
            'tanggal_selesai' => now()->endOfYear()->toDateString(),
            'nilai' => fake()->randomFloat(2, 10000000, 500000000),
            'status' => Kontrak::STATUS_AKTIF,
            'file_dokumen' => null,
        ];
    }

    public function draf(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Kontrak::STATUS_DRAF]);
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Kontrak::STATUS_SELESAI]);
    }
}
