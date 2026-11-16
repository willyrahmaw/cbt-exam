# AGENTS.md – Aplikasi CBT (Laravel 13 + Livewire)

Panduan untuk AI coding agent yang mengerjakan repo ini. **Baca seluruh file sebelum mulai bekerja, dan baca kembali bagian "Progress Fase" setiap awal sesi.**

## 1. Ringkasan Proyek

Aplikasi **CBT (Computer Based Test)** dengan 3 role: **admin, guru, siswa**. Mendukung soal matematika, fisika, dan kimia (rumus LaTeX), soal dengan bobot poin berbeda, essay dengan koreksi manual, import/export soal, token ujian, dan anti-cheat berbasis browser.

## 2. Aturan Kerja Agent (Wajib)

1. Kerjakan **satu fase per sesi** sesuai bagian "Progress Fase". Jangan lompat fase dan jangan mengerjakan fase berikutnya tanpa diminta.
2. Di awal sesi: baca "Progress Fase", sebutkan fase yang akan dikerjakan, lalu mulai.
3. Di akhir sesi: **centang tugas yang selesai di file ini**, perbarui bagian "Catatan Terakhir", lalu ringkas: apa yang dibuat, cara menjalankan, dan yang belum selesai.
4. Sebelum menandai fase selesai, pastikan kriteria "Selesai kalau" terpenuhi dan `npm run build` serta `php artisan migrate` tidak error.
5. Jangan menambah dependensi di luar tech stack tanpa alasan jelas; jelaskan di ringkasan.
6. Jangan mengubah `.env` atau menyimpan kredensial di repo.
7. Jika ada keputusan yang ambigu, pilih opsi paling sederhana yang sesuai aturan di file ini dan catat di "Catatan Terakhir".

## 3. Tech Stack

- Laravel 13, Livewire (versi terbaru yang kompatibel), Alpine.js (bawaan Livewire)
- MySQL
- Tailwind CSS via **Vite build** (dilarang memakai CDN)
- SweetAlert2 (npm) untuk semua dialog dan notifikasi
- KaTeX + mhchem (npm) untuk rumus matematika, fisika, kimia
- maatwebsite/excel untuk import/export (.xlsx, .csv)
- Tanpa Safe Exam Browser atau aplikasi CBT pihak ketiga; anti-cheat murni browser (JS + Livewire)

## 4. Perintah Penting

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run dev        # pengembangan
npm run build      # wajib sukses sebelum fase dianggap selesai
php artisan test
./vendor/bin/pint  # format kode PHP
```

## 5. Struktur Folder (per role terpisah)

```
app/Livewire/{Admin,Guru,Siswa}/...
app/Models/
app/Policies/
app/Services/                      # logika bisnis (penilaian, attempt, token)
app/Http/Middleware/EnsureRole.php
resources/views/layouts/{admin,guru,siswa,exam,guest}.blade.php
resources/views/livewire/{admin,guru,siswa}/...
resources/views/components/        # komponen Blade bersama (sidebar, navbar, card, dll)
resources/js/                      # anti-cheat.js, katex-init.js, sweetalert.js
resources/css/app.css
routes/web.php                     # group: /admin, /guru, /siswa
```

Setiap role **wajib** punya folder dan layout sendiri. Jangan mencampur komponen Livewire antar role; komponen bersama ditaruh di `resources/views/components`.

## 6. Konvensi Kode

- UI, label, validasi, dan notifikasi dalam **Bahasa Indonesia**.
- Nama class/method/variabel bahasa Inggris; istilah domain (`ujian`, `soal`, `kelas`) boleh Indonesia sesuai skema.
- Validasi lewat Form Request atau `#[Validate]`; otorisasi lewat Policy/Gate.
- Logika bisnis berat ditaruh di Service/Action class, bukan di komponen Livewire.
- Hindari N+1 (eager loading) dan beri index pada foreign key/kolom pencarian.
- Jalankan `pint` sebelum selesai.

## 7. Aturan Desain UI

- Modern, **solid color** (tanpa gradient). Palet sebagai token di konfigurasi Tailwind (primer, aksen, netral, sukses, bahaya, peringatan); jangan hardcode warna di view.
- Typography sederhana: satu font sans-serif (font sistem atau Inter self-hosted via npm).
- **Login 2 sisi**: kiri gambar (disembunyikan di mobile), kanan form login.
- **Sidebar hide/show** (state di localStorage, collapsed menampilkan ikon, drawer di mobile).
- **Menu sidebar berkategori** (ada judul grup), bukan daftar polos.
- **Profil dan Logout selalu di navbar atas pojok kanan** (dropdown).
- Semua konfirmasi dan notifikasi memakai **SweetAlert2**, bukan `alert()`/`confirm()` bawaan.
- Responsif (mobile, tablet, desktop).

## 8. Aturan Domain (Jangan Dilanggar)

### Soal

- Tipe: pilihan ganda, pilihan ganda kompleks, benar/salah, isian singkat, essay.
- **Setiap soal punya bobot poin sendiri** (`poin`), termasuk essay.
- Rumus LaTeX (`$...$`, `$$...$$`, `\ce{...}`) dirender KaTeX dan harus utuh saat import/export.
- Import/export Excel/CSV dengan template yang bisa diunduh; validasi per baris dan tampilkan laporan baris gagal.

### Penilaian

- Soal objektif dinilai otomatis sesuai poin.
- **Essay dikoreksi manual** oleh guru; skor essay maksimal = poin soal. Selama ada essay belum dinilai, `needs_grading = true`.
- Nilai akhir = skor otomatis + skor essay.

### Token Ujian

- Setiap ujian punya token; siswa wajib memasukkan token yang benar untuk mulai.
- Jika siswa melanggar, attempt selesai dengan status `dilanggar`. Untuk ujian lagi, siswa **harus memakai token yang berbeda** dari token yang sudah dipakai pada attempt sebelumnya (simpan di `exam_attempts.token_used`, tolak token yang sama).
- Rate limit pada input token dan login.

### Anti-Cheat

- Halaman pengerjaan (`layouts/exam`) otomatis **fullscreen** (dimulai dari user gesture lewat SweetAlert2 "Mulai Ujian").
- Deteksi: `visibilitychange`, `blur`, `fullscreenchange`, klik kanan, copy/cut/paste, shortcut (F12, Ctrl+Shift+I/J/C, Ctrl+U, Ctrl+P, PrintScreen), sesi aktif ganda.
- **Pelanggaran divalidasi dan ditutup di server** (Livewire action + status di DB), bukan hanya JS, sehingga refresh/back tidak bisa melanjutkan ujian.
- Semua kejadian dicatat di `exam_activity_logs` dan **ditampilkan pada halaman koreksi siswa** (timeline + ringkasan jumlah pelanggaran).
- Jawaban tersimpan otomatis (autosave); timer dihitung dari waktu server.

### Keamanan

- **Kunci jawaban tidak pernah dikirim ke browser siswa** (bukan di HTML, properti Livewire publik, maupun JSON).
- Gunakan `#[Locked]` untuk properti Livewire penting (ID attempt, ID ujian).
- Guru hanya mengelola soal/ujian miliknya; siswa hanya melihat ujian untuk kelasnya (Policy).

## 9. Skema Database (minimal)

`users` (role, kelas_id), `kelas`, `mata_pelajaran`, `guru_mapel`, `kategori_soal`, `soal`, `soal_opsi`, `ujian`, `ujian_soal`, `ujian_kelas`, `exam_attempts` (status, token_used, started_at, finished_at, score_auto, score_essay, score_total, needs_grading), `exam_answers`, `exam_activity_logs`. Gunakan foreign key, index, dan migrasi yang bisa di-rollback.

## 10. Progress Fase

Agent wajib memperbarui centang di bagian ini. Status saat ini: **belum dimulai**.

### Fase 1 – Fondasi

- [x] Install Laravel 13, Livewire, Tailwind (Vite), SweetAlert2, KaTeX + mhchem, maatwebsite/excel
- [x] Setup `.env`, database, token palet warna solid
- **Selesai kalau:** `npm run build` sukses dan halaman kosong tampil dengan styling.

### Fase 2 – Database

- [x] Semua migrasi dan model beserta relasinya
- **Selesai kalau:** `php artisan migrate` sukses dan relasi model benar.

### Fase 3 – Auth & Role

- [x] Login 2 sisi (kiri gambar, kanan form)
- [x] Middleware role, redirect dashboard per role, rate limit login
- **Selesai kalau:** tiga role bisa login ke area masing-masing dan role lain ditolak.

### Fase 4 – Layout

- [x] Layout admin, guru, siswa (folder terpisah)
- [x] Sidebar hide/show berkategori, navbar dengan profil dan logout di pojok kanan atas
- **Selesai kalau:** tiga layout tampil benar di desktop dan mobile, sidebar bisa collapse.

### Fase 5 – Admin

- [x] CRUD user, kelas, mapel, penugasan guru
- [x] Import siswa/guru dari Excel
- [x] Dashboard statistik
- **Selesai kalau:** admin dapat mengelola semua data master.

### Fase 6 – Bank Soal (Guru)

- [x] CRUD soal semua tipe dengan bobot poin
- [x] Editor LaTeX dengan live preview, upload gambar
- [x] Import/export Excel dengan template
- **Selesai kalau:** soal berumus matematika, fisika, kimia tampil benar dan lolos import/export tanpa rumus rusak.

### Fase 7 – Manajemen Ujian

- [x] Buat ujian (soal, kelas, jadwal, durasi, acak soal/opsi, KKM)
- [x] Generate dan regenerate token, monitoring dasar
- **Selesai kalau:** ujian terjadwal dan token tampil di sisi guru.

### Fase 8 – Pengerjaan Siswa

- [x] Daftar ujian, input token (SweetAlert2)
- [x] Halaman ujian: navigasi soal, ragu-ragu, timer server, autosave, submit
- **Selesai kalau:** siswa bisa mengerjakan sampai selesai dan refresh tidak menghilangkan jawaban.

### Fase 9 – Anti-Cheat

- [x] Fullscreen otomatis, deteksi pelanggaran (JS)
- [x] Penutupan attempt di server, aturan token berbeda, pencatatan log
- **Selesai kalau:** pelanggaran menghentikan ujian, tidak bisa lanjut dengan refresh/back, dan hanya bisa masuk lagi dengan token baru.

### Fase 10 – Penilaian

- [x] Skor otomatis objektif
- [x] Koreksi essay manual + **log mencurigakan di halaman koreksi**
- [x] Rekap nilai dan export hasil
- **Selesai kalau:** nilai akhir benar dan status "Menunggu Koreksi" berubah setelah essay dinilai.

### Fase 11 – Finishing

- [x] Seeder lengkap (1 admin, guru, kelas, siswa, mapel Matematika/Fisika/Kimia, soal berumus, contoh ujian)
- [x] Test utama: penilaian otomatis, validasi token, alur pelanggaran, otorisasi role
- [x] README (instalasi, akun seeder, alur per role)
- **Selesai kalau:** `migrate --seed` dan `npm run build` sukses dan alur penuh lolos (guru buat soal + ujian + token → siswa mengerjakan fullscreen → pelanggaran menghentikan ujian → guru melihat log dan menilai essay).

## 11. Catatan Terakhir

Agent mengisi bagian ini di akhir setiap sesi: fase yang dikerjakan, keputusan penting, masalah yang belum selesai.

- **Fase 1 (Fondasi) Selesai**:
  - Memasang `livewire/livewire` (v4) dan `maatwebsite/excel` (v4) via Composer.
  - Memasang `sweetalert2` dan `katex` (termasuk modul ekstensi `mhchem` dan `auto-render`) via NPM.
  - Mengonfigurasi token warna solid (`primary`, `accent`, `neutral`, `success`, `danger`, `warning`) di `resources/css/app.css` dengan Tailwind v4 tanpa efek gradient.
  - Menyiapkan modul JavaScript modular: `resources/js/sweetalert.js` (notifikasi/konfirmasi SweetAlert2 terintegrasi Livewire event) dan `resources/js/katex-init.js` (render otomatis formula matematika, fisika, kimia).
  - Menyiapkan `welcome.blade.php` sebagai demonstrasi uji visual dan memastikan `npm run build` sukses 100%.
  - Belum ada kendala yang belum selesai. Siap dilanjutkan ke Fase 2 (Database & Model).

