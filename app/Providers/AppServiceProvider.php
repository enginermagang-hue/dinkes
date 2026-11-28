<?php

namespace App\Providers;

use App\Models\Lplpo;
use App\Models\Obat;
use App\Models\Permintaan;
use App\Models\PurchaseOrder;
use App\Models\Stok;
use App\Models\User;
use App\Policies\LplpoPolicy;
use App\Policies\ObatPolicy;
use App\Policies\PenggunaPolicy;
use App\Policies\PermintaanPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\StokPolicy;
use App\Services\AksesService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Obat::class, ObatPolicy::class);
        Gate::policy(Stok::class, StokPolicy::class);
        Gate::policy(Permintaan::class, PermintaanPolicy::class);
        Gate::policy(Lplpo::class, LplpoPolicy::class);
        Gate::policy(PurchaseOrder::class, PurchaseOrderPolicy::class);
        Gate::policy(User::class, PenggunaPolicy::class);

        Blade::if('bolehAksi', fn (string $izin): bool => app(AksesService::class)->bolehAksi($izin));
    }
}
