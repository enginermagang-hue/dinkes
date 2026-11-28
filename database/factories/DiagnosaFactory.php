<?php

namespace Database\Factories;

use App\Models\Diagnosa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Diagnosa>
 */
class DiagnosaFactory extends Factory
{
    protected $model = Diagnosa::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => Str::upper(fake()->unique()->bothify('?###')),
            'nama' => fake()->sentence(3),
            'kategori' => fake()->randomElement(['Infeksi', 'Kardiovaskular', 'Endokrin', 'Respirasi']),
            'aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
