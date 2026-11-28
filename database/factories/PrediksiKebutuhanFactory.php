<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Obat;
use App\Models\PrediksiKebutuhan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrediksiKebutuhan>
 */
class PrediksiKebutuhanFactory extends Factory
{
    protected $model = PrediksiKebutuhan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obat_id' => Obat::factory(),
            'fasilitas_id' => Fasilitas::factory(),
            'periode_prediksi' => now()->addMonth()->startOfMonth()->toDateString(),
            'prediksi_jumlah' => fake()->numberBetween(50, 900),
            'confidence' => fake()->randomFloat(2, 60, 99),
            'metode' => 'exponential_smoothing',
            'faktor_pendorong' => fake()->optional()->randomElement(['tren naik', 'musiman', 'stabil']),
            'dihitung_at' => now(),
        ];
    }

    public function estimasiRendah(): static
    {
        return $this->state(fn (array $attributes): array => ['confidence' => 45.50]);
    }
}
