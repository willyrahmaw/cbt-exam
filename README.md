# Aplikasi CBT (Computer Based Test) Terpadu

Aplikasi **CBT (Computer Based Test)** modern berbasis **Laravel 13**, **Livewire v4**, dan **Tailwind CSS v4** yang dirancang untuk mendukung ujian daring dan luring sekolah secara aman, akurat, dan interaktif. Mendukung soal sains dengan notasi matematika, fisika, dan kimia (rumus LaTeX KaTeX + mhchem), 5 tipe butir soal dengan bobot poin dinamis, koreksi essay manual terintegrasi audit pelanggaran, serta proteksi anti-cheat berbasis browser.

---

## Daftar Isi

1. [Fitur Unggulan](#fitur-unggulan)
2. [Tech Stack](#tech-stack)
3. [Prasyarat Sistem](#prasyarat-sistem)
4. [Panduan Instalasi](#panduan-instalasi)
5. [Akun Pengguna Bawaan (Seeder)](#akun-pengguna-bawaan-seeder)
6. [Alur Operasional Berdasarkan Role](#alur-operasional-berdasarkan-role)
   - [Role Administrator](#1-role-administrator)
   - [Role Guru](#2-role-guru)
   - [Role Siswa](#3-role-siswa)
7. [Sistem Anti-Cheat](#sistem-anti-cheat)
8. [Perintah Pengujian & Kualitas Kode](#perintah-pengujian--kualitas-kode)

---

## Fitur Unggulan

- **Multi-Role Terisolasi**: Tiga hak akses terpisah secara penuh (**Admin**, **Guru**, **Siswa**) dengan middleware role `EnsureRole`, layout khusus, dan sidebar navigasi collapsible berbasis kategori.
- **Dukungan Rumus KaTeX & mhchem**: Mendukung penulisan rumus LaTeX inline (`$...$`), block (`$$...$$`), serta reaksi kimia (`\ce{...}`) dengan editor live-preview real-time.
- **5 Tipe Soal & Bobot Poin Mandiri**:
  1. Pilihan Ganda (PG Tunggal)
  2. Pilihan Ganda Kompleks (Multi-Opsi)
  3. Benar / Salah
  4. Isian Singkat (Evaluasi string otomatis, case-insensitive)
  5. Essay (Koreksi manual oleh guru dengan batas nilai bobot soal)
- **Import & Export Excel/CSV**:
  - Import akun pengguna (guru & siswa) dengan validasi per baris dan pelaporan baris gagal.
  - Import dan export bank soal Excel dengan pelestarian formula LaTeX tanpa rusak.
  - Rekapitulasi nilai per kelas dalam format spreadsheet (.xlsx / .csv).
- **Ruang Ujian Siswa Ramah Pengguna**:
  - Autosave instan setiap kali siswa menjawab atau menandai ragu-ragu.
  - Navigasi nomor soal berkode warna (hijau: terjawab, kuning: ragu-ragu, abu-abu: belum dijawab).
  - Timer mundur akurat sinkron dengan waktu server.
  - Kunci jawaban **tidak pernah dikirim ke browser siswa** untuk mencegah inspeksi DOM.
- **Monitoring Ujian & Token Dinamis**:
  - Kartu token besar dengan fitur regenerasi token instan.
  - Statistik langsung: peserta belum mulai, sedang mengerjakan, selesai, dan dilanggar.
  - Modal audit aktivitas dan pelanggaran siswa secara real-time.
  - Fitur izin ulang / reset attempt siswa oleh guru pengampu.
- **Koreksi Essay & Deteksi Pelanggaran**:
  - Halaman koreksi essay dilengkapi timeline log aktivitas mencurigakan siswa selama ujian.
  - Validasi batas maksimal poin essay.
  - Status attempt otomatis berubah dari *Menunggu Koreksi* (`needs_grading = true`) menjadi *Selesai Dinilai* setelah semua essay diberi skor.
- **Pengaturan CBT & Reset Password 1-Klik**:
  - Konfigurasi nama sekolah, tahun ajaran, aturan toleransi anti-cheat, dan 3 Zona Waktu Indonesia (WIB, WITA, WIT).
  - Fitur **Reset Password 1-Klik** di Manajemen Pengguna untuk mereset kata sandi siswa atau guru ke password default sistem tanpa perlu mengetik manual.

---

## Tech Stack

| Komponen | Teknologi |
|---|---|
| **Backend Framework** | Laravel 13 (PHP 8.2+) |
| **Reactivity Engine** | Livewire v4 |
| **Styling & UI** | Tailwind CSS v4 (Solid Color Palette Tokens, Vite Build, No CDN) |
| **Dialog & Notifikasi** | SweetAlert2 (npm) |
| **Math & Chemistry Engine** | KaTeX + mhchem extension + auto-render (npm) |
| **Spreadsheet Processing** | Maatwebsite / Laravel Excel v4 |
| **Database** | SQLite (Default Dev) / MySQL |
| **Testing** | PHPUnit / Pest Feature Tests |

---

## Prasyarat Sistem

Pastikan perangkat Anda telah terpasang:
- **PHP** >= 8.2 (dengan ekstensi: `pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`/`imagick`, `zip`)
- **Composer** >= 2.x
- **Node.js** >= 18.x dan **NPM** >= 9.x
- **Database Server** (SQLite bawaan atau MySQL 8.x)

---

## Panduan Instalasi

### 1. Clone Repository & Masuk ke Direktori
```bash
git clone https://github.com/username/cbtv2.git
cd cbtv2
```

### 2. Instal Dependensi Composer & NPM
```bash
composer install
npm install
```

### 3. Konfigurasi Lingkungan (.env)
Salin berkas konfigurasi lingkungan dan buat kunci aplikasi baru:
```bash
cp .env.example .env
php artisan key:generate
```

*Catatan: Secara default konfigurasi database menggunakan SQLite di `database/database.sqlite`. Jika file belum ada, sistem Laravel akan membuatnya secara otomatis saat migrasi.*

### 4. Jalankan Migrasi Database & Seeder
Jalankan migrasi database beserta data awal (seeder):
```bash
php artisan migrate --seed
```

### 5. Kompilasi Aset Frontend (Tailwind + KaTeX + SweetAlert2)
Untuk mode produksi:
```bash
npm run build
```
Atau untuk mode pengembangan aktif (Hot Module Replacement):
```bash
npm run dev
```

### 6. Jalankan Server Lokal
```bash
php artisan serve
```
Akses aplikasi melalui browser di: `http://127.0.0.1:8000`

---

## Akun Pengguna Bawaan (Seeder)

Semua akun seeder menggunakan kata sandi bawaan: **`password`**

### Administrator
- **Email**: `admin@cbt.com`
- **Nomor Induk / Username**: `ADM001`
- **Role**: `admin`

### Guru Mata Pelajaran
| Nama Guru | Mata Pelajaran | Email | NIP / Nomor Induk |
|---|---|---|---|
| Budi Santoso, M.Pd. | Matematika (MTK) | `guru.matematika@cbt.com` | `198501012010011001` |
| Dewi Lestari, S.Si. | Fisika (FIS) | `guru.fisika@cbt.com` | `198802022012012002` |
| Hendra Wijaya, M.Sc. | Kimia (KIM) | `guru.kimia@cbt.com` | `198203032008011003` |

### Siswa
| Nama Siswa | Kelas | Email | NISN |
|---|---|---|---|
| Ahmad Pratama | X MIPA 1 | `siswa1@cbt.com` | `0012345671` |
| Siti Nurhaliza | X MIPA 1 | `siswa2@cbt.com` | `0012345672` |
| Rian Hidayat | X MIPA 1 | `siswa3@cbt.com` | `0012345673` |
| Putri Ayu Lestari | XI MIPA 1 | `siswa4@cbt.com` | `0012345674` |
| Bagus Setiawan | XII MIPA 1 | `siswa5@cbt.com` | `0012345675` |

---

## Alur Operasional Berdasarkan Role

### 1. Role Administrator
1. **Login**: Masuk menggunakan email `admin@cbt.com` atau nomor induk `ADM001`.
2. **Master Data Kelas**: Menambah, mengedit, atau menghapus data kelas (misal: `X MIPA 1`, `XI MIPA 1`).
3. **Master Mata Pelajaran**: Mengelola daftar mapel dan kode mapel.
4. **Penugasan Guru**: Mengatur mapping guru yang mengampu mata pelajaran di kelas tertentu.
5. **Manajemen Pengguna & Import**:
   - Menambah pengguna manual (Admin, Guru, Siswa).
   - Mengunduh template CSV dan mengimpor ratusan akun siswa/guru secara massal dengan laporan kesalahan per baris.
6. **Kenaikan Kelas & Tahun Ajaran Baru**:
   - Memindahkan rombel siswa ke tingkat kelas berikutnya tanpa mengubah akun login, NISN, email, atau menghapus riwayat ujian terdahulu.
   - Fleksibilitas "Tinggal Kelas": cukup hilangkan centang pada siswa yang tidak naik kelas sehingga tetap berada di kelas lama.
   - Pemrosesan Kelulusan (Tingkat Akhir): memproses siswa alumni menjadi status lulus tanpa kelas, dengan pilihan status akun tetap aktif atau arsip nonaktif.
7. **Monitoring Ujian Global**: Memantau seluruh sesi tes yang sedang berjalan di sekolah, token aktif, peserta mengerjakan, dan daftar pelanggaran anti-cheat secara real-time.
8. **Statistik & Rekap Nilai**: Meninjau laporan nilai akhir siswa secara agregat lintas kelas dan mapel, rata-rata sekolah, nilai tertinggi/terendah, dan status KKM.
9. **Dashboard Statistik**: Memantau ringkasan total pengguna aktif, kelas, mapel, dan ujian aktif.

---

### 2. Role Guru
1. **Bank Soal**:
   - Membuka menu **Bank Soal**.
   - Membuat soal baru dengan memilih kategori dan salah satu dari 5 tipe soal.
   - Menggunakan tombol sisip cepat formula LaTeX untuk matematika, fisika, dan kimia, serta melihat **Live Preview KaTeX**.
   - Mengunggah media pendukung soal.
   - Mengimpor/mengekspor bank soal via template Excel.
2. **Manajemen & Penjadwalan Ujian**:
   - Membuat jadwal ujian baru dengan judul, tanggal/waktu mulai & selesai, durasi menit, dan KKM.
   - Memilih satu atau lebih kelas sasaran.
   - Mengatur parameter ujian: acak urutan soal, acak opsi pilihan ganda, tampilkan nilai otomatis ke siswa.
   - Mengambil butir soal dari bank soal dan mengatur urutan serta penyesuaian bobot poin (*point override*).
   - Membuat token ujian (otomatis 6 digit alfanumerik anti-ambigu).
3. **Monitoring Ujian Real-Time**:
   - Memantau kartu token ujian saat pelaksanaan ujian.
   - Memantau status setiap siswa dalam tabel (Belum Mulai, Berlangsung, Selesai, Dilanggar).
   - Mengamati log pelanggaran anti-cheat secara mendetail.
   - Menekan tombol **Regenerasi Token** jika siswa terkena penutupan sesi akibat kecurangan dan memerlukan token baru untuk melanjutkan.
   - Melakukan reset attempt jika siswa mengalami kendala perangkat fatal.
4. **Koreksi & Penilaian**:
   - Membuka menu **Koreksi Jawaban**.
   - Memilih siswa yang memiliki status *Menunggu Koreksi*.
   - Menilai jawaban essay dengan acuan kunci pembahasan, bobot maksimal soal, dan catatan evaluasi guru.
   - Memeriksa timeline aktivitas siswa selama pengerjaan untuk mempertimbangkan adanya kecurangan.
   - Menyimpan nilai: sistem secara otomatis menjumlahkan nilai objektif + nilai essay, lalu memperbarui status menjadi selesai.
   - Mengunduh rekapitulasi nilai kelas dalam format Excel (.xlsx) atau CSV.

---

### 3. Role Siswa
1. **Login**: Masuk menggunakan email atau NISN dan password.
2. **Daftar Ujian**:
   - Membuka tab **Ujian Tersedia** untuk melihat ujian aktif kelasnya.
   - Menekan tombol **Mulai Ujian**, lalu memasukkan 6 digit Token Ujian yang diberikan pengawas ke dalam dialog SweetAlert2.
3. **Ruang Ujian Fullscreen**:
   - Browser otomatis masuk ke mode layar penuh (*fullscreen*).
   - Siswa mengerjakan soal dengan navigasi nomor di panel samping.
   - Jawaban disimpan secara instan (*autosave*) setiap kali opsi dipilih atau teks diketik.
   - Tersedia tombol centang **Ragu-ragu** untuk menandai nomor soal yang ingin ditinjau kembali.
   - Timer mundur di bagian atas menunjukkan sisa waktu yang tersisa dari server.
4. **Penyelesaian Ujian**:
   - Siswa menekan tombol **Selesai Ujian** dan mengonfirmasi pada dialog SweetAlert2.
   - Jika waktu habis, sistem otomatis menyudahi ujian dan menyimpan seluruh jawaban yang ada.
   - Siswa dapat melihat skor akhir (atau status *Menunggu Koreksi* jika terdapat soal essay) pada menu **Riwayat & Hasil**.
5. **Tata Tertib & Panduan Asesmen**:
   - Membaca panduan mode layar penuh, penalti pergantian tab, pelarangan tombol pintas, serta panduan penulisan formula KaTeX/mhchem.

---

## Sistem Anti-Cheat

Aplikasi dilengkapi modul keamanan browser murni tanpa ketergantungan perangkat lunak pihak ketiga:

1. **Fullscreen Enforcement**: Ujian wajib berjalan dalam mode layar penuh yang diaktifkan melalui gesture pengguna saat memasukkan token.
2. **Deteksi Perpindahan Fokus & Tab**:
   - Event `visibilitychange` mendeteksi jika siswa meminimalkan jendela atau berpindah tab browser.
   - Event `window.onblur` mendeteksi hilangnya fokus jendela ujian.
   - Event `fullscreenchange` mendeteksi jika siswa menekan tombol ESC atau keluar dari fullscreen.
3. **Pemblokiran Input Tidak Sah**:
   - Klik kanan dinonaktifkan (`contextmenu`).
   - Copy, cut, dan paste dinonaktifkan (`copy`, `cut`, `paste`).
   - Tombol pintas dilarang: `F12`, `Ctrl+Shift+I/J/C` (Developer Tools), `Ctrl+U` (View Source), `Ctrl+P` (Print), `PrintScreen`, `Ctrl+S` (Save).
4. **Penutupan Attempt di Server**:
   - Pelanggaran langsung dikirim dan diverifikasi oleh server Livewire.
   - Status attempt di database diubah menjadi `dilanggar` dan waktu selesai dikunci.
   - Siswa tidak dapat melanjutkan ujian dengan me-refresh halaman atau membuka kembali URL ujian.
5. **Aturan Token Berbeda**:
   - Token yang digunakan pada attempt yang berstatus `dilanggar` disimpan pada kolom `token_used`.
   - Siswa ditolak jika mencoba memasukkan token yang sama lagi.
   - Guru pengawas harus menekan tombol **Regenerasi Token** pada panel monitoring untuk menerbitkan token baru.
6. **Proteksi Multi-Sesi**:
   - Setiap attempt terikat dengan ID sesi/perangkat (`device_id`). Akses bersamaan dari perangkat lain pada attempt yang sama akan diblokir otomatis.

---

## Perintah Pengujian & Kualitas Kode

Untuk memastikan seluruh fungsionalitas dan keamanan berjalan sesuai spesifikasi:

```bash
# Menjalankan seluruh rangkaian automated tests (57 tests, 294 assertions)
php artisan test

# Menjalankan pengujian alur lengkap CBT
php artisan test --filter=FullExamFlowTest

# Memformat dan merapikan kode sesuai standar PSR-12 / Laravel Pint
./vendor/bin/pint

# Memverifikasi kompilasi frontend Vite
npm run build
```

---

*Dikembangkan dengan standar arsitektur bersih, performa tinggi, dan keandalan sistem CBT modern.*
