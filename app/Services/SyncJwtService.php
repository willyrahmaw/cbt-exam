<?php

namespace App\Services;

use Illuminate\Support\Str;

class SyncJwtService
{
    public const DEFAULT_TTL_SECONDS = 900; // 15 menit

    public const SCOPE_READ = 'sync:read';

    /**
     * Terbitkan JWT HS256 standar RFC 7519 tanpa dependency eksternal.
     *
     * @return array{access_token: string, token_type: string, expires_in: int, scope: string, jti: string}
     */
    public function issueToken(string $secret, string $issuer = '', int $ttlSeconds = self::DEFAULT_TTL_SECONDS): array
    {
        $now = time();
        $jti = (string) Str::uuid();

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $issuer !== '' ? $issuer : (string) config('app.url', 'cbtv3'),
            'aud' => 'cbtv3-sync-client',
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttlSeconds,
            'jti' => $jti,
            'scope' => self::SCOPE_READ,
        ];

        $encodedHeader = $this->base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signingInput = $encodedHeader.'.'.$encodedPayload;
        $signature = hash_hmac('sha256', $signingInput, $this->deriveSigningKey($secret), true);
        $encodedSignature = $this->base64UrlEncode($signature);

        return [
            'access_token' => $signingInput.'.'.$encodedSignature,
            'token_type' => 'Bearer',
            'expires_in' => $ttlSeconds,
            'scope' => self::SCOPE_READ,
            'jti' => $jti,
        ];
    }

    /**
     * Verifikasi JWT HS256: algoritma, signature, masa berlaku (nbf/exp), dan scope.
     *
     * @return array<string, mixed>|null Payload jika valid, null jika tidak valid/kedaluwarsa.
     */
    public function verifyToken(string $jwt, string $secret, string $requiredScope = self::SCOPE_READ): ?array
    {
        $parts = explode('.', trim($jwt));
        if (count($parts) !== 3) {
            return null;
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        if ($encodedHeader === '' || $encodedPayload === '' || $encodedSignature === '') {
            return null;
        }

        $headerJson = $this->base64UrlDecode($encodedHeader);
        $payloadJson = $this->base64UrlDecode($encodedPayload);
        $providedSig = $this->base64UrlDecode($encodedSignature);

        if ($headerJson === false || $payloadJson === false || $providedSig === false) {
            return null;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);

        if (! is_array($header) || ! is_array($payload)) {
            return null;
        }

        if (($header['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $expectedSig = hash_hmac('sha256', $encodedHeader.'.'.$encodedPayload, $this->deriveSigningKey($secret), true);
        if (! hash_equals($expectedSig, $providedSig)) {
            return null;
        }

        $now = time();
        if (isset($payload['nbf']) && is_numeric($payload['nbf']) && $now < (int) $payload['nbf']) {
            return null;
        }

        if (! isset($payload['exp']) || ! is_numeric($payload['exp']) || $now >= (int) $payload['exp']) {
            return null;
        }

        if (($payload['aud'] ?? null) !== 'cbtv3-sync-client') {
            return null;
        }

        if ($requiredScope !== '' && ($payload['scope'] ?? null) !== $requiredScope) {
            return null;
        }

        return $payload;
    }

    /**
     * Pisahkan key signing JWT dari secret mentah menggunakan HMAC domain separation.
     */
    protected function deriveSigningKey(string $secret): string
    {
        return hash_hmac('sha256', 'cbtv3-sync-jwt-hs256', $secret, true);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
