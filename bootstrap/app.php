<?php

use App\Http\Middleware\Idempotensi;
use App\Http\Middleware\PastikanAksesFasilitas;
use App\Http\Middleware\PastikanDuaFaktorAktif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'pastikan.2fa' => PastikanDuaFaktorAktif::class,
            'pastikan.fasilitas' => PastikanAksesFasilitas::class,
            'idempoten' => Idempotensi::class,
        ]);

        $middleware->appendToGroup('web', [
            PastikanDuaFaktorAktif::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
