<?php

namespace App\Models;

use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'batch')]
#[Fillable([
    'stok_id',
    'nomor_batch',
    'tanggal_expired',
    'jumlah',
    'harga_satuan',
    'diterima_at',
])]
#[UseFactory(BatchFactory::class)]
class Batch extends Model
{
    use HasFactory;

    public const KEDALUWARSA_AMAN = 'aman';

    public const KEDALUWARSA_WASPADA = 'waspada';

    public const KEDALUWARSA_KRITIS = 'kritis';

    public const KEDALUWARSA_SANGAT_KRITIS = 'sangat_kritis';

    /**
     * Ambang peringatan kedaluwarsa sesuai PRD 8.6.8.
     *
     * @var array<string, string>
     */
    public const KEDALUWARSA = [
        self::KEDALUWARSA_SANGAT_KRITIS => 'Sangat Kritis',
        self::KEDALUWARSA_KRITIS => 'Kritis',
        self::KEDALUWARSA_WASPADA => 'Waspada',
        self::KEDALUWARSA_AMAN => 'Aman',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_expired' => 'date:Y-m-d',
            'diterima_at' => 'date:Y-m-d',
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Stok, $this>
     */
    public function stok(): BelongsTo
    {
        return $this->belongsTo(Stok::class);
    }

    /**
     * @return HasMany<MutasiStok, $this>
     */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class);
    }

    #[Scope]
    protected function tersedia(Builder $query): void
    {
        $query->where('jumlah', '>', 0);
    }

    /**
     * Urutan First Expired First Out.
     */
    #[Scope]
    protected function fefo(Builder $query): void
    {
        $query->orderBy('tanggal_expired');
    }

    #[Scope]
    protected function kedaluwarsaPada(Builder $query, string $tanggal): void
    {
        $query->whereDate('tanggal_expired', '<=', $tanggal);
    }

    #[Scope]
    protected function kedaluwarsaDalam(Builder $query, int $hari): void
    {
        $query->whereDate('tanggal_expired', '<=', now()->addDays($hari)->toDateString());
    }

    /**
     * Selisih hari menuju kedaluwarsa; negatif berarti sudah lewat.
     */
    public function sisaHari(): int
    {
        $selisih = $this->tanggal_expired->startOfDay()->getTimestamp()
            - now()->startOfDay()->getTimestamp();

        return (int) floor($selisih / 86400);
    }

    public function tingkatKedaluwarsa(): string
    {
        return match (true) {
            $this->sisaHari() <= 30 => self::KEDALUWARSA_SANGAT_KRITIS,
            $this->sisaHari() <= 90 => self::KEDALUWARSA_KRITIS,
            $this->sisaHari() <= 180 => self::KEDALUWARSA_WASPADA,
            default => self::KEDALUWARSA_AMAN,
        };
    }

    public function labelKedaluwarsa(): string
    {
        return self::KEDALUWARSA[$this->tingkatKedaluwarsa()];
    }

    public function jenisKedaluwarsa(): string
    {
        return match ($this->tingkatKedaluwarsa()) {
            self::KEDALUWARSA_SANGAT_KRITIS, self::KEDALUWARSA_KRITIS => 'danger',
            self::KEDALUWARSA_WASPADA => 'warning',
            default => 'success',
        };
    }
}
