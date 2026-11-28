<?php

namespace App\Models;

use Database\Factories\PeringatanStokFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'peringatan_stok')]
#[Fillable([
    'obat_id',
    'fasilitas_id',
    'jenis',
    'tingkat',
    'referensi_id',
    'status',
    'dibuat_at',
])]
#[UseFactory(PeringatanStokFactory::class)]
class PeringatanStok extends Model
{
    use HasFactory;

    public const JENIS_STOK = 'stok';

    public const JENIS_KEDALUWARSA = 'kedaluwarsa';

    public const JENIS = [
        self::JENIS_STOK,
        self::JENIS_KEDALUWARSA,
    ];

    public const TINGKAT_NORMAL = 'normal';

    public const TINGKAT_WASPADA = 'waspada';

    public const TINGKAT_KRITIS = 'kritis';

    public const TINGKAT_KOSONG = 'kosong';

    public const TINGKAT_KELEBIHAN = 'kelebihan';

    public const TINGKAT_SANGAT_KRITIS = 'sangat_kritis';

    public const TINGKAT = [
        self::TINGKAT_NORMAL,
        self::TINGKAT_WASPADA,
        self::TINGKAT_KRITIS,
        self::TINGKAT_KOSONG,
        self::TINGKAT_KELEBIHAN,
        self::TINGKAT_SANGAT_KRITIS,
    ];

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DITINDAKLANJUTI = 'ditindaklanjuti';

    public const STATUS_KEDALUWARSA = 'kedaluwarsa';

    public const STATUS = [
        self::STATUS_AKTIF,
        self::STATUS_DITINDAKLANJUTI,
        self::STATUS_KEDALUWARSA,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dibuat_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    /**
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'referensi_id');
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    #[Scope]
    protected function kedaluwarsa(Builder $query): void
    {
        $query->where('jenis', self::JENIS_KEDALUWARSA);
    }
}
