<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Auth\FasilitasAccess;

class PenggunaPolicy extends BasePolicy
{
    protected array $izin = [
        'viewAny' => 'pengguna.lihat',
        'view' => 'pengguna.lihat',
        'create' => 'pengguna.kelola',
        'update' => 'pengguna.kelola',
        'delete' => 'pengguna.kelola',
    ];

    /**
     * Kepala fasilitas hanya dapat melihat pengguna pada fasilitasnya,
     * baik sebagai fasilitas utama maupun penugasan tambahan.
     */
    public function view(User $user, ?User $target = null): bool
    {
        if (! parent::view($user)) {
            return false;
        }

        if ($target === null || $target->is($user)) {
            return true;
        }

        if ($target->fasilitas_utama_id !== null
            && $this->dalamJangkauanFasilitas($user, $target->fasilitas_utama_id)) {
            return true;
        }

        $ids = FasilitasAccess::fasilitasIds($user);

        if ($ids === []) {
            return false;
        }

        return $target->penugasanFasilitas()
            ->where('aktif', true)
            ->whereIn('fasilitas_id', $ids)
            ->exists();
    }
}
