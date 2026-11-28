<?php

namespace App\Policies;

class ObatPolicy extends BasePolicy
{
    protected array $izin = [
        'viewAny' => 'obat.lihat',
        'view' => 'obat.lihat',
        'create' => 'obat.kelola',
        'update' => 'obat.kelola',
        'delete' => 'obat.kelola',
    ];
}
