<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GoogleController extends Controller
{
    public function __construct(
        protected GoogleAuthService $google,
        protected AuthService $authService,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->google->aktif()) {
            return redirect()->route('login')->withErrors([
                'username' => 'Login Google belum dikonfigurasi administrator.',
            ]);
        }

        $request->session()->put('google.intent', $request->user() === null ? 'login' : 'link');

        return redirect()->away($this->google->urlOtorisasi());
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('login')->withErrors(['username' => 'Otorisasi Google dibatalkan.']);
        }

        if (! $this->google->stateValid((string) $request->string('state'))) {
            return redirect()->route('login')->withErrors(['username' => 'Status OAuth tidak valid.']);
        }

        $token = $this->google->tukarKode((string) $request->string('code'));

        if ($token === null) {
            return redirect()->route('login')->withErrors(['username' => 'Gagal menukar kode otorisasi Google.']);
        }

        $profil = $this->google->ambilProfil($token['access_token']);

        if ($profil === null) {
            return redirect()->route('login')->withErrors(['username' => 'Profil Google tidak dapat dibaca.']);
        }

        $intent = $request->session()->pull('google.intent', 'login');

        return $intent === 'link'
            ? $this->tautkan($request, $profil)
            : $this->masuk($request, $profil);
    }

    public function lepasTautan(Request $request): RedirectResponse
    {
        $jumlah = $this->google->lepasTautan($request->user());

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'aksi' => 'update',
            'entitas' => 'pengguna_terhubung',
            'entitas_id' => $request->user()->id,
            'data_baru' => ['google_dilepas' => $jumlah],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        return back()->with('status', 'Tautan akun Google dilepas.');
    }

    /**
     * @param  array{sub: string, email: string}  $profil
     */
    protected function masuk(Request $request, array $profil): RedirectResponse
    {
        if (! $this->google->emailDiizinkan($profil['email'])) {
            $this->catatPercobaanDitolak($request, $profil['email'], 'tidak_di_whitelist');

            return redirect()->route('login')->withErrors([
                'username' => 'Email Google belum diizinkan administrator.',
            ]);
        }

        $pengguna = $this->google->penggunaTertaut($profil['sub']);

        if ($pengguna === null) {
            $this->catatPercobaanDitolak($request, $profil['email'], 'belum_tertaut');

            return redirect()->route('login')->withErrors([
                'username' => 'Akun Google belum ditautkan. Masuk dengan kata sandi lalu tautkan di profil.',
            ]);
        }

        if ($this->google->peranDilarangGoogle($pengguna)) {
            $this->catatPercobaanDitolak($request, $profil['email'], 'peran_dilarang');

            return redirect()->route('login')->withErrors([
                'username' => 'Peran administrator wajib masuk dengan kata sandi.',
            ]);
        }

        if ($pengguna->status !== User::STATUS_AKTIF) {
            return redirect()->route('login')->withErrors(['username' => 'Akun tidak aktif.']);
        }

        if ($this->authService->wajibVerifikasi2fa($pengguna)) {
            $request->session()->put('auth.2fa.user_id', $pengguna->id);

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($pengguna);
        $request->session()->regenerate();
        $this->authService->catatLoginBerhasil($pengguna, $request->ip());

        return redirect()->intended(route('dashboard'));
    }

    /**
     * @param  array{sub: string, email: string}  $profil
     */
    protected function tautkan(Request $request, array $profil): RedirectResponse
    {
        $pengguna = $request->user();

        if ($pengguna === null) {
            return redirect()->route('login');
        }

        if (! $this->google->emailDiizinkan($profil['email'])) {
            return back()->withErrors(['google' => 'Email Google belum diizinkan administrator.']);
        }

        $this->google->tautkan($pengguna, $profil);

        AuditLog::query()->create([
            'user_id' => $pengguna->id,
            'aksi' => 'update',
            'entitas' => 'pengguna_terhubung',
            'entitas_id' => $pengguna->id,
            'data_baru' => ['google_email' => $profil['email']],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()->route('dashboard')->with('status', 'Akun Google berhasil ditautkan.');
    }

    protected function catatPercobaanDitolak(Request $request, string $email, string $alasan): void
    {
        AuditLog::query()->create([
            'user_id' => null,
            'aksi' => 'login',
            'entitas' => 'users',
            'entitas_id' => null,
            'data_baru' => [
                'google_email' => $email,
                'hasil' => 'ditolak',
                'alasan' => $alasan,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
