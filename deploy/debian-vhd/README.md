# Setup Otomatis CBT di Linux Debian VHD (VirtualBox)

Folder ini berisi skrip dan template untuk membuat CBT **otomatis berjalan secara offline di jaringan LAN** setiap kali mesin virtual (VHD) di VirtualBox dinyalakan.

## Isi Berkas
- [`.env.vhd.example`](../../.env.vhd.example) — template konfigurasi `.env` produksi lokal/offline (HTTP LAN, `SESSION_SECURE_COOKIE=false`, Redis cache/session/queue).
- `setup-vhd.sh` — skrip instalasi sekali jalan di Debian (Nginx, PHP-FPM + OPcache, MariaDB, Redis, migrasi DB, dan aktivasi auto-start systemd).
- `cbt-sync-ip.sh` & `cbt-auto-ip.service` — layanan systemd yang otomatis menyamakan `APP_URL=http://<IP-LAN>` di `.env` setiap kali VM menyala (berguna jika VHD dipindah ke sekolah/router dengan segmen IP DHCP berbeda).

## Langkah Singkat Memasang ke VHD Debian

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
   - Secara default, skrip hanya menjalankan `AdminOnlySeeder` (hanya membuat **1 akun Admin** `admin@cbt.com` / password `password` beserta pengaturan dasar sekolah, tanpa data dummy guru/siswa/soal).
   - Untuk mengubah kredensial admin awal sebelum seeder, bisa set `CBT_ADMIN_EMAIL`, `CBT_ADMIN_NAME`, `CBT_ADMIN_PASSWORD` di `.env` (atau ganti password setelah login pertama).
   - *(Opsional: tambahkan `SEED_DEMO=true` bila ingin mengisi dataset demo: `sudo SEED_DEMO=true bash /var/www/cbt/deploy/debian-vhd/setup-vhd.sh`.)*
4. Setelah selesai, tiap kali VHD di-Start di VirtualBox:
   - MariaDB, Redis, PHP-FPM, dan Nginx langsung menyala otomatis.
   - `cbt-auto-ip.service` otomatis menyesuaikan `APP_URL` dengan IP LAN VHD saat itu (atau set `CBT_LOCK_APP_URL=true` di `.env` jika memakai IP static permanen).
