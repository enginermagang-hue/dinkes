<?php

namespace Database\Factories;

use App\Models\LokasiPenyimpanan;
use App\Models\Pemusnahan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pemusnahan>
 */
class PemusnahanFactory extends Factory
{
    protected $model = Pemusnahan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory(),
            'nomor' => 'PMS'.fake()->unique()->numerify('######'),
            'tanggal' => now()->toDateString(),
            'alasan' => fake()->randomElement(['kedaluwarsa', 'rusak', 'kemasan penyok']),
            'status' => Pemusnahan::STATUS_DRAF,
            'berita_acara_path' => null,
            'disetujui_oleh' => null,
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Pemusnahan::STATUS_SELESAI,
            'berita_acara_path' => 'berita-acara/pemusnahan.pdf',
            'disetujui_oleh' => User::factory(),
        ]);
    }
}
