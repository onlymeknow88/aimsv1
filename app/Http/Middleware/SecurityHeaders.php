<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and attach standard security headers including Content-Security-Policy.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isLocalOrDev = !app()->environment('production');

        $scriptSrc = [
            "'self'",
            "'unsafe-inline'",
            "'unsafe-eval'",
            "https://login.microsoftonline.com",
            "https://code.jquery.com",
            "https://cdn.jsdelivr.net",
        ];

        $connectSrc = [
            "'self'",
            "blob:",
            "data:",
            "https:",
            "http:",
            "ws:",
            "wss:",
        ];

        $styleSrc = [
            "'self'",
            "'unsafe-inline'",
            "https://fonts.googleapis.com",
            "https://fonts.bunny.net",
            "https://cdn.jsdelivr.net",
        ];

        $fontSrc = [
            "'self'",
            "data:",
            "blob:",
            "https://fonts.gstatic.com",
            "https://fonts.bunny.net",
            "https://cdn.jsdelivr.net",
            "https:",
        ];

        // Izinkan Vite dev server & HMR WebSocket pada environment non-production
        if ($isLocalOrDev) {
            $devOrigins = [
                "http://*:5173",
                "https://*:5173",
                "http://localhost:*",
                "http://127.0.0.1:*",
                "http://*.test:*",
                "https://*.test:*",
            ];

            $scriptSrc = array_merge($scriptSrc, $devOrigins);
            $styleSrc  = array_merge($styleSrc, $devOrigins);
            $fontSrc   = array_merge($fontSrc, $devOrigins, ["http:"]);

            $connectSrc[] = "ws://*:5173";
            $connectSrc[] = "wss://*:5173";
            $connectSrc[] = "ws://localhost:*";
            $connectSrc[] = "ws://127.0.0.1:*";
            $connectSrc[] = "ws://*.test:*";
        }

        $scriptSrcStr = implode(' ', $scriptSrc);
        $styleSrcStr = implode(' ', $styleSrc);
        $fontSrcStr = implode(' ', $fontSrc);
        $connectSrcStr = implode(' ', $connectSrc);

        // Content Security Policy (CSP)
        $cspDirectives = [
            "default-src 'self'",
            "script-src {$scriptSrcStr}",
            "script-src-elem {$scriptSrcStr}",
            "style-src {$styleSrcStr}",
            "style-src-elem {$styleSrcStr}",
            "font-src {$fontSrcStr}",
            "img-src 'self' data: blob: https: http:",
            "connect-src {$connectSrcStr}",
            "media-src 'self' blob: data: https:",
            "frame-src 'self' blob: data: https://view.officeapps.live.com https://*.blob.core.windows.net https://login.microsoftonline.com",
            "object-src 'self' blob:",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self' https://login.microsoftonline.com",
        ];

        $cspHeader = implode('; ', $cspDirectives);

        // Attach headers to response
        $response->headers->set('Content-Security-Policy', $cspHeader);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
