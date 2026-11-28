<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class KomponenDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_merender_judul_aksi_dan_kaki(): void
    {
        $html = $this->blade(
            '<x-card judul="Ringkasan" deskripsi="Data stok">
                <p>Isi kartu</p>
                <x-slot:aksi><button>Ubah</button></x-slot:aksi>
                <x-slot:kaki>Kaki kartu</x-slot:kaki>
            </x-card>'
        );

        $html->assertSee('Ringkasan', false);
        $html->assertSee('Data stok', false);
        $html->assertSee('Isi kartu', false);
        $html->assertSee('Ubah', false);
        $html->assertSee('Kaki kartu', false);
        $html->assertSee('card-header', false);
        $html->assertSee('card-footer', false);
    }

    public function test_tabel_merender_kepala_dan_baris(): void
    {
        $html = $this->blade(
            '<x-table :padat="true">
                <x-slot:kepala><tr><th>Obat</th><th>Jumlah</th></tr></x-slot:kepala>
                <tr><td>Amoksisilin</td><td class="num">120</td></tr>
            </x-table>'
        );

        $html->assertSee('table-wrap', false);
        $html->assertSee('table-head', false);
        $html->assertSee('table-compact', false);
        $html->assertSee('Amoksisilin', false);
    }

    public function test_table_skeleton_memiliki_kolom_dan_baris_sesuai_prop(): void
    {
        $html = $this->blade('<x-table-skeleton :kolom="4" :baris="3" />')->__toString();

        $this->assertStringContainsString('data-skeleton-kolom="4"', $html);
        $this->assertStringContainsString('data-skeleton-baris="3"', $html);
        $this->assertSame(4, substr_count($html, '<th>'));
        $this->assertSame(12, substr_count($html, '<td>'));
        $this->assertSame(12, substr_count($html, 'class="skeleton block h-3'));
    }

    public function test_table_menurunkan_jumlah_kolom_skeleton_dari_header(): void
    {
        $html = $this->blade(
            '<x-table :baris="20">
                <x-slot:kepala><tr><th>A</th><th>B</th><th>C</th><th>D</th><th>E</th></tr></x-slot:kepala>
                <tr><td>x</td></tr>
            </x-table>'
        )->__toString();

        $this->assertStringContainsString('data-skeleton-kolom="5"', $html);
        $this->assertStringContainsString('data-skeleton-baris="20"', $html);
        $this->assertSame(100, substr_count($html, 'class="skeleton block h-3'));
    }

    public function test_table_skeleton_tetap_mendukung_baris_kerangka_lama(): void
    {
        $html = $this->blade(
            '<x-table :baris-kerangka="7">
                <x-slot:kepala><tr><th>A</th></tr></x-slot:kepala>
                <tr><td>x</td></tr>
            </x-table>'
        )->__toString();

        $this->assertStringContainsString('data-skeleton-baris="7"', $html);
    }

    public function test_badge_memakai_varian_dan_ikon(): void
    {
        $this->blade('<x-badge jenis="success">Disetujui</x-badge>')
            ->assertSee('badge-success', false)
            ->assertSee('Disetujui', false)
            ->assertSee('ri-checkbox-circle-line', false);

        $this->blade('<x-badge jenis="danger" ukuran="lg">Kritis</x-badge>')
            ->assertSee('badge-lg', false);
    }

    public function test_kpi_merender_nilai_tren_dan_progres(): void
    {
        $html = $this->blade(
            '<x-kpi label="Availability" nilai="92%" keterangan="Bulan ini" tren="Naik 4%" :progres="64" ikon="ri-box-3-line" />'
        );

        $html->assertSee('kpi-label', false);
        $html->assertSee('Availability', false);
        $html->assertSee('92%', false);
        $html->assertSee('Naik 4%', false);
        $html->assertSee('width: 64%', false);
        $html->assertSee('ri-box-3-line', false);
    }

    public function test_kpi_progres_dibatasi_rentang_nol_sampai_seratus(): void
    {
        $this->blade('<x-kpi label="Uji" nilai="1" :progres="150" />')
            ->assertSee('width: 100%', false);

        $this->blade('<x-kpi label="Uji" nilai="1" :progres="-20" />')
            ->assertSee('width: 0%', false);
    }

    public function test_pagination_merender_tautan_dan_halaman_aktif(): void
    {
        $paginator = new LengthAwarePaginator(
            items: [['id' => 1], ['id' => 2]],
            total: 40,
            perPage: 2,
            currentPage: 2,
            options: ['path' => '/stok']
        );

        $html = $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

        $html->assertSee('Menampilkan 3-4', false);
        $html->assertSee('dari 40 data', false);
        $html->assertSee('page-btn-active', false);
        $html->assertSee('page-btn-outline', false);
    }

    public function test_pagination_memakai_ikon_untuk_navigasi_sebelum_dan_berikutnya(): void
    {
        $paginator = new LengthAwarePaginator(
            items: [['id' => 1]],
            total: 40,
            perPage: 2,
            currentPage: 2,
            options: ['path' => '/stok']
        );

        $html = $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

        // Ikon Remix, bukan teks entitas HTML.
        $html->assertSee('ri-arrow-left-s-line', false);
        $html->assertSee('ri-arrow-right-s-line', false);
        $html->assertSee('aria-label="Halaman sebelumnya"', false);
        $html->assertSee('aria-label="Halaman berikutnya"', false);

        // Tidak ada entitas mentah yang bocor ke layar.
        $html->assertDontSee('&amp;laquo;', false);
        $html->assertDontSee('&amp;raquo;', false);
        $html->assertDontSee('Previous', false);
        $html->assertDontSee('Next', false);
    }

    public function test_pagination_menonaktifkan_tombol_pada_batas_halaman(): void
    {
        $halamanPertama = new LengthAwarePaginator(
            items: [['id' => 1]],
            total: 40,
            perPage: 2,
            currentPage: 1,
            options: ['path' => '/stok']
        );

        $html = $this->blade('<x-pagination :paginator="$halamanPertama" />', ['halamanPertama' => $halamanPertama]);

        $html->assertSee('page-btn-muted', false);
        $html->assertSee('aria-disabled="true"', false);
        $html->assertSee('ri-arrow-left-s-line', false);
    }

    public function test_pagination_tetap_menampilkan_nomor_halaman(): void
    {
        $paginator = new LengthAwarePaginator(
            items: [['id' => 1]],
            total: 40,
            perPage: 2,
            currentPage: 2,
            options: ['path' => '/stok']
        );

        $html = $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

        $html->assertSee('page-btn-active', false);
        $html->assertSee('>3<', false);
    }

    public function test_pagination_tanpa_halaman_tidak_menampilkan_navigasi(): void
    {
        $paginator = new LengthAwarePaginator([['id' => 1]], 1, 10, 1, ['path' => '/stok']);

        $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('Menampilkan 1 data', false)
            ->assertDontSee('page-btn', false);
    }

    public function test_empty_state_merender_judul_deskripsi_dan_aksi(): void
    {
        $html = $this->blade(
            '<x-empty-state judul="Stok kosong" deskripsi="Belum ada mutasi.">
                <x-slot:aksi><button>Tambah</button></x-slot:aksi>
            </x-empty-state>'
        );

        $html->assertSee('Stok kosong', false);
        $html->assertSee('Belum ada mutasi.', false);
        $html->assertSee('Tambah', false);
    }

    public function test_modal_memakai_alpine_dan_nama_unik(): void
    {
        $html = $this->blade(
            '<x-modal nama="modal-obat" judul="Tambah Obat" ukuran="lg">
                <p>Formulir</p>
                <x-slot:kaki><button>Simpan</button></x-slot:kaki>
            </x-modal>'
        );

        $html->assertSee('buka-modal', false);
        $html->assertSee("'modal-obat'", false);
        $html->assertSee('modal-panel', false);
        $html->assertSee('max-w-2xl', false);
        $html->assertSee('aria-modal="true"', false);
        $html->assertSee('Formulir', false);
    }

    public function test_spinner_skeleton_dan_progress_tampil(): void
    {
        $this->blade('<x-spinner ukuran="lg" />')
            ->assertSee('spinner-lg', false)
            ->assertSee('role="status"', false);

        $this->blade('<x-skeleton :baris="2" />')
            ->assertSee('skeleton', false);

        $this->blade('<x-progress :nilai="45" label="Serapan" />')
            ->assertSee('Serapan', false)
            ->assertSee('45%', false)
            ->assertSee('aria-valuenow="45"', false);
    }

    public function test_dashboard_memakai_komponen_kpi_dan_kartu(): void
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('PETUGAS_GUDANG');

        $this->actingAs($pengguna)->get('/')
            ->assertOk()
            ->assertSee('kpi-label', false)
            ->assertSee('Item stok terpantau', false)
            ->assertSee('badge-brand', false);
    }
}
