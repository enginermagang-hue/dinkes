<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\PenggunaFasilitas;
use App\Models\Stok;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiStokTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function petugas(?Fasilitas $fasilitas = null): User
    {
        $fasilitas ??= Fasilitas::factory()->create();

        $pengguna = User::factory()->create(['fasilitas_utama_id' => $fasilitas->id]);
        $pengguna->assignRole('APOTEKER_GUDANG');
        PenggunaFasilitas::factory()->create([
            'user_id' => $pengguna->id,
            'fasilitas_id' => $fasilitas->id,
            'aktif' => true,
        ]);

        return $pengguna;
    }

    public function test_tamu_tidak_dapat_mengakses_api_stok(): void
    {
        $this->getJson('/api/stok')->assertUnauthorized();
    }

    public function test_index_hanya_menampilkan_stok_fasilitas_sendiri(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $pengguna = $this->petugas($fasilitasA);

        $lokasiA = LokasiPenyimpanan::factory()->create(['fasilitas_id' => $fasilitasA->id]);
        $lokasiB = LokasiPenyimpanan::factory()->create(['fasilitas_id' => $fasilitasB->id]);

        Stok::factory()->create(['lokasi_penyimpanan_id' => $lokasiA->id, 'jumlah' => 10]);
        Stok::factory()->create(['lokasi_penyimpanan_id' => $lokasiB->id, 'jumlah' => 20]);

        $respons = $this->actingAs($pengguna)->getJson('/api/stok')->assertOk();

        $data = $respons->json('data');
        $this->assertCount(1, $data);
        $this->assertSame($lokasiA->id, $data[0]['lokasi_penyimpanan_id']);
    }

    public function test_mutasi_masuk_menambah_stok(): void
    {
        $pengguna = $this->petugas();
        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $pengguna->fasilitas_utama_id,
            ])->id,
            'jumlah' => 5,
        ]);

        $this->actingAs($pengguna)
            ->postJson('/api/stok/mutasi', [
                'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
                'obat_id' => $stok->obat_id,
                'jumlah' => 10,
                'jenis' => 'masuk',
                'keterangan' => 'Koreksi uji',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stok.jumlah', 15);

        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $stok->obat_id,
            'jumlah' => 10,
            'sumber' => 'manual',
        ]);
    }

    public function test_idempotency_key_mencegah_duplikasi_mutasi(): void
    {
        $pengguna = $this->petugas();
        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $pengguna->fasilitas_utama_id,
            ])->id,
            'jumlah' => 0,
        ]);

        $muatan = [
            'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
            'obat_id' => $stok->obat_id,
            'jumlah' => 7,
            'jenis' => 'masuk',
        ];

        $this->actingAs($pengguna)
            ->withHeader('Idempotency-Key', 'kunci-uji-1')
            ->postJson('/api/stok/mutasi', $muatan)
            ->assertCreated();

        $respons = $this->actingAs($pengguna)
            ->withHeader('Idempotency-Key', 'kunci-uji-1')
            ->postJson('/api/stok/mutasi', $muatan)
            ->assertCreated()
            ->assertHeader('Idempotent-Replayed', 'true');

        $this->assertSame(7, $respons->json('data.stok.jumlah'));
        $this->assertSame(1, MutasiStok::query()->count());
        $this->assertSame(7, $stok->fresh()->jumlah);
    }

    public function test_mutasi_lintas_fasilitas_ditolak(): void
    {
        $fasilitasLain = Fasilitas::factory()->create();
        $pengguna = $this->petugas();

        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $fasilitasLain->id,
            ])->id,
        ]);

        $this->actingAs($pengguna)
            ->postJson('/api/stok/mutasi', [
                'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
                'obat_id' => $stok->obat_id,
                'jumlah' => 1,
                'jenis' => 'masuk',
            ])
            ->assertForbidden();
    }

    public function test_riwayat_kartu_stok_menampilkan_mutasi(): void
    {
        $pengguna = $this->petugas();
        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $pengguna->fasilitas_utama_id,
            ])->id,
            'jumlah' => 3,
        ]);

        $this->actingAs($pengguna)->postJson('/api/stok/mutasi', [
            'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
            'obat_id' => $stok->obat_id,
            'jumlah' => 3,
            'jenis' => 'masuk',
        ])->assertCreated();

        $this->actingAs($pengguna)
            ->getJson('/api/stok/'.$stok->id.'/riwayat')
            ->assertOk()
            ->assertJsonCount(1, 'data.mutasi');
    }

    public function test_pengguna_tanpa_izin_mutasi_ditolak(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $dokter = User::factory()->create(['fasilitas_utama_id' => $fasilitas->id]);
        $dokter->assignRole('DOKTER');

        $stok = Stok::factory()->create([
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory()->create([
                'fasilitas_id' => $fasilitas->id,
            ])->id,
        ]);

        $this->actingAs($dokter)
            ->postJson('/api/stok/mutasi', [
                'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
                'obat_id' => $stok->obat_id,
                'jumlah' => 1,
                'jenis' => 'masuk',
            ])
            ->assertForbidden();
    }
}
