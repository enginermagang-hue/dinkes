<?php

namespace App\Services\Stok;

use App\Exceptions\StokTidakCukupException;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\MutasiStok;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu mutasi stok. Setiap perubahan saldo selalu
 * menghasilkan baris mutasi_stok (buku besar append-only) dan audit log,
 * sesuai TECH-STACK bagian 2.2 butir 4.
 */
class StokService
{
    /**
     * Tambah saldo stok dan catat mutasi masuk.
     */
    public function masuk(
        Stok $stok,
        int $jumlah,
        MutasiContext $konteks,
        ?Batch $batch = null,
        ?float $hargaSatuan = null,
    ): MutasiStok {
        $this->pastikanJumlahValid($jumlah);

        return DB::transaction(function () use ($stok, $jumlah, $konteks, $batch, $hargaSatuan): MutasiStok {
            $terkunci = Stok::query()->lockForUpdate()->findOrFail($stok->id);
            $sebelum = $terkunci->jumlah;
            $sesudah = $sebelum + $jumlah;

            $terkunci->forceFill([
                'jumlah' => $sesudah,
                'terakhir_mutasi_at' => now(),
            ])->save();

            if ($batch !== null) {
                $batch->forceFill(['jumlah' => $batch->jumlah + $jumlah])->save();
            }

            return $this->catatMutasi($terkunci, [
                'batch_id' => $batch?->id,
                'jenis' => MutasiStok::JENIS_MASUK,
                'jumlah' => $jumlah,
                'saldo_sebelum' => $sebelum,
                'saldo_sesudah' => $sesudah,
                'harga_satuan' => $hargaSatuan ?? $batch?->harga_satuan,
            ], $konteks);
        });
    }

    /**
     * Kurangi saldo stok. Bila batch tidak ditentukan, pemakaian mengikuti
     * urutan FEFO (First Expired First Out).
     *
     * @return array<int, MutasiStok>
     */
    public function keluar(
        Stok $stok,
        int $jumlah,
        MutasiContext $konteks,
        ?Batch $batch = null,
    ): array {
        $this->pastikanJumlahValid($jumlah);

        return DB::transaction(function () use ($stok, $jumlah, $konteks, $batch): array {
            $terkunci = Stok::query()->lockForUpdate()->findOrFail($stok->id);

            if ($terkunci->jumlah < $jumlah) {
                throw StokTidakCukupException::untuk($terkunci->obat_id, $jumlah, $terkunci->jumlah);
            }

            $alokasi = $batch !== null
                ? [[$batch, $jumlah]]
                : $this->alokasiFefo($terkunci, $jumlah);

            $sebelum = $terkunci->jumlah;
            $mutasi = [];

            foreach ($alokasi as [$batchItem, $jumlahItem]) {
                if ($jumlahItem <= 0) {
                    continue;
                }

                // Saldo tanpa rincian batch (mis. saldo awal) tetap boleh keluar
                // dengan batch_id kosong sesuai kamus mutasi_stok.
                if ($batchItem !== null) {
                    $batchItem->forceFill(['jumlah' => max(0, $batchItem->jumlah - $jumlahItem)])->save();
                }

                $sesudah = $sebelum - $jumlahItem;

                $mutasi[] = $this->catatMutasi($terkunci, [
                    'batch_id' => $batchItem?->id,
                    'jenis' => MutasiStok::JENIS_KELUAR,
                    'jumlah' => -$jumlahItem,
                    'saldo_sebelum' => $sebelum,
                    'saldo_sesudah' => $sesudah,
                    'harga_satuan' => $batchItem?->harga_satuan,
                ], $konteks);

                $sebelum = $sesudah;
            }

            $terkunci->forceFill([
                'jumlah' => $sebelum,
                'terakhir_mutasi_at' => now(),
            ])->save();

            return $mutasi;
        });
    }

