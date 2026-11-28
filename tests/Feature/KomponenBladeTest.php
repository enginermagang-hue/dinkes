<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KomponenBladeTest extends TestCase
{
    use RefreshDatabase;

    public function test_komponen_field_merender_label_dan_input(): void
    {
        $html = $this->blade('<x-field name="nama_obat" label="Nama obat" value="Amoksisilin" wajib />');

        $html->assertSee('Nama obat', false);
        $html->assertSee('name="nama_obat"', false);
        $html->assertSee('value="Amoksisilin"', false);
        $html->assertSee('field-label', false);
        $html->assertSee('required', false);
    }

    public function test_komponen_field_menampilkan_error_validasi(): void
    {
        $this->withViewErrors(['nama_obat' => 'Nama obat wajib diisi.']);

        $html = $this->blade('<x-field name="nama_obat" label="Nama obat" />');

        $html->assertSee('Nama obat wajib diisi.', false);
        $html->assertSee('field-error', false);
        $html->assertSee('aria-invalid="true"', false);
    }

    public function test_komponen_field_password_memiliki_tombol_tampil(): void
    {
        $html = $this->blade('<x-field name="password" label="Kata sandi" type="password" />');

        $html->assertSee('type="password"', false);
        $html->assertSee('ri-eye-line', false);
    }

    public function test_komponen_textarea_merender_isi(): void
    {
        $html = $this->blade('<x-textarea name="catatan" label="Catatan" value="Isi awal" :baris="3" />');

        $html->assertSee('catatan', false);
        $html->assertSee('Isi awal', false);
        $html->assertSee('rows="3"', false);
    }

    public function test_komponen_select_menandai_opsi_terpilih(): void
    {
        $html = $this->blade(
            '<x-select name="jenis" label="Jenis" :options="[\'gudang\' => \'Gudang\', \'ruang_obat\' => \'Ruang Obat\']" value="ruang_obat" />'
        );

        $html->assertSee('value="gudang"', false);
        $html->assertSee('Gudang', false);
        $html->assertSee('Ruang Obat', false);
        $html->assertSee('selected', false);
    }

    public function test_komponen_checkbox_dan_switch_merender_keadaan_tercentang(): void
    {
        $this->blade('<x-checkbox name="setuju" label="Setuju" :checked="true" />')
            ->assertSee('checked', false);

        $this->blade('<x-switch name="aktif" label="Aktif" :checked="true" />')
            ->assertSee('switch-track', false);
    }

    public function test_komponen_radio_group_merender_semua_opsi(): void
    {
        $html = $this->blade(
            '<x-radio-group name="prioritas" label="Prioritas" :options="[1 => \'Tinggi\', 2 => \'Sedang\']" :value="2" />'
        );

        $html->assertSee('value="1"', false);
        $html->assertSee('value="2"', false);
        $html->assertSee('Tinggi', false);
        $html->assertSee('Sedang', false);
    }

    public function test_komponen_alert_mendukung_varian_dan_gelap(): void
    {
        $this->blade('<x-alert jenis="success">Berhasil</x-alert>')
            ->assertSee('alert-success', false)
            ->assertSee('Berhasil', false);

        $this->blade('<x-alert jenis="danger" tone="dark">Gagal</x-alert>')
            ->assertSee('dark-surface', false);
    }

    public function test_layout_app_menampilkan_navigasi_sesuai_izin(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create(['name' => 'Ratna Apoteker']);
        $pengguna->assignRole('APOTEKER_GUDANG');

        $this->actingAs($pengguna);

        $html = $this->blade('<x-layouts.app judul="Stok"><p>Konten uji</p></x-layouts.app>');

        $html->assertSee('Stok dan Mutasi', false);
        $html->assertSee('Konten uji', false);
        $html->assertSee('RA', false);
        $html->assertSee('APOTEKER_GUDANG', false);
        $html->assertDontSee('Audit Log', false);
    }

    public function test_layout_app_menampilkan_menu_audit_untuk_auditor(): void
    {
        $this->seed(PeranSeeder::class);

        $auditor = User::factory()->create(['name' => 'Auditor Internal']);
        $auditor->assignRole('AUDITOR');

        $this->actingAs($auditor);

        $this->blade('<x-layouts.app judul="Dashboard"><p>x</p></x-layouts.app>')
            ->assertSee('Audit Log', false);
    }

    public function test_halaman_login_memakai_layout_auth_dan_komponen(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke aplikasi', false)
            ->assertSee('Nama pengguna atau email', false)
            ->assertSee('field-label', false);
    }

    public function test_dashboard_merender_kpi(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_GUDANG');

        $this->actingAs($pengguna)->get('/')
            ->assertOk()
            ->assertSee('Item stok terpantau', false)
            ->assertSee('Stok menipis', false)
            ->assertSee('app-shell', false);
    }
}
