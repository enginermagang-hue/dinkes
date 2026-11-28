<?php

namespace App\Services;

use App\Models\MutasiAnggaran;
use App\Models\PaguAnggaran;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pencatatan serapan anggaran dengan penjagaan sisa pagu.
 */
class AnggaranService
{
    /**
     * Sisa pagu yang belum terpakai (pagu dikurangi komitmen dan realisasi).
     */
    public function sisaPagu(PaguAnggaran $pagu): float
    {
        $terpakai = MutasiAnggaran::query()
            ->where('pagu_anggaran_id', $pagu->id)
            ->whereIn('jenis', [MutasiAnggaran::JENIS_KOMITMEN, MutasiAnggaran::JENIS_REALISASI])
            ->sum('nilai');

        return (float) $pagu->nilai - (float) $terpakai;
    }

    public function catatKomitmen(
        PaguAnggaran $pagu,
        float $nilai,
        ?string $referensi = null,
        ?string $keterangan = null,
        ?int $dicatatOleh = null,
    ): MutasiAnggaran {
        return $this->catat($pagu, MutasiAnggaran::JENIS_KOMITMEN, $nilai, $referensi, $keterangan, $dicatatOleh);
    }

    public function catatRealisasi(
        PaguAnggaran $pagu,
        float $nilai,
        ?string $referensi = null,
        ?string $keterangan = null,
        ?int $dicatatOleh = null,
    ): MutasiAnggaran {
        return $this->catat($pagu, MutasiAnggaran::JENIS_REALISASI, $nilai, $referensi, $keterangan, $dicatatOleh);
    }

    /**
     * Realokasi tidak menambah serapan, hanya mencatat perpindahan.
     */
    public function catatRealokasi(
        PaguAnggaran $pagu,
        float $nilai,
        ?string $referensi = null,
        ?string $keterangan = null,
        ?int $dicatatOleh = null,
    ): MutasiAnggaran {
        return $this->catat($pagu, MutasiAnggaran::JENIS_REALOKASI, $nilai, $referensi, $keterangan, $dicatatOleh);
    }

    protected function catat(
        PaguAnggaran $pagu,
        string $jenis,
        float $nilai,
        ?string $referensi,
        ?string $keterangan,
        ?int $dicatatOleh,
    ): MutasiAnggaran {
        if ($nilai <= 0) {
            throw new RuntimeException('Nilai mutasi anggaran harus lebih dari nol.');
        }

        return DB::transaction(function () use ($pagu, $jenis, $nilai, $referensi, $keterangan, $dicatatOleh): MutasiAnggaran {
            $terkunci = PaguAnggaran::query()->lockForUpdate()->findOrFail($pagu->id);

            if ($terkunci->status !== PaguAnggaran::STATUS_AKTIF) {
                throw new RuntimeException('Pagu anggaran belum aktif.');
            }

            if (in_array($jenis, [MutasiAnggaran::JENIS_KOMITMEN, MutasiAnggaran::JENIS_REALISASI], true)
                && $nilai > $this->sisaPagu($terkunci)) {
                throw new RuntimeException('Nilai melebihi sisa pagu anggaran.');
            }

            if ($dicatatOleh === null) {
                throw new RuntimeException('Pencatat mutasi anggaran wajib diisi.');
            }

            return MutasiAnggaran::query()->create([
                'pagu_anggaran_id' => $terkunci->id,
                'jenis' => $jenis,
                'nilai' => $nilai,
                'referensi' => $referensi,
                'tanggal' => now()->toDateString(),
                'dicatat_oleh' => $dicatatOleh,
                'keterangan' => $keterangan,
            ]);
        });
    }
}
