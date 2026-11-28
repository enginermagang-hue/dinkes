<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Support\Auth\Totp;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutentikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    public function test_halaman_login_dapat_dibuka_tamu(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke aplikasi');
    }

    public function test_login_berhasil_dengan_username_dan_mencatat_audit(): void
    {
        $pengguna = User::factory()->create([
            'username' => 'andi.apoteker',
            'password' => Hash::make('KataSandiKuat123!'),
        ]);
        $pengguna->assignRole('APOTEKER_PUSKESMAS');

        $this->post(route('login.store'), [
            'username' => 'andi.apoteker',
            'password' => 'KataSandiKuat123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($pengguna);
        $this->assertNotNull($pengguna->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $pengguna->id,
            'aksi' => 'login',
            'entitas' => 'users',
        ]);
    }

    public function test_login_berhasil_dengan_email(): void
    {
        $pengguna = User::factory()->create([
            'email' => 'petugas@dinkes.test',
            'password' => Hash::make('KataSandiKuat123!'),
        ]);
        $pengguna->assignRole('PETUGAS_FARMASI');

        $this->post(route('login.store'), [
            'username' => 'petugas@dinkes.test',
            'password' => 'KataSandiKuat123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_kata_sandi_salah_ditolak_dan_dicatat(): void
    {
        User::factory()->create([
            'username' => 'andi.apoteker',
            'password' => Hash::make('KataSandiKuat123!'),
        ]);

        $this->post(route('login.store'), [
            'username' => 'andi.apoteker',
            'password' => 'salah',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_log', ['aksi' => 'login']);
        $this->assertSame(1, AuditLog::query()->whereNotNull('data_baru')->count());
    }

    public function test_akun_terkunci_setelah_lima_percobaan_gagal(): void
    {
        User::factory()->create([
            'username' => 'andi.apoteker',
            'password' => Hash::make('KataSandiKuat123!'),
        ]);

        for ($i = 0; $i < AuthService::MAKS_PERCOBAAN; $i++) {
            $this->post(route('login.store'), [
                'username' => 'andi.apoteker',
                'password' => 'salah',
            ])->assertSessionHasErrors('username');
        }

        $this->post(route('login.store'), [
            'username' => 'andi.apoteker',
            'password' => 'KataSandiKuat123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_masuk(): void
    {
        User::factory()->nonaktif()->create([
            'username' => 'budi.gudang',
            'password' => Hash::make('KataSandiKuat123!'),
        ]);

        $this->post(route('login.store'), [
            'username' => 'budi.gudang',
            'password' => 'KataSandiKuat123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_pengguna_dengan_2fa_aktif_diarahkan_ke_tantangan(): void
    {
        $pengguna = User::factory()->create([
            'username' => 'sari.apoteker',
            'password' => Hash::make('KataSandiKuat123!'),
            'two_factor_secret' => Totp::buatSecret(),
            'two_factor_aktif' => true,
        ]);
        $pengguna->assignRole('APOTEKER_RSUD');

        $this->post(route('login.store'), [
            'username' => 'sari.apoteker',
            'password' => 'KataSandiKuat123!',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
    }

    public function test_verifikasi_2fa_berhasil_membuat_sesi(): void
    {
        $secret = Totp::buatSecret();
        $pengguna = User::factory()->create([
            'username' => 'sari.apoteker',
            'password' => Hash::make('KataSandiKuat123!'),
            'two_factor_secret' => $secret,
            'two_factor_aktif' => true,
        ]);
        $pengguna->assignRole('APOTEKER_RSUD');

        $this->post(route('login.store'), [
            'username' => 'sari.apoteker',
            'password' => 'KataSandiKuat123!',
        ]);

        $this->post(route('two-factor.verify'), [
            'kode' => Totp::kode($secret),
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_verifikasi_2fa_salah_ditolak(): void
    {
        $secret = Totp::buatSecret();
        $pengguna = User::factory()->create([
            'username' => 'sari.apoteker',
            'password' => Hash::make('KataSandiKuat123!'),
            'two_factor_secret' => $secret,
            'two_factor_aktif' => true,
        ]);
        $pengguna->assignRole('APOTEKER_RSUD');

        $this->post(route('login.store'), [
            'username' => 'sari.apoteker',
            'password' => 'KataSandiKuat123!',
        ]);

        $kodeSalah = Totp::kode($secret) === '000000' ? '111111' : '000000';

        $this->post(route('two-factor.verify'), ['kode' => $kodeSalah])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    public function test_peran_wajib_2fa_diarahkan_untuk_aktivasi(): void
    {
        $pengguna = User::factory()->create([
            'username' => 'admin.dinas',
            'password' => Hash::make('KataSandiKuat123!'),
            'two_factor_aktif' => false,
        ]);
        $pengguna->assignRole('ADMIN_DINKES');

        $this->post(route('login.store'), [
            'username' => 'admin.dinas',
            'password' => 'KataSandiKuat123!',
        ])->assertRedirect(route('two-factor.setup'));
    }

    public function test_aktivasi_2fa_menyimpan_secret_terenkripsi(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_FARMASI');

        $this->actingAs($pengguna)->get(route('two-factor.setup'))->assertOk();

        $secret = session('auth.2fa.secret');
        $this->assertNotNull($secret);

        $this->actingAs($pengguna)
            ->post(route('two-factor.enable'), ['kode' => Totp::kode($secret)])
            ->assertRedirect(route('dashboard'));

        $pengguna->refresh();

        $this->assertTrue($pengguna->two_factor_aktif);
        $this->assertSame($secret, $pengguna->two_factor_secret);
    }

    public function test_peran_wajib_2fa_tidak_dapat_menonaktifkan(): void
    {
        $pengguna = User::factory()->create([
            'password' => Hash::make('KataSandiKuat123!'),
            'two_factor_secret' => Totp::buatSecret(),
            'two_factor_aktif' => true,
        ]);
        $pengguna->assignRole('KEPALA_DINAS');

        $this->actingAs($pengguna)
            ->post(route('two-factor.disable'), ['password' => 'KataSandiKuat123!'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($pengguna->fresh()->two_factor_aktif);
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_FARMASI');

        $this->actingAs($pengguna)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_log', ['user_id' => $pengguna->id, 'aksi' => 'logout']);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
