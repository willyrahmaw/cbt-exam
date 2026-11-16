# Aplikasi CBT (Computer Based Test) Terpadu

Aplikasi **CBT (Computer Based Test)** modern berbasis **Laravel 13**, **Livewire v4**, dan **Tailwind CSS v4** yang dirancang untuk mendukung pelaksanaan asesmen sekolah secara aman, terukur, dan terintegrasi penuh. Mendukung soal sains dengan notasi matematika, fisika, dan kimia (rumus LaTeX KaTeX + mhchem), 5 tipe butir soal dengan pembobotan poin fleksibel, koreksi essay interaktif dengan rekam jejak anti-cheat, dokumen administrasi ujian siap cetak A4, serta proteksi keamanan browser murni.

---

## Daftar Isi

1. [Fitur Unggulan](#fitur-unggulan)
2. [Tech Stack](#tech-stack)
3. [Prasyarat Sistem](#prasyarat-sistem)
4. [Panduan Instalasi Cepat](#panduan-instalasi-cepat)
5. [Akun Pengguna Bawaan (Seeder)](#akun-pengguna-bawaan-seeder)
6. [Alur Operasional Berdasarkan Role](#alur-operasional-berdasarkan-role)
   - [1. Role Administrator](#1-role-administrator)
   - [2. Role Guru Pengampu / Pengawas](#2-role-guru-pengampu--pengawas)
   - [3. Role Siswa Peserta Ujian](#3-role-siswa-peserta-ujian)
7. [Dokumen Administrasi Siap Cetak (A4)](#dokumen-administrasi-siap-cetak-a4)
8. [Sistem Keamanan & Anti-Cheat](#sistem-keamanan--anti-cheat)
9. [Optimasi Query & Performa Tinggi](#optimasi-query--performa-tinggi)
10. [Pengujian Otomatis & Kualitas Kode](#pengujian-otomatis--kualitas-kode)

---

## Fitur Unggulan

- **Multi-Role Terisolasi Sepenuhnya**: Tiga hak akses terpisah (**Admin**, **Guru**, **Siswa**) dengan layout terpisah, middleware role `EnsureRole`, dan sidebar navigasi berkategori yang responsif (desktop collapsible ke ikon, mobile drawer).
- **Dukungan Formula KaTeX & mhchem**: Mendukung penulisan rumus LaTeX inline (`$...$`), display block (`$$...$$`), serta notasi kimia (`\ce{...}`) dengan editor interaktif dan pratinjau langsung (*live preview*).
- **5 Tipe Butir Soal dengan Bobot Poin Mandiri**:
  1. **Pilihan Ganda** (PG Tunggal)
  2. **Pilihan Ganda Kompleks** (Multi-Opsi)
  3. **Benar / Salah**
  4. **Isian Singkat** (Evaluasi string otomatis, case-insensitive, mendukung multi-variasi kunci)
  5. **Essay / Uraian** (Koreksi manual oleh guru dengan batas nilai bobot soal)
- **Login Fleksibel 3 Format**: Pengguna dapat masuk menggunakan **Email**, **Nomor Induk** (NIP untuk guru, NISN untuk siswa), atau **Nomor Peserta Ujian** (misal: `CBT26-0001`).
- **Penerbitan & Cetak Kartu Peserta Ujian**:
  - Generator Nomor Peserta Massal dengan format prefix bebas (kustom), nomor awal, dan penyesuaian digit.
  - Kartu peserta fisik siap cetak format grid A4 (foto profil, nomor peserta, NISN, QR/Barcode visual, dan info login).
  - Opsi *live-toggle* tampilkan/sembunyikan Nomor Induk dan Password.
  - Siswa dapat mengunduh/mencetak kartu peserta mandiri langsung dari dashboard.
- **Dokumen Administrasi Ujian Resmi**:
  - **Berita Acara Pelaksanaan Ujian**: Lengkap dengan tabel rekaman pelanggaran anti-cheat dan lembar pengesahan 3 pihak (Proktor, Pengawas, Kepala Sekolah).
  - **Daftar Hadir Peserta**: Presensi presisi dengan kolom tanda tangan zig-zag dan ringkasan kehadiran.
  - **Naskah Soal Fisik**: Layout 1 Kolom (vertikal leluasa) atau 2 Kolom (hemat kertas format booklet/koran), opsi Master Kunci & Rubrik Pembahasan untuk guru/arsip arsip sekolah.
- **Anti-Cheat Ramah Pengawas (Fitur "Izinkan Lanjut" & Izin Ulang Berkali-kali)**:
  - **Multi-Resume Tanpa Batas**: Jika siswa terkunci oleh peringatan/pelanggaran browser (bahkan berkali-kali), guru atau admin pengawas dapat mengklik tombol **"Izinkan Lanjut"** di panel monitoring. Kuota toleransi pelanggaran otomatis di-reset (`violation_count = 0`) sehingga siswa tidak langsung terkunci lagi di detik pertama.
  - **Siswa Masuk dengan Token Sama**: Siswa dapat langsung masuk kembali menggunakan **token aktif yang sama di papan tulis** tanpa guru harus mengganti token satu kelas, dan seluruh jawaban sebelumnya tetap tersimpan utuh.
  - **Buka Sesi Kembali & Remedial Ulang**: Pengawas dapat membuka kembali sesi siswa yang sudah terlanjur berstatus `selesai` / `waktu_habis` (lembar jawaban utuh + garansi waktu minimal), atau mereset total pengerjaan (**"Ujian Ulang"**) dari nomor 1 untuk remedial.
  - **Izin Lanjut Massal (Bulk Unlock)**: Tersedia tombol satu-klik *"Izinkan Lanjut Semua Siswa Terkunci"* untuk membuka puluhan siswa sekaligus jika terjadi insiden listrik/jaringan.
- **Siaran Pengumuman Real-time (Broadcast)**: Guru dapat menyiarkan pesan/ralat soal ke seluruh layar siswa yang sedang aktif mengerjakan ujian.
- **Manajemen Kenaikan Kelas & Kelulusan**:
  - Pindah rombel massal antar-tingkat kelas dengan paginasi, pencarian siswa, dan penanganan siswa tinggal kelas hanya dengan satu klik.
  - Pemrosesan kelulusan tingkat akhir ke status alumni (arsip).
- **Kustomisasi Identitas Sekolah & Logo**:
  - Unggah logo sekolah resmi (`JPG`, `PNG`, `WebP`) di panel pengaturan CBT.
  - Logo otomatis tercetak di seluruh kop surat berita acara, daftar hadir, kartu peserta, naskah soal, dan header portal.
- **Komponen Searchable Select Global (`<x-searchable-select>`)**: Semua dropdown pilihan dilengkapi kotak pencarian instan tanpa perlu reload.

---

## Tech Stack

| Komponen | Spesifikasi & Library |
|---|---|
| **Backend Framework** | Laravel 13 (PHP 8.2+) |
| **Reactivity Engine** | Livewire v4 |
| **Styling & UI Design** | Tailwind CSS v4 (Solid Color Palette Tokens, Vite Build, Zero CDN) |
| **Notifikasi & Dialog** | SweetAlert2 (npm) |
| **Rumus Matematika & Sains** | KaTeX + modul mhchem + auto-render extension (npm) |
| **Import & Export Spreadsheet** | Maatwebsite / Laravel Excel v4 (.xlsx, .csv) |
| **Database** | MySQL (Produksi & Dev) / SQLite (Automated Testing Memory) |
| **Profil & Diagnostik** | Barryvdh Laravel Debugbar v4.4 (Dev only) |
| **Testing Suite** | PHPUnit (170 Feature Tests, 862 Assertions) |

---

## Prasyarat Sistem

Sebelum memulai instalasi, pastikan sistem telah terpasang:
- **PHP** >= 8.2 (dengan ekstensi: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`/`imagick`, `zip`, `bcmath`, `intl`)
- **Composer** >= 2.x
- **Node.js** >= 18.x dan **NPM** >= 9.x
- **MySQL Database Server** >= 8.0 / MariaDB >= 10.4

> 📖 **Panduan Lengkap & Spesifikasi Server:**  
> Untuk panduan instalasi mendalam step-by-step dari nol (termasuk Linux Nginx, Windows Laragon, tuning performa produksi 500+ siswa, dan troubleshooting), silakan baca: **[PANDUAN_INSTALASI.md](file:///c:/LiveEnv/www/cbtv2/docs/PANDUAN_INSTALASI.md)**.

---

## Panduan Instalasi Cepat (Quickstart)

### 1. Clone Repository & Masuk ke Folder
```bash
git clone https://github.com/username/cbtv2.git
cd cbtv2
```

### 2. Pasang Dependensi Backend & Frontend
```bash
composer install
npm install
```

### 3. Konfigurasi Lingkungan (.env)
Salin berkas konfigurasi lingkungan dan buat application key:
```bash
cp .env.example .env
php artisan key:generate
```
Sesuaikan kredensial koneksi database MySQL pada `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cbtv2
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Jalankan Migrasi & Seeder Skala Besar
Jalankan migrasi basis data beserta dataset realistis (15 kelas, 15 mapel, 18 guru, 300 siswa, 75 butir soal, dan 20 jadwal ujian):
```bash
php artisan migrate --seed
```

### 5. Kompilasi Aset Frontend (Tailwind + KaTeX + SweetAlert2)
Kompilasi aset menggunakan Vite:
```bash
npm run build
```
*(Gunakan `npm run dev` jika ingin menjalankan Vite development server dengan hot reloading).*

### 6. Jalankan Server Web Lokal
```bash
php artisan serve
```
Akses aplikasi melalui peramban web di: `http://127.0.0.1:8000`

---

## Akun Pengguna Bawaan (Seeder)

Semua akun seeder menggunakan kata sandi bawaan: **`password`**

### 1. Administrator
- **Email**: `admin@cbt.com`
- **Nomor Induk / Username**: `ADM001`
- **Role**: `admin`

### 2. Guru Pengampu Mata Pelajaran
| Nama Guru | Mata Pelajaran | Email | NIP / Nomor Induk |
|---|---|---|---|
| Budi Santoso, M.Pd. | Matematika (MTK) | `guru.matematika@cbt.com` | `198501012010011001` |
| Dewi Lestari, S.Si. | Fisika (FIS) | `guru.fisika@cbt.com` | `198802022012012002` |
| Hendra Wijaya, M.Sc. | Kimia (KIM) | `guru.kimia@cbt.com` | `198203032008011003` |
| Siti Aminah, S.Pd. | Bahasa Indonesia (BIN) | `guru.bahasa@cbt.com` | `198407122009022004` |
| Dr. Ratna Sari Dewi, M.Biomed. | Biologi (BIO) | `guru.biologi@cbt.com` | `198301152008012009` |
| Drs. Agus Setiawan, M.M. | Ekonomi (EKO) | `guru.ekonomi@cbt.com` | `197804202005011010` |
| Sarah Amelia Putri, M.Hum. | Bahasa Inggris (ING) | `guru.inggris@cbt.com` | `199006122015012011` |
| Ilham Pratama, S.Kom., M.T. | Informatika (INF) | `guru.informatika@cbt.com` | `199209182019031015` |

### 3. Siswa (Tersedia 300 Siswa Tersebar di 15 Kelas)
| Contoh Akun Siswa | Kelas | Email | NISN | Nomor Peserta |
|---|---|---|---|---|
| Ahmad Pratama | X MIPA 1 | `siswa1@cbt.com` | `0012345671` | `CBT26-0001` |
| Siti Nurhaliza | X MIPA 1 | `siswa2@cbt.com` | `0012345672` | `CBT26-0002` |
| Putri Ayu Lestari | XI MIPA 1 | `siswa4@cbt.com` | `0012345674` | `CBT26-0004` |
| Bagus Setiawan | XII MIPA 1 | `siswa5@cbt.com` | `0012345675` | `CBT26-0005` |
| Siswa Kelas Paralel Lain | X/XI/XII MIPA & IPS | `siswa13@cbt.com` s.d. `siswa300@cbt.com` | `001234xxxx` | `CBT26-0013` s.d. `CBT26-0300` |

---

## Alur Operasional Berdasarkan Role

### 1. Role Administrator
1. **Master Data Satuan Pendidikan**: Mengelola jenjang kelas (`X`, `XI`, `XII` baik MIPA maupun IPS), mata pelajaran pokok dan muatan lokal, penugasan guru pengampu, serta import pengguna Excel/CSV.
2. **Kenaikan Kelas & Kelulusan**: Menata kenaikan rombel per semester atau meluluskan tingkat akhir dengan antarmuka berpaginasi dan pencarian instan.
3. **Cetak Kartu Peserta Massal**: Mengatur generate nomor peserta dengan format kustom, pratinjau kartu ujian A4, dan mencetak dokumen fisik peserta.
4. **Monitoring Ujian Global**: Memantau aktivitas ujian seluruh sekolah secara real-time.
5. **Pengaturan Sistem CBT**: Mengatur identitas sekolah, kepala sekolah, logo instansi, zona waktu nasional (WIB, WITA, WIT), toleransi pelanggaran anti-cheat, dan format nomor peserta.

### 2. Role Guru Pengampu / Pengawas
1. **Penyusunan Bank Soal**:
   - Membuat paket soal atau butir soal lepas dengan formula matematika/sains KaTeX + reaksi kimia mhchem.
   - Mengunggah ilustrasi/media soal.
   - Import/export naskah bank soal format Excel (.xlsx).
2. **Penjadwalan Ujian**:
   - Menentukan jadwal mulai, jadwal berakhir, durasi pengerjaan, KKM, kelas sasaran, acak soal, acak opsi jawaban, serta toggle proteksi anti-cheat.
   - Memilih butir soal dari bank soal beserta penyesuaian bobot poin override per soal.
   - Menerbitkan token ujian alfanumerik 6 digit.
3. **Monitoring Pelaksanaan Ujian**:
   - Memantau kartu token besar dan meregenerasi token jika diperlukan.
   - Memantau daftar status siswa secara berpaginasi (Belum Mulai, Sedang Mengerjakan, Selesai, Dilanggar).
   - Membuka rekaman log pelanggaran browser siswa.
   - Mengizinkan siswa melanjutkan ujian (**"Izinkan Lanjut"**) berkali-kali tanpa reset lembar jawaban jika terjadi kendala pengawas.
   - Mengizinkan pembukaan sesi kembali atau reset ujian ulang (remedial) untuk siswa yang berstatus selesai/waktu habis.
   - Menjalankan izin lanjut massal (*bulk unlock*) hanya dengan satu klik untuk seluruh siswa terkunci.
   - Menyiarkan pengumuman/ralat soal secara real-time ke layar peserta.
   - Mencetak dokumen resmi: Berita Acara, Daftar Hadir, dan Naskah Soal 1/2 kolom.
4. **Koreksi & Rekapitulasi Nilai**:
   - Menilai lembar essay siswa dengan rubrik pembahasan dan timeline audit integritas siswa.
   - Melihat kalkulasi otomatis nilai akhir (objektif + essay).
   - Mengunduh rekapitulasi nilai kelas format Excel / CSV.

### 3. Role Siswa Peserta Ujian
1. **Autentikasi Aman**: Masuk menggunakan Email, NISN, atau Nomor Peserta Ujian.
2. **Akses Ujian & Input Token**: Memilih ujian aktif pada tab "Ujian Tersedia" dan memasukkan token pengawas melalui prompt SweetAlert2.
3. **Pengerjaan Soal Fullscreen**:
   - Mode layar penuh otomatis terkunci.
   - Fitur autosave instan setiap pemilihan opsi atau pengetikan essay.
   - Indikator ragu-ragu berkode warna.
   - Timer mundur server-side anti manipulasi jam lokal.
   - Kunci jawaban 100% terlindungi di server (tidak dikirim ke browser).
4. **Resume Sesi Pasca Gangguan**: Siswa yang sempat terkunci karena keluar jendela dapat melanjutkan kembali setelah pengawas mengizinkan di monitoring.
5. **Cetak Kartu Mandiri**: Siswa dapat mengunduh kartu peserta ujian kapan saja dari dashboard portal.

---

## Dokumen Administrasi Siap Cetak (A4)

Seluruh template cetak dioptimalkan secara ketat untuk kertas **A4 standar akademik** menggunakan tipografi resmi **Times New Roman**, garis tabel tegas, dan tata letak presisi tanpa margin bocor:

```
resources/views/print/
├── berita-acara.blade.php  # Berita Acara (Kop Surat, Rekap Kehadiran, Log Pelanggaran, Tanda Tangan 3 Pihak)
├── daftar-hadir.blade.php  # Daftar Hadir Peserta (Identitas Ujian, Presensi Zig-Zag, Pengesahan Pengawas & KS)
├── kartu-peserta.blade.php # Kartu Peserta Ujian Grid A4 (Logo Sekolah, Pas Foto, Nomor Peserta & Login Info)
└── naskah-soal.blade.php   # Naskah Ujian (Pilihan 1 Kolom / 2 Kolom Booklet, Petunjuk Pengerjaan, Formula KaTeX)
```

Semua dokumen cetak dilengkapi *Non-Print Interactive Toolbar* yang memungkinkan pengawas atau guru mengubah ukuran font (A-, A, A+), menyembunyikan/menampilkan kunci jawaban, mengganti kolom naskah, dan langsung mengeksekusi `window.print()` / Simpan PDF.

---

## Sistem Keamanan & Anti-Cheat

Aplikasi menerapkan pengamanan browser murni tanpa aplikasi CBT pihak ketiga:

1. **Fullscreen Enforcement**: Ujian wajib berjalan dalam mode layar penuh berbasis user gesture SweetAlert2.
2. **Deteksi Multiaspek Pelanggaran**:
   - `visibilitychange`: Mendeteksi pembukaan tab baru atau pergantian aplikasi.
   - `window.onblur`: Mendeteksi hilangnya fokus jendela ujian.
   - `fullscreenchange`: Mendeteksi penekanan tombol `ESC` atau keluar dari mode fullscreen.
3. **Pencegahan Input Ilegal**:
   - Blokir klik kanan / menu konteks.
   - Blokir pintasan developer tools (`F12`, `Ctrl+Shift+I`, `Ctrl+Shift+J`, `Ctrl+Shift+C`).
   - Blokir view source (`Ctrl+U`), print screen, dan simpan halaman (`Ctrl+S`).
   - Blokir fungsi copy, cut, dan paste pada butir soal dan lembar jawaban.
4. **Penegakan Server-Side (Livewire & DB)**:
   - Setiap pelanggaran dicatat ke tabel `exam_activity_logs` lengkap dengan timestamp dan payload kejadian.
   - Jika toleransi pelanggaran terlampaui, sesi otomatis diubah menjadi `dilanggar` di database server, menghentikan timer pengerjaan dan mencegah refresh/back URL browser.
5. **Proteksi Multi-Sesi & Device Binding**: Setiap attempt terikat dengan sesi perangkat (`device_id`). Percobaan pengerjaan dari perangkat lain secara bersamaan akan ditolak seketika.

---

## Optimasi Query & Performa Tinggi

Sistem dirancang untuk melayani ratusan hingga ribuan siswa secara simultan dengan meminimalkan beban database:

- **Global In-Memory Cache**: Pengaturan sistem (`CbtSetting`) dan status modul mapel di-cache dalam memori selama siklus request, memangkas 14 query berulang menjadi **1 query tunggal (0 duplikat)**.
- **Eliminasi Masalah N+1**: Eager loading terstruktur (`with`, `withCount`, `loadMissing`) diterapkan di seluruh modul pengerjaan, daftar ujian, rekap nilai, dan pencetakan kartu.
- **Agregasi Ringan SQL**: Perhitungan statistik monitoring dan dashboard menggunakan kueri agregat `selectRaw` tanpa perlu me-load/hydrate ratusan model Eloquent.
- **Server Paginasi Penuh**: Modul kenaikan kelas dan monitoring pelaksanaan ujian menerapkan paginasi 15 baris per halaman, memastikan waktu muat tetap instan meskipun terdapat ribuan siswa.

---

## Pengujian Otomatis & Kualitas Kode

Proyek CBT ini dilengkapi dengan rangkaian pengujian fitur terpadu (*Automated Feature Tests*) yang mencakup pengujian otentikasi multi-role, CRUD master data, pembuatan bank soal berformula, pelaksanaan ujian, penilaian otomatis & manual, pencegahan kecurangan, hingga pencetakan dokumen:

```bash
# Menjalankan seluruh 175 pengujian otomatis (889 assertions)
php artisan test

# Menjalankan pengujian spesifik modul
php artisan test --filter=GuruUjianTest
php artisan test --filter=AntiCheatTest
php artisan test --filter=GuruPenilaianTest
php artisan test --filter=CetakSoalUjianTest

# Memformat kode sesuai standar PSR-12 / Laravel Pint
./vendor/bin/pint

# Memastikan kompilasi aset frontend bebas kesalahan
npm run build
```

---

## Dokumentasi Pendukung & SOP
Tersedia panduan resmi terpisah di direktori `docs/`:
1. **[Panduan Instalasi & Persyaratan Sistem](file:///c:/LiveEnv/www/cbtv2/docs/PANDUAN_INSTALASI.md)**: Persyaratan hardware/software, ekstensi PHP, langkah instalasi dari nol, Nginx/Apache, tuning performa, dan FAQ.
2. **[Panduan Infrastruktur Server & LAN Sekolah](file:///c:/LiveEnv/www/cbtv2/docs/PANDUAN_INSTALASI_SERVER.md)**: Topologi jaringan sekolah, kalkulasi resource 500 siswa, firewall, dan skrip backup harian.
3. **[SOP Pelaksanaan Ujian CBT](file:///c:/LiveEnv/www/cbtv2/docs/SOP_PELAKSANAAN_UJIAN.md)**: Standar operasional prosedur pengawas, teknisi lab, dan proktor sebelum, saat, dan sesudah ujian.
4. **[Buku Panduan Pengguna Lengkap](file:///c:/LiveEnv/www/cbtv2/docs/PANDUAN_PENGGUNA.md)**: Petunjuk pengoperasian detail untuk Admin, Guru, dan Siswa.

---

*Dikembangkan dengan fokus pada integritas akademik, kemudahan operasional guru, kenyamanan siswa, serta keandalan arsitektur modern.*