    /**
     * Setel saldo stok ke hasil hitung fisik (opname).
     */
    public function penyesuaian(
        Stok $stok,
        int $saldoBaru,
        MutasiContext $konteks,
        ?Batch $batch = null,
    ): ?MutasiStok {
        if ($saldoBaru < 0) {
            throw new InvalidArgumentException('Saldo stok tidak boleh negatif.');
        }

        return DB::transaction(function () use ($stok, $saldoBaru, $konteks, $batch): ?MutasiStok {
            $terkunci = Stok::query()->lockForUpdate()->findOrFail($stok->id);
            $sebelum = $terkunci->jumlah;

            if ($sebelum === $saldoBaru) {
                return null;
            }

            $selisih = $saldoBaru - $sebelum;
            $jenis = $selisih > 0
                ? MutasiStok::JENIS_PENYESUAIAN_NAIK
                : MutasiStok::JENIS_PENYESUAIAN_TURUN;

            if ($batch !== null) {
                $batch->forceFill(['jumlah' => max(0, $batch->jumlah + $selisih)])->save();
            }

            $terkunci->forceFill([
                'jumlah' => $saldoBaru,
                'terakhir_mutasi_at' => now(),
            ])->save();

            return $this->catatMutasi($terkunci, [
                'batch_id' => $batch?->id,
                'jenis' => $jenis,
                'jumlah' => $selisih,
                'saldo_sebelum' => $sebelum,
                'saldo_sesudah' => $saldoBaru,
                'harga_satuan' => $batch?->harga_satuan,
            ], $konteks);
        });
    }

    /**
     * Cari atau buat baris stok untuk pasangan lokasi dan obat.
     */
    public function pastikanStok(int $lokasiPenyimpananId, int $obatId): Stok
    {
        return Stok::query()->firstOrCreate(
            [
                'lokasi_penyimpanan_id' => $lokasiPenyimpananId,
                'obat_id' => $obatId,
            ],
            [
                'jumlah' => 0,
                'stok_min' => 0,
                'rop' => 0,
                'safety_stock' => 0,
            ]
        );
    }

    /**
     * Alokasi pengambilan mengikuti urutan kedaluwarsa terdekat.
     * Bila stok belum memiliki rincian batch sama sekali, pengambilan
     * dilakukan langsung dari saldo dengan batch_id kosong.
     *
     * @return array<int, array{0: Batch|null, 1: int}>
     */
    protected function alokasiFefo(Stok $stok, int $jumlah): array
    {
        $batchTersedia = Batch::query()
            ->where('stok_id', $stok->id)
            ->where('jumlah', '>', 0)
            ->fefo()
            ->lockForUpdate()
            ->get();

        if ($batchTersedia->isEmpty()) {
            return [[null, $jumlah]];
        }

        if ($batchTersedia->sum('jumlah') < $jumlah) {
            throw StokTidakCukupException::untuk($stok->obat_id, $jumlah, (int) $batchTersedia->sum('jumlah'));
        }

        $sisa = $jumlah;
        $alokasi = [];

        foreach ($batchTersedia as $batch) {
            if ($sisa <= 0) {
                break;
            }

            $ambil = min($sisa, $batch->jumlah);
            $alokasi[] = [$batch, $ambil];
            $sisa -= $ambil;
        }

        return $alokasi;
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    protected function catatMutasi(Stok $stok, array $atribut, MutasiContext $konteks): MutasiStok
    {
        $mutasi = MutasiStok::query()->create(array_merge([
            'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
            'obat_id' => $stok->obat_id,
            'tanggal' => now(),
        ], $atribut, $konteks->keAtribut()));

        AuditLog::query()->create([
            'user_id' => $konteks->dicatatOleh,
            'aksi' => AuditLog::AKSI_CREATE,
            'entitas' => 'mutasi_stok',
            'entitas_id' => $mutasi->id,
            'data_baru' => [
                'obat_id' => $stok->obat_id,
                'lokasi_penyimpanan_id' => $stok->lokasi_penyimpanan_id,
                'jenis' => $mutasi->jenis,
                'jumlah' => $mutasi->jumlah,
                'saldo_sesudah' => $mutasi->saldo_sesudah,
                'sumber' => $konteks->sumber,
                'sumber_id' => $konteks->sumberId,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]);

        return $mutasi;
    }

    protected function pastikanJumlahValid(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah mutasi harus lebih dari nol.');
        }
    }
}
