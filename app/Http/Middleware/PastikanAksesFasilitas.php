<?php

namespace App\Http\Middleware;

use App\Support\Auth\FasilitasAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi akses ke data fasilitas tertentu sesuai penugasan pengguna.
 * Parameter route yang diperiksa: {fasilitas} atau {fasilitasId}.
 */
class PastikanAksesFasilitas
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if ($pengguna === null) {
            return $next($request);
        }

        $fasilitasId = $request->route('fasilitas') ?? $request->route('fasilitasId');

        if ($fasilitasId === null) {
            return $next($request);
        }

        $id = is_object($fasilitasId) && isset($fasilitasId->id)
            ? (int) $fasilitasId->id
            : (int) $fasilitasId;

        if (! FasilitasAccess::bolehAkses($pengguna, $id)) {
            abort(403, 'Anda tidak berhak atas data fasilitas ini.');
        }

        return $next($request);
    }
}
