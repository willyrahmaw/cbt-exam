# PANDUAN LENGKAP INSTALASI & PERSYARATAN SISTEM CBT
## Computer Based Test (Laravel 13 + Livewire + Tailwind CSS)

> **Dokumen Resmi Panduan Teknis Instalasi & Deployment Sistem CBT**  
> Dibuat untuk: Administrator Server, Teknisi Laboratorium Komputer, Proktor Sekolah, dan Web Developer.

---

## DAFTAR ISI

1. [Persyaratan Sistem (System Requirements)](#1-persyaratan-sistem-system-requirements)
   - [A. Kebutuhan Perangkat Keras (Hardware)](#a-kebutuhan-perangkat-keras-hardware)
   - [B. Kebutuhan Perangkat Lunak (Software)](#b-kebutuhan-perangkat-lunak-software)
   - [C. Daftar Ekstensi PHP Wajib & Fungsinya](#c-daftar-ekstensi-php-wajib--fungsinya)
2. [Langkah-Langkah Instalasi dari Nol (Clean Install)](#2-langkah-langkah-instalasi-dari-nol-clean-install)
   - [Langkah 1: Persiapan Environment Server](#langkah-1-persiapan-environment-server)
   - [Langkah 2: Unduh / Clone Repositori](#langkah-2-unduh--clone-repositori)
   - [Langkah 3: Instalasi Dependensi PHP (Composer)](#langkah-3-instalasi-dependensi-php-composer)
   - [Langkah 4: Instalasi Dependensi Frontend & Kompilasi Aset (NPM)](#langkah-4-instalasi-dependensi-frontend--kompilasi-aset-npm)
   - [Langkah 5: Konfigurasi Berkas Lingkungan (.env)](#langkah-5-konfigurasi-berkas-lingkungan-env)
   - [Langkah 6: Persiapan Database MySQL & Migrasi Data Awal](#langkah-6-persiapan-database-mysql--migrasi-data-awal)
   - [Langkah 7: Tautan Direktori Media Publik (Storage Link)](#langkah-7-tautan-direktori-media-publik-storage-link)
   - [Langkah 8: Konfigurasi Izin Hak Akses Folder (Linux/macOS)](#langkah-8-konfigurasi-izin-hak-akses-folder-linuxmacos)
3. [Konfigurasi Web Server Produksi](#3-konfigurasi-web-server-produksi)
   - [A. Konfigurasi Nginx (Direkomendasikan)](#a-konfigurasi-nginx-direkomendasikan)
   - [B. Konfigurasi Apache (VirtualHost & mod_rewrite)](#b-konfigurasi-apache-virtualhost--mod_rewrite)
4. [Tuning Performa Produksi (Ujian Skala Besar)](#4-tuning-performa-produksi-ujian-skala-besar)
   - [A. Caching Framework Laravel](#a-caching-framework-laravel)
   - [B. Optimasi PHP OPcache & Memory Limit](#b-optimasi-php-opcache--memory-limit)
   - [C. Optimasi Buffer Pool MySQL](#c-optimasi-buffer-pool-mysql)
5. [Akun Pengguna Bawaan (Default Credentials)](#5-akun-pengguna-bawaan-default-credentials)
6. [Pengujian Pasca-Instalasi (Verification)](#6-pengujian-pasca-instalasi-verification)
7. [Panduan Troubleshooting & Masalah Umum (FAQ)](#7-panduan-troubleshooting--masalah-umum-faq)

---

## 1. Persyaratan Sistem (System Requirements)

### A. Kebutuhan Perangkat Keras (Hardware)

Kapasitas server disesuaikan dengan perkiraan jumlah peserta ujian serentak (*concurrent users*):

| Komponen Hardware | Skala Kecil (1–100 Siswa) | Skala Menengah (100–300 Siswa) | Skala Besar (300–600+ Siswa) |
| :--- | :--- | :--- | :--- |
| **Processor (CPU)** | 2 Core (Intel Core i3 / AMD Ryzen 3 / 2 vCPU) | 4–6 Core (Intel Core i5 / Ryzen 5 / 4 vCPU) | 8+ Core (Intel Core i7 / Xeon / EPYC / 8 vCPU) |
| **Memori (RAM)** | Minimal 4 GB | Minimal 8 GB – 12 GB | Minimal 16 GB – 32 GB |
| **Penyimpanan (Disk)** | 20 GB SSD SATA | 50 GB SSD SATA / NVMe | 100 GB+ SSD NVMe M.2 (Kecepatan IOPS Tinggi) |
| **Jaringan (LAN / NIC)**| 100 Mbps Ethernet | 1 Gbps Gigabit Ethernet (Wajib) | 1 Gbps – 2.5 Gbps Full Duplex |
| **Topologi Jaringan** | Switch 10/100 Mbps | Gigabit Switch (Cat5e/Cat6) | Gigabit Switch Managed + Access Point Wi-Fi 6 |

> [!IMPORTANT]
> Untuk ujian serentak di atas 200 siswa, media penyimpanan berbasis **SSD NVMe** sangat disarankan agar penulisan *autosave* lembar jawaban ribuan kali per menit tidak menimbulkan antrean I/O *disk bottleneck*.

---

### B. Kebutuhan Perangkat Lunak (Software)

- **Sistem Operasi**:
  - **Linux Server** *(Sangat Direkomendasikan)*: Ubuntu Server 22.04 LTS / 24.04 LTS, Debian 11/12, CentOS/AlmaLinux 9.
  - **Windows Server / Windows 10/11**: Menggunakan stack server lokal **Laragon Full 6.0+** atau XAMPP (Apache + MySQL + PHP).
- **PHP**: Versi **8.2.x**, **8.3.x** *(Direkomendasikan)*, atau **8.4.x**.
- **Database Engine**:
  - **MySQL** versi 8.0 ke atas, atau
  - **MariaDB** versi 10.4 ke atas.
  - Mesin penyimpanan (*storage engine*) wajib mendukung **InnoDB**.
- **Node.js & NPM**:
  - Node.js versi **v18.x LTS** atau **v20.x LTS**.
  - NPM versi 9.x ke atas.
- **Dependency Manager**: Composer versi **2.2+** (Composer v2).
- **Web Server**: Nginx (direkomendasikan) atau Apache HTTP Server dengan modul `mod_rewrite` aktif.

---

### C. Daftar Ekstensi PHP Wajib & Fungsinya

Pastikan modul PHP berikut aktif pada konfigurasi `php.ini` Anda:

| Nama Ekstensi PHP | Status | Fungsi Spesifik di Aplikasi CBT |
| :--- | :---: | :--- |
| `openssl` | **Wajib** | Enkripsi token sesi, pengamanan password hash Bcrypt, dan komunikasi HTTPS. |
| `pdo` & `pdo_mysql` | **Wajib** | Driver koneksi database MySQL/MariaDB dengan proteksi SQL Injection *prepared statements*. |
| `mbstring` | **Wajib** | Penanganan teks multibyte UTF-8 untuk rumus kimia/fisika KaTeX dan huruf asing (Jepang, Prancis, Jerman, Aksara Jawa). |
| `tokenizer` | **Wajib** | Kompilasi template Blade dan parsing reaktif Livewire. |
| `xml` & `dom` | **Wajib** | Ekspor dan impor data peserta & bank soal format Excel (`.xlsx`) via Maatwebsite Excel. |
| `ctype` & `json` | **Wajib** | Serialisasi payload anti-cheat, log audit, dan array opsi jawaban. |
| `fileinfo` | **Wajib** | Validasi berkas upload gambar soal, logo sekolah, dan foto profil (*MIME type inspection*). |
| `gd` *(dengan WebP support)* | **Wajib** | Pemrosesan gambar otomatis, pembuatan thumbnail, dan konversi kompresi gambar soal ke format WebP super ringan. |
| `zip` | **Wajib** | Kompresi dan dekompresi lembar kerja spreadsheet Excel (`.xlsx`). |
| `bcmath` | **Wajib** | Kalkulasi presisi tinggi pembobotan poin desimal dan penilaian otomatis objektif. |
| `intl` | **Wajib** | Lokalisasi format tanggal, waktu ujian server, dan penamaan hari/bulan bahasa Indonesia. |
| `curl` | **Wajib** | Komunikasi request API dan webhook eksternal. |
| `redis` | *Opsional* | Penyimpanan sesi dan cache in-memory untuk efisiensi beban di atas 300 siswa serentak. |

---

## 2. Langkah-Langkah Instalasi dari Nol (Clean Install)

### Langkah 1: Persiapan Environment Server

#### Pada Ubuntu / Debian Server (Terminal Bash):
```bash
# 1. Update paket sistem
sudo apt update && sudo apt upgrade -y

# 2. Pasang software pendukung
sudo apt install -y curl git unzip zip software-properties-common

# 3. Tambahkan PPA PHP resmi
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# 4. Instal PHP 8.3 beserta ekstensi wajibnya
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
                    php8.3-bcmath php8.3-curl php8.3-gd php8.3-zip php8.3-intl \
                    php8.3-opcache

# 5. Instal Composer v2
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer

# 6. Instal Node.js v20 LTS & NPM
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

#### Pada Windows Server / PC Lokal:
1. Unduh dan pasang **Laragon Full (64-bit)** dengan PHP 8.2/8.3 dari [laragon.org](https://laragon.org/download/).
2. Unduh dan pasang **Node.js LTS (v20+)** dari [nodejs.org](https://nodejs.org/).
3. Buka menu Laragon: Klik Kanan > **PHP** > **Extensions**, pastikan ekstensi `gd`, `zip`, `intl`, `mbstring`, `bcmath`, `fileinfo`, dan `pdo_mysql` dalam status tercentang aktif.

---

### Langkah 2: Unduh / Clone Repositori

Pilih direktori root web Anda (misal `/var/www/` di Linux atau `C:\laragon\www\` di Windows):

```bash
# Clone repositori via Git
git clone https://github.com/willyrahmaw/cbt-exam.git cbtv2

# Masuk ke direktori proyek
cd cbtv2
```

---

### Langkah 3: Instalasi Dependensi PHP (Composer)

Jalankan instalasi paket dependensi framework Laravel dan library CBT:

```bash
# Untuk Lingkungan Pengembangan (Development):
composer install

# ATAU Untuk Server Produksi Resmi (Production - Lebih Cepat & Hemat Memori):
composer install --no-dev --optimize-autoloader
```

---

### Langkah 4: Instalasi Dependensi Frontend & Kompilasi Aset (NPM)

Aplikasi ini menggunakan **Tailwind CSS v4**, **KaTeX Math Engine**, dan **SweetAlert2** yang dikompilasi melalui bundler Vite:

```bash
# Pasang dependensi JavaScript & CSS
npm install

# Kompilasi aset siap pakai (Production Build)
npm run build
```

> [!NOTE]
> Perintah `npm run build` akan menghasilkan berkas CSS dan JavaScript teroptimasi di direktori `public/build/`. Jika Anda berada di lingkungan pengembangan dan ingin melakukan kustomisasi tampilan dengan auto-reload, gunakan perintah `npm run dev`.

---

### Langkah 5: Konfigurasi Berkas Lingkungan (.env)

1. Salin template konfigurasi `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
2. Generate Application Key Laravel (kunci enkripsi unik):
   ```bash
   php artisan key:generate
   ```
3. Buka dan sesuaikan berkas `.env` menggunakan teks editor (misal `nano .env`):
   ```ini
   APP_NAME="CBT Exam Sekolah"
   APP_ENV=production
   APP_KEY=base64:... (otomatis dibuat oleh artisan key:generate)
   APP_DEBUG=false
   APP_URL=http://192.168.1.200 (Ganti dengan IP lokal server atau domain sekolah Anda)

   APP_LOCALE=id
   APP_FALLBACK_LOCALE=en
   APP_TIMEZONE=Asia/Jakarta

   # Konfigurasi Koneksi Database MySQL
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cbtv2
   DB_USERNAME=cbtuser
   DB_PASSWORD=KataSandiDatabaseKuat123!

   # Konfigurasi Sesi & Cache (Gunakan 'database' atau 'redis' untuk multi-ruangan)
   SESSION_DRIVER=database
   SESSION_LIFETIME=180
   CACHE_STORE=database
   QUEUE_CONNECTION=sync
   ```

---

### Langkah 6: Persiapan Database MySQL & Migrasi Data Awal

1. Buat database baru di MySQL / MariaDB (misalnya melalui phpMyAdmin, HeidiSQL, atau terminal):
   ```sql
   CREATE DATABASE cbtv2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'cbtuser'@'localhost' IDENTIFIED BY 'KataSandiDatabaseKuat123!';
   GRANT ALL PRIVILEGES ON cbtv2.* TO 'cbtuser'@'localhost';
   FLUSH PRIVILEGES;
   ```
2. Jalankan migrasi tabel beserta *seeder data master*:
   ```bash
   php artisan migrate --seed
   ```
   > **Dataset Bawaan Seeder Mencakup:**
   > - 1 Akun Administrator Utama.
   > - 15 Tingkat Kelas Akademik (`X MIPA 1..3`, `X IPS 1..2`, `XI MIPA 1..3`, `XI IPS 1..2`, `XII MIPA 1..3`, `XII IPS 1..2`).
   > - 15 Mata Pelajaran Resmi + Modul Muatan Lokal Bahasa Asing/Daerah.
   > - 18 Guru Pengampu Lengkap dengan Penugasan Mapel.
   > - 300 Siswa Terdistribusi (Lengkap dengan NISN, Nomor Induk, dan Nomor Peserta Ujian).
   > - 75 Butir Bank Soal berumus LaTeX KaTeX Matematika, Fisika, dan Kimia.
   > - 20 Jadwal Ujian Aktif dan Riwayat Pengerjaan.

---

### Langkah 7: Tautan Direktori Media Publik (Storage Link)

Aplikasi menyimpan media gambar soal, kop surat sekolah, dan foto profil di folder private `storage/app/public`. Buat tautan simbolik publik dengan perintah:

```bash
php artisan storage:link
```

Perintah ini akan membuat tautan pintas di `public/storage` yang terhubung ke `storage/app/public`.

---

### Langkah 8: Konfigurasi Izin Hak Akses Folder (Linux/macOS)

Agar web server Nginx atau Apache dapat membaca dan menulis sesi, berkas cache, log, dan unggahan gambar, berikan hak kepemilikan kepada *user web server* (`www-data`):

```bash
# Berikan kepemilikan folder ke www-data
sudo chown -R www-data:www-data /var/www/cbtv2

# Berikan izin tulis (write permission) khusus storage dan cache
sudo chmod -R 775 /var/www/cbtv2/storage
sudo chmod -R 775 /var/www/cbtv2/bootstrap/cache
```

---

## 3. Konfigurasi Web Server Produksi

Arahkan **DocumentRoot** web server ke sub-direktori **`/public`** di dalam proyek CBT (bukan ke folder root aplikasi), demi keamanan arsitektur Laravel.

### A. Konfigurasi Nginx (Direkomendasikan)

Buat berkas konfigurasi situs baru di `/etc/nginx/sites-available/cbtv2`:

```nginx
server {
    listen 80;
    server_name 192.168.1.200 cbt.sekolah.sch.id;
    root /var/www/cbtv2/public;

    index index.php index.html;
    charset utf-8;

    # Batas maksimal unggahan file (logo sekolah, gambar soal, file Excel)
    client_max_body_size 50M;

    # Routing Laravel Front Controller
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Penanganan PHP FastCGI (PHP-FPM 8.3)
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 300;
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;
    }

    # Caching Static Assets (Fonts, CSS, JS, Gambar)
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|webp|woff|woff2|ttf|svg)$ {
        expires 14d;
        add_header Cache-Control "public, no-transform";
        access_log off;
    }

    # Proteksi berkas tersembunyi (.env, .git)
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi dan muat ulang Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/cbtv2 /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

### B. Konfigurasi Apache (VirtualHost & mod_rewrite)

Pastikan modul `mod_rewrite` dan `mod_headers` aktif (`sudo a2enmod rewrite headers`):

```apache
<VirtualHost *:80>
    ServerName cbt.sekolah.sch.id
    ServerAdmin webmaster@sekolah.sch.id
    DocumentRoot "/var/www/cbtv2/public"

    <Directory "/var/www/cbtv2/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/cbt_error.log
    CustomLog ${APACHE_LOG_DIR}/cbt_access.log combined
</VirtualHost>
```

---

## 4. Tuning Performa Produksi (Ujian Skala Besar)

Sebelum pelaksanaan ujian massal, jalankan langkah-langkah optimasi berikut agar server dapat melayani ratusan request per detik tanpa *lag*:

### A. Caching Framework Laravel
Jalankan perintah ini di direktori proyek:
```bash
# Cache seluruh file konfigurasi ke 1 file tunggal
php artisan config:cache

# Cache seluruh routing aplikasi
php artisan route:cache

# Pra-kompilasi seluruh template Blade ke memori
php artisan view:cache

# Cache listener event sistem
php artisan event:cache
```

> [!TIP]
> Jika Anda melakukan perubahan pada berkas `.env` atau menambahkan rute baru di kemudian hari, cukup jalankan `php artisan optimize:clear` lalu jalankan kembali perintah cache di atas.

---

### B. Optimasi PHP OPcache & Memory Limit
Buka berkas konfigurasi PHP-FPM (`/etc/php/8.3/fpm/php.ini` atau `/etc/php/8.3/fpm/conf.d/10-opcache.ini`):

```ini
; Alokasi memori tiap proses PHP
memory_limit = 512M
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 120

; Konfigurasi OPcache
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.save_comments=1
```

Sesuaikan jumlah child worker di `/etc/php/8.3/fpm/pool.d/www.conf`:
```ini
pm = dynamic
pm.max_children = 120
pm.start_servers = 30
pm.min_spare_servers = 20
pm.max_spare_servers = 50
pm.max_requests = 1000
```
Muat ulang PHP-FPM: `sudo systemctl restart php8.3-fpm`.

---

### C. Optimasi Buffer Pool MySQL
Edit berkas `/etc/mysql/my.cnf` atau `/etc/mysql/mariadb.conf.d/50-server.cnf`:
```ini
[mysqld]
max_connections = 350
innodb_buffer_pool_size = 2G        ; Sesuaikan: 50% - 70% dari sisa RAM server
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2  ; Menulis ke OS cache tiap detik (sangat cepat untuk autosave)
innodb_file_per_table = 1
```
Muat ulang MySQL: `sudo systemctl restart mysql`.

---

## 5. Akun Pengguna Bawaan (Default Credentials)

Semua akun hasil seeding menggunakan kata sandi default: **`password`**

### 1. Administrator Utama
- **Email**: `admin@cbt.com`
- **Nomor Induk (Login Alternatif)**: `ADM001`
- **Role**: `admin`
- **Akses**: Master Data Siswa/Guru/Kelas, Modul Kenaikan Kelas, Pengaturan Sistem, Monitoring Ujian Global, Cetak Berita Acara & Kartu Ujian.

### 2. Guru Pengampu Mata Pelajaran
Dapat masuk menggunakan Email atau NIP:

| Nama Guru | Mata Pelajaran | Email Akun | NIP / Nomor Induk |
| :--- | :--- | :--- | :--- |
| **Budi Santoso, M.Pd.** | Matematika (MTK) | `guru.matematika@cbt.com` | `198501012010011001` |
| **Dewi Lestari, S.Si.** | Fisika (FIS) | `guru.fisika@cbt.com` | `198802022012012002` |
| **Hendra Wijaya, M.Sc.** | Kimia (KIM) | `guru.kimia@cbt.com` | `198203032008011003` |
| **Siti Aminah, S.Pd.** | Bahasa Indonesia (BIN) | `guru.bahasa@cbt.com` | `198407122009022004` |
| **Dr. Ratna Sari Dewi** | Biologi (BIO) | `guru.biologi@cbt.com` | `198301152008012009` |
| **Drs. Agus Setiawan** | Ekonomi (EKO) | `guru.ekonomi@cbt.com` | `197804202005011010` |
| **Sarah Amelia Putri** | Bahasa Inggris (ING) | `guru.inggris@cbt.com` | `199006122015012011` |
| **Ilham Pratama, S.Kom.**| Informatika (INF) | `guru.informatika@cbt.com` | `199209182019031015` |

### 3. Akun Siswa (300 Siswa Terdaftar)
Siswa dapat masuk menggunakan **Email**, **NISN**, atau **Nomor Peserta Ujian**:

| Contoh Nama Siswa | Kelas | Email Siswa | NISN | Nomor Peserta |
| :--- | :--- | :--- | :--- | :--- |
| **Ahmad Fauzan** | X MIPA 1 | `0061234001@siswa.cbt` | `0061234001` | `CBT26-0001` |
| **Bella Safitri** | X MIPA 1 | `0061234002@siswa.cbt` | `0061234002` | `CBT26-0002` |
| **Dimas Pratama** | XI MIPA 1 | `0051234061@siswa.cbt` | `0051234061` | `CBT26-0061` |
| **Fitri Handayani**| XII MIPA 1 | `0041234121@siswa.cbt` | `0041234121` | `CBT26-0121` |

---

## 6. Pengujian Pasca-Instalasi (Verification)

Setelah seluruh langkah instalasi selesai, pastikan integritas sistem berjalan sempurna dengan menjalankan automated test suite:

```bash
php artisan test
```

**Kriteria Sukses**:
- Seluruh **175 automated tests** harus berstatus **PASSED** (0 failed, 0 errors, 889 assertions passed).
- Pengujian mencakup otorisasi 3 role, kalkulasi penilaian otomatis objektif & essay, validasi token, aturan anti-cheat (fullscreen exit, tab hidden, multi-session, floating window detection), dan alur proktor izin ulang.

---

## 7. Panduan Troubleshooting & Masalah Umum (FAQ)

### 1. Gambar Soal, Foto Profil, atau Logo Sekolah Muncul Ikon Rusak (*Broken Image*)
- **Penyebab**: Tautan simbolik direktori storage publik belum dibuat atau nilai `APP_URL` pada `.env` tidak sesuai dengan alamat IP server.
- **Solusi**:
  1. Hapus tautan lama jika ada: `rm -f public/storage` (Linux) atau hapus shortcut `public\storage` (Windows).
  2. Buat kembali tautan: `php artisan storage:link`.
  3. Pastikan `APP_URL` di `.env` persis sama dengan alamat IP yang diketik peserta di peramban (contoh: `http://192.168.1.200:8000`).

### 2. Error `500 Internal Server Error` saat Mengunggah Berkas / Menyimpan Jawaban
- **Penyebab**: Web server tidak memiliki hak izin tulis (*write permission*) pada direktori `storage` atau `bootstrap/cache`.
- **Solusi**:
  Jalankan perintah:
  ```bash
  sudo chown -R www-data:www-data /var/www/cbtv2/storage /var/www/cbtv2/bootstrap/cache
  sudo chmod -R 775 /var/www/cbtv2/storage /var/www/cbtv2/bootstrap/cache
  ```

### 3. Ekstensi GD / WebP Tidak Terdeteksi
- **Penyebab**: Paket `php-gd` belum terinstal atau modul WebP dinonaktifkan di `php.ini`.
- **Solusi**:
  1. Pasang paket GD: `sudo apt install php8.3-gd -y`.
  2. Buka `php.ini`, pastikan baris `extension=gd` aktif tanpa tanda titik koma (`;`).
  3. Restart web server / PHP-FPM.

### 4. Tombol atau Tampilan CSS Rusak / Berantakan (Gaya Tailwind Hilang)
- **Penyebab**: Aset frontend Vite belum dikompilasi atau berkas `public/build/` belum terbentuk.
- **Solusi**:
  Jalankan kompilasi aset:
  ```bash
  npm install && npm run build
  ```

### 5. Peserta Mengalami "Sesi Sering Keluar / Terkunci" di Perangkat HP
- **Penyebab**: Fitur Anti-Cheat mendeteksi notifikasi aplikasi lain yang menimpa layar atau gesture usap samping OS.
- **Solusi**:
  1. Sarankan siswa mengaktifkan fitur **"Sematkan Aplikasi (App Pinning)"** bawaan Android/iOS sebelum mulai ujian.
  2. Nonaktifkan notifikasi pop-up WhatsApp/media sosial saat ujian berlangsung.
  3. Pengawas dapat mengklik tombol **"Izinkan Lanjut"** di panel monitoring tanpa menghilangkan jawaban atau catatan pelanggaran siswa.

---
*Dokumen ini diperbarui secara berkala sesuai versi rilis CBT Exam Engine.*
