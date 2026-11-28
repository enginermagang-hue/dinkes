<?php

namespace App\Services\Auth;

use App\Models\GoogleWhitelist;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Login Google OAuth 2.0 sesuai PRD 8.9.5:
 * akun Google wajib masuk whitelist, penghubungan dilakukan manual setelah
 * login kata sandi, dan login Google hanya untuk peran non-administrator.
 *
 * Implementasi memakai Guzzle yang sudah terpasang; tidak menambah dependensi.
 */
class GoogleAuthService
{
    public const PERAN_DILARANG_GOOGLE = ['ADMIN_DINKES'];

    public const OTORISASI_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const PROFIL_URL = 'https://www.googleapis.com/oauth2/v3/userinfo';

    public function __construct(
        protected ?ClientInterface $http = null,
    ) {
        $this->http ??= new Client(['timeout' => 15]);
    }

    public function aktif(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * URL otorisasi Google dengan state yang disimpan pada cache.
     */
    public function urlOtorisasi(): string
    {
        $state = Str::random(40);
        Cache::put('google-state:'.$state, true, now()->addMinutes(10));

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);

        return self::OTORISASI_URL.'?'.$query;
    }

    public function stateValid(string $state): bool
    {
        $kunci = 'google-state:'.$state;

        if (! Cache::has($kunci)) {
            return false;
        }

        Cache::forget($kunci);

        return true;
    }

    /**
     * Tukar kode otorisasi menjadi access token.
     *
     * @return array{access_token: string, id_token?: string}|null
     */
    public function tukarKode(string $kode): ?array
    {
        $respons = $this->http->request('POST', self::TOKEN_URL, [
            'form_params' => [
                'code' => $kode,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ],
        ]);

        $data = json_decode((string) $respons->getBody(), true);

        return is_array($data) && isset($data['access_token']) ? $data : null;
    }

    /**
     * Ambil profil pengguna dari access token.
     *
     * @return array{sub: string, email: string, email_verified?: bool, name?: string}|null
     */
    public function ambilProfil(string $accessToken): ?array
    {
        $respons = $this->http->request('GET', self::PROFIL_URL, [
            'headers' => ['Authorization' => 'Bearer '.$accessToken],
        ]);

        $data = json_decode((string) $respons->getBody(), true);

        if (! is_array($data) || ! isset($data['sub'], $data['email'])) {
            return null;
        }

        return $data;
    }

    /**
     * Apakah email diizinkan administrator.
     */
    public function emailDiizinkan(string $email): bool
    {
        return GoogleWhitelist::query()
            ->aktif()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->exists();
    }

    /**
     * Cari pengguna yang sudah menautkan akun Google.
     */
    public function penggunaTertaut(string $providerUserId): ?User
    {
        $tautan = PenggunaTerhubung::query()
            ->aktif()
            ->where('provider', PenggunaTerhubung::PROVIDER_GOOGLE)
            ->where('provider_user_id', $providerUserId)
            ->first();

        return $tautan?->user;
    }

    /**
     * Tautkan akun Google ke pengguna. Penghubungan manual setelah login kata sandi.
     *
     * @param  array{sub: string, email: string, email_verified?: bool}  $profil
     */
    public function tautkan(User $user, array $profil): PenggunaTerhubung
    {
        return PenggunaTerhubung::query()->updateOrCreate(
            [
                'provider' => PenggunaTerhubung::PROVIDER_GOOGLE,
                'provider_user_id' => $profil['sub'],
            ],
            [
                'user_id' => $user->id,
                'email_provider' => $profil['email'],
                'aktif' => true,
            ]
        );
    }

    public function lepasTautan(User $user): int
    {
        return PenggunaTerhubung::query()
            ->where('user_id', $user->id)
            ->where('provider', PenggunaTerhubung::PROVIDER_GOOGLE)
            ->delete();
    }

    public function peranDilarangGoogle(User $user): bool
    {
        return $user->hasAnyRole(self::PERAN_DILARANG_GOOGLE);
    }

    protected function redirectUri(): string
    {
        return (string) config('services.google.redirect');
    }
}
