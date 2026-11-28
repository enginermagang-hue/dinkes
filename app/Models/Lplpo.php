<?php

namespace App\Models;

use Database\Factories\LplpoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'lplpo')]
#[Fillable([
    'nomor',
    'fasilitas_id',
    'periode',
    'status',
    'total_item',
    'total_diminta',
    'total_usul',
    'total_disetujui',
    'diajukan_oleh',
    'tanggal_ajukan',
    'disetujui_oleh',
    'tanggal_setujui',
    'catatan_dinkes',
])]
#[UseFactory(LplpoFactory::class)]
class Lplpo extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_SEBAGIAN = 'sebagian';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_DIAJUKAN,
        self::STATUS_DISETUJUI,
        self::STATUS_SEBAGIAN,
        self::STATUS_DITOLAK,
        self::STATUS_SELESAI,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode' => 'date:Y-m-d',
            'tanggal_ajukan' => 'datetime',
            'tanggal_setujui' => 'datetime',
            'total_item' => 'integer',
            'total_diminta' => 'integer',
            'total_usul' => 'integer',
            'total_disetujui' => 'integer',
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
     * @return HasMany<LplpoItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LplpoItem::class);
    }

    #[Scope]
    protected function menungguVerifikasi(Builder $query): void
    {
        $query->where('status', self::STATUS_DIAJUKAN);
    }

    #[Scope]
    protected function untukFasilitas(Builder $query, int $fasilitasId): void
    {
        $query->where('fasilitas_id', $fasilitasId);
    }
}
