<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminLoginController extends Controller
{
    /**
     * Tampilkan halaman login khusus administrator backoffice
     */
    public function showLoginForm(): Response|RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        if (Auth::guard('admin')->check() && $user && ($user->role === 'super_admin' || $this->hasBackofficeAccess($user))) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Admin/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Proses autentikasi login khusus admin
     */
    public function login(AdminLoginRequest $request)
    {
        try {
            $request->authenticate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            \App\Services\LoginLogService::record('login_failed', $request, null, 'Invalid credentials', 'Password');
            throw $e;
        }

        // Validasi role setelah kredensial lolos (sebelum session admin login & 2FA)
        $user = \App\Models\User::where('email', $request->input('email'))->first();
        if (! $user || ($user->role !== 'super_admin' && ! $this->hasBackofficeAccess($user))) {
            RateLimiter::hit($request->throttleKey(), AdminLoginRequest::DECAY_SECONDS);
            \App\Services\LoginLogService::record('login_failed', $request, $user, 'Unauthorized role', 'Password');

            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak memiliki hak akses administrator.',
            ]);
        }

        RateLimiter::clear($request->throttleKey());
        $otpResult = app(AdminTwoFactorController::class)->generateAndSendOtp($user);
        if (! ($otpResult['success'] ?? false)) {
            throw ValidationException::withMessages([
                'email' => 'Gagal mengirimkan kode OTP ke email Anda. Silakan coba lagi atau hubungi administrator.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $user->id,
            'admin_2fa_otp_sent' => true,
        ]);

        return redirect()->route('admin.two-factor.show');
    }

    private function hasBackofficeAccess($user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        return \Illuminate\Support\Facades\DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'backoffice')
            ->where('aims_permissions.can_view', 1)
            ->exists();
    }

    /**
     * Logout khusus admin
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        if ($user) {
            \App\Services\LoginLogService::record('logout', $request, $user, null, 'Password');
        }

        Auth::guard('admin')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
