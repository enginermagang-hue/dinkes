<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel append-only: hanya memiliki created_at dan tidak boleh diubah
 * lewat antarmuka aplikasi.
 */
#[Table(name: 'audit_log')]
#[Fillable([
    'user_id',
    'aksi',
    'entitas',
    'entitas_id',
    'data_lama',
    'data_baru',
    'ip_address',
    'user_agent',
])]
#[UseFactory(AuditLogFactory::class)]
class AuditLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const AKSI_CREATE = 'create';

    public const AKSI_UPDATE = 'update';

    public const AKSI_DELETE = 'delete';

    public const AKSI_LOGIN = 'login';

    public const AKSI_LOGOUT = 'logout';

    public const AKSI_EXPORT = 'export';

    public const AKSI = [
        self::AKSI_CREATE,
        self::AKSI_UPDATE,
        self::AKSI_DELETE,
        self::AKSI_LOGIN,
        self::AKSI_LOGOUT,
        self::AKSI_EXPORT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function labelAksi(): string
    {
        if ($this->aksi === self::AKSI_LOGIN) {
            return $this->loginBerhasil() ? 'Login' : 'Login gagal';
        }

        return match ($this->aksi) {
            self::AKSI_CREATE => 'Create',
            self::AKSI_UPDATE => 'Update',
            self::AKSI_DELETE => 'Delete',
            self::AKSI_LOGOUT => 'Logout',
            self::AKSI_EXPORT => 'Export',
            default => ucfirst((string) $this->aksi),
        };
    }

    public function jenisAksi(): string
    {
        if ($this->aksi === self::AKSI_LOGIN) {
            return $this->loginBerhasil() ? 'brand' : 'danger';
        }

        return match ($this->aksi) {
            self::AKSI_CREATE => 'success',
            self::AKSI_UPDATE => 'warning',
            self::AKSI_DELETE => 'danger',
            default => 'neutral',
        };
    }

    public function ringkasan(): string
    {
        $data = $this->data_baru ?? [];

        if ($this->aksi === self::AKSI_LOGIN) {
            $hasil = (string) ($data['hasil'] ?? 'berhasil');
            $identitas = $data['identitas'] ?? null;

            return trim('Login '.$hasil.($identitas !== null ? ' · '.$identitas : ''));
        }

        if ($this->aksi === self::AKSI_LOGOUT) {
            return 'Logout';
        }

        if ($this->aksi === self::AKSI_EXPORT) {
            return 'Ekspor data audit';
        }

        return match ($this->entitas) {
            'pengaturan' => 'Pengaturan '.($data['kunci'] ?? '-').' = '.($data['nilai'] ?? '-'),
            'pengguna_status' => 'Status akun menjadi '.($data['status'] ?? '-'),
            'pengguna_peran' => 'Peran: '.(empty($data['peran']) ? 'tanpa peran' : implode(', ', $data['peran'])),
            'pengguna_fasilitas' => 'Penugasan fasilitas: '.count($data['fasilitas'] ?? []).' lokasi',
            'google_whitelist' => 'Email whitelist: '.($data['email'] ?? $this->entitas_id),
            default => trim(ucfirst((string) $this->aksi).' '.$this->entitas.($this->entitas_id !== null ? ' #'.$this->entitas_id : '')),
        };
    }

    protected function loginBerhasil(): bool
    {
        return in_array(
            $this->data_baru['hasil'] ?? 'berhasil',
            ['berhasil', 'dilewati_dev'],
            true
        );
    }
}
