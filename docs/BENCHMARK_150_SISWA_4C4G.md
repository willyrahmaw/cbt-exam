# Laporan Uji Beban: 150 Siswa Konkuren (4 vCPU & 4 GB RAM Tanpa Redis)

**Tanggal Pengujian:** 17 Desember 2026  
**Skenario:** Simulasi Ujian Harian Maksimal 150 Siswa Konkuren (`tests/k6/05-exam-simulation-150.js`)  
**Arsitektur:** Docker Compose terisolasi tanpa Redis (`docker-compose.loadtest-4c4g-noredis.yml`)  
**File Hasil Mentah (JSON):** `tests/k6/data/summary-150.json`

---

## 1. Spesifikasi Lingkungan & Alokasi Resource (Total 4 vCPU / 4 GB RAM)

| Service | Image | vCPU | RAM Limit | Konfigurasi Utama |
| :--- | :--- | :---: | :---: | :--- |
| **`app`** (PHP-FPM) | `cbtv2_200k-app:latest` | `2.00` | `1536 MiB` (1.5 GiB) | `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `CBT_SHARED_CACHE=false` |
| **`db`** (MySQL 8.0) | `mysql:8.0` | `1.50` | `2048 MiB` (2.0 GiB) | `--max-connections=250`, `--innodb-buffer-pool-size=768M` |
| **`web`** (Nginx) | `cbtv2_200k-web:latest` | `0.50` | `512 MiB` | Reverse proxy port `8010:80` |
| **Total Alokasi** | — | **4.00 vCPU** | **4096 MiB (4 GB)** | **Tanpa Redis** |

---

## 2. Profil Beban k6 (1m 50s, 150 VUs)

- **Ramp-up:** `10s` -> 50 VUs, `15s` -> 150 VUs
- **Sustained Peak:** `60s` @ 150 VUs
- **Ramp-down:** `15s` -> 50 VUs, `10s` -> 0 VUs
- **Alur Per Siswa:** Login -> Start Exam (`SIM1K`) -> 5x Autosave Jawaban -> Finish Exam

---

## 3. Hasil Metrik k6 (`summary-150.json`)

| Metrik | Hasil | Ambang Batas / Target | Status |
| :--- | :---: | :---: | :---: |
| **Total Checks Lulus** | **100.00%** (1.650 / 1.650) | 100% | PASS |
| **HTTP Request Failed** | **0.00%** (0 / 1.200) | `< 5%` | PASS |
| **Simulation Errors** | **0.00%** | `< 5%` | PASS |
| **Siswa Login Berhasil** | **150 / 150** | 150 | PASS |
| **Jawaban Tersimpan (Autosave)** | **750 / 750** | 750 | PASS |
| **Ujian Selesai (Finish)** | **150 / 150** | 150 | PASS |
| **Total Iterasi** | **2.848** (25.15 iterasi/dtk) | — | — |
| **Throughput HTTP** | **10.60 req/dtk** (1.200 req) | — | — |

### Rincian Latensi (ms)

| Endpoint / Metrik | Avg | Median | p(90) | p(95) | Max |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **`http_req_duration` (Global)** | `41.76 ms` | `26.58 ms` | `82.99 ms` | **`90.30 ms`** | `144.23 ms` |
| **`login_latency`** | `80.22 ms` | `77.00 ms` | `94.10 ms` | **`99.55 ms`** | `123.00 ms` |
| **`start_exam_latency`** | `47.49 ms` | `45.00 ms` | `56.20 ms` | **`67.85 ms`** | `145.00 ms` |
| **`answer_save_latency`** | `24.87 ms` | `24.00 ms` | `29.00 ms` | **`32.00 ms`** | `80.00 ms` |
| **`finish_exam_latency`** | `84.52 ms` | `83.00 ms` | `97.10 ms` | **`103.00 ms`** | `140.00 ms` |

---

## 4. Penggunaan Resource pada Puncak 150 VU (`docker stats --no-stream`)

Diambil saat beban puncak 150 VU berlangsung:

| Container | CPU % | Mem Usage / Limit | Mem % | Net I/O | Block I/O |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **`cbtv3-app-1`** | `0.00%` | `172.1 MiB / 1.5 GiB` | `11.20%` | `11.9 MB / 6.86 MB` | `23.5 MB / 741 kB` |
| **`cbtv3-db-1`** | `6.09%` | `625.2 MiB / 2 GiB` | `30.53%` | `4.06 MB / 10.5 MB` | `105 MB / 395 MB` |
| **`cbtv3-web-1`** | `0.00%` | `18.11 MiB / 512 MiB` | `3.54%` | `78.6 MB / 120 MB` | `9.97 MB / 8.19 kB` |
| **Total Stack (App+DB+Web)** | — | **~815.4 MiB / 4 GiB** | **~19.9%** | — | — |

---

## 5. Kesimpulan

Server dengan spesifikasi **4 vCPU & 4 GB RAM tanpa Redis** sangat memadai dan stabil untuk penggunaan ujian harian hingga **150 siswa konkuren**:
1. **Zero Error:** 1.200 HTTP request dan 1.650 checks selesai **100% berhasil (0.00% error)**.
2. **Sangat Responsif:** Latensi `p(95)` keseluruhan berada di **90.30 ms** dan simpan jawaban (`p(95)`) hanya **32 ms** (jauh di bawah ambang batas 2.500 ms).
3. **Konsumsi Memori Rendah:** Total pemakaian RAM oleh `app` + `db` + `web` saat puncak 150 VU hanya sekitar **815 MiB** (~20% dari 4 GB), sehingga masih menyisakan headroom RAM dan CPU yang sangat lega.
