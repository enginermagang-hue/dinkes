<?php

namespace App\Models;

use Database\Factories\PengirimanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'pengiriman')]
#[Fillable([
    'nomor',
    'permintaan_id',
    'lokasi_asal_id',
    'fasilitas_tujuan_id',
    'tanggal_kirim',
    'tanggal_terima',
    'status',
    'kurir',
    'nomor_resi',
    'dikirim_oleh',
    'diterima_oleh',
])]
#[UseFactory(PengirimanFactory::class)]
class Pengiriman extends Model
{
    use HasFactory;

    public const STATUS_DISIAPKAN = 'disiapkan';

    public const STATUS_DIKIRIM = 'dikirim';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_SELISIH = 'selisih';

    public const STATUS = [
        self::STATUS_DISIAPKAN,
        self::STATUS_DIKIRIM,
        self::STATUS_DITERIMA,
        self::STATUS_SELISIH,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kirim' => 'date:Y-m-d',
            'tanggal_terima' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Permintaan, $this>
     */
    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(Permintaan::class);
    }

    /**
     * @return BelongsTo<LokasiPenyimpanan, $this>
     */
    public function lokasiAsal(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_asal_id');
    }

    /**
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitasTujuan(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class, 'fasilitas_tujuan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dikirimOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikirim_oleh');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function diterimaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    /**
     * @return HasMany<PengirimanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PengirimanItem::class);
    }

    #[Scope]
    protected function dalamPerjalanan(Builder $query): void
    {
        $query->where('status', self::STATUS_DIKIRIM);
    }

    #[Scope]
    protected function keFasilitas(Builder $query, int $fasilitasId): void
    {
        $query->where('fasilitas_tujuan_id', $fasilitasId);
    }
}
