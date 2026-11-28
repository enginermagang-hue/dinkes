<?php

namespace App\Models;

use Database\Factories\PemusnahanItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'pemusnahan_item')]
#[Fillable(['pemusnahan_id', 'obat_id', 'batch_id', 'jumlah', 'keterangan'])]
#[UseFactory(PemusnahanItemFactory::class)]
class PemusnahanItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pemusnahan, $this>
     */
    public function pemusnahan(): BelongsTo
    {
        return $this->belongsTo(Pemusnahan::class);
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
