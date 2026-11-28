<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Fasilitas;
use App\Models\PenggunaFasilitas;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenggunaHalamanTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function penggunaDi(Fasilitas $fasilitas, string $peran = 'PETUGAS_GUDANG', array $atribut = []): User
    {
        $pengguna = User::factory()->create(array_merge([
            'fasilitas_utama_id' => $fasilitas->id,
        ], $atribut));

        $pengguna->assignRole($peran);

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
        $this->penggunaDi(Fasilitas::factory()->create());

        $this->actingAs($admin)
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('data-skeleton-kolom="7"', false)
            ->assertSee('data-skeleton-baris="10"', false);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('pengguna.index'))->assertRedirect(route('login'));
    }

    public function test_peran_tanpa_izin_pengguna_tidak_dapat_membuka_halaman(): void
    {
        $pengguna = User::factory()->create();
        $pengguna->assignRole('KURIR');

        $this->actingAs($pengguna)->get(route('pengguna.index'))->assertForbidden();
    }

    public function test_kepala_fasilitas_hanya_melihat_pengguna_fasilitasnya(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $kepala = $this->penggunaDi($fasilitasA, 'KEPALA_PUSKESMAS');

        $this->penggunaDi($fasilitasA, 'PETUGAS_GUDANG', ['name' => 'Petugas Fasilitas A']);
        $this->penggunaDi($fasilitasB, 'PETUGAS_GUDANG', ['name' => 'Petugas Fasilitas B']);

        $this->actingAs($kepala)
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('Petugas Fasilitas A')
            ->assertDontSee('Petugas Fasilitas B');
    }

    public function test_index_mendukung_pencarian_dan_saringan(): void
    {
        $admin = $this->admin();
        $fasilitas = Fasilitas::factory()->create();

        $this->penggunaDi($fasilitas, 'PETUGAS_GUDANG', ['name' => 'Andi Petugas']);
        $this->penggunaDi($fasilitas, 'DOKTER', ['name' => 'Dewi Dokter']);

        $this->actingAs($admin)
            ->get(route('pengguna.index', ['cari' => 'Andi']))
            ->assertOk()
            ->assertSee('Andi Petugas')
            ->assertDontSee('Dewi Dokter');

        $this->actingAs($admin)
            ->get(route('pengguna.index', ['peran' => 'DOKTER']))
            ->assertOk()
            ->assertSee('Dewi Dokter')
            ->assertDontSee('Andi Petugas');
    }

    public function test_index_mengembalikan_json_untuk_ajax(): void
    {
        $admin = $this->admin();
        $this->penggunaDi(Fasilitas::factory()->create(), 'PETUGAS_GUDANG');

        $this->actingAs($admin)
            ->getJson(route('pengguna.index'))
            ->assertOk()
            ->assertJsonStructure(['tabel', 'paginasi']);
    }

    public function test_admin_dapat_menambah_pengguna(): void
    {
        $admin = $this->admin();
        $fasilitas = Fasilitas::factory()->create();

        $this->actingAs($admin)
            ->post(route('pengguna.store'), [
                'name' => 'Dewi Puskesmas',
                'username' => 'dewi.puskesmas',
                'email' => 'Dewi.Puskesmas@Example.test',
                'password' => 'KataSandiKuat123!',
                'password_confirmation' => 'KataSandiKuat123!',
                'status' => User::STATUS_AKTIF,
                'fasilitas_utama_id' => $fasilitas->id,
                'peran' => ['PETUGAS_GUDANG'],
                'fasilitas' => [$fasilitas->id],
            ])
            ->assertRedirect();

        $baru = User::query()->where('username', 'dewi.puskesmas')->firstOrFail();

        $this->assertSame('dewi.puskesmas@example.test', $baru->email);
        $this->assertTrue(Hash::check('KataSandiKuat123!', $baru->password));
        $this->assertTrue($baru->hasRole('PETUGAS_GUDANG'));
        $this->assertDatabaseHas('pengguna_fasilitas', [
            'user_id' => $baru->id,
            'fasilitas_id' => $fasilitas->id,
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'users',
            'aksi' => AuditLog::AKSI_CREATE,
            'entitas_id' => $baru->id,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'pengguna_peran',
            'entitas_id' => $baru->id,
        ]);
    }

    public function test_kata_sandi_lemah_ditolak(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('pengguna.store'), [
                'name' => 'Sandi Lemah',
                'username' => 'sandi.lemah',
                'email' => 'sandi@example.test',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
                'status' => User::STATUS_AKTIF,
                'peran' => ['PETUGAS_GUDANG'],
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['username' => 'sandi.lemah']);
    }

    public function test_admin_dapat_memperbarui_peran_dan_penugasan(): void
    {
        $admin = $this->admin();
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();
        $target = $this->penggunaDi($fasilitasA, 'PETUGAS_GUDANG');

        $this->actingAs($admin)
            ->put(route('pengguna.update', $target), [
                'name' => 'Nama Baru',
                'username' => $target->username,
                'email' => $target->email,
                'password' => '',
                'password_confirmation' => '',
                'status' => User::STATUS_AKTIF,
                'fasilitas_utama_id' => $fasilitasB->id,
                'peran' => ['PETUGAS_GUDANG', 'PETUGAS_FARMASI'],
                'fasilitas' => [$fasilitasA->id, $fasilitasB->id],
            ])
            ->assertRedirect(route('pengguna.show', $target));

        $target->refresh();

        $this->assertSame('Nama Baru', $target->name);
        $this->assertTrue($target->hasAllRoles(['PETUGAS_GUDANG', 'PETUGAS_FARMASI']));
        $this->assertSame($fasilitasB->id, $target->fasilitas_utama_id);
        $this->assertCount(2, $target->fasilitas);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'pengguna_peran',
            'entitas_id' => $target->id,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'pengguna_fasilitas',
            'entitas_id' => $target->id,
        ]);
    }

    public function test_admin_tidak_dapat_mencabut_peran_admin_dari_akun_sendiri(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('pengguna.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'password' => '',
                'password_confirmation' => '',
                'status' => User::STATUS_AKTIF,
                'peran' => ['PETUGAS_GUDANG'],
            ])
            ->assertSessionHasErrors('peran');

        $this->assertTrue($admin->fresh()->hasRole('ADMIN_DINKES'));
    }

    public function test_admin_tidak_dapat_mengunci_akun_sendiri(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('pengguna.status', $admin), [
                'status' => User::STATUS_TERKUNCI,
                'alasan' => 'Uji',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(User::STATUS_AKTIF, $admin->fresh()->status);
    }

    public function test_admin_tidak_dapat_menonaktifkan_diri_lewat_form_ubah(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('pengguna.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'password' => '',
                'password_confirmation' => '',
                'status' => User::STATUS_NONAKTIF,
                'peran' => ['ADMIN_DINKES'],
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(User::STATUS_AKTIF, $admin->fresh()->status);
    }

    public function test_aksi_status_ajax_mengembalikan_json(): void
    {
        $admin = $this->admin();
        $target = $this->penggunaDi(Fasilitas::factory()->create());

        $this->actingAs($admin)
            ->postJson(route('pengguna.status', $target), ['status' => User::STATUS_TERKUNCI])
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertSame(User::STATUS_TERKUNCI, $target->fresh()->status);
    }

    public function test_status_pengguna_dapat_dikunci_dan_dibuka(): void
    {
        $admin = $this->admin();
        $target = $this->penggunaDi(Fasilitas::factory()->create());

        $this->actingAs($admin)
            ->post(route('pengguna.status', $target), ['status' => User::STATUS_TERKUNCI])
            ->assertRedirect();

        $this->assertSame(User::STATUS_TERKUNCI, $target->fresh()->status);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'pengguna_status',
            'entitas_id' => $target->id,
        ]);

        $this->actingAs($admin)
            ->post(route('pengguna.status', $target), ['status' => User::STATUS_AKTIF])
            ->assertRedirect();

        $this->assertSame(User::STATUS_AKTIF, $target->fresh()->status);
    }

    public function test_detail_menghormati_batas_fasilitas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $kepala = $this->penggunaDi($fasilitasA, 'KEPALA_PUSKESMAS');
        $targetA = $this->penggunaDi($fasilitasA);
        $targetB = $this->penggunaDi($fasilitasB);

        $this->actingAs($kepala)->get(route('pengguna.show', $targetA))->assertOk();
        $this->actingAs($kepala)->get(route('pengguna.show', $targetB))->assertForbidden();

        PenggunaFasilitas::factory()->create([
            'user_id' => $targetB->id,
            'fasilitas_id' => $fasilitasA->id,
            'aktif' => true,
        ]);

        $this->actingAs($kepala)->get(route('pengguna.show', $targetB))->assertOk();
    }

    public function test_kepala_fasilitas_tidak_dapat_membuka_form_tambah(): void
    {
        $kepala = $this->penggunaDi(Fasilitas::factory()->create(), 'KEPALA_PUSKESMAS');

        $this->actingAs($kepala)->get(route('pengguna.create'))->assertForbidden();
    }

    public function test_reset_2fa_menonaktifkan_totp(): void
    {
        $admin = $this->admin();
        $target = User::factory()->penuh()->create();
        $target->assignRole('PETUGAS_GUDANG');

        $this->actingAs($admin)
            ->post(route('pengguna.reset-2fa', $target))
            ->assertRedirect();

        $target->refresh();

        $this->assertFalse($target->two_factor_aktif);
        $this->assertNull($target->two_factor_secret);
    }

    public function test_tautan_google_dapat_diputuskan(): void
    {
        $admin = $this->admin();
        $target = $this->penggunaDi(Fasilitas::factory()->create());

        PenggunaTerhubung::factory()->create([
            'user_id' => $target->id,
            'provider' => PenggunaTerhubung::PROVIDER_GOOGLE,
            'provider_user_id' => 'google-uji',
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('pengguna.google.putuskan', $target))
            ->assertRedirect();

        $this->assertDatabaseMissing('pengguna_terhubung', [
            'user_id' => $target->id,
            'provider' => PenggunaTerhubung::PROVIDER_GOOGLE,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas' => 'pengguna_google',
            'entitas_id' => $target->id,
        ]);
    }

    public function test_halaman_peran_dapat_diakses_pembaca(): void
    {
        $kepala = $this->penggunaDi(Fasilitas::factory()->create(), 'KEPALA_PUSKESMAS');

        $this->actingAs($kepala)
            ->get(route('pengguna.peran'))
            ->assertOk()
            ->assertSee('Peran dan Hak Akses')
            ->assertSee('Administrator Dinas')
            ->assertSee('Hak Akses per Modul');
    }

    public function test_halaman_peran_menolak_peran_tanpa_izin(): void
    {
        $kurir = User::factory()->create();
        $kurir->assignRole('KURIR');

        $this->actingAs($kurir)->get(route('pengguna.peran'))->assertForbidden();
    }
}
