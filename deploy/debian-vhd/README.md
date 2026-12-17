# Setup Otomatis CBT v3 di Linux Debian VHD (VirtualBox)

Folder ini berisi skrip dan template untuk membuat CBT **otomatis berjalan secara offline di jaringan LAN** setiap kali mesin virtual (VHD) di VirtualBox dinyalakan.

## Isi Berkas
- [`.env.vhd.example`](../../.env.vhd.example) — template konfigurasi `.env` produksi lokal/offline (HTTP LAN, `SESSION_SECURE_COOKIE=false`, `QUEUE_CONNECTION=sync`, Redis cache/session).
- `setup-vhd.sh` — skrip instalasi sekali jalan di Debian:
  - Otomatis memeriksa versi PHP (`>= 8.3`, memasang **PHP 8.4** via repo Sury bila Debian bawaan masih `< 8.3`).
  - Memasang & mengonfigurasi Nginx, PHP-FPM (`pm.max_children = 60` + OPcache), MariaDB (`cbtv3`), dan Redis (opsional).
  - Menjalankan migrasi DB, `storage:link`, seeder admin, dan `php artisan optimize`.
  - Membersihkan CRLF (`\r`) secara otomatis bila berkas disalin dari Windows.
- `cbt-sync-ip.sh` & `cbt-auto-ip.service` — layanan systemd yang otomatis menyamakan `APP_URL=http://<IP-LAN>` di `.env` setiap kali VM menyala (termasuk saat VM offline tanpa gateway internet).

## Langkah Memasang ke VHD Debian

1. **Siapkan bundle di komputer yang masih online** (agar folder `vendor/` dan `public/build/` sudah lengkap, tanpa butuh internet di sekolah):
   ```bash
   composer install --no-dev --optimize-autoloader
   npm install
   npm run build
   ```
2. **Di VirtualBox**, ubah **Settings → Network → Attached to** menjadi **Bridged Adapter** (disarankan Adapter Type: **Paravirtualized Network / virtio-net**).
3. Salin folder project ke `/var/www/cbt` di dalam Debian VHD, lalu jalankan sekali:
   ```bash
   sudo bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh
   ```
   - **Tanpa Redis (mode hemat RAM):** `sudo USE_REDIS=false bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh`
   - **Dengan data demo:** `sudo SEED_DEMO=true bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh`
   - Secara default, skrip hanya menjalankan `AdminOnlySeeder` (membuat **1 akun Admin** `admin@cbt.com` / password `password` beserta pengaturan dasar sekolah).
4. Setelah selesai, tiap kali VHD di-Start di VirtualBox:
   - MariaDB, Redis (jika aktif), PHP-FPM, dan Nginx langsung menyala otomatis.
   - `cbt-auto-ip.service` otomatis menyesuaikan `APP_URL` dengan IP LAN VHD saat itu (atau set `CBT_LOCK_APP_URL=true` di `.env` jika memakai IP static permanen).
