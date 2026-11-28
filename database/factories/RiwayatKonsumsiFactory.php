<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Obat;
use App\Models\RiwayatKonsumsi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiwayatKonsumsi>
 */
class RiwayatKonsumsiFactory extends Factory
{
    protected $model = RiwayatKonsumsi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obat_id' => Obat::factory(),
            'fasilitas_id' => Fasilitas::factory(),
            // Periode unik per baris agar kombinasi (obat, fasilitas, periode) tidak bentrok.
            'periode' => now()->subMonths(fake()->unique()->numberBetween(0, 400))->startOfMonth()->toDateString(),
            'jumlah_keluar' => fake()->numberBetween(20, 800),
            'jumlah_pasien' => fake()->numberBetween(5, 300),
            'jumlah_stok_akhir' => fake()->numberBetween(0, 500),
            'dikunci' => false,
        ];
    }

    public function terkunci(): static
    {
        return $this->state(fn (array $attributes): array => ['dikunci' => true]);
    }

    public function bulanLalu(int $bulan = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'periode' => now()->subMonths($bulan)->startOfMonth()->toDateString(),
        ]);
    }
}
