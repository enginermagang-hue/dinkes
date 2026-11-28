<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Endpoint mutasi wajib idempoten (TECH-STACK 2.2 butir 5).
 * Respons disimpan per Idempotency-Key selama 24 jam sehingga
 * pengiriman ulang mengembalikan hasil yang sama tanpa menduplikasi data.
 */
class Idempotensi
{
    public const TTL_MENIT = 1440;

    public function handle(Request $request, Closure $next): Response
    {
        $kunci = $request->header('Idempotency-Key');

        if (blank($kunci)) {
            return $next($request);
        }

        $cacheKey = $this->cacheKey($request, $kunci);
        $tersimpan = Cache::get($cacheKey);

        if (is_array($tersimpan)) {
            return new JsonResponse(
                $tersimpan['body'],
                $tersimpan['status'],
                ['Idempotent-Replayed' => 'true'],
            );
        }

        $response = $next($request);

        if ($response->getStatusCode() < 400 && $response instanceof JsonResponse) {
            Cache::put($cacheKey, [
                'status' => $response->getStatusCode(),
                'body' => $response->getData(true),
            ], now()->addMinutes(self::TTL_MENIT));
        }

        return $response;
    }

    protected function cacheKey(Request $request, string $kunci): string
    {
        $pengguna = $request->user()?->getAuthIdentifier() ?? 'tamu';

        return 'idempotensi:'.$pengguna.':'.sha1($request->method().'|'.$request->path().'|'.$kunci);
    }
}
