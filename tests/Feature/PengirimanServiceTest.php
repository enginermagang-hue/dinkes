<?php

namespace Tests\Feature;

use App\Exceptions\StokTidakCukupException;
use App\Models\Batch;
use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Pengiriman;
use App\Models\Stok;
use App\Services\Stok\PengirimanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengirimanServiceTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanPengiriman(int $stokAwal = 100): array
    {
        $fasilitasTujuan = Fasilitas::factory()->create();
        LokasiPenyimpanan::factory()->ruangObat()->create(['fasilitas_id' => $fasilitasTujuan->id]);

        $pengiriman = Pengiriman::factory()->create(['fasilitas_tujuan_id' => $fasilitasTujuan->id]);
        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => $pengiriman->lokasi_asal_id,
            'jumlah' => $stokAwal,
        ]);
        $batch = Batch::factory()->create(['stok_id' => $stok->id, 'jumlah' => $stokAwal]);

        return [$pengiriman, $stok, $batch];
    }

    public function test_kirim_mengurangi_stok_asal_dan_menandai_status(): void
    {
        [$pengiriman, $stok, $batch] = $this->siapkanPengiriman(100);

        $hasil = app(PengirimanService::class)->kirim($pengiriman, [[
            'obat_id' => $stok->obat_id,
            'jumlah' => 40,
            'batch_id' => $batch->id,
        ]]);

        $this->assertSame(Pengiriman::STATUS_DIKIRIM, $hasil->status);
        $this->assertSame(60, $stok->fresh()->jumlah);
        $this->assertSame(60, $batch->fresh()->jumlah);
        $this->assertCount(1, $hasil->items);
    }

    public function test_terima_menambah_stok_di_lokasi_tujuan(): void
    {
        [$pengiriman, $stok, $batch] = $this->siapkanPengiriman(100);
        $service = app(PengirimanService::class);

        $service->kirim($pengiriman, [[
            'obat_id' => $stok->obat_id,
            'jumlah' => 40,
            'batch_id' => $batch->id,
        ]]);

        $item = $pengiriman->fresh()->items->first();

        $hasil = $service->terima($pengiriman, [[
            'item_id' => $item->id,
            'jumlah_diterima' => 40,
        ]]);

        $this->assertSame(Pengiriman::STATUS_DITERIMA, $hasil->status);
        $this->assertSame(0, $item->fresh()->selisih);
        $this->assertNotNull($hasil->tanggal_terima);

        $lokasiTujuan = LokasiPenyimpanan::query()
            ->where('fasilitas_id', $pengiriman->fasilitas_tujuan_id)
            ->firstOrFail();

        $stokTujuan = Stok::query()
            ->where('lokasi_penyimpanan_id', $lokasiTujuan->id)
            ->where('obat_id', $stok->obat_id)
            ->firstOrFail();

        $this->assertSame(40, $stokTujuan->jumlah);
    }

    public function test_terima_dengan_selisih_menandai_status_selisih(): void
    {
        [$pengiriman, $stok, $batch] = $this->siapkanPengiriman(100);
        $service = app(PengirimanService::class);

        $service->kirim($pengiriman, [[
            'obat_id' => $stok->obat_id,
            'jumlah' => 40,
            'batch_id' => $batch->id,
        ]]);

        $item = $pengiriman->fresh()->items->first();

        $hasil = $service->terima($pengiriman, [[
            'item_id' => $item->id,
            'jumlah_diterima' => 35,
        ]]);

        $this->assertSame(Pengiriman::STATUS_SELISIH, $hasil->status);
        $this->assertSame(5, $item->fresh()->selisih);
    }

    public function test_kirim_menolak_stok_kurang(): void
    {
        [$pengiriman, $stok, $batch] = $this->siapkanPengiriman(10);

        $this->expectException(StokTidakCukupException::class);

        app(PengirimanService::class)->kirim($pengiriman, [[
            'obat_id' => $stok->obat_id,
            'jumlah' => 20,
            'batch_id' => $batch->id,
        ]]);
    }

    public function test_terima_ditolak_bila_fasilitas_tujuan_tanpa_lokasi(): void
    {
        $pengiriman = Pengiriman::factory()->create();
        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => $pengiriman->lokasi_asal_id,
            'jumlah' => 50,
        ]);

        $service = app(PengirimanService::class);
        $service->kirim($pengiriman, [[
            'obat_id' => $stok->obat_id,
            'jumlah' => 10,
        ]]);

        $this->expectException(\InvalidArgumentException::class);

        $service->terima($pengiriman, [[
            'item_id' => $pengiriman->fresh()->items->first()->id,
            'jumlah_diterima' => 10,
        ]]);
    }
}
