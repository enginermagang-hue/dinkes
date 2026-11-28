<?php

namespace Tests\Feature;

use App\Models\GoogleWhitelist;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use App\Services\Auth\GoogleAuthService;
use Database\Seeders\PeranSeeder;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);

        config([
            'services.google.client_id' => 'client-id-uji',
            'services.google.client_secret' => 'client-secret-uji',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $profilBerturut
     */
    private function googleDenganProfil(array $profilBerturut): GoogleAuthService
    {
        $antrean = [];

        foreach ($profilBerturut as $profil) {
            $antrean[] = new Response(200, [], json_encode([
                'access_token' => 'token-akses',
                'token_type' => 'Bearer',
            ]));
            $antrean[] = new Response(200, [], json_encode($profil));
        }

        $this->app->instance(GoogleAuthService::class, new GoogleAuthService(
            new Client(['handler' => HandlerStack::create(new MockHandler($antrean))])
        ));

        return $this->app->make(GoogleAuthService::class);
    }

    public function test_url_otorisasi_memuat_parameter_wajib(): void
    {
        $url = $this->app->make(GoogleAuthService::class)->urlOtorisasi();

        $this->assertStringStartsWith(GoogleAuthService::OTORISASI_URL, $url);
        $this->assertStringContainsString('client_id=client-id-uji', $url);
        $this->assertStringContainsString('response_type=code', $url);
        $this->assertStringContainsString('state=', $url);
    }

    public function test_state_tidak_valid_ditolak(): void
    {
        $this->get(route('google.callback', ['state' => 'palsu', 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
    }

    public function test_email_tidak_di_whitelist_diblokir(): void
    {
        $this->googleDenganProfil([[
            'sub' => 'google-123',
            'email' => 'orang.luar@gmail.com',
            'email_verified' => true,
        ]]);

        $this->withSession(['google.intent' => 'login']);

        $this->get(route('google.callback', ['state' => $this->state(), 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_email_whitelist_tetapi_belum_tertaut_ditolak(): void
    {
        GoogleWhitelist::factory()->create(['email' => 'apoteker@gmail.com']);

        $this->googleDenganProfil([[
            'sub' => 'google-456',
            'email' => 'apoteker@gmail.com',
        ]]);

        $this->withSession(['google.intent' => 'login']);

        $this->get(route('google.callback', ['state' => $this->state(), 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_google_berhasil_untuk_akun_tertaut(): void
    {
        $pengguna = User::factory()->create(['status' => User::STATUS_AKTIF]);
        $pengguna->assignRole('APOTEKER_PUSKESMAS');

        GoogleWhitelist::factory()->create(['email' => 'apoteker@gmail.com']);
        PenggunaTerhubung::factory()->create([
            'user_id' => $pengguna->id,
            'provider_user_id' => 'google-789',
            'email_provider' => 'apoteker@gmail.com',
        ]);

        $this->googleDenganProfil([[
            'sub' => 'google-789',
            'email' => 'apoteker@gmail.com',
        ]]);

        $this->withSession(['google.intent' => 'login']);

        $this->get(route('google.callback', ['state' => $this->state(), 'code' => 'abc']))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_peran_admin_dilarang_login_google(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('ADMIN_DINKES');

        GoogleWhitelist::factory()->create(['email' => 'admin@gmail.com']);
        PenggunaTerhubung::factory()->create([
            'user_id' => $pengguna->id,
            'provider_user_id' => 'google-admin',
            'email_provider' => 'admin@gmail.com',
        ]);

        $this->googleDenganProfil([[
            'sub' => 'google-admin',
            'email' => 'admin@gmail.com',
        ]]);

        $this->withSession(['google.intent' => 'login']);

        $this->get(route('google.callback', ['state' => $this->state(), 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_tautkan_dan_lepas_akun_google(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_FARMASI');
        GoogleWhitelist::factory()->create(['email' => 'petugas@gmail.com']);

        $this->googleDenganProfil([[
            'sub' => 'google-taUT',
            'email' => 'petugas@gmail.com',
        ]]);

        $this->actingAs($pengguna)
            ->withSession(['google.intent' => 'link'])
            ->get(route('google.callback', ['state' => $this->state(), 'code' => 'abc']))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('pengguna_terhubung', [
            'user_id' => $pengguna->id,
            'provider' => 'google',
            'provider_user_id' => 'google-taUT',
        ]);

        $this->actingAs($pengguna)
            ->delete(route('google.unlink'))
            ->assertRedirect();

        $this->assertDatabaseMissing('pengguna_terhubung', ['user_id' => $pengguna->id]);
    }

    public function test_tautkan_ditolak_bila_email_tidak_di_whitelist(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_FARMASI');

        $this->googleDenganProfil([[
            'sub' => 'google-x',
            'email' => 'bukan.whitelist@gmail.com',
        ]]);

        $this->actingAs($pengguna)
            ->withSession(['google.intent' => 'link'])
            ->get(route('google.callback', ['state' => $this->state(), 'code' => 'abc']))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseMissing('pengguna_terhubung', ['provider_user_id' => 'google-x']);
    }

    private function state(): string
    {
        cache()->put('google-state:state-uji', true, now()->addMinutes(10));

        return 'state-uji';
    }
}
