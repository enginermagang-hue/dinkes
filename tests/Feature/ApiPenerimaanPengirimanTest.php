<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Penerimaan;
use App\Models\PenggunaFasilitas;
use App\Models\Pengiriman;
use App\Models\PoItem;
use App\Models\Stok;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiPenerimaanPengirimanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function apotekerGudang(Fasilitas $fasilitas): User
    {
        $pengguna = User::factory()->create(['fasilitas_utama_id' => $fasilitas->id]);
        $pengguna->assignRole('APOTEKER_GUDANG');

        PenggunaFasilitas::factory()->create([
            'user_id' => $pengguna->id,
            'fasilitas_id' => $fasilitas->id,
            'aktif' => true,
        ]);

        return $pengguna;
    }

    public function test_terima_penerimaan_lewat_api_menambah_stok(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pengguna = $this->apotekerGudang($fasilitas);

        $penerimaan = Penerimaan::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $fasilitas->id,
            ])->id,
        ]);

        $poItem = PoItem::factory()->create([
            'purchase_order_id' => $penerimaan->purchase_order_id,
            'jumlah' => 50,
            'jumlah_diterima' => 0,
        ]);

        $this->actingAs($pengguna)
            ->withHeader('Idempotency-Key', 'terima-1')
            ->postJson('/api/penerimaan/'.$penerimaan->id.'/terima', [
                'baris' => [[
                    'po_item_id' => $poItem->id,
                    'jumlah' => 50,
                    'nomor_batch' => 'B-API-1',
                    'tanggal_expired' => now()->addYear()->toDateString(),
                ]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', Penerimaan::STATUS_SELESAI);

        $stok = Stok::query()->where('obat_id', $poItem->obat_id)->firstOrFail();
        $this->assertSame(50, $stok->jumlah);
    }

    public function test_idempotency_mencegah_penerimaan_ganda(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pengguna = $this->apotekerGudang($fasilitas);

        $penerimaan = Penerimaan::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $fasilitas->id,
            ])->id,
        ]);

        $poItem = PoItem::factory()->create([
            'purchase_order_id' => $penerimaan->purchase_order_id,
            'jumlah' => 10,
            'jumlah_diterima' => 0,
        ]);

        $muatan = ['baris' => [[
            'po_item_id' => $poItem->id,
            'jumlah' => 10,
            'nomor_batch' => 'B-API-2',
            'tanggal_expired' => now()->addYear()->toDateString(),
        ]]];

        $this->actingAs($pengguna)
            ->withHeader('Idempotency-Key', 'terima-2')
            ->postJson('/api/penerimaan/'.$penerimaan->id.'/terima', $muatan)
            ->assertCreated();

        $this->actingAs($pengguna)
            ->withHeader('Idempotency-Key', 'terima-2')
            ->postJson('/api/penerimaan/'.$penerimaan->id.'/terima', $muatan)
            ->assertCreated()
            ->assertHeader('Idempotent-Replayed', 'true');

        $this->assertSame(10, Stok::query()->where('obat_id', $poItem->obat_id)->value('jumlah'));
    }

    public function test_kirim_dan_terima_pengiriman_lewat_api(): void
    {
        $fasilitasTujuan = Fasilitas::factory()->create();
        $pengguna = $this->apotekerGudang($fasilitasTujuan);

        LokasiPenyimpanan::factory()->ruangObat()->create([
            'fasilitas_id' => $fasilitasTujuan->id,
        ]);

        $pengiriman = Pengiriman::factory()->create(['fasilitas_tujuan_id' => $fasilitasTujuan->id]);
        $stokAsal = Stok::factory()->create([
            'lokasi_penyimpanan_id' => $pengiriman->lokasi_asal_id,
            'jumlah' => 60,
        ]);

        $this->actingAs($pengguna)
            ->postJson('/api/pengiriman/'.$pengiriman->id.'/kirim', [
                'baris' => [[
                    'obat_id' => $stokAsal->obat_id,
                    'jumlah' => 30,
                ]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', Pengiriman::STATUS_DIKIRIM);

        $this->assertSame(30, $stokAsal->fresh()->jumlah);

        $itemId = $pengiriman->fresh()->items->first()->id;

        $this->actingAs($pengguna)
            ->postJson('/api/pengiriman/'.$pengiriman->id.'/terima', [
                'baris' => [['item_id' => $itemId, 'jumlah_diterima' => 30]],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Pengiriman::STATUS_DITERIMA);
    }

    public function test_penerimaan_oleh_peran_tanpa_izin_ditolak(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $dokter = User::factory()->create(['fasilitas_utama_id' => $fasilitas->id]);
        $dokter->assignRole('DOKTER');

        $penerimaan = Penerimaan::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $fasilitas->id,
            ])->id,
        ]);

        $this->actingAs($dokter)
            ->postJson('/api/penerimaan/'.$penerimaan->id.'/terima', [
                'baris' => [[
                    'po_item_id' => PoItem::factory()->create([
                        'purchase_order_id' => $penerimaan->purchase_order_id,
                    ])->id,
                    'jumlah' => 1,
                    'nomor_batch' => 'X',
                    'tanggal_expired' => now()->addYear()->toDateString(),
                ]],
            ])
            ->assertForbidden();
    }
}
