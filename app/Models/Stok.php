<?php

namespace App\Models;

use Database\Factories\StokFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'stok')]
#[Fillable([
    'lokasi_penyimpanan_id',
    'obat_id',
    'jumlah',
    'stok_min',
    'stok_max',
    'rop',
    'safety_stock',
    'lokasi_rak',
    'terakhir_mutasi_at',
])]
#[UseFactory(StokFactory::class)]
class Stok extends Model
{
    use HasFactory;

    public const STATUS_KOSONG = 'kosong';

    public const STATUS_KRITIS = 'kritis';

    public const STATUS_WASPADA = 'waspada';

    public const STATUS_NORMAL = 'normal';

    public const STATUS_KELEBIHAN = 'kelebihan';

    /**
     * Tingkatan status persediaan sesuai PRD 8.6.5.
     *
     * @var array<string, string>
     */
    public const STATUS = [
        self::STATUS_KOSONG => 'Kosong',
        self::STATUS_KRITIS => 'Kritis',
        self::STATUS_WASPADA => 'Waspada',
        self::STATUS_NORMAL => 'Normal',
        self::STATUS_KELEBIHAN => 'Kelebihan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'stok_min' => 'integer',
            'stok_max' => 'integer',
            'rop' => 'integer',
            'safety_stock' => 'integer',
            'terakhir_mutasi_at' => 'datetime',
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
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    /**
     * @return HasMany<Batch, $this>
     */
    public function batch(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * @return HasMany<MutasiStok, $this>
     */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'obat_id', 'obat_id');
    }

    /**
     * Saldo berada di atau di bawah batas minimum.
     */
    #[Scope]
    protected function menipis(Builder $query): void
    {
        $query->whereColumn('jumlah', '<=', 'stok_min');
    }

    /**
     * Saldo berada di atau di bawah reorder point.
     */
    #[Scope]
    protected function mencapaiRop(Builder $query): void
    {
        $query->whereColumn('jumlah', '<=', 'rop');
    }

    #[Scope]
    protected function diLokasi(Builder $query, int $lokasiId): void
    {
        $query->where('lokasi_penyimpanan_id', $lokasiId);
    }

    /**
     * Satu tingkatan status: kosong, kritis, waspada, normal, atau kelebihan.
     */
    public function statusStok(): string
    {
        return match (true) {
            $this->jumlah <= 0 => self::STATUS_KOSONG,
            $this->jumlah <= $this->safety_stock => self::STATUS_KRITIS,
            $this->jumlah <= $this->rop => self::STATUS_WASPADA,
            $this->stok_max !== null && $this->jumlah > $this->stok_max => self::STATUS_KELEBIHAN,
            default => self::STATUS_NORMAL,
        };
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->statusStok()];
    }

    public function jenisStatus(): string
    {
        return match ($this->statusStok()) {
            self::STATUS_KOSONG, self::STATUS_KRITIS => 'danger',
            self::STATUS_WASPADA => 'warning',
            self::STATUS_KELEBIHAN => 'brand',
            default => 'success',
        };
    }

    /**
     * Saring berdasarkan tingkatan status yang sama dengan badge.
     */
    #[Scope]
    protected function berstatus(Builder $query, string $status): void
    {
        if ($status === self::STATUS_KOSONG) {
            $query->where('jumlah', '<=', 0);
        } elseif ($status === self::STATUS_KRITIS) {
            $query->where('jumlah', '>', 0)->whereColumn('jumlah', '<=', 'safety_stock');
        } elseif ($status === self::STATUS_WASPADA) {
            $query->whereColumn('jumlah', '>', 'safety_stock')->whereColumn('jumlah', '<=', 'rop');
        } elseif ($status === self::STATUS_KELEBIHAN) {
            $query->whereNotNull('stok_max')->whereColumn('jumlah', '>', 'stok_max');
        } elseif ($status === self::STATUS_NORMAL) {
            $query->whereColumn('jumlah', '>', 'rop')->where(function (Builder $normal): void {
                $normal->whereNull('stok_max')->orWhereColumn('jumlah', '<=', 'stok_max');
            });
        }
    }
}
