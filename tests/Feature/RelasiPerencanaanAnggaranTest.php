<?php

namespace Tests\Feature;

use App\Models\LaporanJadwal;
use App\Models\MutasiAnggaran;
use App\Models\Opname;
use App\Models\OpnameItem;
use App\Models\PaguAnggaran;
use App\Models\Pemusnahan;
use App\Models\PeringatanDini;
use App\Models\PrediksiKebutuhan;
use App\Models\Retur;
use App\Models\RiwayatKonsumsi;
use App\Models\Rko;
use App\Models\RkoItem;
use App\Models\SyncQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelasiPerencanaanAnggaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_rko_item_nilai_kebutuhan_dan_relasi(): void
    {
        $rko = Rko::factory()->create();
        $item = RkoItem::factory()->create([
            'rko_id' => $rko->id,
            'kebutuhan' => 100,
            'harga_satuan' => 1250.50,
        ]);

        $this->assertCount(1, $rko->items);
        $this->assertEqualsWithDelta(125050.0, $item->nilaiKebutuhan(), 0.01);
    }

    public function test_opname_item_berselisih_scope(): void
    {
        $opname = Opname::factory()->selesai()->create();
        OpnameItem::factory()->create(['opname_id' => $opname->id, 'selisih' => 0]);
        OpnameItem::factory()->kurang()->create(['opname_id' => $opname->id, 'stok_sistem' => 100]);

        $this->assertSame(1, OpnameItem::query()->berselisih()->count());
        $this->assertSame(Opname::STATUS_SELESAI, $opname->status);
        $this->assertNotNull($opname->nilai_selisih);
    }

    public function test_pagu_anggaran_scope_aktif_dan_tahun(): void
    {
        $tahun = (int) now()->year;

        PaguAnggaran::factory()->aktif()->create(['periode' => $tahun]);
        PaguAnggaran::factory()->create(['periode' => $tahun - 1]);

        $this->assertSame(1, PaguAnggaran::query()->aktif()->count());
        $this->assertSame(1, PaguAnggaran::query()->tahun($tahun)->aktif()->count());
    }

    public function test_mutasi_anggaran_berelasi_ke_pagu_dan_scope_jenis(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create();
        MutasiAnggaran::factory()->realisasi()->create(['pagu_anggaran_id' => $pagu->id]);

        $mutasi = $pagu->mutasi->first();

        $this->assertTrue($mutasi->paguAnggaran->is($pagu));
        $this->assertSame(MutasiAnggaran::JENIS_REALISASI, $mutasi->jenis);
        $this->assertSame(1, MutasiAnggaran::query()->jenis(MutasiAnggaran::JENIS_REALISASI)->count());
    }

    public function test_riwayat_konsumsi_scope_bulan_terakhir_dan_terkunci(): void
    {
        RiwayatKonsumsi::factory()->create([
            'periode' => now()->startOfMonth()->toDateString(),
        ]);
        RiwayatKonsumsi::factory()->terkunci()->create([
            'periode' => now()->subMonths(2)->startOfMonth()->toDateString(),
        ]);
        RiwayatKonsumsi::factory()->create([
            'periode' => now()->subMonths(18)->startOfMonth()->toDateString(),
        ]);

        $this->assertSame(1, RiwayatKonsumsi::query()->terkunci()->count());
        $this->assertSame(2, RiwayatKonsumsi::query()->bulanTerakhir(12)->count());
    }

    public function test_prediksi_kebutuhan_menandai_estimasi_rendah(): void
    {
        $tinggi = PrediksiKebutuhan::factory()->create(['confidence' => 85.00]);
        $rendah = PrediksiKebutuhan::factory()->estimasiRendah()->create();

        $this->assertFalse($tinggi->estimasiRendah());
        $this->assertTrue($rendah->estimasiRendah());
        $this->assertSame(1, PrediksiKebutuhan::query()->denganEstimasiRendah()->count());
    }

    public function test_peringatan_dini_scope_kritis_dan_belum_ditindaklanjuti(): void
    {
        PeringatanDini::factory()->kritis()->create();
        PeringatanDini::factory()->create();
        PeringatanDini::factory()->ditindaklanjuti()->create();

        $this->assertSame(1, PeringatanDini::query()->kritis()->count());
        $this->assertSame(2, PeringatanDini::query()->belumDitindaklanjuti()->count());
    }

    public function test_pemusnahan_dan_retur_berelasi_ke_lokasi(): void
    {
        $pemusnahan = Pemusnahan::factory()->selesai()->create();
        $retur = Retur::factory()->keSupplier()->create();

        $this->assertNotNull($pemusnahan->lokasiPenyimpanan);
        $this->assertSame(Pemusnahan::STATUS_SELESAI, $pemusnahan->status);
        $this->assertNotNull($retur->lokasiPenyimpanan);
        $this->assertSame(Retur::JENIS_GUDANG_KE_SUPPLIER, $retur->jenis);
        $this->assertSame(1, Retur::query()->keSupplier()->count());
    }

    public function test_laporan_jadwal_jatuh_tempo_dan_penerima_array(): void
    {
        LaporanJadwal::factory()->jatuhTempo()->create();
        LaporanJadwal::factory()->create();

        $jadwal = LaporanJadwal::query()->jatuhTempo()->firstOrFail();

        $this->assertIsArray($jadwal->penerima);
        $this->assertCount(2, $jadwal->penerima);
        $this->assertSame(1, LaporanJadwal::query()->jatuhTempo()->count());
        $this->assertSame(2, LaporanJadwal::query()->aktif()->count());
    }

    public function test_sync_queue_payload_array_dan_tanpa_updated_at(): void
    {
        $antrean = SyncQueue::factory()->create();

        $this->assertIsArray($antrean->payload);
        $this->assertArrayHasKey('client_uuid', $antrean->payload);
        $this->assertNull($antrean->updated_at);
        $this->assertSame(1, SyncQueue::query()->tertunda()->count());
    }

    public function test_sync_queue_scope_gagal(): void
    {
        SyncQueue::factory()->gagal()->create();

        $gagal = SyncQueue::query()->gagal()->firstOrFail();

        $this->assertSame(3, $gagal->percobaan);
        $this->assertSame(0, SyncQueue::query()->tertunda()->count());
    }
}
