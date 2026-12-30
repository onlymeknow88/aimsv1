<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SendTwoFactorOtp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use PragmaRX\Google2FA\Google2FA;
use App\Traits\SendsEmail;

class TwoFactorController extends Controller
{
    use SendsEmail;
    /**
     * Show the 2FA challenge page.
     * Dipanggil setelah login berhasil tapi 2FA belum diverifikasi.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        // ponytail: bypass challenge page in local; remove when local 2FA testing needed
        if (app()->environment('local')) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Fallback jika user terautentikasi tetapi belum 2fa_verified
        $authUser = Auth::user();
        if ($authUser && $authUser->google2fa_enabled && !session('2fa_verified')) {
            $request->session()->put('2fa_pending', true);
            $request->session()->put('2fa_user_id', $authUser->id);
            Auth::logout();
            $request->session()->regenerate();
        }

        if (!session('2fa_pending') || !session('2fa_user_id')) {
            return redirect()->route('login');
        }

        $user = $this->getChallengingUser();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->is_active) {
            $request->session()->forget(['2fa_pending', '2fa_user_id']);
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda belum diaktifkan atau dinonaktifkan. Silakan hubungi administrator.']);
        }

        if ($user->hasResigned()) {
            $request->session()->forget(['2fa_pending', '2fa_user_id']);
            $resignDate = $user->getResignDateFormatted();
            return redirect()->route('login')
                ->withErrors(['email' => "Akun Anda tidak dapat digunakan untuk masuk karena masa kerja telah berakhir (Tanggal Resign: {$resignDate}). Silakan hubungi bagian HRD."]);
        }

        return Inertia::render('Auth/TwoFactorChallenge', [
            'hasTotpEnabled' => (bool) $user->google2fa_enabled,
            'email'          => Str::mask($user->email, '*', 3, strlen($user->email) - 6),
        ]);
    }

    /**
     * Verify TOTP code dari Google Authenticator.
     */
    public function verifyTotp(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);

        if (!session('2fa_pending') || !session('2fa_user_id')) {
            return redirect()->route('login');
        }

