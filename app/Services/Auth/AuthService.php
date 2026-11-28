<?php

namespace App\Services\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Autentikasi kata sandi beserta aturan penguncian dan audit.
 * Kebijakan PRD 8.9.5: akun terkunci sementara setelah lima percobaan gagal.
 */
class AuthService
{
    public const MAKS_PERCOBAAN = 5;

    public const JEDA_KUNCI_DETIK = 900;

    /**
     * Peran yang mewajibkan 2FA.
     */
    public const PERAN_WAJIB_2FA = [
        'ADMIN_DINKES',
        'KEPALA_DINAS',
        'KEPALA_BIDANG',
    ];

    /**
     * Cari pengguna berdasarkan nama pengguna atau email.
     */
    public function cariPengguna(string $identitas): ?User
    {
        return User::query()
            ->where('username', $identitas)
            ->orWhere('email', $identitas)
            ->first();
    }

    /**
     * Validasi kredensial tanpa membuat sesi.
     *
     * @throws ValidationException
     */
    public function validasiKredensial(string $identitas, string $kataSandi): User
    {
        $kunci = $this->kunciPercobaan($identitas);

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $this->catatAudit(null, 'login', 'users', null, [
                'identitas' => $identitas,
                'hasil' => 'terkunci',
            ]);

            throw ValidationException::withMessages([
                'username' => 'Akun terkunci sementara karena terlalu banyak percobaan. Coba lagi nanti.',
            ])->status(423);
        }

        $pengguna = $this->cariPengguna($identitas);

        if ($pengguna === null || ! Hash::check($kataSandi, $pengguna->password)) {
            RateLimiter::hit($kunci, self::JEDA_KUNCI_DETIK);

            $this->catatAudit($pengguna?->id, 'login', 'users', $pengguna?->id, [
                'identitas' => $identitas,
                'hasil' => 'gagal',
            ]);

            throw ValidationException::withMessages([
                'username' => 'Kredensial tidak valid.',
            ]);
        }

        if ($pengguna->status !== User::STATUS_AKTIF) {
            throw ValidationException::withMessages([
                'username' => $pengguna->status === User::STATUS_TERKUNCI
                    ? 'Akun terkunci. Hubungi administrator.'
                    : 'Akun tidak aktif. Hubungi administrator.',
            ])->status(423);
        }

        RateLimiter::clear($kunci);

        return $pengguna;
    }

    /**
     * Apakah pengguna wajib menyelesaikan tantangan 2FA pada login ini.
     * Hanya berlaku bila 2FA sudah aktif; peran wajib yang belum mendaftar
     * diarahkan ke halaman aktivasi setelah login (lihat wajibDaftar2fa).
     */
    public function wajibVerifikasi2fa(User $user): bool
    {
        return (bool) $user->two_factor_aktif;
    }

    /**
     * Apakah pengguna wajib mendaftarkan 2FA (peran wajib, belum aktif).
     */
    public function wajibDaftar2fa(User $user): bool
    {
        return ! $user->two_factor_aktif && $user->hasAnyRole(self::PERAN_WAJIB_2FA);
    }

    /**
     * Kunci sesi penanda bahwa aktivasi 2FA dilewati pada sesi ini.
     */
    public const KUNCI_LEWATI = 'auth.2fa.dilewati';

    /**
     * Lingkungan yang mengizinkan peloncatan aktivasi 2FA.
     * Produksi dan staging tidak pernah diizinkan.
     *
     * @var array<int, string>
     */
    public const LINGKUNGAN_LEWATI = ['local', 'testing'];

    /**
     * Apakah tombol lewati boleh ditawarkan untuk pengguna ini.
     */
    public function bolehMelewati2fa(User $user): bool
    {
        return $this->lingkunganLewati() && $this->wajibDaftar2fa($user);
    }

    /**
     * Tandai sesi ini melewati aktivasi 2FA.
     */
    public function tandaiLewati2fa(User $user): void
    {
        session([self::KUNCI_LEWATI => $user->id]);
    }

    /**
     * Apakah sesi ini sudah melewati aktivasi 2FA.
     * Nilai sesi terikat pada id pengguna agar tidak terbawa antar akun.
     */
    public function sudahMelewati2fa(User $user): bool
    {
        return $this->lingkunganLewati()
            && (int) session(self::KUNCI_LEWATI) === (int) $user->id;
    }

    public function lingkunganLewati(): bool
    {
        return app()->environment(self::LINGKUNGAN_LEWATI);
    }

    /**
     * Tandai login berhasil: perbarui jejak login dan audit.
     */
    public function catatLoginBerhasil(User $user, ?string $ip): void
    {
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->save();

        $this->catatAudit($user->id, 'login', 'users', $user->id, [
            'hasil' => 'berhasil',
        ]);
    }

    public function catatLogout(User $user): void
    {
        $this->catatAudit($user->id, 'logout', 'users', $user->id, []);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function catatAudit(?int $userId, string $aksi, string $entitas, ?int $entitasId, array $data): void
    {
        AuditLog::query()->create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'data_baru' => $data,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]);
    }

    protected function kunciPercobaan(string $identitas): string
    {
        return 'login:'.strtolower($identitas).'|'.request()->ip();
    }
}
