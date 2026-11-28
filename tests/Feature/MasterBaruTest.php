<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Fasilitas;
use App\Models\Formularium;
use App\Models\KategoriObat;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\Satuan;
use App\Models\Stok;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function petugasGudang(): User
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('APOTEKER_GUDANG');

        return $pengguna;
    }

    private function obatBaru(array $atribut = []): Obat
    {
        return Obat::factory()->create($atribut);
    }

    public function test_index_obat_menampilkan_data(): void
    {
        $this->obatBaru(['kode' => 'OBT-001', 'nama_generik' => 'Amoksisilin']);

        $this->actingAs($this->petugasGudang())
            ->get(route('master.obat.index'))
            ->assertOk()
            ->assertSee('Amoksisilin', false)
            ->assertSee('OBT-001', false);
    }

    public function test_obat_baru_tersimpan_dan_mencatat_audit(): void
    {
        $satuan = Satuan::factory()->create();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.obat.store'), [
                'kode' => 'OBT-009',
                'nama_generik' => 'Vitamin A',
                'satuan_id' => $satuan->id,
                'bentuk_sediaan' => 'Kapsul',
                'golongan' => 'bebas',
                'lead_time_hari' => 7,
            ])
            ->assertRedirect();

        $obat = Obat::query()->where('kode', 'OBT-009')->firstOrFail();
        $this->assertTrue($obat->aktif);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => AuditLog::AKSI_CREATE,
            'entitas' => 'obat',
            'entitas_id' => $obat->id,
        ]);
    }

    public function test_kode_obat_harus_unik(): void
    {
        $this->obatBaru(['kode' => 'OBT-001']);
        $satuan = Satuan::factory()->create();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.obat.store'), [
                'kode' => 'OBT-001',
                'nama_generik' => 'Duplikat',
                'satuan_id' => $satuan->id,
                'bentuk_sediaan' => 'Tablet',
                'golongan' => 'keras',
                'lead_time_hari' => 7,
            ])
            ->assertSessionHasErrors('kode');
    }

    public function test_obat_dapat_diubah_dan_mencatat_audit(): void
    {
        $obat = $this->obatBaru(['nama_generik' => 'Lama']);
        $satuan = Satuan::factory()->create();

        $this->actingAs($this->petugasGudang())
            ->put(route('master.obat.update', $obat), [
                'kode' => $obat->kode,
                'nama_generik' => 'Baru',
                'satuan_id' => $satuan->id,
                'bentuk_sediaan' => $obat->bentuk_sediaan,
                'golongan' => $obat->golongan,
                'lead_time_hari' => 7,
            ])
            ->assertRedirect();

        $this->assertSame('Baru', $obat->fresh()->nama_generik);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => 'obat',
            'entitas_id' => $obat->id,
        ]);
    }

    public function test_obat_yang_memiliki_stok_tidak_dapat_dinonaktifkan(): void
    {
        $obat = $this->obatBaru(['aktif' => true]);
        Stok::factory()->create(['obat_id' => $obat->id]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.obat.toggle', $obat))
            ->assertSessionHasErrors('aktif');

        $this->assertTrue($obat->fresh()->aktif);
    }

    public function test_pustu_wajib_memiliki_induk_puskesmas(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.fasilitas.store'), [
                'kode' => 'FAS-99',
                'nama' => 'Pustu Tanpa Induk',
                'jenis' => Fasilitas::JENIS_PUSTU,
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_pustu_dengan_induk_bukan_puskesmas_ditolak(): void
    {
        $rsud = Fasilitas::factory()->rsud()->create();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.fasilitas.store'), [
                'kode' => 'FAS-99',
                'nama' => 'Pustu Salah Induk',
                'jenis' => Fasilitas::JENIS_PUSTU,
                'parent_id' => $rsud->id,
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_fasilitas_dapat_ditambah_dan_diubah(): void
    {
        $puskesmas = Fasilitas::factory()->create(['jenis' => Fasilitas::JENIS_PUSKESMAS]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.fasilitas.store'), [
                'kode' => 'FAS-10',
                'nama' => 'Pustu A1',
                'jenis' => Fasilitas::JENIS_PUSTU,
                'parent_id' => $puskesmas->id,
            ])
            ->assertRedirect();

        $pustu = Fasilitas::query()->where('kode', 'FAS-10')->firstOrFail();
        $this->assertSame(Fasilitas::STATUS_AKTIF, $pustu->status);

        $this->actingAs($this->petugasGudang())
            ->put(route('master.fasilitas.update', $pustu), [
                'kode' => 'FAS-10',
                'nama' => 'Pustu A1 Baru',
                'jenis' => Fasilitas::JENIS_PUSTU,
                'parent_id' => $puskesmas->id,
            ])
            ->assertRedirect();

        $this->assertSame('Pustu A1 Baru', $pustu->fresh()->nama);
    }

    public function test_fasilitas_beranak_tidak_dapat_dinonaktifkan(): void
    {
        $puskesmas = Fasilitas::factory()->create(['jenis' => Fasilitas::JENIS_PUSKESMAS]);
        Fasilitas::factory()->anakDari($puskesmas)->pustu()->create();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.fasilitas.toggle', $puskesmas))
            ->assertSessionHasErrors('aktif');

        $this->assertSame(Fasilitas::STATUS_AKTIF, $puskesmas->fresh()->status);
    }

    public function test_lokasi_dapat_ditambah_dan_toggle_dijaga_stok(): void
    {
        $fasilitas = Fasilitas::factory()->create();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.lokasi.store'), [
                'fasilitas_id' => $fasilitas->id,
                'nama' => 'Gudang Farmasi Pusat',
                'jenis' => 'gudang',
                'zona' => 'A, B, Cold',
                'suhu' => '15–25 °C',
            ])
            ->assertRedirect();

        $lokasi = LokasiPenyimpanan::query()->where('nama', 'Gudang Farmasi Pusat')->firstOrFail();

        Stok::factory()->create(['lokasi_penyimpanan_id' => $lokasi->id]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.lokasi.toggle', $lokasi))
            ->assertSessionHasErrors('aktif');

        $this->assertTrue($lokasi->fresh()->aktif);
    }

    public function test_formularium_dapat_dikelola_itemnya(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.formularium.store'), [
                'nama' => 'Formularium Puskesmas 2027',
                'jenis_fasilitas' => 'puskesmas',
                'berlaku_mulai' => '2027-01-01',
            ])
            ->assertRedirect();

        $formularium = Formularium::query()->where('nama', 'Formularium Puskesmas 2027')->firstOrFail();

        $obat = $this->obatBaru();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.formularium.tambah-item', $formularium), [
                'obat_id' => $obat->id,
                'wajib' => true,
            ])
            ->assertRedirect();

        // Duplikat obat dalam formularium yang sama ditolak.
        $this->actingAs($this->petugasGudang())
            ->post(route('master.formularium.tambah-item', $formularium), [
                'obat_id' => $obat->id,
            ])
            ->assertSessionHasErrors('obat_id');

        $this->actingAs($this->petugasGudang())
            ->get(route('master.formularium.kelola', $formularium))
            ->assertOk()
            ->assertSee($obat->nama_generik, false);

        $item = $formularium->items()->firstOrFail();

        $this->actingAs($this->petugasGudang())
            ->post(route('master.formularium.toggle', $formularium))
            ->assertSessionHasErrors('aktif');

        $this->actingAs($this->petugasGudang())
            ->delete(route('master.formularium.hapus-item', [$formularium, $item]))
            ->assertRedirect();

        $this->assertSame(0, $formularium->items()->count());

        $this->actingAs($this->petugasGudang())
            ->post(route('master.formularium.toggle', $formularium))
            ->assertRedirect();

        // Toggle tanpa error berarti penonaktifan berhasil.
        $this->assertFalse($formularium->fresh()->aktif);
    }

    public function test_filter_golongan_menyaring_hasil(): void
    {
        $this->obatBaru(['kode' => 'OBT-101', 'nama_generik' => 'Obat Keras', 'golongan' => 'keras']);
        $this->obatBaru(['kode' => 'OBT-102', 'nama_generik' => 'Obat Bebas', 'golongan' => 'bebas']);

        $this->actingAs($this->petugasGudang())
            ->get(route('master.obat.index', ['golongan' => 'keras']))
            ->assertOk()
            ->assertSee('Obat Keras', false)
            ->assertDontSee('Obat Bebas', false);
    }

    public function test_filter_kategori_dan_status_dapat_dikombinasikan(): void
    {
        $kategori = KategoriObat::factory()->create();
        $this->obatBaru(['kode' => 'OBF-001', 'nama_generik' => 'Cocok', 'kategori_obat_id' => $kategori->id, 'aktif' => true]);
        $this->obatBaru(['kode' => 'OBF-002', 'nama_generik' => 'Beda Kategori', 'kategori_obat_id' => null, 'aktif' => true]);
        $this->obatBaru(['kode' => 'OBF-003', 'nama_generik' => 'Sudah Mati', 'kategori_obat_id' => $kategori->id, 'aktif' => false]);

        $this->actingAs($this->petugasGudang())
            ->get(route('master.obat.index', [
                'kategori_obat_id' => $kategori->id,
                'status' => 'aktif',
            ]))
            ->assertOk()
            ->assertSee('OBF-001', false)
            ->assertDontSee('OBF-002', false)
            ->assertDontSee('OBF-003', false);
    }

    public function test_filter_melalui_ajax_mengembalikan_baris_tersaring(): void
    {
        $this->obatBaru(['nama_generik' => 'Amoksisilin']);
        $this->obatBaru(['nama_generik' => 'Parasetamol']);

        $respon = $this->actingAs($this->petugasGudang())
            ->getJson(route('master.obat.index', ['cari' => 'amoksisilin', 'golongan' => 'keras']));

        $respon->assertOk();
        $this->assertStringContainsString('Amoksisilin', (string) $respon->json('tabel'));
        $this->assertStringNotContainsString('Parasetamol', (string) $respon->json('tabel'));
    }

    public function test_audit_tertulis_untuk_master_lama(): void
    {
        $satuan = Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $this->actingAs($this->petugasGudang())
            ->put(route('master.satuan.update', $satuan), ['kode' => 'TAB', 'nama' => 'Tablet Salut']);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => 'satuan',
            'entitas_id' => $satuan->id,
        ]);
    }
}
