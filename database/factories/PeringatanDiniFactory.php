<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Obat;
use App\Models\PeringatanDini;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeringatanDini>
 */
class PeringatanDiniFactory extends Factory
{
    protected $model = PeringatanDini::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obat_id' => Obat::factory(),
            'fasilitas_id' => Fasilitas::factory(),
            'tanggal_deteksi' => now()->toDateString(),
            'tingkat' => PeringatanDini::TINGKAT_WASPADA,
            'risk_score' => fake()->randomFloat(2, 0.4, 0.9),
            'estimasi_hari_habis' => fake()->numberBetween(3, 60),
            'rekomendasi' => 'Ajukan permintaan tambahan.',
            'ditindaklanjuti' => false,
        ];
    }

    public function kritis(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tingkat' => PeringatanDini::TINGKAT_KRITIS,
            'risk_score' => 0.95,
            'estimasi_hari_habis' => 2,
        ]);
    }

    public function ditindaklanjuti(): static
    {
        return $this->state(fn (array $attributes): array => ['ditindaklanjuti' => true]);
    }
}
