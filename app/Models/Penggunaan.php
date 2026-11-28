<?php

namespace App\Models;

use Database\Factories\PenggunaanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'penggunaan')]
#[Fillable([
    'nomor',
    'fasilitas_id',
    'resep_id',
    'tanggal',
    'jenis_layanan',
    'diagnosa_id',
    'pasien_ref',
    'petugas_id',
])]
#[UseFactory(PenggunaanFactory::class)]
class Penggunaan extends Model
{
    use HasFactory;

    public const LAYANAN_RAWAT_JALAN = 'rawat_jalan';

    public const LAYANAN_RAWAT_INAP = 'rawat_inap';

    public const LAYANAN_UGD = 'ugd';

    public const LAYANAN_POSYANDU = 'posyandu';

    public const LAYANAN_LAINNYA = 'lainnya';

    public const JENIS_LAYANAN = [
        self::LAYANAN_RAWAT_JALAN,
        self::LAYANAN_RAWAT_INAP,
        self::LAYANAN_UGD,
        self::LAYANAN_POSYANDU,
        self::LAYANAN_LAINNYA,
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
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    /**
     * @return BelongsTo<Resep, $this>
     */
    public function resep(): BelongsTo
    {
        return $this->belongsTo(Resep::class);
    }

    /**
     * @return BelongsTo<Diagnosa, $this>
     */
    public function diagnosa(): BelongsTo
    {
        return $this->belongsTo(Diagnosa::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /**
     * @return HasMany<PenggunaanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PenggunaanItem::class);
    }

    #[Scope]
    protected function periode(Builder $query, string $mulai, string $selesai): void
    {
        $query->whereBetween('tanggal', [$mulai, $selesai]);
    }

    #[Scope]
    protected function layanan(Builder $query, string $jenis): void
    {
        $query->where('jenis_layanan', $jenis);
    }
}
