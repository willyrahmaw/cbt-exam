# Dokumentasi Instalasi Aplikasi CBTv3

Panduan ini disusun untuk tim teknis **Dinas Pendidikan**, **Server Hosting Mandiri**, maupun instalasi **Debian VHDX (Hyper-V / LAN)**.

---

## 1. Spesifikasi & Kebutuhan Sistem

| Komponen | Minimum | Rekomendasi (665+ Siswa Serentak) |
|---|---|---|
| **OS** | Debian 12/13 atau Ubuntu 24.04 LTS | Debian 12/13 atau Ubuntu 24.04 LTS |
| **CPU & RAM** | 4 vCPU, 4 GB RAM | 8 vCPU, 16 GB RAM |
| **Storage** | 25 GB SSD | 40–60 GB NVMe SSD |
| **Web Server** | Nginx | Nginx (`worker_connections 4096`) |
| **PHP** | **PHP >= 8.4.1** | PHP 8.4 / 8.5 + PHP-FPM + OPcache |
| **Database** | MariaDB 10.6+ / MySQL 8+ (`utf8mb4`) | MariaDB / MySQL (`innodb_flush_log_at_trx_commit = 2`) |
| **Cache & Session** | **Redis Server** (`phpredis`) | Redis Server (`maxmemory-policy allkeys-lru`) |

> **Penting:** Dependensi di `composer.lock` (termasuk Symfony `8.2.2`, Laravel `13.50.0`, Livewire `4.4.14`) membutuhkan **PHP >= 8.4.1**. Jika sistem bawaan masih PHP 8.2/8.3, gunakan repositori Sury (Debian) atau Ondrej PPA (Ubuntu).

### Ekstensi PHP Wajib
`fpm`, `cli`, `mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `bcmath`, `opcache`, `redis`.

---

## 2. Opsi A — Instalasi di Server VPS / Dinas Pendidikan (Manual)

### Langkah 1: Pasang Paket Dasar, PHP 8.4+, MariaDB, Redis, & Nginx
Contoh untuk **Debian 12/13** (via repositori Sury jika PHP bawaan `< 8.4.1`):
```bash
sudo apt update && sudo apt install -y \
  nginx mariadb-server redis-server curl unzip acl git ca-certificates lsb-release gnupg2

# Tambahkan repo Sury PHP 8.4 (jika PHP bawaan < 8.4.1)
sudo mkdir -p /etc/apt/keyrings
curl -fsSL https://packages.sury.org/php/apt.gpg | sudo tee /etc/apt/keyrings/sury-php.gpg > /dev/null
echo "deb [signed-by=/etc/apt/keyrings/sury-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" | \
  sudo tee /etc/apt/sources.list.d/sury-php.list
sudo apt update

sudo apt install -y \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath \
  php8.4-opcache php8.4-redis
```

*(Untuk **Ubuntu 24.04 LTS**, gunakan `sudo add-apt-repository ppa:ondrej/php && sudo apt update` lalu pasang paket `php8.4-*` yang sama.)*

### Langkah 2: Siapkan Database MariaDB / MySQL
```bash
sudo mysql -e "CREATE DATABASE cbtv3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'cbt'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';"
sudo mysql -e "GRANT ALL PRIVILEGES ON cbtv3.* TO 'cbt'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

### Langkah 3: Letakkan Kode Aplikasi
```bash
sudo mkdir -p /var/www/cbt
# Salin / ekstrak source code (atau git clone branch inertia) ke /var/www/cbt
cd /var/www/cbt
```

Jika `vendor/` dan `public/build/` belum disertakan di dalam arsip:
```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### Langkah 4: Konfigurasi `.env` Produksi
```bash
cp .env.vhd.example .env
# Edit .env sesuai domain, database, dan Redis server
nano .env
```

Pastikan variabel berikut sudah benar:

| Variabel | Nilai Produksi | Keterangan |
|---|---|---|
| `APP_ENV` | `production` | Mode produksi |
| `APP_DEBUG` | `false` | Wajib `false` agar error tidak membocorkan detail server |
| `APP_URL` | `https://domain-sekolah-atau-dinas` | Sesuaikan domain HTTPS/HTTP |
| `APP_DEMO` | `false` | Menonaktifkan mode demo & mengaktifkan info produksi penuh |
| `BACKUP_ENABLED` | `true` | Mengaktifkan menu Backup & Restore DB Admin |
| `LOAD_TEST_ENABLED` | `false` | Wajib `false` di server produksi |
| `CACHE_STORE` | `redis` | Direkomendasikan untuk 665+ siswa serentak |
| `SESSION_DRIVER` | `redis` | Direkomendasikan untuk mencegah antrean session file |
| `REDIS_CLIENT` | `phpredis` | Driver PHP native paling cepat |
| `REDIS_HOST` / `REDIS_PORT` | `127.0.0.1` / `6379` | Alamat Redis server |
| `CBT_SHARED_CACHE` | `auto` | Otomatis aktif ketika `CACHE_STORE=redis` |
| `SYNC_API_TOKEN` | *(kosong atau token)* | Fallback API Key jika belum diisi dari panel Admin |
| `SYNC_ALLOWED_IPS` | *(opsional, pisah koma)* | Contoh: IP publik server Hosting Mandiri |

