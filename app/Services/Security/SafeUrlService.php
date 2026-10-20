<?php

namespace App\Services\Security;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class SafeUrlService
{
    /**
     * Validasi apakah sebuah URL aman dari serangan SSRF (Server-Side Request Forgery).
     *
     * @return array [bool $isValid, string|null $errorMessage, string|null $resolvedIp]
     */
    public static function validateUrl(
        string $url,
        array $allowedProtocols = ['http', 'https'],
        array $allowedDomains = []
    ): array {
        // 1. Validasi format URL dasar
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return [false, 'Format URL tidak valid.', null];
        }

        $parsed = parse_url($url);
        if (! $parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
            return [false, 'Komponen URL tidak lengkap.', null];
        }

        // 2. Validasi Protokol
        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, $allowedProtocols, true)) {
            return [false, "Protokol {$scheme} tidak diizinkan. Hanya diizinkan: ".implode(', ', $allowedProtocols), null];
        }

        $host = strtolower($parsed['host']);

        // 3. Domain Allowlist (jika dikonfigurasi)
        if (! empty($allowedDomains)) {
            $isDomainAllowed = false;
            foreach ($allowedDomains as $allowed) {
                if ($host === strtolower($allowed) || str_ends_with($host, '.'.strtolower($allowed))) {
                    $isDomainAllowed = true;
                    break;
                }
            }
            if (! $isDomainAllowed) {
                return [false, "Domain {$host} tidak berada dalam daftar domain yang diizinkan.", null];
            }
        }

        // 4. Resolusi DNS & Pengecekan Private / Reserved IP Ranges
        $ips = @dns_get_record($host, DNS_A + DNS_AAAA);
        $resolvedIps = [];

        if (is_array($ips) && ! empty($ips)) {
            foreach ($ips as $record) {
                if (isset($record['ip'])) {
                    $resolvedIps[] = $record['ip'];
                } elseif (isset($record['ipv6'])) {
                    $resolvedIps[] = $record['ipv6'];
                }
            }
        }

        // Jika dns_get_record gagal atau kosong, coba gethostbyname
        if (empty($resolvedIps)) {
            $ip = gethostbyname($host);
            if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP)) {
                $resolvedIps[] = $ip;
            }
        }

        if (empty($resolvedIps)) {
            // Cek apakah host sendiri berupa IP address literal
            if (filter_var($host, FILTER_VALIDATE_IP)) {
                $resolvedIps[] = $host;
            } else {
                return [false, "Gagal menyelesaikan resolusi DNS untuk host {$host}.", null];
            }
        }

        foreach ($resolvedIps as $ip) {
            if (self::isPrivateOrReservedIp($ip)) {
                return [false, "Akses ke alamat IP internal/privat ({$ip}) dilarang demi keamanan server.", $ip];
            }
        }

        return [true, null, $resolvedIps[0] ?? null];
    }

    /**
     * Periksa apakah IP merupakan alamat privat, loopback, link-local, atau multicast.
     */
    public static function isPrivateOrReservedIp(string $ip): bool
    {
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;

        if (! filter_var($ip, FILTER_VALIDATE_IP, $flags)) {
            return true;
        }

        // Khusus link-local cloud metadata (AWS / GCP / Azure 169.254.169.254)
        if (str_starts_with($ip, '169.254.')) {
            return true;
        }

        // Loopback IPv4
        if (str_starts_with($ip, '127.')) {
            return true;
        }

        // IPv6 Loopback dan Unique Local Address
        if ($ip === '::1' || str_starts_with(strtolower($ip), 'fe80:') || str_starts_with(strtolower($ip), 'fc00:') || str_starts_with(strtolower($ip), 'fd')) {
            return true;
        }

        return false;
    }

    /**
     * Dapatkan instance client HTTP yang aman dengan batas timeout dan larangan redirect berlebih.
     */
    public static function getSafeClient(int $timeoutSeconds = 5, int $maxRedirects = 2): PendingRequest
    {
        return Http::timeout($timeoutSeconds)
            ->connectTimeout(3)
            ->withOptions([
                'allow_redirects' => [
                    'max' => $maxRedirects,
                    'strict' => true,
                    'referer' => false,
                    'protocols' => ['http', 'https'],
                ],
            ]);
    }
}
