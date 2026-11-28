<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengiriman>
 */
class PengirimanFactory extends Factory
{
    protected $model = Pengiriman::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'KRM'.fake()->unique()->numerify('######'),
            'permintaan_id' => Permintaan::factory(),
            'lokasi_asal_id' => LokasiPenyimpanan::factory(),
            'fasilitas_tujuan_id' => Fasilitas::factory(),
            'tanggal_kirim' => now()->toDateString(),
            'tanggal_terima' => null,
            'status' => Pengiriman::STATUS_DISIAPKAN,
            'kurir' => fake()->name(),
            'nomor_resi' => fake()->optional()->numerify('RESI########'),
            'dikirim_oleh' => User::factory(),
            'diterima_oleh' => null,
        ];
    }

    public function dikirim(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Pengiriman::STATUS_DIKIRIM]);
    }

    public function diterima(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Pengiriman::STATUS_DITERIMA,
            'tanggal_terima' => now()->toDateString(),
            'diterima_oleh' => User::factory(),
        ]);
    }
}
