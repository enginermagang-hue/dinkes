<?php

namespace App\Models;

use Database\Factories\KontrakFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'kontrak')]
#[Fillable([
    'nomor',
    'supplier_id',
    'tanggal_mulai',
    'tanggal_selesai',
    'nilai',
    'status',
    'file_dokumen',
])]
#[UseFactory(KontrakFactory::class)]
class Kontrak extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_BATAL = 'batal';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_AKTIF,
        self::STATUS_SELESAI,
        self::STATUS_BATAL,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'nilai' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<KontrakItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(KontrakItem::class);
    }

    /**
     * @return HasMany<PurchaseOrder, $this>
     */
    public function purchaseOrder(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    #[Scope]
    protected function berlakuPada(Builder $query, string $tanggal): void
    {
        $query->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal);
    }
}
