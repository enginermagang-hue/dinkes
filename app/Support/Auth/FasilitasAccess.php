<?php

namespace App\Support\Auth;

use App\Models\Fasilitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Aturan akses lintas fasilitas sesuai PRD bagian 8.9.
 * Peran Dinas dan auditor melihat seluruh fasilitas; peran lain
 * dibatasi pada fasilitas yang ditugaskan.
 */
class FasilitasAccess
{
    /**
     * Peran yang memiliki akses baca lintas fasilitas.
     */
    public const PERAN_LINTAS_FASILITAS = [
        'ADMIN_DINKES',
        'KEPALA_DINAS',
        'KEPALA_BIDANG',
        'AUDITOR',
    ];

    public static function lintasFasilitas(User $user): bool
    {
        return $user->hasAnyRole(self::PERAN_LINTAS_FASILITAS);
    }

    /**
     * @return array<int, int>
     */
    public static function fasilitasIds(User $user): array
    {
        $ids = $user->penugasanFasilitas()
            ->where('aktif', true)
            ->pluck('fasilitas_id')
            ->all();

        if ($user->fasilitas_utama_id !== null) {
            $ids[] = $user->fasilitas_utama_id;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public static function bolehAkses(User $user, ?int $fasilitasId): bool
    {
        if ($fasilitasId === null) {
            return true;
        }

        if (self::lintasFasilitas($user)) {
            return true;
        }

        return in_array($fasilitasId, self::fasilitasIds($user), true);
    }

    /**
     * Batasi query pada fasilitas yang boleh diakses pengguna.
     *
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public static function batasi(Builder $query, User $user, string $kolom = 'fasilitas_id'): Builder
    {
        if (self::lintasFasilitas($user)) {
            return $query;
        }

        $ids = self::fasilitasIds($user);

        return $ids === [] ? $query->whereRaw('1 = 0') : $query->whereIn($kolom, $ids);
    }

    /**
     * Daftar fasilitas yang terlihat oleh pengguna.
     *
     * @return Collection<int, Fasilitas>
     */
    public static function fasilitasTerlihat(User $user): Collection
    {
        $query = Fasilitas::query()->orderBy('nama');

        if (self::lintasFasilitas($user)) {
            return $query->get();
        }

        $ids = self::fasilitasIds($user);

        return $ids === [] ? $query->whereRaw('1 = 0')->get() : $query->whereIn('id', $ids)->get();
    }
}
