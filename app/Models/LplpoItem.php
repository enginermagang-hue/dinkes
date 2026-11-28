<?php

namespace App\Models;

use Database\Factories\LplpoItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'lplpo_item')]
#[Fillable([
    'lplpo_id',
    'obat_id',
    'stok_awal',
    'penerimaan',
    'persediaan',
    'jumlah_pakai',
    'stok_akhir',
    'jumlah_minta',
    'jumlah_usul',
    'jumlah_disetujui',
    'harga_satuan',
    'nilai_permintaan',
    'alasan_pengurangan',
    'catatan',
])]
#[UseFactory(LplpoItemFactory::class)]
class LplpoItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok_awal' => 'integer',
            'penerimaan' => 'integer',
            'persediaan' => 'integer',
            'jumlah_pakai' => 'integer',
            'stok_akhir' => 'integer',
            'jumlah_minta' => 'integer',
            'jumlah_usul' => 'integer',
            'jumlah_disetujui' => 'integer',
            'harga_satuan' => 'decimal:2',
            'nilai_permintaan' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Lplpo, $this>
     */
    public function lplpo(): BelongsTo
    {
        return $this->belongsTo(Lplpo::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }
}
