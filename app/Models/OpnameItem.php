<?php

namespace App\Models;

use Database\Factories\OpnameItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'opname_item')]
#[Fillable(['opname_id', 'obat_id', 'batch_id', 'stok_sistem', 'stok_fisik', 'selisih', 'keterangan'])]
#[UseFactory(OpnameItemFactory::class)]
class OpnameItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok_sistem' => 'integer',
            'stok_fisik' => 'integer',
            'selisih' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Opname, $this>
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(Opname::class);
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

    #[Scope]
    protected function berselisih(Builder $query): void
    {
        $query->where('selisih', '!=', 0);
    }
}
