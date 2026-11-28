<?php

namespace Tests\Feature;

use App\Models\MutasiAnggaran;
use App\Models\PaguAnggaran;
use App\Models\User;
use App\Services\AnggaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AnggaranServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $pejabat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pejabat = User::factory()->create();
    }

    public function test_komitmen_mengurangi_sisa_pagu(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create(['nilai' => 1000.0]);
        $service = app(AnggaranService::class);

        $this->assertEqualsWithDelta(1000.0, $service->sisaPagu($pagu), 0.01);

        $service->catatKomitmen($pagu, 250.0, 'PO-001', null, $this->pejabat->id);

        $this->assertEqualsWithDelta(750.0, $service->sisaPagu($pagu), 0.01);
    }

    public function test_realisasi_dan_komitmen_dijumlahkan(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create(['nilai' => 500.0]);
        $service = app(AnggaranService::class);

        $service->catatKomitmen($pagu, 200.0, null, null, $this->pejabat->id);
        $service->catatRealisasi($pagu, 100.0, null, null, $this->pejabat->id);

        $this->assertEqualsWithDelta(200.0, $service->sisaPagu($pagu), 0.01);
    }

    public function test_realokasi_tidak_mengubah_sisa(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create(['nilai' => 400.0]);
        $service = app(AnggaranService::class);

        $service->catatRealokasi($pagu, 150.0, null, null, $this->pejabat->id);

        $this->assertEqualsWithDelta(400.0, $service->sisaPagu($pagu), 0.01);
        $this->assertSame(1, MutasiAnggaran::query()->count());
    }

    public function test_nilai_melebihi_sisa_pagu_ditolak(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create(['nilai' => 100.0]);

        $this->expectException(RuntimeException::class);

        app(AnggaranService::class)->catatKomitmen($pagu, 150.0, null, null, $this->pejabat->id);
    }

    public function test_pagu_belum_aktif_ditolak(): void
    {
        $pagu = PaguAnggaran::factory()->create(['nilai' => 1000.0, 'status' => PaguAnggaran::STATUS_DRAF]);

        $this->expectException(RuntimeException::class);

        app(AnggaranService::class)->catatKomitmen($pagu, 10.0, null, null, $this->pejabat->id);
    }

    public function test_nilai_nol_ditolak(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create();

        $this->expectException(RuntimeException::class);

        app(AnggaranService::class)->catatKomitmen($pagu, 0.0, null, null, $this->pejabat->id);
    }

    public function test_pencatat_wajib_diisi(): void
    {
        $pagu = PaguAnggaran::factory()->aktif()->create(['nilai' => 100.0]);

        $this->expectException(RuntimeException::class);

        app(AnggaranService::class)->catatKomitmen($pagu, 10.0);
    }
}
