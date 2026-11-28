<?php

namespace App\Policies;

use App\Models\Lplpo;
use App\Models\User;

class LplpoPolicy extends BasePolicy
{
    protected array $izin = [
        'viewAny' => 'distribusi.lihat',
        'view' => 'distribusi.lihat',
        'create' => 'distribusi.kelola',
        'update' => 'distribusi.kelola',
        'delete' => 'distribusi.kelola',
    ];

    public function view(User $user, ?Lplpo $lplpo = null): bool
    {
        if (! parent::view($user)) {
            return false;
        }

        return $lplpo === null || $this->dalamJangkauanFasilitas($user, $lplpo->fasilitas_id);
    }
}
