<?php

namespace App\Services\Pengguna;

use App\Models\AuditLog;
use App\Models\GoogleWhitelist;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Whitelist email Google sesuai PRD 8.9.5: hanya email yang disetujui
 * administrator, dan akun berperan Administrator Dinas tidak diizinkan.
 */
class GoogleWhitelistService
{
    public function tambah(string $email): GoogleWhitelist
    {
        $email = mb_strtolower(trim($email));

        $pengguna = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($pengguna?->hasRole('ADMIN_DINKES')) {
            throw ValidationException::withMessages([
                'email' => 'Email Administrator Dinas tidak dapat digunakan untuk login Google.',
            ]);
        }

        return DB::transaction(function () use ($email): GoogleWhitelist {
            $whitelist = GoogleWhitelist::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first() ?? new GoogleWhitelist(['email' => $email]);

            $lama = $whitelist->exists ? $whitelist->toArray() : null;

            $whitelist->fill([
                'email' => $email,
                'aktif' => true,
                'disetujui_oleh' => request()->user()?->getAuthIdentifier(),
                'disetujui_at' => now(),
            ])->save();

            AuditTrail::catat(
                $lama === null ? AuditLog::AKSI_CREATE : AuditLog::AKSI_UPDATE,
                $whitelist,
                $lama
            );

            return $whitelist;
        });
    }

    public function balikStatus(GoogleWhitelist $whitelist): GoogleWhitelist
    {
        $lama = $whitelist->only(['aktif']);

        $whitelist->forceFill(['aktif' => ! $whitelist->aktif])->save();

        AuditTrail::catat(AuditLog::AKSI_UPDATE, $whitelist, $lama);

        return $whitelist;
    }

    public function hapus(GoogleWhitelist $whitelist): void
    {
        $lama = $whitelist->toArray();

        DB::transaction(function () use ($whitelist, $lama): void {
            $whitelist->delete();

            AuditTrail::catat(AuditLog::AKSI_DELETE, $whitelist, $lama);
        });
    }
}
