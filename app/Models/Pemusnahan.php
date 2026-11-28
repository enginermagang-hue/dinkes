<?php

namespace App\Models;

use Database\Factories\PemusnahanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'pemusnahan')]
#[Fillable([
    'lokasi_penyimpanan_id',
    'nomor',
    'tanggal',
    'alasan',
    'status',
    'berita_acara_path',
    'disetujui_oleh',
])]
#[UseFactory(PemusnahanFactory::class)]
class Pemusnahan extends Model
{
    use HasFactory;

    public const STATUS_DRAF = 'draf';

    public const STATUS_DIVERIFIKASI = 'diverifikasi';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS = [
        self::STATUS_DRAF,
        self::STATUS_DIVERIFIKASI,
        self::STATUS_SELESAI,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<LokasiPenyimpanan, $this>
     */
    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * @return HasMany<PemusnahanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PemusnahanItem::class);
    }

    #[Scope]
    protected function selesai(Builder $query): void
    {
        $query->where('status', self::STATUS_SELESAI);
    }
}
