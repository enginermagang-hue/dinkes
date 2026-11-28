<?php

namespace App\Models;

use Database\Factories\KontrakItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'kontrak_item')]
#[Fillable(['kontrak_id', 'obat_id', 'jumlah', 'harga_satuan'])]
#[UseFactory(KontrakItemFactory::class)]
class KontrakItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Kontrak, $this>
     */
    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(Kontrak::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    /**
     * Nilai baris kontrak: jumlah dikali harga satuan.
     */
    public function subtotal(): float
    {
        return $this->jumlah * (float) $this->harga_satuan;
    }
}
