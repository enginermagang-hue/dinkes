<?php

namespace Database\Factories;

use App\Models\Lplpo;
use App\Models\LplpoItem;
use App\Models\Obat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LplpoItem>
 */
class LplpoItemFactory extends Factory
{
    protected $model = LplpoItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $stokAwal = fake()->numberBetween(0, 300);
        $penerimaan = fake()->numberBetween(0, 200);
        $pakai = fake()->numberBetween(0, 150);
        $stokAkhir = max(0, $stokAwal + $penerimaan - $pakai);
        $minta = fake()->numberBetween(10, 300);
        $harga = fake()->randomFloat(2, 500, 50000);

        return [
            'lplpo_id' => Lplpo::factory(),
            'obat_id' => Obat::factory(),
            'stok_awal' => $stokAwal,
            'penerimaan' => $penerimaan,
            'persediaan' => $stokAwal + $penerimaan,
            'jumlah_pakai' => $pakai,
            'stok_akhir' => $stokAkhir,
            'jumlah_minta' => $minta,
            'jumlah_usul' => $minta,
            'jumlah_disetujui' => null,
            'harga_satuan' => $harga,
            'nilai_permintaan' => $minta * $harga,
            'alasan_pengurangan' => null,
            'catatan' => null,
        ];
    }
}
