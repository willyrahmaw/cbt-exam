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

## 4. Preset Konfigurasi VPS 4 Core / 8 GB RAM (~700 Siswa Serentak)

Untuk VPS **4 vCPU + 8 GB RAM (Nginx + Redis + MySQL)**, fokuskan tuning agar stabil tanpa OOM swap:

1. **PHP-FPM (`/etc/php/8.3/fpm/pool.d/www.conf`)** *(jika belum memakai Octane)*:
   ```ini
   pm = dynamic
   pm.max_children = 75
   pm.start_servers = 20
   pm.min_spare_servers = 15
   pm.max_spare_servers = 35
   pm.max_requests = 1000
   ```
   *(Hindari menyetel `max_children` ke 150+ pada RAM 8 GB karena berisiko memicu OOM killer saat puncak login/submit.)*

2. **MySQL 8 / MariaDB (`/etc/mysql/mysql.conf.d/mysqld.cnf`):**
   ```ini
   innodb_buffer_pool_size = 2G
   innodb_log_file_size = 512M
   innodb_flush_log_at_trx_commit = 2
   max_connections = 300
   ```

3. **Redis (`/etc/redis/redis.conf`):**
   ```ini
   maxmemory 512mb
   maxmemory-policy allkeys-lru
   save ""
   ```

4. **Nginx (`/etc/nginx/nginx.conf` & virtual host CBT):**
   ```nginx
   worker_processes auto;
   events {
       worker_connections 4096;
   }
   # Di blok upstream php-fpm:
   # keepalive 32;
   # Di location ~ \.php$:
   # fastcgi_keep_conn on;
   ```

5. **Operasional Ujian 700 Siswa:**
   - Pastikan login peserta dibuka 5–10 menit sebelum token ujian dibagikan agar proses hashing login dan inisialisasi soal tersebar merata.
   - Jika ingin menjalankan **700 siswa masuk pada detik yang sama dengan CPU sangat ringan**, gunakan **Laravel Octane (FrankenPHP)** untuk Laravel, atau aktifkan backend **Go + React**.