        $throttleKey = '2fa.totp.' . session('2fa_user_id') . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'code' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = $this->getChallengingUser();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->is_active || $user->hasResigned()) {
            $request->session()->forget(['2fa_pending', '2fa_user_id']);
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun tidak aktif atau masa kerja telah berakhir. Silakan hubungi administrator.']);
        }

        // ponytail: accept any 6-digit TOTP in local env; remove when strict TOTP testing needed
        if (app()->environment('local')) {
            RateLimiter::clear($throttleKey);
            $this->completeTwoFactor($request, $user, 'TOTP (Local Bypass)');
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey(
            $user->google2fa_secret,
            $request->code,
            2 // ±2 windows = toleransi 60 detik
        );

        if (!$valid) {
            RateLimiter::hit($throttleKey, 900);
            return back()->withErrors(['code' => 'Kode autentikator tidak valid.']);
        }

        RateLimiter::clear($throttleKey);
        $this->completeTwoFactor($request, $user, 'TOTP');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Verify Email OTP.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);

        if (!session('2fa_pending') || !session('2fa_user_id')) {
            return redirect()->route('login');
        }

        $throttleKey = '2fa.otp.' . session('2fa_user_id') . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'code' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = $this->getChallengingUser();
        if (!$user) {
            return redirect()->route('login');
        }

        // ponytail: accept any 6-digit OTP in local env; remove when strict OTP testing needed
        if (app()->environment('local')) {
            $user->update([
                'email_otp'            => null,
                'email_otp_expires_at' => null,
            ]);
            RateLimiter::clear($throttleKey);
            $this->completeTwoFactor($request, $user, 'OTP (Local Bypass)');
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Cek expiry
        if (!$user->email_otp_expires_at || now()->isAfter($user->email_otp_expires_at)) {
            return back()->withErrors(['code' => 'Kode OTP sudah kadaluarsa. Minta kode baru.']);
        }

        // Verifikasi OTP (stored as hash)
        if (!$user->email_otp || !Hash::check($request->code, $user->email_otp)) {
            RateLimiter::hit($throttleKey, 900);
            return back()->withErrors(['code' => 'Kode OTP tidak valid.']);
        }

        // Clear OTP setelah berhasil dipakai
        $user->update([
            'email_otp'            => null,
            'email_otp_expires_at' => null,
        ]);

        RateLimiter::clear($throttleKey);
        $this->completeTwoFactor($request, $user, 'OTP');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Kirim ulang Email OTP.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        if (!session('2fa_pending') || !session('2fa_user_id')) {
            return redirect()->route('login');
        }

        $throttleKey = '2fa.send-otp.' . session('2fa_user_id') . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'resend' => "Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }
        RateLimiter::hit($throttleKey, 60); // cooldown 60 detik per kirim

        $user = $this->getChallengingUser();
        if (!$user) {
            return redirect()->route('login');
        }

        $this->generateAndSendOtp($user);

        return back()->with('otp_sent', true);
    }

    /**
     * Show TOTP setup page (diakses dari profile/settings saat sudah login).
     */
    public function setup(Request $request): Response
    {
        $user      = Auth::user();
        $google2fa = new Google2FA();

        // Generate secret baru jika belum punya
        if (!$user->google2fa_secret) {
            $secret = $google2fa->generateSecretKey();
            $user->update(['google2fa_secret' => $secret]);
            $user->refresh();
        }

        $issuer = config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'AIMS V3';

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            $issuer,
            $user->email,
            $user->google2fa_secret
        );

        $recoveryCodes = [];
        if ($user->google2fa_enabled && $user->two_factor_recovery_codes) {
            try {
                $recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true) ?? [];
            } catch (\Exception $e) {
                $recoveryCodes = [];
            }
        }

        return Inertia::render('Auth/TwoFactorSetup', [
            'qrCodeUrl'  => $qrCodeUrl,
            'secret'     => $user->google2fa_secret,
            'isEnabled'  => (bool) $user->google2fa_enabled,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    /**
     * Enable TOTP setelah user scan QR dan verifikasi kode.
     */
    public function enable(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);

        $user      = Auth::user();
        $google2fa = new Google2FA();

        if (!$user->google2fa_secret) {
            return back()->withErrors(['code' => 'Secret belum digenerate. Muat ulang halaman.']);
        }

        $valid = $google2fa->verifyKey($user->google2fa_secret, $request->code, 2);

        if (!$valid) {
            return back()->withErrors(['code' => 'Kode tidak valid. Pastikan waktu perangkat Anda sinkron.']);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'google2fa_enabled'         => true,
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        ]);

        return redirect()->route('two-factor.setup')
            ->with('recovery_codes', $recoveryCodes)
            ->with('status', 'enabled');
    }

    /**
     * Disable TOTP (memerlukan konfirmasi password).
     */
    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        Auth::user()->update([
            'google2fa_enabled'         => false,
            'google2fa_secret'          => null,
            'two_factor_recovery_codes' => null,
        ]);

        return back()->with('status', 'disabled');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function getChallengingUser(): ?User
    {
        $userId = session('2fa_user_id');
        if (!$userId) return null;
        return User::find($userId);
    }

    private function completeTwoFactor(Request $request, User $user, string $method): void
    {
        if (!$user->is_active) {
            $request->session()->forget(['2fa_pending', '2fa_user_id']);
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => 'Akun Anda belum diaktifkan atau dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        if ($user->hasResigned()) {
            $request->session()->forget(['2fa_pending', '2fa_user_id']);
            $resignDate = $user->getResignDateFormatted();
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => "Akun Anda tidak dapat digunakan untuk masuk karena masa kerja telah berakhir (Tanggal Resign: {$resignDate}). Silakan hubungi bagian HRD.",
            ]);
        }

        $request->session()->forget(['2fa_pending', '2fa_user_id']);
        $request->session()->regenerate();
        
        Auth::guard('web')->login($user);
        $request->session()->put('2fa_verified', true);

        \App\Services\LoginLogService::record('login_success', $request, $user, null, $method);
    }

    public function generateAndSendOtp(User $user): void
    {
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'email_otp'            => Hash::make($otp),
            'email_otp_expires_at' => now()->addMinutes(5),
        ]);

        $subject = 'AIMS - Kode OTP - Autentikasi 2FA';
        $body = "<div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>
            <h2 style='color: #153B73;'>Autentikasi Dua Langkah (2FA)</h2>
            <p>Halo <strong>" . e($user->name) . "</strong>,</p>
            <p>Gunakan kode OTP berikut untuk memverifikasi login Anda ke <strong>DemoMining Integrated Management System AIMS v1.0</strong>:</p>
            <div style='font-size: 26px; font-weight: bold; letter-spacing: 6px; padding: 14px 24px; background-color: #f1f5f9; border: 1.5px solid #cbd5e1; border-radius: 8px; display: inline-block; color: #153B73; margin: 12px 0;'>
                {$otp}
            </div>
            <p style='color: #ef4444; font-size: 13px;'>Kode ini hanya berlaku selama <strong>5 menit</strong>. Jangan sebarkan kode ini kepada siapa pun demi keamanan akun Anda.</p>
            <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;' />
            <p style='font-size: 11px; color: #64748b;'>Email ini dikirimkan otomatis oleh sistem DemoMining Integrated Management System AIMS v1.0. Harap jangan membalas email ini.</p>
        </div>";

        if (app()->environment('production') || env('OTP_ENABLE_EMAIL', false)) {
            $this->sendEmailAuto($user->email, $subject, $body);
        } else {
            \Illuminate\Support\Facades\Log::info("OTP Login AIMS (Local/Dev) for {$user->email}: {$otp}");
        }
    }

    private function generateRecoveryCodes(): array
    {
        return array_map(
            fn() => Str::random(10) . '-' . Str::random(10),
            range(1, 8)
        );
    }
}