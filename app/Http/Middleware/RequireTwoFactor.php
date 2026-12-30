<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // ponytail: skip 2FA check in local env; remove when local 2FA enforcement needed
        if (app()->environment('local')) {
            return $next($request);
        }

        // Kalau 2FA aktif tapi belum diverifikasi di session ini
        if ($user->google2fa_enabled && !$request->session()->get('2fa_verified')) {
            $request->session()->put('2fa_pending', true);
            $request->session()->put('2fa_user_id', $user->id);
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->regenerate();

            return redirect()->route('two-factor.show');
        }

        return $next($request);
    }
}