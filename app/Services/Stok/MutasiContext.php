<?php

namespace App\Services\Stok;

/**
 * Konteks asal-usul sebuah mutasi stok untuk keperluan jejak audit.
 */
final readonly class MutasiContext
{
    public function __construct(
        public string $sumber,
        public ?int $sumberId = null,
        public ?int $sumberItemId = null,
        public ?string $keterangan = null,
        public ?int $dicatatOleh = null,
    ) {}

    /**
     * @return array{sumber: string, sumber_id: int|null, sumber_item_id: int|null, keterangan: string|null, dicatat_oleh: int|null}
     */
    public function keAtribut(): array
    {
        return [
            'sumber' => $this->sumber,
            'sumber_id' => $this->sumberId,
            'sumber_item_id' => $this->sumberItemId,
            'keterangan' => $this->keterangan,
            'dicatat_oleh' => $this->dicatatOleh,
        ];
    }
}
