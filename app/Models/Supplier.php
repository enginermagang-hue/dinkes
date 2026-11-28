<?php

namespace App\Models;

use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'supplier')]
#[Fillable([
    'kode',
    'nama',
    'npwp',
    'alamat',
    'telepon',
    'email',
    'kontak_person',
    'lead_time_hari',
    'aktif',
])]
#[UseFactory(SupplierFactory::class)]
class Supplier extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lead_time_hari' => 'integer',
            'aktif' => 'boolean',
        ];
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
