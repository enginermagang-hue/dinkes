<?php

namespace App\Models;

use Database\Factories\PenerimaanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'penerimaan')]
#[Fillable([
    'nomor',
    'purchase_order_id',
    'lokasi_penyimpanan_id',
    'supplier_id',
    'tanggal',
    'nomor_surat_jalan',
    'status',
    'diterima_oleh',
])]
#[UseFactory(PenerimaanFactory::class)]
class Penerimaan extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_DIVERIFIKASI = 'diverifikasi';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_SELISIH = 'selisih';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_DIVERIFIKASI,
        self::STATUS_SELESAI,
        self::STATUS_SELISIH,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * @return BelongsTo<LokasiPenyimpanan, $this>
     */
    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function diterimaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    /**
     * @return HasMany<PenerimaanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PenerimaanItem::class);
    }

    #[Scope]
    protected function selesai(Builder $query): void
    {
        $query->where('status', self::STATUS_SELESAI);
    }

    #[Scope]
    protected function adaSelisih(Builder $query): void
    {
        $query->where('status', self::STATUS_SELISIH);
    }
}
