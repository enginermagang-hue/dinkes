<?php

namespace App\Policies;

use App\Models\User;

class StokPolicy extends BasePolicy
{
    protected array $izin = [
        'viewAny' => 'stok.lihat',
        'view' => 'stok.lihat',
        'create' => 'stok.mutasi',
        'update' => 'stok.mutasi',
        'delete' => 'stok.mutasi',
    ];

    /**
     * Mutasi stok memerlukan izin sekaligus akses ke fasilitas terkait.
     */
    public function mutasi(User $user, ?int $fasilitasId = null): bool
    {
        return $user->can('stok.mutasi') && $this->dalamJangkauanFasilitas($user, $fasilitasId);
    }
}
