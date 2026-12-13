# Laporan Benchmark 700 Siswa Serentak — Laravel CBT

Tanggal pengujian: **2026-12-13**  
Skrip benchmark: [`tests/k6/04-exam-simulation-700.js`](../tests/k6/04-exam-simulation-700.js)  
Raw summary JSON: [`tests/k6/data/summary-700.json`](../tests/k6/data/summary-700.json)

---

## 1. Ringkasan Eksekutif

Pengujian beban (*load test*) **700 siswa serentak** pada arsitektur Docker Laravel (`Nginx + PHP 8.4 FPM + Redis 7 + MySQL 8.0`) berjalan dengan **tingkat keberhasilan 100%** di dalam VM Docker Engine berkapasitas **8 vCPU dan 3,803 GiB RAM**.

- **Total HTTP Request:** `5.600` (`27,50 req/s` rata-rata selama `3m23,6s`)
- **HTTP Error Rate (`http_req_failed`):** `0,00%` (`0` gagal dari `5.600` request)
- **Simulation Errors (`simulation_errors`):** `0,00%`
- **Checks Passed:** `7.700 / 7.700` (**100,00%**)
- **Total Peserta Selesai Ujian:** `700 / 700` siswa (`3.500` autosave jawaban)
- **Latensi HTTP p(95) Keseluruhan:** `88,51 ms` (rata-rata `43,72 ms`, maks `858,34 ms`)
- **Latensi Autosave Jawaban (`answer_save_latency` p(95)):** `36 ms` (jauh di bawah ambang batas `< 2.500 ms`)
- **Total RAM 4 Container Aplikasi/DB/Cache/Web saat Puncak 700 VUs:** `~799,85 MiB` (di bawah `800 MiB`, tidak termasuk container `k6` load generator `809,8 MiB`)

---

## 2. Lingkungan Pengujian & Spesifikasi Stack

| Komponen | Konfigurasi Terobservasi |
| :--- | :--- |
| **Host Machine** | Windows, `12` logical CPUs, `15,2 GB` RAM |
| **Docker Engine (`ServerVersion: 29.10.1`)** | Alokasi VM Docker: **`8` vCPU**, **`3,803 GiB` RAM** (`4.083.466.240` bytes) |
| **Web Server (`cbtv2_200k-web-1`)** | `nginx:1.27-alpine`, port `8010:80`, `fastcgi_pass app:9000`, `fastcgi_read_timeout 60s` |
| **App Server (`cbtv2_200k-app-1`)** | `php:8.4-fpm-alpine` (`pdo_mysql`, `opcache`, `redis`), `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `CBT_SHARED_CACHE=auto` |
| **PHP-FPM Pool (`docker/php/www.conf`)** | `pm = dynamic`, `pm.max_children = 160`, `pm.start_servers = 32`, `pm.min_spare_servers = 16`, `pm.max_spare_servers = 64`, `pm.max_requests = 1000` |
| **Cache & Session (`cbtv2_200k-redis-1`)** | `redis:7-alpine` |
| **Database (`cbtv2_200k-db-1`)** | `mysql:8.0` (`--max-connections=500`, `--innodb-buffer-pool-size=1G`, `--innodb-flush-log-at-trx-commit=2`) |
| **Load Generator (`k6`)** | `grafana/k6:latest` di jaringan internal Docker (`BASE_URL=http://web`) |

---

## 3. Skenario Pengujian

Sebelum benchmark utama, dilakukan validasi awal dengan [`tests/k6/01-smoke.js`](../tests/k6/01-smoke.js) yang mencatat **150/150 checks passed (100%)**, `p(95) = 92,66 ms`, dan `http_req_failed = 0,00%`.

Data uji disiapkan via `php artisan cbt:prepare-load-test --count=700`:
- `700` akun siswa simulasi
- `1` kelas (`Kelas Simulasi 1K`)
- `1` ujian aktif (`Simulasi Ujian Massal 1.000 Siswa`, token `SIM1K`, berisi `5` butir soal per percobaan)

Profil tahapan (`stages`) pada [`tests/k6/04-exam-simulation-700.js`](../tests/k6/04-exam-simulation-700.js) (total durasi terjadwal `3m20s` / `200s`, durasi selesai aktual `3m23,6s`):

