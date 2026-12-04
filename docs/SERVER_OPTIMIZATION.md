# Panduan Optimasi Server Produksi (High-Concurrency CBT)

Aplikasi CBT ini sudah mendukung mode **Adaptive Cache** yang otomatis mengikuti konfigurasi `.env`. Di lingkungan lokal Anda dapat memakai `database`, lalu cukup mengganti `.env` saat deploy ke server agar seluruh session, antrean, dan cache paket soal berpindah ke RAM (Redis).

## 1. Konfigurasi `.env` Produksi Disarankan

```env
APP_ENV=production
APP_DEBUG=false
DEBUGBAR_ENABLED=false

# Gunakan MySQL 8 / MariaDB / PostgreSQL di produksi (hindari SQLite)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cbtv2
DB_USERNAME=cbt_user
DB_PASSWORD=kuat_rahasia

# Pindahkan Session, Cache, & Queue ke Redis
SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis

# 'auto' otomatis mengaktifkan shared cache paket soal, CbtSetting, & MataPelajaran saat memakai redis/memcached/octane/file
CBT_SHARED_CACHE=auto

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## 2. Langkah Deploy agar Performa Maksimal

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan storage:link
```

## 3. Tuning Web Server & PHP

1. **Redis + Ekstensi PHP:**
   ```bash
   sudo apt install redis-server php8.3-redis -y
   sudo systemctl enable --now redis-server
   ```
2. **PHP OPcache & JIT (`php.ini`):**
   ```ini
   opcache.enable=1
   opcache.memory_consumption=256
   opcache.interned_strings_buffer=32
   opcache.max_accelerated_files=20000
   opcache.validate_timestamps=0
   ```
3. **Cache Aset Statis Vite & Font KaTeX di Nginx:**
   ```nginx
   location ^~ /build/assets/ {
       expires 1y;
       access_log off;
       add_header Cache-Control "public, max-age=31536000, immutable";
   }
   ```
4. **Opsional Skala Besar (500–2000+ Peserta Serentak):**
   - Pasang **Laravel Octane** (`composer require laravel/octane`, pakai FrankenPHP atau Swoole) agar Laravel tidak *boot* ulang di setiap klik jawaban Livewire.
   - Jalankan worker queue (`php artisan queue:work redis --sleep=1 --tries=3`) memakai Supervisor/systemd.
   - Setiap selesai `db:seed` atau ubah DB manual di server, jalankan `php artisan cache:clear`.
