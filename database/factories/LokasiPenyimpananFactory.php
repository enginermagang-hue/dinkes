<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LokasiPenyimpanan>
 */
class LokasiPenyimpananFactory extends Factory
{
    protected $model = LokasiPenyimpanan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fasilitas_id' => Fasilitas::factory(),
            'nama' => fake()->randomElement(['Gudang Farmasi', 'Ruang Obat', 'Instalasi Farmasi']),
            'jenis' => LokasiPenyimpanan::JENIS_GUDANG,
            'zona' => fake()->randomElement(['Zona A', 'Zona B', 'Zona C']),
            'suhu' => fake()->randomElement(['15-25 C', '2-8 C', '20-30 C']),
            'aktif' => true,
        ];
    }

    public function ruangObat(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => LokasiPenyimpanan::JENIS_RUANG_OBAT,
            'nama' => 'Ruang Obat',
        ]);
    }

    public function instalasiFarmasi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => LokasiPenyimpanan::JENIS_INSTALASI_FARMASI,
            'nama' => 'Instalasi Farmasi',
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
