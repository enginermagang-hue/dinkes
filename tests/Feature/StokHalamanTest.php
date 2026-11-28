<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\PenggunaFasilitas;
use App\Models\Stok;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function pengguna(Fasilitas $fasilitas, string $peran = 'APOTEKER_GUDANG'): User
    {
        $pengguna = User::factory()->create(['fasilitas_utama_id' => $fasilitas->id]);
        $pengguna->assignRole($peran);

        PenggunaFasilitas::factory()->create([
            'user_id' => $pengguna->id,
            'fasilitas_id' => $fasilitas->id,
            'aktif' => true,
        ]);

        return $pengguna;
    }

    private function lokasi(Fasilitas $fasilitas): LokasiPenyimpanan
    {
        return LokasiPenyimpanan::factory()->create([
            'fasilitas_id' => $fasilitas->id,
            'nama' => 'Gudang '.$fasilitas->kode,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function stok(LokasiPenyimpanan $lokasi, string $namaObat, array $atribut = []): Stok
    {
        return Stok::factory()->create(array_merge([
            'lokasi_penyimpanan_id' => $lokasi->id,
            'obat_id' => Obat::factory()->create(['nama_generik' => $namaObat])->id,
            'jumlah' => 100,
            'stok_min' => 25,
            'rop' => 50,
            'safety_stock' => 20,
            'stok_max' => 1000,
        ], $atribut));
    }

    public function test_tabel_memakai_skeleton_sesuai_kolom_dan_page_length(): void
    {
        $pengguna = $this->pengguna(Fasilitas::factory()->create());

        $this->actingAs($pengguna)
            ->get(route('stok.index'))
            ->assertOk()
            ->assertSee('data-skeleton-kolom="8"', false)
            ->assertSee('data-skeleton-baris="10"', false);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('stok.index'))->assertRedirect(route('login'));
    }

    public function test_peran_tanpa_izin_stok_tidak_dapat_membuka_halaman(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('KURIR');

        $this->actingAs($pengguna)->get(route('stok.index'))->assertForbidden();
    }

    public function test_halaman_hanya_menampilkan_stok_fasilitas_sendiri(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $pengguna = $this->pengguna($fasilitasA);
        $this->stok($this->lokasi($fasilitasA), 'Amoksisilin Fasilitas A');
        $this->stok($this->lokasi($fasilitasB), 'Parasetamol Fasilitas B');

        $this->actingAs($pengguna)
            ->get(route('stok.index'))
            ->assertOk()
            ->assertSee('Amoksisilin Fasilitas A')
            ->assertDontSee('Parasetamol Fasilitas B');
    }

    public function test_filter_status_mengembalikan_baris_yang_sesuai(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pengguna = $this->pengguna($fasilitas);
        $lokasi = $this->lokasi($fasilitas);

        $this->stok($lokasi, 'Obat Kosong', ['jumlah' => 0]);
        $this->stok($lokasi, 'Obat Kritis', ['jumlah' => 10]);
        $this->stok($lokasi, 'Obat Waspada', ['jumlah' => 40]);
        $this->stok($lokasi, 'Obat Normal', ['jumlah' => 200]);
        $this->stok($lokasi, 'Obat Kelebihan', ['jumlah' => 1200]);

        $this->actingAs($pengguna)
            ->get(route('stok.index', ['status' => Stok::STATUS_KRITIS]))
            ->assertOk()
            ->assertSee('Obat Kritis')
            ->assertDontSee('Obat Waspada')
            ->assertDontSee('Obat Normal');

        $this->actingAs($pengguna)
            ->get(route('stok.index', ['status' => Stok::STATUS_KELEBIHAN]))
            ->assertOk()
            ->assertSee('Obat Kelebihan')
            ->assertDontSee('Obat Normal');
    }

    public function test_filter_lokasi_lintas_fasilitas_ditolak(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $pengguna = $this->pengguna($fasilitasA);
        $lokasiB = $this->lokasi($fasilitasB);

        $this->actingAs($pengguna)
            ->get(route('stok.index', ['lokasi_penyimpanan_id' => $lokasiB->id]))
            ->assertForbidden();
    }

    public function test_kartu_stok_menampilkan_mutasi(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pengguna = $this->pengguna($fasilitas);
        $stok = $this->stok($this->lokasi($fasilitas), 'Amoksisilin Kartu');

        MutasiStok::factory()->create([
            'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
            'obat_id' => $stok->obat_id,
            'batch_id' => null,
            'jenis' => MutasiStok::JENIS_MASUK,
            'jumlah' => 10,
            'saldo_sebelum' => 90,
            'saldo_sesudah' => 100,
            'sumber' => 'penerimaan',
            'keterangan' => 'Penerimaan awal',
        ]);

        $respons = $this->actingAs($pengguna)
            ->getJson(route('stok.kartu', $stok))
            ->assertOk()
            ->assertJsonPath('judul', 'Amoksisilin Kartu');

        $this->assertStringContainsString('Penerimaan awal', (string) $respons->json('html'));
        $this->assertStringContainsString('Masuk', (string) $respons->json('html'));
    }

    public function test_kartu_stok_menolak_lintas_fasilitas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $pengguna = $this->pengguna($fasilitasA);
        $stokLain = $this->stok($this->lokasi($fasilitasB), 'Obat Fasilitas B');

        $this->actingAs($pengguna)
            ->getJson(route('stok.kartu', $stokLain))
            ->assertForbidden();
    }

    public function test_mutasi_lewat_endpoint_internal_menambah_stok_dan_audit(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pengguna = $this->pengguna($fasilitas);
        $stok = $this->stok($this->lokasi($fasilitas), 'Obat Mutasi', ['jumlah' => 5]);

        $this->actingAs($pengguna)
            ->withHeader('Idempotency-Key', 'halaman-stok-1')
            ->postJson(route('api.stok.mutasi'), [
                'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
                'obat_id' => $stok->obat_id,
                'jenis' => 'masuk',
                'jumlah' => 10,
                'keterangan' => 'Koreksi halaman stok',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stok.jumlah', 15);

        $this->assertSame(15, $stok->fresh()->jumlah);
        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $stok->obat_id,
            'jumlah' => 10,
            'sumber' => 'manual',
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'mutasi_stok',
            'user_id' => $pengguna->id,
        ]);
    }

    public function test_penyesuaian_tanpa_jumlah_diterima(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pengguna = $this->pengguna($fasilitas);
        $stok = $this->stok($this->lokasi($fasilitas), 'Obat Penyesuaian', ['jumlah' => 30]);

        $this->actingAs($pengguna)
            ->postJson(route('api.stok.mutasi'), [
                'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
                'obat_id' => $stok->obat_id,
                'jenis' => 'penyesuaian',
                'saldo_baru' => 12,
                'keterangan' => 'Hasil hitung fisik',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stok.jumlah', 12);
    }

    public function test_pengguna_tanpa_izin_mutasi_tidak_melihat_formulir_mutasi(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $dokter = $this->pengguna($fasilitas, 'DOKTER');
        $this->stok($this->lokasi($fasilitas), 'Obat Dokter');

        $this->actingAs($dokter)
            ->get(route('stok.index'))
            ->assertOk()
            ->assertSee('Kartu')
            ->assertDontSee('Mutasi stok manual');
    }

    public function test_batch_kedaluwarsa_hanya_dari_lokasi_yang_diakses(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $pengguna = $this->pengguna($fasilitasA);
        $stokA = $this->stok($this->lokasi($fasilitasA), 'Obat Batch A');
        $stokB = $this->stok($this->lokasi($fasilitasB), 'Obat Batch B');

        Batch::factory()->create([
            'stok_id' => $stokA->id,
            'nomor_batch' => 'BATCH-A-KEDALUWARSA',
            'tanggal_expired' => now()->addDays(20)->toDateString(),
            'jumlah' => 5,
        ]);

        Batch::factory()->create([
            'stok_id' => $stokB->id,
            'nomor_batch' => 'BATCH-B-KEDALUWARSA',
            'tanggal_expired' => now()->addDays(10)->toDateString(),
            'jumlah' => 5,
        ]);

        $this->actingAs($pengguna)
            ->get(route('stok.index'))
            ->assertOk()
            ->assertSee('BATCH-A-KEDALUWARSA')
            ->assertDontSee('BATCH-B-KEDALUWARSA');
    }

    public function test_status_stok_dan_kedaluwarsa_mengikuti_ambang_prd(): void
    {
        $lokasi = $this->lokasi(Fasilitas::factory()->create());

        $this->assertSame(Stok::STATUS_KOSONG, $this->stok($lokasi, 'Status Kosong', ['jumlah' => 0])->statusStok());
        $this->assertSame(Stok::STATUS_KRITIS, $this->stok($lokasi, 'Status Kritis', ['jumlah' => 15])->statusStok());
        $this->assertSame(Stok::STATUS_WASPADA, $this->stok($lokasi, 'Status Waspada', ['jumlah' => 40])->statusStok());
        $this->assertSame(Stok::STATUS_NORMAL, $this->stok($lokasi, 'Status Normal', ['jumlah' => 100])->statusStok());
        $this->assertSame(Stok::STATUS_KELEBIHAN, $this->stok($lokasi, 'Status Kelebihan', ['jumlah' => 1200])->statusStok());

        $batch = Batch::factory()->make(['tanggal_expired' => now()->addDays(30)->toDateString()]);
        $this->assertSame(Batch::KEDALUWARSA_SANGAT_KRITIS, $batch->tingkatKedaluwarsa());

        $batch = Batch::factory()->make(['tanggal_expired' => now()->addDays(120)->toDateString()]);
        $this->assertSame(Batch::KEDALUWARSA_WASPADA, $batch->tingkatKedaluwarsa());

        $batch = Batch::factory()->make(['tanggal_expired' => now()->addDays(365)->toDateString()]);
        $this->assertSame(Batch::KEDALUWARSA_AMAN, $batch->tingkatKedaluwarsa());
    }
}
