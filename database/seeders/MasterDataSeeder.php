<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\Formularium;
use App\Models\KategoriObat;
use App\Models\LokasiPenyimpanan;
use App\Models\Satuan;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed data master minimal yang dibutuhkan seluruh modul.
     * Idempoten: aman dijalankan berulang tanpa membuat duplikat.
     */
    public function run(): void
    {
        $satuan = [
            ['kode' => 'TAB', 'nama' => 'Tablet'],
            ['kode' => 'KAP', 'nama' => 'Kapsul'],
            ['kode' => 'BOT', 'nama' => 'Botol'],
            ['kode' => 'VIA', 'nama' => 'Vial'],
            ['kode' => 'AMP', 'nama' => 'Ampul'],
            ['kode' => 'STR', 'nama' => 'Strip'],
            ['kode' => 'TUB', 'nama' => 'Tube'],
            ['kode' => 'PCS', 'nama' => 'Pcs'],
        ];

        foreach ($satuan as $data) {
            Satuan::query()->updateOrCreate(['kode' => $data['kode']], $data + ['aktif' => true]);
        }

        $kategori = [
            ['kode' => 'ANTB', 'nama' => 'Antibiotik'],
            ['kode' => 'ANLG', 'nama' => 'Analgesik'],
            ['kode' => 'ANTH', 'nama' => 'Antihipertensi'],
            ['kode' => 'VITA', 'nama' => 'Vitamin'],
            ['kode' => 'ANTD', 'nama' => 'Antidiabetik'],
            ['kode' => 'BMHP', 'nama' => 'BMHP'],
        ];

        foreach ($kategori as $data) {
            KategoriObat::query()->updateOrCreate(['kode' => $data['kode']], $data + ['aktif' => true]);
        }

        $dinas = Fasilitas::query()->updateOrCreate(
            ['kode' => 'DINKES'],
            [
                'parent_id' => null,
                'nama' => 'Dinas Kesehatan Kabupaten/Kota',
                'jenis' => Fasilitas::JENIS_DINAS,
                'status' => Fasilitas::STATUS_AKTIF,
            ]
        );

        $puskesmas = Fasilitas::query()->updateOrCreate(
            ['kode' => 'PKM001'],
            [
                'parent_id' => $dinas->id,
                'nama' => 'Puskesmas Contoh',
                'jenis' => Fasilitas::JENIS_PUSKESMAS,
                'status' => Fasilitas::STATUS_AKTIF,
            ]
        );

        Fasilitas::query()->updateOrCreate(
            ['kode' => 'PST001'],
            [
                'parent_id' => $puskesmas->id,
                'nama' => 'Pustu Contoh',
                'jenis' => Fasilitas::JENIS_PUSTU,
                'status' => Fasilitas::STATUS_AKTIF,
            ]
        );

        LokasiPenyimpanan::query()->updateOrCreate(
            ['fasilitas_id' => $dinas->id, 'nama' => 'Gudang Farmasi Pusat'],
            [
                'jenis' => LokasiPenyimpanan::JENIS_GUDANG,
                'zona' => 'Zona A',
                'suhu' => '15-25 C',
                'aktif' => true,
            ]
        );

        LokasiPenyimpanan::query()->updateOrCreate(
            ['fasilitas_id' => $puskesmas->id, 'nama' => 'Ruang Obat Puskesmas'],
            [
                'jenis' => LokasiPenyimpanan::JENIS_RUANG_OBAT,
                'zona' => 'Zona B',
                'suhu' => '20-30 C',
                'aktif' => true,
            ]
        );

        $formularium = Formularium::query()->updateOrCreate(
            ['nama' => 'Formularium Dasar Puskesmas', 'jenis_fasilitas' => Formularium::JENIS_PUSKESMAS],
            [
                'berlaku_mulai' => now()->startOfYear()->toDateString(),
                'berlaku_sampai' => null,
                'aktif' => true,
            ]
        );

        Formularium::query()->updateOrCreate(
            ['nama' => 'Formularium Dasar RSUD', 'jenis_fasilitas' => Formularium::JENIS_RSUD],
            [
                'berlaku_mulai' => now()->startOfYear()->toDateString(),
                'berlaku_sampai' => null,
                'aktif' => true,
            ]
        );
    }
}
