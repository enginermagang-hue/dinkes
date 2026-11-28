<?php

namespace App\Models;

use Database\Factories\PrediksiKebutuhanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'prediksi_kebutuhan')]
#[Fillable([
    'obat_id',
    'fasilitas_id',
    'periode_prediksi',
    'prediksi_jumlah',
    'confidence',
    'metode',
    'faktor_pendorong',
    'dihitung_at',
])]
#[UseFactory(PrediksiKebutuhanFactory::class)]
class PrediksiKebutuhan extends Model
{
    use HasFactory;

    /**
     * Hasil dengan confidence di bawah ambang ini ditandai estimasi rendah.
     */
    public const AMBANG_CONFIDENCE = 60.0;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode_prediksi' => 'date:Y-m-d',
            'prediksi_jumlah' => 'integer',
            'confidence' => 'decimal:2',
            'dihitung_at' => 'datetime',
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

    public function estimasiRendah(): bool
    {
        return (float) $this->confidence < self::AMBANG_CONFIDENCE;
    }

    #[Scope]
    protected function periodeTerbaru(Builder $query): void
    {
        $query->orderByDesc('periode_prediksi');
    }

    #[Scope]
    protected function denganEstimasiRendah(Builder $query): void
    {
        $query->where('confidence', '<', self::AMBANG_CONFIDENCE);
    }
}
