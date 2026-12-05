# Panduan Uji Beban CBT (k6 Load Testing) - 1.000 Siswa

Panduan teknis pengujian beban dan konkurensi aplikasi **CBT (Computer Based Test)** menggunakan **Grafana k6** untuk skala **1.000 peserta aktif (1k Virtual Users)**.

---

## 0. Jalankan Instan via Docker Compose (Direkomendasikan)

Repositori sudah dilengkapi **`Dockerfile`** dan **`docker-compose.loadtest.yml`** berisi stack terisolasi:
**Nginx + PHP 8.3 FPM (OPcache + JIT) + MySQL 8 + Redis 7 + Grafana k6** dengan `CBT_SHARED_CACHE=auto`.

```bash
# 1. Build & nyalakan MySQL, Redis, PHP-FPM, & Nginx (port 8010)
docker compose -f docker-compose.loadtest.yml up -d --build

# 2. Seed dasar + siapkan 1.000 siswa uji beban ke tests/k6/data/users.json
docker compose -f docker-compose.loadtest.yml exec app php artisan db:seed --force
docker compose -f docker-compose.loadtest.yml exec app php artisan cbt:prepare-load-test --count=1000

# 3. Jalankan smoke test lewat container k6 (5 VUs)
docker compose -f docker-compose.loadtest.yml run --rm k6 run /scripts/01-smoke.js

# 4. Jalankan simulasi ujian lengkap 1.000 siswa bersamaan!
docker compose -f docker-compose.loadtest.yml run --rm k6 run /scripts/03-exam-simulation-1k.js

# Opsional: Pantau penggunaan CPU & RAM container secara real-time di terminal terpisah
docker stats
```

### Simulasi Spesifikasi VPS 10 vCPU + 20 GB RAM
Secara default Docker Desktop (WSL2) memakai limit VM bawaan host (`~50%` RAM PC). Agar kontainer mencerminkan **VPS 10 vCPU + 20 GB RAM**:
1. Di Windows (jika PC fisik mendukung >= 24 GB RAM), atur `C:\Users\<USER>\.wslconfig`:
   ```ini
   [wsl2]
   memory=20GB
   processors=10
   ```
   Lalu jalankan `wsl --shutdown` di PowerShell dan buka ulang Docker Desktop.
2. Nyalakan stack dengan file override **`docker-compose.vps-10c20g.yml`** (membagi total **10 vCPU / 20 GB** ke `app` 5c/8G, `db` 3.5c/8G, `redis` 0.75c/2G, `web` 0.75c/2G):
   ```powershell
   docker compose -f docker-compose.loadtest.yml -f docker-compose.vps-10c20g.yml up -d
   ```

*(Catatan: Setiap sebelum mengulang `03-exam-simulation-1k.js`, reset attempt lama terlebih dahulu agar ke-1.000 siswa memulai attempt baru yang bersih)*:
```powershell
docker compose -f docker-compose.loadtest.yml exec app php artisan cbt:prepare-load-test --cleanup
docker compose -f docker-compose.loadtest.yml exec app php artisan cbt:prepare-load-test --count=1000
```

Saat selesai, bersihkan data uji atau matikan container:
```bash
docker compose -f docker-compose.loadtest.yml exec app php artisan cbt:prepare-load-test --cleanup
docker compose -f docker-compose.loadtest.yml down -v
```

---

## 1. Persiapan Data (1.000 Akun Siswa & Ujian Simulasi)

Aplikasi telah dilengkapi Artisan command otomatis untuk men-generate data uji beban berkecepatan tinggi:

```bash
# Generate 1.000 akun siswa simulasi + ujian massal + ekspor tests/k6/data/users.json
php artisan cbt:prepare-load-test --count=1000
```

Akun yang dibuat:
- **Nama**: `Siswa K6 0001` s.d. `Siswa K6 1000`
- **Email**: `k6_siswa_0001@cbt.test` s.d. `k6_siswa_1000@cbt.test`
- **Nomor Induk / NISN**: `990000010000` s.d. `990010000000`
- **Password**: `password123`
- **Ujian**: `Simulasi Ujian Massal 1.000 Siswa` (Token: `SIM1K`)

Untuk menghapus data simulasi setelah pengujian selesai:
```bash
php artisan cbt:prepare-load-test --cleanup
```

---

