<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\SendsEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminTwoFactorController extends Controller
{
    use SendsEmail;

    public const OTP_EXPIRY_MINUTES = 5;
    public const LOCKOUT_SECONDS = 900;

    public function show(Request $request): Response|RedirectResponse
    {
        if (! session('admin_2fa_pending') || ! session('admin_2fa_user_id')) {
            return redirect()->route('admin.login');
        }

        $user = $this->getChallengingUser();
        if (! $user || ! $user->is_active || $user->hasResigned()) {
            $request->session()->forget(['admin_2fa_pending', 'admin_2fa_user_id', 'admin_2fa_otp_sent']);
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Akun tidak aktif atau masa kerja telah berakhir. Silakan hubungi administrator.']);
        }

        return Inertia::render('Admin/TwoFactorChallenge/Index', [
            'otpSent' => (bool) session('admin_2fa_otp_sent', false),
            'email' => Str::mask($user->email, '*', 3, max(0, strlen($user->email) - 6)),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);

        if (! session('admin_2fa_pending') || ! session('admin_2fa_user_id')) {
            return redirect()->route('admin.login');
        }

        $throttleKey = 'admin_2fa.otp.' . session('admin_2fa_user_id') . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = (int) ceil($seconds / 60);
            return back()->withErrors([
                'code' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        $user = $this->getChallengingUser();
        if (! $user || ! $user->is_active || $user->hasResigned()) {
            $request->session()->forget(['admin_2fa_pending', 'admin_2fa_user_id', 'admin_2fa_otp_sent']);
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Akun tidak aktif atau masa kerja telah berakhir. Silakan hubungi administrator.']);
        }

        if (! $user->email_otp_expires_at || now()->isAfter($user->email_otp_expires_at)) {
            return back()->withErrors(['code' => 'Kode OTP sudah kadaluarsa. Minta kode baru.']);
        }

        if (! $user->email_otp || ! Hash::check($request->code, $user->email_otp)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            return back()->withErrors(['code' => 'Kode OTP tidak valid.']);
        }

        $user->update([
            'email_otp' => null,
            'email_otp_expires_at' => null,
        ]);

        RateLimiter::clear($throttleKey);
        $this->completeAdminTwoFactor($request, $user, 'OTP');

        return redirect()->route('admin.dashboard');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        if (! session('admin_2fa_pending') || ! session('admin_2fa_user_id')) {
            return redirect()->route('admin.login');
        }

        $throttleKey = 'admin_2fa.send-otp.' . session('admin_2fa_user_id') . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'resend' => "Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        $user = $this->getChallengingUser();
        if (! $user || ! $user->is_active || $user->hasResigned()) {
            $request->session()->forget(['admin_2fa_pending', 'admin_2fa_user_id', 'admin_2fa_otp_sent']);
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Akun tidak aktif atau masa kerja telah berakhir. Silakan hubungi administrator.']);
        }

        $otpResult = $this->generateAndSendOtp($user);
        if (! ($otpResult['success'] ?? false)) {
            return back()->withErrors([
                'resend' => 'Gagal mengirimkan kode OTP ke email Anda. Silakan coba lagi.',
            ]);
        }

        $request->session()->put('admin_2fa_otp_sent', true);

        return back()->with('otp_sent', true);
    }

    public function generateAndSendOtp(User $user): array
    {
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'email_otp' => Hash::make($otp),
            'email_otp_expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
        ]);

        $subject = 'AIMS Backoffice - Kode OTP Verifikasi Login';
        $body = "<div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>
            <h2 style='color: #153B73;'>Verifikasi Login Backoffice (OTP)</h2>
            <p>Halo <strong>" . e($user->name) . "</strong>,</p>
            <p>Gunakan kode OTP berikut untuk menyelesaikan login ke <strong>AIMS Backoffice</strong>:</p>
            <div style='font-size: 26px; font-weight: bold; letter-spacing: 6px; padding: 14px 24px; background-color: #f1f5f9; border: 1.5px solid #cbd5e1; border-radius: 8px; display: inline-block; color: #153B73; margin: 12px 0;'>
                {$otp}
            </div>
            <p style='color: #ef4444; font-size: 13px;'>Kode ini hanya berlaku selama <strong>5 menit</strong>. Jangan sebarkan kode ini kepada siapa pun.</p>
        </div>";

        if (! app()->environment('production')) {
            Log::info("Admin Backoffice OTP (Non-Prod) for {$user->email}: {$otp}");
        }

        return $this->sendSimpleEmail($user->email, $subject, $body);
    }

    private function completeAdminTwoFactor(Request $request, User $user, string $method): void
    {
        if (! $user->is_active || $user->hasResigned()) {
            $request->session()->forget(['admin_2fa_pending', 'admin_2fa_user_id', 'admin_2fa_otp_sent']);
            throw ValidationException::withMessages([
                'code' => 'Akun tidak aktif atau masa kerja telah berakhir. Silakan hubungi administrator.',
            ]);
        }

        $request->session()->forget(['admin_2fa_pending', 'admin_2fa_user_id', 'admin_2fa_otp_sent']);
        $request->session()->regenerate();

        Auth::guard('admin')->login($user);
        \App\Services\LoginLogService::record('login_success', $request, $user, null, $method);
    }

    private function getChallengingUser(): ?User
    {
        $userId = session('admin_2fa_user_id');
        if (! $userId) {
            return null;
        }

        return User::find($userId);
    }
}
