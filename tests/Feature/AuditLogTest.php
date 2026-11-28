<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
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

    public function test_tabel_memakai_skeleton_sesuai_kolom_dan_page_length(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('data-skeleton-kolom="6"', false)
            ->assertSee('data-skeleton-baris="10"', false);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('audit.index'))->assertRedirect(route('login'));
    }

    public function test_peran_tanpa_izin_audit_ditolak(): void
    {
        $kurir = User::factory()->create();
        $kurir->assignRole('KURIR');

        $this->actingAs($kurir)->get(route('audit.index'))->assertForbidden();
    }

    public function test_audit_menampilkan_dan_memfilter_catatan(): void
    {
        $admin = $this->admin();
        $penggunaLain = User::factory()->create(['username' => 'petugas.lain']);

        AuditLog::factory()->create([
            'user_id' => $admin->id,
            'aksi' => AuditLog::AKSI_LOGIN,
            'entitas' => 'users',
            'entitas_id' => null,
            'data_baru' => ['hasil' => 'berhasil'],
            'ip_address' => '10.0.0.1',
        ]);

        AuditLog::factory()->create([
            'user_id' => $penggunaLain->id,
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => 'obat',
            'data_baru' => ['nama' => 'Amoksisilin'],
            'ip_address' => '10.0.0.2',
        ]);

        $this->actingAs($admin)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('10.0.0.1')
            ->assertSee('10.0.0.2');

        $this->actingAs($admin)
            ->get(route('audit.index', ['aksi' => AuditLog::AKSI_LOGIN]))
            ->assertOk()
            ->assertSee('10.0.0.1')
            ->assertDontSee('10.0.0.2');

        $this->actingAs($admin)
            ->get(route('audit.index', ['entitas' => 'obat']))
            ->assertOk()
            ->assertSee('10.0.0.2')
            ->assertDontSee('10.0.0.1');

        $this->actingAs($admin)
            ->get(route('audit.index', ['pengguna_id' => $penggunaLain->id]))
            ->assertOk()
            ->assertSee('10.0.0.2')
            ->assertDontSee('10.0.0.1');

        $this->actingAs($admin)
            ->get(route('audit.index', ['cari' => 'petugas.lain']))
            ->assertOk()
            ->assertSee('10.0.0.2')
            ->assertDontSee('10.0.0.1');
    }

    public function test_label_dan_badge_login_gagal(): void
    {
        $log = AuditLog::factory()->make([
            'aksi' => AuditLog::AKSI_LOGIN,
            'data_baru' => ['hasil' => 'gagal', 'identitas' => 'joko.gudang'],
        ]);

        $this->assertSame('Login gagal', $log->labelAksi());
        $this->assertSame('danger', $log->jenisAksi());
        $this->assertStringContainsString('gagal', $log->ringkasan());
        $this->assertStringContainsString('joko.gudang', $log->ringkasan());
    }

    public function test_login_berhasil_memakai_badge_brand(): void
    {
        $log = AuditLog::factory()->make([
            'aksi' => AuditLog::AKSI_LOGIN,
            'data_baru' => ['hasil' => 'berhasil'],
        ]);

        $this->assertSame('Login', $log->labelAksi());
        $this->assertSame('brand', $log->jenisAksi());
    }

    public function test_index_mengembalikan_json_dan_filter_ajax(): void
    {
        $admin = $this->admin();

        AuditLog::factory()->create([
            'user_id' => $admin->id,
            'aksi' => AuditLog::AKSI_LOGIN,
            'entitas' => 'users',
            'entitas_id' => null,
            'data_baru' => ['hasil' => 'berhasil'],
            'ip_address' => '10.2.2.1',
        ]);

        AuditLog::factory()->create([
            'user_id' => $admin->id,
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => 'obat',
            'data_baru' => ['nama' => 'Amoksisilin'],
            'ip_address' => '10.2.2.2',
        ]);

        $respons = $this->actingAs($admin)
            ->getJson(route('audit.index', ['aksi' => AuditLog::AKSI_LOGIN]))
            ->assertOk()
            ->assertJsonStructure(['tabel', 'paginasi']);

        $tabel = (string) $respons->json('tabel');

        $this->assertStringContainsString('10.2.2.1', $tabel);
        $this->assertStringNotContainsString('10.2.2.2', $tabel);
    }

    public function test_audit_dapat_diunduh_sebagai_csv(): void
    {
        $admin = $this->admin();
        $pengguna = User::factory()->create(['username' => 'ratna.cetak']);

        AuditLog::factory()->create([
            'user_id' => $pengguna->id,
            'aksi' => AuditLog::AKSI_LOGIN,
            'entitas' => 'users',
            'entitas_id' => null,
            'data_baru' => ['hasil' => 'berhasil'],
            'ip_address' => '10.9.9.1',
        ]);

        AuditLog::factory()->create([
            'user_id' => $pengguna->id,
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => 'obat',
            'data_baru' => ['nama' => 'Parasetamol'],
            'ip_address' => '10.9.9.2',
        ]);

        $respons = $this->actingAs($admin)
            ->get(route('audit.unduh', ['aksi' => AuditLog::AKSI_LOGIN]))
            ->assertOk()
            ->assertHeader('content-type');

        $csv = $respons->streamedContent();

        $this->assertStringContainsString('ratna.cetak', $csv);
        $this->assertStringContainsString('Login', $csv);
        $this->assertStringContainsString('10.9.9.1', $csv);
        $this->assertStringNotContainsString('10.9.9.2', $csv);
    }

    public function test_unduh_menolak_peran_tanpa_izin(): void
    {
        $kurir = User::factory()->create();
        $kurir->assignRole('KURIR');

        $this->actingAs($kurir)->get(route('audit.unduh'))->assertForbidden();
    }
}
