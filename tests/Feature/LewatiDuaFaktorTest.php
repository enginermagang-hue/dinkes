<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Support\Auth\Totp;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Peloncatan aktivasi 2FA hanya untuk pengembangan; produksi wajib ditolak.
 */
class LewatiDuaFaktorTest extends TestCase
{
    use RefreshDatabase;

    private function adminTanpa2fa(): User
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('ADMIN_DINKES');

        return $pengguna;
    }

    public function test_tombol_lewati_tampil_di_lingkungan_pengembangan(): void
    {
        $pengguna = $this->adminTanpa2fa();

        $this->actingAs($pengguna)
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('Lewati untuk sementara', false)
            ->assertSee('Waktu server:', false);
    }

    public function test_tombol_lewati_tidak_tampil_untuk_pengguna_tanpa_kewajiban_2fa(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_FARMASI');

        $this->actingAs($pengguna)
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertDontSee('Lewati untuk sementara', false);
    }

    public function test_lewati_membuka_akses_dashboard_pada_sesi_yang_sama(): void
    {
        $pengguna = $this->adminTanpa2fa();

        // Sebelum dilewati, dashboard tetap dipaksa ke setup.
        $this->actingAs($pengguna)->get('/')->assertRedirect(route('two-factor.setup'));

        $this->actingAs($pengguna)
            ->post(route('two-factor.lewati'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($pengguna)->get('/')->assertOk();

        $this->assertSame((int) $pengguna->id, (int) session('auth.2fa.dilewati'));
    }

    public function test_lewati_tercatat_pada_audit_log(): void
    {
        $pengguna = $this->adminTanpa2fa();

        $this->actingAs($pengguna)->post(route('two-factor.lewati'));

        $log = AuditLog::query()->where('user_id', $pengguna->id)->latest('id')->firstOrFail();

        $this->assertSame('dilewati_dev', $log->data_baru['hasil']);
        $this->assertContains($log->data_baru['lingkungan'], ['local', 'testing']);
    }

    public function test_lewati_ditolak_di_produksi(): void
    {
        $pengguna = $this->adminTanpa2fa();

        $this->app['env'] = 'production';

        $this->actingAs($pengguna)->post(route('two-factor.lewati'));

        // Flag sesi tidak boleh terbentuk dan layanan menolak peloncatan.
        $this->assertNull(session('auth.2fa.dilewati'));
        $this->assertFalse(app(AuthService::class)->bolehMelewati2fa($pengguna));
    }

    public function test_tombol_lewati_tidak_tampil_di_produksi(): void
    {
        $pengguna = $this->adminTanpa2fa();

        $this->app['env'] = 'production';

        $this->actingAs($pengguna)
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertDontSee('Lewati untuk sementara', false);
    }

    public function test_flag_lewati_tidak_berlaku_untuk_pengguna_lain(): void
    {
        $pengguna = $this->adminTanpa2fa();

        $this->actingAs($pengguna)->post(route('two-factor.lewati'));

        $lain = User::factory()->create();
        $lain->assignRole('KEPALA_DINAS');

        $this->actingAs($lain)->get('/')->assertRedirect(route('two-factor.setup'));
    }

    public function test_pengguna_dengan_2fa_aktif_tetap_diarahkan_ke_tantangan(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create([
            'password' => bcrypt('KataSandiKuat123!'),
            'two_factor_secret' => Totp::buatSecret(),
            'two_factor_aktif' => true,
        ]);
        $pengguna->assignRole('APOTEKER_RSUD');

        $this->post(route('login.store'), [
            'username' => $pengguna->email,
            'password' => 'KataSandiKuat123!',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
    }
}
