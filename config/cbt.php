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
    | Terpisah dari BACKUP_ENABLED. Set APP_DEMO=true di .env untuk
    | menyembunyikan nama DB, versi server, top 6 tabel, isi laravel.log,
    | dan memblokir tindakan maintenance pada halaman Pantau Server.
    |
    */
    'demo_mode' => (bool) env('APP_DEMO', env('DEMO_MODE', false)),

    /*
    |--------------------------------------------------------------------------
    | Token API Sinkronisasi Nilai Antar Server (Read-Only)
    |--------------------------------------------------------------------------
    |
    | Fallback dari CbtSetting 'sync_api_token'. Jika keduanya kosong,
    | endpoint /api/sync/* otomatis nonaktif (HTTP 403).
    |
    */
    'sync_api_token' => (string) env('SYNC_API_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Daftar IP yang Diizinkan Mengakses API Sinkronisasi (Opsional)
    |--------------------------------------------------------------------------
    |
    | Pisahkan dengan koma, mis: "103.10.20.30,103.10.20.31". Kosong = semua IP.
    |
    */
    'sync_allowed_ips' => (string) env('SYNC_ALLOWED_IPS', ''),

    /*
    |--------------------------------------------------------------------------
    | Aktifkan Endpoint Uji Beban (/api/load-test/*)
    |--------------------------------------------------------------------------
    |
    | Default nonaktif demi keamanan. Hanya aktif bila diset true di lokal/staging.
    |
    */
    'load_test_enabled' => (bool) env('LOAD_TEST_ENABLED', false),

];
