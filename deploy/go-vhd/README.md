# Packaging Single-Binary Go + React untuk Debian VHD (Beli Putus)

Direktori ini membangun paket rilis tanpa menyertakan source code Go ke server/VHD pembeli:
- **1 binary Linux terkompilasi** (`cbt-server`, cross-compiled dengan `CGO_ENABLED=0`)
- **Static build React** (`frontend/dist/` — Zero CDN)
- **Skema migrasi SQL** (`migrations/*.sql`) & **systemd auto-boot** (`cbt-go.service` + Nginx port 80)

## Cara Build Rilis di Komputer Developer (Windows)
```powershell
powershell -ExecutionPolicy Bypass -File deploy\go-vhd\build-release.ps1
```
Output tersimpan di folder `dist-go-vhd/`.

## Cara Pasang di Dalam Debian VHD (VirtualBox)
1. Salin folder `dist-go-vhd/` ke `/opt/cbt` di dalam VM Debian.
2. Jalankan sekali sebagai root:
   ```bash
   sudo bash /opt/cbt/install.sh
   ```
3. Setelah selesai, setiap kali VHD VirtualBox di-Start, layanan `mariadb`, `redis-server`, `cbt-go`, dan `nginx` otomatis langsung berjalan melayani 3.000+ siswa secara offline di LAN.
