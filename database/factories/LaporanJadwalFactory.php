<?php

namespace Database\Factories;

use App\Models\LaporanJadwal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaporanJadwal>
 */
class LaporanJadwalFactory extends Factory
{
    protected $model = LaporanJadwal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pengguna_id' => User::factory(),
            'jenis' => LaporanJadwal::JENIS_BULANAN,
            'frekuensi' => 'bulanan',
            'penerima' => [fake()->safeEmail(), fake()->safeEmail()],
            'format' => LaporanJadwal::FORMAT_PDF,
            'aktif' => true,
            'next_run_at' => now()->addMonth()->startOfMonth(),
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }

    public function jatuhTempo(): static
    {
        return $this->state(fn (array $attributes): array => ['next_run_at' => now()->subHour()]);
    }
}
