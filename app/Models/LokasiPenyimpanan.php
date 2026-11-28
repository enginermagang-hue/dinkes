<?php

namespace App\Models;

use Database\Factories\LokasiPenyimpananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'lokasi_penyimpanan')]
#[Fillable(['fasilitas_id', 'nama', 'jenis', 'zona', 'suhu', 'aktif'])]
#[UseFactory(LokasiPenyimpananFactory::class)]
class LokasiPenyimpanan extends Model
{
    use HasFactory;

    public const JENIS_GUDANG = 'gudang';

    public const JENIS_RUANG_OBAT = 'ruang_obat';

    public const JENIS_INSTALASI_FARMASI = 'instalasi_farmasi';

    public const JENIS = [
        self::JENIS_GUDANG,
        self::JENIS_RUANG_OBAT,
        self::JENIS_INSTALASI_FARMASI,
    ];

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
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
