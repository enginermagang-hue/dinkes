<?php

namespace App\Http\Controllers\Master\Concerns;

use App\Support\Database\DatabaseCompat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Perilaku bersama halaman master datar: pencarian lintas kolom,
 * pembalikan status aktif dengan penjagaan referensi, dan respons ganda
 * (JSON untuk AJAX, redirect untuk fallback tanpa JavaScript).
 */
trait MengelolaMaster
{
    /**
     * @param  Builder<*>  $query
     * @param  array<int, string>  $kolom
     * @return Builder<*>
     */
    protected function terapkanPencarian(Builder $query, ?string $cari, array $kolom): Builder
    {
        if (filled($cari)) {
            DatabaseCompat::likeSearch($query, $kolom, (string) $cari);
        }

        return $query;
    }

    /**
     * Pembalikan status aktif. Penonaktifan ditolak bila data masih
     * direferensikan agar transaksi lama tidak kehilangan master.
     */
    protected function balikAktif(Model $model, bool $sedangDipakai, string $pesanDipakai): JsonResponse|RedirectResponse
    {
        $akanNonaktif = (bool) $model->getAttribute('aktif');

        if ($akanNonaktif && $sedangDipakai) {
            return $this->galat($pesanDipakai);
        }

        $model->forceFill(['aktif' => ! $akanNonaktif])->save();

        return $this->berhasil(
            $model->getAttribute('aktif') ? 'Data diaktifkan kembali.' : 'Data dinonaktifkan.'
        );
    }

    protected function berhasil(string $pesan): JsonResponse|RedirectResponse
    {
        if (request()->wantsJson()) {
            return response()->json(['message' => $pesan]);
        }

        return back()->with('status', $pesan);
    }

    protected function galat(string $pesan): JsonResponse|RedirectResponse
    {
        if (request()->wantsJson()) {
            return response()->json(['message' => $pesan, 'errors' => ['aktif' => [$pesan]]], 422);
        }

        return back()->withErrors(['aktif' => $pesan]);
    }

    /**
     * Respons index: JSON berisi potongan HTML untuk AJAX, atau view penuh.
     *
     * @param  array<int, mixed>  $baris
     */
    protected function balasIndex(Request $request, string $partial, iterable $baris): ?JsonResponse
    {
        if (! $request->wantsJson()) {
            return null;
        }

        return response()->json([
            'tabel' => view($partial, ['daftar' => $baris])->render(),
            'paginasi' => view('components.pagination', ['paginator' => $baris])->render(),
        ]);
    }
}
