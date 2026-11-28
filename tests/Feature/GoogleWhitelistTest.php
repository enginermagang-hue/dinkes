<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Fasilitas;
use App\Models\GoogleWhitelist;
use App\Models\PenggunaFasilitas;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleWhitelistTest extends TestCase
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

    private function kepalaPuskesmas(): User
    {
        $fasilitas = Fasilitas::factory()->create();

        $pengguna = User::factory()->create(['fasilitas_utama_id' => $fasilitas->id]);
        $pengguna->assignRole('KEPALA_PUSKESMAS');

        PenggunaFasilitas::factory()->create([
            'user_id' => $pengguna->id,
            'fasilitas_id' => $fasilitas->id,
            'aktif' => true,
        ]);

        return $pengguna;
    }

    public function test_tabel_memakai_skeleton_sesuai_kolom_dan_page_length(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('pengguna.whitelist'))
            ->assertOk()
            ->assertSee('data-skeleton-kolom="5"', false)
            ->assertSee('data-skeleton-baris="10"', false);
    }

    public function test_halaman_whitelist_hanya_untuk_kelola_pengguna(): void
    {
        $this->actingAs($this->kepalaPuskesmas())
            ->get(route('pengguna.whitelist'))
            ->assertForbidden();
    }

    public function test_admin_dapat_menambah_email_whitelist(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('pengguna.whitelist.store'), ['email' => 'Sari.Apoteker@Gmail.com'])
            ->assertRedirect();

        $whitelist = GoogleWhitelist::query()->firstOrFail();

        $this->assertSame('sari.apoteker@gmail.com', $whitelist->email);
        $this->assertTrue($whitelist->aktif);
        $this->assertSame($admin->id, $whitelist->disetujui_oleh);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'google_whitelist',
            'aksi' => AuditLog::AKSI_CREATE,
            'entitas_id' => $whitelist->id,
        ]);
    }

    public function test_email_nonaktif_diaktifkan_kembali_tanpa_duplikasi(): void
    {
        $admin = $this->admin();
        $whitelist = GoogleWhitelist::factory()->nonaktif()->create([
            'email' => 'dewi.puskesmas@gmail.com',
        ]);

        $this->actingAs($admin)
            ->post(route('pengguna.whitelist.store'), ['email' => 'dewi.puskesmas@gmail.com'])
            ->assertRedirect();

        $this->assertSame(1, GoogleWhitelist::query()->count());
        $this->assertTrue($whitelist->fresh()->aktif);
    }

    public function test_email_administrator_ditolak(): void
    {
        $admin = $this->admin();
        $admin->update(['email' => 'admin.google@example.test']);

        $this->actingAs($admin)
            ->post(route('pengguna.whitelist.store'), ['email' => 'admin.google@example.test'])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, GoogleWhitelist::query()->count());
    }

    public function test_status_dapat_dibalik_dan_email_dihapus(): void
    {
        $admin = $this->admin();
        $whitelist = GoogleWhitelist::factory()->create(['email' => 'hapus@gmail.com']);

        $this->actingAs($admin)
            ->post(route('pengguna.whitelist.toggle', $whitelist))
            ->assertRedirect();

        $this->assertFalse($whitelist->fresh()->aktif);

        $this->actingAs($admin)
            ->delete(route('pengguna.whitelist.destroy', $whitelist))
            ->assertRedirect();

        $this->assertDatabaseMissing('google_whitelist', ['id' => $whitelist->id]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'google_whitelist',
            'aksi' => AuditLog::AKSI_DELETE,
            'entitas_id' => $whitelist->id,
        ]);
    }

    public function test_index_mengembalikan_json_dan_mendukung_pencarian(): void
    {
        $admin = $this->admin();

        GoogleWhitelist::factory()->create(['email' => 'sari.apoteker@gmail.com']);
        GoogleWhitelist::factory()->create(['email' => 'budi.gudang@gmail.com']);

        $respons = $this->actingAs($admin)
            ->getJson(route('pengguna.whitelist', ['cari' => 'sari']))
            ->assertOk()
            ->assertJsonStructure(['tabel', 'paginasi']);

        $tabel = (string) $respons->json('tabel');

        $this->assertStringContainsString('sari.apoteker@gmail.com', $tabel);
        $this->assertStringNotContainsString('budi.gudang@gmail.com', $tabel);
    }

    public function test_toggle_ajax_mengembalikan_json(): void
    {
        $admin = $this->admin();
        $whitelist = GoogleWhitelist::factory()->create(['email' => 'toggle@gmail.com']);

        $this->actingAs($admin)
            ->postJson(route('pengguna.whitelist.toggle', $whitelist))
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertFalse($whitelist->fresh()->aktif);
    }

    public function test_akun_google_terhubung_ditampilkan(): void
    {
        $admin = $this->admin();
        $pengguna = User::factory()->create(['name' => 'Sari Apoteker', 'username' => 'sari.apoteker']);

        PenggunaTerhubung::factory()->create([
            'user_id' => $pengguna->id,
            'provider' => PenggunaTerhubung::PROVIDER_GOOGLE,
            'provider_user_id' => 'google-sari',
            'email_provider' => 'sari.apoteker@gmail.com',
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('pengguna.whitelist'))
            ->assertOk()
            ->assertSee('sari.apoteker@gmail.com')
            ->assertSee('Sari Apoteker');
    }
}
