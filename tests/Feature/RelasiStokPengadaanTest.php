<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Kontrak;
use App\Models\KontrakItem;
use App\Models\Lplpo;
use App\Models\LplpoItem;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\Penggunaan;
use App\Models\PenggunaanItem;
use App\Models\PeringatanStok;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\Resep;
use App\Models\ResepItem;
use App\Models\Stok;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelasiStokPengadaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_stok_berelasi_ke_lokasi_obat_dan_batch(): void
    {
        $stok = Stok::factory()->create();
        Batch::factory()->create(['stok_id' => $stok->id]);

        $this->assertNotNull($stok->lokasiPenyimpanan);
        $this->assertInstanceOf(Obat::class, $stok->obat);
        $this->assertCount(1, $stok->batch);
    }

    public function test_scope_stok_menipis_dan_mencapai_rop(): void
    {
        Stok::factory()->create(['jumlah' => 300, 'stok_min' => 50, 'rop' => 100]);
        Stok::factory()->menipis()->create();

        $this->assertSame(1, Stok::query()->menipis()->count());
        $this->assertSame(1, Stok::query()->mencapaiRop()->count());
    }

    public function test_batch_fefo_dan_kedaluwarsa(): void
    {
        $stok = Stok::factory()->create();

        Batch::factory()->create([
            'stok_id' => $stok->id,
            'tanggal_expired' => now()->addMonths(6)->toDateString(),
        ]);
        Batch::factory()->create([
            'stok_id' => $stok->id,
            'tanggal_expired' => now()->addMonths(2)->toDateString(),
        ]);
        Batch::factory()->kedaluwarsa()->create(['stok_id' => $stok->id]);

        $this->assertCount(3, Batch::query()->count() === 3 ? [1, 2, 3] : []);

        $fefo = Batch::query()->fefo()->first();
        $this->assertTrue($fefo->tanggal_expired->isBefore(now()->addMonths(3)));

        $this->assertSame(1, Batch::query()->kedaluwarsaPada(now()->toDateString())->count());
    }

    public function test_mutasi_stok_tanpa_updated_at_dan_scope_masuk_keluar(): void
    {
        MutasiStok::factory()->create();
        MutasiStok::factory()->keluar()->create();

        $mutasi = MutasiStok::query()->firstOrFail();

        $this->assertNull($mutasi->updated_at);
        $this->assertSame(1, MutasiStok::query()->masuk()->count());
        $this->assertSame(1, MutasiStok::query()->keluar()->count());
    }

    public function test_mutasi_stok_keluar_bernilai_negatif(): void
    {
        $mutasi = MutasiStok::factory()->keluar()->create();

        $this->assertLessThan(0, $mutasi->jumlah);
        $this->assertSame($mutasi->saldo_sebelum + $mutasi->jumlah, $mutasi->saldo_sesudah);
    }

    public function test_kontrak_item_subtotal(): void
    {
        $item = KontrakItem::factory()->create(['jumlah' => 10, 'harga_satuan' => 1500.50]);

        $this->assertEqualsWithDelta(15005.0, $item->subtotal(), 0.01);
        $this->assertInstanceOf(Kontrak::class, $item->kontrak);
    }

    public function test_purchase_order_dan_po_item_sisa_penerimaan(): void
    {
        $po = PurchaseOrder::factory()->create();
        $item = PoItem::factory()->diterimaSebagian()->create([
            'purchase_order_id' => $po->id,
            'jumlah' => 100,
        ]);

        $this->assertInstanceOf(Supplier::class, $po->supplier);
        $this->assertCount(1, $po->items);
        $this->assertSame(50, $item->sisaBelumDiterima());
    }

    public function test_scope_purchase_order_terbuka(): void
    {
        PurchaseOrder::factory()->create();
        PurchaseOrder::factory()->diterima()->create();

        $this->assertSame(1, PurchaseOrder::query()->terbuka()->count());
    }

    public function test_penerimaan_item_berelasi_ke_batch_dan_po_item(): void
    {
        $penerimaan = Penerimaan::factory()->selesai()->create();
        $item = PenerimaanItem::factory()->create(['penerimaan_id' => $penerimaan->id]);

        $this->assertCount(1, $penerimaan->items);
        $this->assertInstanceOf(Batch::class, $item->batch);
        $this->assertInstanceOf(PoItem::class, $item->poItem);
        $this->assertSame(Penerimaan::STATUS_SELESAI, $penerimaan->status);
    }

    public function test_lplpo_item_menyimpan_desimal_dan_relasi(): void
    {
        $lplpo = Lplpo::factory()->diajukan()->create();
        LplpoItem::factory()->create([
            'lplpo_id' => $lplpo->id,
            'harga_satuan' => 3000.00,
            'nilai_permintaan' => 300000.00,
        ]);

        $item = $lplpo->items->first();

        $this->assertSame('3000.00', $item->harga_satuan);
        $this->assertSame('300000.00', $item->nilai_permintaan);
        $this->assertSame(Lplpo::STATUS_DIAJUKAN, $lplpo->status);
    }

    public function test_resep_penggunaan_dan_racikan(): void
    {
        $resep = Resep::factory()->ditelaah()->create();
        ResepItem::factory()->racikan()->create(['resep_id' => $resep->id]);
        $penggunaan = Penggunaan::factory()->create(['resep_id' => $resep->id]);
        PenggunaanItem::factory()->create(['penggunaan_id' => $penggunaan->id]);

        $this->assertCount(1, $resep->items);
        $this->assertTrue($resep->items->first()->jenis === ResepItem::JENIS_RACIKAN);
        $this->assertArrayHasKey('nama', $resep->items->first()->racikan_komposisi[0]);
        $this->assertTrue($penggunaan->resep->is($resep));
        $this->assertCount(1, $penggunaan->items);
        $this->assertTrue($resep->penggunaan->is($penggunaan));
    }

    public function test_peringatan_stok_merujuk_batch_untuk_kedaluwarsa(): void
    {
        $peringatan = PeringatanStok::factory()->kedaluwarsa()->create();

        $this->assertNotNull($peringatan->batch);
        $this->assertSame(PeringatanStok::JENIS_KEDALUWARSA, $peringatan->jenis);
        $this->assertSame(1, PeringatanStok::query()->aktif()->count());
        $this->assertSame(1, PeringatanStok::query()->kedaluwarsa()->count());
    }
}
