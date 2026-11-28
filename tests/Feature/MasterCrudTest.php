<?php

namespace Tests\Feature;

use App\Models\Diagnosa;
use App\Models\KategoriObat;
use App\Models\Obat;
use App\Models\ObatHarga;
use App\Models\Penggunaan;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterCrudTest extends TestCase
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

    private function dokter(): User
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('DOKTER');

        return $pengguna;
    }

    public function test_index_satuan_dapat_dibuka_dan_menampilkan_data(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $this->actingAs($this->petugasGudang())
            ->get(route('master.satuan.index'))
            ->assertOk()
            ->assertSee('Tablet', false)
            ->assertSee('TAB', false);
    }

    public function test_satuan_baru_tersimpan_aktif(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.satuan.store'), ['kode' => 'BTL', 'nama' => 'Botol'])
            ->assertRedirect();

        $this->assertDatabaseHas('satuan', ['kode' => 'BTL', 'nama' => 'Botol', 'aktif' => true]);
    }

    public function test_kode_satuan_harus_unik(): void
    {
        Satuan::factory()->create(['kode' => 'TAB']);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.satuan.store'), ['kode' => 'TAB', 'nama' => 'Duplikat'])
            ->assertSessionHasErrors('kode');
    }

    public function test_satuan_dapat_diubah(): void
    {
        $satuan = Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $this->actingAs($this->petugasGudang())
            ->put(route('master.satuan.update', $satuan), ['kode' => 'TAB', 'nama' => 'Tablet Salut'])
            ->assertRedirect();

        $this->assertSame('Tablet Salut', $satuan->fresh()->nama);
    }

    public function test_toggle_menonaktifkan_dan_mengaktifkan_kembali(): void
    {
        $satuan = Satuan::factory()->create(['aktif' => true]);

        $this->actingAs($this->petugasGudang())->post(route('master.satuan.toggle', $satuan));
        $this->assertFalse($satuan->fresh()->aktif);

        $this->actingAs($this->petugasGudang())->post(route('master.satuan.toggle', $satuan));
        $this->assertTrue($satuan->fresh()->aktif);
    }

    public function test_satuan_yang_dipakai_obat_tidak_dapat_dinonaktifkan(): void
    {
        $satuan = Satuan::factory()->create(['aktif' => true]);
        Obat::factory()->create(['satuan_id' => $satuan->id]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.satuan.toggle', $satuan))
            ->assertSessionHasErrors('aktif');

        $this->assertTrue($satuan->fresh()->aktif);
    }

    public function test_pencarian_satuan_menyaring_hasil(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);
        Satuan::factory()->create(['kode' => 'BTL', 'nama' => 'Botol']);

        $this->actingAs($this->petugasGudang())
            ->get(route('master.satuan.index', ['cari' => 'botol']))
            ->assertOk()
            ->assertSee('Botol', false)
            ->assertDontSee('Tablet', false);
    }

    public function test_kategori_dapat_ditambah_dan_diubah(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.kategori.store'), ['kode' => 'ANTB', 'nama' => 'Antibiotik'])
            ->assertRedirect();

        $kategori = KategoriObat::query()->where('kode', 'ANTB')->firstOrFail();

        $this->actingAs($this->petugasGudang())
            ->put(route('master.kategori.update', $kategori), ['kode' => 'ANTB', 'nama' => 'Antibiotika'])
            ->assertRedirect();

        $this->assertSame('Antibiotika', $kategori->fresh()->nama);
    }

    public function test_kategori_dipakai_obat_tidak_dapat_dinonaktifkan(): void
    {
        $kategori = KategoriObat::factory()->create(['aktif' => true]);
        Obat::factory()->create(['kategori_obat_id' => $kategori->id]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.kategori.toggle', $kategori))
            ->assertSessionHasErrors('aktif');
    }

    public function test_diagnosa_tersimpan_dengan_kategori_opsional(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.diagnosa.store'), [
                'kode' => 'A09',
                'nama' => 'Diare dan gastroenteritis',
                'kategori' => 'Infeksi',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('diagnosa', ['kode' => 'A09', 'kategori' => 'Infeksi']);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.diagnosa.store'), ['kode' => 'B10', 'nama' => 'Infeksi virus'])
            ->assertRedirect();

        $this->assertDatabaseHas('diagnosa', ['kode' => 'B10', 'kategori' => null]);
    }

    public function test_diagnosa_yang_dipakai_pelayanan_tidak_dapat_dinonaktifkan(): void
    {
        $diagnosa = Diagnosa::factory()->create(['aktif' => true]);
        Penggunaan::factory()->create(['diagnosa_id' => $diagnosa->id]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.diagnosa.toggle', $diagnosa))
            ->assertSessionHasErrors('aktif');
    }

    public function test_supplier_tersimpan_dengan_lead_time(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.supplier.store'), [
                'kode' => 'SUP01',
                'nama' => 'PT Sehat Farma',
                'email' => 'sales@sehatfarma.test',
                'lead_time_hari' => 14,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('supplier', ['kode' => 'SUP01', 'lead_time_hari' => 14]);
    }

    public function test_supplier_menolak_email_tidak_valid(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.supplier.store'), [
                'kode' => 'SUP02',
                'nama' => 'PT Salah',
                'email' => 'bukan-email',
                'lead_time_hari' => 7,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_supplier_dipakai_harga_tidak_dapat_dinonaktifkan(): void
    {
        $supplier = Supplier::factory()->create(['aktif' => true]);
        ObatHarga::factory()->create(['supplier_id' => $supplier->id]);

        $this->actingAs($this->petugasGudang())
            ->post(route('master.supplier.toggle', $supplier))
            ->assertSessionHasErrors('aktif');
    }

    public function test_peran_tanpa_izin_kelola_hanya_dapat_melihat(): void
    {
        $dokter = $this->dokter();

        $this->actingAs($dokter)->get(route('master.satuan.index'))->assertOk();

        $this->actingAs($dokter)
            ->post(route('master.satuan.store'), ['kode' => 'XXX', 'nama' => 'Tidak Boleh'])
            ->assertForbidden();
    }

    public function test_peran_tanpa_izin_lihat_ditolak(): void
    {
        $kurir = User::factory()->create();
        $kurir->assignRole('KURIR');

        $this->actingAs($kurir)->get(route('master.satuan.index'))->assertForbidden();
    }
}
