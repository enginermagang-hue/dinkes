<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\PeringatanDini;
use App\Models\PrediksiKebutuhan;
use App\Models\RiwayatKonsumsi;
use App\Models\Stok;
use App\Services\PrediksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrediksiServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_exponential_smoothing_mengikuti_rumus(): void
    {
        $service = app(PrediksiService::class);

        // 100 lalu 200 dengan alpha 0.3 -> 0.3*200 + 0.7*100 = 130
        $this->assertEqualsWithDelta(130.0, $service->exponentialSmoothing([100, 200]), 0.01);

        $this->assertSame(0.0, $service->exponentialSmoothing([]));
        $this->assertEqualsWithDelta(50.0, $service->exponentialSmoothing([50]), 0.01);
    }

    public function test_evaluasi_menghitung_mae_dan_mape(): void
    {
        $service = app(PrediksiService::class);

        $hasil = $service->evaluasi([100, 110, 90]);

        // Prediksi bergerak: 100 -> 103; galat |110-100| = 10 dan |90-103| = 13.
        $this->assertEqualsWithDelta(11.5, $hasil['mae'], 0.1);
        $this->assertNotNull($hasil['mape']);
        $this->assertEqualsWithDelta(11.77, $hasil['mape'], 0.05);
    }

    public function test_evaluasi_deret_pendek_tanpa_mape(): void
    {
        $service = app(PrediksiService::class);

        $this->assertSame(['mae' => 0.0, 'mape' => null], $service->evaluasi([10]));
    }

    public function test_confidence_berbanding_terbalik_dengan_mape(): void
    {
        $service = app(PrediksiService::class);

        $this->assertGreaterThan($service->confidence(40.0), $service->confidence(5.0));
        $this->assertSame(50.0, $service->confidence(null));
        $this->assertSame(99.0, $service->confidence(0.0));
    }

    public function test_reorder_point_memakai_lead_time_dan_safety_stock(): void
    {
        $service = app(PrediksiService::class);

        // 300/bulan => 10/hari; 10*7 + 50 = 120
        $this->assertSame(120, $service->reorderPoint(300, 7, 50));
    }

    public function test_prediksi_dinonaktifkan_bila_riwayat_kurang_12_bulan(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $obat = Obat::factory()->create();

        RiwayatKonsumsi::factory()->count(6)->create([
            'obat_id' => $obat->id,
            'fasilitas_id' => $fasilitas->id,
        ]);

        $hasil = app(PrediksiService::class)->jalankanUntukFasilitas($fasilitas->id);

        $this->assertSame([], $hasil);
        $this->assertSame(0, PrediksiKebutuhan::query()->count());
    }

    public function test_prediksi_tersimpan_dan_idempoten_untuk_12_bulan(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $obat = Obat::factory()->create(['lead_time_hari' => 7]);

        foreach (range(11, 0) as $mundur) {
            RiwayatKonsumsi::factory()->create([
                'obat_id' => $obat->id,
                'fasilitas_id' => $fasilitas->id,
                'periode' => now()->subMonths($mundur)->startOfMonth()->toDateString(),
                'jumlah_keluar' => 100,
            ]);
        }

        $service = app(PrediksiService::class);

        $pertama = $service->jalankanUntukFasilitas($fasilitas->id);
        $kedua = $service->jalankanUntukFasilitas($fasilitas->id);

        $this->assertCount(1, $pertama);
        $this->assertCount(1, $kedua);
        $this->assertSame(1, PrediksiKebutuhan::query()->count());
        $this->assertEqualsWithDelta(100.0, (float) $pertama[0]->prediksi_jumlah, 1.0);
        $this->assertSame('exponential_smoothing', $pertama[0]->metode);
    }

    public function test_peringatan_dini_kritis_bila_saldo_di_bawah_lead_time(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $obat = Obat::factory()->create(['lead_time_hari' => 14]);
        $lokasi = LokasiPenyimpanan::factory()->create(['fasilitas_id' => $fasilitas->id]);

        foreach (range(11, 0) as $mundur) {
            RiwayatKonsumsi::factory()->create([
                'obat_id' => $obat->id,
                'fasilitas_id' => $fasilitas->id,
                'periode' => now()->subMonths($mundur)->startOfMonth()->toDateString(),
                'jumlah_keluar' => 300,
            ]);
        }

        Stok::factory()->create([
            'lokasi_penyimpanan_id' => $lokasi->id,
            'obat_id' => $obat->id,
            'jumlah' => 20,
        ]);

        app(PrediksiService::class)->jalankanUntukFasilitas($fasilitas->id);

        $peringatan = PeringatanDini::query()->firstOrFail();

        $this->assertSame(PeringatanDini::TINGKAT_KRITIS, $peringatan->tingkat);
        $this->assertGreaterThanOrEqual(0.9, (float) $peringatan->risk_score);
        $this->assertFalse($peringatan->ditindaklanjuti);
    }

    public function test_command_prediksi_berjalan(): void
    {
        $fasilitas = Fasilitas::factory()->create(['status' => Fasilitas::STATUS_AKTIF]);
        $obat = Obat::factory()->create();
        LokasiPenyimpanan::factory()->create(['fasilitas_id' => $fasilitas->id]);

        foreach (range(11, 0) as $mundur) {
            RiwayatKonsumsi::factory()->create([
                'obat_id' => $obat->id,
                'fasilitas_id' => $fasilitas->id,
                'periode' => now()->subMonths($mundur)->startOfMonth()->toDateString(),
                'jumlah_keluar' => 120,
            ]);
        }

        $this->artisan('prediksi:jalankan', ['--fasilitas' => $fasilitas->id])
            ->assertSuccessful();

        $this->assertSame(1, PrediksiKebutuhan::query()->count());
    }
}
