<?php

namespace App\Models;

use App\Support\AdaptiveCache;
use Illuminate\Database\Eloquent\Model;

class CbtSetting extends Model
{
    public const CACHE_KEY = 'cbt_settings.all';

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function flushCache(): void
    {
        AdaptiveCache::forget(self::CACHE_KEY);
    }

    /**
     * Ambil seluruh pengaturan sekaligus (in-memory array + opsional shared cache sesuai .env CACHE_STORE)
     * untuk menghilangkan duplicate query tanpa risiko cache basi saat migrate/seed lokal.
     *
     * @return array<string, array{value: mixed, type: string|null}>
     */
    public static function allCached(): array
    {
        $ttlMinutes = max(5, (int) config('cbt.cache_ttl_minutes', 720));

        return AdaptiveCache::remember(self::CACHE_KEY, now()->addMinutes($ttlMinutes), function () {
            $map = [];
            foreach (static::query()->get(['key', 'value', 'type']) as $row) {
                $map[$row->key] = [
                    'value' => $row->value,
                    'type' => $row->type,
                ];
            }

            return $map;
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $all = static::allCached();
        } catch (\Throwable $e) {
            return $default;
        }

        if (! isset($all[$key])) {
            return $default;
        }

        $setting = $all[$key];

        return match ($setting['type']) {
            'boolean' => filter_var($setting['value'], FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $setting['value'],
            default => $setting['value'],
        };
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'group' => $group,
                'type' => $type,
            ]
        );

        static::flushCache();
    }
}
