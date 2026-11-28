<?php

namespace App\Models;

use Database\Factories\ReturFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'retur')]
#[Fillable(['lokasi_penyimpanan_id', 'nomor', 'tanggal', 'jenis', 'status', 'alasan'])]
#[UseFactory(ReturFactory::class)]
class Retur extends Model
{
    use HasFactory;

    public const JENIS_UNIT_KE_GUDANG = 'unit_ke_gudang';

    public const JENIS_GUDANG_KE_SUPPLIER = 'gudang_ke_supplier';

    public const JENIS = [
        self::JENIS_UNIT_KE_GUDANG,
        self::JENIS_GUDANG_KE_SUPPLIER,
    ];

    public const STATUS_DRAF = 'draf';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_DIAJUKAN,
        self::STATUS_DITERIMA,
        self::STATUS_DITOLAK,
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
     * @return BelongsTo<LokasiPenyimpanan, $this>
     */
    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class);
    }

    /**
     * @return HasMany<ReturItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReturItem::class);
    }

    #[Scope]
    protected function keGudang(Builder $query): void
    {
        $query->where('jenis', self::JENIS_UNIT_KE_GUDANG);
    }

    #[Scope]
    protected function keSupplier(Builder $query): void
    {
        $query->where('jenis', self::JENIS_GUDANG_KE_SUPPLIER);
    }
}
