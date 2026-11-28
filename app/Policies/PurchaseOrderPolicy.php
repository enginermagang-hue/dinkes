<?php

namespace App\Policies;

class PurchaseOrderPolicy extends BasePolicy
{
    protected array $izin = [
        'viewAny' => 'pengadaan.lihat',
        'view' => 'pengadaan.lihat',
        'create' => 'pengadaan.kelola',
        'update' => 'pengadaan.kelola',
        'delete' => 'pengadaan.kelola',
    ];
}
