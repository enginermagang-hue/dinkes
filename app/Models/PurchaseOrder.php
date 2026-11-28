<?php

namespace App\Models;

use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'purchase_order')]
#[Fillable([
    'nomor',
    'kontrak_id',
    'supplier_id',
    'lokasi_tujuan_id',
    'tanggal',
    'status',
    'total',
    'dibuat_oleh',
])]
#[UseFactory(PurchaseOrderFactory::class)]
class PurchaseOrder extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DIKIRIM = 'dikirim';

    public const STATUS_SEBAGIAN = 'sebagian';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_BATAL = 'batal';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_MENUNGGU_PERSETUJUAN,
        self::STATUS_DISETUJUI,
        self::STATUS_DIKIRIM,
        self::STATUS_SEBAGIAN,
        self::STATUS_DITERIMA,
        self::STATUS_BATAL,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'total' => 'decimal:2',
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
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<LokasiPenyimpanan, $this>
     */
    public function lokasiTujuan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_tujuan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * @return HasMany<PoItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PoItem::class);
    }

    /**
     * @return HasMany<Penerimaan, $this>
     */
    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class);
    }

    #[Scope]
    protected function terbuka(Builder $query): void
    {
        $query->whereNotIn('status', [self::STATUS_DITERIMA, self::STATUS_BATAL]);
    }

    #[Scope]
    protected function berstatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }
}
