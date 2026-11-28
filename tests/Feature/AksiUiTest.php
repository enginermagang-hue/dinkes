<?php

namespace Tests\Feature;

use App\Models\Formularium;
use App\Models\FormulariumItem;
use App\Models\Obat;
use App\Models\Satuan;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tombol aksi hanya boleh tampil bagi pengguna yang punya izin tulis.
 */
class AksiUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function pengguna(string $peran): User
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole($peran);

        return $pengguna;
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function halamanMaster(): array
    {
        return [
            ['master.satuan.index', 'Tambah satuan'],
            ['master.kategori.index', 'Tambah kategori'],
            ['master.diagnosa.index', 'Tambah diagnosa'],
            ['master.obat.index', 'Tambah obat'],
            ['master.fasilitas.index', 'Tambah fasilitas'],
            ['master.lokasi.index', 'Tambah lokasi'],
            ['master.formularium.index', 'Tambah formularium'],
            ['master.supplier.index', 'Tambah supplier'],
        ];
    }

    public function test_tombol_tambah_tersembunyi_untuk_peran_baca(): void
    {
        $dokter = $this->pengguna('DOKTER');

        foreach ($this->halamanMaster() as [$rute, $label]) {
            $this->actingAs($dokter)
                ->get(route($rute))
                ->assertOk()
                ->assertDontSee($label);
        }
    }

    public function test_tombol_tambah_tampil_untuk_peran_kelola(): void
    {
        $apoteker = $this->pengguna('APOTEKER_GUDANG');

        foreach ($this->halamanMaster() as [$rute, $label]) {
            $this->actingAs($apoteker)
                ->get(route($rute))
                ->assertOk()
                ->assertSee($label);
        }
    }

    public function test_aksi_baris_tersembunyi_untuk_peran_baca(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $this->actingAs($this->pengguna('DOKTER'))
            ->get(route('master.satuan.index'))
            ->assertOk()
            ->assertSee('Tablet')
            ->assertDontSee('Ubah satuan')
            ->assertDontSee('bukaUbah')
            ->assertDontSee('/toggle')
            ->assertDontSee('Nonaktifkan');
    }

    public function test_aksi_baris_tampil_untuk_peran_kelola(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $this->actingAs($this->pengguna('APOTEKER_GUDANG'))
            ->get(route('master.satuan.index'))
            ->assertOk()
            ->assertSee('Ubah satuan')
            ->assertSee('bukaUbah')
            ->assertSee('/toggle')
            ->assertSee('Nonaktifkan');
    }

    public function test_aksi_ajax_tersembunyi_untuk_peran_baca(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $respons = $this->actingAs($this->pengguna('DOKTER'))
            ->getJson(route('master.satuan.index'))
            ->assertOk();

        $tabel = (string) $respons->json('tabel');

        $this->assertStringContainsString('Tablet', $tabel);
        $this->assertStringNotContainsString('bukaUbah', $tabel);
        $this->assertStringNotContainsString('/toggle', $tabel);
    }

    public function test_aksi_ajax_tampil_untuk_peran_kelola(): void
    {
        Satuan::factory()->create(['kode' => 'TAB', 'nama' => 'Tablet']);

        $respons = $this->actingAs($this->pengguna('APOTEKER_GUDANG'))
            ->getJson(route('master.satuan.index'))
            ->assertOk();

        $tabel = (string) $respons->json('tabel');

        $this->assertStringContainsString('bukaUbah', $tabel);
        $this->assertStringContainsString('/toggle', $tabel);
    }

    public function test_aksi_formularium_tersembunyi_untuk_peran_baca(): void
    {
        $formularium = Formularium::factory()->create();
        FormulariumItem::factory()->create([
            'formularium_id' => $formularium->id,
            'obat_id' => Obat::factory()->create()->id,
        ]);

        $this->actingAs($this->pengguna('DOKTER'))
            ->get(route('master.formularium.kelola', $formularium))
            ->assertOk()
            ->assertDontSee('Tambah item')
            ->assertDontSee('Hapus');
    }

    public function test_aksi_formularium_tampil_untuk_peran_kelola(): void
    {
        $formularium = Formularium::factory()->create();
        FormulariumItem::factory()->create([
            'formularium_id' => $formularium->id,
            'obat_id' => Obat::factory()->create()->id,
        ]);

        $this->actingAs($this->pengguna('APOTEKER_GUDANG'))
            ->get(route('master.formularium.kelola', $formularium))
            ->assertOk()
            ->assertSee('Tambah item')
            ->assertSee('Hapus');
    }
}
