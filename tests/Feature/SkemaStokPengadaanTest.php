<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SkemaStokPengadaanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function konteks(): array
    {
        return [
            'lokasi' => LokasiPenyimpanan::factory()->create(),
            'obat' => Obat::factory()->create(),
            'user' => User::factory()->create(),
        ];
    }

    /**
     * @param  array<string, mixed>  $timpa
     * @return array<string, mixed>
     */
    private function barisStok(array $timpa = []): array
    {
        $ctx = $this->konteks();

        return array_merge([
            'lokasi_penyimpanan_id' => $ctx['lokasi']->id,
            'obat_id' => $ctx['obat']->id,
            'jumlah' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $timpa);
    }

    public function test_stok_unik_per_lokasi_dan_obat(): void
    {
        $ctx = $this->konteks();

        DB::table('stok')->insert($this->barisStok([
            'lokasi_penyimpanan_id' => $ctx['lokasi']->id,
            'obat_id' => $ctx['obat']->id,
        ]));

        $this->expectException(QueryException::class);

        DB::table('stok')->insert($this->barisStok([
            'lokasi_penyimpanan_id' => $ctx['lokasi']->id,
            'obat_id' => $ctx['obat']->id,
        ]));
    }

    public function test_batch_menyimpan_desimal_dan_tanggal_expired(): void
    {
        $stokId = DB::table('stok')->insertGetId($this->barisStok(['jumlah' => 100]));

        $batchId = DB::table('batch')->insertGetId([
            'stok_id' => $stokId,
            'nomor_batch' => 'BATCH-001',
            'tanggal_expired' => '2027-06-30',
            'jumlah' => 100,
            'harga_satuan' => 1234.56,
            'diterima_at' => '2026-11-27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $batch = DB::table('batch')->where('id', $batchId)->first();

        // Query mentah tanpa cast model: SQLite mengembalikan decimal sebagai float.
        $this->assertEqualsWithDelta(1234.56, (float) $batch->harga_satuan, 0.001);
        $this->assertSame('2027-06-30', substr((string) $batch->tanggal_expired, 0, 10));
    }

    public function test_mutasi_stok_hanya_memiliki_created_at(): void
    {
        $this->assertTrue(Schema::hasColumn('mutasi_stok', 'created_at'));
        $this->assertFalse(Schema::hasColumn('mutasi_stok', 'updated_at'));
    }

    public function test_mutasi_stok_menerima_jumlah_negatif_untuk_barang_keluar(): void
    {
        $ctx = $this->konteks();

        DB::table('mutasi_stok')->insert([
            'lokasi_penyimpanan_id' => $ctx['lokasi']->id,
            'obat_id' => $ctx['obat']->id,
            'tanggal' => now(),
            'jenis' => 'penggunaan',
            'jumlah' => -5,
            'saldo_sebelum' => 20,
            'saldo_sesudah' => 15,
            'sumber' => 'penggunaan',
            'sumber_id' => 1,
            'dicatat_oleh' => $ctx['user']->id,
            'created_at' => now(),
        ]);

        $this->assertSame(-5, (int) DB::table('mutasi_stok')->value('jumlah'));
    }

    public function test_kontrak_item_unik_per_kontrak_dan_obat(): void
    {
        $supplier = Supplier::factory()->create();
        $obat = Obat::factory()->create();

        $kontrakId = DB::table('kontrak')->insertGetId([
            'nomor' => 'KTR-001',
            'supplier_id' => $supplier->id,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'nilai' => 5000000.00,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('kontrak_item')->insert([
            'kontrak_id' => $kontrakId,
            'obat_id' => $obat->id,
            'jumlah' => 100,
            'harga_satuan' => 1000.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('kontrak_item')->insert([
            'kontrak_id' => $kontrakId,
            'obat_id' => $obat->id,
            'jumlah' => 50,
            'harga_satuan' => 900.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_lplpo_unik_per_fasilitas_dan_periode(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $user = User::factory()->create();

        $baris = [
            'fasilitas_id' => $fasilitas->id,
            'periode' => '2026-11-01',
            'status' => 'draf',
            'diajukan_oleh' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('lplpo')->insert(array_merge($baris, ['nomor' => 'LPLPO-001']));

        $this->expectException(QueryException::class);

        DB::table('lplpo')->insert(array_merge($baris, ['nomor' => 'LPLPO-002']));
    }

    public function test_permintaan_item_unik_per_permintaan_dan_obat(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $user = User::factory()->create();
        $obat = Obat::factory()->create();

        $permintaanId = DB::table('permintaan')->insertGetId([
            'nomor' => 'PMT-001',
            'fasilitas_id' => $fasilitas->id,
            'periode' => '2026-11-01',
            'status' => 'draf',
            'diajukan_oleh' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = [
            'permintaan_id' => $permintaanId,
            'obat_id' => $obat->id,
            'jumlah_diminta' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('permintaan_item')->insert($item);

        $this->expectException(QueryException::class);

        DB::table('permintaan_item')->insert($item);
    }

    public function test_seluruh_tabel_batch_tiga_tersedia(): void
    {
        $tabel = [
            'stok', 'batch', 'mutasi_stok',
            'kontrak', 'kontrak_item', 'purchase_order', 'po_item',
            'penerimaan', 'penerimaan_item',
            'permintaan', 'permintaan_item',
            'pengiriman', 'pengiriman_item',
            'lplpo', 'lplpo_item',
        ];

        foreach ($tabel as $nama) {
            $this->assertTrue(Schema::hasTable($nama), "Tabel {$nama} tidak ada.");
        }
    }
}
