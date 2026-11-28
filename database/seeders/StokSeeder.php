<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\Stok;
use Illuminate\Database\Seeder;

/**
 * Data contoh stok awal untuk pengembangan. Dilewati di produksi.
 */
class StokSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('StokSeeder dilewati pada lingkungan produksi.');

            return;
        }

        $lokasi = LokasiPenyimpanan::query()
            ->where('jenis', LokasiPenyimpanan::JENIS_GUDANG)
            ->first()
            ?? LokasiPenyimpanan::factory()->create();

        if (Obat::query()->count() === 0) {
            Obat::factory()->count(10)->create();
        }

        $obatList = Obat::query()->aktif()->limit(10)->get();

        foreach ($obatList as $obat) {
            $stok = Stok::query()->updateOrCreate(
                [
                    'lokasi_penyimpanan_id' => $lokasi->id,
                    'obat_id' => $obat->id,
                ],
                [
                    'jumlah' => 250,
                    'stok_min' => 50,
                    'stok_max' => 1000,
                    'rop' => 100,
                    'safety_stock' => 75,
                    'lokasi_rak' => 'A-01',
                    'terakhir_mutasi_at' => now(),
                ]
            );

            Batch::query()->updateOrCreate(
                [
                    'stok_id' => $stok->id,
                    'nomor_batch' => 'DEMO-'.$obat->kode,
                ],
                [
                    'tanggal_expired' => now()->addMonths(18)->toDateString(),
                    'jumlah' => 250,
                    'harga_satuan' => 2500,
                    'diterima_at' => now()->toDateString(),
                ]
            );
        }
    }
}
