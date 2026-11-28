<?php

namespace App\Models;

use Database\Factories\ObatHargaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'obat_harga')]
#[Fillable([
    'obat_id',
    'supplier_id',
    'sumber',
    'harga',
    'satuan_id',
    'tanggal_mulai',
    'tanggal_selesai',
    'aktif',
])]
#[UseFactory(ObatHargaFactory::class)]
class ObatHarga extends Model
{
    use HasFactory;

    public const SUMBER_E_KATALOG = 'e_katalog';

    public const SUMBER_KONTRAK = 'kontrak';

    public const SUMBER_PASAR = 'pasar';

    public const SUMBER = [
        self::SUMBER_E_KATALOG,
        self::SUMBER_KONTRAK,
        self::SUMBER_PASAR,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'aktif' => 'boolean',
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
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Satuan, $this>
     */
    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
