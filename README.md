# Aplikasi CBT (Computer Based Test) Terpadu

Aplikasi **CBT (Computer Based Test)** modern berbasis **Laravel 13**, **Livewire v4**, dan **Tailwind CSS v4** untuk pelaksanaan asesmen sekolah secara aman, cepat, dan terintegrasi penuh. Mendukung **6 tipe butir soal** (termasuk **Penjodohan / Matching Pairs**), **Soal Dinamis (Angka Berbeda per Siswa)**, rumus sains **LaTeX KaTeX + mhchem**, gambar soal & opsi terkompresi WebP, impor massal **Microsoft Word (`.docx`) & Paste Word**, modul multibahasa & aksara daerah (**Mulok**), dokumen administrasi ujian siap cetak **A4**, proteksi browser **anti-cheat**, serta arsitektur **Adaptive Cache** & paket deploy **Debian VHD / LAN**.

<p align="center">
  <a href="https://cbtdemo.willyrw.my.id"><strong>🌐 Live Demo: cbtdemo.willyrw.my.id</strong></a>
  &nbsp;&bull;&nbsp;
  <a href="https://wa.me/6285655845721?text=Halo%2C%20saya%20tertarik%20dengan%20Aplikasi%20CBT%20Terpadu"><strong>📲 Hubungi WhatsApp: +62 856-5584-5721</strong></a>
</p>

