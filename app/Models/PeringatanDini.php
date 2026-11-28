<?php

namespace App\Models;

use Database\Factories\PeringatanDiniFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'peringatan_dini')]
#[Fillable([
    'obat_id',
    'fasilitas_id',
    'tanggal_deteksi',
    'tingkat',
    'risk_score',
    'estimasi_hari_habis',
    'rekomendasi',
    'ditindaklanjuti',
])]
#[UseFactory(PeringatanDiniFactory::class)]
class PeringatanDini extends Model
{
    use HasFactory;

    public const TINGKAT_INFO = 'info';

    public const TINGKAT_WASPADA = 'waspada';

    public const TINGKAT_KRITIS = 'kritis';

    public const TINGKAT = [
        self::TINGKAT_INFO,
        self::TINGKAT_WASPADA,
        self::TINGKAT_KRITIS,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_deteksi' => 'date:Y-m-d',
            'risk_score' => 'decimal:2',
            'estimasi_hari_habis' => 'integer',
            'ditindaklanjuti' => 'boolean',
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
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    #[Scope]
    protected function kritis(Builder $query): void
    {
        $query->where('tingkat', self::TINGKAT_KRITIS);
    }

    #[Scope]
    protected function belumDitindaklanjuti(Builder $query): void
    {
        $query->where('ditindaklanjuti', false);
    }
}
