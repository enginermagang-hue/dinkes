<?php

namespace App\Http\Middleware;

use App\Services\Auth\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Peran yang mewajibkan 2FA tetapi belum mengaktifkannya diarahkan
 * ke halaman aktivasi (PRD 8.9.5).
 */
class PastikanDuaFaktorAktif
{
    public function __construct(protected AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if ($pengguna === null) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        if ($this->authService->sudahMelewati2fa($pengguna)) {
            return $next($request);
        }

        if ($this->authService->wajibDaftar2fa($pengguna)) {
            return redirect()->route('two-factor.setup')
                ->with('status', 'Peran Anda mewajibkan 2FA. Silakan aktifkan untuk melanjutkan.');
        }

        return $next($request);
    }
}
