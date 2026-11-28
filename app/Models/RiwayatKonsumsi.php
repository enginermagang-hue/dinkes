<?php

namespace App\Models;

use Database\Factories\RiwayatKonsumsiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'riwayat_konsumsi')]
#[Fillable([
    'obat_id',
    'fasilitas_id',
    'periode',
    'jumlah_keluar',
    'jumlah_pasien',
    'jumlah_stok_akhir',
    'dikunci',
])]
#[UseFactory(RiwayatKonsumsiFactory::class)]
class RiwayatKonsumsi extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode' => 'date:Y-m-d',
            'jumlah_keluar' => 'integer',
            'jumlah_pasien' => 'integer',
            'jumlah_stok_akhir' => 'integer',
            'dikunci' => 'boolean',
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
    protected function terkunci(Builder $query): void
    {
        $query->where('dikunci', true);
    }

    /**
     * Riwayat minimal 12 bulan terakhir, syarat minimal prediksi.
     */
    #[Scope]
    protected function bulanTerakhir(Builder $query, int $jumlahBulan = 12): void
    {
        $query->whereDate('periode', '>=', now()->subMonths($jumlahBulan)->startOfMonth());
    }

    #[Scope]
    protected function untukItem(Builder $query, int $obatId, int $fasilitasId): void
    {
        $query->where('obat_id', $obatId)->where('fasilitas_id', $fasilitasId);
    }
}