## 2. Struktur Skrip k6

| Berkas | Deskripsi | Target Beban |
|---|---|---|
| `tests/k6/01-smoke.js` | Uji konektivitas & verifikasi server aktif | 5 VUs, 10 detik |
| `tests/k6/02-web-stress-1k.js` | Stress test layer web portal & login page | Bertahap s.d. 1.000 VUs |
| `tests/k6/03-exam-simulation-1k.js` | Simulasi pengerjaan ujian penuh (Login -> Soal -> Autosave -> Submit) | 1.000 Siswa bersamaan |

---

## 3. Cara Menjalankan Uji Beban dengan k6

Jalankan perintah berikut di PowerShell (sesuaikan alamat URL target jika server berjalan di port lain):

### Tahap 1: Smoke Test (5 VUs)
Memastikan server CBT merespons dengan benar:
```powershell
& "C:\Program Files\k6\k6.exe" run tests/k6/01-smoke.js
```
*Jika menggunakan port kustom (misal port 8007):*
```powershell
& "C:\Program Files\k6\k6.exe" run -e BASE_URL=http://127.0.0.1:8010 tests/k6/01-smoke.js
```

### Tahap 2: Stress Test Web Layer (1.000 VUs)
Menguji ketahanan web server, concurrency, dan framework boot:
```powershell
& "C:\Program Files\k6\k6.exe" run -e BASE_URL=http://127.0.0.1:8010 tests/k6/02-web-stress-1k.js
```

### Tahap 3: Simulasi Lengkap Ujian Siswa (1.000 Siswa)
Menguji autentikasi massal, database query, autosave jawaban per butir, dan kalkulasi nilai:
```powershell
& "C:\Program Files\k6\k6.exe" run -e BASE_URL=http://127.0.0.1:8010 tests/k6/03-exam-simulation-1k.js
```

---

## 4. Parameter Arsitektur Server untuk 1.000 Siswa (Sangat Penting!)

> [!CAUTION]
> **PENTING:** Jangan menjalankan uji 1.000 user pada `php artisan serve` bawaan!
> `php artisan serve` adalah web server single-process bawaan PHP CLI yang **hanya dapat memproses 1 request dalam satu waktu**. Menguji 1.000 VUs pada `php artisan serve` akan menyebabkan antrean macet dan error `connection timeout`.

Untuk menangani 1.000 siswa bersamaan secara produksi, terapkan tuning berikut:

### 1. Web Server & PHP Process Pool (Nginx + PHP-FPM)
- **`pm = dynamic`** atau **`static`**
- **`pm.max_children = 200 - 300`** (tergantung RAM server, ~30-40MB per worker)
- **`pm.start_servers = 50`**
- **`pm.min_spare_servers = 20`**
- **`pm.max_spare_servers = 100`**
- **`pm.max_requests = 1000`**

*Alternatif Performa Tinggi:* Gunakan **Laravel Octane** (FrankenPHP atau Swoole) dengan 16-32 worker workers yang menjaga aplikasi tetap di memori tanpa bootstrap ulang tiap request.

### 2. Database Connection Pool (MySQL)
Pada `my.cnf` / `my.ini`:
```ini
max_connections = 500
innodb_buffer_pool_size = 2G  # atau 50% dari total RAM
innodb_log_file_size = 512M
wait_timeout = 60
interactive_timeout = 60
```

### 3. Session & Cache Driver (Redis Wajib untuk 1k User)
Pada `.env`:
```env
SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis
```
*Alasan:* Jika menggunakan `SESSION_DRIVER=file`, 1.000 request bersamaan akan berebut lock file di `storage/framework/sessions/` yang menimbulkan disk I/O bottleneck parah.

### 4. Batas Sistem Operasi (File Descriptors)
Pada Linux / Server:
```bash
ulimit -n 65535
```

---

## 5. Menilai Hasil Pengujian k6

- **`http_req_failed`**: Idealnya **< 1%** (maksimal < 5% pada lonjakan puncak).
- **`http_req_duration` (p95)**: Waktu respons untuk 95% siswa idealnya **< 2.000 ms (2 detik)**.
- **`answers_saved`**: Jumlah jawaban yang sukses tersimpan ke database via autosave.
- **`exams_completed`**: Jumlah siswa yang sukses menuntaskan ujian sampai selesai.

