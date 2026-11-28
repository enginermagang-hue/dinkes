<?php

namespace App\Models;

use Database\Factories\ResepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table(name: 'resep')]
#[Fillable([
    'fasilitas_id',
    'nomor',
    'tanggal',
    'dokter_id',
    'pasien_ref',
    'jenis_layanan',
    'status',
    'catatan',
])]
#[UseFactory(ResepFactory::class)]
class Resep extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DITELAAH = 'ditelaah';

    public const STATUS_DISERAHKAN = 'diserahkan';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_DIAJUKAN,
        self::STATUS_DITELAAH,
        self::STATUS_DISERAHKAN,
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
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dokter_id');
    }

    /**
     * @return HasMany<ResepItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ResepItem::class);
    }

    /**
     * @return HasOne<Penggunaan, $this>
     */
    public function penggunaan(): HasOne
    {
        return $this->hasOne(Penggunaan::class);
    }

    #[Scope]
    protected function menungguTelaah(Builder $query): void
    {
        $query->where('status', self::STATUS_DIAJUKAN);
    }
}
