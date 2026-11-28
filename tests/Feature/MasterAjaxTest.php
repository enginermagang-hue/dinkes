<?php

namespace Tests\Feature;

use App\Models\KategoriObat;
use App\Models\Obat;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kontrak AJAX halaman master: respons JSON berisi potongan HTML untuk tabel,
 * validasi 422 tanpa reload, dan fallback redirect tetap bekerja.
 */
class MasterAjaxTest extends TestCase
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

    public function test_index_ajax_mengembalikan_potongan_tabel_dan_paginasi(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);
        Satuan::factory()->create(['kode' => 'BTL', 'nama' => 'Botol']);

        $respons = $this->actingAs($this->petugasGudang())
            ->getJson(route('master.satuan.index', ['cari' => 'botol']))
            ->assertOk()
            ->assertJsonStructure(['tabel', 'paginasi']);

        $tabel = (string) $respons->json('tabel');

        $this->assertStringContainsString('Botol', $tabel);
        $this->assertStringNotContainsString('Tablet', $tabel);
        $this->assertStringNotContainsString('<html', $tabel);
        $this->assertStringContainsString('Menampilkan', (string) $respons->json('paginasi'));
    }

    public function test_index_ajax_pagination_membawa_query_cari(): void
    {
        Satuan::factory()->count(20)->sequence(fn ($s) => ['kode' => 'S'.str_pad((string) $s->index, 3, '0', STR_PAD_LEFT)])->create();

        $respons = $this->actingAs($this->petugasGudang())
            ->getJson(route('master.satuan.index', ['cari' => 'S0', 'page' => 2]))
            ->assertOk();

        $this->assertStringContainsString('cari=S0', (string) $respons->json('paginasi'));
    }

    public function test_index_tanpa_ajax_tetap_render_halaman_penuh(): void
    {
        Satuan::factory()->create(['kode' => 'FULL', 'nama' => 'Satuan Penuh']);

        $this->actingAs($this->petugasGudang())
            ->get(route('master.satuan.index'))
            ->assertOk()
            ->assertSee('app-shell', false)
            ->assertSee('<table', false)
            ->assertSee('Satuan Penuh', false);
    }

    public function test_simpan_ajax_mengembalikan_json_dan_data_tersimpan(): void
    {
        $this->actingAs($this->petugasGudang())
            ->postJson(route('master.satuan.store'), ['kode' => 'AJX', 'nama' => 'Satuan Ajax'])
            ->assertOk()
            ->assertJsonPath('message', 'Satuan ditambahkan.');

        $this->assertDatabaseHas('satuan', ['kode' => 'AJX']);
    }

    public function test_validasi_ajax_mengembalikan_422_dengan_peta_error(): void
    {
        Satuan::factory()->create(['kode' => 'TAB']);

        $this->actingAs($this->petugasGudang())
            ->postJson(route('master.satuan.store'), ['kode' => 'TAB', 'nama' => 'Duplikat'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kode');
    }

    public function test_simpan_tanpa_ajax_tetap_redirect(): void
    {
        $this->actingAs($this->petugasGudang())
            ->post(route('master.satuan.store'), ['kode' => 'RED', 'nama' => 'Satuan Redirect'])
            ->assertRedirect();

        $this->assertDatabaseHas('satuan', ['kode' => 'RED']);
    }

    public function test_toggle_ajax_mengembalikan_json(): void
    {
        $satuan = Satuan::factory()->create(['aktif' => true]);

        $this->actingAs($this->petugasGudang())
            ->postJson(route('master.satuan.toggle', $satuan))
            ->assertOk()
            ->assertJsonPath('message', 'Data dinonaktifkan.');

        $this->assertFalse($satuan->fresh()->aktif);
    }

    public function test_toggle_ajax_ditolak_bila_masih_dipakai(): void
    {
        $satuan = Satuan::factory()->create(['aktif' => true]);
        Obat::factory()->create(['satuan_id' => $satuan->id]);

        $this->actingAs($this->petugasGudang())
            ->postJson(route('master.satuan.toggle', $satuan))
            ->assertStatus(422)
            ->assertJsonValidationErrors('aktif');

        $this->assertTrue($satuan->fresh()->aktif);
    }

    public function test_update_ajax_memperbarui_data(): void
    {
        $kategori = KategoriObat::factory()->create(['kode' => 'ANT', 'nama' => 'Antibiotik']);

        $this->actingAs($this->petugasGudang())
            ->putJson(route('master.kategori.update', $kategori), ['kode' => 'ANT', 'nama' => 'Antibiotika'])
            ->assertOk()
            ->assertJsonPath('message', 'Kategori diperbarui.');

        $this->assertSame('Antibiotika', $kategori->fresh()->nama);
    }

    public function test_index_supplier_ajax_menyertakan_baris(): void
    {
        Supplier::factory()->create(['kode' => 'SUPAJX', 'nama' => 'PT Ajx']);

        $respons = $this->actingAs($this->petugasGudang())
            ->getJson(route('master.supplier.index'))
            ->assertOk();

        $this->assertStringContainsString('SUPAJX', (string) $respons->json('tabel'));
    }
}
