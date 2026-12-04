# Aplikasi CBT (Computer Based Test) Terpadu

Aplikasi **CBT (Computer Based Test)** modern berbasis **Laravel 13**, **Livewire v4**, dan **Tailwind CSS v4** yang dirancang untuk mendukung pelaksanaan asesmen sekolah secara aman, cepat, dan terintegrasi penuh. Mendukung soal sains dengan notasi matematika, fisika, dan kimia (rumus **LaTeX KaTeX + mhchem**), 5 tipe butir soal dengan pembobotan fleksibel, impor soal dari **Microsoft Word (`.docx`) & Paste Word**, modul multibahasa & aksara daerah (**Mulok**), dokumen administrasi ujian siap cetak **A4**, proteksi browser **anti-cheat**, serta arsitektur **Adaptive Cache (`.env`-driven)** siap Redis untuk server produksi ramai.

---

## Daftar Isi

1. [Fitur Unggulan](#fitur-unggulan)
2. [Tech Stack](#tech-stack)
3. [Prasyarat Sistem](#prasyarat-sistem)
4. [Panduan Instalasi Cepat](#panduan-instalasi-cepat)
5. [Akun Pengguna Bawaan (Seeder)](#akun-pengguna-bawaan-seeder)
6. [Alur Operasional Berdasarkan Role](#alur-operasional-berdasarkan-role)
7. [Dokumen Administrasi Siap Cetak (A4)](#dokumen-administrasi-siap-cetak-a4)
8. [Sistem Keamanan & Anti-Cheat](#sistem-keamanan--anti-cheat)
9. [Optimasi Server, Adaptive Cache & Performa Tinggi](#optimasi-server-adaptive-cache--performa-tinggi)
10. [Pengujian Otomatis & Kualitas Kode](#pengujian-otomatis--kualitas-kode)
11. [Dokumentasi Pendukung & SOP](#dokumentasi-pendukung--sop)

---

## Fitur Unggulan

- **Multi-Role Terisolasi Sepenuhnya**: Tiga hak akses terpisah (**Admin**, **Guru**, **Siswa**) dengan layout masing-masing, middleware role, Breadcrumb navigasi dinamis, serta sidebar responsif (desktop collapsible ke ikon + mobile drawer).
- **UI Customizer Langsung (Live Preview & Tersimpan di Browser)**:
  - Gaya **Sidebar** & **Navbar Atas**: **Floating Glass** atau **Tetap (Docked)** penuh tepi layar.
  - **Sudut Kartu & Panel (Border Radius)**: *Tajam (0px)*, *Minimalis (8px)*, *Modern (16px)*, hingga *Ekstra Bulat (24px)*.
  - **Latar Belakang Kanvas**: *Edukasi* (vektor tematik pendidikan), *Grid Buku*, atau *Polos*.
  - **Mode Terang / Gelap** (*Light / Dark Mode*).
- **Dukungan Formula KaTeX & mhchem + Modul Mulok**:
  - Mendukung penulisan rumus LaTeX inline (`$...$`), display block (`$$...$$`), dan reaksi kimia (`\ce{...}`) lengkap dengan pratinjau langsung.
  - Dukungan keyboard & karakter khusus **Basa Jawa (Aksara Jawa Hanacaraka)**, **Bahasa Arab**, **Jepang (Hiragana/Katakana)**, **Jerman**, dan **Prancis** yang dapat diaktifkan/nonaktifkan dari panel Admin Mulok.
- **Impor Soal Cerdas (Word `.docx`, Paste Word, & Excel)**:
  - Impor soal massal langsung dari file **Microsoft Word (`.docx`)** (termasuk ekstrak gambar otomatis ke WebP) atau **Paste langsung dari Word**, dilengkapi unduh template `.docx` bawaan serta dukungan bobot poin desimal (`0.5` atau `0,5`).
  - Mendukung pula impor/ekspor bank soal format **Excel (`.xlsx`)**.
- **5 Tipe Butir Soal dengan Bobot Poin Mandiri**:
  1. **Pilihan Ganda** (PG Tunggal)
  2. **Pilihan Ganda Kompleks** (Multi-Opsi)
  3. **Benar / Salah**
  4. **Isian Singkat** (Evaluasi string otomatis, case-insensitive, mendukung multi-variasi kunci)
  5. **Essay / Uraian** (Koreksi manual guru dengan batas nilai bobot soal)
- **Login Fleksibel 3 Format & Quick-Login Demo**:
  - Pengguna dapat masuk menggunakan **Email**, **Nomor Induk** (NIP/NISN), atau **Nomor Peserta Ujian** (misal: `CBT26-0001`).
  - Mendukung tombol *Quick Login* akun demo di lingkungan demo/lokal untuk pengujian cepat per role.
- **Penerbitan & Cetak Kartu Peserta Ujian**:
  - Generator Nomor Peserta Massal dengan format prefix bebas, nomor awal, dan panjang digit.
  - Kartu peserta fisik siap cetak format grid A4 (logo sekolah, pas foto, nomor peserta, NISN, QR/info login, plus toggle tampilkan/sembunyikan password).
  - Siswa dapat mencetak kartu peserta mandiri langsung dari dashboard.
- **Dokumen Administrasi Ujian Resmi (A4)**: Berita Acara Pelaksanaan Ujian, Daftar Hadir zig-zag, dan Naskah Soal (1 kolom atau 2 kolom booklet).
- **Anti-Cheat Ramah Pengawas ("Izinkan Lanjut" & Bulk Unlock)**:
  - Multi-resume tanpa batas kuota: pengawas cukup klik **"Izinkan Lanjut"** (satuan atau massal) sehingga siswa dapat masuk kembali memakai **token aktif yang sama** tanpa kehilangan jawaban yang sudah tersimpan.
  - Siaran pengumuman / ralat soal real-time (**Broadcast**) ke layar peserta.
- **Manajemen Kenaikan Kelas, Kelulusan, & Identitas Sekolah**: Pindah rombel massal berpaginasi, proses alumni, kustomisasi nama/logo/zona waktu nasional (WIB/WITA/WIT), serta global `<x-searchable-select>`.

---

## Tech Stack

| Komponen | Spesifikasi & Library |
|---|---|
| **Backend Framework** | Laravel 13 (PHP >= 8.3) |
| **Reactivity Engine** | Livewire v4.4 + Alpine.js |
| **Styling & Build Tools** | Tailwind CSS v4 + Vite v8 (Zero CDN saat runtime) |
| **Formula & Dialog** | KaTeX + mhchem + SweetAlert2 (npm) |
| **Spreadsheet & PDF** | Maatwebsite Laravel Excel v4 (`.xlsx`, `.csv`) + `barryvdh/laravel-dompdf` v3.1 |
| **Optimasi Gambar** | Intervention Image v4 (auto-scale & konversi WebP) |
| **Database** | MySQL 8 / MariaDB 10.4+ (Produksi/Dev) & SQLite `:memory:` (Testing) |
| **Testing & Style** | PHPUnit 12 (191 Tests, 1019 Assertions) & Laravel Pint |

---

## Prasyarat Sistem

- **PHP** >= 8.3 (ekstensi: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`/`imagick`, `zip`, `bcmath`, `intl`; opsional `redis` untuk server produksi)
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM** >= 9.x
- **MySQL** >= 8.0 / **MariaDB** >= 10.4

> 📖 **Dokumentasi Lengkap:**  
> Panduan instalasi rinci step-by-step tersedia di **[docs/PANDUAN_INSTALASI.md](docs/PANDUAN_INSTALASI.md)**, dan panduan optimasi server ramai tersedia di **[docs/SERVER_OPTIMIZATION.md](docs/SERVER_OPTIMIZATION.md)**.

---

## Panduan Instalasi Cepat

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
*(Opsional: jika ingin mengisi dataset uji skala lebih besar — 15 kelas, guru & siswa paralel tambahan beserta simulasi riwayat ujian — jalankan `php artisan db:seed --class=BulkDataSeeder`.)*

### 5. Kompilasi Aset Frontend & Jalankan Server
```bash
npm run build
php artisan serve
```
Buka browser pada alamat: `http://127.0.0.1:8000` *(gunakan `npm run dev` saat development dengan hot reload).*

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
- Mengelola master data kelas, mata pelajaran, modul Mulok, penugasan guru-mapel, serta pengguna (CRUD + import Excel/CSV).
- Menata kenaikan kelas & kelulusan alumni dengan tabel berpaginasi.
- Mengenerate nomor peserta & mencetak kartu ujian massal format A4.
- Memantau status seluruh ujian aktif lewat **Monitoring Ujian Global** (paginasi + kontrol proktor).
- Mengatur identitas sekolah, logo, kepala sekolah, zona waktu, toleransi pelanggaran, dan format kartu.

### 2. Guru Pengampu / Pengawas
- Menyusun bank soal manual atau impor massal lewat **Excel (`.xlsx`)** maupun **Microsoft Word (`.docx`) / Paste Word**, lengkap dengan pratinjau KaTeX.
- Menjadwalkan ujian (durasi, window waktu, KKM, acak soal/opsi, poin override, anti-cheat toggle, token 6 digit).
- Memantau peserta di **Monitoring Ujian** secara real-time, meregenerasi token, menyiarkan pengumuman (*Broadcast*), membuka blokir (*Izinkan Lanjut* satuan/massal), serta mencetak Berita Acara, Daftar Hadir, dan Naskah Soal.
- Mengoreksi jawaban essay & mengunduh rekap nilai kelas.

### 3. Siswa Peserta Ujian
- Masuk memakai Email, NISN, atau Nomor Peserta.
- Memasuki ruang ujian dengan token pengawas dan mode fullscreen anti-cheat.
- Autosave jawaban + buffer darurat di `localStorage` ketika koneksi sempat terputus (*offline failover*), timer server-side, penanda ragu-ragu, aksesibilitas ukuran font & kontras tinggi, serta cetak kartu peserta mandiri.

---

## Dokumen Administrasi Siap Cetak (A4)

```text
resources/views/print/
├── berita-acara.blade.php  # Berita Acara (Kop Surat, Rekap Kehadiran, Log Pelanggaran, Pengesahan 3 Pihak)
├── daftar-hadir.blade.php  # Daftar Hadir Peserta (Presensi Zig-Zag, Pengesahan Pengawas & KS)
├── kartu-peserta.blade.php # Kartu Peserta Ujian Grid A4 (Logo Sekolah, Pas Foto, Nomor Peserta & Login Info)
└── naskah-soal.blade.php   # Naskah Ujian (Pilihan 1 Kolom / 2 Kolom Booklet, Petunjuk, Formula KaTeX)
```

---

## Sistem Keamanan & Anti-Cheat

1. **Fullscreen Enforcement**: Ujian berjalan dalam mode layar penuh berbasis user gesture.
2. **Deteksi Pelanggaran Multi-Aspek**: Memantau `visibilitychange` (pindah tab/aplikasi), `window.onblur`, keluar fullscreen (`ESC`), klik kanan, DevTools (`F12`, `Ctrl+Shift+I/J/C`), `Ctrl+U`, `Ctrl+S`, serta copy/cut/paste.
3. **Penegakan Server-Side & Device Binding**: Setiap pelanggaran dicatat di `exam_activity_logs`; bila melebihi batas kuota, attempt terkunci di server (`dilanggar`). Sesi terikat ke `device_id` untuk mencegah login ganda di perangkat lain.

---

## Optimasi Server, Adaptive Cache & Performa Tinggi

- **`.env`-Driven Adaptive Cache (`App\Support\AdaptiveCache` & `config/cbt.php`)**: Dengan `CBT_SHARED_CACHE=auto`, aplikasi otomatis membatasi cache ke in-memory `array` saat lokal memakai `CACHE_STORE=database`/`array` dan **langsung mengaktifkan shared cache lintas request** begitu `.env` server diset ke `redis`, `memcached`, `octane`, atau `file` (dengan fallback aman bila store sempat terputus).
- **Cache Paket Soal Ujian (`App\Services\ExamQuestionCache`)**: Soal, gambar, opsi (tanpa kunci jawaban), dan pengumuman aktif di-cache per `ujian_id` dan otomatis di-invalidate oleh model event saat soal/opsi/jadwal diubah guru.
- **Hotpath Pengerjaan Hemat Query (`Kerjakan`)**: Signature check (`$loadedAnswerSignature`) mencegah query `UPDATE` mubazir saat siswa hanya menavigasi soal, dan penyimpanan jawaban memakai 1 query `UPDATE` langsung tanpa `SELECT` pendahuluan.
- **Agregasi & Paginasi Penuh**: `withCount` + `selectRaw` + `paginate()` pada daftar ujian Monitoring Admin & Monitoring Guru mencegah pemuatan ribuan model ke memori sekaligus.
- **Indeks Database Terstruktur**: Indeks komposit pada `ujian`, `exam_attempts`, `exam_answers`, dan `exam_activity_logs` serta konversi otomatis gambar ke WebP max-1200px.

---

## Pengujian Otomatis & Kualitas Kode

```bash
# Menjalankan seluruh rangkaian pengujian (191 tests, 1019 assertions)
php artisan test

# Menjalankan pengujian modul tertentu
php artisan test --filter=PerformanceOptimizationTest
php artisan test --filter=GuruUjianTest
php artisan test --filter=AntiCheatTest
php artisan test --filter=LayoutTest

# Cek format kode standar Laravel Pint
./vendor/bin/pint --test

# Kompilasi aset produksi (Tailwind v4 + KaTeX + SweetAlert2)
npm run build
```

---

## Dokumentasi Pendukung & SOP

Seluruh dokumentasi tersedia di direktori [`docs/`](docs/):
1. **[Panduan Instalasi](docs/PANDUAN_INSTALASI.md)**: Persyaratan sistem, konfigurasi Nginx/Apache, Windows Laragon, dan langkah instalasi awal.
2. **[Panduan Infrastruktur Server & LAN](docs/PANDUAN_INSTALASI_SERVER.md)**: Kalkulasi resource ratusan peserta, topologi jaringan lab/sekolah, firewall, dan backup.
3. **[Panduan Optimasi Server Produksi](docs/SERVER_OPTIMIZATION.md)**: Konfigurasi `.env` Redis (`SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`), OPcache, Octane, dan cache aset Nginx.
4. **[SOP Pelaksanaan Ujian CBT](docs/SOP_PELAKSANAAN_UJIAN.md)**: Prosedur proktor, pengawas, dan teknisi sebelum, saat, dan sesudah ujian.
5. **[Buku Panduan Pengguna](docs/PANDUAN_PENGGUNA.md)**: Panduan operasional lengkap untuk Admin, Guru, dan Siswa (juga tersedia versi HTML/PDF di folder `docs/`).
