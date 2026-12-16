# Laporan Uji Beban: 350 Siswa Konkuren (4 vCPU & 4 GB RAM Tanpa Redis)

**Tanggal Pengujian:** 17 Desember 2026  
**Skenario:** Simulasi 350 Siswa Konkuren (`tests/k6/06-exam-simulation-350.js`)  
**Arsitektur:** Docker Compose terisolasi tanpa Redis (`docker-compose.loadtest-4c4g-noredis.yml`)  
**File Hasil Mentah (JSON):** `tests/k6/data/summary-350.json`

---

## 1. Spesifikasi Lingkungan & Alokasi Resource (Total 4 vCPU / 4 GB RAM)

| Service | Image | vCPU | RAM Limit | Konfigurasi Utama |
| :--- | :--- | :---: | :---: | :--- |
| **`app`** (PHP-FPM) | `cbtv2_200k-app:latest` | `2.00` | `1536 MiB` (1.5 GiB) | `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `CBT_SHARED_CACHE=false` |
| **`db`** (MySQL 8.0) | `mysql:8.0` | `1.50` | `2048 MiB` (2.0 GiB) | `--max-connections=250`, `--innodb-buffer-pool-size=768M` |
| **`web`** (Nginx) | `cbtv2_200k-web:latest` | `0.50` | `512 MiB` | Reverse proxy port `8010:80` |
| **Total Alokasi** | — | **4.00 vCPU** | **4096 MiB (4 GB)** | **Tanpa Redis** |

---

## 2. Profil Beban k6 (1m 55s, 350 VUs)

- **Ramp-up:** `10s` -> 100 VUs, `20s` -> 350 VUs
- **Sustained Peak:** `60s` @ 350 VUs
- **Ramp-down:** `15s` -> 100 VUs, `10s` -> 0 VUs
- **Alur Per Siswa:** Login -> Start Exam (`SIM1K`) -> 5x Autosave Jawaban -> Finish Exam

---

## 3. Hasil Metrik k6 (`summary-350.json`)

| Metrik | Hasil | Ambang Batas / Target | Status |
| :--- | :---: | :---: | :---: |
| **Total Checks Lulus** | **100.00%** (3.850 / 3.850) | 100% | PASS |
| **HTTP Request Failed** | **0.00%** (0 / 2.800) | `< 5%` | PASS |
| **Simulation Errors** | **0.00%** | `< 5%` | PASS |
| **Siswa Login Berhasil** | **350 / 350** | 350 | PASS |
| **Jawaban Tersimpan (Autosave)** | **1.750 / 1.750** | 1.750 | PASS |
| **Ujian Selesai (Finish)** | **350 / 350** | 350 | PASS |
| **Total Iterasi** | **6.484** (54.25 iterasi/dtk) | — | — |
| **Throughput HTTP** | **23.43 req/dtk** (2.800 req) | — | — |

### Rincian Latensi (ms / s)

| Endpoint / Metrik | Min | Avg | Median (p50) | p(90) | p(95) | Max |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **`http_req_duration` (Global)** | `16.75 ms` | `597.89 ms` | `71.44 ms` | `1.90 s` | **`2.78 s`** | `9.58 s` |
| **`login_latency`** | `67 ms` | `1.334,09 ms` | `79.50 ms` | `5.095,40 ms` | **`6.107,35 ms`** | `9.589 ms` |
| **`start_exam_latency`** | `35 ms` | `601.82 ms` | `49.00 ms` | `2.182,30 ms` | **`2.936,95 ms`** | `4.475 ms` |
| **`answer_save_latency`** | `17 ms` | `420.99 ms` | `27.00 ms` | `1.498,40 ms` | **`1.937,00 ms`** | `4.270 ms` |
| **`finish_exam_latency`** | `51 ms` | `744.50 ms` | `102.00 ms` | `2.670,70 ms` | **`3.627,95 ms`** | `5.643 ms` |

---

## 4. Penggunaan Resource pada Puncak 350 VU (`docker stats --no-stream`)

Diambil saat beban puncak 350 VU berlangsung:

| Container | CPU % | Mem Usage / Limit | Mem % | Net I/O | Block I/O |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **`cbtv3-app-1`** | `78.72%` | `446.4 MiB / 1.5 GiB` | `29.06%` | `23.8 MB / 14.3 MB` | `1.41 MB / 61.4 kB` |
| **`cbtv3-db-1`** | `28.25%` | `572.5 MiB / 2 GiB` | `27.96%` | `8.2 MB / 20.7 MB` | `721 kB / 30 MB` |
| **`cbtv3-web-1`** | `3.51%` | `10.39 MiB / 512 MiB` | `2.03%` | `7.91 MB / 9.3 MB` | `12.3 kB / 8.19 kB` |
| **Total Stack (App+DB+Web)** | — | **~1.029,3 MiB / 4 GiB** | **~25.1%** | — | — |

---

## 5. Kesimpulan & Analisis Kapasitas

Pada **350 siswa serentak** dengan **4 vCPU & 4 GB RAM tanpa Redis**:
1. **100% Berhasil Tanpa Error:** Seluruh 2.800 HTTP request dan 3.850 checks lolos (`0.00%` error); semua 350 siswa selesai ujian.
2. **RAM Masih Sangat Aman:** Total pemakaian RAM stack hanya **~1.029 MiB** (~25,1% dari 4 GB).
3. **CPU App Mulai Tertekan di Puncak:** CPU `app` naik ke **78,72%** (limit `2.00 vCPU`) akibat login serentak (`bcrypt` hashing) dan I/O session/cache berbasis `file`, sehingga latensi `p(95)` melonjak (login `p(95)` 6,11 detik; autosave `p(95)` 1,94 detik; median tetap cepat 27–102 ms).
4. **Rekomendasi:** Untuk **150 siswa harian**, 4 vCPU / 4 GB tanpa Redis sangat ideal (`p(95)` 90 ms). Jika harus melayani **350+ siswa masuk bersamaan dalam hitungan detik**, disarankan mengaktifkan **Redis** atau menerapkan masuk ujian bertahap/gelombang agar lonjakan CPU login tidak menumpuk.
