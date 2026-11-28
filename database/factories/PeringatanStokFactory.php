<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Fasilitas;
use App\Models\Obat;
use App\Models\PeringatanStok;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeringatanStok>
 */
class PeringatanStokFactory extends Factory
{
    protected $model = PeringatanStok::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obat_id' => Obat::factory(),
            'fasilitas_id' => Fasilitas::factory(),
            'jenis' => PeringatanStok::JENIS_STOK,
            'tingkat' => PeringatanStok::TINGKAT_WASPADA,
            'referensi_id' => null,
            'status' => PeringatanStok::STATUS_AKTIF,
            'dibuat_at' => now(),
        ];
    }

    public function kedaluwarsa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => PeringatanStok::JENIS_KEDALUWARSA,
            'tingkat' => PeringatanStok::TINGKAT_KRITIS,
            'referensi_id' => Batch::factory(),
        ]);
    }

    public function kosong(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tingkat' => PeringatanStok::TINGKAT_KOSONG,
        ]);
    }
}
