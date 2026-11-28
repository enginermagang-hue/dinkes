<?php

namespace App\Services\Stok;

use App\Models\Batch;
use App\Models\LokasiPenyimpanan;
use App\Models\Pengiriman;
use App\Models\PengirimanItem;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Distribusi barang: pengeluaran dari lokasi asal dan penerimaan di
 * fasilitas tujuan, masing-masing dengan mutasi stok sendiri.
 */
class PengirimanService
{
    public function __construct(protected StokService $stokService) {}

    /**
     * Kirim barang: kurangi stok asal per baris.
     *
     * @param  array<int, array{obat_id: int, jumlah: int, batch_id?: int|null}>  $baris
     */
    public function kirim(Pengiriman $pengiriman, array $baris): Pengiriman
    {
        if ($baris === []) {
            throw new InvalidArgumentException('Pengiriman harus memiliki minimal satu baris.');
        }

        return DB::transaction(function () use ($pengiriman, $baris): Pengiriman {
            $pengiriman = Pengiriman::query()->lockForUpdate()->findOrFail($pengiriman->id);

            foreach ($baris as $data) {
                $stok = $this->stokService->pastikanStok($pengiriman->lokasi_asal_id, $data['obat_id']);

                $batch = isset($data['batch_id'])
                    ? Batch::query()->findOrFail($data['batch_id'])
                    : null;

                $item = PengirimanItem::query()->create([
                    'pengiriman_id' => $pengiriman->id,
                    'obat_id' => $data['obat_id'],
                    'batch_id' => $batch?->id,
                    'jumlah' => $data['jumlah'],
                    'jumlah_diterima' => null,
                    'selisih' => 0,
                ]);

                $this->stokService->keluar(
                    $stok,
                    $data['jumlah'],
                    new MutasiContext(
                        sumber: 'pengiriman',
                        sumberId: $pengiriman->id,
                        sumberItemId: $item->id,
                        keterangan: 'Pengiriman '.$pengiriman->nomor,
                        dicatatOleh: $pengiriman->dikirim_oleh,
                    ),
                    $batch,
                );
            }

            $pengiriman->forceFill(['status' => Pengiriman::STATUS_DIKIRIM])->save();

            return $pengiriman->fresh(['items']);
        });
    }

    /**
     * Terima barang di fasilitas tujuan, membuat stok pada lokasi tujuan.
     *
     * @param  array<int, array{item_id: int, jumlah_diterima: int}>  $penerimaan
     */
    public function terima(Pengiriman $pengiriman, array $penerimaan): Pengiriman
    {
        return DB::transaction(function () use ($pengiriman, $penerimaan): Pengiriman {
            $pengiriman = Pengiriman::query()->lockForUpdate()->findOrFail($pengiriman->id);

            $lokasiTujuan = LokasiPenyimpanan::query()
                ->where('fasilitas_id', $pengiriman->fasilitas_tujuan_id)
                ->orderByRaw("CASE WHEN jenis = 'ruang_obat' THEN 0 ELSE 1 END")
                ->first();

            if ($lokasiTujuan === null) {
                throw new InvalidArgumentException('Fasilitas tujuan belum memiliki lokasi penyimpanan.');
            }

            $adaSelisih = false;

            foreach ($penerimaan as $data) {
                $item = PengirimanItem::query()->lockForUpdate()->findOrFail($data['item_id']);

                if ($item->pengiriman_id !== $pengiriman->id) {
                    throw new InvalidArgumentException('Baris penerimaan tidak berasal dari pengiriman ini.');
                }

                $diterima = min($data['jumlah_diterima'], $item->jumlah);
                $selisih = $item->jumlah - $diterima;
                $adaSelisih = $adaSelisih || $selisih > 0;

                $item->forceFill([
                    'jumlah_diterima' => $diterima,
                    'selisih' => $selisih,
                ])->save();

                if ($diterima === 0) {
                    continue;
                }

                $stokTujuan = $this->stokService->pastikanStok($lokasiTujuan->id, $item->obat_id);

                $batchTujuan = $item->batch_id !== null
                    ? $this->batchTujuan($stokTujuan, $item)
                    : null;

                $this->stokService->masuk(
                    $stokTujuan,
                    $diterima,
                    new MutasiContext(
                        sumber: 'pengiriman',
                        sumberId: $pengiriman->id,
                        sumberItemId: $item->id,
                        keterangan: 'Transfer masuk '.$pengiriman->nomor,
                        dicatatOleh: $pengiriman->diterima_oleh ?? $pengiriman->dikirim_oleh,
                    ),
                    $batchTujuan,
                    $item->batch?->harga_satuan !== null ? (float) $item->batch->harga_satuan : null,
                );
            }

            $pengiriman->forceFill([
                'status' => $adaSelisih ? Pengiriman::STATUS_SELISIH : Pengiriman::STATUS_DITERIMA,
                'tanggal_terima' => now()->toDateString(),
            ])->save();

            return $pengiriman->fresh(['items']);
        });
    }

    /**
     * Batch pada lokasi tujuan disalin dari batch asal bila belum ada.
     */
    protected function batchTujuan(Stok $stokTujuan, PengirimanItem $item): Batch
    {
        $asal = $item->batch;

        return Batch::query()->firstOrCreate(
            [
                'stok_id' => $stokTujuan->id,
                'nomor_batch' => $asal?->nomor_batch ?? 'TRANSFER-'.$item->id,
            ],
            [
                'tanggal_expired' => $asal?->tanggal_expired ?? now()->addYear()->toDateString(),
                'jumlah' => 0,
                'harga_satuan' => $asal?->harga_satuan,
                'diterima_at' => now()->toDateString(),
            ]
        );
    }
}
