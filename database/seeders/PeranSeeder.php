<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran baku sesuai PRD bagian 8.9.7 beserta peta izin awal.
 */
class PeranSeeder extends Seeder
{
    /**
     * Izin yang dipakai lintas modul.
     *
     * @var array<int, string>
     */
    public const IZIN = [
        'obat.lihat', 'obat.kelola',
        'stok.lihat', 'stok.mutasi',
        'pengadaan.lihat', 'pengadaan.kelola',
        'distribusi.lihat', 'distribusi.kelola',
        'anggaran.lihat', 'anggaran.kelola',
        'laporan.lihat', 'laporan.ekspor',
        'pengguna.lihat', 'pengguna.kelola',
        'audit.lihat',
        'pengaturan.kelola',
    ];

    /**
     * Nama peran baku: kode => label.
     *
     * @var array<string, string>
     */
    public const PERAN = [
        'ADMIN_DINKES' => 'Administrator Dinas',
        'KEPALA_DINAS' => 'Kepala Dinas',
        'KEPALA_BIDANG' => 'Kepala Bidang Farmasi',
        'APOTEKER_GUDANG' => 'Apoteker Gudang Dinas',
        'APOTEKER_PUSKESMAS' => 'Apoteker Puskesmas',
        'APOTEKER_RSUD' => 'Apoteker RSUD',
        'DIREKTUR_RSUD' => 'Direktur RSUD',
        'KEPALA_PUSKESMAS' => 'Kepala Puskesmas',
        'PETUGAS_GUDANG' => 'Petugas Gudang',
        'PETUGAS_FARMASI' => 'Petugas Farmasi',
        'DOKTER' => 'Dokter',
        'PEJABAT_PENGADAAN' => 'Pejabat Pengadaan',
        'PEJABAT_KEUANGAN' => 'Pejabat Keuangan',
        'KURIR' => 'Kurir',
        'AUDITOR' => 'Auditor',
    ];

    /**
     * Ringkasan cakupan akses per peran sesuai PRD 8.9.7.
     *
     * @var array<string, string>
     */
    public const CAKUPAN = [
        'ADMIN_DINKES' => 'Seluruh modul dan seluruh fasilitas',
        'KEPALA_DINAS' => 'Baca seluruh fasilitas dan persetujuan strategis',
        'KEPALA_BIDANG' => 'Baca seluruh fasilitas dan persetujuan teknis',
        'APOTEKER_GUDANG' => 'Pengadaan, penerimaan, penyimpanan, distribusi, stok',
        'APOTEKER_PUSKESMAS' => 'RKO, LPLPO, stok, dan dispensing fasilitasnya',
        'APOTEKER_RSUD' => 'RKO obat program, stok, dispensing, pelaporan RSUD',
        'DIREKTUR_RSUD' => 'Monitoring dan pelaporan RSUD',
        'KEPALA_PUSKESMAS' => 'Monitoring, persetujuan, dan pelaporan Puskesmas',
        'PETUGAS_GUDANG' => 'Penerimaan, picking, dan stock opname',
        'PETUGAS_FARMASI' => 'Menyiapkan dan menyerahkan obat',
        'DOKTER' => 'Menulis resep elektronik pada fasilitasnya',
        'PEJABAT_PENGADAAN' => 'Membuat PO dan memilih penyedia',
        'PEJABAT_KEUANGAN' => 'Rekonsiliasi komitmen, pembayaran, dan BAST',
        'KURIR' => 'Memperbarui status pengiriman',
        'AUDITOR' => 'Baca seluruh data tanpa hak ubah',
    ];

    /**
     * Pengelompokan izin untuk matriks hak akses per modul.
     *
     * @var array<string, array<int, string>>
     */
    public const GRUP_IZIN = [
        'Obat dan BMHP' => ['obat.lihat', 'obat.kelola'],
        'Stok dan Mutasi' => ['stok.lihat', 'stok.mutasi'],
        'Pengadaan' => ['pengadaan.lihat', 'pengadaan.kelola'],
        'Distribusi' => ['distribusi.lihat', 'distribusi.kelola'],
        'Anggaran' => ['anggaran.lihat', 'anggaran.kelola'],
        'Laporan' => ['laporan.lihat', 'laporan.ekspor'],
        'Pengguna' => ['pengguna.lihat', 'pengguna.kelola'],
        'Audit' => ['audit.lihat'],
        'Pengaturan' => ['pengaturan.kelola'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERAN as $kode => $label) {
            Role::findOrCreate($kode, 'web');
        }

        foreach (self::IZIN as $izin) {
            Permission::findOrCreate($izin, 'web');
        }

        // Cache permission dimuat sebelum baris dibuat; bersihkan agar
        // syncPermissions dapat menemukan permission yang baru dibuat.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $semuaBaca = [
            'obat.lihat', 'stok.lihat', 'pengadaan.lihat', 'distribusi.lihat',
            'anggaran.lihat', 'laporan.lihat', 'laporan.ekspor', 'pengguna.lihat',
            'audit.lihat',
        ];

        $peta = [
            'ADMIN_DINKES' => self::IZIN,
            'KEPALA_DINAS' => $semuaBaca,
            'KEPALA_BIDANG' => $semuaBaca,
            'DIREKTUR_RSUD' => $semuaBaca,
            'KEPALA_PUSKESMAS' => $semuaBaca,
            'AUDITOR' => $semuaBaca,
            'APOTEKER_GUDANG' => [
                'obat.lihat', 'obat.kelola', 'stok.lihat', 'stok.mutasi',
                'pengadaan.lihat', 'pengadaan.kelola', 'distribusi.lihat',
                'distribusi.kelola', 'laporan.lihat',
            ],
            'APOTEKER_PUSKESMAS' => [
                'obat.lihat', 'stok.lihat', 'stok.mutasi',
                'distribusi.lihat', 'distribusi.kelola', 'laporan.lihat',
            ],
            'APOTEKER_RSUD' => [
                'obat.lihat', 'stok.lihat', 'stok.mutasi',
                'distribusi.lihat', 'distribusi.kelola', 'laporan.lihat',
            ],
            'PETUGAS_GUDANG' => [
                'obat.lihat', 'stok.lihat', 'stok.mutasi',
                'pengadaan.lihat', 'distribusi.lihat',
            ],
            'PETUGAS_FARMASI' => ['obat.lihat', 'stok.lihat', 'stok.mutasi'],
            'DOKTER' => ['obat.lihat', 'stok.lihat'],
            'PEJABAT_PENGADAAN' => ['pengadaan.lihat', 'pengadaan.kelola', 'laporan.lihat'],
            'PEJABAT_KEUANGAN' => ['anggaran.lihat', 'anggaran.kelola', 'laporan.lihat'],
            'KURIR' => ['distribusi.lihat'],
        ];

        foreach ($peta as $peran => $izin) {
            Role::findByName($peran, 'web')->syncPermissions($izin);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
