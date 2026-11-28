<?php

namespace Database\Factories;

use App\Models\LokasiPenyimpanan;
use App\Models\Retur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Retur>
 */
class ReturFactory extends Factory
{
    protected $model = Retur::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory(),
            'nomor' => 'RTR'.fake()->unique()->numerify('######'),
            'tanggal' => now()->toDateString(),
            'jenis' => Retur::JENIS_UNIT_KE_GUDANG,
            'status' => Retur::STATUS_DRAF,
            'alasan' => 'Kelebihan stok unit.',
        ];
    }

    public function keSupplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => Retur::JENIS_GUDANG_KE_SUPPLIER,
            'alasan' => 'Mendekati kedaluwarsa.',
        ]);
    }
}