- **Fase 2 (Database) Selesai**:
  - Membuat 8 file migrasi database terstruktur: `kelas`, modifikasi `users` (kolom role, nomor_induk, kelas_id, telepon, foto, is_active), `mata_pelajaran`, `guru_mapel`, `kategori_soal`, `soal` & `soal_opsi`, `ujian`, `ujian_soal`, `ujian_kelas`, `exam_attempts`, `exam_answers`, serta `exam_activity_logs`.
  - Mengimplementasikan seluruh Model Eloquent beserta relasinya: `User`, `Kelas`, `MataPelajaran`, `GuruMapel`, `KategoriSoal`, `Soal`, `SoalOpsi`, `Ujian`, `UjianSoal`, `UjianKelas`, `ExamAttempt`, `ExamAnswer`, `ExamActivityLog`.
  - Memverifikasi migrasi dan rollback sukses (`php artisan migrate:rollback` dan `php artisan migrate` berjalan bersih).
  - Menambahkan automated test `ModelRelationTest` yang memverifikasi seluruh relasi antar model lulus 100% (15 assertions passed).
  - Kode diformat rapi dengan `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 3 (Auth & Role).

- **Fase 3 (Auth & Role) Selesai**:
  - Membuat halaman login 2 sisi (sisi kiri panel branding solid disembunyikan di mobile, sisi kanan formulir login responsif) menggunakan Livewire `app/Livewire/Auth/Login.php` dan `resources/views/livewire/auth/login.blade.php`.
  - Mendukung input login fleksibel: email atau nomor induk (NIP untuk guru, NISN untuk siswa).
  - Mengimplementasikan rate limiting login (maksimal 5 percobaan gagal per IP + ID, cooldown 60 detik) dan penolakan akun dinonaktifkan (`is_active = false`).
  - Mengimplementasikan middleware `EnsureRole` (`app/Http/Middleware/EnsureRole.php`) yang terdaftar di `bootstrap/app.php` untuk memproteksi prefix `/admin`, `/guru`, dan `/siswa`.
  - Mengimplementasikan pengalihan otomatis dashboard per role pada rute `/dashboard` dan rute awal root `/`.
  - Menyiapkan halaman dashboard awal per role (`Admin/Dashboard`, `Guru/Dashboard`, `Siswa/Dashboard`).
  - Menambahkan automated test `AuthRoleTest` yang memvalidasi otentikasi ketiga role, penolakan akses silang (403), validasi akun non-aktif, dan proteksi rate limiting (seluruh 10 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 4 (Layout).

- **Fase 4 (Layout) Selesai**:
  - Membuat komponen layout bersama di `resources/views/components/`: `navbar.blade.php` (dengan trigger toggle sidebar dan dropdown profil/logout di pojok kanan atas terintegrasi konfirmasi SweetAlert2), `sidebar-group.blade.php` (judul grup kategori), dan `sidebar-item.blade.php` (item link navigasi responsif terhadap state collapse).
  - Membuat layout terpisah untuk ketiga role: `resources/views/layouts/admin.blade.php`, `resources/views/layouts/guru.blade.php`, dan `resources/views/layouts/siswa.blade.php`.
  - Mengimplementasikan fitur sidebar hide/show (collapse ke ikon di desktop dengan penyimpanan state di `localStorage`, serta drawer overlay pada mobile).
  - Mengelompokkan menu sidebar dalam kategori yang jelas per role (Menu Utama, Master Data, Monitoring, Bank Soal, Ujian & Penilaian, Informasi).
  - Mengintegrasikan dashboard masing-masing role dengan layout barunya.
  - Menambahkan automated test `LayoutTest` yang memverifikasi seluruh layout, kategori menu, dan navbar (seluruh 13 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 5 (Admin).

- **Fase 5 (Admin) Selesai**:
  - Mengimplementasikan CRUD Data Pengguna (`app/Livewire/Admin/Users/Index.php`) lengkap dengan pencarian, filter role/kelas, form modal, toggle aktif/nonaktif, dan proteksi akun diri sendiri.
  - Mengimplementasikan CRUD Data Kelas (`app/Livewire/Admin/Kelas/Index.php`) dan CRUD Mata Pelajaran (`app/Livewire/Admin/Mapel/Index.php`).
  - Mengimplementasikan CRUD Penugasan Guru (`app/Livewire/Admin/GuruMapel/Index.php`) dengan validasi anti-duplikasi penugasan.
  - Mengimplementasikan fitur Import Pengguna via Excel/CSV (`app/Imports/UsersImport.php`) dengan validasi per baris dan laporan baris gagal, serta endpoint unduh template CSV (`app/Http/Controllers/Admin/UserTemplateController.php`).
  - Menambahkan dashboard statistik operasional real-time di Admin Dashboard.
  - Menambahkan automated test `AdminMasterDataTest` yang memverifikasi seluruh fungsionalitas master data admin dan import Excel (seluruh 20 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 6 (Bank Soal Guru).

- **Fase 6 (Bank Soal Guru) Selesai**:
  - Mengimplementasikan `SoalPolicy` untuk memastikan guru hanya dapat mengelola butir soal miliknya sendiri.
  - Mengimplementasikan daftar Bank Soal (`app/Livewire/Guru/Soal/Index.php`) lengkap dengan filter tipe, mata pelajaran, kategori, pencarian, dan konfirmasi hapus SweetAlert2.
  - Mengimplementasikan Editor Soal fleksibel (`app/Livewire/Guru/Soal/Editor.php`) untuk 5 tipe soal (pilihan ganda, pilihan ganda kompleks, benar/salah, isian singkat, essay) dengan bobot poin per soal, upload media gambar, quick formula insert, serta panel live preview KaTeX + mhchem real-time.
  - Mengimplementasikan Import & Export Excel/CSV (`SoalsImport`, `SoalsExport`, `SoalExportController`) dengan validasi per baris, pelaporan baris gagal, dan preservasi formula LaTeX matematika/fisika/kimia.
  - Menambahkan automated test `GuruBankSoalTest` yang memverifikasi CRUD 5 tipe soal, bobot poin, otorisasi guru, import Excel, dan preservasi rumus (seluruh 27 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 7 (Manajemen Ujian).

- **Fase 7 (Manajemen Ujian) Selesai**:
  - Mengimplementasikan `UjianPolicy` (`app/Policies/UjianPolicy.php`) untuk memastikan guru hanya dapat mengelola dan memonitor ujian miliknya sendiri.
  - Mengimplementasikan `ExamTokenService` (`app/Services/ExamTokenService.php`) untuk menghasilkan token alfanumerik acak 6 digit tanpa karakter ambigu dan regenerasi token anti-duplikasi saat terjadi pelanggaran siswa.
  - Mengimplementasikan Daftar Jadwal & Token Ujian (`app/Livewire/Guru/Ujian/Index.php` & `resources/views/livewire/guru/ujian/index.blade.php`) dengan pencarian, filter mata pelajaran & status pengerjaan, tombol ganti token, toggle status aktif, dan hapus ujian dengan konfirmasi SweetAlert2.
  - Mengimplementasikan Editor Ujian (`app/Livewire/Guru/Ujian/Editor.php` & `resources/views/livewire/guru/ujian/editor.blade.php`) lengkap dengan pemilihan target banyak kelas, acak urutan soal, acak opsi pilihan ganda, tampilkan nilai, generator token, modal pemilih butir soal dari bank soal beserta preview KaTeX, pengurutan soal (move up/down), serta bobot poin override per butir soal.
  - Mengimplementasikan Monitoring Ujian Real-Time (`app/Livewire/Guru/Ujian/Monitoring.php` & `resources/views/livewire/guru/ujian/monitoring.blade.php`) yang menampilkan kartu token besar dengan fitur salin & regenerate token, statistik agregat status peserta (total, belum mulai, berlangsung, selesai, dilanggar), tabel status siswa per kelas, modal audit log aktivitas/pelanggaran siswa, dan tombol izin ulang (reset attempt).
  - Menambahkan automated test `GuruUjianTest` (`tests/Feature/GuruUjianTest.php`) yang memverifikasi seluruh alur manajemen ujian, isolasi otorisasi guru, regenerasi token, dan fitur monitoring (seluruh 33 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 8 (Pengerjaan Siswa).

- **Fase 8 (Pengerjaan Siswa) Selesai**:
  - Mengimplementasikan layanan penilaian otomatis `ExamScoringService` (`app/Services/ExamScoringService.php`) yang mengevaluasi soal objektif (pilihan ganda, PG kompleks, benar/salah, isian singkat) berdasarkan kunci `is_benar` dan bobot poin, serta menandai `needs_grading = true` jika terdapat soal essay.
  - Mengimplementasikan layout ruang ujian khusus `resources/views/layouts/exam.blade.php` tanpa sidebar, terintegrasi KaTeX math renderer dan SweetAlert2.
  - Mengimplementasikan daftar ujian siswa (`app/Livewire/Siswa/Ujian/Index.php` & `resources/views/livewire/siswa/ujian/index.blade.php`) dengan tab Ujian Tersedia, Akan Datang, dan Riwayat, dialog prompt input token SweetAlert2, rate limiting input token (5x gagal/menit), serta penolakan token lama pada attempt yang berstatus `dilanggar`.
  - Mengimplementasikan ruang pengerjaan ujian (`app/Livewire/Siswa/Ujian/Kerjakan.php` & `resources/views/livewire/siswa/ujian/kerjakan.blade.php`) dengan pengamanan kunci jawaban (kunci jawaban tidak pernah dikirim ke browser), properti `#[Locked]`, autosave instan ke tabel `exam_answers`, navigasi nomor soal dengan kode warna (dijawab, ragu-ragu, belum dijawab), timer mundur berbasis server, dan submit ujian dengan konfirmasi SweetAlert2.
  - Menambahkan automated test `SiswaUjianTest` (`tests/Feature/SiswaUjianTest.php`) dengan 8 skenario pengujian pengerjaan, validasi token, autosave, persistensi saat refresh, penandaan ragu-ragu, dan penilaian otomatis (seluruh 41 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 9 (Anti-Cheat).

- **Fase 9 (Anti-Cheat) Selesai**:
  - Mengimplementasikan modul JavaScript anti-cheat `resources/js/anti-cheat.js` yang terintegrasi di `resources/js/app.js`: prompt aktivasi fullscreen otomatis, deteksi keluar fullscreen (`fullscreenchange`), deteksi tab hidden (`visibilitychange`), deteksi window blur, pemblokiran klik kanan (context menu), pemblokiran copy/cut/paste, pemblokiran tombol pintas berbahaya (F12, Ctrl+Shift+I/J/C, Ctrl+U, Ctrl+P, PrintScreen, Ctrl+S).
  - Mengimplementasikan penutupan attempt di server (`recordViolation` dan `logActivity` di `app/Livewire/Siswa/Ujian/Kerjakan.php`): status otomatis diubah menjadi `dilanggar`, waktu pengerjaan dihentikan, sisa jawaban disimpan, jumlah pelanggaran dihitung, dan detail audit tercatat di tabel `exam_activity_logs`.
  - Mengimplementasikan deteksi sesi ganda (*multi-session protection* berbasis `device_id`/session binding) dan pemblokiran total refresh/back/re-enter URL pada attempt yang telah dilanggar lewat lifecycle `boot()` dan `mount()`.
  - Memastikan aturan token berbeda berlaku: siswa yang dilanggar ditolak jika memasukkan token lama dan hanya dapat masuk kembali setelah guru meregenerasi token baru.
  - Menambahkan automated test `AntiCheatTest` (`tests/Feature/AntiCheatTest.php`) dengan 6 skenario pengujian penutupan attempt, pencatatan log audit, penolakan token lama, penerimaan token baru pasca-regenerasi, logging aktivitas non-kritis, dan deteksi multi-sesi (seluruh 47 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 10 (Penilaian).

- **Fase 10 (Penilaian) Selesai**:
  - Mengimplementasikan daftar antrean koreksi essay guru (`app/Livewire/Guru/Penilaian/KoreksiList.php` & `resources/views/livewire/guru/penilaian/koreksi-list.blade.php`) dengan filter ujian, kelas, status koreksi, dan pencarian siswa.
  - Mengimplementasikan lembar penilaian essay interaktif (`app/Livewire/Guru/Penilaian/KoreksiAttempt.php` & `resources/views/livewire/guru/penilaian/koreksi-attempt.blade.php`) lengkap dengan **panel audit log aktivitas & pelanggaran mencurigakan siswa** (menampilkan timeline rekaman keluar fullscreen, tab hidden, blur, dll secara transparan sebelum memberi nilai), validasi skor maksimal sesuai bobot poin soal, input catatan/feedback guru, dan pembaruan otomatis status `needs_grading = false` beserta kalkulasi nilai akhir total.
  - Mengimplementasikan rekapitulasi nilai ujian (`app/Livewire/Guru/Penilaian/Rekap.php` & `resources/views/livewire/guru/penilaian/rekap.blade.php`) dengan statistik kelulusan KKM, analisis nilai tertinggi/terendah/rata-rata, dan filter kelas.
  - Mengimplementasikan ekspor rekap nilai ke format Excel (.xlsx) dan CSV via Maatwebsite Excel (`app/Exports/NilaiUjianExport.php` & `app/Http/Controllers/Guru/NilaiExportController.php`).
  - Menambahkan automated test `GuruPenilaianTest` (`tests/Feature/GuruPenilaianTest.php`) dengan 7 skenario pengujian koreksi essay, validasi batas nilai, timeline log pelanggaran, rekap nilai, dan ekspor file (seluruh 54 test di test suite lulus 100%).
  - Kode lolos formatting `pint` dan aset teruji dengan `npm run build`. Siap dilanjutkan ke Fase 11 (Finishing).

- **Fase 11 (Finishing) Selesai**:
  - Mengimplementasikan Seeder Lengkap (`database/seeders/DatabaseSeeder.php`):
    - 1 Akun Administrator (`admin@cbt.com`, nomor induk: `ADM001`).
    - 3 Kelas (`X MIPA 1`, `XI MIPA 1`, `XII MIPA 1`).
    - 3 Mata Pelajaran Sains (`Matematika` - MTK, `Fisika` - FIS, `Kimia` - KIM).
    - 3 Guru Mapel (`Budi Santoso, M.Pd.` [MTK], `Dewi Lestari, S.Si.` [FIS], `Hendra Wijaya, M.Sc.` [KIM]) dengan relasi penugasan kelas.
    - 5 Siswa dengan NISN unik dan penempatan kelas.
    - Bank soal lengkap dengan format KaTeX LaTeX (`$...$`, `$$...$$`, `\ce{...}`) mencakup seluruh 5 tipe butir soal (Pilihan Ganda, PG Kompleks, Benar/Salah, Isian Singkat, Essay).
    - 3 Jadwal Ujian (PTS Matematika, Ulangan Harian Fisika, Ujian Kimia) dengan token aktif, alokasi kelas target, dan point override.
    - Data attempt siswa realistis (attempt selesai menunggu penilaian essay, attempt yang terkena status pelanggaran anti-cheat dengan audit log `fullscreen_exit` & `tab_hidden`, serta attempt yang telah dinilai tuntas).
  - Mengimplementasikan Automated Integration Test (`tests/Feature/FullExamFlowTest.php`) yang memverifikasi seluruh siklus end-to-end:
    - Guru membuat butir soal formula LaTeX dan menjadwalkan ujian dengan token.
    - Siswa memasukkan token, divalidasi, dan mengerjakan soal (autosave).
    - Deteksi pelanggaran anti-cheat menghentikan ujian di server (`status = dilanggar`) dan mencatat audit log.
    - Aturan token baru: siswa ditolak saat mencoba masuk lagi dengan token lama yang telah dilanggar.
    - Guru meregenerasi token baru di panel monitoring.
    - Siswa masuk kembali dengan token baru, menyelesaikan ujian, dan submit.
    - Guru memeriksa log kecurangan, menilai soal essay, dan memvalidasi skor akhir (`needs_grading = false`).
    - Verifikasi otorisasi role terisolasi (403) dan penilaian otomatis seluruh tipe objektif.
  - Menyusun Dokumentasi Lengkap (`README.md`): ringkasan aplikasi, daftar fitur unggulan, tabel tech stack, panduan instalasi langkah demi langkah, tabel kredensial seeder semua role, alur operasional kerja per role, arsitektur anti-cheat murni browser, serta instruksi testing & code formatting.
  - Seluruh rangkaian test suite (57 tests, 294 assertions) lulus 100% tanpa error (`php artisan test`).
  - Pemformatan kode PSR-12 / Pint bersih 100% (`./vendor/bin/pint`).
  - Kompilasi aset Vite frontend sukses 100% (`npm run build`).
  - Seluruh fase (Fase 1 sampai Fase 11) dari proyek CBT CBTv2 telah **tuntas secara paripurna**.

- **Komponen Searchable Dropdown Terpadu (Seluruh Dropdown Berfitur Pencarian)**:
  - Membuat komponen Blade `<x-searchable-select>` (`resources/views/components/searchable-select.blade.php`) terintegrasi Alpine.js (`resources/js/searchable-select.js`).
  - Mengganti seluruh elemen `<select>` di seluruh view aplikasi menjadi searchable dropdown yang mendukung:
    - Input pencarian real-time (case-insensitive substring filtering).
    - Navigasi keyboard penuh (Panah Bawah, Panah Atas, Enter untuk memilih, Escape untuk menutup).
    - Sinkronisasi dua arah otomatis dengan Livewire `wire:model` dan `wire:model.live` via native event dispatching (`change` & `input`) serta DOM MutationObserver saat Livewire me-render ulang opsi.
    - Desain solid color tokens Tailwind CSS v4 tanpa ketergantungan library pihak ketiga eksternal.
  - Seluruh rangkaian test suite (67 tests, 321 assertions) lulus 100%, Pint bersih, dan Vite build sukses.

- **Perbaikan Seluruh Menu Dead Link (Eliminasi `href="#"`)**:
  - Menghilangkan seluruh tautan mati (`href="#"`) pada sidebar Admin dan Siswa.
  - Mengimplementasikan modul **Monitoring Ujian Global Admin** (`app/Livewire/Admin/Monitoring/Index.php` & `resources/views/livewire/admin/monitoring/index.blade.php`) lengkap dengan rute `/admin/monitoring`, filter mapel/guru/status, agregat peserta aktif/pelanggaran, dan modal detail audit peserta per ujian.
  - Mengimplementasikan modul **Statistik & Rekap Nilai Admin** (`app/Livewire/Admin/Rekap/Index.php` & `resources/views/livewire/admin/rekap/index.blade.php`) lengkap dengan rute `/admin/rekap`, filter ujian/mapel/kelas, dan tabel performa akademik siswa.
  - Memperbaiki menu Siswa **Riwayat & Hasil** dengan rute dinamis `/siswa/ujian?tab=riwayat` terintegrasi atribut `#[Url]` dan lifecycle `mount()`.
  - Mengimplementasikan modul **Tata Tertib & Panduan Asesmen Siswa** (`app/Livewire/Siswa/TataTertib.php` & `resources/views/livewire/siswa/tata-tertib.blade.php`) dengan rute `/siswa/tata-tertib`.
  - Menambahkan automated test di `LayoutTest` yang memverifikasi tidak ada satupun `href="#"` yang tersisa di seluruh sidebar dan seluruh rute menu dapat diklik dengan status 200. Seluruh test suite (68 tests, 335 assertions) lulus 100%.

- **Modul Pengaturan CBT & Pengaturan Zona Waktu Indonesia (WIB, WITA, WIT)**:
  - Membuat tabel `cbt_settings` (key-value store) dan model `CbtSetting` untuk menyimpan konfigurasi global sistem CBT.
  - Mengimplementasikan modul **Pengaturan CBT Admin** (`app/Livewire/Admin/Settings/Index.php` & `resources/views/livewire/admin/settings/index.blade.php`) dengan rute `/admin/pengaturan`.
  - Mengintegrasikan **Pengaturan 3 Zona Waktu Indonesia**:
    - **WIB (Waktu Indonesia Barat - UTC+7)**: `Asia/Jakarta` (Jawa, Sumatera, Kalimantan Barat & Tengah).
    - **WITA (Waktu Indonesia Tengah - UTC+8)**: `Asia/Makassar` (Bali, NTB, NTT, Sulawesi, Kalimantan Selatan, Timur & Utara).
    - **WIT (Waktu Indonesia Timur - UTC+9)**: `Asia/Jayapura` (Maluku, Maluku Utara, Papua & Sekitarnya).
  - Mengonfigurasi `AppServiceProvider::boot()` agar secara dinamis memuat zona waktu terpilih ke PHP runtime `date_default_timezone_set()` dan `config(['app.timezone'])` secara aman.
  - Seluruh jadwal ujian, server timer, dan log anti-cheat otomatis tersinkronisasi secara akurat sesuai zona waktu wilayah sekolah/pembeli.
  - Menambahkan automated test `AdminSettingsTest` (seluruh 77 tests di test suite lulus 100%).

- **Fitur Reset Password Pengguna 1-Klik (Default Password dari Pengaturan)**:
  - Menambahkan konfigurasi `default_password` pada Pengaturan CBT Admin (`/admin/pengaturan`) di bawah section **Autentikasi & Password Default Pengguna** (default: `password123` atau dapat disesuaikan admin/sekolah).
  - Menambahkan tombol aksi **Reset Password (1-Klik)** pada setiap baris tabel Manajemen Pengguna (`/admin/users`) dengan konfirmasi SweetAlert2.
  - Admin dapat mereset kata sandi akun siswa maupun guru dalam satu kali klik tanpa perlu mengetik ulang password secara manual.
  - Password akun langsung diperbarui menggunakan Hash dari password default yang berlaku di pengaturan, serta menampilkan notifikasi sukses berisi nama akun dan kata sandi baru untuk kemudahan admin membagikan info ke pengguna.
  - Menambahkan automated test di `AdminSettingsTest` (`test_admin_can_reset_user_password_with_one_click`). Seluruh rangkaian test suite (78 tests, 374 assertions) lulus 100%.

- **Peningkatan Estetika & Fungsionalitas Dashboard Administrator**:
  - Mendesain ulang `app/Livewire/Admin/Dashboard.php` dan `resources/views/livewire/admin/dashboard.blade.php` dengan palet warna solid tokens Tailwind CSS v4 (tanpa efek gradient sesuai aturan desain UI).
  - Menambahkan **Hero Banner Selamat Datang**: identitas sekolah dinamis, tahun ajaran & semester aktif, jam server real-time dengan zona waktu Indonesia (WIB/WITA/WIT), serta tombol aksi cepat (Kelola Pengguna, Monitoring Ujian, Pengaturan CBT).
  - Menambahkan **5 Solid Cards Aktivitas Ujian Real-Time**: Ujian Aktif, Peserta Sedang Mengerjakan (dengan indikator live pulse), Peserta Selesai, Pelanggaran Anti-Cheat Ditutup Server, dan Antrean Koreksi Essay.
  - Menambahkan **4 Cards Ringkasan Data Master**: Total Siswa, Total Guru Pengampu, Total Rombel Kelas & Mapel, dan Total Butir Bank Soal & Paket Ujian.
  - Menambahkan **Tabel Jadwal & Token Ujian Terkini** dengan link pintas ke monitoring.
  - Menambahkan **Widget Radar Pengawasan Anti-Cheat Terkini (Live Audit Feed)** yang menampilkan riwayat pelanggaran browser peserta (keluar fullscreen, tab hidden, shortcut, dll) secara instan.
  - Menambahkan **Spesifikasi Konfigurasi Sistem CBT**: status proteksi server, zona waktu aktif, dan password default reset.

- **Penerapan Tema Sidebar "Clean Light" & Fitur Dark Mode di Navbar**:
  - Mengonfigurasi sidebar ke tema **Clean Light** di seluruh layout (`resources/views/layouts/{admin,guru,siswa}.blade.php`): background putih bersih (`bg-white dark:bg-neutral-900`), border pembatas tipis (`border-neutral-200 dark:border-neutral-800`), logo header terang, dan item navigasi abu-abu netral (`text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800`).
  - Menu aktif menggunakan balok solid kontras tinggi `bg-primary text-white font-semibold shadow-xs`.
  - Mengimplementasikan **Tombol Toggle Dark Mode di Navbar Atas** (`resources/views/components/navbar.blade.php`) dengan transisi ikon dinamis (Matahari untuk mode gelap, Bulan untuk mode terang).
  - Menyimpan status tema di `localStorage ('cbt_theme')` dan menyematkan inline script anti-flicker di `<head>` untuk transisi instan tanpa jeda putih saat reload.
  - Menambahkan modul `resources/js/dark-mode.js` dan konfigurasi `@custom-variant dark (&:where(.dark, .dark *));` pada `resources/css/app.css`.
  - Menambahkan automated test di `LayoutTest` (`test_navbar_renders_dark_mode_toggle_button`). Seluruh rangkaian test suite (79 tests, 377 assertions) lulus 100%.

- **Penyempurnaan Arsitektur Dark Mode Global (Senior Software Engineer Spec)**:
  - Mengatasi masalah kontras dan kebocoran kartu terang saat beralih ke mode gelap dengan menerapkan lapisan arsitektur CSS global terpadu di `resources/css/app.css`.
  - Seluruh kartu dan panel `.bg-white` otomatis dikonversi ke warna dark slate solid `var(--color-neutral-900)` (`#0f172a`) di bawah selector `.dark`.
  - Mengonfigurasi kontras tipografi lengkap: teks utama `.text-neutral-900`/`800` menjadi putih bersih (`#ffffff`), teks sekunder `.text-neutral-700`/`600` menjadi abu-abu terang (`#cbd5e1`), dan teks pendukung `.text-neutral-500`/`400` menjadi `#94a3b8`.
  - Mengonfigurasi highlight teks semantik (`text-primary-800`, `text-danger-800`, `text-success-800`, dsb.) agar otomatis beradaptasi menjadi warna cerah terbaca (Blue 300, Red 300, Green 300) pada dark mode.
  - Menyesuaikan badge berwarna lembut (`bg-primary-50`, `bg-danger-50`, dsb.), input form, modal, table hover, dan popup SweetAlert2 agar berpenampilan solid dan berdaya kontras tinggi.
  - Memperbarui `resources/js/dark-mode.js` dengan sinkronisasi ke `document.body` serta lifecycle hook `livewire:navigated` untuk persistensi tema saat perpindahan halaman.
  - Terverifikasi 100% pada mode terang (Clean Light murni) dan mode gelap (Solid Dark) melalui pengujian visual headless. Seluruh automated test suite (79 tests, 377 assertions) lulus 100%.

- **Peningkatan Estetika Kartu Guru (Gravity Line & Interactive Micro-Interactions)**:
  - Mengimplementasikan elemen visual modern **Gravity Line Card** (`.card-gravity` dan `.card-gravity-left`) khusus pada area kerja Guru (Dashboard, Bank Soal, Jadwal & Monitoring Ujian, dan Koreksi Lembar Essay).
  - Garis aksen solid (`var(--gravity-color)`) berada di atas/kiri card: dalam kondisi idle memiliki aksen micro-line yang elegan, dan saat kursor diarahkan (hover), garis memanjang dinamis melintasi seluruh lebar card dengan efek elevasi melayang (*anti-gravity levitation* `translateY(-3px)` dan solid soft shadow) menggunakan kurva transisi fisika `cubic-bezier(0.4, 0, 0.2, 1)`.
  - Mendukung varian token warna semantik solid sesuai aturan CBT AGENTS.md (tanpa gradient): `card-gravity-primary`, `card-gravity-accent`, `card-gravity-success`, `card-gravity-warning`, `card-gravity-danger`, dan `card-gravity-neutral`.
  - Menerapkan `.card-gravity-left` untuk baris daftar data dan butir soal mandiri (garis aksen vertikal meluncur ke bawah saat disorot).
  - Mengadaptasi seluruh styling secara sempurna pada Light Mode maupun Dark Mode.
  - Memverifikasi build aset `npm run build` berhasil bersih dan seluruh 89 automated tests (414 assertions) lulus 100%.

- **Input Pilihan Jawaban Fleksibel & Auto-Expanding di Editor Soal Guru (`/guru/soal/create`)**:
  - Mengganti input single-line `<input type="text">` pada opsi jawaban pilihan ganda, PG kompleks, dan benar/salah menjadi elemen textarea auto-expanding adaptif (`x-data` resize Alpine.js).
  - Textarea otomatis membesar ke bawah (*auto-grow*) ketika opsi jawaban panjang, memiliki kalimat banyak, ataupun terdapat baris baru/rumus KaTeX, dan kembali ringkas jika teks pendek (minimal tinggi setara 1 baris input).
  - Mengatur alignment vertikal label (`A`, `B`, `C`, dsb.) dan radio/checkbox agar tetap proporsional dan presisi di bagian atas (`items-start`, `shrink-0`) saat opsi memanjang.
  - Memperbarui panel Pratinjau KaTeX Real-Time di sisi kanan agar otomatis membungkus teks panjang (`break-words`, `leading-relaxed`, `{!! nl2br(...) !!}`) tanpa terpotong atau merusak layout.
  - Menambahkan automated test di `GuruBankSoalTest` (`test_guru_can_create_question_with_flexible_long_multiline_options`). Seluruh 90 automated tests (420 assertions) lulus 100%.

- **Pembatasan Pemilihan Mata Pelajaran Sesuai Tugas Mengajar Guru (`/guru/ujian/create` & `/guru/soal/create`)**:
  - Membatasi daftar mata pelajaran di formulir pembuatan ujian dan pembuatan soal agar strictly sesuai penugasan `guru_mapel` yang diampu oleh akun guru yang sedang login.
  - Jika guru hanya mengampu **1 mata pelajaran** (sebagian besar guru sekolah), mata pelajaran otomatis terisi dan tampil dalam kartu terkunci (*locked badge*: "Terkunci (Mata Pelajaran Anda)"), sehingga guru tidak dapat memilih atau mengganti ke mata pelajaran lain.
  - Jika guru mengampu lebih dari 1 mata pelajaran, dropdown hanya menampilkan mata pelajaran yang diampunya saja dan menolak mata pelajaran milik guru lain.
  - Menambahkan validasi ketat di sisi server (`save()`): jika request dimanipulasi dengan ID mapel yang bukan hak ajarnya, sistem langsung menolak dengan pesan error validasi.
  - Menambahkan automated test di `GuruUjianTest` (`test_guru_can_only_create_exam_for_their_assigned_subject`). Seluruh 91 automated tests (425 assertions) lulus 100%.

- **Implementasi Animated Dark Mode Toggle Switch (Uiverse.io by jubayer-10) di Navbar Atas**:
  - Mengganti tombol ikon tunggal di navbar bersama (`resources/views/components/navbar.blade.php`) dengan animated toggle switch bernuansa matahari dan bulan sabit.
  - Saat mode terang: bola matahari oranye-kuning cerah berada di kiri dengan ikon matahari putih kontras di dalamnya.
  - Saat mode gelap: bola bergeser mulus ke kanan menjadi bola malam zinc-900 dengan ikon bulan sabit putih bercahaya di atas background gelap.
  - Dilengkapi efek animasi mikro interaktif `active:after:w-[50px]`, `peer-checked:after:translate-x-[-100%]`, dan transisi 300ms.
  - Diberikan skala proporsional yang presisi pada navbar desktop maupun mobile (`scale-[0.62] sm:scale-[0.70]`) tanpa mengganggu tinggi navbar.
  - Terintegrasi penuh dengan Alpine.js, sistem event `cbt-theme-changed`, dan persistensi `localStorage`.
  - Seluruh 91 automated tests (425 assertions) dan aset build Vite sukses 100%.

- **Penyelarasan Ukuran Vertikal Navbar dengan Header Sidebar**:
  - Mengunci tinggi vertikal navbar pada `resources/views/components/navbar.blade.php` dengan deklarasi tegas `h-16 max-h-16 shrink-0` agar identik 1:1 (tepat 64px) dengan header sidebar (`<aside> > div.h-16.shrink-0`).
  - Mengisolasi container animasi toggle switch Uiverse ke dalam kotak layout terukur `w-[78px] h-9` (36px) dengan `overflow-visible`, sehingga tidak merenggangkan atau mendistorsi tinggi baris navbar.
  - Memastikan garis batas bawah (`border-b border-neutral-200 dark:border-neutral-800`) antara header sidebar di sebelah kiri dan navbar di sebelah kanan terhubung lurus sejajar secara horizontal tanpa selisih piksel.
  - Seluruh 91 automated tests (425 assertions) dan build aset Vite sukses 100%.

- **Penyederhanaan Tampilan & Eliminasi Animasi Berlebih pada Area Guru**:
  - Merespons umpan balik pengguna mengenai animasi kartu guru yang dinilai berlebihan dan mengganggu fokus pengajar.
  - Menghapus efek animasi bouncing/melayang (`translateY(-3px)`, `translateX(3px)`), laser line ekspansi (`width: 100%`), dan perubahan shadow ekstrem pada kartu guru (`resources/css/app.css`).
  - Mengembalikan styling kartu pada seluruh antarmuka Guru (`dashboard`, `soal/index`, `ujian/index`, `ujian/monitoring`, `penilaian/koreksi-list`) ke kartu standar yang bersih, rapi, dan stabil: `bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl shadow-xs`.
  - Menghapus animasi `animate-ping` yang berkedip mencolok pada kartu statistik ujian aktif.
  - Tampilan portal Guru kini tetap modern, profesional, tenang, dan tidak berlebihan, selaras dengan prinsip desain CBT pada Aturan Desain UI (Rule 7).
  - Seluruh 91 automated tests (425 assertions) lulus 100%, Pint bersih, dan Vite build sukses.

- **Perbaikan Komprehensif Ruang Ujian Siswa (Exam Siswa Fixes)**:
  - **Dukungan Dark Mode Penuh di Ruang Ujian**: Menambahkan skrip inisialisasi tema instan di `<head>` `resources/views/layouts/exam.blade.php` sehingga mode gelap tidak mengalami efek flickering putih saat masuk ujian. Mengaplikasikan token warna solid gelap (`dark:bg-neutral-900`, `dark:border-neutral-800`, `dark:text-white`, `dark:text-neutral-300`, `dark:hover:bg-neutral-800/60`) pada seluruh elemen soal (pilihan ganda, PG kompleks, benar/salah, isian singkat, essay), navigasi grid nomor soal, panel status ragu-ragu, dan status timer.
  - **Stabilisasi Deteksi Anti-Cheat & Pencegahan False-Positive**:
    - Menambahkan jendela toleransi 3 detik (`isInitializing`) saat halaman pengerjaan pertama kali dimuat agar transisi browser tidak langsung memicu penutupan ujian.
    - Menambahkan state `hasEnteredFullscreen` sehingga event keluar fullscreen hanya akan memicu pelanggaran jika siswa memang telah berhasil mengaktifkan mode fullscreen.
    - Menyesuaikan batas waktu toleransi `window.blur` menjadi 1500ms dan mengecualikan event blur ketika dialog modal SweetAlert2 sedang aktif/terbuka.
    - Mengikat pemicu aktivasi fullscreen (`requestFullscreen()`) langsung pada gesture klik user pada tombol konfirmasi SweetAlert2 sebelum diarahkan ke pengerjaan.
  - **Pencegahan Error SPA Navigation Cross-Layout**:
    - Menghapus parameter `navigate: true` pada `redirect()` saat berpindah dari layout dashboard/daftar ujian (`layouts.siswa` dengan sidebar) ke ruang pengerjaan ujian (`layouts.exam` standalone tanpa sidebar) di `app/Livewire/Siswa/Ujian/Index.php` untuk memastikan siklus render JavaScript dan event listener anti-cheat berjalan bersih.
    - Menambahkan validasi proteksi jika ujian belum memiliki butir soal (`soals()->count() === 0`) agar siswa tidak terperangkap dalam layar kosong.
    - Memperbaiki parsing linter Intelephense dengan menggunakan atribut `#[Layout]` dan `#[Title]` di `Index.php`, `TataTertib.php`, dan `Kerjakan.php`.
  - **Implementasi Fitur Kesiapan Operasional Publikasi (Production-Ready Release Features)**:
  - **Fitur A - Deteksi Koneksi Internet Siswa & Auto Resync Offline**:
    - Menambahkan real-time badge indikator internet (`ONLINE` hijau / `OFFLINE` merah) di navbar ruang ujian siswa (`resources/views/livewire/siswa/ujian/kerjakan.blade.php`).
    - Event listener `window.addEventListener('offline')` dan `window.addEventListener('online')` via Alpine.js.
    - Banner peringatan darurat offline saat koneksi terputus dan antrean penyimpanan lokal (`localStorage.setItem('cbt_offline_queue_{attemptId}')`).
    - Sinkronisasi massal otomatis ke database server (`syncOfflineAnswers()`) begitu perangkat siswa kembali terhubung ke jaringan internet, tanpa kehilangan satupun jawaban siswa.
  - **Fitur B - Cetak Kartu Peserta Ujian Standar A4**:
    - Kontroller cetak `app/Http/Controllers/Print/KartuPesertaController.php` dengan rute `/admin/cetak/kartu-peserta` dan `/guru/cetak/kartu-peserta`.
    - Template layout cetak `resources/views/print/kartu-peserta.blade.php` dengan format grid A4 (2 kolom, 4-8 kartu per halaman), foto siswa, No. Induk, Nama, Username, Password, dan kolom tanda tangan panitia. Dilengkapi styling khusus `@media print` dan toolbar kontrol cetak/filter kelas.
    - Tombol pintas cetak kartu ditambahkan di Header Data Pengguna Admin dan menu sidebar Admin & Guru.
  - **Fitur C - Cetak Berita Acara & Daftar Hadir Ujian Standar A4**:
    - Kontroller cetak `app/Http/Controllers/Print/DokumenUjianController.php` dengan rute cetak berita acara dan daftar hadir per ujian.
    - Template cetak Berita Acara Pelaksanaan Ujian (`resources/views/print/berita-acara.blade.php`) lengkap dengan kop instansi, rincian jadwal, statistik peserta (hadir, tidak hadir, dilanggar), catatan pengawas, dan tanda tangan 2 pengawas ruang.
    - Template cetak Daftar Hadir Peserta Ujian (`resources/views/print/daftar-hadir.blade.php`) dengan kolom Nomor, NISN, Nama Siswa, Kelas, Status Pengerjaan, dan kotak tanda tangan/paraf selang-seling peserta.
    - Menu dropdown cetak dokumen ditambahkan di Monitoring Guru dan Admin.
  - **Fitur D - Siaran Pengumuman Guru ke Layar Siswa (Live Announcement Broadcast)**:
    - Migrasi tabel `ujian_pengumuman` (`ujian_id`, `guru_id`, `pesan`, `tipe`, `is_active`) dan model Eloquent `App\Models\UjianPengumuman`.
    - Di ruang Guru Monitoring: modal siaran pengumuman instan dengan pilihan jenis pesan (*Informasi*, *Peringatan*, *Penting/Bahaya*), serta tabel daftar pengumuman aktif dengan tombol nonaktifkan.
    - Di layar Siswa Ujian: banner pengumuman bergerak di atas lembar soal yang otomatis diperbarui secara live (`wire:poll.15s`) serta notifikasi toast SweetAlert2 saat ada pengumuman baru dari pengawas.
  - **Fitur E - Reset Password Cepat 1-Klik**:
    - Tombol Reset Password 1-Klik di tabel Data Pengguna Admin (`app/Livewire/Admin/Users/Index.php`) dan di tabel peserta Monitoring Guru (`app/Livewire/Guru/Ujian/Monitoring.php`).
    - Menyetel ulang password siswa ke password default sekolah atau nomor induk (NISN) secara instan tanpa perlu mengetik ulang, dengan dialog konfirmasi SweetAlert2.
  - **Pengujian & Validasi Mutu**:
    - Menambahkan test suite baru `tests/Feature/FiturTambahanPublishTest.php`.
    - Seluruh **97 automated tests (461 assertions)** lulus 100%, seluruh kode rapi terformat dengan Laravel Pint, dan kompilasi Vite (`npm.cmd run build`) sukses tanpa error.

- **Penyempurnaan Halaman Manajemen Cetak Kartu Peserta (`/guru/cetak/kartu-peserta` & `/admin/cetak/kartu-peserta`)**:
  - Merespons kebutuhan pengguna dengan mengubah alur yang semula langsung menampilkan kertas print A4 menjadi **Halaman Portal Resmi** di dalam layout Guru dan Admin (`layouts.guru` dan `layouts.admin`).
  - Menyediakan navigasi lengkap: header breadcrumb, filter kelas, input pencarian siswa real-time, toggle switch tampilkan/sembunyikan password, checkbox "Pilih Semua" dan checklist per siswa.
  - Menyediakan tombol aksi fleksibel: **"Cetak Semua (Kelas Ini)"**, **"Cetak Terpilih (X Siswa)"**, dan tombol cetak per baris siswa.
  - Memisahkan tampilan cetak print fisik ke endpoint `/guru/cetak/kartu-peserta/print` dan `/admin/cetak/kartu-peserta/print` dengan layout grid A4 (2 kolom).
  - Menambahkan tombol **"Kembali"** yang jelas pada toolbar cetak serta fungsi `smartClose()` (fallback ke halaman sebelumnya jika `window.close()` diblokir oleh browser).
  - Seluruh 97 automated tests (461 assertions) lulus 100%, Pint bersih, dan Vite build sukses.

- **Implementasi Halaman Error Keren & Modern (Custom Error Pages: 404, 403, 419, 500, 503)**:
  - Membuat master template error terpadu `resources/views/errors/illustrated.blade.php` dengan desain solid, typography bersih, inisialisasi dark mode instan bebas flicker (`localStorage.getItem('cbt-theme')`), dan tombol toggle tema di pojok kanan atas.
  - **404 Not Found (`resources/views/errors/404.blade.php`)**: Ilustrasi kompas/kaca pembesar modern dengan badge 404 dinamis dan arahan navigasi kembali ke dashboard.
  - **403 Forbidden (`resources/views/errors/403.blade.php`)**: Ilustrasi perisai keamanan dan gembok merah solid untuk akses yang dilarang/tidak memiliki otorisasi.
  - **419 Page Expired (`resources/views/errors/419.blade.php`)**: Ilustrasi jam pasir dan tombol aksi "Segarkan Halaman" (`window.location.reload()`) saat sesi atau CSRF token kedaluwarsa.
  - **500 Server Error (`resources/views/errors/500.blade.php`)**: Ilustrasi server dengan penanda bahaya dan tombol "Coba Muat Ulang".
  - **503 Maintenance Mode (`resources/views/errors/503.blade.php`)**: Ilustrasi toolkit pemeliharaan sistem dengan tombol "Cek Status Server".
  - Tombol aksi cerdas mendeteksi status login (`auth()->check()`) untuk mengarahkan siswa, guru, atau admin kembali ke dashboard masing-masing secara otomatis.
  - Menambahkan automated test di `tests/Feature/ErrorPagesTest.php`. Seluruh 100 automated tests (478 assertions) lulus 100%, Pint bersih, dan Vite build sukses.

- **Implementasi Security Headers Grade A & Middleware RBAC (Role-Based Access Control)**:
  - **Security Headers Grade A (`app/Http/Middleware/SecurityHeaders.php`)**:
    - `X-Frame-Options: SAMEORIGIN` (proteksi anti-clickjacking).
    - `X-Content-Type-Options: nosniff` (proteksi MIME-sniffing).
    - `X-XSS-Protection: 1; mode=block` (legacy XSS sanitization).
    - `Referrer-Policy: strict-origin-when-cross-origin` (privasi transfer URL).
    - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), ...` (pemblokiran sensor & hardware yang tidak relevan untuk CBT).
    - `Content-Security-Policy`: Kebijakan konten yang ketat namun kompatibel dengan Livewire v4, Alpine.js, KaTeX, mhchem, dan Vite.
    - `Strict-Transport-Security` (HSTS: max-age 1 tahun) pada koneksi HTTPS / produksi.
    - Pembersihan header sensitif server (`X-Powered-By`, `Server`).
    - Didaftarkan secara global pada grup `web` middleware di `bootstrap/app.php`.
  - **Middleware RBAC Granular (`app/Http/Middleware/EnsureRbac.php`)**:
    - Mendukung otorisasi multi-role (`rbac:admin,guru` atau `rbac:role:admin`), otorisasi berbasis izin granular (`rbac:permission:users.manage`, `rbac:permission:exams.manage`), dan validasi akun aktif (`is_active`).
    - Menambahkan method `hasRole()`, `getPermissions()`, dan `hasPermission()` pada model `App\Models\User`.
    - Didaftarkan sebagai alias `'rbac'` dan `'permission'` di `bootstrap/app.php`.
  - **Pengujian & Validasi Mutu**:
    - Menambahkan test suite baru `tests/Feature/SecurityHeadersAndRbacTest.php`.
    - Seluruh **104 automated tests (511 assertions)** lulus 100%, Pint lolos bersih, dan Vite build sukses tanpa error.

- **Penyelarasan Error Pages dengan Desain EduQuest CBT Portal**:
  - Mengadopsi template desain error visual modern pilihan pengguna pada `resources/views/errors/illustrated.blade.php`:
    - Aura blur spheres gradasi lembut di latar belakang.
    - Header brand CBT System dengan logo dan tombol toggle tema instant mode gelap/terang.
    - Badge status error berdenyut (`animate-pulse`).
    - Headline judul besar tegas dengan font Plus Jakarta Sans / Inter.
    - Kotak input pencarian menu CBT dan halaman alternatif.
    - Banner penjelas informasi sistem dengan ikon peringatan sistem terpadu.
    - Tombol aksi utama: **"Kembali ke Lobi Ujian"**, **"Panggil Pengawas / Proctor"** (interaktif dengan SweetAlert2), dan tombol reload sesi/halaman.
    - 3 Kartu Bantuan Cepat di bawah: *Cek Status Sesi Ujian*, *Panduan & Tata Tertib*, serta *Hubungi Meja Pengawas*.
    - Footer sesi dinamis dengan ID sesi terenkripsi dan indikator status server online.
  - Menerapkan tema ini secara konsisten pada:
    - **404 (`resources/views/errors/404.blade.php`)**: Halaman Portal CBT Tidak Ditemukan.
    - **403 (`resources/views/errors/403.blade.php`)**: Akses ke Ruang Portal CBT Dibatasi (RBAC Protected).
    - **419 (`resources/views/errors/419.blade.php`)**: Sesi Halaman CBT Anda Telah Berakhir + tombol Segarkan Sesi.
    - **500 (`resources/views/errors/500.blade.php`)**: Terjadi Kendala pada Mesin Server CBT + tombol Muat Ulang.
    - **503 (`resources/views/errors/503.blade.php`)**: Sistem CBT Sedang Ditingkatkan / Pemeliharaan.
  - Memperbarui automated test di `tests/Feature/ErrorPagesTest.php`. Seluruh 104 tests (511 assertions) lulus 100%.

- **Dukungan Ngrok & Reverse Proxy Tunneling Selesai**:
  - Mengaktifkan `$middleware->trustProxies(at: '*')` di `bootstrap/app.php` sehingga header proxy (`X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host`) dipercaya oleh Laravel.
  - Mengonfigurasi `URL::forceScheme('https')` otomatis di `AppServiceProvider::boot()` saat aplikasi diakses melalui domain ngrok atau protokol HTTPS, mencegah kendala *Mixed Content* pada asset dan form submission.
  - Menambahkan fetch interceptor di `resources/js/app.js` untuk menyematkan header `ngrok-skip-browser-warning` otomatis pada setiap panggilan AJAX/Livewire jika dijalankan di domain ngrok gratis.
  - Memastikan seluruh 104 test tetap lulus 100% dan build Vite berjalan sukses.

- **Integrasi Nama Sistem & Brand Dinamis pada Error Pages**:
  - Mengubah teks dan identitas brand yang sebelumnya memakai "EduQuest CBT" agar sepenuhnya mengikuti nama sistem dan konfigurasi institusi yang aktif di database (`CbtSetting::get('school_name')` atau `config('app.name')`).
  - Mengganti logo statis eksternal dengan badge inisial brand institusi dinamis (`{{ strtoupper(substr($schoolName, 0, 1)) }}`) yang elegan, solid, dan serasi dengan tema panel CBT.
  - Memperbarui title tag, header portal, dan footer copyright agar otomatis tersinkronisasi saat nama sekolah diubah di Pengaturan Admin.

- **Pencegahan Switch Screen & Anti-Cheat Mobile Selesai**:
  - **Screen Wake Lock API**: Mengimplementasikan `navigator.wakeLock` di `anti-cheat.js` agar layar HP siswa tetap menyala tanpa sleep/mati otomatis selama pengerjaan ujian.
  - **Deteksi Layar Terbelah (Split Screen / Multi-Window)**: Menambahkan pendeteksi penyusutan viewport mendadak (>35%) di `anti-cheat.js` yang secara cerdas mengabaikan keyboard virtual HP (`isInputFocused`) dan mencatat pelanggaran `split_screen`.
  - **Hardening CSS Mobile**: Menerapkan `overscroll-behavior-y: none` (mencegah pull-to-refresh) dan `-webkit-touch-callout: none` (mencegah menu konteks tahan lama/Google Lens) pada `layouts/exam.blade.php`.
  - **Edukasi Penguncian Layar**: Menyematkan notifikasi tips aktivasi *Sematkan Aplikasi (App Pinning)* pada dialog modal mulai ujian dan token baru bagi pengguna mobile.

- **Alur Peringatan Pelanggaran (Alert Sebelum Ujian Ditutup) Selesai**:
  - Mengubah penanganan pelanggaran agar **tidak langsung menutup ujian seketika**, melainkan menampilkan dialog modal peringatan SweetAlert2 terlebih dahulu di layar ujian.
  - **Mekanisme Toleransi Peringatan**: Memanfaatkan setting `max_violation_count` (default: 3x). Jika siswa melanggar (misal keluar fullscreen, beralih tab, split screen), server mencatat log dan menampilkan modal peringatan interaktif `anti-cheat:warning` dengan sisa kesempatan. Siswa dapat menekan tombol *"Saya Mengerti & Lanjutkan Ujian"* untuk kembali ke fullscreen tanpa kehilangan sesi/jawaban.
  - **Penutupan Terkendali (Final Alert)**: Jika batas toleransi habis (atau pelanggaran kritis seperti sesi ganda), sistem memunculkan modal `anti-cheat:terminated` yang menjelaskan penyebab penutupan. Pengalihan halaman ke lobi ujian hanya terjadi setelah siswa menekan tombol *"Tutup & Kembali ke Lobi Ujian"*.
  - Menyediakan penampil flash message otomatis di halaman lobi siswa jika terdapat notifikasi pelanggaran.
- **Perbaikan Responsivitas & Kestabilan Ruang Ujian Mobile Selesai**:
  - Mengatasi kendala crash Alpine.js pada soal nomor 1 yang disebabkan oleh `@entangle('remainingSeconds')` sebelum inisialisasi komponen Livewire selesai.
  - Memperbaiki parsing atribut inline HTML `x-data` pada `kerjakan.blade.php` dengan menghilangkan injeksi `@json(...)` berkarakter petik ganda (`"`) yang memotong atribut HTML dan menyebabkan `SyntaxError: Unexpected end of input`.
  - Mengembalikan interaktivitas tombol aksesibilitas (font resizing `A- / A+`, high-contrast toggle, dan prompt fullscreen otomatis) pada perangkat seluler.
  - Menyesuaikan scrolling layout mobile pada `layouts/exam.blade.php` (`min-h-full flex flex-col`) dan menambahkan penanganan scroll horizontal formula panjang KaTeX LaTeX (`.katex-display`).

- **Perangkat Otomasi Screenshot Seluruh Modul (Node.js & Puppeteer) Selesai**:
  - Memasang `puppeteer` dan membuat script otomasi `scripts/screenshot.js` yang mendukung viewport Desktop (1440x900) dan Mobile (390x844 - iPhone 14 / modern Android).
  - Mengotomasi login dan tangkapan layar penuh (*full page screenshots*) seluruh 60 halaman modul (Guest, Admin, Guru, Siswa).
  - Menyediakan file generator galeri HTML interaktif di `screenshots/index.html` dengan filter peran (*role*) dan jenis layar (*viewport*).
  - Mendaftarkan perintah pintas di `package.json`: `npm run screenshot`, `npm run screenshot:desktop`, `npm run screenshot:mobile`.

- **Pembaruan Header Sidebar (Nama Sekolah & Tahun Ajaran) Selesai**:
  - Mengganti teks brand sidebar lama (`CBT ADMIN`, `CBT GURU`, `CBT SISWA`) pada ketiga layout (`resources/views/layouts/{admin,guru,siswa}.blade.php`):
    - Baris 1: **Nama Sekolah** dinamis dari pengaturan database (`CbtSetting::get('school_name')`), dilengkapi tooltip dan penanganan teks panjang (`truncate`).
    - Baris 2: **Tahun Ajaran** aktif (`Tahun Ajaran {{ $cbtAcademicYear }}`).
  - Menggunakan ikon SVG topi akademik/institusi pendidikan yang modern, solid, dan elegan di dalam kotak berwarna peran (`primary`, `accent`, `success`).
  - Mengonfigurasi `view()->composer()` di `AppServiceProvider` untuk membagikan variabel `$cbtSchoolName` dan `$cbtAcademicYear` secara efisien dan konsisten ke seluruh layout.
  - Menambahkan data default identitas sekolah di `DatabaseSeeder.php` dan memperbarui `LayoutTest` (seluruh 106 tests, 536 assertions lulus 100%).

- **Opsi Fleksibilitas Anti-Cheat per Paket Ujian Selesai**:
  - Menambahkan kolom `is_anti_cheat` (boolean, default true) pada tabel `ujian` melalui migrasi `2026_10_19_000002_add_is_anti_cheat_to_ujian_table.php` dan model `App\Models\Ujian`.
  - Mengimplementasikan kartu opsi toggle **"Proteksi Anti-Cheat Browser"** pada formulir pembuatan & pengeditan ujian guru (`app/Livewire/Guru/Ujian/Editor.php` dan `editor.blade.php`).
  - Guru dapat menentukan apakah ujian bersifat **Ketat (Lockdown)** atau **Fleksibel (Nonaktif)** untuk keperluan latihan mandiri, remedial, atau tugas rumah tanpa pemaksaan layar penuh atau pemblokiran tab.
  - Menampilkan badge indikator status anti-cheat pada tabel daftar ujian (`index.blade.php`) dan dashboard monitoring (`monitoring.blade.php`).
  - Di ruang pengerjaan siswa (`kerjakan.blade.php` & `Kerjakan.php`): script inisialisasi anti-cheat hanya diluncurkan jika `is_anti_cheat` aktif, penanganan pelanggaran server tidak memblokir siswa jika ujian berstatus fleksibel, serta menyematkan badge header `LOCKDOWN` / `FLEKSIBEL`.
  - Menambahkan automated tests di `GuruUjianTest` dan `AntiCheatTest` (seluruh 108 tests, 547 assertions lulus 100%).

- **Seeder Tokoh Cerita Rakyat / Dongeng Nusantara & Bank Soal Asli Kurikulum Selesai**:
  - Memperbarui `database/seeders/DatabaseSeeder.php` dengan penamaan bertema dongeng & legenda Nusantara:
    - Administrator: **Prabu Siliwangi** (`admin@cbt.com`).
    - Kepala Sekolah: **Dewa Ruci, M.Pd.**
    - Guru Pengampu: **Raden Panji Asmarabangun, M.Pd.** (MTK), **Dayang Sumbi, S.Si.** (FIS), **Dewi Sri Pohaci, M.Sc.** (KIM), **Patih Gajah Mada, M.Pd.** (BIN).
    - Siswa: **Sangkuriang**, **Timun Mas**, **Bawang Putih**, **Malin Kundang**, **Roro Jonggrang**, **Lutung Kasarung**, **Si Pitung**, **Ken Dedes**, **Keong Mas**, **Ande Ande Lumut**, **Bawang Merah**, dan **Jaka Tarub**.
  - Menyediakan **20 Butir Soal Asli (Autentik)** standar kurikulum UN / UTBK / SBMPTN mencakup 5 tipe lengkap (Pilihan Ganda, PG Kompleks, Benar/Salah, Isian Singkat, Essay) dengan formula presisi KaTeX LaTeX dan mhchem:
    - **Matematika**: Integral tentu, Teorema Vieta persamaan kuadrat, turunan trigonometri rantai, barisan aritmetika, dan aplikasi nilai maksimum diferensial.
    - **Fisika**: Hukum II Newton, kekekalan energi mekanik jatuh bebas, pembiasan cahaya Snellius, cermin cekung, dan elektrostatika gaya Coulomb.
    - **Kimia**: Stoikiometri pembakaran gas propana, struktur atom kalsium $\ce{^{40}_{20}Ca}$, larutan penyangga asetat, perhitungan pH asam kuat $\ce{HCl}$, dan sel Volta elektrode $\ce{Zn/Cu}$.
    - **Bahasa & Sastra Indonesia**: Analisis amanat kutipan Malin Kundang, ciri khas cerita rakyat lisan anonim, tahapan komplikasi naratif, bumbu dapur sakti Timun Mas (Terasi), dan analisis moral legenda Sangkuriang.
  - Memperbarui 4 paket ujian aktif (`MTK123`, `FIS456`, `KIM789` - Lockdown, dan `DNG123` - Fleksibel) serta simulasi attempt realistis.
  - Seluruh migrasi, seeder fresh (`php artisan migrate:fresh --seed`), formatting (`pint`), dan pengujian otomatis (108 tests, 547 assertions) lulus 100%.

- **Security Middleware Laravel 13, Pengerasan OWASP, & Buku Panduan Pengguna Selesai**:
  - Mengimplementasikan `App\Http\Middleware\SecurityHeaders` dengan Grade-A HTTP Security Headers (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Permitted-Cross-Domain-Policies: none`, `Permissions-Policy`, CSP ketat tanpa CDN luar, dan conditional HSTS).
  - Mengimplementasikan `App\Http\Middleware\AuditSuspiciousRequests` untuk mendeteksi scanner probe (`.env`, `wp-admin`, `phpmyadmin`, `.git`), path traversal (`../`, `%2e%2e`), dan null byte (`%00`) dengan pencatatan log harian di `storage/logs/security.log`. Bebas false-positive terhadap formula matematika/kimia KaTeX.
  - Menghilangkan User Enumeration pada `App\Livewire\Auth\Login.php` dengan menyeragamkan pesan kegagalan login.
  - Mendaftarkan named rate limiters terpusat di `AppServiceProvider` (`auth`, `exports`, `token-input`, `api`) dan menerapkan `throttle:exports` pada seluruh rute pembuatan berkas PDF dan Excel.
  - Mengimplementasikan `App\Policies\ExamAttemptPolicy` untuk mengeliminasi potensi celah IDOR sesi ujian siswa.
  - Membuat `App\Services\Security\SafeUrlService` untuk proteksi komprehensif terhadap celah SSRF (Server-Side Request Forgery).
  - Membuat dokumentasi lengkap `SECURITY.md`, buku panduan pengguna web interaktif `docs/index.html` dan markdown `docs/PANDUAN_PENGGUNA.md` lengkap dengan 34 aset tangkapan layar.
  - Menyelesaikan 10 skenario automated test di `tests/Feature/SecurityMiddlewareTest.php`.

- **Dukungan Penuh Bahasa Jerman (Deutsch) & Opsi Jawaban Gambar Selesai**:
  - Mengimplementasikan dukungan tipografi dan ortografi Bahasa Jerman komprehensif di seluruh modul CBT (Admin, Guru, Siswa).
  - Menambahkan karakter khusus: Umlaut (`ä, ö, ü, Ä, Ö, Ü`), Eszett/scharfes S (`ß, ẞ`), petik tanda kutip Jerman (`„ “, » «`), dan simbol Euro (`€`).
  - Menambahkan tab `🇩🇪 Deutsch` pada bilah Quick Insert di Editor Soal Guru (`resources/views/livewire/guru/soal/editor.blade.php`) dan bilah bantuan karakter khusus di layar ujian siswa (`resources/views/livewire/siswa/ujian/kerjakan.blade.php`) untuk soal Isian Singkat dan Essay.
  - Memperkaya mesin penilaian otomatis `App\Services\ExamScoringService`:
    - Normalisasi ortografi Jerman: siswa yang menjawab menggunakan `ss` (misal `gross`, `strasse`) tetap mendapatkan skor penuh jika kunci guru menggunakan `ß` (`groß`, `Straße`), mengatasi kendala tata letak keyboard internasional/Swiss.
    - Fleksibilitas delimiter kunci jawaban (`|`, `,`, `/`, enter), memungkinkan guru menentukan beberapa alternatif jawaban (misal `die Schule | Schule`).
  - Mendukung opsi jawaban bergambar (gambar pada opsi pilihan ganda A, B, C, D) dengan konversi otomatis WebP teroptimasi.
  - Memperbarui `DatabaseSeeder.php`: mata pelajaran `[DEU] Bahasa & Sastra Jerman`, guru `Herr Johann Bach, M.Pd.` (`guru.jerman@cbt.com`), kategori bank soal PAS Deutsch A1/A2, 5 butir soal autentik (termasuk soal landmark *Das Brandenburger Tor* bergambar), dan jadwal ujian aktif `Prüfung Deutsch - Grundstufe A1/A2` (Token: `DEU123`).
  - Menambahkan automated tests di `GuruBankSoalTest` dan `SiswaUjianTest`. Seluruh test suite (122 tests, 615 assertions) lulus 100%, kompilasi Vite aset sukses, dan database ter-migrate serta terseed rapi.

- **Modul Manajemen Muatan Lokal & Bahasa Asing Pilihan (On/Off Toggle) Selesai**:
  - Membuat migrasi `add_is_active_to_mata_pelajaran_table` untuk menambahkan kolom `is_active` (boolean, default true) pada tabel `mata_pelajaran`.
  - Mengembangkan model `MataPelajaran`:
    - Menambahkan method `mulokDefinitions()` yang memetakan modul muatan lokal dan bahasa pilihan: Basa Jawa (`JAW`), Arab & PAI (`ARB`), Bahasa Prancis (`FRA`), Bahasa Jerman (`DEU`), dan Bahasa Jepang (`JPN`).
    - Menambahkan static helper `isModuleEnabled(string $code): bool` untuk memeriksa status aktivasi modul secara instan dari `CbtSetting` dengan fallback ke kolom `is_active` database.
  - Mengimplementasikan modul antarmuka khusus Administrator **Manajemen Modul Muatan Lokal** (`app/Livewire/Admin/Mulok/Index.php` & `resources/views/livewire/admin/mulok/index.blade.php`) di rute `/admin/muatan-lokal`:
    - Statistik real-time: Total Modul, Modul Aktif, Modul Nonaktif, dan Total Butir Soal.
    - Tombol aksi massal: *Aktifkan Semua* dan *Nonaktifkan Semua* dengan konfirmasi SweetAlert2.
    - Kartu solid per modul: kode mapel, nama lengkap, kurikulum/tingkat, deskripsi, toggle switch interaktif, indikator status, serta metadata jumlah soal, guru, dan ujian.
  - Mengintegrasikan toggle modul pada halaman **Pengaturan Sistem CBT** (`/admin/pengaturan`) di section baru *Modul Muatan Lokal & Bahasa Asing Pilihan* tersinkronisasi dua arah dengan tabel `cbt_settings` dan `mata_pelajaran`.
  - Menambahkan menu navigasi *Modul Muatan Lokal* pada sidebar Admin di bawah grup *Master Data*.
  - Menyesuaikan **Editor Soal Guru** (`resources/views/livewire/guru/soal/editor.blade.php` & `app/Livewire/Guru/Soal/Editor.php`):
    - Tab karakter Quick Insert (Français, Deutsch, Basa Jawa, Arab, 日本語) dirender secara kondisional hanya jika modul bersangkutan dalam status aktif.
    - Pilihan dropdown mata pelajaran otomatis memfilter hanya mata pelajaran yang aktif (`is_active = true`).
  - Menyesuaikan **Editor Ujian Guru** (`app/Livewire/Guru/Ujian/Editor.php`):
    - Pilihan dropdown mata pelajaran hanya memuat mata pelajaran yang berstatus aktif.
  - Menyesuaikan **Layar Ujian Siswa** (`resources/views/livewire/siswa/ujian/kerjakan.blade.php` & `app/Livewire/Siswa/Ujian/Kerjakan.php`):
    - Bilah tombol virtual keyboard `⌨️ Karakter Khusus` otomatis disembunyikan jika seluruh modul muatan lokal dinonaktifkan.
    - Tab karakter siswa (🇯🇵 日本語, 🇩🇪 Deutsch, 🇫🇷 Français, ꦗ Basa Jawa) dirender secara dinamis sesuai status aktif modul masing-masing.
  - Menambahkan test suite baru `tests/Feature/AdminMulokTest.php` (5 test scenarios) yang memverifikasi akses admin, penolakan role lain, toggle satuan on/off, bulk toggle, dan sinkronisasi pengaturan.
  - Seluruh 141 tests pada test suite lulus 100% (728 assertions), pemformatan Pint bersih, dan Vite build sukses.

- **Penyederhanaan & Perbaikan Halaman Error CBT (Error Pages Simple) Selesai**:
  - Mengeliminasi template error yang terlalu kompleks/bloated (374 baris) dengan menghapus ketergantungan CDN eksternal (`cdn.tailwindcss.com`, Google Fonts, Material Symbols CDN) dan form pencarian tidak perlu, sesuai aturan arsitektur CBT (tanpa CDN, CSP ketat).
  - Merancang ulang template induk error `resources/views/errors/illustrated.blade.php` menjadi layout yang simpel, bersih, elegan, dan modern menggunakan solid color tokens Tailwind CSS v4, dark mode otomatis (`localStorage.cbt_theme`), serta ikon SVG native tanpa CDN.
  - Memperbarui seluruh halaman error:
    - `401.blade.php`: Autentikasi Akun Diperlukan.
    - `403.blade.php`: Akses Ditolak (RBAC).
    - `404.blade.php`: Halaman Portal CBT Tidak Ditemukan.
    - `419.blade.php`: Sesi Halaman CBT Kedaluwarsa (CSRF) dengan tombol segarkan sesi.
    - `429.blade.php`: Terlalu Banyak Permintaan Akses (Rate Limiting).
    - `500.blade.php`: Terjadi Kendala pada Mesin Server CBT dengan tombol muat ulang.
    - `503.blade.php`: Sistem CBT Sedang Ditingkatkan (Maintenance).
  - Menyediakan navigasi yang jelas: tombol dinamis kembali ke Dashboard/Login sesuai status autentikasi pengguna, tombol riwayat halaman sebelumnya, dan modal bantuan pengawas/proctor terintegrasi SweetAlert2.
  - Memperbarui pengujian `tests/Feature/ErrorPagesTest.php`.
  - Seluruh 141 automated tests lulus 100% (732 assertions), kode terformat rapi (`pint`), dan aset ter-build sukses (`npm run build`).

- **Fitur Upload Pas Foto Siswa & Sinkronisasi Cetak Kartu Peserta Ujian Selesai**:
  - Mengimplementasikan fitur unggah dan kelola foto profil pengguna (`foto`) pada modul Profil Akun (`App\Livewire\Profile\Index.php` & `resources/views/livewire/profile/index.blade.php`), sehingga siswa dapat mengunggah pas foto resmi 3x4 mereka secara mandiri:
    - Pratinjau langsung (live preview) sebelum disimpan.
    - Validasi berkas gambar (JPG, JPEG, PNG, WebP) dengan batas ukuran maksimal 2 MB.
    - Konversi dan optimasi otomatis ke format WebP terkompresi menggunakan `ImageOptimizerService` untuk efisiensi penyimpanan dan rendering cepat.
    - Tombol hapus foto dengan konfirmasi dan pembersihan berkas lama dari storage disk.
  - Mengintegrasikan fitur unggah dan hapus foto siswa/pengguna pada panel Administrator Manajemen Pengguna (`App\Livewire\Admin\Users\Index.php` & `resources/views/livewire/admin/users/index.blade.php`), lengkap dengan thumbnail avatar pada tabel pengguna dan formulir modal.
  - Memperbarui Navbar Atas (`resources/views/components/navbar.blade.php`) agar menampilkan foto profil pengguna aktif pada dropdown header profil.
  - Memperbarui Dashboard Siswa (`resources/views/livewire/siswa/dashboard.blade.php`) untuk menampilkan foto profil serta indikator status kelengkapan pas foto kartu ujian (dengan link pintas unggah jika belum ada).
  - Memperbarui Layar Ujian Siswa (`resources/views/livewire/siswa/ujian/kerjakan.blade.php`) pada kartu identitas peserta.
  - Memastikan foto siswa yang diunggah langsung tercetak secara presisi pada Kartu Peserta Ujian Fisik A4 (`resources/views/print/kartu-peserta.blade.php`).
  - Menambahkan automated tests di `tests/Feature/ProfileModuleTest.php` dan `tests/Feature/AdminMasterDataTest.php`. Seluruh 145 tests lulus 100% (746 assertions), kode terformat rapi (`pint`), dan aset Vite sukses ter-build.

- **Fitur Cetak Naskah Soal Ujian (Pilihan 1 Kolom & 2 Kolom) Selesai**:
  - Mengimplementasikan controller `DokumenUjianController::cetakSoal` dengan verifikasi otorisasi RBAC (Admin atau Guru pemilik ujian), eager loading relasi soal beserta opsinya, dan pengambilan metadata identitas sekolah dari `CbtSetting`.
  - Merancang layout cetak A4 naskah soal resmi `resources/views/print/naskah-soal.blade.php` dengan 2 opsi kustomisasi tata letak:
    - **1 Kolom (Kebawah)**: Format vertikal standar satu kolom penuh yang leluasa untuk soal-soal berformula panjang atau uraian luas.
    - **2 Kolom (Buku Ujian / Koran)**: Format booklet 2 kolom hemat kertas berbasis CSS multi-column (`column-count: 2; column-gap: 2rem; column-rule: 1px solid #d4d4d8`) dengan proteksi `break-inside: avoid` agar setiap butir soal tetap utuh tanpa terpotong di tengah halaman.
  - Menyediakan toolbar interaktif (non-print) berbasis Alpine.js dengan kontrol real-time tanpa perlu memuat ulang halaman:
    - Ganti tata letak seketika (1 Kolom vs 2 Kolom).
    - Tampilkan / Sembunyikan Kunci Jawaban (Mode Naskah Siswa vs Mode Naskah Master Guru & Rubrik Pembahasan).
    - Tampilkan / Sembunyikan Bobot Poin per butir soal.
    - Tampilkan / Sembunyikan Kop Resmi & Petunjuk Umum Pengerjaan.
    - Pengatur ukuran teks naskah (Kecil/A-, Sedang/A, Besar/A+).
    - Tombol Cetak / Simpan PDF (`window.print()`) dan tombol kembali ke monitoring ujian.
  - Mendukung rendering visual sempurna untuk seluruh 5 tipe butir soal (Pilihan Ganda, PG Kompleks, Benar/Salah, Isian Singkat dengan garis titik-titik pengerjaan tangan, dan Essay/Uraian dengan kotak jawaban bergaris), media gambar soal/opsi, serta formula KaTeX LaTeX matematika, fisika, dan kimia.
  - Menambahkan tautan cetak naskah soal pada:
    - Panel Monitoring Ujian Guru (`guru.ujian.monitoring`) dalam dropdown "Cetak Dokumen" (pilihan 1 Kolom, 2 Kolom, dan Master Kunci).
    - Tabel Daftar Ujian Guru (`guru.ujian.index`).
    - Tabel Monitoring Ujian Admin (`admin.monitoring`).
  - Menambahkan test suite baru `tests/Feature/CetakSoalUjianTest.php` (7 test scenarios) yang memverifikasi akses guru pemilik, isolasi otorisasi antar-guru (403), otorisasi admin, penolakan akses siswa/guest, toggle layout 1 & 2 kolom, dan visibilitas kunci jawaban.
  - Seluruh 152 automated tests lulus 100% (768 assertions), kode diformat rapi dengan `pint`, dan aset Vite ter-build sukses.

- **Fitur Cetak untuk Tampilan Siswa (Naskah Soal & Kartu Peserta Mandiri) Selesai**:
  - Mengaktifkan rute cetak naskah soal untuk siswa (`siswa.ujian.cetak-soal`) pada `routes/web.php` dan `DokumenUjianController::cetakSoal` dengan verifikasi alokasi kelas peserta (hanya ujian yang dialokasikan untuk kelas siswa yang dapat dicetak).
  - Menerapkan proteksi keamanan ketat pada tampilan siswa:
    - Kunci jawaban (`show_kunci`) dipaksa nonaktif (`false`) pada level controller dan server-side Blade.
    - Kunci jawaban tidak pernah dikirimkan ke HTML browser siswa (banner master kunci, indikator `[✓ KUNCI]`, kunci isian singkat, dan rubrik essay disembunyikan total).
    - Tombol toggle kunci jawaban pada toolbar non-print dihilangkan untuk siswa.
  - Siswa tetap mendapatkan kontrol penuh untuk kustomisasi cetak: pilihan 1 Kolom vs 2 Kolom, pengaturan ukuran font (A-, A, A+), bobot poin, kop naskah, dan tombol cetak/PDF.
  - Menyediakan tombol akses Cetak Soal pada antarmuka siswa:
    - Halaman Daftar Ujian Siswa (`resources/views/livewire/siswa/ujian/index.blade.php`) pada tab Ujian Tersedia, tab Akan Datang, dan tab Riwayat Pengerjaan.
    - Halaman Riwayat Nilai Siswa (`resources/views/livewire/siswa/nilai/index.blade.php`) pada kolom tabel Aksi.
  - Mengimplementasikan fitur Cetak Kartu Peserta Mandiri (`siswa.cetak.kartu-peserta.print`) via `KartuPesertaController::printSiswaSelf`:
    - Tombol "Cetak Kartu" pada Hero Greeting banner Dashboard Siswa (`resources/views/livewire/siswa/dashboard.blade.php`).
    - Menu "Cetak Kartu Peserta" pada Sidebar Siswa (`resources/views/layouts/siswa.blade.php`).
  - Menambahkan automated tests di `tests/Feature/CetakSoalUjianTest.php` (total 11 test scenarios). Seluruh 156 automated tests di CBT lulus 100% (783 assertions), Pint lolos, dan Vite build sukses.

- **Penyempurnaan Tampilan Naskah Soal Resmi (Times New Roman, Centered Image Tanpa Border, & Aturan Cara Menjawab) Selesai**:
  - Mengubah tipografi naskah soal (`.print-paper`, kop, petunjuk, butir soal, dan opsi) menggunakan font standar akademik resmi **Times New Roman** (`font-family: "Times New Roman", Times, "Nimbus Roman No9 L", serif !important;`) dengan penyesuaian ukuran font proporsional 10pt (sm), 11pt (md), dan 12pt (lg).
  - Menghilangkan seluruh border pada gambar soal dan opsi (`border-none`) serta memposisikan seluruh gambar tepat di tengah secara horizontal (`flex justify-center text-center mx-auto`).
  - Menambahkan kotak **PETUNJUK PENGERJAAN & ATURAN CARA MENJAWAB** berstandar naskah ujian resmi:
    - **Bagian A (Petunjuk Umum)**: 5 butir instruksi pengerjaan (ketelitian, identitas, laporan soal rusak, prioritas soal mudah, pengecekan akhir).
    - **Bagian B (Tata Cara Menjawab Soal)**: Rincian aturan cara menjawab untuk seluruh tipe butir soal (Pilihan Ganda dengan tanda silang $X$, PG Kompleks dengan tanda centang $\checkmark$ kotak lebih dari satu, Benar/Salah pada opsi terkait, Isian Singkat pada baris titik-titik, dan Uraian/Essay dengan langkah penurunan dan rumus terstruktur).
  - Merapikan perataan teks soal (`text-justify`), nomor soal resmi, serta footer penutup resmi `*** SELAMAT MENGERJAKAN — UTAMAKAN KEJUJURAN ***`.
  - Seluruh automated tests lulus 100%, kode diformat rapi dengan `pint`, dan aset Vite ter-build sukses.

- **Pencabutan Akses Cetak Naskah Soal bagi Siswa (Eksklusif Guru & Admin) Selesai**:
  - Mencabut total rute dan hak akses siswa untuk mencetak naskah soal ujian (`siswa.ujian.cetak-soal` dihapus dari `routes/web.php`).
  - Membatasi otorisasi `DokumenUjianController::cetakSoal` strictly hanya untuk role `admin` dan `guru` (guru hanya ujian miliknya); role `siswa` atau pengguna luar langsung ditolak dengan `abort(403)`.
  - Menghapus tombol "Cetak Soal" dari seluruh tampilan antarmuka siswa:
    - Tab Ujian Tersedia, Tab Akan Datang, dan Tab Riwayat Pengerjaan di `resources/views/livewire/siswa/ujian/index.blade.php`.
    - Kolom Aksi dan tombol Cetak di `resources/views/livewire/siswa/nilai/index.blade.php`.
  - Membersihkan logika `$isSiswa` di `resources/views/print/naskah-soal.blade.php`, mengembalikan ketersediaan penuh fitur kontrol master guru (toggle kunci, rubrik pembahasan, dll) untuk Guru dan Admin.
  - Mempertahankan hak siswa untuk **Cetak Kartu Peserta Ujian Mandiri** (`siswa.cetak.kartu-peserta.print`) pada dashboard dan sidebar siswa.
  - Memperbarui automated tests di `tests/Feature/CetakSoalUjianTest.php`. Seluruh 156 automated tests lulus 100% (779 assertions), kode lolos format `pint`, dan build Vite sukses.

- **Penyempurnaan Alur Anti-Cheat: Siswa Melanjutkan Soal (Resume) Pasca Pelanggaran Selesai**:
  - Mengubah alur pengerjaan kembali siswa pasca pelanggaran anti-cheat di `app/Livewire/Siswa/Ujian/Index.php`.
  - Ketika siswa yang terkena status `dilanggar` memasukkan token baru yang valid dari pengawas/guru:
    - Sistem **melanjutkan sesi ujian yang sama (`$violatedAttempt`)** dan tidak lagi membuat attempt baru dari nol.
    - Seluruh butir soal, urutan acak soal, serta jawaban yang telah tersimpan sebelumnya (`ExamAnswer`) tetap utuh 100%.
    - Sisa waktu timer pengerjaan disesuaikan secara presisi berdasarkan durasi yang telah digunakan sebelum sesi terkunci, sehingga siswa tidak kehilangan waktu pengerjaannya.
    - `device_id` dibinding ulang ke sesi browser siswa yang baru untuk mencegah false positive deteksi sesi ganda.
    - Ditambahkan pencatatan audit log `token_verified` di `exam_activity_logs`.
  - Menambahkan aksi **"Izinkan Lanjut" (`allowResume`)** pada tabel **Monitoring Ujian Guru** (`app/Livewire/Guru/Ujian/Monitoring.php`):
    - Guru cukup mengklik tombol **"Izinkan Lanjut"** pada siswa yang berstatus `dilanggar`.
    - Guru **tidak perlu mengganti token** untuk seluruh kelas.
    - Siswa langsung dapat masuk kembali menggunakan **TOKEN LAMA yang sama (token aktif di papan tulis)** dan melanjutkan soal tanpa kehilangan jawaban.
    - Tombol "Reset Total" tetap disediakan terpisah jika guru memang ingin menghapus lembar pengerjaan siswa untuk mengulang dari awal.
  - Menambahkan automated test di `tests/Feature/AntiCheatTest.php` dan `tests/Feature/GuruUjianTest.php`.
  - Seluruh 164 automated tests lulus 100% (816 assertions), kode diformat rapi dengan `pint`, dan build Vite sukses.

- **Implementasi Nomor Peserta Fleksibel & Opsi Tampilkan No. Induk pada Kartu Ujian Selesai**:
  - Menambahkan kolom `nomor_peserta` (`VARCHAR(50) NULL UNIQUE`) pada tabel `users` via database migration `2026_11_13_000001_add_nomor_peserta_to_users_table.php`.
  - Memperbarui `User` model, form login (`app/Livewire/Auth/Login.php` dan view `login.blade.php`) sehingga siswa dapat login secara fleksibel menggunakan **Nomor Peserta** (misal: `SAT967-001`), NISN/Nomor Induk, maupun Email.
  - Memperbarui Import & Export Excel Pengguna (`UsersImport.php` dan `UserTemplateExport.php`) agar mengenali kolom `nomor_peserta` berformat teks string.
  - Memperbarui CRUD Pengguna Admin (`app/Livewire/Admin/Users/Index.php` & blade):
    - Input Nomor Peserta Ujian pada form tambah/edit siswa.
    - Menampilkan badge Nomor Peserta pada daftar siswa dan mendukung pencarian via nomor peserta.
  - Mengimplementasikan fitur **Generate Nomor Peserta Massal** di **Cetak Kartu Peserta Ujian** (`app/Livewire/Admin/Cetak/KartuPeserta.php` & `app/Livewire/Guru/Cetak/KartuPeserta.php` beserta view masing-masing):
    - Tombol "Generate No. Peserta" di samping tombol cetak kartu.
    - Modal interaktif dengan opsi target sasaran: Seluruh siswa di kelas yang sedang dipilih, Hanya siswa terpilih (checkbox), atau Seluruh siswa sekolah.
    - Pengaturan format prefix fleksibel tanpa nilai default (`$generatePrefix = ''` sehingga pengguna mengisi sendiri prefix yang diinginkan, lengkap dengan pratinjau hasil *real-time*), nomor awal, jumlah digit (`001`, `002`), serta opsi timpa (overwrite).
  - Memperbarui Dokumen Cetak Kartu Peserta Ujian (`KartuPesertaController.php` & `resources/views/print/kartu-peserta.blade.php`):
    - Menampilkan baris identitas **No. Peserta** di atas nama siswa pada kartu, sedangkan baris **Username** pada kartu peserta dan tabel daftar cetak kartu tetap menampilkan **NISN / Nomor Induk** (`$student->nomor_induk ?: $student->email`).
    - Menambahkan opsi toggle **"Tampilkan No. Induk"** (`show_nomor_induk`, default `true`) pada toolbar print preview dan panel filter admin & guru.
    - Toggle No. Induk bekerja secara real-time via checkbox di toolbar print (menghilangkan/menampilkan baris No. Induk seketika sebelum dicetak atau Ctrl+P).
  - Menambahkan automated tests lengkap di `tests/Feature/NomorPesertaTest.php`.
  - Seluruh **169 automated tests** lulus 100% (844 assertions), kode diformat rapi dengan `pint`, dan build Vite sukses.

- **Penyertaan Identitas Nama Sekolah di Seluruh Dokumen Cetak Ujian Selesai**:
  - Menghubungkan seluruh template cetak (`print.*`) dengan view composer di `app/Providers/AppServiceProvider.php` dan controller (`KartuPesertaController.php` & `DokumenUjianController.php`) agar otomatis membaca `school_name`, `school_address`, dan `academic_year` dari pengaturan `CbtSetting` (dengan fallback dinamis `'SMA Negeri 1 CBT Unggulan'`).
  - **Kartu Peserta Ujian** (`resources/views/print/kartu-peserta.blade.php`):
    - Menyertakan nama sekolah pada judul header kartu di samping logo CBT.
    - Menyertakan nama sekolah pada kolom tanda tangan panitia ujian di footer kartu.
    - Menyertakan nama sekolah pada toolbar kontrol pratinjau cetak.
  - **Berita Acara Pelaksanaan Ujian** (`resources/views/print/berita-acara.blade.php`):
    - Menampilkan Kop Resmi dengan Nama Sekolah, Alamat Sekolah, dan Tahun Ajaran.
    - Menyertakan nama sekolah pada kolom pengesahan dan tanda tangan.
  - **Daftar Hadir Peserta Ujian** (`resources/views/print/daftar-hadir.blade.php`):
    - Menampilkan Kop Resmi dengan Nama Sekolah, Alamat Sekolah, dan Tahun Ajaran.
    - Menampilkan kolom No. Peserta / NISN pada tabel presensi dan nama sekolah pada kolom tanda tangan proktor/pengawas.
  - **Naskah Soal Ujian** (`resources/views/print/naskah-soal.blade.php`):
    - Memastikan konsistensi penamaan kop naskah soal resmi dan toolbar dengan nama sekolah.
  - Memperbarui automated tests di `tests/Feature/FiturTambahanPublishTest.php`.
  - Seluruh **169 automated tests** lulus 100% (848 assertions), kode diformat rapi dengan `pint`, dan build Vite sukses.

- **Redesain Profesional Dokumen Administrasi Ujian (Berita Acara, Daftar Hadir, & Naskah Soal) Selesai**:
  - Menyeragamkan tipografi lembar kertas A4 (`.print-paper`) menggunakan standar akademik **Times New Roman (Serif)** dengan garis tabel tegas (`border-neutral-900` / hitam saat cetak), sedangkan *Toolbar Non-Print* tetap menggunakan font *Sans-Serif* modern.
  - Menyeragamkan **Kop Surat Instansi Resmi** (`PANITIA PENYELENGGARA UJIAN BERBASIS KOMPUTER (CBT)`, Nama Sekolah, Alamat Sekolah, dan garis ganda `border-double`) serta judul dokumen terpisah di bawah kop lengkap dengan Tahun Pelajaran & Semester.
  - **Berita Acara Pelaksanaan Ujian** ([berita-acara.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/berita-acara.blade.php)):
    - Paragraf pembuka legal/formal lengkap (hari, tanggal, bulan, tahun, dan lokasi satuan pendidikan).
    - Tabel I (Spesifikasi & Identitas Ujian), Tabel II (Rekapitulasi Kehadiran Peserta), Tabel III (Catatan Kejadian & Tabel Rincian Pelanggaran Anti-Cheat beserta baris catatan lapangan manual), dan Bagian IV (Pengesahan 3 Pihak: Proktor/Guru Pengampu, Pengawas Ruang, dan Kepala Sekolah dari `CbtSetting::get('headmaster_name')`).
  - **Daftar Hadir Peserta Ujian** ([daftar-hadir.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/daftar-hadir.blade.php)):
    - Blok Identitas Ujian 2 kolom, Tabel Presensi 7 kolom terpisah (*No, No. Peserta, NISN/No. Induk, Nama Lengkap Peserta, Kelas, Waktu & Status, Tanda Tangan Zig-Zag*), kotak rekapitulasi kehadiran di bawah tabel, serta Pengesahan 3 Pihak termasuk Kepala Sekolah.
  - **Naskah Soal Ujian** ([naskah-soal.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/naskah-soal.blade.php)):
    - Menambahkan atribut kode soal & penanda `DOKUMEN SEKOLAH — SANGAT RAHASIA`, kop instansi seragam, serta kolom isian identitas peserta cetak (*Nama Peserta, Nomor Peserta, Kelas/Ruang*).
  - **Perbaikan Scrollbar & Overflow (Global, Sidebar, & Dokumen Cetak)**:
    - Menambahkan styling scrollbar ramping (`scrollbar-width: thin`, `::-webkit-scrollbar` 6px/5px dengan track transparan, dukungan mode terang & gelap, serta penyembunyian scrollbar saat `@media print`) di [app.css](file:///c:/LiveEnv/www/cbtv2/resources/css/app.css).
    - Menambahkan `overflow-hidden` pada `<body>` serta `overflow-x-hidden cbt-custom-scrollbar` pada `<nav>` sidebar dan area konten utama di [admin.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/admin.blade.php), [guru.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/guru.blade.php), dan [siswa.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/siswa.blade.php) untuk mencegah *double scrollbar* maupun scrollbar horizontal saat sidebar dilipat/dibuka.
    - Mengganti garis titik-titik statis panjang pada [naskah-soal.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/naskah-soal.blade.php) menjadi `flex-1 border-b border-dotted` yang responsif terhadap lebar kolom (1 kolom maupun 2 kolom) dan memperbaiki overflow `.katex-display` agar tidak memunculkan scrollbar di dalam lembar soal.
  - **Fitur Upload Logo Sekolah di Pengaturan Sistem CBT**:
    - Menambahkan upload & hapus **Logo Sekolah (`school_logo`)** di [Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Settings/Index.php) dan [index.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/admin/settings/index.blade.php) dengan pratinjau langsung (JPG, PNG, WebP maks 2 MB).
    - Mengintegrasikan Logo Sekolah ke seluruh Kop Surat Dokumen Ujian ([berita-acara.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/berita-acara.blade.php), [daftar-hadir.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/daftar-hadir.blade.php), [naskah-soal.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/naskah-soal.blade.php)), Kartu Peserta Ujian ([kartu-peserta.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/kartu-peserta.blade.php)), serta Header Sidebar Portal ([admin.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/admin.blade.php), [guru.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/guru.blade.php), [siswa.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/siswa.blade.php)).
  - **Standarisasi 100% Searchable Dropdown (`<x-searchable-select>`)**:
    - Mengubah seluruh 5 dropdown `<select>` tersisa menjadi `<x-searchable-select>` dengan fitur pencarian real-time di [admin/cetak/kartu-peserta.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/admin/cetak/kartu-peserta.blade.php), [guru/cetak/kartu-peserta.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/guru/cetak/kartu-peserta.blade.php), [guru/ujian/monitoring.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/guru/ujian/monitoring.blade.php), [print/daftar-hadir.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/daftar-hadir.blade.php), dan [print/kartu-peserta.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/print/kartu-peserta.blade.php).
  - **Pagination pada Modul Kenaikan Kelas (`/admin/naik-kelas`)**:
    - Mengimplementasikan `WithPagination` (15 baris per halaman) pada [Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/NaikKelas/Index.php) dan [index.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/admin/naik-kelas/index.blade.php) lengkap dengan kolom nomor urut lintas halaman, penyimpanan status centang (`selectedSiswaIds`) lintas halaman, serta optimasi eager count `Kelas::withCount('siswas')`.
  - **Input Prefix Kosong pada Modal Generate Nomor Peserta Ujian**:
    - Mengosongkan nilai default `$generatePrefix = ''` pada [Admin/Cetak/KartuPeserta.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Cetak/KartuPeserta.php) dan [Guru/Cetak/KartuPeserta.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Cetak/KartuPeserta.php) beserta tampilan modalnya agar pengguna dapat mengisi sendiri prefix nomor peserta dengan pratinjau format real-time.
  - **Ekspansi Seeder Skala Besar (`BulkDataSeeder`)**:
    - Menambahkan [BulkDataSeeder.php](file:///c:/LiveEnv/www/cbtv2/database/seeders/BulkDataSeeder.php) yang dipanggil dari [DatabaseSeeder.php](file:///c:/LiveEnv/www/cbtv2/database/seeders/DatabaseSeeder.php) untuk mengisi database dengan **15 Kelas** (`X MIPA 1..3`, `X IPS 1..2`, `XI MIPA 1..3`, `XI IPS 1..2`, `XII MIPA 1..3`, `XII IPS 1..2`), **15 Mata Pelajaran**, **18 Guru**, **300 Siswa** (20 siswa per kelas lengkap dengan NISN dan Nomor Peserta `CBT26-0001`..`CBT26-0300`), **75 Butir Soal**, **20 Jadwal Ujian** (aktif, akan datang, dan selesai), serta **144 Attempt Ujian & 690 Jawaban Siswa**.
  - **Instalasi & Konfigurasi Laravel Debugbar (`barryvdh/laravel-debugbar`)**:
    - Memasang `barryvdh/laravel-debugbar` (`--dev`) beserta file konfigurasi [debugbar.php](file:///c:/LiveEnv/www/cbtv2/config/debugbar.php) dengan collector `db`, `models`, `livewire`, `views`, `route`, `auth`, `gate`, `session`, dan `capture_dumps` aktif, serta menyembunyikan toolbar Debugbar saat cetak (`@media print` di [app.css](file:///c:/LiveEnv/www/cbtv2/resources/css/app.css)).
  - **Optimasi Query Database Menyeluruh (Anti-Duplikat & Anti-N+1 di Seluruh Halaman)**:
    - **Global `CbtSetting` & `AppServiceProvider`** ([CbtSetting.php](file:///c:/LiveEnv/www/cbtv2/app/Models/CbtSetting.php) & [AppServiceProvider.php](file:///c:/LiveEnv/www/cbtv2/app/Providers/AppServiceProvider.php)): Menghapus 7 pemanggilan `Schema::hasTable('cbt_settings')` berulang dan menerapkan in-memory request cache (`Cache::store('array')->rememberForever('cbt_settings.all', ...)`) beserta auto-invalidation saat `saved`/`deleted`, memangkas **14 query (7 duplikat)** menjadi **1 query tunggal (0 duplikat)** di setiap halaman.
    - **Global `MataPelajaran::isModuleEnabled`** ([MataPelajaran.php](file:///c:/LiveEnv/www/cbtv2/app/Models/MataPelajaran.php)): Menambahkan in-memory cache `mata_pelajaran.active_map` sehingga pengecekan status modul Mulok (`JPN`, `DEU`, `FRA`, `JAW`) di halaman Bank Soal dan Ruang Ujian hanya mengeksekusi **1 query** (sebelumnya 4 query terpisah).
    - **Modul Admin**:
      - [Admin/Dashboard.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Dashboard.php): Menggabungkan 8 query `COUNT(*)` terpisah menjadi 3 query agregat `selectRaw` (`User`, `Ujian`, `ExamAttempt`).
      - [Admin/Monitoring/Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Monitoring/Index.php): Menggabungkan 3 query statistik `ExamAttempt` menjadi 1 query agregat `selectRaw`.
      - [Admin/NaikKelas/Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/NaikKelas/Index.php): Menggunakan koleksi `$kelasList->firstWhere(...)` dan atribut `siswas_count` dari `withCount('siswas')`, mengeliminasi 3 query duplikat (`2x Kelas::find` + `1x User::count`).
      - [Admin/Mulok/Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Mulok/Index.php): Mengganti query di dalam `foreach` menjadi 1 query `whereIn('kode', ...)->get()->keyBy('kode')`.
      - [Admin/Cetak/KartuPeserta.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Cetak/KartuPeserta.php), [Guru/Cetak/KartuPeserta.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Cetak/KartuPeserta.php), & [KartuPesertaController.php](file:///c:/LiveEnv/www/cbtv2/app/Http/Controllers/Print/KartuPesertaController.php): Menambahkan eager loading `User::with('kelas')` (mencegah 15 query N+1 saat filter Semua Kelas) dan mengambil `$selectedKelas` dari koleksi `$kelasList`.
    - **Modul Guru**:
      - [Guru/Dashboard.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Dashboard.php) & [Guru/Ujian/Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Ujian/Index.php): Menggabungkan query count ujian menjadi 1 query `selectRaw` dan menghapus eager load `'attempts'` penuh yang tidak terpakai karena sudah menggunakan `withCount('attempts')`.
      - [Guru/Ujian/Monitoring.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Ujian/Monitoring.php) & [monitoring.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/guru/ujian/monitoring.blade.php): Menambahkan `WithPagination` (15 peserta per halaman) dengan kolom nomor urut lintas halaman, filter status & pencarian di level SQL, kalkulasi statistik peserta ringan tanpa hydrate seluruh model User, serta `loadMissing(['mataPelajaran', 'kelas'])`.
      - [Guru/Soal/PaketDetail.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Soal/PaketDetail.php): Menggabungkan 7 query `Soal::where(...)->count()` / `sum('poin')` menjadi 1 query agregat `selectRaw`.
      - [Guru/Penilaian/Rekap.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Penilaian/Rekap.php): Menghapus eager loading ganda `with(['user.kelas', 'ujian'])` pada query kalkulasi statistik.
    - **Modul Siswa**:
      - [Siswa/Dashboard.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Siswa/Dashboard.php): Mengonsolidasikan **6 query `ExamAttempt` terpisah** menjadi **1 query tunggal** dan menambahkan `loadMissing('kelas')`.
      - [Siswa/Ujian/Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Siswa/Ujian/Index.php) & [index.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/livewire/siswa/ujian/index.blade.php): Menambahkan `withCount('soals')` dan `loadMissing('kelas')`, mengeliminasi **16+ query N+1 `soal`** saat merender daftar ujian.
      - [Siswa/Nilai/Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Siswa/Nilai/Index.php): Menggabungkan 2 query `ExamAttempt` identik menjadi 1 query yang difilter di memori.
      - [Siswa/Ujian/Kerjakan.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Siswa/Ujian/Kerjakan.php): Menyimpan instance model `$cachedUjian` dan `$cachedAttempt` dalam properti siklus request agar tidak mengeksekusi `Ujian::find` dan `ExamAttempt::find` berulang kali di `boot()`, `mount()`, `loadQuestion()`, dan `render()`.
  - **Penghapusan Menu Akun/Profil dari Sidebar (Konsolidasi ke Navbar Header)**:
    - Menghapus item menu redundant "Profil Saya" dari sidebar di [admin.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/admin.blade.php), [guru.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/guru.blade.php), dan [siswa.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/layouts/siswa.blade.php).
    - Akses pengaturan profil, informasi akun, buku panduan, dan tombol logout sepenuhnya terpusat secara konsisten pada avatar dropdown navbar di pojok kanan atas ([navbar.blade.php](file:///c:/LiveEnv/www/cbtv2/resources/views/components/navbar.blade.php)) sesuai aturan desain UI di Bagian 7.
  - **Pengambilan Tangkapan Layar Terpadu (Format Tunggal `{role}_{nama_menu}.png`)**:
    - Menjalankan penangkapan layar otomatis untuk seluruh 35 modul halaman antarmuka aplikasi ke dalam satu direktori tunggal [screenshots/](file:///c:/LiveEnv/www/cbtv2/screenshots) menggunakan script [take-single-folder-screenshots.js](file:///c:/LiveEnv/www/cbtv2/scripts/take-single-folder-screenshots.js).
    - Seluruh berkas diberi nama terstruktur `{role}_{nama_menu}.png` (Guest, Admin, Guru, Siswa, dan Dokumen Cetak).
    - Menyediakan katalog galeri web interaktif pada [screenshots/index.html](file:///c:/LiveEnv/www/cbtv2/screenshots/index.html) lengkap dengan filter role, pencarian instan, dan pratinjau lightbox.
  - **Peningkatan Anti-Cheat: Deteksi Layar Mengambang / Floating Window & Pop-Up View di HP**:
    - Memperbarui [anti-cheat.js](file:///c:/LiveEnv/www/cbtv2/resources/js/anti-cheat.js) dengan mekanisme 4 lapis pertahanan untuk mendeteksi aplikasi mengambang (floating apps, pop-up windows, sidebar dock, game turbo overlay, smart pop-up view):
      1. **Active Focus Heartbeat Polling (1000ms)**: Secara periodik memverifikasi `document.hasFocus()`. Jika fokus berpindah ke floating window selama 2 detik berturut-turut tanpa elemen input aktif, sistem memicu event pelanggaran `floating_overlay`.
      2. **Tightened Window Blur Handler**: Memperketat ambang batas blur menjadi 1000ms dan membedakan pesan deteksi spesifik di perangkat mobile/tablet ("Terdeteksi interaksi pada aplikasi mengambang / Floating Window").
      3. **VisualViewport & Resize Monitor**: Mengawasi `window.visualViewport` dan `window.resize` untuk mendeteksi pergeseran atau penyusutan kanvas pengerjaan akibat docking split-screen maupun floating window.
      4. **Touch Interception Guard (`touchcancel`)**: Mendeteksi pembatalan gesture sentuh berulang yang diintersepsi oleh gesture bar samping OS (Samsung Edge Panel, Xiaomi Game Turbo, dll).
    - Menambahkan automated test `test_floating_overlay_violation_is_recorded_and_handled` di [AntiCheatTest.php](file:///c:/LiveEnv/www/cbtv2/tests/Feature/AntiCheatTest.php).
  - **Fitur Izin Ulang Ujian Berkali-kali (Multi-Resume, Remedial & Bulk Unlock)**:
    - Memperbarui [Monitoring.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Guru/Ujian/Monitoring.php) dan [Admin Monitoring](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Admin/Monitoring/Index.php):
      1. **Izinkan Lanjut Berkali-kali & Preservasi Pelanggaran**: Riwayat dan total pelanggaran siswa (`violation_count`) **tetap utuh dan tidak hilang** (tercatat di tabel monitoring, audit log, dan berita acara cetak). Sistem menghitung toleransi aktif pengerjaan berdasarkan `session_violation_count` sejak pengawas membuka kunci (`proctor_unlocked`), sehingga siswa mendapatkan toleransi baru di sesi pengerjaan barunya tanpa menghapus rekam jejak pelanggaran sebelumnya. Frekuensi izin dicatat rapi di `exam_activity_logs` (`unlocked_times`).
      2. **Dukungan Buka Kembali Sesi & Remedial Ujian Ulang**: Tombol aksi kini tersedia untuk siswa berstatus `dilanggar`, `berlangsung`, maupun `selesai` & `waktu_habis`. Pengawas dapat memilih membuka kembali sesi (`allowResume` dengan jaminan minimal sisa 10 menit pengerjaan) atau mereset total pengerjaan untuk ujian ulang dari nol (`resetAttempt`).
      3. **Tombol Izinkan Lanjut Semua Terkunci (Massal / Bulk)**: Menambahkan tombol aksi cepat di panel atas untuk membuka seluruh siswa yang terkena pelanggaran secara serentak hanya dalam 1 kali klik.
      4. **Pembaruan Alur Siswa**: Pada [Index.php](file:///c:/LiveEnv/www/cbtv2/app/Livewire/Siswa/Ujian/Index.php), saat siswa melanjutkan attempt berstatus dilanggar, `violation_count` otomatis di-reset ke 0.
    - Menambahkan 4 automated test baru di [GuruUjianTest.php](file:///c:/LiveEnv/www/cbtv2/tests/Feature/GuruUjianTest.php) dan [AdminMasterDataTest.php](file:///c:/LiveEnv/www/cbtv2/tests/Feature/AdminMasterDataTest.php).
  - Seluruh **175 automated tests** lulus 100% (889 assertions), kode diformat rapi dengan `pint`, dan build Vite sukses.











