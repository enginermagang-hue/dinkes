<?php

namespace App\Models;

use Database\Factories\PaguAnggaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'pagu_anggaran')]
#[Fillable([
    'fasilitas_id',
    'periode',
    'sumber_dana',
    'nilai',
    'status',
    'disetujui_oleh',
])]
#[UseFactory(PaguAnggaranFactory::class)]
class PaguAnggaran extends Model
{
    use HasFactory;

    public const SUMBER_APBD = 'apbd';

    public const SUMBER_DAK = 'dak';

    public const SUMBER_BLUD = 'blud';

    public const SUMBER_LAINNYA = 'lainnya';

    public const SUMBER_DANA = [
        self::SUMBER_APBD,
        self::SUMBER_DAK,
        self::SUMBER_BLUD,
        self::SUMBER_LAINNYA,
    ];

    public const STATUS_DRAF = 'draf';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DITUTUP = 'ditutup';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_AKTIF,
        self::STATUS_DITUTUP,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode' => 'integer',
            'nilai' => 'decimal:2',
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
    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * @return HasMany<MutasiAnggaran, $this>
     */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiAnggaran::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    #[Scope]
    protected function tahun(Builder $query, int $tahun): void
    {
        $query->where('periode', $tahun);
    }
}
