<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     * Jika user punya 2FA aktif, redirect ke challenge page.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $request->authenticate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            \App\Services\LoginLogService::record('login_failed', $request, null, 'Invalid credentials', 'Password');
            throw $e;
        }

        $user = Auth::user();

        // ponytail: bypass 2FA/OTP in local env for development; remove when local 2FA enforcement needed
        if (app()->environment('local')) {
            $request->session()->regenerate();
            $request->session()->put('2fa_verified', true);
            \App\Services\LoginLogService::record('login_success', $request, $user, null, 'Password (Local Bypass)');
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // 1. Jika user mengaktifkan TOTP (Google Authenticator), WAJIB arahkan ke 2FA Challenge (TOTP)
        if ($user->google2fa_enabled) {
            $request->session()->put('2fa_pending', true);
            $request->session()->put('2fa_user_id', $user->id);

            Auth::logout();
            $request->session()->regenerate();

            \App\Services\LoginLogService::record('login_success', $request, $user, null, 'Password (TOTP Pending)');

            return redirect()->route('two-factor.show');
        }

        // 2. Di environment production (atau flag OTP_ENABLE_EMAIL=true):
        // Wajib kirim kode OTP via email saat login
        $requireOtp = app()->environment('production') || env('OTP_ENABLE_EMAIL', false);

        if ($requireOtp) {
            (new TwoFactorController())->generateAndSendOtp($user);

            $request->session()->put('2fa_pending', true);
            $request->session()->put('2fa_user_id', $user->id);

            Auth::logout();
            $request->session()->regenerate();

            \App\Services\LoginLogService::record('login_success', $request, $user, null, 'Password (Email OTP Pending)');

            return redirect()->route('two-factor.show');
        }

        // 3. Di environment non-production (local/staging tanpa OTP_ENABLE_EMAIL):
        // Langsung izinkan masuk untuk kemudahan development
        $request->session()->regenerate();
        $request->session()->put('2fa_verified', true);
        \App\Services\LoginLogService::record('login_success', $request, $user, null, 'Password');
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if ($user) {
            \App\Services\LoginLogService::record('logout', $request, $user, null, 'Password');
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
