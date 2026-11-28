<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Auth\FasilitasAccess;

/**
 * Dasar policy berbasis izin Spatie. Setiap policy konkret hanya
 * mendeklarasikan peta aksi ke nama izin.
 */
abstract class BasePolicy
{
    /**
     * Peta aksi policy ke nama izin Spatie.
     * Aksi yang tidak dipetakan selalu ditolak.
     *
     * @var array<string, string|null>
     */
    protected array $izin = [
        'viewAny' => null,
        'view' => null,
        'create' => null,
        'update' => null,
        'delete' => null,
    ];

    /**
     * Administrator Dinas selalu diizinkan.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('ADMIN_DINKES') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $this->boleh($user, 'viewAny');
    }

    public function view(User $user): bool
    {
        return $this->boleh($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->boleh($user, 'create');
    }

    public function update(User $user): bool
    {
        return $this->boleh($user, 'update');
    }

    public function delete(User $user): bool
    {
        return $this->boleh($user, 'delete');
    }

    protected function boleh(User $user, string $aksi): bool
    {
        $namaIzin = $this->izin[$aksi] ?? null;

        return $namaIzin !== null && $user->hasPermissionTo($namaIzin);
    }

    /**
     * Apakah pengguna boleh melihat data milik fasilitas tertentu.
     */
    protected function dalamJangkauanFasilitas(User $user, ?int $fasilitasId): bool
    {
        return FasilitasAccess::bolehAkses($user, $fasilitasId);
    }
}
