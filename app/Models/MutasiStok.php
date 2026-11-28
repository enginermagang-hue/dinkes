<?php

namespace App\Models;

use Database\Factories\MutasiStokFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buku besar pergerakan stok: append-only, hanya created_at.
 */
#[Table(name: 'mutasi_stok')]
#[Fillable([
    'lokasi_penyimpanan_id',
    'obat_id',
    'batch_id',
    'tanggal',
    'jenis',
    'jumlah',
    'saldo_sebelum',
    'saldo_sesudah',
    'harga_satuan',
    'sumber',
    'sumber_id',
    'sumber_item_id',
    'keterangan',
    'dicatat_oleh',
])]
#[UseFactory(MutasiStokFactory::class)]
class MutasiStok extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const JENIS_MASUK = 'masuk';

    public const JENIS_KELUAR = 'keluar';

    public const JENIS_PENYESUAIAN_NAIK = 'penyesuaian_naik';

    public const JENIS_PENYESUAIAN_TURUN = 'penyesuaian_turun';

    public const JENIS_RUSAK = 'rusak';

    public const JENIS_EXPIRED = 'expired';

    public const JENIS_RETUR_MASUK = 'retur_masuk';

    public const JENIS_RETUR_KELUAR = 'retur_keluar';

    public const JENIS_TRANSFER_MASUK = 'transfer_masuk';

    public const JENIS_TRANSFER_KELUAR = 'transfer_keluar';

    public const JENIS = [
        self::JENIS_MASUK,
        self::JENIS_KELUAR,
        self::JENIS_PENYESUAIAN_NAIK,
        self::JENIS_PENYESUAIAN_TURUN,
        self::JENIS_RUSAK,
        self::JENIS_EXPIRED,
        self::JENIS_RETUR_MASUK,
        self::JENIS_RETUR_KELUAR,
        self::JENIS_TRANSFER_MASUK,
        self::JENIS_TRANSFER_KELUAR,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'created_at' => 'datetime',
            'jumlah' => 'integer',
            'saldo_sebelum' => 'integer',
            'saldo_sesudah' => 'integer',
            'harga_satuan' => 'decimal:2',
        ];
    }

    public function labelJenis(): string
    {
        return match ($this->jenis) {
            self::JENIS_MASUK => 'Masuk',
            self::JENIS_KELUAR => 'Keluar',
            self::JENIS_PENYESUAIAN_NAIK => 'Penyesuaian naik',
            self::JENIS_PENYESUAIAN_TURUN => 'Penyesuaian turun',
            self::JENIS_RUSAK => 'Rusak',
            self::JENIS_EXPIRED => 'Kedaluwarsa',
            self::JENIS_RETUR_MASUK => 'Retur masuk',
            self::JENIS_RETUR_KELUAR => 'Retur keluar',
            self::JENIS_TRANSFER_MASUK => 'Transfer masuk',
            self::JENIS_TRANSFER_KELUAR => 'Transfer keluar',
            default => ucfirst((string) $this->jenis),
        };
    }

    /**
     * @return BelongsTo<LokasiPenyimpanan, $this>
     */
    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    #[Scope]
    protected function masuk(Builder $query): void
    {
        $query->where('jumlah', '>', 0);
    }

    #[Scope]
    protected function keluar(Builder $query): void
    {
        $query->where('jumlah', '<', 0);
    }

    #[Scope]
    protected function untukKartuStok(Builder $query, int $lokasiId, int $obatId): void
    {
        $query->where('lokasi_penyimpanan_id', $lokasiId)
            ->where('obat_id', $obatId)
            ->orderBy('tanggal');
    }
}
