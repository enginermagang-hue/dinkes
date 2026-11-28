<?php

namespace App\Services\Stok;

use App\Exceptions\StokTidakCukupException;
use App\Models\Batch;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Penerimaan barang dari purchase order: membuat batch, menambah stok,
 * memperbarui akumulasi diterima pada PO, dan menandai status dokumen.
 */
class PenerimaanService
{
    public function __construct(protected StokService $stokService) {}

    /**
     * @param  array<int, array{po_item_id: int, jumlah: int, nomor_batch: string, tanggal_expired: string, harga_satuan?: float}>  $baris
     */
    public function terima(Penerimaan $penerimaan, array $baris): Penerimaan
    {
        if ($baris === []) {
            throw new InvalidArgumentException('Penerimaan harus memiliki minimal satu baris.');
        }

        return DB::transaction(function () use ($penerimaan, $baris): Penerimaan {
            $penerimaan = Penerimaan::query()->lockForUpdate()->findOrFail($penerimaan->id);
            $po = PurchaseOrder::query()->lockForUpdate()->findOrFail($penerimaan->purchase_order_id);

            foreach ($baris as $data) {
                $poItem = PoItem::query()->lockForUpdate()->findOrFail($data['po_item_id']);

                if ($poItem->purchase_order_id !== $po->id) {
                    throw new InvalidArgumentException('Baris PO tidak berasal dari dokumen yang sama.');
                }

                if ($data['jumlah'] > $poItem->sisaBelumDiterima()) {
                    throw new StokTidakCukupException(
                        "Jumlah diterima melebihi sisa pesanan untuk obat #{$poItem->obat_id}."
                    );
                }

                $stok = $this->stokService->pastikanStok($penerimaan->lokasi_penyimpanan_id, $poItem->obat_id);

                $batch = Batch::query()->create([
                    'stok_id' => $stok->id,
                    'nomor_batch' => $data['nomor_batch'],
                    'tanggal_expired' => $data['tanggal_expired'],
                    'jumlah' => 0,
                    'harga_satuan' => $data['harga_satuan'] ?? $poItem->harga_satuan,
                    'diterima_at' => $penerimaan->tanggal,
                ]);

                $item = PenerimaanItem::query()->create([
                    'penerimaan_id' => $penerimaan->id,
                    'po_item_id' => $poItem->id,
                    'obat_id' => $poItem->obat_id,
                    'batch_id' => $batch->id,
                    'jumlah' => $data['jumlah'],
                    'jumlah_selisih' => max(0, $poItem->sisaBelumDiterima() - $data['jumlah']),
                    'catatan' => null,
                ]);

                $this->stokService->masuk(
                    $stok,
                    $data['jumlah'],
                    new MutasiContext(
                        sumber: 'penerimaan',
                        sumberId: $penerimaan->id,
                        sumberItemId: $item->id,
                        keterangan: 'Penerimaan '.$penerimaan->nomor,
                        dicatatOleh: $penerimaan->diterima_oleh,
                    ),
                    $batch,
                    (float) $batch->harga_satuan,
                );

                $poItem->forceFill([
                    'jumlah_diterima' => $poItem->jumlah_diterima + $data['jumlah'],
                ])->save();
            }

            $this->perbaruiStatusPo($po);
            $penerimaan->forceFill(['status' => Penerimaan::STATUS_SELESAI])->save();

            return $penerimaan->fresh(['items']);
        });
    }

    protected function perbaruiStatusPo(PurchaseOrder $po): void
    {
        $items = PoItem::query()->where('purchase_order_id', $po->id)->get();

        $semuaPenuh = $items->every(fn (PoItem $item): bool => $item->sisaBelumDiterima() === 0);
        $adaDiterima = $items->contains(fn (PoItem $item): bool => $item->jumlah_diterima > 0);

        $status = match (true) {
            $semuaPenuh => PurchaseOrder::STATUS_DITERIMA,
            $adaDiterima => PurchaseOrder::STATUS_SEBAGIAN,
            default => $po->status,
        };

        $po->forceFill(['status' => $status])->save();
    }
}
