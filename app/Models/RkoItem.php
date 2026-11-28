<?php

namespace App\Models;

use Database\Factories\RkoItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'rko_item')]
#[Fillable([
    'rko_id',
    'obat_id',
    'pemakaian_periode',
    'sisa_stok',
    'buffer',
    'kebutuhan',
    'harga_satuan',
])]
#[UseFactory(RkoItemFactory::class)]
class RkoItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pemakaian_periode' => 'integer',
            'sisa_stok' => 'integer',
            'buffer' => 'integer',
            'kebutuhan' => 'integer',
            'harga_satuan' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Rko, $this>
     */
    public function rko(): BelongsTo
    {
        return $this->belongsTo(Rko::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    /**
     * Nilai kebutuhan: jumlah dikali harga acuan bila tersedia.
     */
    public function nilaiKebutuhan(): float
    {
        return $this->kebutuhan * (float) $this->harga_satuan;
    }
}
