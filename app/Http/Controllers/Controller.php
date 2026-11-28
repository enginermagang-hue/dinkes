<?php

namespace App\Http\Controllers;

use App\Services\Pengaturan\PengaturanService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Jumlah baris per halaman global untuk seluruh tabel daftar.
     */
    protected function perHalaman(): int
    {
        return app(PengaturanService::class)->perHalaman();
    }
}
