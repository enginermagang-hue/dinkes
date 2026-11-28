<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Support\Auth\QrUri;
use App\Support\Auth\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    /**
     * Tantangan 2FA setelah kredensial valid.
     */
    public function challenge(Request $request): View|RedirectResponse
    {
        if ($request->session()->missing('auth.2fa.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor', [
            'mode' => 'challenge',
            'secret' => null,
            'uri' => null,
            'qr' => null,
            'bolehLewati' => false,
            'jamServer' => now()->format('H:i:s P'),
        ]);
    }

    public function verifikasi(Request $request): RedirectResponse
    {
        $request->validate(['kode' => ['required', 'string', 'max:10']]);

        $userId = $request->session()->get('auth.2fa.user_id');
        $pengguna = $userId === null ? null : User::query()->find($userId);

        if ($pengguna === null || ! $pengguna->two_factor_aktif) {
            $request->session()->forget('auth.2fa.user_id');

            return redirect()->route('login')->withErrors(['kode' => 'Sesi 2FA tidak valid.']);
        }

        if (! Totp::verifikasi((string) $pengguna->two_factor_secret, $request->string('kode')->toString())) {
            AuditLog::query()->create([
                'user_id' => $pengguna->id,
                'aksi' => 'login',
                'entitas' => 'users',
                'entitas_id' => $pengguna->id,
                'data_baru' => ['hasil' => 'gagal_2fa'],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ]);

            return back()->withErrors(['kode' => 'Kode 2FA tidak valid.']);
        }

        $ingat = (bool) $request->session()->pull('auth.2fa.remember', false);
        $request->session()->forget('auth.2fa.user_id');

        Auth::login($pengguna, $ingat);
        $request->session()->regenerate();
        $this->authService->catatLoginBerhasil($pengguna, $request->ip());

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Halaman aktivasi 2FA untuk pengguna yang sudah login.
     */
    public function setup(Request $request): View|RedirectResponse
    {
        $pengguna = $request->user();

        if ($pengguna->two_factor_aktif) {
            return redirect()->route('dashboard')->with('status', '2FA sudah aktif.');
        }

        $secret = $request->session()->get('auth.2fa.secret');

        if ($secret === null) {
            $secret = Totp::buatSecret();
            $request->session()->put('auth.2fa.secret', $secret);
        }

        $uri = Totp::uri((string) $pengguna->email, $secret, (string) config('app.name'));

        return view('auth.two-factor', [
            'mode' => 'setup',
            'secret' => $secret,
            'uri' => $uri,
            'qr' => QrUri::untukOtp($uri),
            'bolehLewati' => $this->authService->bolehMelewati2fa($pengguna),
            'jamServer' => now()->format('H:i:s P'),
        ]);
    }

    /**
     * Lewati aktivasi 2FA untuk sesi ini. Hanya tersedia di lingkungan
     * pengembangan; produksi dan staging selalu ditolak.
     */
    public function lewati(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        abort_unless($this->authService->bolehMelewati2fa($pengguna), 403, 'Peloncatan 2FA tidak diizinkan.');

        $this->authService->tandaiLewati2fa($pengguna);

        AuditLog::query()->create([
            'user_id' => $pengguna->id,
            'aksi' => 'login',
            'entitas' => 'users',
            'entitas_id' => $pengguna->id,
            'data_baru' => [
                'hasil' => 'dilewati_dev',
                'lingkungan' => app()->environment(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()->route('dashboard')
            ->with('status', 'Aktivasi 2FA dilewati untuk sesi ini (khusus pengembangan).');
    }

    /**
     * Konfirmasi aktivasi dengan kode dari authenticator.
     */
    public function aktifkan(Request $request): RedirectResponse
    {
        $request->validate(['kode' => ['required', 'string', 'max:10']]);

        $pengguna = $request->user();
        $secret = $request->session()->get('auth.2fa.secret');

        if ($secret === null) {
            return redirect()->route('two-factor.setup')->withErrors(['kode' => 'Secret 2FA tidak ditemukan.']);
        }

        if (! Totp::verifikasi($secret, $request->string('kode')->toString())) {
            return back()->withErrors(['kode' => 'Kode 2FA tidak valid.']);
        }

        $pengguna->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_aktif' => true,
        ])->save();

        $request->session()->forget('auth.2fa.secret');

        AuditLog::query()->create([
            'user_id' => $pengguna->id,
            'aksi' => 'update',
            'entitas' => 'users',
            'entitas_id' => $pengguna->id,
            'data_baru' => ['two_factor_aktif' => true],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()->route('dashboard')->with('status', '2FA berhasil diaktifkan.');
    }

    /**
     * Nonaktifkan 2FA. Ditolak bila peran pengguna mewajibkan 2FA.
     */
    public function nonaktifkan(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $pengguna = $request->user();

        if (! Hash::check($request->string('password')->toString(), $pengguna->password)) {
            return back()->withErrors(['password' => 'Kata sandi tidak sesuai.']);
        }

        if ($pengguna->hasAnyRole(AuthService::PERAN_WAJIB_2FA)) {
            return back()->withErrors(['password' => 'Peran Anda mewajibkan 2FA sehingga tidak dapat dinonaktifkan.']);
        }

        $pengguna->forceFill([
            'two_factor_secret' => null,
            'two_factor_aktif' => false,
        ])->save();

        AuditLog::query()->create([
            'user_id' => $pengguna->id,
            'aksi' => 'update',
            'entitas' => 'users',
            'entitas_id' => $pengguna->id,
            'data_baru' => ['two_factor_aktif' => false],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()->route('dashboard')->with('status', '2FA dinonaktifkan.');
    }
}
