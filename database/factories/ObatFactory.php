<?php

namespace Database\Factories;

use App\Models\KategoriObat;
use App\Models\Obat;
use App\Models\Satuan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Obat>
 */
class ObatFactory extends Factory
{
    protected $model = Obat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => 'OBT'.fake()->unique()->numerify('#####'),
            'nama_generik' => fake()->randomElement([
                'Parasetamol', 'Amoxicillin', 'Ibuprofen', 'Amlodipin', 'Metformin', 'Vitamin B Complex',
            ]).' '.fake()->randomElement(['500mg', '250mg', '400mg', '10mg']),
            'nama_merek' => fake()->optional()->company(),
            'kategori_obat_id' => KategoriObat::factory(),
            'satuan_id' => Satuan::factory(),
            'bentuk_sediaan' => fake()->randomElement(['Tablet', 'Kapsul', 'Sirup', 'Injeksi']),
            'kekuatan' => fake()->randomElement(['500 mg', '250 mg', '100 mg/ml']),
            'golongan' => Obat::GOLONGAN_KERAS,
            'nomor_izin_edar' => fake()->optional()->bothify('DKL##########'),
            'konversi_kemasan' => fake()->numberBetween(1, 100),
            'satuan_kemasan' => fake()->randomElement(['Strip', 'Box', 'Dus']),
            'kondisi_simpan' => fake()->randomElement(['Suhu ruang', 'Sejuk', 'Lemari pendingin']),
            'lead_time_hari' => fake()->numberBetween(3, 30),
            'aktif' => true,
        ];
    }

    public function bmhp(): static
    {
        return $this->state(fn (array $attributes): array => [
            'golongan' => Obat::GOLONGAN_BMHP,
            'bentuk_sediaan' => 'Alat Kesehatan',
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
