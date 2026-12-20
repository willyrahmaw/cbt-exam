<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and apply Grade-A Production Security Headers.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 1. Mencegah MIME-Type Sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // 2. Mencegah Clickjacking (Frame Embedding)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // 3. Kebijakan Referrer yang Aman (Strict Origin When Cross Origin)
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // 4. Proteksi XSS Legacy untuk browser lama
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // 5. Mencegah eksploitasi cross-domain policy file (Flash/PDF reader)
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // 5. Pembatasan Fitur Perangkat Keras & Sensor Browser (Permissions-Policy)
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), accelerometer=(), gyroscope=(), magnetometer=(), midi=(), sync-xhr=()');

        // 6. Content Security Policy (CSP)
        // Disesuaikan untuk Livewire v4, Alpine.js, KaTeX, Vite, dan font sistem / Google Fonts
        $isLocal = app()->environment('local');
        $viteDevOrigins = '';
        if ($isLocal && is_file(public_path('hot'))) {
            $hotUrl = trim((string) @file_get_contents(public_path('hot')));
            $validHotUrl = ($hotUrl !== '' && ! str_contains($hotUrl, '[') && ! str_contains($hotUrl, ']'))
                ? rtrim($hotUrl, '/')
                : null;
            $viteDevOrigins = trim(implode(' ', array_unique(array_filter([
                $validHotUrl,
                'http://localhost:5173',
                'http://127.0.0.1:5173',
            ]))));
        }

        $connectSrc = $isLocal ? "'self' ws: wss: http: https:" : "'self' ws: wss:";
        $scriptSrc = trim("'self' 'unsafe-inline' 'unsafe-eval' {$viteDevOrigins}");
        $styleSrc = trim("'self' 'unsafe-inline' https://fonts.googleapis.com {$viteDevOrigins}");
        $fontSrc = trim("'self' data: https://fonts.gstatic.com {$viteDevOrigins}");
        $imgSrc = "'self' data: blob:";

        $csp = [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src {$fontSrc}",
            "img-src {$imgSrc}",
            "connect-src {$connectSrc}",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        $response->headers->set('Content-Security-Policy', implode('; ', $csp));

        // 7. Strict-Transport-Security (HSTS)
        // Hanya diaktifkan ketika request benar-benar menggunakan HTTPS
        if ($request->isSecure() && (bool) env('SECURITY_HSTS_ENABLED', true)) {
            $maxAge = (int) env('SECURITY_HSTS_MAX_AGE', 31536000);
            $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}; includeSubDomains");
        }

        // 8. Hapus header pengenal server/versi (Information Disclosure)
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
            @header_remove('Server');
        }
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // 9. Cegah caching HTML, redirect (3xx), halaman login, dan update Livewire di browser/proxy/LiteSpeed
        // agar pergantian akun (logout -> login role lain) tidak pernah memakai sesi/CSRF/halaman lama.
        $contentType = (string) $response->headers->get('Content-Type', '');
        $isDownload = $response->headers->has('Content-Disposition');
        $isDynamicWebResponse = ! $isDownload && (
            $response->isRedirection()
            || $contentType === ''
            || str_contains($contentType, 'text/html')
            || $request->hasHeader('X-Livewire')
        );

        if ($isDynamicWebResponse) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
            $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
            $response->headers->set('Vary', 'Cookie', false);
        }

        return $response;
    }
}