1. `20s` → `200` VUs
2. `25s` → `450` VUs
3. `30s` → `700` VUs (mencapai puncak 700 siswa serentak)
4. `90s` → `700` VUs (fase pengerjaan stabil 700 VUs)
5. `25s` → `150` VUs
6. `10s` → `0` VUs

Alur setiap Virtual User (VU) melalui endpoint JSON `LoadTestController` (`/api/load-test/*`):
1. `POST /api/load-test/login` (`1x` per siswa)
2. Jeda `1–2,5s`, lalu `POST /api/load-test/start-exam` (`1x` per siswa)
3. Loop `5` soal: jeda `2–4s`, lalu `POST /api/load-test/save-answer` (`5x` per siswa)
4. Jeda `1–2,5s`, lalu `POST /api/load-test/finish-exam` (`1x` per siswa)
5. Setelah `completed`, VU menjaga koneksi tetap aktif dengan `sleep(5)` hingga akhir jadwal stages (menyebabkan total `iterations = 21.996` sementara transaksi ujian aktual tepat `5.600` HTTP request).

---

## 4. Hasil Metrik k6 (`summary-700.json`)

### 4.1 Evaluasi Threshold & Checks

| Threshold / Check | Target | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- |
| `http_req_failed` | `rate < 0.05` | `0.00%` (`0 / 5600`) | **PASS** |
| `simulation_errors` | `rate < 0.05` | `0.00%` | **PASS** |
| `answer_save_latency` | `p(95) < 2500 ms` | `36 ms` | **PASS** |
| `checks` (7 assertion per lifecycle) | `100%` ideal | `7700 / 7700` (`100.00%`) | **PASS** |

Rincian per check (`7/7` jenis check lolos `100%`):
- `login status 200`: `700 / 700`
- `user returned in login`: `700 / 700`
- `start exam status 200`: `700 / 700`
- `attempt id received`: `700 / 700`
- `autosave status 200`: `3.500 / 3.500`
- `finish exam status 200`: `700 / 700`
- `final score returned`: `700 / 700`

### 4.2 Latensi per Tahap Transaksi & HTTP Keseluruhan

| Metrik | Min | Avg | Median (`p50`) | `p(90)` | `p(95)` | Max |
| :--- | ---: | ---: | ---: | ---: | ---: | ---: |
| **`login_latency`** | `69 ms` | `74,90 ms` | `74 ms` | `78 ms` | `80,05 ms` | `117 ms` |
| **`start_exam_latency`** | `28 ms` | `47,18 ms` | `38 ms` | `58 ms` | `84,05 ms` | `434 ms` |
| **`answer_save_latency`** | `16 ms` | `26,02 ms` | `22 ms` | `30 ms` | `36 ms` | `744 ms` |
| **`finish_exam_latency`** | `57 ms` | `100,06 ms` | `81 ms` | `127,10 ms` | `180,30 ms` | `858 ms` |
| **`http_req_duration` (total)** | `15,84 ms` | `43,72 ms` | `25,87 ms` | `77,78 ms` | `88,51 ms` | `858,34 ms` |
| `http_req_waiting` (TTFB server) | `15,60 ms` | `43,46 ms` | `25,61 ms` | `77,54 ms` | `88,16 ms` | `858,14 ms` |
| `http_req_connecting` | `0 ms` | `0,04 ms` | `0 ms` | `0,21 ms` | `0,26 ms` | `12,21 ms` |

### 4.3 Throughput & Jaringan

| Metrik | Nilai Terukur |
| :--- | :--- |
| `students_logged_in` | `700` (`3,44/s`) |
| `answers_saved` | `3.500` (`17,19/s`) |
| `exams_completed` | `700` (`3,44/s`) |
| `http_reqs` | `5.600` (`27,50 req/s`) |
| `data_received` | `12,23 MB` (`60,04 kB/s`) |
| `data_sent` | `2,26 MB` (`11,11 kB/s`) |

---

## 5. Konsumsi Resource Container pada Puncak 700 VUs

Snapshot `docker stats --no-stream` diambil pada jendela puncak **700/700 VUs** (sekitar `1m54,5s / 3m20,0s`, `11.935` iterasi selesai, `0` interrupted):

