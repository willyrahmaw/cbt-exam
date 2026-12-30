# Setup Otomatis CBT v3 di Linux Debian VHDX (Hyper-V & VirtualBox)

Folder ini berisi skrip dan template untuk membuat CBT **otomatis berjalan di jaringan LAN / Dual-NIC** setiap kali mesin virtual (`.vhdx` di Hyper-V atau `.vhd`/`.vdi` di VirtualBox) dinyalakan.

## Isi Berkas
- [`.env.vhd.example`](../../.env.vhd.example) — template konfigurasi `.env` produksi lokal/offline (HTTP LAN, `SESSION_SECURE_COOKIE=false`, `QUEUE_CONNECTION=sync`, Redis cache/session, serta dukungan `CBT_LAN_INTERFACE`).
- `setup-vhd.sh` — skrip instalasi sekali jalan di Debian:
  - Otomatis mendeteksi **Ubuntu 24.04 LTS** (`ppa:ondrej/php`) maupun **Debian 12/13** (`packages.sury.org/php`) dan memasang **PHP 8.5** (target resmi; minimum `>= 8.4.1`) lengkap dengan ekstensi `phpredis` &amp; OPcache.
  - Mendukung **MariaDB** (default) maupun **MySQL** (`DB_ENGINE=mysql`).
  - Memasang `hyperv-daemons` (integrasi Hyper-V), Nginx, PHP-FPM + OPcache, MariaDB (`cbtv3`), dan Redis (opsional).
  - **Auto-tuning sesuai RAM VM:**
    - **8 vCPU / 16 GB RAM** (atau `>= 12 GB`, sangat lega untuk **665–700+ siswa serentak**): Nginx `worker_connections = 4096` + `multi_accept on`, PHP-FPM `pm.max_children = 120` (`start = 32`, `max_spare = 48`, `listen.backlog = 4096`), OPcache `512 MB` + JIT `128 MB`, MariaDB `innodb_buffer_pool_size = 4G` (`4` instances), `max_connections = 400`, Redis `maxmemory 1024mb` (`allkeys-lru`, tanpa jeda RDB snapshot), serta `sysctl` / `nofile = 65535`.
    - **4–8 vCPU / 8 GB RAM**: PHP-FPM `pm.max_children = 80` (`start = 20`), OPcache `256 MB` + JIT `64 MB`, MariaDB `innodb_buffer_pool_size = 2G` (`2` instances), `max_connections = 300`, Redis `maxmemory 512mb`.
    - **4 vCPU / 4 GB RAM**: PHP-FPM `pm.max_children = 45` (`start = 16`, aman anti-OOM & cepat saat login serentak 665 siswa), OPcache `256 MB`, MariaDB `innodb_buffer_pool_size = 768M`, `max_connections = 200`, Redis `maxmemory 256mb`.
  - Menjalankan migrasi DB, `storage:link`, seeder admin, dan `php artisan optimize`.
- `cbt-sync-ip.sh` & `cbt-auto-ip.service` — layanan systemd yang otomatis menyamakan `APP_URL=http://<IP-LAN>` di `.env` setiap kali VM menyala.

---

## Panduan Pemasangan di Hyper-V (`.vhdx`, 8 Core, 16 GB RAM, 2 Ethernet)

1. **Siapkan bundle di PC yang masih online** (agar `vendor/` dan `public/build/` sudah lengkap tanpa butuh internet saat ujian):
   ```bash
   composer install --no-dev --optimize-autoloader
   npm install
   npm run build
   ```
2. **Buat Virtual Switch di Hyper-V Manager (2 Ethernet):**
   - **Virtual Switch 1 (LAN Siswa):** *External Network* mengarah ke NIC LAN ruang ujian.
   - **Virtual Switch 2 (Internet / Admin):** *External Network* mengarah ke NIC modem/router sekolah.
3. **Buat VM Baru di Hyper-V Manager:**
   - **Generation:** **Generation 2**
   - **Memory:** **16384 MB (16 GB)** (disarankan *non-dynamic* / fixed untuk kestabilan database)
   - **Processor:** **8 Virtual Processors**
   - **Virtual Hard Disk:** format **`.vhdx`** (Dynamic ~40–60 GB)
   - **Security:** ubah template Secure Boot ke **Microsoft UEFI Certificate Authority** (atau nonaktifkan Secure Boot).
   - **Network Adapters:** tambahkan **2 Network Adapter** (Adapter 1 → Switch LAN Siswa, Adapter 2 → Switch Internet/Admin).
4. **Instal Debian 12/13 Minimal & Konfigurasi 2 Ethernet di Dalam VM:**
   - **Adapter 1 (`eth0` / LAN Siswa):** set IP statis lokal (misal `192.168.0.200/24`) **tanpa** default gateway agar tidak bentrok dengan internet.
   - **Adapter 2 (`eth1` / Internet):** biarkan DHCP atau set IP router dengan default gateway.
5. **Salin Project ke `/var/www/cbt` & Jalankan Setup:**
   ```bash
   sudo bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh
   ```
   - Lalu buka `/var/www/cbt/.env` dan atur khusus untuk 2 Ethernet:
     ```env
     APP_URL=http://192.168.0.200
     CBT_LAN_INTERFACE=eth0
     # Atau kunci permanen jika IP LAN statis:
     CBT_LOCK_APP_URL=true
     ```
     *(Jalankan `sudo -u www-data php /var/www/cbt/artisan config:cache` setelah mengubah `.env`.)*
   - Opsi tambahan saat setup:
     - **Tanpa Redis:** `sudo USE_REDIS=false bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh`
     - **Dengan data demo:** `sudo SEED_DEMO=true bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh`
     - Default hanya menjalankan `AdminOnlySeeder` (1 akun Admin `admin@cbt.com` / `password`).
6. **Finalisasi File `.vhdx` untuk Distribusi:**
   - Matikan VM secara bersih (`sudo shutdown -h now`).
   - Di Hyper-V Manager, klik **Edit Disk** → pilih file `.vhdx` → pilih **Compact** agar ukuran file ringkas sebelum dibagikan.
