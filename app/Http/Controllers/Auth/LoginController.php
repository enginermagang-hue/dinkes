<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $pengguna = $this->authService->validasiKredensial($data['username'], $data['password']);

        if ($this->authService->wajibVerifikasi2fa($pengguna)) {
            $request->session()->put('auth.2fa.user_id', $pengguna->id);
            $request->session()->put('auth.2fa.remember', (bool) ($data['remember'] ?? false));

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($pengguna, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        $this->authService->catatLoginBerhasil($pengguna, $request->ip());

        if ($this->authService->wajibDaftar2fa($pengguna)) {
            return redirect()->route('two-factor.setup')
                ->with('status', 'Peran Anda mewajibkan 2FA. Silakan aktifkan sekarang.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        if ($pengguna !== null) {
            $this->authService->catatLogout($pengguna);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }
}
