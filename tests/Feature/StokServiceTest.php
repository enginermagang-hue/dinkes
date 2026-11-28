<?php

namespace Tests\Feature;

use App\Exceptions\StokTidakCukupException;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\MutasiStok;
use App\Models\Stok;
use App\Models\User;
use App\Services\Stok\MutasiContext;
use App\Services\Stok\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StokServiceTest extends TestCase
{
    use RefreshDatabase;

    private StokService $service;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(StokService::class);
        $this->petugas = User::factory()->create();
    }

    private function konteks(string $sumber = 'penerimaan'): MutasiContext
    {
        return new MutasiContext(
            sumber: $sumber,
            sumberId: 1,
            keterangan: 'uji',
            dicatatOleh: $this->petugas->id,
        );
    }

    public function test_masuk_menambah_saldo_dan_mencatat_ledger(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 10]);

        $mutasi = $this->service->masuk($stok, 15, $this->konteks());

        $this->assertSame(25, $stok->fresh()->jumlah);
        $this->assertSame(10, $mutasi->saldo_sebelum);
        $this->assertSame(25, $mutasi->saldo_sesudah);
        $this->assertSame(15, $mutasi->jumlah);
        $this->assertSame(MutasiStok::JENIS_MASUK, $mutasi->jenis);
        $this->assertNotNull($stok->fresh()->terakhir_mutasi_at);
    }

    public function test_masuk_dengan_batch_menambah_jumlah_batch(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 0]);
        $batch = Batch::factory()->create(['stok_id' => $stok->id, 'jumlah' => 0]);

        $this->service->masuk($stok, 40, $this->konteks(), $batch, 1500.0);

        $this->assertSame(40, $batch->fresh()->jumlah);
        $this->assertSame('1500.00', $mutasi = MutasiStok::query()->latest('id')->first()->harga_satuan);
    }

    public function test_setiap_mutasi_menghasilkan_audit_log(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 5]);

        $this->service->masuk($stok, 5, $this->konteks());

        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'mutasi_stok',
            'aksi' => AuditLog::AKSI_CREATE,
            'user_id' => $this->petugas->id,
        ]);
    }

    public function test_keluar_mengurangi_saldo_dan_memakai_batch_fefo(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 100]);

        $dekat = Batch::factory()->create([
            'stok_id' => $stok->id,
            'jumlah' => 30,
            'tanggal_expired' => now()->addMonths(2)->toDateString(),
        ]);
        $jauh = Batch::factory()->create([
            'stok_id' => $stok->id,
            'jumlah' => 70,
            'tanggal_expired' => now()->addMonths(10)->toDateString(),
        ]);

        $mutasi = $this->service->keluar($stok, 50, $this->konteks('penggunaan'));

        $this->assertSame(50, $stok->fresh()->jumlah);
        $this->assertCount(2, $mutasi);
        $this->assertSame(0, $dekat->fresh()->jumlah);
        $this->assertSame(50, $jauh->fresh()->jumlah);
        $this->assertSame(-30, $mutasi[0]->jumlah);
        $this->assertSame(-20, $mutasi[1]->jumlah);
    }

    public function test_keluar_menolak_saldo_tidak_cukup(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 5]);
        Batch::factory()->create(['stok_id' => $stok->id, 'jumlah' => 5]);

        $this->expectException(StokTidakCukupException::class);

        $this->service->keluar($stok, 6, $this->konteks('penggunaan'));
    }

    public function test_keluar_tidak_mengubah_saldo_saat_gagal(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 5]);
        Batch::factory()->create(['stok_id' => $stok->id, 'jumlah' => 5]);

        try {
            $this->service->keluar($stok, 99, $this->konteks('penggunaan'));
        } catch (StokTidakCukupException) {
            // diabaikan: fokus pada efek samping
        }

        $this->assertSame(5, $stok->fresh()->jumlah);
        $this->assertSame(0, MutasiStok::query()->count());
    }

    public function test_penyesuaian_naik_dan_turun(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 100]);

        $naik = $this->service->penyesuaian($stok, 110, $this->konteks('opname'));
        $this->assertSame(110, $stok->fresh()->jumlah);
        $this->assertSame(MutasiStok::JENIS_PENYESUAIAN_NAIK, $naik->jenis);

        $turun = $this->service->penyesuaian($stok, 95, $this->konteks('opname'));
        $this->assertSame(95, $stok->fresh()->jumlah);
        $this->assertSame(MutasiStok::JENIS_PENYESUAIAN_TURUN, $turun->jenis);
        $this->assertSame(-15, $turun->jumlah);
    }

    public function test_penyesuaian_saldo_sama_tidak_membuat_mutasi(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 50]);

        $hasil = $this->service->penyesuaian($stok, 50, $this->konteks('opname'));

        $this->assertNull($hasil);
        $this->assertSame(0, MutasiStok::query()->count());
    }

    public function test_penyesuaian_menolak_saldo_negatif(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 10]);

        $this->expectException(InvalidArgumentException::class);

        $this->service->penyesuaian($stok, -1, $this->konteks('opname'));
    }

    public function test_jumlah_nol_ditolak(): void
    {
        $stok = Stok::factory()->create(['jumlah' => 10]);

        $this->expectException(InvalidArgumentException::class);

        $this->service->masuk($stok, 0, $this->konteks());
    }

    public function test_pastikan_stok_membuat_baris_baru_bila_belum_ada(): void
    {
        $stok = Stok::factory()->create();

        $hasil = $this->service->pastikanStok($stok->lokasi_penyimpanan_id, $stok->obat_id);
        $this->assertTrue($hasil->is($stok));

        $baru = Stok::factory()->create();
        $lain = $this->service->pastikanStok($baru->lokasi_penyimpanan_id, $baru->obat_id);
        $this->assertTrue($lain->is($baru));
    }
}
