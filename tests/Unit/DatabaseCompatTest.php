<?php

namespace Tests\Unit;

use App\Support\Database\DatabaseCompat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseCompatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('compat_probe', function ($table): void {
            $table->increments('id');
            $table->string('nama');
            $table->dateTime('terjadi_pada');
            $table->text('meta')->nullable();
        });

        DB::table('compat_probe')->insert([
            ['nama' => 'Parasetamol 500mg', 'terjadi_pada' => '2026-09-05 08:00:00', 'meta' => '{"satuan":"tablet"}'],
            ['nama' => 'Amoxicillin 250mg', 'terjadi_pada' => '2026-09-20 10:00:00', 'meta' => '{"satuan":"kapsul"}'],
            ['nama' => 'Parasetamol sirup 100%_asli', 'terjadi_pada' => '2026-10-02 09:00:00', 'meta' => '{"satuan":"botol"}'],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('compat_probe');

        parent::tearDown();
    }

    public function test_driver_melaporkan_sqlite_pada_environment_test(): void
    {
        $this->assertSame('sqlite', DatabaseCompat::driver());
        $this->assertTrue(DatabaseCompat::isSqlite());
        $this->assertFalse(DatabaseCompat::isMysql());
    }

    public function test_date_trunc_menghasilkan_agregat_bulanan_yang_benar(): void
    {
        $rows = DB::table('compat_probe')
            ->selectRaw(DatabaseCompat::dateTrunc('terjadi_pada', 'month').' as periode, COUNT(*) as jumlah')
            ->groupByRaw(DatabaseCompat::dateTrunc('terjadi_pada', 'month'))
            ->orderBy('periode')
            ->get();

        $this->assertCount(2, $rows);
        $this->assertSame('2026-09', $rows[0]->periode);
        $this->assertSame(2, (int) $rows[0]->jumlah);
        $this->assertSame('2026-10', $rows[1]->periode);
    }

    public function test_date_trunc_menolak_granularitas_tidak_dikenal(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DatabaseCompat::dateTrunc('terjadi_pada', 'hour');
    }

    public function test_group_concat_menggabungkan_dengan_separator(): void
    {
        $result = DB::table('compat_probe')
            ->selectRaw(DatabaseCompat::groupConcat('nama', '; ').' as daftar')
            ->value('daftar');

        $this->assertStringContainsString('; ', $result);
        $this->assertStringContainsString('Parasetamol 500mg', $result);
    }

    public function test_like_search_menemukan_istilah_di_banyak_kolom(): void
    {
        $count = DatabaseCompat::likeSearch(DB::table('compat_probe'), ['nama'], 'parasetamol')->count();

        $this->assertSame(2, $count);
    }

    public function test_like_search_memperlakukan_wildcard_sebagai_harfiah(): void
    {
        // Tanpa escaping, pola '%100%_asli%' akan cocok ke baris lain.
        $rows = DatabaseCompat::likeSearch(DB::table('compat_probe'), ['nama'], '100%_asli')->get();

        $this->assertCount(1, $rows);
        $this->assertStringContainsString('100%_asli', $rows[0]->nama);
    }

    public function test_json_extract_membaca_nilai_bersarang(): void
    {
        $satuan = DB::table('compat_probe')
            ->where('nama', 'Amoxicillin 250mg')
            ->selectRaw(DatabaseCompat::jsonExtract('meta', '$.satuan').' as satuan')
            ->value('satuan');

        $this->assertSame('kapsul', $satuan);
    }
}
