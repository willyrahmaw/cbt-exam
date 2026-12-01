# BUKU PANDUAN PENGGUNA RESMI (USER MANUAL)

## SISTEM COMPUTER BASED TEST (CBT) TERPADU

> **Versi Dokumen:** 2.0  
> **Target Pengguna:** Administrator Sekolah, Guru Mata Pelajaran, dan Peserta Didik (Siswa)  
> **Tech Stack Inti:** Laravel 13, Livewire v4, Tailwind CSS v4, KaTeX + mhchem, Anti-Cheat Protection

---

## DAFTAR ISI

1. [Bab 1: Pendahuluan & Akses Masuk](#bab-1-pendahuluan--akses-masuk)
    - 1.1 [Tentang Aplikasi CBT](#11-tentang-aplikasi-cbt)
    - 1.2 [Hak Akses & Peran Pengguna](#12-hak-akses--peran-pengguna)
    - 1.3 [Alur Masuk Aplikasi (Login 2 Sisi)](#13-alur-masuk-aplikasi-login-2-sisi)
2. [Bab 2: Panduan Operasional Administrator](#bab-2-panduan-operasional-administrator)
    - 2.1 [Dashboard Statistik Administrator](#21-dashboard-statistik-administrator)
    - 2.2 [Manajemen Pengguna & Reset Password 1-Klik](#22-manajemen-pengguna--reset-password-1-klik)
    - 2.3 [Manajemen Data Kelas & Rombongan Belajar](#23-manajemen-data-kelas--rombongan-belajar)
    - 2.4 [Manajemen Mata Pelajaran](#24-manajemen-mata-pelajaran)
    - 2.5 [Penugasan Guru Mata Pelajaran](#25-penugasan-guru-mata-pelajaran)
    - 2.6 [Monitoring Ujian Tingkat Sekolah](#26-monitoring-ujian-tingkat-sekolah)
    - 2.7 [Rekapitulasi Nilai & Ranking Sekolah](#27-rekapitulasi-nilai--ranking-sekolah)
    - 2.8 [Alat Kenaikan Kelas Siswa](#28-alat-kenaikan-kelas-siswa)
    - 2.9 [Cetak Kartu Peserta Ujian](#29-cetak-kartu-peserta-ujian)
    - 2.10 [Pengaturan Identitas & Parameter Sistem](#210-pengaturan-identitas--parameter-sistem)
    - 2.11 [Pengelolaan Profil Administrator](#211-pengelolaan-profil-administrator)
3. [Bab 3: Panduan Operasional Guru](#bab-3-panduan-operasional-guru)
    - 3.1 [Dashboard Guru](#31-dashboard-guru)
    - 3.2 [Bank Soal & Penulisan Formula KaTeX / LaTeX](#32-bank-soal--penulisan-formula-katex--latex)
    - 3.3 [Pembuatan Butir Soal Baru (5 Tipe Soal)](#33-pembuatan-butir-soal-baru-5-tipe-soal)
    - 3.4 [Penjadwalan Ujian & Pengaturan Token](#34-penjadwalan-ujian--pengaturan-token)
    - 3.5 [Ruang Monitoring Ujian & Regenerasi Token](#35-ruang-monitoring-ujian--regenerasi-token)
    - 3.6 [Koreksi Essay Manual & Analisis Audit Pelanggaran](#36-koreksi-essay-manual--analisis-audit-pelanggaran)
    - 3.7 [Rekapitulasi Nilai & Ekspor Spreadsheet](#37-rekapitulasi-nilai--ekspor-spreadsheet)
    - 3.8 [Cetak Kartu Peserta Kelas Binaan](#38-cetak-kartu-peserta-kelas-binaan)
4. [Bab 4: Panduan Pengerjaan Siswa](#bab-4-panduan-pengerjaan-siswa)
    - 4.1 [Dashboard Siswa](#41-dashboard-siswa)
    - 4.2 [Daftar Ujian & Memasukkan Token Ujian](#42-daftar-ujian--memasukkan-token-ujian)
    - 4.3 [Tata Tertib & Sistem Proteksi Anti-Cheat](#43-tata-tertib--sistem-proteksi-anti-cheat)
    - 4.4 [Ruang Pengerjaan Ujian CBT](#44-ruang-pengerjaan-ujian-cbt)
    - 4.5 [Pemeriksaan Riwayat Nilai & Hasil Ujian](#45-pemeriksaan-riwayat-nilai--hasil-ujian)
5. [Bab 5: Bantuan & Troubleshooting (FAQ)](#bab-5-bantuan--troubleshooting-faq)

---

# BAB 1: PENDAHULUAN & AKSES MASUK

## 1.1 Tentang Aplikasi CBT

Aplikasi **CBT (Computer Based Test)** Terpadu adalah platform ujian daring/luring modern yang dirancang untuk menjamin integritas, akurasi penilaian, serta kemudahan pelaksanaan evaluasi belajar di lingkungan sekolah tingkat SMP/SMA/SMK.

### Keunggulan Utama:

- **Dukungan Formula Sains**: Formula matematika (`$...$`), rumus fisika, hingga persamaan reaksi kimia (`\ce{...}`) dirender tajam menggunakan mesin KaTeX + ekstensi mhchem.
- **5 Ragam Butir Soal**: Pilihan Ganda Biasa, Pilihan Ganda Kompleks (Multi-Jawaban), Benar / Salah, Isian Singkat, dan Soal Essay dengan pembobotan poin terukur.
- **Proteksi Anti-Cheat Terintegrasi Server**: Deteksi perpindahan tab browser, keluar dari mode layar penuh (fullscreen), penekanan tombol berbahaya (F12, Inspect Element, PrintScreen, pintasan salin/tempel), dan proteksi multi-sesi perangkat.
- **Koreksi Essay Manual Transparan**: Guru mengoreksi jawaban uraian sambil langsung melihat rekaman jejak digital integritas peserta didik selama ujian.

---

## 1.2 Hak Akses & Peran Pengguna

| Peran (Role)      | Kredensial Masuk                                         | Lingkup Tanggung Jawab                                                                                                                                                    |
| ----------------- | -------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Administrator** | Email / Nomor Induk Admin (`admin@cbt.com`)              | Master data (kelas, mata pelajaran, akun pengguna), kenaikan kelas, pengaturan sistem, monitoring ujian tingkat sekolah, cetak kartu massal, dan rekap nilai keseluruhan. |
| **Guru**          | Email / NIP Guru (`guru.matematika@cbt.com`, dll)        | Pengelolaan bank soal berumus sains, pembuatan jadwal ujian, monitoring pengerjaan & regenerasi token peserta, koreksi essay manual, dan analisis rekap nilai kelas.      |
| **Siswa**         | Email / NISN Siswa (`siswa1@cbt.com`, `0071234561`, dll) | Mengakses ujian aktif sesuai kelas, memasukkan token ujian, mengerjakan soal dengan antarmuka autosave dan timer server, serta meninjau riwayat nilai evaluasi.           |

---

## 1.3 Alur Masuk Aplikasi (Login 2 Sisi)

Aplikasi CBT menggunakan antarmuka masuk (login) modern dua sisi. Sisi kiri menampilkan panel identitas visual dan ringkasan fitur, sedangkan sisi kanan menyediakan formulir masuk yang responsif.

![Halaman Login CBT](assets/guest/01_login_page.png)

### Langkah-langkah Masuk:

1. Buka peramban (browser Google Chrome, Microsoft Edge, atau Mozilla Firefox) lalu kunjungi alamat URL aplikasi CBT: `http://[alamat-server-cbt]/login`.
2. Pada formulir masuk di sebelah kanan:
    - **Metode Masuk Fleksibel (3 Format)**: Masukkan **Email**, **Nomor Induk** resmi (**NIP** untuk Guru, **NISN** untuk Siswa, atau **ADM001** untuk Admin), atau **Nomor Peserta Ujian** (misal: `CBT26-0001`).
    - **Kata Sandi**: Masukkan kata sandi akun Anda (bawaan seeder: `password`, dan siswa juga dapat menggunakan NISN sebagai kata sandi).
3. Klik tombol **Masuk ke Sistem**.
4. Sistem akan memvalidasi kredensial dan secara otomatis mengarahkan Anda ke Dashboard sesuai dengan hak akses masing-masing.

> ⚡ **Akses Cepat Demo (1-Klik Langsung Masuk):**  
> Untuk keperluan demonstrasi atau pengujian, pada halaman login tersedia:
> - **Shortcut 1-Klik**: Tiga tombol instan untuk masuk langsung sebagai **👑 Admin**, **👨‍🏫 Guru**, atau **🎓 Siswa** tanpa mengetik.
> - **Direktori Lengkap Pengguna (319 Akun)**: Tabel interaktif di bawah form yang memuat seluruh pengguna, pencarian instan nama/NISN/kelas, filter per role, dan tombol **"⚡ Klik lalu Login"** untuk masuk ke akun manapun secara instan.

> 💡 **Informasi Keamanan:** Sistem menerapkan _Rate Limiting_ (pembatasan percobaan masuk gagal berturut-turut) untuk melindungi akun pengguna dari upaya pembobolan kata sandi (*brute-force*).

---

# BAB 2: PANDUAN OPERASIONAL ADMINISTRATOR

Bagian ini ditujukan bagi Administrator Sekolah untuk mengonfigurasi dan mengelola master data institusi.

---

## 2.1 Dashboard Statistik Administrator

Setelah berhasil masuk, administrator akan disambut oleh ringkasan eksekutif kegiatan akademik dan operasional ujian CBT.

![Dashboard Administrator](assets/admin/01_admin_dashboard.png)

### Komponen Dashboard:

- **Kartu Statistik Utama**: Total Peserta Didik Aktif, Guru Terdaftar, Rombongan Belajar (Kelas), dan Mata Pelajaran.
- **Status Ujian Berjalan**: Jumlah sesi ujian yang sedang aktif dan jumlah peserta yang sedang terkoneksi.
- **Tingkat Kelulusan & Rata-rata Nilai**: Ringkasan persentase kelulusan KKM ujian sekolah.
- **Pintasan Cepat**: Akses cepat menuju kelola pengguna, penugasan guru, jadwal ujian, dan pengaturan sistem.

---

## 2.2 Manajemen Pengguna & Reset Password 1-Klik

Menu: **Master Data > Kelola Pengguna** (`/admin/users`)

![Kelola Pengguna](assets/admin/02_admin_kelola_pengguna.png)

### Fitur Utama:

1. **Penyaringan & Pencarian Cepat**: Filter berdasarkan peran (Admin, Guru, Siswa), rombongan belajar (Kelas), atau kata kunci nama/nomor induk.
2. **Tambah Akun Baru**: Klik tombol **+ Tambah Pengguna** untuk mendaftarkan akun baru secara perorangan.
3. **Impor Pengguna Massal via Excel/CSV**:
    - Klik tombol **Impor Excel / CSV**.
    - Unduh berkas format acuan melalui tombol **Unduh Template CSV**.
    - Unggah berkas data siswa/guru. Sistem akan memvalidasi nomor induk ganda dan menampilkan laporan baris yang gagal diimpor secara detail.
4. **Fitur Reset Password 1-Klik**:
    - Jika terdapat siswa atau guru yang lupa kata sandi saat ujian berlangsung, Admin cukup menekan tombol gembok kuning (**Reset Password 1-Klik**) pada baris pengguna tersebut.
    - Kata sandi akan langsung direset kembali ke kata sandi standar sistem (`password`) tanpa perlu membuka form edit.
5. **Toggle Status Akun**: Nonaktifkan akun siswa yang telah lulus atau mutasi hanya dengan menggeser sakelar toggle status.

---

## 2.3 Manajemen Data Kelas & Rombongan Belajar

Menu: **Master Data > Data Kelas** (`/admin/kelas`)

![Manajemen Data Kelas](assets/admin/03_admin_data_kelas.png)

### Panduan Operasional:

- Kelola daftar kelas (misalnya: `X MIPA 1`, `XI MIPA 1`, `XII MIPA 1`).
- Tetapkan tingkat kelas (10, 11, 12) dan jurusan peminatan.
- Tinjau jumlah siswa yang terdaftar di masing-masing kelas secara real-time.

---

## 2.4 Manajemen Mata Pelajaran

Menu: **Master Data > Mata Pelajaran** (`/admin/mapel`)

![Manajemen Mata Pelajaran](assets/admin/04_admin_mata_pelajaran.png)

### Panduan Operasional:

- Mendaftarkan mata pelajaran resmi (Matematika, Fisika, Kimia, Biologi, Bahasa Indonesia, Bahasa Inggris, dll).
- Menentukan kode mata pelajaran unik (misal: `MTK`, `FIS`, `KIM`).
- Menetapkan Nilai Ketuntasan Minimal (**KKM**) baku untuk mata pelajaran tersebut.

---

## 2.5 Modul Muatan Lokal (Mulok) & Bahasa Asing/Daerah

Menu: **Master Data > Muatan Lokal** (`/admin/muatan-lokal`)

![Modul Muatan Lokal](assets/admin/12_admin_modul_muatan_lokal.png)

### Panduan Operasional:

- Mengelola mata pelajaran muatan lokal secara terpisah dari mapel umum (seperti Bahasa Sunda, Bahasa Jawa, Bahasa Arab, Bahasa Jepang, atau Prakarya/Kewirausahaan).
- Menentukan kode mulok unik, nama resmi, standar KKM independen, serta toggle status aktif/nonaktif.
- Mendukung integrasi penuh dengan modul penugasan guru dan pembuatan jadwal ujian.

---

## 2.6 Penugasan Guru Mata Pelajaran

Menu: **Master Data > Penugasan Guru** (`/admin/guru-mapel`)

![Penugasan Guru Mapel](assets/admin/05_admin_penugasan_guru.png)

### Panduan Operasional:

- Hubungkan guru pengampu dengan mata pelajaran pokok dan muatan lokal pada kelas binaannya.
- Sistem dilengkapi validasi anti-duplikasi sehingga tidak akan terjadi tumpang tindih penugasan pada mata pelajaran dan kelas yang sama.

---

## 2.7 Monitoring Ujian Tingkat Sekolah

Menu: **Monitoring > Monitoring Pusat** (`/admin/monitoring`)

![Monitoring Ujian Pusat](assets/admin/06_admin_monitoring_ujian.png)

### Fitur Monitoring:

- Memantau seluruh sesi ujian yang sedang berlangsung secara bersamaan di seluruh tingkatan kelas.
- Melihat token aktif ujian dan jumlah siswa yang sedang mengerjakan, telah selesai, atau terkena pelanggaran anti-cheat.
- Memberikan izin ulang pengerjaan (reset attempt) apabila terdapat kendala perangkat keras fatal di laboratorium komputer.

---

## 2.8 Rekapitulasi Nilai & Ranking Sekolah

Menu: **Ujian & Penilaian > Rekapitulasi Nilai** (`/admin/rekap`)

![Rekapitulasi Nilai](assets/admin/07_admin_rekapitulasi_nilai.png)

### Fitur Utama:

- Meninjau capaian nilai ujian seluruh siswa lintas kelas.
- Analisis statistik: Nilai Tertinggi, Nilai Terendah, Rata-rata Kelas, dan Tingkat Kelulusan terhadap KKM.
- Tombol **Ekspor Excel** dan **Ekspor PDF** untuk mengunduh lembar rekapitulasi nilai siap cetak untuk pelaporan rapor ke dinas atau pimpinan sekolah.

---

## 2.9 Alat Kenaikan Kelas Siswa & Kelulusan Alumni

Menu: **Master Data > Kenaikan Kelas** (`/admin/naik-kelas`)

![Alat Kenaikan Kelas](assets/admin/08_admin_kenaikan_kelas.png)

### Prosedur Akhir Tahun Ajaran:

1. Pilih **Kelas Asal** (misal: `X MIPA 1`) dan tentukan **Kelas Tujuan** (misal: `XI MIPA 1`).
2. Pilih seluruh siswa atau pilih sebagian siswa yang memenuhi syarat kenaikan.
3. Klik tombol **Proses Kenaikan Kelas**. Seluruh relasi akun siswa akan dipindahkan ke rombongan belajar baru dalam hitungan detik.
4. **Proses Kelulusan Tingkat Akhir**: Untuk siswa kelas XII, administrator dapat memproses kelulusan massal menjadi status **Alumni (Arsip)** secara terintegrasi.

---

## 2.10 Cetak Kartu Peserta Ujian Massal & Generator Nomor Peserta

Menu: **Ujian & Penilaian > Cetak Kartu Peserta** (`/admin/cetak/kartu-peserta`)

![Cetak Kartu Peserta](assets/admin/09_admin_cetak_kartu_peserta.png)

### Fitur Cetak:

- **Generator Nomor Peserta Massal**: Menerbitkan nomor peserta ujian secara otomatis dengan format kustom (prefix kustom cth: `CBT26-`, nomor awal, dan penyesuaian digit).
- **Live-Toggle Informasi Kartu**: Opsi menyembunyikan atau menampilkan Nomor Induk dan Password pada kartu fisik.
- Filter pencetakan berdasarkan kelas dengan layout grid A4 rapi (3 kartu per baris) siap cetak ke printer atau simpan PDF.
- Memuat foto profil siswa, barcode/QR visual, nomor peserta, NISN, kelas, dan instruksi login.

---

## 2.10 Pengaturan Identitas & Parameter Sistem

Menu: **Sistem > Pengaturan CBT** (`/admin/settings`)

![Pengaturan Sistem CBT](assets/admin/10_admin_pengaturan_sistem.png)

### Konfigurasi yang Tersedia:

- **Identitas Sekolah**: Nama instansi sekolah, alamat lengkap, nama kepala sekolah, dan NIP kepala sekolah yang dicantumkan pada lembar kop cetak kartu dan rekap nilai.
- **Tahun Ajaran & Semester**: Menentukan periode akademik yang sedang berjalan.
- **Zona Waktu Server**: Pemilihan zona waktu resmi (**WIB - Waktu Indonesia Barat**, **WITA - Waktu Indonesia Tengah**, atau **WIT - Waktu Indonesia Timur**) untuk sinkronisasi jadwal ujian dan timer pengerjaan.
- **Toleransi Anti-Cheat**: Menentukan batas maksimal toleransi pelanggaran sebelum sesi ujian siswa otomatis dihentikan.

---

## 2.11 Pengelolaan Profil Administrator

Menu: **Menu Utama > Profil Saya** (`/admin/profile`)

![Profil Akun Administrator](assets/admin/11_admin_profil.png)

Mengubah data diri administrator, memperbarui alamat email, dan mengganti kata sandi login secara aman.

---

# BAB 3: PANDUAN OPERASIONAL GURU

Bagian ini memandu Bapak/Ibu Guru dalam mengelola bank soal berumus sains, membuat jadwal ujian, mengawasi ujian real-time, mengoreksi soal essay, dan merekap nilai.

---

## 3.1 Dashboard Guru

Menu: **Menu Utama > Dashboard** (`/guru/dashboard`)

![Dashboard Guru](assets/guru/01_guru_dashboard.png)

Dashboard Guru menyajikan informasi ringkas mengenai:

- Butir soal yang telah dibuat di Bank Soal.
- Ujian yang sedang aktif dan membutuhkan pemantauan.
- Jumlah berkas essay siswa yang masih berada dalam antrean koreksi manual (**Perlu Dikoreksi**).

---

## 3.2 Bank Soal & Penulisan Formula KaTeX / LaTeX

Menu: **Bank Soal > Bank Soal** (`/guru/soal`)

![Bank Soal Guru](assets/guru/02_guru_bank_soal.png)

Bank Soal menyimpan seluruh koleksi soal milik guru. Dilengkapi fitur pencarian butir soal, filter kategori materi, filter tingkat kesulitan, dan filter tipe soal.

### Penulisan Rumus KaTeX, Matematika, Fisika, & Kimia:

Sistem CBT v2 mendukung render formula LaTeX secara langsung:

1. **Rumus Inline (Sejajar Teks)**: Apit rumus dengan tanda dollar tunggal, contoh: `$f(x) = ax^2 + bx + c$` atau `$E = mc^2$`.
2. **Rumus Display (Blok Tengah)**: Apit rumus dengan tanda dollar ganda, contoh:
    ```latex
    $$\int_{0}^{\pi} \sin(x)\,dx = 2$$
    ```
3. **Persamaan Reaksi Kimia (mhchem)**: Gunakan perintah `\ce{...}`, contoh:
    ```latex
    $\ce{2H2 + O2 -> 2H2O}$
    $\ce{CaCO3 + 2HCl -> CaCl2 + H2O + CO2 ^}$
    ```

---

## 3.3 Pembuatan Butir Soal Baru (5 Tipe Soal)

Menu: **Bank Soal > Tambah Soal Baru** (`/guru/soal/create`)

![Editor Soal Baru KaTeX](assets/guru/03_guru_buat_soal_baru.png)

### Fitur Editor Soal CBT:

- **Bobot Poin Mandiri**: Setiap butir soal dapat ditentukan poin nilainya sendiri (misal: soal PG berbobot 5 poin, soal essay berbobot 20 poin).
- **Unggah Gambar Ilustrasi**: Mendukung lampiran diagram, kurva, atau ilustrasi soal. Gambar akan memiliki fitur _klik untuk perbesar layar penuh_ saat siswa mengerjakan.
- **Bilah Pintasan Cepat Rumus**: Tombol satu klik untuk menyisipkan pecahan (`\frac{a}{b}`), akar (`\sqrt{x}`), pangkat, integral, dan reaksi kimia.
- **Panel Live Preview KaTeX Real-Time**: Apa yang Anda ketik langsung dirender saat itu juga di panel pratinjau samping sehingga menjamin tidak ada kode rumus yang rusak sebelum disimpan.

![Preview & Edit Soal Berumus](assets/guru/04_guru_edit_soal.png)

### 5 Tipe Soal yang Didukung:

1. **Pilihan Ganda (PG Tunggal)**: Satu jawaban benar dari opsi A, B, C, D, E.
2. **Pilihan Ganda Kompleks**: Peserta dapat memilih lebih dari satu jawaban benar menggunakan kotak centang.
3. **Benar / Salah**: Pernyataan dengan tombol pilihan Benar (Hijau) atau Salah (Merah).
4. **Isian Singkat**: Kunci jawaban teks pendek yang dinilai otomatis oleh sistem secara fleksibel (case-insensitive).
5. **Essay (Uraian)**: Soal uraian mendalam yang dikoreksi secara manual oleh guru pada lembar koreksi.

---

## 3.4 Penjadwalan Ujian & Konfigurasi Lengkap (/guru/ujian/create)

Menu: **Ujian & Penilaian > Jadwal Ujian** (`/guru/ujian`) dan tombol **+ Buat Jadwal Ujian** (`/guru/ujian/create`).

![Daftar Jadwal Ujian & Token](assets/guru/05_guru_daftar_ujian.png)

![Formulir Pembuatan Ujian Baru](assets/guru/06_guru_buat_ujian.png)

Halaman pembuatan/pengeditan ujian dirancang dengan tata letak **2 kolom responsif (Split-Screen)** yang memisahkan antara parameter ujian dan manajemen butir soal:

### A. Kolom Kiri: Konfigurasi Dasar, Waktu, & Kebijakan Ujian

1. **Mata Pelajaran (Proteksi Hak Ampu)**:
   - Jika guru hanya mengampu 1 mata pelajaran, sistem mengunci pilihan secara otomatis dengan lencana status *"Terkunci (Mata Pelajaran Anda)"*.
   - Jika guru mengampu lebih dari 1 mata pelajaran, sistem menyediakan dropdown pemilihan yang hanya menampilkan daftar mata pelajaran resmi guru bersangkutan.
2. **Judul Ujian**:
   - Nama resmi ujian (maksimal 150 karakter), misalnya: `Penilaian Akhir Semester Ganjil - Fisika Terapan`.
3. **Deskripsi & Petunjuk Pengerjaan**:
   - Kolom instruksi yang akan dibaca oleh siswa saat membuka halaman ujian (contoh: petunjuk kalkulator, tata tertib pengerjaan, atau petunjuk khusus soal essay).
4. **Token Ujian & Generator Acak**:
   - Kode akses unik 6–10 karakter alfanumerik bebas karakter rancu (misal: `FIS789`).
   - Tombol **"Acak Baru"**: Menghasilkan kombinasi token baru secara instan jika guru ingin mengganti kombinasi sebelum ujian dirilis. Siswa wajib memasukkan token ini saat hendak mengerjakan.
5. **Jadwal Akses & Batas Waktu**:
   - **Waktu Mulai**: Tanggal dan jam dibukanya gerbang ujian (`datetime-local`). Sebelum waktu ini tiba, siswa hanya melihat label *"Akan Datang"*.
   - **Waktu Selesai**: Batas akhir sesi ujian ditutup. Sistem mewajibkan waktu selesai setelah waktu mulai.
   - **Durasi Pengerjaan (Menit)**: Alokasi waktu pengerjaan siswa (misal: 60 menit, 90 menit, maksimal 600 menit). Timer hitung mundur siswa akan berjalan dari waktu server dan otomatis terkunci bila durasi habis.
   - **KKM Kelulusan**: Standar nilai kriteria ketuntasan minimal (misal: 75.00) untuk evaluasi tuntas/belum tuntas di rekapitulasi nilai.
6. **Pemilihan Kelas Sasaran (Multi-Select)**:
   - Guru dapat mencentang satu kelas (misal: `X MIPA 1`) atau banyak kelas paralel sekaligus (`X MIPA 1`, `X MIPA 2`, `X MIPA 3`).
   - Siswa di luar kelas yang dicentang tidak akan dapat melihat atau mengakses ujian ini.
7. **Pengaturan Opsi & Anti-Cheat**:
   - 🛡️ **Proteksi Anti-Cheat Browser (Toggle Card)**:
     - **Aktif (Ketat - Default)**: Mengaktifkan mode fullscreen otomatis, memutus ujian jika siswa berpindah tab/membuka jendela lain/split-screen, memblokir klik kanan, copy-paste, serta inspect element (F12, DevTools). Status otomatis menjadi *Dilanggar*.
     - **Nonaktif (Fleksibel)**: Ujian berjalan bebas tanpa fullscreen paksa atau pemblokiran tab. Sangat cocok digunakan untuk **latihan mandiri di rumah, kuis santai, remedial, atau pekerjaan rumah (PR)**.
   - 🔀 **Acak Urutan Soal**: Tiap siswa menerima urutan nomor soal yang diacak berbeda. Nomor 1 pada Siswa A berbeda dengan Nomor 1 pada Siswa B.
   - 🔀 **Acak Urutan Pilihan Ganda**: Posisi opsi jawaban (A, B, C, D, E) diacak secara mandiri per siswa untuk mencegah contek-mencontek huruf kunci jawaban.
   - 👁️ **Tampilkan Nilai**: Menampilkan nilai otomatis kepada siswa langsung setelah menekan tombol submit ujian.
   - 🟢 **Status Aktif**: Menentukan apakah jadwal ujian dapat diakses oleh siswa saat rentang waktu mulai tiba.

---

### B. Kolom Kanan: Pemilihan Butir Soal, Urutan, & Poin Override

1. **Ringkasan Butir Soal & Total Bobot Poin Real-Time**:
   - Menampilkan jumlah soal terpilih (misal: `25 Soal`) dan menghitung kalkulasi **Total Bobot Poin** secara otomatis (misal: `100.00 Poin`).
2. **Tombol "Pilih Semua Mapel"**:
   - Opsi cepat untuk memasukkan seluruh butir soal yang dimiliki guru pada mata pelajaran tersebut ke dalam ujian dalam 1 kali klik.
3. **Modal Dialog Interaktif: "Pilih dari Bank Soal"**:
   - **Pencarian Cepat**: Mengetik kata kunci pertanyaan untuk menyaring soal secara langsung.
   - **Filter Kategori / Paket Soal**: Memilih paket soal (misal: *Ulangan Bab Dinamika*, *PTS Semester 1*).
   - **Tombol "Pilih Semua dari Kategori Ini"**: Menambahkan seluruh butir soal dari kategori yang dipilih tanpa perlu mencentang satu-persatu.
   - **Filter Tipe Soal**: Menyaring tipe spesifik (Pilihan Ganda, PG Kompleks, Benar/Salah, Isian Singkat, atau Essay).
   - **Pratinjau Rumus KaTeX Langsung**: Setiap butir soal di dalam modal menampilkan rumus matematika/kimia yang telah ter-render sehingga guru tidak salah memilih soal.
4. **Manajemen Soal Terpilih**:
   - **Penyusunan Urutan Soal (Reordering)**: Gunakan tombol **Panah Atas (Move Up)** dan **Panah Bawah (Move Down)** untuk merapikan susunan soal (misalnya menaruh Pilihan Ganda di urutan awal dan Essay di urutan akhir).
   - **Override Bobot Poin Mandiri per Soal**:
     - Setiap soal memiliki kotak input bobot poin khusus ujian ini.
     - *Fitur Unggulan:* Guru dapat mengubah bobot poin butir soal untuk ujian ini (misal: soal essay diberi bobot 20 poin pada ujian akhir, padahal di bank soal berbobot 10 poin) tanpa mengubah data asli di Bank Soal master.
   - **Hapus Butir Soal**: Tombol silang merah untuk mengeluarkan butir soal dari ujian (tidak menghapus butir soal dari Bank Soal master).

### C. Alur Penyimpanan & Validasi

1. Klik tombol **Simpan Pengaturan Ujian** di pojok kanan atas.
2. Sistem akan memvalidasi bahwa seluruh syarat terpenuhi:
   - Judul, mata pelajaran, durasi, waktu mulai & selesai valid (`waktu_selesai` > `waktu_mulai`).
   - Minimal 1 kelas sasaran telah dipilih.
   - Minimal 1 butir soal telah dipilih.
3. Semua pengaturan tersimpan aman ke basis data secara atomik (`DB::transaction`) dan sistem langsung mengarahkan guru ke halaman tabel jadwal ujian.

---

## 3.5 Ruang Monitoring Ujian & Fitur Anti-Cheat Multi-Resume

Menu: **Ujian & Penilaian > Monitoring** (`/guru/ujian/{id}/monitoring`)

![Monitoring Ujian & Token Generator](assets/guru/07_guru_monitoring_ujian.png)

Halaman ini digunakan pengawas ujian selama sesi berlangsung di ruang kelas/lab:

1. **Kartu Token Besar**: Memudahkan guru memproyeksikan token alfanumerik 6-digit ke layar proyektor ruang kelas.
2. **Tombol Regenerasi Token**: Jika terdapat token yang bocor atau ada siswa yang diizinkan mengulang, klik tombol **Ganti Token Baru**. Token lama seketika tidak berlaku lagi.
3. **Tabel Status Peserta Real-Time**:
    - Status: _Belum Mengerjakan_, _Sedang Berlangsung_, _Selesai_, atau _Dilanggar_.
    - Waktu mulai dan waktu submit peserta.
4. **Audit Log Aktivitas Siswa**: Tombol kaca pembesar untuk melihat rekaman menit per menit aktivitas siswa.
5. **Fitur Anti-Cheat & Multi-Resume Ramah Pengawas**:
    - **Izinkan Lanjut (Multi-Resume)**: Jika siswa terkunci oleh peringatan peramban (bahkan berkali-kali), pengawas cukup menekan tombol **"Izinkan Lanjut"**. Toleransi pelanggaran langsung di-reset (`violation_count = 0`), lembar jawaban siswa tetap utuh, dan siswa dapat masuk kembali dengan token aktif yang sama di papan tulis.
    - **Buka Sesi Kembali**: Mengaktifkan kembali sesi siswa yang tidak sengaja menekan 'Selesai' atau waktu habis saat insiden jaringan.
    - **Ujian Ulang (Remedial)**: Mereset seluruh pengerjaan dari nomor 1 untuk siswa remedial.
    - **Izin Lanjut Massal (Bulk Unlock)**: Membuka puluhan siswa yang terkunci sekaligus hanya dalam 1 klik jika terjadi insiden listrik/jaringan kelas.
    - **Siaran Pengumuman Real-Time (Broadcast)**: Guru dapat menyiarkan ralat soal atau instruksi yang langsung muncul di layar ujian seluruh siswa aktif.

---

## 3.6 Koreksi Essay Manual & Analisis Audit Pelanggaran

Menu: **Ujian & Penilaian > Koreksi Essay** (`/guru/koreksi`)

![Daftar Antrean Koreksi](assets/guru/08_guru_daftar_koreksi_essay.png)

![Lembar Penilaian Essay & Log Anti-Cheat](assets/guru/09_guru_lembar_koreksi_siswa.png)

### Prosedur Koreksi Essay:

1. Buka antrean siswa yang berstatus **Perlu Dikoreksi**.
2. Pada lembar koreksi, perhatikan **Panel Audit Pelanggaran Anti-Cheat** di bagian atas:
    - Panel ini menampilkan rangkuman berapa kali siswa tersebut berpindah tab, keluar dari layar penuh, atau melakukan aksi mencurigakan selama ujian berlangsung.
    - Memberikan transparansi penuh bagi guru sebelum menetapkan nilai objektif.
3. Tinjau jawaban uraian siswa terhadap kunci acuan.
4. Masukkan skor penilaian (nilai maksimal dibatasi secara otomatis sesuai bobot poin butir soal).
5. Berikan catatan atau feedback evaluasi bagi siswa.
6. Klik **Simpan Nilai Essay**. Nilai akhir siswa akan dihitung ulang secara otomatis (Skor Objektif + Skor Essay) dan status ujian berubah menjadi _Selesai Dinilai_.

---

## 3.7 Rekapitulasi Nilai & Ekspor Spreadsheet

Menu: **Ujian & Penilaian > Nilai Ujian** (`/guru/nilai`)

![Rekapitulasi Nilai Ujian](assets/guru/10_guru_rekap_nilai.png)

Melihat daftar nilai lengkap seluruh siswa per kelas:

- Nilai Soal Pilihan Ganda / Objektif.
- Nilai Soal Essay.
- Nilai Total dan Keterangan Ketuntasan (Tuntas / Belum Tuntas berdasarkan KKM).
- Tombol **Ekspor Excel (.xlsx)** dan **Ekspor PDF** untuk pengolahan daftar nilai raport.

---

## 3.8 Dokumen Administrasi Ujian Resmi (Siap Cetak A4)

Penerbitan dokumen fisik administrasi ujian resmi berstandar sekolah yang dapat diakses langsung dari menu aksi ujian:

![Dokumen Berita Acara Ujian](assets/guru/13_guru_cetak_berita_acara.png)

1. **Berita Acara Pelaksanaan Ujian**:
   - Memuat data mata pelajaran, hari/tanggal, ruangan ujian, nama pengawas, rekapitulasi kehadiran peserta, dan tabel audit rekaman pelanggaran anti-cheat peserta.
   - Dilengkapi lembar pengesahan tanda tangan resmi 3 pihak (Proktor, Pengawas Ruang, dan Kepala Sekolah).
2. **Daftar Hadir Peserta Ujian**:
   - Format presensi resmi kisi zig-zag nomor ganjil-genap untuk tanda tangan fisik siswa di ruang ujian.
3. **Naskah Bank Soal Fisik**:
   - Pilihan tata letak **1 Kolom** (leluasa untuk soal berdiagram/panjang) atau **2 Kolom** (hemat kertas format booklet/koran).
   - Opsi Master Kunci Jawaban & Rubrik Pembahasan untuk arsip kurikulum sekolah.

---

## 3.8 Cetak Kartu Peserta Kelas Binaan

Menu: **Ujian & Penilaian > Cetak Kartu** (`/guru/cetak/kartu-peserta`)

![Cetak Kartu Guru](assets/guru/11_guru_cetak_kartu.png)

Guru dapat mencetak kartu ujian peserta khusus untuk kelas-kelas binaannya untuk dibagikan saat gladi bersih atau hari pelaksanaan ujian.

---

# BAB 4: PANDUAN PENGERJAAN SISWA

Bagian ini memandu Peserta Didik (Siswa) dalam mempersiapkan diri, memasukkan token, menaati aturan anti-cheat, mengerjakan soal, hingga melihat riwayat nilai.

---

## 4.1 Dashboard Siswa

Menu: **Dashboard** (`/siswa/dashboard`)

![Dashboard Siswa CBT](assets/siswa/01_siswa_dashboard.png)

Menampilkan ringkasan informasi siswa:

- Identitas siswa, NISN, dan rombongan belajar (Kelas).
- Jadwal ujian yang tersedia hari ini.
- Ringkasan riwayat nilai ujian yang telah dikerjakan.

---

## 4.2 Daftar Ujian & Memasukkan Token Ujian

Menu: **Ujian Saya** (`/siswa/ujian`)

![Daftar Ujian Siswa](assets/siswa/02_siswa_daftar_ujian.png)

1. Masuk ke menu **Ujian Saya**. Anda akan melihat kartu jadwal ujian yang ditugaskan untuk kelas Anda.
2. Klik tombol **Mulai Ujian** pada ujian yang sedang berlangsung.
3. Dialog pop-up konfirmasi akan muncul meminta Anda memasukkan **Token Ujian (6 Karakter)** yang diberikan oleh Guru/Pengawas.
4. Masukkan token dengan benar, lalu klik **Konfirmasi & Masuk Ujian**.
5. Layar peramban akan otomatis beralih ke **Mode Layar Penuh (Fullscreen)**.

---

## 4.3 Tata Tertib & Sistem Proteksi Anti-Cheat

Menu: **Tata Tertib** (`/siswa/tata-tertib`)

![Tata Tertib CBT](assets/siswa/05_siswa_tata_tertib.png)

> ⚠️ **PERHATIAN SANGAT PENTING BAGI SISWA:**  
> Sistem CBT dilengkapi dengan sensor keamanan cerdas berbasis peramban dan server:
>
> 1. **Dilarang Keluar dari Layar Penuh**: Jangan menekan tombol `Escape`, `F11`, atau mengecilkan jendela peramban.
> 2. **Dilarang Membuka Tab Baru atau Aplikasi Lain**: Berpindah jendela ke browser lain, Google, catatan, WhatsApp, atau aplikasi lain akan memicu peringatan pelanggaran.
> 3. **Pintasan Keyboard Dinonaktifkan**: Tombol `F12` (Inspect Element), `Ctrl+C` (Salin), `Ctrl+V` (Tempel), `Ctrl+P` (Cetak), `Ctrl+U` (Source Code), dan `PrintScreen` diblokir sepenuhnya.
> 4. **Proteksi Multi-Sesi**: Akun Anda hanya dapat aktif di satu perangkat ujian. Membuka akun di HP saat sedang ujian di komputer sekolah akan membatalkan sesi ujian Anda secara otomatis.
> 5. **Konsekuensi Pelanggaran**: Pelanggaran yang melebihi toleransi akan **mengunci lembar ujian secara sepihak di server** dengan status _Dilanggar_. Anda tidak akan bisa melanjutkan ujian kecuali telah melapor ke pengawas dan diberikan token baru oleh guru.

---

## 4.4 Ruang Pengerjaan Ujian CBT

Rute: `/siswa/ujian/{id}/kerjakan`

Ruang ujian didesain bersih, fokus, dan bebas distraksi tanpa menu sidebar:

### A. Tampilan Pilihan Ganda & Navigasi

![Ruang Ujian Soal 1](assets/siswa/03_siswa_ruang_ujian_soal1.png)

- **Bilah Header Atas**: Menampilkan nama ujian, nomor butir soal aktif, serta **Timer Mundur Waktu Server** (waktu terus berjalan meski halaman dimuat ulang).
- **Panel Pilihan Jawaban**: Klik opsi A, B, C, D, atau E. Jawaban Anda akan **tersimpan otomatis (Autosave)** ke database seketika tanpa perlu menekan tombol simpan khusus.
- **Tombol Ragu-Ragu (Kuning)**: Tandai soal apabila Anda belum yakin dengan jawaban yang dipilih.
- **Palet Nomor Soal (Sisi Kanan)**:
    - 🟩 **Hijau**: Soal telah dijawab yakin.
    - 🟨 **Kuning**: Soal telah dijawab namun ditandai ragu-ragu.
    - ⬜ **Abu-abu**: Soal belum dijawab.
    - 🟦 **Border Biru**: Nomor soal yang sedang dibuka saat ini.

---

### B. Soal Bergambar & Fitur Lightbox Bersih

![Soal Bergambar Kurva](assets/siswa/03_siswa_ruang_ujian_soal2_gambar.png)

- Apabila soal memuat gambar diagram, grafik, atau teks bacaan panjang, klik gambar tersebut untuk membuka **Mode Layar Penuh (Clean Lightbox)**.

![Lightbox Bersih](assets/siswa/03_siswa_ruang_ujian_lightbox_bersih.png)

- Gambar akan ditampilkan tajam dalam ukuran maksimal tanpa tombol atau bilah navigasi yang mengganggu. Klik di luar gambar atau tombol silang untuk kembali menjawab soal.

---

### C. Soal Tipe Benar / Salah

![Soal Benar Salah](assets/siswa/03_siswa_ruang_ujian_soal3_benar_salah.png)

- Pada butir soal pernyataan Benar/Salah, klik tombol kartu **BENAR (Hijau)** atau **SALAH (Merah)**. Pilihan yang aktif akan diberi penanda visual yang tegas.

---

### D. Mengakhiri & Mengirim Ujian (Submit)

1. Periksa kembali seluruh nomor pada palet navigasi soal. Pastikan tidak ada soal yang masih berwarna kuning (ragu-ragu) atau abu-abu (kosong).
2. Di nomor soal terakhir, klik tombol **Kirim Jawaban & Selesai**.
3. Dialog konfirmasi SweetAlert2 akan menanyakan kepastian Anda mengakhiri ujian.
4. Klik **Ya, Kirim Ujian**. Hasil ujian akan diproses oleh sistem dan Anda akan diarahkan kembali ke halaman hasil ujian.

---

## 4.5 Pemeriksaan Riwayat Nilai & Hasil Ujian

Menu: **Riwayat Nilai** (`/siswa/riwayat-nilai`)

![Riwayat Nilai Siswa](assets/siswa/04_siswa_riwayat_nilai.png)

Siswa dapat melihat rekapitulasi ujian yang pernah dikerjakan:

- Tanggal dan jam pelaksanaan.
- Nilai total ujian yang diperoleh.
- Status ketuntasan terhadap KKM sekolah.
- Keterangan status (_Selesai_ atau _Menunggu Koreksi Guru_ jika ujian mengandung soal essay).

---

# BAB 5: BANTUAN & TROUBLESHOOTING (FAQ)

### Q1: Mengapa muncul peringatan "Token Ujian Tidak Valid"?

> **Solusi:** Pastikan huruf besar/kecil token sesuai yang diumumkan pengawas (token CBT bersifat case-insensitive, namun pastikan tidak ada spasi di awal atau akhir). Jika Anda baru saja mengalami pelanggaran, minta guru meregenerasi token baru di menu monitoring ujian.

### Q2: Mengapa layar ujian saya tiba-tiba terkunci dengan status "Dilanggar"?

> **Solusi:** Hal ini terjadi karena sistem mendeteksi jendela ujian diminimalkan, Anda menekan tombol `Alt+Tab`, membuka aplikasi lain, atau keluar dari layar penuh lebih dari batas toleransi. Segera lapor kepada pengawas di ruang ujian. Pengawas akan memeriksa log pelanggaran Anda dan melakukan reset attempt jika diizinkan.

### Q3: Jika komputer mati tiba-tiba saat ujian, apakah jawaban saya hilang?

> **Solusi:** **TIDAK HILANG.** Sistem CBT v2 menyimpan setiap klik jawaban secara instan (real-time autosave) ke database pusat. Nyalakan kembali komputer atau pindah ke komputer cadangan, masuk kembali dengan akun Anda, dan Anda dapat langsung melanjutkan pengerjaan dengan sisa waktu server yang ada.

### Q4: Rumus matematika atau kimia tampak sebagai kode aneh seperti `$\frac{1}{2}$`?

> **Solusi:** Pastikan koneksi ke server lokal stabil dan browser Anda mendukung JavaScript modern. Muat ulang halaman (refresh) satu kali agar mesin KaTeX merender formula secara sempurna.

---

_Hak Cipta © 2026 Tim Pengembang CBT Terpadu. Seluruh hak cipta dilindungi undang-undang._
