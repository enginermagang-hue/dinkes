<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AksesService;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesServiceTest extends TestCase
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

    public function test_tamu_tidak_boleh_aksi_dan_menu_berizin(): void
    {
        $akses = app(AksesService::class);

        $this->assertFalse($akses->bolehAksi('obat.lihat'));
        $this->assertFalse($akses->bolehLihatMenu(['izin' => 'obat.lihat']));
        $this->assertTrue($akses->bolehLihatMenu(['izin' => null]));
    }

    public function test_peran_baca_hanya_boleh_melihat(): void
    {
        $dokter = $this->pengguna('DOKTER');
        $akses = app(AksesService::class);

        $this->assertTrue($akses->bolehAksi('obat.lihat', $dokter));
        $this->assertFalse($akses->bolehAksi('obat.kelola', $dokter));
    }

    public function test_peran_kelola_boleh_melihat_dan_mengubah(): void
    {
        $apoteker = $this->pengguna('APOTEKER_GUDANG');
        $akses = app(AksesService::class);

        $this->assertTrue($akses->bolehAksi('obat.lihat', $apoteker));
        $this->assertTrue($akses->bolehAksi('obat.kelola', $apoteker));
    }

    public function test_admin_dinas_boleh_semua_izin(): void
    {
        $admin = $this->pengguna('ADMIN_DINKES');
        $akses = app(AksesService::class);

        $this->assertTrue($akses->bolehAksi('audit.lihat', $admin));
        $this->assertTrue($akses->bolehAksi('pengguna.kelola', $admin));
    }

    public function test_menu_terlihat_membuang_item_tanpa_izin(): void
    {
        $dokter = $this->pengguna('DOKTER');
        $menu = [
            ['label' => 'Dashboard', 'izin' => null],
            ['seksi' => 'Master Data', 'label' => 'Obat', 'izin' => 'obat.lihat'],
            ['seksi' => 'Administrasi', 'label' => 'Pengguna', 'izin' => 'pengguna.lihat'],
            ['label' => 'Audit Log', 'izin' => 'audit.lihat'],
        ];

        $hasil = app(AksesService::class)->menuTerlihat($menu, $dokter);

        $this->assertSame(['Dashboard', 'Obat'], array_column($hasil, 'label'));
        $this->assertSame('Master Data', $hasil[1]['seksi']);
    }

    public function test_menu_terlihat_tidak_menyisakan_seksi_kosong(): void
    {
        $dokter = $this->pengguna('DOKTER');
        $menu = [
            ['seksi' => 'Administrasi', 'label' => 'Pengguna', 'izin' => 'pengguna.lihat'],
            ['label' => 'Audit Log', 'izin' => 'audit.lihat'],
        ];

        $this->assertSame([], app(AksesService::class)->menuTerlihat($menu, $dokter));
    }

    public function test_menu_terlihat_tidak_mengulang_penanda_seksi(): void
    {
        $dokter = $this->pengguna('DOKTER');
        $menu = [
            ['seksi' => 'Master Data', 'label' => 'Obat', 'izin' => 'obat.lihat'],
            ['label' => 'Satuan', 'izin' => 'obat.lihat'],
        ];

        $hasil = app(AksesService::class)->menuTerlihat($menu, $dokter);

        $this->assertSame('Master Data', $hasil[0]['seksi']);
        $this->assertArrayNotHasKey('seksi', $hasil[1]);
    }
}
