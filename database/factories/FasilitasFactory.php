<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fasilitas>
 */
class FasilitasFactory extends Factory
{
    protected $model = Fasilitas::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'kode' => 'FAS'.fake()->unique()->numerify('####'),
            'nama' => fake()->randomElement(['Puskesmas', 'RSUD', 'Pustu']).' '.fake()->city(),
            'jenis' => Fasilitas::JENIS_PUSKESMAS,
            'alamat' => fake()->address(),
            'telepon' => fake()->numerify('0##-####-####'),
            'email' => fake()->unique()->companyEmail(),
            'kepala_nama' => fake()->name(),
            'status' => Fasilitas::STATUS_AKTIF,
        ];
    }

    public function dinas(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => Fasilitas::JENIS_DINAS,
            'nama' => 'Dinas Kesehatan',
        ]);
    }

    public function rsud(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis' => Fasilitas::JENIS_RSUD]);
    }

    public function pustu(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis' => Fasilitas::JENIS_PUSTU]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Fasilitas::STATUS_NONAKTIF]);
    }

    public function anakDari(Fasilitas $induk): static
    {
        return $this->state(fn (array $attributes): array => ['parent_id' => $induk->id]);
    }
}
