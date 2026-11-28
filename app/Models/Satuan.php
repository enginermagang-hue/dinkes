<?php

namespace App\Models;

use Database\Factories\SatuanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'satuan')]
#[Fillable(['kode', 'nama', 'aktif'])]
#[UseFactory(SatuanFactory::class)]
class Satuan extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Obat, $this>
     */
    public function obat(): HasMany
    {
        return $this->hasMany(Obat::class);
    }

    /**
     * @return HasMany<ObatHarga, $this>
     */
    public function obatHarga(): HasMany
    {
        return $this->hasMany(ObatHarga::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
