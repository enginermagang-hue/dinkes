<?php

namespace App\Models;

use Database\Factories\ResepItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'resep_item')]
#[Fillable([
    'resep_id',
    'obat_id',
    'jumlah',
    'dosis',
    'jenis',
    'racikan_nama',
    'racikan_komposisi',
])]
#[UseFactory(ResepItemFactory::class)]
class ResepItem extends Model
{
    use HasFactory;

    public const JENIS_REGULER = 'reguler';

    public const JENIS_RACIKAN = 'racikan';

    public const JENIS = [
        self::JENIS_REGULER,
        self::JENIS_RACIKAN,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'racikan_komposisi' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Resep, $this>
     */
    public function resep(): BelongsTo
    {
        return $this->belongsTo(Resep::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    #[Scope]
    protected function racikan(Builder $query): void
    {
        $query->where('jenis', self::JENIS_RACIKAN);
    }
}
