<?php

namespace App\Models;

use Database\Factories\SyncQueueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Antrean sinkronisasi mode luring: hanya memiliki created_at.
 */
#[Table(name: 'sync_queue')]
#[Fillable([
    'pengguna_id',
    'perangkat_id',
    'entitas',
    'entitas_id',
    'aksi',
    'payload',
    'status',
    'percobaan',
])]
#[UseFactory(SyncQueueFactory::class)]
class SyncQueue extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const AKSI_CREATE = 'create';

    public const AKSI_UPDATE = 'update';

    public const AKSI_DELETE = 'delete';

    public const AKSI = [
        self::AKSI_CREATE,
        self::AKSI_UPDATE,
        self::AKSI_DELETE,
    ];

    public const STATUS_TERTUNDA = 'tertunda';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_GAGAL = 'gagal';

    public const STATUS = [
        self::STATUS_TERTUNDA,
        self::STATUS_TERKIRIM,
        self::STATUS_GAGAL,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'percobaan' => 'integer',
            'created_at' => 'datetime',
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
    protected function tertunda(Builder $query): void
    {
        $query->where('status', self::STATUS_TERTUNDA);
    }

    #[Scope]
    protected function gagal(Builder $query): void
    {
        $query->where('status', self::STATUS_GAGAL);
    }
}
