<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, array<string, mixed>>
     */
    private function menu(): array
    {
        return require resource_path('views/components/layouts/nav.php');
    }

    /**
     * @return array<int, string>
     */
    private function namaSeksi(): array
    {
        return array_values(array_map(
            fn (array $item): string => (string) $item['seksi'],
            array_filter($this->menu(), fn (array $item): bool => isset($item['seksi']))
        ));
    }

    public function test_master_data_memiliki_seksi_sendiri(): void
    {
        $seksi = null;
        $master = [];

        foreach ($this->menu() as $item) {
            if (isset($item['seksi'])) {
                $seksi = $item['seksi'];
            }

            if (str_starts_with((string) $item['route'], 'master.')) {
                $master[$item['label']] = $seksi;
            }
        }

        $this->assertSame([
            'Obat dan BMHP' => 'Master Data',
            'Fasilitas' => 'Master Data',
            'Lokasi Penyimpanan' => 'Master Data',
            'Formularium' => 'Master Data',
            'Satuan' => 'Master Data',
            'Kategori Obat' => 'Master Data',
            'Diagnosa' => 'Master Data',
            'Supplier' => 'Master Data',
        ], $master);
    }

    public function test_urutan_seksi_sidebar_sesuai_modul(): void
    {
        $this->assertSame([
            'Persediaan',
            'Master Data',
            'Pengadaan',
            'Distribusi',
            'Perencanaan',
            'Administrasi',
        ], $this->namaSeksi());
    }

    public function test_tidak_ada_item_yang_kehilangan_seksi_induk(): void
    {
        $seksi = null;

        foreach ($this->menu() as $item) {
            if (isset($item['seksi'])) {
                $seksi = $item['seksi'];
            }

            // Dashboard berada sebelum seksi pertama sehingga boleh tanpa induk.
            if ($item['label'] === 'Dashboard') {
                continue;
            }

            $this->assertNotNull(
                $seksi,
                "Item '{$item['label']}' tidak berada dalam seksi mana pun."
            );
        }
    }

    public function test_header_master_data_dirender_terpisah_dari_persediaan(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('ADMIN_DINKES');

        $this->actingAs($pengguna);

        $html = $this->blade('<x-layouts.app judul="Uji"><p>x</p></x-layouts.app>')->__toString();

        $posisiPersediaan = strpos($html, 'Persediaan');
        $posisiStok = strpos($html, 'Stok dan Mutasi');
        $posisiMaster = strpos($html, 'Master Data');
        $posisiPengadaan = strpos($html, 'Pengadaan');

        $this->assertNotFalse($posisiPersediaan);
        $this->assertNotFalse($posisiStok);
        $this->assertNotFalse($posisiMaster);
        $this->assertNotFalse($posisiPengadaan);

        // Persediaan -> Stok -> Master Data -> Pengadaan
        $this->assertLessThan($posisiStok, $posisiPersediaan);
        $this->assertLessThan($posisiMaster, $posisiStok);
        $this->assertLessThan($posisiPengadaan, $posisiMaster);
    }

    public function test_menu_tanpa_izin_tidak_dirender_untuk_peran_terbatas(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('DOKTER');

        $this->actingAs($pengguna);

        $html = $this->blade('<x-layouts.app judul="Uji"><p>x</p></x-layouts.app>')->__toString();

        $this->assertStringContainsString('Obat dan BMHP', $html);
        $this->assertStringNotContainsString('Audit Log', $html);
        $this->assertStringNotContainsString('Pengguna', $html);
    }

    public function test_seksi_tanpa_item_terlihat_tidak_dirender(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('KURIR');

        $this->actingAs($pengguna);

        $html = $this->blade('<x-layouts.app judul="Uji"><p>x</p></x-layouts.app>')->__toString();

        $this->assertStringContainsString('Distribusi', $html);
        $this->assertStringNotContainsString('Master Data', $html);
        $this->assertStringNotContainsString('Administrasi', $html);
    }
}
