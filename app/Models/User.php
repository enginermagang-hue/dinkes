<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'status',
    'two_factor_secret',
    'two_factor_aktif',
    'fasilitas_utama_id',
    'last_login_at',
    'last_login_ip',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUS_TERKUNCI = 'terkunci';

    public const STATUS = [
        self::STATUS_AKTIF,
        self::STATUS_NONAKTIF,
        self::STATUS_TERKUNCI,
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABEL = [
        self::STATUS_AKTIF => 'Aktif',
        self::STATUS_NONAKTIF => 'Nonaktif',
        self::STATUS_TERKUNCI => 'Terkunci',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_aktif' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitasUtama(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class, 'fasilitas_utama_id');
    }

    /**
     * @return HasMany<PenggunaFasilitas, $this>
     */
    public function penugasanFasilitas(): HasMany
    {
        return $this->hasMany(PenggunaFasilitas::class);
    }

    /**
     * @return BelongsToMany<Fasilitas, $this>
     */
    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'pengguna_fasilitas')
            ->withPivot('aktif')
            ->withTimestamps();
    }

    /**
     * @return HasMany<PenggunaTerhubung, $this>
     */
    public function terhubung(): HasMany
    {
        return $this->hasMany(PenggunaTerhubung::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLog(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    #[Scope]
    protected function diFasilitas(Builder $query, int $fasilitasId): void
    {
        $query->whereHas('penugasanFasilitas', function (Builder $penugasan) use ($fasilitasId): void {
            $penugasan->where('fasilitas_id', $fasilitasId)->where('aktif', true);
        });
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst((string) $this->status);
    }

    public function jenisStatus(): string
    {
        return match ($this->status) {
            self::STATUS_AKTIF => 'success',
            self::STATUS_TERKUNCI => 'danger',
            default => 'neutral',
        };
    }
}
