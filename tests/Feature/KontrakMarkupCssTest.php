<?php

namespace Tests\Feature;

use App\Models\Satuan;
use App\Models\User;
use App\Support\Database\DatabaseCompat;
use Database\Seeders\PeranSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mengunci kontrak antara markup komponen dan selektor CSS di app.css.
 * Bug sebelumnya: class table-head dipasang di <thead> sehingga selektor
 * `.table-head thead` tidak pernah cocok dan header tabel kehilangan gaya.
 */
class KontrakMarkupCssTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_table_head_menempel_pada_elemen_table(): void
    {
        $html = $this->blade(
            '<x-table :kepala="$kepala"><tr><td>A</td></tr></x-table>',
            ['kepala' => '<tr><th>Kolom</th></tr>']
        )->__toString();

        $this->assertMatchesRegularExpression(
            '/<table class="[^"]*table-head[^"]*"/',
            $html,
            'table-head harus berada pada <table> agar selektor .table-head thead berlaku.'
        );

        $this->assertDoesNotMatchRegularExpression('/<thead class="[^"]*table-head/', $html);
    }

    public function test_tbody_memakai_pembatas_baris_semantik(): void
    {
        $html = $this->blade('<x-table><tr><td>A</td></tr></x-table>')->__toString();

        $this->assertStringContainsString('class="table-rows"', $html);
    }

    public function test_tabel_berbingkai_memakai_header_dan_footer_kartu(): void
    {
        $html = $this->blade(
            '<x-table bingkai judul="Daftar Satuan"><tr><td>A</td></tr>
                <x-slot:kaki>Kaki</x-slot:kaki>
            </x-table>'
        )->__toString();

        $this->assertStringContainsString('card overflow-x-clip overflow-y-visible', $html);
        $this->assertStringContainsString('border-b border-slate-200 px-5 py-3', $html);
        $this->assertStringContainsString('border-t border-slate-200 px-5 py-3', $html);
        $this->assertStringContainsString('Daftar Satuan', $html);
    }

    public function test_tabel_kosong_menampilkan_empty_state_berbingkai_putus_putus(): void
    {
        $html = $this->blade(
            '<x-table bingkai :kosong="true" judul-kosong="Belum ada satuan" deskripsi-kosong="Tambahkan dulu." />'
        )->__toString();

        $this->assertStringContainsString('empty-state', $html);
        $this->assertStringContainsString('Belum ada satuan', $html);
        $this->assertStringContainsString('Tambahkan dulu.', $html);
        $this->assertStringNotContainsString('<table', $html);
    }

    public function test_class_yang_dipakai_komponen_benar_benar_ada_di_css(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        foreach (['.table-rows', '.table-row-hover', '.empty-state', '.table-head thead', '.table-sticky'] as $selektor) {
            $this->assertStringContainsString($selektor, $css, "Selektor {$selektor} tidak ditemukan di app.css.");
        }
    }

    public function test_like_search_menerima_eloquent_dan_query_builder(): void
    {
        $this->assertInstanceOf(
            Builder::class,
            DatabaseCompat::likeSearch(Satuan::query(), ['nama'], 'x')
        );

        $this->assertInstanceOf(
            \Illuminate\Database\Query\Builder::class,
            DatabaseCompat::likeSearch(DB::table('satuan'), ['nama'], 'x')
        );
    }

    public function test_urutan_bagian_tabel_mengikuti_struktur_kartu(): void
    {
        $html = $this->blade(
            '<x-table bingkai judul="Daftar" deskripsi="Keterangan">
                <x-slot:aksi><button>Tambah</button></x-slot:aksi>
                <x-slot:toolbar><form><input name="cari"></form></x-slot:toolbar>
                <x-slot:kepala><tr><th>Kolom</th></tr></x-slot:kepala>
                <tr><td>Isi</td></tr>
                <x-slot:kaki><span>Paginasi</span></x-slot:kaki>
            </x-table>'
        )->__toString();

        $posisiHeader = strpos($html, 'Daftar');
        $posisiToolbar = strpos($html, 'table-toolbar');
        $posisiTabel = strpos($html, '<table');
        $posisiKaki = strpos($html, 'Paginasi');

        $this->assertNotFalse($posisiHeader);
        $this->assertNotFalse($posisiToolbar);
        $this->assertNotFalse($posisiTabel);
        $this->assertNotFalse($posisiKaki);

        // card header -> toolbar -> tabel -> pagination
        $this->assertLessThan($posisiToolbar, $posisiHeader);
        $this->assertLessThan($posisiTabel, $posisiToolbar);
        $this->assertLessThan($posisiKaki, $posisiTabel);

        // Toolbar berada di dalam kartu, bukan di luar.
        $this->assertStringContainsString('card overflow-x-clip overflow-y-visible', $html);
    }

    public function test_toolbar_tidak_dirender_bila_slot_kosong(): void
    {
        $html = $this->blade('<x-table bingkai judul="Tanpa Toolbar"><tr><td>A</td></tr></x-table>')
            ->__toString();

        $this->assertStringNotContainsString('table-toolbar', $html);
    }

    public function test_class_table_toolbar_tersedia_di_css(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('.table-toolbar', $css);
    }

    public function test_searchbox_hanya_berisi_input_dan_ikon(): void
    {
        $html = $this->blade('<x-searchbox placeholder="Cari satuan" :value="\'TAB\'" />')->__toString();

        $this->assertStringContainsString('ri-search-line', $html);
        $this->assertStringContainsString('name="cari"', $html);
        $this->assertStringContainsString('search-field', $html);
        $this->assertStringContainsString('value="TAB"', $html);
        $this->assertStringContainsString('x-model="cari"', $html);
        $this->assertStringContainsString('debounce.400ms', $html);

        // Tanpa label dan tanpa tombol terpisah.
        $this->assertStringNotContainsString('field-label', $html);
        $this->assertStringNotContainsString('<button', $html);
    }

    public function test_halaman_master_memakai_tabel_dan_form_ajax(): void
    {
        $this->seed(PeranSeeder::class);
        Satuan::factory()->create(['kode' => 'UJI', 'nama' => 'Satuan Uji']);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('APOTEKER_GUDANG');

        $this->actingAs($pengguna)->get(route('master.satuan.index'))
            ->assertOk()
            ->assertSee('tabelAjax(', false)
            ->assertSee('x-data="formAjax"', false)
            ->assertSee('@submit.prevent="kirim($event)"', false)
            ->assertSee(':disabled="memproses"', false)
            ->assertSee('x-ref="baris"', false)
            ->assertSee('x-ref="paginasi"', false);
    }

    public function test_kolom_sticky_badan_tabel_putih_bukan_abu_abu(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        // Sel badan sticky harus putih agar sejajar sel lain.
        $this->assertMatchesRegularExpression(
            '/\.table-sticky\s*\{[^}]*bg-white/s',
            $css,
            'Sel badan .table-sticky harus memakai bg-white.'
        );

        // Header sticky menyatu dengan header. WAJIB menyebut thead karena
        // class table-head ada di <table>, sehingga .table-head .table-sticky
        // akan ikut menimpa <td> badan tabel.
        $this->assertMatchesRegularExpression(
            '/\.table-head\s+thead\s+\.table-sticky\s*\{[^}]*bg-slate-50/s',
            $css,
            'Selektor header sticky harus .table-head thead .table-sticky.'
        );

        $this->assertDoesNotMatchRegularExpression(
            '/\.table-head\s+\.table-sticky\s*[{,]/',
            $css,
            'Selektor tanpa thead akan menimpa sel badan tabel.'
        );

        // Varian gelap mengikuti aturan yang sama.
        $this->assertStringContainsString('.dark-surface .table-sticky', $css);
        $this->assertStringContainsString('.dark-surface .table-head thead .table-sticky', $css);
    }
}
