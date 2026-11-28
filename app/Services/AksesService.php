<?php

namespace App\Services;

use App\Models\User;

/**
 * Pemeriksaan akses antarmuka: item sidebar dan tombol aksi.
 *
 * Pemeriksaan tetap berbasis izin Spatie (role dipetakan ke permission)
 * agar keputusan UI sejalan dengan middleware rute dan Form Request.
 */
class AksesService
{
    /**
     * Apakah pengguna boleh melihat satu item menu sidebar.
     *
     * @param  array<string, mixed>  $item
     */
    public function bolehLihatMenu(array $item, ?User $pengguna = null): bool
    {
        $izin = $item['izin'] ?? null;

        return $izin === null || $this->bolehAksi($izin, $pengguna);
    }

    /**
     * Apakah pengguna memiliki izin tertentu.
     */
    public function bolehAksi(string $izin, ?User $pengguna = null): bool
    {
        $pengguna ??= auth()->user();

        return $pengguna?->can($izin) ?? false;
    }

    /**
     * Saring menu sidebar dan buang header seksi yang tidak punya item terlihat.
     *
     * Penanda "seksi" hanya dipertahankan pada item pertama yang benar-benar
     * terlihat di setiap seksi, sehingga seksi kosong tidak ikut dirender.
     *
     * @param  array<int, array<string, mixed>>  $menu
     * @return array<int, array<string, mixed>>
     */
    public function menuTerlihat(array $menu, ?User $pengguna = null): array
    {
        $hasil = [];
        $seksi = null;
        $seksiTerakhir = null;

        foreach ($menu as $item) {
            if (isset($item['seksi'])) {
                $seksi = $item['seksi'];
            }

            if (! $this->bolehLihatMenu($item, $pengguna)) {
                continue;
            }

            if ($seksi !== null && $seksi !== $seksiTerakhir) {
                $item['seksi'] = $seksi;
                $seksiTerakhir = $seksi;
            } else {
                unset($item['seksi']);
            }

            $hasil[] = $item;
        }

        return $hasil;
    }
}
