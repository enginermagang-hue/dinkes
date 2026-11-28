<?php

namespace App\Models;

use Database\Factories\OpnameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'opname')]
#[Fillable([
    'nomor',
    'lokasi_penyimpanan_id',
    'tanggal',
    'status',
    'petugas_id',
    'disetujui_oleh',
    'nilai_selisih',
])]
#[UseFactory(OpnameFactory::class)]
class Opname extends Model
{
    use HasFactory;

    public const STATUS_BERJALAN = 'berjalan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS = [
        self::STATUS_BERJALAN,
        self::STATUS_SELESAI,
        self::STATUS_DIBATALKAN,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'nilai_selisih' => 'decimal:2',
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
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * @return HasMany<OpnameItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OpnameItem::class);
    }

    #[Scope]
    protected function berjalan(Builder $query): void
    {
        $query->where('status', self::STATUS_BERJALAN);
    }
}
