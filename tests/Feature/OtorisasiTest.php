<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Lplpo;
use App\Models\Obat;
use App\Models\PenggunaFasilitas;
use App\Models\Permintaan;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Auth\FasilitasAccess;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OtorisasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function penggunaDenganPeran(string $peran, ?Fasilitas $fasilitas = null): User
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole($peran);

        if ($fasilitas !== null) {
            PenggunaFasilitas::factory()->create([
                'user_id' => $pengguna->id,
                'fasilitas_id' => $fasilitas->id,
                'aktif' => true,
            ]);
            $pengguna->update(['fasilitas_utama_id' => $fasilitas->id]);
        }

        return $pengguna;
    }

    public function test_peran_dinas_melihat_semua_fasilitas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $admin = $this->penggunaDenganPeran('ADMIN_DINKES');

        $this->assertTrue(FasilitasAccess::lintasFasilitas($admin));
        $this->assertTrue(FasilitasAccess::bolehAkses($admin, $fasilitasA->id));
        $this->assertTrue(FasilitasAccess::bolehAkses($admin, $fasilitasB->id));
        $this->assertCount(2, FasilitasAccess::fasilitasTerlihat($admin));
    }

    public function test_peran_fasilitas_hanya_melihat_fasilitasnya(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $apoteker = $this->penggunaDenganPeran('APOTEKER_PUSKESMAS', $fasilitasA);

        $this->assertFalse(FasilitasAccess::lintasFasilitas($apoteker));
        $this->assertTrue(FasilitasAccess::bolehAkses($apoteker, $fasilitasA->id));
        $this->assertFalse(FasilitasAccess::bolehAkses($apoteker, $fasilitasB->id));
        $this->assertCount(1, FasilitasAccess::fasilitasTerlihat($apoteker));
    }

    public function test_batasi_query_mengembalikan_data_fasilitas_sendiri(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $apoteker = $this->penggunaDenganPeran('APOTEKER_PUSKESMAS', $fasilitasA);

        Lplpo::factory()->create(['fasilitas_id' => $fasilitasA->id]);
        Lplpo::factory()->create(['fasilitas_id' => $fasilitasB->id]);

        $hasil = FasilitasAccess::batasi(Lplpo::query(), $apoteker)->get();

        $this->assertCount(1, $hasil);
        $this->assertSame($fasilitasA->id, $hasil->first()->fasilitas_id);
    }

    public function test_pengguna_tanpa_penugasan_mendapat_hasil_kosong(): void
    {
        Fasilitas::factory()->create();

        $tanpaPenugasan = $this->penggunaDenganPeran('PETUGAS_FARMASI');

        $this->assertSame([], FasilitasAccess::fasilitasIds($tanpaPenugasan));
        $this->assertCount(0, FasilitasAccess::fasilitasTerlihat($tanpaPenugasan));
    }

    public function test_policy_obat_mengikuti_izin(): void
    {
        $apoteker = $this->penggunaDenganPeran('APOTEKER_GUDANG');
        $dokter = $this->penggunaDenganPeran('DOKTER');

        $this->assertTrue($apoteker->can('viewAny', Obat::class));
        $this->assertTrue($apoteker->can('create', Obat::class));

        $this->assertTrue($dokter->can('viewAny', Obat::class));
        $this->assertFalse($dokter->can('create', Obat::class));
    }

    public function test_admin_dinas_selalu_diizinkan_policy(): void
    {
        $admin = $this->penggunaDenganPeran('ADMIN_DINKES');

        $this->assertTrue($admin->can('create', Obat::class));
        $this->assertTrue($admin->can('delete', Permintaan::class));
    }

    public function test_policy_permintaan_menolak_lintas_fasilitas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $apoteker = $this->penggunaDenganPeran('APOTEKER_PUSKESMAS', $fasilitasA);

        $milikSendiri = Permintaan::factory()->create(['fasilitas_id' => $fasilitasA->id]);
        $milikLain = Permintaan::factory()->create(['fasilitas_id' => $fasilitasB->id]);

        $this->assertTrue($apoteker->can('view', $milikSendiri));
        $this->assertFalse($apoteker->can('view', $milikLain));
    }

    public function test_policy_lplpo_menolak_lintas_fasilitas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $apoteker = $this->penggunaDenganPeran('APOTEKER_PUSKESMAS', $fasilitasA);

        $this->assertTrue($apoteker->can('view', Lplpo::factory()->create(['fasilitas_id' => $fasilitasA->id])));
        $this->assertFalse($apoteker->can('view', Lplpo::factory()->create(['fasilitas_id' => $fasilitasB->id])));
    }

    public function test_auditor_hanya_baca_tanpa_hak_ubah(): void
    {
        $auditor = $this->penggunaDenganPeran('AUDITOR');

        $this->assertTrue($auditor->can('viewAny', Obat::class));
        $this->assertTrue($auditor->can('viewAny', PurchaseOrder::class));
        $this->assertFalse($auditor->can('create', Obat::class));
        $this->assertFalse($auditor->can('create', PurchaseOrder::class));
    }

    public function test_middleware_fasilitas_menolak_akses_lintas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $apoteker = $this->penggunaDenganPeran('APOTEKER_PUSKESMAS', $fasilitasA);

        Route::middleware(['web', 'auth', 'pastikan.fasilitas'])
            ->get('/uji-fasilitas/{fasilitas}', fn () => 'ok');

        $this->actingAs($apoteker)->get('/uji-fasilitas/'.$fasilitasA->id)->assertOk();
        $this->actingAs($apoteker)->get('/uji-fasilitas/'.$fasilitasB->id)->assertForbidden();
    }
}
