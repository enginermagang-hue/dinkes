<?php

namespace Database\Factories;

use App\Models\KategoriObat;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KategoriObat>
 */
class KategoriObatFactory extends Factory
{
    protected $model = KategoriObat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->randomElement(['Antibiotik', 'Analgesik', 'Antihipertensi', 'Vitamin', 'Antidiabetik']);

        return [
            'kode' => Str::upper(Str::substr($nama, 0, 4)).fake()->unique()->numerify('##'),
            'nama' => $nama,
            'aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
