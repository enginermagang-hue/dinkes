<?php

namespace App\Models;

use Database\Factories\RkoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'rko')]
#[Fillable([
    'nomor',
    'fasilitas_id',
    'periode',
    'status',
    'versi',
    'diajukan_oleh',
    'disetujui_oleh',
])]
#[UseFactory(RkoFactory::class)]
class Rko extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DIVERIFIKASI = 'diverifikasi';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_DIAJUKAN,
        self::STATUS_DIVERIFIKASI,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode' => 'date:Y-m-d',
            'versi' => 'integer',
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
    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * @return HasMany<RkoItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RkoItem::class);
    }

    #[Scope]
    protected function versiTerbaru(Builder $query): void
    {
        $query->orderByDesc('versi');
    }

    #[Scope]
    protected function untukFasilitas(Builder $query, int $fasilitasId): void
    {
        $query->where('fasilitas_id', $fasilitasId);
    }
}
