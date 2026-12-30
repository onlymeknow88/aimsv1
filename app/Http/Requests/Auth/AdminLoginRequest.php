<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminLoginRequest extends LoginRequest
{
    public const DECAY_SECONDS = 900;

    /**
     * Get the rate limiting throttle key isolated for admin backoffice login.
     */
    public function throttleKey(): string
    {
        return 'admin_login|'.Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    /**
     * Ensure the admin login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $minutes = (int) ceil($seconds / 60);

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$minutes} menit.",
        ]);
    }

    /**
     * Attempt to authenticate the request's credentials using the admin guard (stateless for 2FA step).
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // Validasi bertingkat tahap 1: Cek status akun & tanggal resign sebelum attempt
        $candidate = \App\Models\User::where('email', $this->input('email'))->first();
        if ($candidate) {
            if (!$candidate->is_active) {
                RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
                throw ValidationException::withMessages([
                    'email' => 'Akun Anda belum diaktifkan atau dinonaktifkan. Silakan hubungi administrator.',
                ]);
            }

            if ($candidate->hasResigned()) {
                RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
                $resignDate = $candidate->getResignDateFormatted();
                throw ValidationException::withMessages([
                    'email' => "Akun Anda tidak dapat digunakan untuk masuk karena masa kerja telah berakhir (Tanggal Resign: {$resignDate}). Silakan hubungi bagian HRD.",
                ]);
            }
        }

        if (! Auth::guard('admin')->validate($this->only('email', 'password'))) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = $candidate ?: \App\Models\User::where('email', $this->input('email'))->first();
        if ($user) {
            if (!$user->is_active) {
                RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
                throw ValidationException::withMessages([
                    'email' => 'Akun Anda belum diaktifkan atau dinonaktifkan. Silakan hubungi administrator.',
                ]);
            }

            if ($user->hasResigned()) {
                RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
                $resignDate = $user->getResignDateFormatted();
                throw ValidationException::withMessages([
                    'email' => "Akun Anda tidak dapat digunakan untuk masuk karena masa kerja telah berakhir (Tanggal Resign: {$resignDate}). Silakan hubungi bagian HRD.",
                ]);
            }
        }
    }
}
