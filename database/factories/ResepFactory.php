<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resep>
 */
class ResepFactory extends Factory
{
    protected $model = Resep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fasilitas_id' => Fasilitas::factory(),
            'nomor' => 'RSP'.fake()->unique()->numerify('######'),
            'tanggal' => now()->toDateString(),
            'dokter_id' => User::factory(),
            'pasien_ref' => 'PSN-'.fake()->numerify('#####'),
            'jenis_layanan' => 'rawat_jalan',
            'status' => Resep::STATUS_DRAF,
            'catatan' => null,
        ];
    }

    public function ditelaah(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Resep::STATUS_DITELAAH]);
    }

    public function diserahkan(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Resep::STATUS_DISERAHKAN]);
    }
}
