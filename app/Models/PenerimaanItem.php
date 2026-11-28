<?php

namespace App\Models;

use Database\Factories\PenerimaanItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'penerimaan_item')]
#[Fillable([
    'penerimaan_id',
    'po_item_id',
    'obat_id',
    'batch_id',
    'jumlah',
    'jumlah_selisih',
    'catatan',
])]
#[UseFactory(PenerimaanItemFactory::class)]
class PenerimaanItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'jumlah_selisih' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Penerimaan, $this>
     */
    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class);
    }

    /**
     * @return BelongsTo<PoItem, $this>
     */
    public function poItem(): BelongsTo
    {
        return $this->belongsTo(PoItem::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
