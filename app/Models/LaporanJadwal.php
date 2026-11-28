<?php

namespace App\Models;

use Database\Factories\LaporanJadwalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'laporan_jadwal')]
#[Fillable(['pengguna_id', 'jenis', 'frekuensi', 'penerima', 'format', 'aktif', 'next_run_at'])]
#[UseFactory(LaporanJadwalFactory::class)]
class LaporanJadwal extends Model
{
    use HasFactory;

    public const JENIS_HARIAN = 'harian';

    public const JENIS_BULANAN = 'bulanan';

    public const JENIS_TRIWULANAN = 'triwulanan';

    public const JENIS_TAHUNAN = 'tahunan';

    public const JENIS_SIPNAP = 'sipnap';

    public const JENIS_SIPD = 'sipd';

    public const JENIS = [
        self::JENIS_HARIAN,
        self::JENIS_BULANAN,
        self::JENIS_TRIWULANAN,
        self::JENIS_TAHUNAN,
        self::JENIS_SIPNAP,
        self::JENIS_SIPD,
    ];

    public const FORMAT_PDF = 'pdf';

    public const FORMAT_CSV = 'csv';

    public const FORMAT_XLSX = 'xlsx';

    public const FORMAT = [
        self::FORMAT_PDF,
        self::FORMAT_CSV,
        self::FORMAT_XLSX,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'penerima' => 'array',
            'aktif' => 'boolean',
            'next_run_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    #[Scope]
    protected function jatuhTempo(Builder $query): void
    {
        $query->whereNotNull('next_run_at')->where('next_run_at', '<=', now());
    }
}
