<?php

namespace App\Models;

use Database\Factories\PengirimanItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'pengiriman_item')]
#[Fillable(['pengiriman_id', 'obat_id', 'batch_id', 'jumlah', 'jumlah_diterima', 'selisih'])]
#[UseFactory(PengirimanItemFactory::class)]
class PengirimanItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'jumlah_diterima' => 'integer',
            'selisih' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pengiriman, $this>
     */
    public function pengiriman(): BelongsTo
    {
        return $this->belongsTo(Pengiriman::class);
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
