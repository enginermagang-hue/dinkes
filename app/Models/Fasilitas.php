<?php

namespace App\Models;

use Database\Factories\FasilitasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'fasilitas')]
#[Fillable([
    'parent_id',
    'kode',
    'nama',
    'jenis',
    'alamat',
    'telepon',
    'email',
    'kepala_nama',
    'status',
])]
#[UseFactory(FasilitasFactory::class)]
class Fasilitas extends Model
{
    use HasFactory;

    public const JENIS_DINAS = 'dinas';

    public const JENIS_RSUD = 'rsud';

    public const JENIS_PUSKESMAS = 'puskesmas';

    public const JENIS_PUSTU = 'pustu';

    public const JENIS = [
        self::JENIS_DINAS,
        self::JENIS_RSUD,
        self::JENIS_PUSKESMAS,
        self::JENIS_PUSTU,
    ];

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUS = [
        self::STATUS_AKTIF,
        self::STATUS_NONAKTIF,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Fasilitas, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Fasilitas, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<LokasiPenyimpanan, $this>
     */
    public function lokasiPenyimpanan(): HasMany
    {
        return $this->hasMany(LokasiPenyimpanan::class);
    }

    /**
     * @return HasMany<PenggunaFasilitas, $this>
     */
    public function penggunaFasilitas(): HasMany
    {
        return $this->hasMany(PenggunaFasilitas::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function pengguna(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pengguna_fasilitas')
            ->withPivot('aktif')
            ->withTimestamps();
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    #[Scope]
    protected function jenis(Builder $query, string $jenis): void
    {
        $query->where('jenis', $jenis);
    }
}
