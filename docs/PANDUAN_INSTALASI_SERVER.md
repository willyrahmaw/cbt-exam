# PANDUAN LENGKAP INSTALASI & INFRASTRUKTUR SERVER CBT

> **Target Pengguna:** Teknisi IT Sekolah, Proktor Ujian, Network Administrator  
> **Lingkup Lingkungan:** Server Lokal Sekolah (LAN Offline / Semi-Online) & Cloud VPS (Online)  
> **Kapasitas Target:** Skalabilitas hingga 500 Peserta Didik Serentak (*Concurrent Users*)

---

## DAFTAR ISI

1. [Topologi Jaringan & Kebutuhan Fisik Server](#1-topologi-jaringan--kebutuhan-fisik-server)
2. [Kalkulasi Resource untuk 500 Siswa Serentak](#2-kalkulasi-resource-untuk-500-siswa-serentak)
3. [Instalasi di Server Lokal Linux (Ubuntu Server / Debian) - Direkomendasikan](#3-instalasi-di-server-lokal-linux-ubuntu-server--debian---direkomendasikan)
4. [Instalasi di Server Lokal Windows (Laragon Full) - Alternatif Praktis](#4-instalasi-di-server-lokal-windows-laragon-full---alternatif-praktis)
5. [Instalasi di Cloud VPS (DigitalOcean / IDCloudHost / AWS)](#5-instalasi-di-cloud-vps-digitalocean--idcloudhost--aws)
6. [Konfigurasi Firewall & Pengaturan Jaringan LAN](#6-konfigurasi-firewall--pengaturan-jaringan-lan)
7. [Tuning Performa Produksi (PHP-FPM, OPcache, MySQL, Nginx)](#7-tuning-performa-produksi-php-fpm-opcache-mysql-nginx)
8. [Prosedur Backup & Disaster Recovery Harian](#8-prosedur-backup--disaster-recovery-harian)
9. [Troubleshooting Kendala Infrastruktur (FAQ)](#9-troubleshooting-kendala-infrastruktur-faq)

---

## 1. Topologi Jaringan & Kebutuhan Fisik Server

Untuk pelaksanaan ujian di laboratorium komputer atau menggunakan gadget siswa (BYOD - *Bring Your Own Device*) via Wi-Fi sekolah:

```
                      [ MODEM INTERNET ] (Opsional / Tidak Wajib)
                              │
                    [ ROUTER UTAMA / MIKROTIK ]
                     (DHCP Server LAN Sekolah)
                              │
                 ┌────────────┴────────────┐
                 │                         │
         [ SWITCH GIGABIT ]        [ ACCESS POINT WI-FI ]
         (Kabel LAN Lab Komputer)   (5 GHz / Wi-Fi 6 untuk HP Siswa)
                 │                         │
      ┌──────────┴──────────┐              │
      │                     │              │
[ PC SERVER CBT ]   [ PC KLIEN SISWA ]     [ SMARTPHONE / LAPTOP SISWA ]
(IP Statis:         (192.168.1.10 - 50)    (192.168.1.100 - 250)
192.168.1.200)
```

### Spesifikasi Fisik Hardware Rekomendasi:
- **Processor**: Intel Core i5/i7 Generasi 10+ atau AMD Ryzen 5/7 (minimal 6 Core / 12 Thread).
- **RAM**: Minimal 16 GB DDR4/DDR5 (32 GB disarankan untuk 500 klien aktif).
- **Storage**: SSD NVMe M.2 256 GB+ (Kecepatan Read/Write tinggi sangat krusial saat 500 autosave terjadi).
- **Network Interface Card (NIC)**: Gigabit Ethernet (10/100/1000 Mbps).
- **Kabel Jaringan**: Kabel UTP CAT5e atau CAT6 berkualitas dengan konektor RJ45 standar.
- **Uninterruptible Power Supply (UPS)**: Wajib dipasang pada PC Server dan Switch utama untuk mencegah server mati mendadak saat listrik padam.

---

## 2. Kalkulasi Resource untuk 500 Siswa Serentak

Sistem CBT berbasis Laravel 13 + Livewire memiliki karakteristik beban:
- **Spike Awal (Menit 0-5)**: Seluruh 500 siswa login dan membuka halaman ujian secara bersamaan (80–120 Request/Detik).
- **Pengerjaan Soal**: Siswa klik opsi / submit autosave rata-rata tiap 20-30 detik (15–25 Request/Detik stabil).
- **Timer & Anti-cheat**: Berjalan di browser klien (*Alpine.js & AntiCheat.js*), sehingga tidak membanjiri server dengan polling tiap detik.

| Komponen | Alokasi Resource | Keterangan Teknis |
| :--- | :--- | :--- |
| **CPU Server** | 4 – 8 vCPU Dedicated | Menangani pemrosesan worker PHP-FPM serentak |
| **RAM PHP-FPM** | 4 – 6 GB | Menampung 80–100 active worker child process (~45 MB/process) |
| **RAM MySQL** | 3 – 4 GB | Buffer pool database untuk menampung tabel `exam_answers` & `exam_attempts` |
| **RAM Redis** | 1 GB | Menyimpan session token & cache tanpa membebani disk |
| **Bandwidth LAN** | Minimal Gigabit (1000 Mbps) | Mencegah antrean paket data pada switch |

---

## 3. Instalasi di Server Lokal Linux (Ubuntu Server / Debian) - Direkomendasikan

Metode ini memberikan performa tercepat, paling stabil, dan konsumsi memori terhemat.

### Langkah 3.1: Persiapan Sistem Operasi & Repositori
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mariadb-server curl git unzip redis-server software-properties-common

# Tambahkan repositori resmi PHP
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# Instalasi PHP 8.3 & Ekstensi Lengkap
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-curl php8.3-gd \
                    php8.3-mbstring php8.3-xml php8.3-zip php8.3-bcmath php8.3-intl \
                    php8.3-redis php8.3-opcache
```

### Langkah 3.2: Instalasi Node.js & Composer
```bash
# Node.js LTS v20
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# Composer
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
```

### Langkah 3.3: Konfigurasi Database MariaDB / MySQL
```bash
sudo mysql -u root
```
Eksekusi perintah SQL berikut:
```sql
CREATE DATABASE cbt_exam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cbtuser'@'localhost' IDENTIFIED BY 'PasswordRahasiaCBT2026!';
GRANT ALL PRIVILEGES ON cbt_exam.* TO 'cbtuser'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Langkah 3.4: Deploy Kode Sumber & Build Aset
```bash
cd /var/www
sudo git clone git@github.com:willyrahmaw/cbt-exam.git cbt
cd cbt

# Konfigurasi Hak Akses Direktori
sudo chown -R www-data:www-data /var/www/cbt
sudo chmod -R 775 /var/www/cbt/storage /var/www/cbt/bootstrap/cache

# Instal Dependensi PHP & Kompilasi Aset
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo npm install
sudo npm run build

# Siapkan Konfigurasi Lingkungan
sudo cp .env.example .env
sudo php artisan key:generate
```

Ubah berkas `.env` (`sudo nano .env`):
```ini
APP_NAME="CBT Exam Sekolah"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=http://192.168.1.200

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cbt_exam
DB_USERNAME=cbtuser
DB_PASSWORD=PasswordRahasiaCBT2026!

SESSION_DRIVER=redis
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

Migrasikan database dan buat tautan storage publik:
```bash
sudo php artisan migrate --seed
sudo php artisan storage:link
```

### Langkah 3.5: Konfigurasi Web Server Nginx
Buat berkas konfigurasi situs `/etc/nginx/sites-available/cbt`:
```bash
sudo nano /etc/nginx/sites-available/cbt
```
Salin konfigurasi berikut:
```nginx
server {
    listen 80;
    server_name 192.168.1.200;
    root /var/www/cbt/public;

    index index.php index.html;

    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 300;
    }

    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff|woff2|ttf|svg)$ {
        expires 7d;
        add_header Cache-Control "public, no-transform";
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Aktifkan dan restart layanan Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/cbt /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl restart nginx php8.3-fpm redis-server
```

---

## 4. Instalasi di Server Lokal Windows (Laragon Full) - Alternatif Praktis

Cocok jika laboratorium sekolah menggunakan komputer server bersistem operasi Windows 10/11 atau Windows Server.

1. **Unduh & Pasang**:
   - Unduh **Laragon Full** (64-bit) dari `https://laragon.org/download/`.
   - Pasang **Node.js LTS (v20+)** dari `https://nodejs.org/`.
2. **Klon Repositori ke Direktori Laragon**:
   - Buka folder `C:\laragon\www\`.
   - Buka terminal / PowerShell dan clone repositori:
     ```powershell
     cd C:\laragon\www
     git clone git@github.com:willyrahmaw/cbt-exam.git cbt
     cd cbt
     ```
3. **Instal Dependensi & Kompilasi Aset**:
   ```powershell
   composer install
   npm install
   npm run build
   ```
4. **Konfigurasi Database & .env**:
   - Di Laragon, klik tombol **Start All** (Apache & MySQL aktif).
   - Klik tombol **Database** (HeidiSQL) > buat database baru bernama `cbt_exam`.
   - Salin file `.env`:
     ```powershell
     copy .env.example .env
     php artisan key:generate
     ```
   - Sesuaikan konfigurasi database dan IP lokal server Anda:
     ```ini
     APP_ENV=production
     APP_DEBUG=false
     APP_URL=http://192.168.1.200:8000

     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=cbt_exam
     DB_USERNAME=root
     DB_PASSWORD=
     ```
5. **Migrasi Database & Storage**:
   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```
6. **Menjalankan Server ke Jaringan LAN**:
   Buka PowerShell sebagai Administrator lalu jalankan:
   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   *(Perintah `--host=0.0.0.0` memastikan server membuka pintu koneksi ke seluruh perangkat yang terhubung dalam satu jaringan LAN sekolah).*

---

## 5. Instalasi di Cloud VPS (DigitalOcean / IDCloudHost / AWS)

Untuk sekolah yang ingin menyelenggarakan ujian secara daring dari rumah atau antar cabang sekolah:

1. **Sewa VPS**:
   - Pilih OS **Ubuntu 22.04 LTS** atau **24.04 LTS**.
   - Paket: Minimal 4 vCPU / 8 GB RAM (misal: IDCloudHost Cloud VPS, DigitalOcean Basic 8GB Droplet, atau Linode 8GB).
2. **Pasang Domain & SSL (HTTPS)**:
   - Hubungkan Domain/Subdomain sekolah (misal: `cbt.sman1sekolah.sch.id`) ke IP Publik VPS via DNS A Record.
   - Pasang sertifikat SSL gratis via Let's Encrypt Certbot:
     ```bash
     sudo apt install certbot python3-certbot-nginx -y
     sudo certbot --nginx -d cbt.sman1sekolah.sch.id
     ```
3. **Konfigurasi .env**:
   - Set `APP_URL=https://cbt.sman1sekolah.sch.id`.

---

## 6. Konfigurasi Firewall & Pengaturan Jaringan LAN

### A. Windows Defender Firewall (Jika menggunakan Server Windows)
1. Buka *Windows Defender Firewall with Advanced Security*.
2. Klik menu **Inbound Rules** > pilih **New Rule...**.
3. Pilih opsi **Port** > klik Next.
4. Pilih **TCP** dan masukkan port: `80, 8000, 3306` > klik Next.
5. Pilih **Allow the connection** > centang *Domain*, *Private*, dan *Public* > Beri nama `CBT Server Access` > klik Finish.

### B. Linux UFW Firewall (Jika menggunakan Server Linux)
```bash
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 8000/tcp
sudo ufw reload
```

---

## 7. Tuning Performa Produksi (PHP-FPM, OPcache, MySQL, Nginx)

Langkah-langkah berikut menjamin server tidak mengalami *timeout* atau *lag* saat ratusan peserta mengklik jawaban bersamaan:

### A. Aktifkan PHP OPcache
Edit berkas `/etc/php/8.3/fpm/conf.d/10-opcache.ini` atau `php.ini`:
```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.save_comments=1
```

### B. Konfigurasi PHP-FPM Pool (`/etc/php/8.3/fpm/pool.d/www.conf`)
```ini
pm = dynamic
pm.max_children = 100
pm.start_servers = 25
pm.min_spare_servers = 15
pm.max_spare_servers = 35
pm.max_requests = 1000
```

### C. Konfigurasi MySQL Buffer Pool (`/etc/mysql/my.cnf` atau `mariadb.conf.d/50-server.cnf`)
```ini
[mysqld]
max_connections = 250
innodb_buffer_pool_size = 3G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
innodb_file_per_table = 1
```

### D. Optimasi Cache Laravel (Wajib Dijalankan di Root Folder CBT)
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 8. Prosedur Backup & Disaster Recovery Harian

Selalu lakukan pencadangan data sebelum dan sesudah sesi ujian berlangsung untuk mengamankan nilai dan rekaman jawaban siswa.

### Skrip Backup Otomatis Database (Linux):
Buat skrip `backup-cbt.sh`:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/cbt"
TANGGAL=$(date +%Y-%m-%d_%H-%M-%S)
mkdir -p $BACKUP_DIR

# Dump Database
mysqldump -u cbtuser -pPasswordRahasiaCBT2026! cbt_exam | gzip > $BACKUP_DIR/db_cbt_$TANGGAL.sql.gz

# Hapus backup yang lebih lama dari 7 hari
find $BACKUP_DIR -type f -name "*.sql.gz" -mtime +7 -delete

echo "Backup berhasil disimpan di $BACKUP_DIR/db_cbt_$TANGGAL.sql.gz"
```
Jalankan izin eksekusi: `chmod +x backup-cbt.sh`.

### Prosedur Restore Database (Jika Terjadi Kerusakan):
```bash
gunzip < /var/backups/cbt/db_cbt_2026-10-21.sql.gz | mysql -u cbtuser -pPasswordRahasiaCBT2026! cbt_exam
```

---

## 9. Troubleshooting Kendala Infrastruktur (FAQ)

| Gejala Masalah | Penyebab Utama | Solusi Penanganan Cepat |
| :--- | :--- | :--- |
| **PC Klien: `ERR_CONNECTION_TIMED_OUT`** | Firewall server masih memblokir port, atau IP salah | Cek `ping 192.168.1.200` dari klien. Buka port 80/8000 di Firewall server. |
| **Gambar Soal & Foto Pengguna Hilang (Icon Rusak)** | Belum menjalankan storage link | Jalankan perintah `php artisan storage:link`. Cek nilai `APP_URL` di file `.env`. |
| **Error `500 Server Error` saat Submit Jawaban** | Izin tulis folder storage ditolak | Jalankan `chmod -R 775 storage bootstrap/cache` dan `chown -R www-data:www-data storage`. |
| **Loading Halaman Ujian Terasa Lambat** | OPcache belum aktif atau masih mode debug | Set `APP_DEBUG=false` di `.env` dan jalankan `php artisan config:cache` & `php artisan route:cache`. |
| **Jam Ujian di Klien Berbeda dengan Server** | Pengaturan Timezone belum sesuai | Buka menu *Pengaturan CBT* via akun Administrator, pilih zona waktu sekolah (**WIB / WITA / WIT**), lalu simpan. |
