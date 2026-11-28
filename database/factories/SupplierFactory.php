<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => 'SUP'.fake()->unique()->numerify('####'),
            'nama' => 'PT '.fake()->company(),
            'npwp' => fake()->numerify('##.###.###.#-###.###'),
            'alamat' => fake()->address(),
            'telepon' => fake()->numerify('0##-####-####'),
            'email' => fake()->unique()->companyEmail(),
            'kontak_person' => fake()->name(),
            'lead_time_hari' => fake()->numberBetween(3, 30),
            'aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