### Langkah 5: Generate Key, Permission, Migrasi, & Seeder Admin
```bash
cd /var/www/cbt

php artisan key:generate --force
mkdir -p storage/app/backups storage/app/public
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
sudo chmod 640 .env
sudo chgrp www-data .env

sudo -u www-data php artisan storage:link
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan db:seed --class=AdminOnlySeeder --force
sudo -u www-data php artisan optimize
```

> **Catatan:** Gunakan `--class=AdminOnlySeeder` agar database bersih (hanya 1 akun Admin tanpa data demo).

### Langkah 6: Konfigurasi Nginx
Buat file `/etc/nginx/sites-available/cbt`:
```nginx
server {
    listen 80;
    server_name domain-anda.go.id;
    root /var/www/cbt/public;
    index index.php;

    charset utf-8;
    client_max_body_size 64M;

    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 5;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml font/woff2;

    location ^~ /build/assets/ {
        expires 1y;
        access_log off;
        add_header Cache-Control "public, max-age=31536000, immutable";
        try_files $uri =404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi & reload Nginx:
```bash
sudo ln -sf /etc/nginx/sites-available/cbt /etc/nginx/sites-enabled/cbt
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl enable --now redis-server php8.4-fpm mariadb nginx
sudo systemctl reload nginx
```

### Langkah 7: Tuning Redis & Database (Untuk 665+ Siswa Serentak)
Tambahkan di akhir `/etc/redis/redis.conf`:
```ini
maxmemory 512mb
maxmemory-policy allkeys-lru
save ""
appendonly no
tcp-backlog 2048
```
*(Sesuaikan `maxmemory`: `256mb` untuk RAM 4 GB, `512mb` untuk RAM 8 GB, `1024mb` untuk RAM 16 GB+.)*

Tambahkan di `/etc/mysql/mariadb.conf.d/99-cbt-tuning.cnf`:
```ini
[mysqld]
max_connections = 300
innodb_buffer_pool_size = 2G
innodb_flush_log_at_trx_commit = 2
thread_cache_size = 100
table_open_cache = 2000
```
*(Sesuaikan `innodb_buffer_pool_size`: `768M` untuk RAM 4 GB, `2G` untuk RAM 8 GB, `4G` untuk RAM 16 GB+.)*

Lalu restart layanan:
```bash
sudo systemctl restart redis-server mariadb php8.4-fpm
```

### Langkah 8: HTTPS (SSL) & Keamanan Proxy
- Aktifkan SSL/TLS (Let's Encrypt Certbot atau reverse proxy Dinas/Cloudflare).
- Jika memakai reverse proxy di depan server origin, batasi firewall server origin agar hanya menerima koneksi dari IP reverse proxy/Cloudflare tepercaya (karena aplikasi menggunakan `trustProxies(at: '*')` untuk membaca IP asli klien pada `AuditLog` dan `SYNC_ALLOWED_IPS`).

---

## 3. Opsi B — Instalasi Otomatis di Debian VHDX (Hyper-V / LAN)

Jika menggunakan image `.vhdx` lokal untuk jaringan LAN sekolah:

1. **Siapkan bundle saat masih online** (di PC pengembang):
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```
2. **Salin project ke `/var/www/cbt`** di dalam VM Debian 12/13 (spesifikasi rekomendasi: **8 vCPU / 16 GB RAM**, minimal **4 vCPU / 4 GB RAM**).
3. **Jalankan skrip instalasi otomatis:**
   ```bash
   sudo bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh
   ```
   Skrip ini otomatis memasang & mengonfigurasi:
   - **PHP 8.4** (otomatis via repo Sury jika `< 8.4.1`) + `php8.4-redis` + OPcache/JIT.
   - **Redis Server** (`CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `save ""`, `allkeys-lru`).
   - **MariaDB** (`cbtv3`, tuning sesuai RAM: 4 GB / 8 GB / 16 GB+).
   - **Nginx** (`worker_connections 4096`, `multi_accept on`, gzip, cache immutable).
   - **Auto-sync IP LAN** (`cbt-auto-ip.service` / `cbt-sync-ip.sh`).
   - **Database awal**: migrasi + `AdminOnlySeeder` (default tanpa data demo).
   - **Opsi tambahan**: `USE_REDIS=false` (tanpa Redis), `SEED_DEMO=true` (dengan data demo).
4. **Konfigurasi Dual-NIC (jika 2 Ethernet):**
   Edit `/var/www/cbt/.env`:
   ```env
   CBT_LAN_INTERFACE=eth0
   CBT_LOCK_APP_URL=true   # opsional jika IP LAN sudah statis
   ```
   Lalu segarkan cache:
   ```bash
   sudo -u www-data php /var/www/cbt/artisan config:cache
   ```
5. **Finalisasi file `.vhdx`:** matikan VM (`sudo shutdown -h now`), lalu lakukan **Compact** pada file `.vhdx` melalui Hyper-V Manager (**Edit Disk → Compact**).

---

## 4. Login Pertama & Keamanan Awal

- **Akun Admin default (`AdminOnlySeeder`):**
  - Email / Username: `admin@cbt.com`
  - Password: `password`
- **Tindakan wajib setelah login pertama:**
  1. Segera ganti password akun Admin melalui menu **Profil → Ganti Kata Sandi**.
  2. Pastikan `APP_DEBUG=false`, `APP_DEMO=false`, dan `LOAD_TEST_ENABLED=false` pada `.env`.
  3. Pastikan status audit dependensi bersih: `composer audit` menghasilkan `No security vulnerability advisories found.`

---

## 5. Aktivasi API Sinkronisasi Nilai (Dinas ↔ Hosting Mandiri)

Aplikasi mendukung penarikan nilai **read-only** antar server menggunakan **JWT HS256 (masa berlaku 15 menit)**:

| Method | Endpoint | Fungsi |
|---|---|---|
| `POST` | `/api/v1/sync/token` | Tukar API Key menjadi Bearer JWT (15 menit, `scope: sync:read`) |
| `GET` | `/api/v1/sync/ping` | Uji koneksi & identitas sekolah sumber |
| `GET` | `/api/v1/sync/rekap` | Tarik rekap nilai ujian CBT |
| `GET` | `/api/v1/sync/gradebooks` | Tarik data Buku Nilai |
| `GET` | `/api/v1/sync/pemilos` | Tarik rekap agregat anonim Pemilos |

**Langkah aktivasi:**
1. **Di Server Dinas (Sumber):** buka **Admin → Master Data → Sinkron Nilai → Generate API Key → Simpan Token** *(opsional: isi IP Allowlist dengan IP publik Hosting Mandiri)*.
2. **Di Server Hosting Mandiri (Penerima):** buka menu **Sinkron Nilai**, masukkan **URL Server Dinas** + **API Key**, lalu klik **Uji Koneksi** dan tarik data sesuai kebutuhan. *(Ulangan Harian & Nilai Praktik guru dilindungi secara default agar tidak tertimpa.)*

---

## 6. Verifikasi Pasca-Instalasi & Troubleshooting

### Cek Cepat Kesehatan Server
```bash
php -v                                   # Pastikan >= 8.4.1
php -m | grep -i redis                   # Pastikan ekstensi phpredis aktif
redis-cli ping                           # Harus mengembalikan: PONG
systemctl is-active nginx mariadb redis-server php8.4-fpm
```

### Bersihkan & Rebuild Cache Laravel (Setelah Ubah `.env`)
```bash
cd /var/www/cbt
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan optimize
```

### Masalah Umum
| Gejala | Penyebab & Solusi |
|---|---|
| `Unable to locate file in Vite manifest` | Jalankan `npm ci && npm run build` lalu `php artisan optimize:clear`. |
| `Composer detected issues in your platform` | Versi PHP `< 8.4.1`; pasang PHP 8.4 dan sesuaikan `fastcgi_pass` Nginx. |
| `Permission denied` pada `storage/` atau `bootstrap/cache/` | Jalankan `sudo chown -R www-data:www-data storage bootstrap/cache && sudo chmod -R 775 storage bootstrap/cache`. |
| `502 Bad Gateway` saat ujian ramai | Pastikan `redis-server` aktif, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, dan `pm.max_children` sesuai RAM. |
| Endpoint `/api/v1/sync/*` mengembalikan `403` | Periksa token di menu **Sinkron Nilai** sudah disimpan dan IP server pemanggil masuk `SYNC_ALLOWED_IPS` (jika diisi). |