> **Akses Demo & Pemesanan:**
> - **Live Demo Aplikasi:** [https://cbtdemo.willyrw.my.id](https://cbtdemo.willyrw.my.id) *(tersedia fitur Quick-Login untuk mencoba role Admin, Guru, dan Siswa secara langsung)*
> - **Konsultasi / WhatsApp:** [+62 856-5584-5721 (`wa.me/6285655845721`)](https://wa.me/6285655845721)

---

## Daftar Isi

1. [Fitur Unggulan](#fitur-unggulan)
2. [Pratinjau Antarmuka](#pratinjau-antarmuka)
3. [Tech Stack](#tech-stack)
4. [Prasyarat Sistem](#prasyarat-sistem)
5. [Panduan Instalasi Cepat](#panduan-instalasi-cepat)
6. [Akun Pengguna Bawaan (Seeder)](#akun-pengguna-bawaan-seeder)
7. [Alur Operasional Berdasarkan Role](#alur-operasional-berdasarkan-role)
8. [Dokumen Administrasi Siap Cetak (A4)](#dokumen-administrasi-siap-cetak-a4)
9. [Sistem Keamanan & Anti-Cheat](#sistem-keamanan--anti-cheat)
10. [Optimasi Server, Adaptive Cache & Deployment VHD](#optimasi-server-adaptive-cache--deployment-vhd)
11. [Pengujian Otomatis & Kualitas Kode](#pengujian-otomatis--kualitas-kode)
12. [Dokumentasi Pendukung & Kontak](#dokumentasi-pendukung--kontak)

---

## Fitur Unggulan

- **Multi-Role Terisolasi Sepenuhnya**: Tiga hak akses terpisah (**Admin**, **Guru**, **Siswa**) dengan layout khusus masing-masing, middleware RBAC, breadcrumb dinamis, dan sidebar responsif.
- **Soal Dinamis (Angka Berbeda per Siswa)** *(Baru)*:
  - Guru cukup menyusun **1 template soal** dengan variabel parameter (`{{a}}`, `{{b}}`) dan ekspresi matematika aman (`+ - * / % ^`, `sqrt`, `abs`, `round`, `floor`, `ceil`, `gcd`, `lcm`, `sin_deg`, `cos_deg`, `tan_deg`, dll.) tanpa `eval`.
  - Setiap siswa memperoleh kombinasi angka unik yang tersimpan persisten per attempt (`exam_answers.rendered_params` & `expected_answer`) sehingga konsisten saat refresh/resume maupun audit koreksi.
  - Validator editor otomatis menjalankan simulasi acak sebelum simpan dan **mencegah dua opsi Pilihan Ganda menghasilkan nilai jawaban yang kembar**.
  - Mendukung panduan cara penggunaan interaktif, tombol **Sisipkan Variabel Cepat**, dan tombol **Acak Sampel** di panel pratinjau KaTeX.
- **6 Tipe Butir Soal Standar AKM dengan Bobot Mandiri**:
  1. **Pilihan Ganda** (PG Tunggal + dukungan lampiran gambar pada soal & opsi)
  2. **Pilihan Ganda Kompleks** (Multi-jawaban + opsi bergambar)
  3. **Benar / Salah**
  4. **Penjodohan (*Matching Pairs*)**: 2 kolom interaktif + pengecoh kanan + penilaian proporsional otomatis
  5. **Isian Singkat** (Evaluasi otomatis case-insensitive, multi-variasi kunci, ortografi multinasional, serta toleransi angka desimal `,` / `.` untuk soal dinamis)
  6. **Essay / Uraian** (Koreksi manual guru dengan angka ter-render sesuai lembar siswa)
- **Dukungan Formula KaTeX & mhchem + Modul Mulok**:
  - Notasi Matematika/Fisika (`$...$`, `$$...$$`, `\(...\)`) dan Reaksi Kimia (`\ce{...}`) lengkap dengan pratinjau real-time.
  - Keyboard cepat karakter **Basa Jawa (Aksara Jawa Hanacaraka)**, **Bahasa Arab**, **Jepang (Hiragana/Katakana)**, **Jerman**, dan **Prancis**.
- **Impor Soal Cerdas (Word `.docx`, Paste Word, & Excel)**:
  - Impor soal massal langsung dari **Microsoft Word (`.docx`)** (ekstrak gambar otomatis ke WebP), **Smart Paste 1 Soal / Massal**, maupun **Excel (`.xlsx`)**.
  - Mendukung `Ctrl+V` langsung tempel gambar dari clipboard pada editor pertanyaan maupun opsi jawaban.
- **UI Customizer Langsung**: Pilihan **Sidebar/Navbar** (*Floating Glass* / *Docked*), **Sudut Kartu**, **Latar Kanvas**, dan **Light / Dark Mode** yang tersimpan di browser.
- **Penerbitan & Cetak Kartu Peserta + Administrasi Ujian (A4)**:
  - Generator Nomor Peserta massal, cetak Kartu Peserta A4 (logo, pas foto, NISN, QR/info login, toggle password), Berita Acara, Daftar Hadir zig-zag, dan Naskah Soal (1 atau 2 kolom booklet).
- **Anti-Cheat Ramah Pengawas ("Izinkan Lanjut" & Bulk Unlock)**:
  - Pelanggaran terkunci aman di server; pengawas dapat membuka blokir satuan/massal memakai **token aktif yang sama**, serta mengirim pengumuman **Broadcast** real-time ke layar peserta.
- **Manajemen Kenaikan Kelas, Kelulusan, & Identitas Sekolah**: Pindah rombel massal berpaginasi, proses alumni, kustomisasi logo/kepala sekolah/zona waktu (WIB/WITA/WIT).

---

## Pratinjau Antarmuka

| Dashboard Admin | Editor Soal & KaTeX | Ruang Ujian Siswa |
|---|---|---|
| ![Dashboard Admin](screenshots/desktop/admin/01_admin_dashboard.png) | ![Editor Soal](screenshots/desktop/guru/03_guru_buat_soal_baru.png) | ![Ruang Ujian Siswa](screenshots/desktop/siswa/03_siswa_ruang_ujian.png) |

| Soal Penjodohan | Monitoring Pengawas | Cetak Kartu Peserta A4 |
|---|---|---|
| ![Soal Penjodohan](screenshots/desktop/siswa/03_siswa_ruang_ujian_soal6_penjodohan.png) | ![Monitoring Pengawas](screenshots/desktop/guru/07_guru_monitoring_ujian.png) | ![Kartu Peserta](screenshots/desktop/admin/09_admin_cetak_kartu_peserta.png) |

---

## Tech Stack

| Komponen | Spesifikasi & Library |
|---|---|
| **Backend Framework** | Laravel 13 (PHP >= 8.3) |
| **Reactivity Engine** | Livewire v4.4 + Alpine.js |
| **Styling & Build Tools** | Tailwind CSS v4 + Vite (Zero CDN saat runtime) |
| **Formula & Dialog** | KaTeX + mhchem + SweetAlert2 (npm) |
| **Spreadsheet & PDF** | Maatwebsite Laravel Excel v4 (`.xlsx`, `.csv`) + `barryvdh/laravel-dompdf` v3.1 |
| **Optimasi Gambar** | Intervention Image v4 (auto-scale & konversi WebP) |
| **Database** | MySQL 8 / MariaDB 10.4+ (Produksi/Dev) & SQLite `:memory:` (Testing) |
| **Testing & Style** | PHPUnit 12 (198 Tests, 1096 Assertions) & Laravel Pint |

---

## Prasyarat Sistem

- **PHP** >= 8.3 (ekstensi: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`/`imagick`, `zip`, `bcmath`, `intl`; opsional `redis` untuk server produksi)
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM** >= 9.x
- **MySQL** >= 8.0 / **MariaDB** >= 10.4

> 📖 **Dokumentasi Lengkap:**  
> Panduan instalasi rinci tersedia di **[docs/PANDUAN_INSTALASI.md](docs/PANDUAN_INSTALASI.md)** dan optimasi server produksi di **[docs/SERVER_OPTIMIZATION.md](docs/SERVER_OPTIMIZATION.md)**.

---

## Panduan Instalasi Cepat

### 1. Clone Repository & Masuk ke Folder
```bash
git clone https://github.com/willyrahmaw/cbt-exam.git
cd cbt-exam
```

### 2. Pasang Dependensi Backend & Frontend
```bash
composer install
npm install
```

### 3. Konfigurasi Lingkungan (`.env`)
```bash
cp .env.example .env
php artisan key:generate
```
Sesuaikan koneksi database pada `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cbtv2
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasi, Symlink Storage, & Seeder
```bash
php artisan migrate --seed
php artisan storage:link
```
*(Untuk deployment produksi bersih hanya akun Admin tanpa data dummy, gunakan `php artisan db:seed --class=AdminOnlySeeder`. Untuk simulasi data skala besar, tersedia `BulkDataSeeder`.)*

### 5. Kompilasi Aset Frontend & Jalankan Server
```bash
npm run build
php artisan serve
```
Buka browser pada `http://127.0.0.1:8000` *(atau akses demo online di **[https://cbtdemo.willyrw.my.id](https://cbtdemo.willyrw.my.id)**)*.

---

## Akun Pengguna Bawaan (Seeder)

Semua akun bawaan dari `DatabaseSeeder` menggunakan password: **`password`**

### 1. Administrator
- **Nama**: `Prabu Siliwangi (Administrator)`
- **Email**: `admin@cbt.com`
- **Nomor Induk**: `ADM001`

### 2. Guru Pengampu Mata Pelajaran
| Nama Guru | Mata Pelajaran | Email | NIP / Nomor Induk |
|---|---|---|---|
| Raden Panji Asmarabangun, M.Pd. | Matematika Terpadu (MTK) | `guru.matematika@cbt.com` | `198501012010011001` |
| Dayang Sumbi, S.Si. | Fisika Eksperimental (FIS) | `guru.fisika@cbt.com` | `198802022012012002` |
| Dewi Sri Pohaci, M.Sc. | Kimia Analitik (KIM) | `guru.kimia@cbt.com` | `198203032008011003` |
| Patih Gajah Mada, M.Pd. | Bahasa & Sastra Indonesia (BIN) | `guru.bahasa@cbt.com` | `198004042005011004` |
| Madame Antoinette Dewi, M.Pd. | Bahasa & Sastra Prancis (FRA) | `guru.prancis@cbt.com` | `198705052014012005` |
| Ki Ageng Suryomentaram, S.Pd. | Basa & Sastra Jawa (JAW) | `guru.jawa@cbt.com` | `198406062009011006` |
| Herr Johann Bach, M.Pd. | Bahasa & Sastra Jerman (DEU) | `guru.jerman@cbt.com` | `198607072011011007` |
| Sensei Kenji Takahashi, M.Ed. | Bahasa & Sastra Jepang (JPN) | `guru.jepang@cbt.com` | `198808082012011008` |

### 3. Siswa (12 Siswa Awal pada X/XI/XII MIPA 1)
| Nama Siswa | Kelas | Email | NISN | Nomor Peserta |
|---|---|---|---|---|
| Sangkuriang | X MIPA 1 | `siswa1@cbt.com` | `0012345671` | `CBT26-0001` |
| Timun Mas | X MIPA 1 | `siswa2@cbt.com` | `0012345672` | `CBT26-0002` |
| Bawang Putih | X MIPA 1 | `siswa3@cbt.com` | `0012345673` | `CBT26-0003` |
| Malin Kundang | XI MIPA 1 | `siswa4@cbt.com` | `0012345674` | `CBT26-0004` |
| Roro Jonggrang | XII MIPA 1 | `siswa5@cbt.com` | `0012345675` | `CBT26-0005` |
| Siswa Lain (`siswa6` s.d. `siswa12`) | X / XI / XII MIPA 1 | `siswa6@cbt.com` s.d. `siswa12@cbt.com` | `0012345676` s.d. `0012345682` | `CBT26-0006` s.d. `CBT26-0012` |

---

## Alur Operasional Berdasarkan Role

### 1. Administrator
- Mengelola master data kelas, mata pelajaran, modul Mulok, penugasan guru-mapel, dan pengguna (CRUD + import Excel/CSV).
- Menata kenaikan kelas & kelulusan alumni berpaginasi.
- Mengenerate nomor peserta & mencetak kartu ujian massal A4.
- Memantau seluruh ujian aktif di **Monitoring Ujian Global** dan mengunduh rekap nilai.

### 2. Guru Pengampu / Pengawas
- Menyusun bank soal statis maupun **Soal Dinamis (angka acak per siswa)** atau impor massal lewat **Word (`.docx`) / Smart Paste / Excel (`.xlsx`)** lengkap dengan pratinjau KaTeX.
- Menjadwalkan ujian (durasi, jadwal, KKM, acak soal/opsi, poin override, anti-cheat toggle, token 6 digit).
- Memantau peserta real-time, menyiarkan **Broadcast**, klik **Izinkan Lanjut** satuan/massal, mengoreksi essay, dan mencetak dokumen ujian A4.

### 3. Siswa Peserta Ujian
- Masuk memakai Email, NISN, atau Nomor Peserta.
- Mengerjakan 6 tipe soal termasuk **Penjodohan** dan **Soal Dinamis** dengan angka unik per siswa.
- Autosave jawaban + buffer darurat `localStorage` (*offline failover*), timer server-side, penanda ragu-ragu, aksesibilitas ukuran font & kontras tinggi, serta cetak kartu peserta mandiri.

---

## Dokumen Administrasi Siap Cetak (A4)

```text
resources/views/print/
├── berita-acara.blade.php  # Berita Acara (Kop Surat, Rekap Kehadiran, Log Pelanggaran, Pengesahan 3 Pihak)
├── daftar-hadir.blade.php  # Daftar Hadir Peserta (Presensi Zig-Zag, Pengesahan Pengawas & KS)
├── kartu-peserta.blade.php # Kartu Peserta Ujian Grid A4 (Logo Sekolah, Pas Foto, Nomor Peserta & Login Info)
└── naskah-soal.blade.php   # Naskah Ujian (Pilihan 1 Kolom / 2 Kolom Booklet, Formula KaTeX & Sampel Dinamis)
```

---

## Sistem Keamanan & Anti-Cheat

1. **Fullscreen Enforcement**: Ujian berjalan dalam mode layar penuh berbasis user gesture.
2. **Deteksi Pelanggaran Multi-Aspek**: Memantau `visibilitychange`, `window.onblur`, keluar fullscreen (`ESC`), klik kanan, DevTools (`F12`, `Ctrl+Shift+I/J/C`), `Ctrl+U`, `Ctrl+S`, dan copy/cut/paste.
3. **Penegakan Server-Side & Device Binding**: Setiap pelanggaran dicatat di `exam_activity_logs`; bila melebihi batas kuota, attempt terkunci (`dilanggar`) dan sesi terikat pada `device_id`.

---

## Optimasi Server, Adaptive Cache & Deployment VHD

- **Adaptive Cache (`App\Support\AdaptiveCache` & `config/cbt.php`)**: Otomatis memakai in-memory `array` di lokal dan langsung mengaktifkan shared cache lintas request saat `.env` produksi menggunakan `redis`, `memcached`, `octane`, atau `file`.
- **Cache Paket Soal (`App\Services\ExamQuestionCache`)**: Caching bundle soal per `ujian_id` tanpa membocorkan kunci jawaban maupun data acak per siswa.
- **Siap VirtualBox / LAN Sekolah (`deploy/debian-vhd/`)**: Dilengkapi script `setup-vhd.sh` & sinkronisasi IP otomatis (`cbt-sync-ip.sh`) beserta `.env.vhd.example` agar mudah dijalankan offline di jaringan lab komputer sekolah.

---

## Pengujian Otomatis & Kualitas Kode

```bash
# Menjalankan seluruh rangkaian pengujian (198 tests, 1096 assertions)
php artisan test

# Menjalankan pengujian modul tertentu
php artisan test tests/Feature/DynamicQuestionTest.php
php artisan test --filter=PenjodohanQuestionTest
php artisan test --filter=PerformanceOptimizationTest
php artisan test --filter=AntiCheatTest

# Cek format kode standar Laravel Pint
./vendor/bin/pint --test

# Kompilasi aset produksi (Tailwind v4 + KaTeX + SweetAlert2)
npm run build
```

---

## Dokumentasi Pendukung & Kontak

Seluruh panduan tersedia di direktori [`docs/`](docs/):
1. **[Panduan Instalasi](docs/PANDUAN_INSTALASI.md)** & **[Infrastruktur Server/LAN](docs/PANDUAN_INSTALASI_SERVER.md)**
2. **[Optimasi Server Produksi](docs/SERVER_OPTIMIZATION.md)**
3. **[SOP Pelaksanaan Ujian CBT](docs/SOP_PELAKSANAAN_UJIAN.md)**
4. **[Buku Panduan Pengguna](docs/PANDUAN_PENGGUNA.md)** (tersedia juga versi PDF di folder `docs/`)

### Butuh Demo Khusus / Instalasi Sekolah?
- 🌐 **Live Demo:** [https://cbtdemo.willyrw.my.id](https://cbtdemo.willyrw.my.id)
- 📱 **WhatsApp:** [+62 856-5584-5721](https://wa.me/6285655845721)
