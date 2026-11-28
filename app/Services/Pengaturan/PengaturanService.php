<?php

namespace App\Services\Pengaturan;

use App\Models\AuditLog;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Konfigurasi global aplikasi. Nilai disimpan pada tabel pengaturan
 * agar dapat diubah administrator tanpa mengubah kode atau konfigurasi server.
 */
class PengaturanService
{
    public const KUNCI_PER_HALAMAN = 'tabel.per_halaman';

    public const PER_HALAMAN_DEFAULT = 10;

    public const PER_HALAMAN_MIN = 5;

    public const PER_HALAMAN_MAX = 100;

    /**
     * Jumlah baris per halaman untuk seluruh tabel daftar.
     */
    public function perHalaman(): int
    {
        $angka = (int) $this->ambil(self::KUNCI_PER_HALAMAN);

        if ($angka <= 0) {
            return self::PER_HALAMAN_DEFAULT;
        }

        return max(self::PER_HALAMAN_MIN, min(self::PER_HALAMAN_MAX, $angka));
    }

    public function simpanPerHalaman(int $nilai, User $oleh): Pengaturan
    {
        if ($nilai < self::PER_HALAMAN_MIN || $nilai > self::PER_HALAMAN_MAX) {
            throw new InvalidArgumentException(
                'Jumlah baris per halaman harus antara '.self::PER_HALAMAN_MIN.' dan '.self::PER_HALAMAN_MAX.'.'
            );
        }

        return $this->simpan(self::KUNCI_PER_HALAMAN, (string) $nilai, $oleh);
    }

    public function ambil(string $kunci, ?string $default = null): ?string
    {
        return Pengaturan::query()->kunci($kunci)->value('nilai') ?? $default;
    }

    public function simpan(string $kunci, string $nilai, User $oleh): Pengaturan
    {
        return DB::transaction(function () use ($kunci, $nilai, $oleh): Pengaturan {
            $pengaturan = Pengaturan::query()->kunci($kunci)->first();
            $lama = $pengaturan?->toArray();

            $pengaturan ??= new Pengaturan(['kunci' => $kunci]);

            $pengaturan->fill([
                'nilai' => $nilai,
                'diperbarui_oleh' => $oleh->id,
            ])->save();

            AuditTrail::catat(
                $lama === null ? AuditLog::AKSI_CREATE : AuditLog::AKSI_UPDATE,
                $pengaturan,
                $lama
            );

            return $pengaturan;
        });
    }
}
