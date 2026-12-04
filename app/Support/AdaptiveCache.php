<?php

namespace App\Support;

use Closure;
use DateInterval;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Two-tier cache helper yang otomatis menyesuaikan driver CACHE_STORE di .env.
 *
 * Lapisan 1: Selalu memoize di `array` store (in-memory per request).
 * Lapisan 2: Aktif otomatis ke CACHE_STORE default apabila memakai store cepat
 *            lintas request (redis, memcached, octane, file, failover, dynamodb),
 *            dengan fallback aman agar gangguan cache store tidak menjatuhkan ujian.
 */
class AdaptiveCache
{
    /**
     * Store yang layak dipakai sebagai shared cache lintas request pada mode 'auto'.
     *
     * @var array<int, string>
     */
    private const AUTO_SHARED_STORES = [
        'redis',
        'memcached',
        'octane',
        'file',
        'failover',
        'dynamodb',
    ];

    public static function isSharedCacheEnabled(): bool
    {
        $setting = config('cbt.shared_cache', 'auto');

        if (is_bool($setting)) {
            return $setting;
        }

        $normalized = strtolower(trim((string) $setting));
        if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        $defaultStore = strtolower((string) config('cache.default', 'database'));

        return in_array($defaultStore, self::AUTO_SHARED_STORES, true);
    }

    public static function remember(string $key, DateTimeInterface|DateInterval|int $ttl, Closure $callback): mixed
    {
        return Cache::store('array')->rememberForever($key, function () use ($key, $ttl, $callback) {
            if (! static::isSharedCacheEnabled()) {
                return $callback();
            }

            try {
                return Cache::remember($key, $ttl, $callback);
            } catch (\Throwable) {
                return $callback();
            }
        });
    }

    public static function forget(string $key): void
    {
        Cache::store('array')->forget($key);

        if (! static::isSharedCacheEnabled()) {
            return;
        }

        try {
            Cache::forget($key);
        } catch (\Throwable) {
            // Jangan gagalkan operasi simpan admin/guru jika cache server sedang restart
        }
    }
}
