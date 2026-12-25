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

    /*
    |--------------------------------------------------------------------------
    | Fitur Backup & Restore Database Admin
    |--------------------------------------------------------------------------
    |
    | Default nonaktif (mode demo). Set BACKUP_ENABLED=true di .env untuk
    | mengaktifkan tombol buat backup, download, restore, dan hapus.
    |
    */
    'backup_enabled' => (bool) env('BACKUP_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Mode Demo (Sembunyikan Info Sensitif Server)
    |--------------------------------------------------------------------------
    |
    | Jika APP_DEMO=true (atau DEMO_MODE=true), halaman Pantau Server akan
    | menyembunyikan nama DB, daftar tabel, isi laravel.log, dan memblokir
    | tindakan maintenance (clear cache, optimize, flush jobs, clear log).
    |
    */
    'demo_mode' => (bool) env('APP_DEMO', env('DEMO_MODE', false)),

];