| Container | CPU % (Snapshot) | Mem Usage / Limit | Mem % | Net I/O | Block I/O | PIDs |
| :--- | ---: | ---: | ---: | ---: | ---: | ---: |
| `cbtv2_200k-web-1` (Nginx) | `0,29%` | `14,59 MiB / 3,803 GiB` | `0,37%` | `23,7 MB / 26,8 MB` | `9,7 MB / 8,19 kB` | `9` |
| `cbtv2_200k-app-1` (PHP-FPM) | `0,00%` | `159,30 MiB / 3,803 GiB` | `4,09%` | `59 MB / 46,2 MB` | `6,47 MB / 3,37 MB` | `33` |
| `cbtv2_200k-redis-1` (Redis) | `0,48%` | `18,16 MiB / 3,803 GiB` | `0,47%` | `8,59 MB / 10,7 MB` | `31,6 MB / 0 B` | `6` |
| `cbtv2_200k-db-1` (MySQL 8) | `0,61%` | `607,80 MiB / 3,803 GiB` | `15,61%` | `17,5 MB / 41,4 MB` | `105 MB / 481 MB` | `53` |
| *Subtotal Stack Server* | — | **`~799,85 MiB`** | **`~20,54%`** | — | — | `101` |
| `cbtv2_200k-k6-run-*` (Load Gen) | `4,48%` | `809,80 MiB / 3,803 GiB` | `20,80%` | `13,3 MB / 3,6 MB` | `12,7 MB / 0 B` | `14` |

> **Catatan pembacaan `CPU %`:** `docker stats --no-stream` mencatat sampel sesaat di antara jeda *think-time* VU k6 (`sleep` 1–4 detik per langkah), sehingga menunjukkan angka rendah. Sementara jumlah worker PHP-FPM (`33 PIDs` vs batas `160`), koneksi MySQL (`53 PIDs` vs `--max-connections=500`), dan total RAM stack (`~800 MiB`) menunjukkan kapasitas masih sangat longgar.

---

## 6. Batasan Pengujian & Catatan Kesiapan VPS

1. **Ruang lingkup endpoint:** Benchmark ini menguji alur API ujian (`LoadTestController` JSON endpoints) yang mensimulasikan autentikasi, mulai ujian, penulisan jawaban ke MySQL, cache Redis, serta penilaian akhir. Pengujian ini **tidak** me-render ulang HTML penuh Livewire/Blade beserta aset gambar soal pada tiap request; pada UI nyata, arsitektur offline-first (`localStorage` + batch/debounced sync) membantu menahan trafik agar tetap ringan di sisi server.
2. **Jumlah soal per ujian simulasi:** Seed bawaan menggunakan `5` butir soal per siswa (`3.500` autosave total) dengan waktu pikir `2–4s`. Pada ujian nyata (misalnya `40–50` soal selama `60–90` menit), frekuensi klik siswa tersebar lebih panjang, namun lonjakan paling kritis tetap pada **detik-detik login & klik "Mulai Ujian" serentak**, yang pada benchmark ini tetap mencatat `login p(95) = 80,05 ms` dan `start-exam p(95) = 84,05 ms`.
3. **Proyeksi ke VPS 4 Core / 8 GB RAM maupun 8 Core / 14 GB RAM:** Karena simulasi 700 siswa aktif berhasil lolos `0%` error dengan `p(95) < 90 ms` di lingkungan Docker Engine **8 vCPU / 3,803 GiB RAM** menggunakan total footprint stack `~800 MiB`, spesifikasi target VPS **8 Core / 14 GB RAM** (maupun **4 Core / 8 GB RAM** dengan Nginx + PHP-FPM OPcache + Redis + MySQL tuning serupa `docker/php/www.conf` dan `docker-compose.loadtest.yml`) memiliki margin RAM dan koneksi yang memadai untuk menampung **700 siswa serentak**.

---

## 7. Status Cleanup Pasca-Uji

Setelah hasil dan statistik selesai diambil:
- Data uji beban dibersihkan dengan `php artisan cbt:prepare-load-test --cleanup` (`700` akun siswa k6, `Kelas Simulasi 1K`, `Simulasi Ujian Massal 1.000 Siswa`, dan `users.json` dihapus).
- Stack container uji beban dimatikan dengan `docker compose -f docker-compose.loadtest.yml down` agar RAM host kembali bebas.
