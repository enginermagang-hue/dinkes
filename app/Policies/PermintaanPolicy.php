<?php

namespace App\Policies;

use App\Models\Permintaan;
use App\Models\User;

class PermintaanPolicy extends BasePolicy
{
    protected array $izin = [
        'viewAny' => 'distribusi.lihat',
        'view' => 'distribusi.lihat',
        'create' => 'distribusi.kelola',
        'update' => 'distribusi.kelola',
        'delete' => 'distribusi.kelola',
    ];

    public function view(User $user, ?Permintaan $permintaan = null): bool
    {
        if (! parent::view($user)) {
            return false;
        }

        return $permintaan === null
            || $this->dalamJangkauanFasilitas($user, $permintaan->fasilitas_id);
    }

    public function setujui(User $user, ?Permintaan $permintaan = null): bool
    {
        if (! $user->can('distribusi.kelola')) {
            return false;
        }

        return $permintaan === null
            || $this->dalamJangkauanFasilitas($user, $permintaan->fasilitas_id);
    }
}
