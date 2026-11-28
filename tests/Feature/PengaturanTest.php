<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pengaturan;
use App\Models\Satuan;
use App\Models\User;
use App\Services\Pengaturan\PengaturanService;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function admin(): User
    {
        $pengguna = User::factory()->penuh()->create();
        $pengguna->assignRole('ADMIN_DINKES');

        return $pengguna;
    }

    private function penggunaBiasa(): User
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('APOTEKER_GUDANG');

        return $pengguna;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('pengaturan.index'))->assertRedirect(route('login'));
    }

    public function test_peran_tanpa_izin_tidak_dapat_membuka_pengaturan(): void
    {
        $kurir = User::factory()->create();
        $kurir->assignRole('KURIR');

        $this->actingAs($kurir)->get(route('pengaturan.index'))->assertForbidden();
    }

    public function test_admin_melihat_nilai_default_sepuluh(): void
    {
        $this->actingAs($this->admin())
            ->get(route('pengaturan.index'))
            ->assertOk()
            ->assertSee('name="tabel_per_halaman"', false)
            ->assertSee('value="10"', false)
            ->assertSee('Simpan pengaturan', false);
    }

    public function test_admin_dapat_menyimpan_page_length(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('pengaturan.update'), ['tabel_per_halaman' => 25])
            ->assertRedirect();

        $this->assertDatabaseHas('pengaturan', [
            'kunci' => PengaturanService::KUNCI_PER_HALAMAN,
            'nilai' => '25',
            'diperbarui_oleh' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'pengaturan',
            'aksi' => AuditLog::AKSI_CREATE,
        ]);
        $this->assertSame(25, app(PengaturanService::class)->perHalaman());
    }

    public function test_nilai_di_luar_rentang_ditolak(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('pengaturan.update'), ['tabel_per_halaman' => 4])
            ->assertSessionHasErrors('tabel_per_halaman');

        $this->actingAs($admin)
            ->put(route('pengaturan.update'), ['tabel_per_halaman' => 101])
            ->assertSessionHasErrors('tabel_per_halaman');
    }

    public function test_page_length_global_memengaruhi_tabel_master(): void
    {
        Pengaturan::factory()->create([
            'kunci' => PengaturanService::KUNCI_PER_HALAMAN,
            'nilai' => '5',
        ]);

        Satuan::factory()->count(7)->create();

        $respons = $this->actingAs($this->penggunaBiasa())
            ->get(route('master.satuan.index'))
            ->assertOk();

        $daftar = $respons->viewData('daftar');

        $this->assertSame(5, $daftar->perPage());
        $this->assertCount(5, $daftar->items());
    }

    public function test_page_length_global_memengaruhi_skeleton_tabel(): void
    {
        Pengaturan::factory()->create([
            'kunci' => PengaturanService::KUNCI_PER_HALAMAN,
            'nilai' => '7',
        ]);

        $this->actingAs($this->admin())
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('data-skeleton-baris="7"', false);
    }

    public function test_service_fallback_dan_clamp_nilai(): void
    {
        $service = app(PengaturanService::class);

        $this->assertSame(PengaturanService::PER_HALAMAN_DEFAULT, $service->perHalaman());

        Pengaturan::factory()->create([
            'kunci' => PengaturanService::KUNCI_PER_HALAMAN,
            'nilai' => '500',
        ]);

        $this->assertSame(PengaturanService::PER_HALAMAN_MAX, app(PengaturanService::class)->perHalaman());

        Pengaturan::query()->where('kunci', PengaturanService::KUNCI_PER_HALAMAN)->update(['nilai' => '3']);

        $this->assertSame(PengaturanService::PER_HALAMAN_MIN, app(PengaturanService::class)->perHalaman());
    }
}
