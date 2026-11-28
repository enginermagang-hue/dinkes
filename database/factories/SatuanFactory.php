<?php

namespace Database\Factories;

use App\Models\Satuan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Satuan>
 */
class SatuanFactory extends Factory
{
    protected $model = Satuan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->randomElement(['Tablet', 'Kapsul', 'Botol', 'Vial', 'Ampul', 'Strip', 'Tube']);

        return [
            'kode' => Str::upper(Str::substr($nama, 0, 3)).fake()->unique()->numerify('###'),
            'nama' => $nama,
            'aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
