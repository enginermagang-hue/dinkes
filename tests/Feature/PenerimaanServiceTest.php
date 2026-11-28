<?php

namespace Tests\Feature;

use App\Exceptions\StokTidakCukupException;
use App\Models\Batch;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\Penerimaan;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\Stok;
use App\Services\Stok\PenerimaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenerimaanServiceTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanPo(int $jumlahPesan = 100): array
    {
        $penerimaan = Penerimaan::factory()->create();
        $poItem = PoItem::factory()->create([
            'purchase_order_id' => $penerimaan->purchase_order_id,
            'obat_id' => Obat::factory()->create()->id,
            'jumlah' => $jumlahPesan,
            'jumlah_diterima' => 0,
        ]);

        return [$penerimaan, $poItem];
    }

    public function test_penerimaan_penuh_membuat_batch_stok_dan_mutasi(): void
    {
        [$penerimaan, $poItem] = $this->siapkanPo(100);
        $service = app(PenerimaanService::class);

        $hasil = $service->terima($penerimaan, [[
            'po_item_id' => $poItem->id,
            'jumlah' => 100,
            'nomor_batch' => 'B-001',
            'tanggal_expired' => now()->addYear()->toDateString(),
            'harga_satuan' => 2500.0,
        ]]);

        $this->assertSame(Penerimaan::STATUS_SELESAI, $hasil->status);
        $this->assertCount(1, $hasil->items);

        $stok = Stok::query()->where('obat_id', $poItem->obat_id)->firstOrFail();
        $this->assertSame(100, $stok->jumlah);

        $batch = Batch::query()->where('stok_id', $stok->id)->firstOrFail();
        $this->assertSame('B-001', $batch->nomor_batch);
        $this->assertSame(100, $batch->jumlah);

        $this->assertSame(100, $poItem->fresh()->jumlah_diterima);
        $this->assertSame(PurchaseOrder::STATUS_DITERIMA, $poItem->purchaseOrder->fresh()->status);
    }

    public function test_penerimaan_sebagian_menandai_po_sebagian(): void
    {
        [$penerimaan, $poItem] = $this->siapkanPo(100);

        app(PenerimaanService::class)->terima($penerimaan, [[
            'po_item_id' => $poItem->id,
            'jumlah' => 40,
            'nomor_batch' => 'B-002',
            'tanggal_expired' => now()->addYear()->toDateString(),
        ]]);

        $this->assertSame(40, $poItem->fresh()->jumlah_diterima);
        $this->assertSame(PurchaseOrder::STATUS_SEBAGIAN, $poItem->purchaseOrder->fresh()->status);
        $this->assertSame(60, $poItem->fresh()->sisaBelumDiterima());
    }

    public function test_penerimaan_melebihi_sisa_pesanan_ditolak(): void
    {
        [$penerimaan, $poItem] = $this->siapkanPo(50);

        $this->expectException(StokTidakCukupException::class);

        app(PenerimaanService::class)->terima($penerimaan, [[
            'po_item_id' => $poItem->id,
            'jumlah' => 60,
            'nomor_batch' => 'B-003',
            'tanggal_expired' => now()->addYear()->toDateString(),
        ]]);
    }

    public function test_penerimaan_menggabungkan_stok_lokasi_yang_sama(): void
    {
        $lokasi = LokasiPenyimpanan::factory()->create();
        $obat = Obat::factory()->create();
        $stokAwal = Stok::factory()->create([
            'lokasi_penyimpanan_id' => $lokasi->id,
            'obat_id' => $obat->id,
            'jumlah' => 25,
        ]);

        $penerimaan = Penerimaan::factory()->create(['lokasi_penyimpanan_id' => $lokasi->id]);
        $poItem = PoItem::factory()->create([
            'purchase_order_id' => $penerimaan->purchase_order_id,
            'obat_id' => $obat->id,
            'jumlah' => 30,
            'jumlah_diterima' => 0,
        ]);

        app(PenerimaanService::class)->terima($penerimaan, [[
            'po_item_id' => $poItem->id,
            'jumlah' => 30,
            'nomor_batch' => 'B-004',
            'tanggal_expired' => now()->addYear()->toDateString(),
        ]]);

        $this->assertSame(55, $stokAwal->fresh()->jumlah);
    }

    public function test_baris_kosong_ditolak(): void
    {
        $penerimaan = Penerimaan::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        app(PenerimaanService::class)->terima($penerimaan, []);
    }
}
