<?php

namespace Database\Factories;

use App\Models\Diagnosa;
use App\Models\Fasilitas;
use App\Models\Penggunaan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penggunaan>
 */
class PenggunaanFactory extends Factory
{
    protected $model = Penggunaan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'PGN'.fake()->unique()->numerify('######'),
            'fasilitas_id' => Fasilitas::factory(),
            'resep_id' => Resep::factory(),
            'tanggal' => now()->toDateString(),
            'jenis_layanan' => Penggunaan::LAYANAN_RAWAT_JALAN,
            'diagnosa_id' => Diagnosa::factory(),
            'pasien_ref' => 'PSN-'.fake()->numerify('#####'),
            'petugas_id' => User::factory(),
        ];
    }

    public function tanpaResep(): static
    {
        return $this->state(fn (array $attributes): array => ['resep_id' => null]);
    }

    public function rawatInap(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis_layanan' => Penggunaan::LAYANAN_RAWAT_INAP]);
    }
}
