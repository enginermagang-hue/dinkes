<?php

namespace App\Models;

use Database\Factories\FormulariumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'formularium')]
#[Fillable(['nama', 'jenis_fasilitas', 'berlaku_mulai', 'berlaku_sampai', 'aktif'])]
#[UseFactory(FormulariumFactory::class)]
class Formularium extends Model
{
    use HasFactory;

    public const JENIS_PUSKESMAS = 'puskesmas';

    public const JENIS_RSUD = 'rsud';

    public const JENIS_DINAS = 'dinas';

    public const JENIS_FASILITAS = [
        self::JENIS_PUSKESMAS,
        self::JENIS_RSUD,
        self::JENIS_DINAS,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berlaku_mulai' => 'date:Y-m-d',
            'berlaku_sampai' => 'date:Y-m-d',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FormulariumItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FormulariumItem::class);
    }

    /**
     * @return BelongsToMany<Obat, $this>
     */
    public function obat(): BelongsToMany
    {
        return $this->belongsToMany(Obat::class, 'formularium_item')
            ->withPivot('wajib')
            ->withTimestamps();
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
