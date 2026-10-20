<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuditSuspiciousRequests
{
    /**
     * Daftar URI yang sering digunakan oleh bot scanner otomatis untuk mencari celah.
     */
    protected array $scannerProbes = [
        '.env',
        'wp-login.php',
        'wp-admin',
        'phpmyadmin',
        'pma',
        '.git/HEAD',
        '.git/config',
        'phpinfo.php',
        'shell.php',
        'eval-stdin.php',
        'cgi-bin',
    ];

    /**
     * Handle an incoming request and audit/detect suspicious patterns.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawUri = (string) $request->getRequestUri();
        $lowercaseUri = strtolower($rawUri);

        // 1. Deteksi Scanner / Probe URI Umum
        foreach ($this->scannerProbes as $probe) {
            if (str_contains($lowercaseUri, strtolower($probe))) {
                $this->logSecurityEvent('SUSPICIOUS_PROBE_DETECTED', $request, [
                    'probe_matched' => $probe,
                    'uri' => $rawUri,
                ]);

                // Berikan respons 404 tanpa detail internal
                abort(404);
            }
        }

        // 2. Deteksi Path Traversal atau Null Byte Injection pada URI / Query String
        if (
            str_contains($rawUri, '..') ||
            str_contains($rawUri, '%2e%2e') ||
            str_contains($rawUri, "\0") ||
            str_contains($rawUri, '%00')
        ) {
            $this->logSecurityEvent('PATH_TRAVERSAL_OR_NULL_BYTE', $request, [
                'uri' => $rawUri,
            ]);

            return response('Bad Request', 400);
        }

        return $next($request);
    }

    /**
     * Catat kejadian keamanan ke log terstruktur dengan redaksi data sensitif.
     */
    protected function logSecurityEvent(string $type, Request $request, array $details = []): void
    {
        $logPayload = [
            'event' => $type,
            'timestamp' => now()->toIso8601String(),
            'ip' => $request->ip(),
            'method' => $request->method(),
            'path' => $request->path(),
            'user_id' => $request->user()?->id,
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'details' => $details,
        ];

        try {
            Log::channel('security')->warning("[SECURITY_ALERT] {$type}", $logPayload);
        } catch (\Throwable $e) {
            Log::warning("[SECURITY_ALERT] {$type}", $logPayload);
        }
    }
}
