<?php

namespace App\Models;

use Database\Factories\ObatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'obat')]
#[Fillable([
    'kode',
    'nama_generik',
    'nama_merek',
    'kategori_obat_id',
    'satuan_id',
    'bentuk_sediaan',
    'kekuatan',
    'golongan',
    'nomor_izin_edar',
    'konversi_kemasan',
    'satuan_kemasan',
    'kondisi_simpan',
    'lead_time_hari',
    'aktif',
])]
#[UseFactory(ObatFactory::class)]
class Obat extends Model
{
    use HasFactory;

    public const GOLONGAN_BEBAS = 'bebas';

    public const GOLONGAN_KERAS = 'keras';

    public const GOLONGAN_PSIKOTROPIKA = 'psikotropika';

    public const GOLONGAN_NARKOTIKA = 'narkotika';

    public const GOLONGAN_ALKES = 'alkes';

    public const GOLONGAN_BMHP = 'bmhp';

    public const GOLONGAN = [
        self::GOLONGAN_BEBAS,
        self::GOLONGAN_KERAS,
        self::GOLONGAN_PSIKOTROPIKA,
        self::GOLONGAN_NARKOTIKA,
        self::GOLONGAN_ALKES,
        self::GOLONGAN_BMHP,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'konversi_kemasan' => 'integer',
            'lead_time_hari' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<KategoriObat, $this>
     */
    public function kategoriObat(): BelongsTo
    {
        return $this->belongsTo(KategoriObat::class);
    }

    /**
     * @return BelongsTo<Satuan, $this>
     */
    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class);
    }

    /**
     * @return HasMany<ObatHarga, $this>
     */
    public function harga(): HasMany
    {
        return $this->hasMany(ObatHarga::class);
    }

    /**
     * @return HasMany<FormulariumItem, $this>
     */
    public function formulariumItem(): HasMany
    {
        return $this->hasMany(FormulariumItem::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    #[Scope]
    protected function golongan(Builder $query, string $golongan): void
    {
        $query->where('golongan', $golongan);
    }
}
