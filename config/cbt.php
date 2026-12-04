<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode Shared Cache Lintas Request (.env-Driven)
    |--------------------------------------------------------------------------
    |
    | Nilai yang didukung:
    | - 'auto'  : Otomatis aktif jika CACHE_STORE di .env memakai store cepat
    |             lintas request (redis, memcached, octane, file, failover, dynamodb).
    |             Jika masih 'database' atau 'array', hanya memakai array cache
    |             per-request agar DB lokal tidak terbebani tabel cache.
    | - true    : Paksa aktif memakai store default CACHE_STORE.
    | - false   : Nonaktifkan shared cache lintas request (hanya array per-request).
    |
    */
    'shared_cache' => env('CBT_SHARED_CACHE', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Durasi Cache (Menit)
    |--------------------------------------------------------------------------
    */
    'cache_ttl_minutes' => (int) env('CBT_CACHE_TTL_MINUTES', 720),

    'exam_bundle_ttl_minutes' => (int) env('CBT_EXAM_BUNDLE_TTL_MINUTES', 180),

];
