<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SkemaBatchEmpatTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_tabel_batch_empat_tersedia(): void
    {
        $tabel = [
            'rko', 'rko_item',
            'resep', 'resep_item', 'penggunaan', 'penggunaan_item',
            'opname', 'opname_item',
            'pagu_anggaran', 'mutasi_anggaran',
            'riwayat_konsumsi', 'prediksi_kebutuhan', 'peringatan_dini',
            'pemusnahan', 'pemusnahan_item', 'retur', 'retur_item',
            'peringatan_stok', 'laporan_jadwal', 'sync_queue',
        ];

        foreach ($tabel as $nama) {
            $this->assertTrue(Schema::hasTable($nama), "Tabel {$nama} tidak ada.");
        }
    }

    public function test_penggunaan_merujuk_resep(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $dokter = User::factory()->create();
        $obat = Obat::factory()->create();

        $resepId = DB::table('resep')->insertGetId([
            'fasilitas_id' => $fasilitas->id,
            'nomor' => 'RSP-001',
            'tanggal' => '2026-11-27',
            'dokter_id' => $dokter->id,
            'jenis_layanan' => 'rawat_jalan',
            'status' => 'draf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('resep_item')->insert([
            'resep_id' => $resepId,
            'obat_id' => $obat->id,
            'jumlah' => 10,
            'jenis' => 'reguler',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $penggunaanId = DB::table('penggunaan')->insertGetId([
            'nomor' => 'PGN-001',
            'fasilitas_id' => $fasilitas->id,
            'resep_id' => $resepId,
            'tanggal' => '2026-11-27',
            'jenis_layanan' => 'rawat_jalan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame($resepId, (int) DB::table('penggunaan')->where('id', $penggunaanId)->value('resep_id'));
        $this->assertSame('reguler', DB::table('resep_item')->value('jenis'));
    }

    public function test_riwayat_konsumsi_unik_per_obat_fasilitas_periode(): void
    {
        $obat = Obat::factory()->create();
        $fasilitas = Fasilitas::factory()->create();

        $baris = [
            'obat_id' => $obat->id,
            'fasilitas_id' => $fasilitas->id,
            'periode' => '2026-11-01',
            'jumlah_keluar' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('riwayat_konsumsi')->insert($baris);

        $this->expectException(QueryException::class);

        DB::table('riwayat_konsumsi')->insert($baris);
    }

    public function test_prediksi_kebutuhan_unik_dan_confidence_desimal(): void
    {
        $obat = Obat::factory()->create();
        $fasilitas = Fasilitas::factory()->create();

        $baris = [
            'obat_id' => $obat->id,
            'fasilitas_id' => $fasilitas->id,
            'periode_prediksi' => '2026-12-01',
            'prediksi_jumlah' => 250,
            'confidence' => 87.50,
            'metode' => 'exponential_smoothing',
            'dihitung_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('prediksi_kebutuhan')->insert($baris);

        $this->assertEqualsWithDelta(87.5, (float) DB::table('prediksi_kebutuhan')->value('confidence'), 0.01);

        $this->expectException(QueryException::class);

        DB::table('prediksi_kebutuhan')->insert($baris);
    }

    public function test_pagu_anggaran_unik_per_fasilitas_periode_sumber_dana(): void
    {
        $fasilitas = Fasilitas::factory()->create();

        $baris = [
            'fasilitas_id' => $fasilitas->id,
            'periode' => 2027,
            'sumber_dana' => 'apbd',
            'nilai' => 150000000.00,
            'status' => 'draf',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('pagu_anggaran')->insert($baris);

        $this->expectException(QueryException::class);

        DB::table('pagu_anggaran')->insert($baris);
    }

    public function test_rko_unik_per_fasilitas_periode_versi(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $user = User::factory()->create();

        $baris = [
            'fasilitas_id' => $fasilitas->id,
            'periode' => '2027-01-01',
            'versi' => 1,
            'diajukan_oleh' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('rko')->insert(array_merge($baris, ['nomor' => 'RKO-001']));

        $this->expectException(QueryException::class);

        DB::table('rko')->insert(array_merge($baris, ['nomor' => 'RKO-002']));
    }

    public function test_sync_queue_hanya_memiliki_created_at_dan_menyimpan_json(): void
    {
        $this->assertTrue(Schema::hasColumn('sync_queue', 'created_at'));
        $this->assertFalse(Schema::hasColumn('sync_queue', 'updated_at'));

        $user = User::factory()->create();

        DB::table('sync_queue')->insert([
            'pengguna_id' => $user->id,
            'perangkat_id' => 'TABLET-01',
            'entitas' => 'mutasi_stok',
            'entitas_id' => 'local-uuid-1',
            'aksi' => 'create',
            'payload' => json_encode(['jumlah' => 5, 'obat_id' => 1]),
            'status' => 'tertunda',
            'percobaan' => 0,
            'created_at' => now(),
        ]);

        $this->assertSame(1, DB::table('sync_queue')->count());
        $this->assertArrayHasKey('jumlah', json_decode((string) DB::table('sync_queue')->value('payload'), true));
    }

    public function test_opname_dan_pemusnahan_merujuk_lokasi_penyimpanan(): void
    {
        $lokasi = LokasiPenyimpanan::factory()->create();
        $user = User::factory()->create();

        $opnameId = DB::table('opname')->insertGetId([
            'nomor' => 'OPN-001',
            'lokasi_penyimpanan_id' => $lokasi->id,
            'tanggal' => '2026-11-27',
            'status' => 'berjalan',
            'petugas_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pemusnahanId = DB::table('pemusnahan')->insertGetId([
            'lokasi_penyimpanan_id' => $lokasi->id,
            'nomor' => 'PMS-001',
            'tanggal' => '2026-11-27',
            'alasan' => 'kedaluwarsa',
            'status' => 'draf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame($lokasi->id, (int) DB::table('opname')->where('id', $opnameId)->value('lokasi_penyimpanan_id'));
        $this->assertSame($lokasi->id, (int) DB::table('pemusnahan')->where('id', $pemusnahanId)->value('lokasi_penyimpanan_id'));
    }
}
