<?php

namespace App\Models;

use Database\Factories\MutasiAnggaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'mutasi_anggaran')]
#[Fillable([
    'pagu_anggaran_id',
    'jenis',
    'nilai',
    'referensi',
    'tanggal',
    'dicatat_oleh',
    'keterangan',
])]
#[UseFactory(MutasiAnggaranFactory::class)]
class MutasiAnggaran extends Model
{
    use HasFactory;

    public const JENIS_KOMITMEN = 'komitmen';

    public const JENIS_REALISASI = 'realisasi';

    public const JENIS_REALOKASI = 'realokasi';

    public const JENIS_PEMBAYARAN = 'pembayaran';

    public const JENIS = [
        self::JENIS_KOMITMEN,
        self::JENIS_REALISASI,
        self::JENIS_REALOKASI,
        self::JENIS_PEMBAYARAN,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'tanggal' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<PaguAnggaran, $this>
     */
    public function paguAnggaran(): BelongsTo
    {
        return $this->belongsTo(PaguAnggaran::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    #[Scope]
    protected function jenis(Builder $query, string $jenis): void
    {
        $query->where('jenis', $jenis);
    }
}
