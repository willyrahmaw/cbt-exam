# STANDAR OPERASIONAL PROSEDUR (SOP) PELAKSANAAN UJIAN CBT

> **Aplikasi:** Computer Based Test (CBT) Terpadu  
> **Sasaran:** Panitia Pelaksana, Proktor Ruang, Teknisi IT, Pengawas Ujian, dan Peserta Didik  
> **Klasifikasi Kegiatan:** Asesmen Sumatif / Ujian Akhir Semester (PAS/PAT) / Ulangan Harian

---

## DAFTAR ISI

1. [Struktur Petugas & Pembagian Tugas (Jobdesk)](#1-struktur-petugas--pembagian-tugas-jobdesk)
2. [Tahapan Pra-Ujian (H-7 s/d H-1)](#2-tahapan-pra-ujian-h-7-sd-h-1)
3. [Tahapan Hari-H: Sebelum Sesi Ujian Dimulai](#3-tahapan-hari-h-sebelum-sesi-ujian-dimulai)
4. [Tahapan Hari-H: Saat Ujian Sedang Berlangsung](#4-tahapan-hari-h-saat-ujian-sedang-berlangsung)
5. [Tahapan Hari-H: Pasca Ujian (Penutupan Sesi)](#5-tahapan-hari-h-pasca-ujian-penutupan-sesi)
6. [Protokol Penanganan Pelanggaran Anti-Cheat](#6-protokol-penanganan-pelanggaran-anti-cheat)
7. [Protokol Kedaruratan & Gangguan Teknis (Disaster Plan)](#7-protokol-kedaruratan--gangguan-teknis-disaster-plan)

---

## 1. Struktur Petugas & Pembagian Tugas (Jobdesk)

| Peran Petugas | Tanggung Jawab Utama | Akses Sistem |
| :--- | :--- | :--- |
| **Ketua Panitia Ujian** | Mengoordinasikan seluruh tahapan ujian, jadwal mata pelajaran, dan pengesahan rekap nilai. | Administrator |
| **Teknisi IT / Jaringan** | Memastikan server CBT menyala stabil, UPS berfungsi, jaringan LAN/Wi-Fi lancar, dan backup database berjalan. | Server / Nginx / DB |
| **Proktor Ruang / Lab** | Merilis token ujian, memantau kehadiran siswa di layar monitoring, mereset attempt siswa yang bermasalah, dan memastikan sinkronisasi data. | Guru / Admin |
| **Pengawas Ruang** | Mengawasi ketertiban fisik di ruang ujian, memverifikasi kartu peserta siswa, dan melaporkan kecurangan ke proktor. | Fisik Ruangan |
| **Guru Mata Pelajaran** | Merakit butir bank soal, memastikan kunci jawaban objektif benar, dan mengoreksi soal essay pasca ujian. | Guru Pengampu |

---

## 2. Tahapan Pra-Ujian (H-7 s/d H-1)

### H-7: Persiapan Data Master & Bank Soal
1. **Administrator**:
   - Memperbarui data rombel kelas di menu `Data Kelas`.
   - Mengimpor akun siswa (NISN) dan akun guru via template Excel.
   - Mengatur Tahun Ajaran aktif dan Nama Sekolah di menu `Pengaturan CBT`.
2. **Guru Mata Pelajaran**:
   - Menginput butir soal ke dalam `Bank Soal` (PG, PG Kompleks, Benar/Salah, Isian, Essay).
   - Memeriksa tampilan rumus KaTeX (`$...$`) dan persamaan reaksi kimia (`\ce{...}`) agar tidak ada kode LaTeX yang patah.
   - Menetapkan bobot poin pada setiap butir soal.

### H-3: Penjadwalan & Cetak Kartu Peserta
1. **Guru Pengampu**:
   - Membuat jadwal ujian di menu `Jadwal Ujian` (menentukan tanggal, jam mulai, durasi menit, KKM, dan kelas target).
   - Memastikan tombol acak soal dan acak opsi aktif jika dibutuhkan.
2. **Administrator / Wali Kelas**:
   - Membuka menu `Cetak Kartu Peserta`.
   - Mencetak kartu peserta per kelas (memuat foto, nama, NISN, username, dan password).
   - Membagikan kartu kepada siswa H-2 sebelum ujian.

### H-1: Gladi Bersih & Uji Beban Server
1. **Teknisi IT**:
   - Melakukan simulasi koneksi dari 20-30 komputer klien secara bersamaan.
   - Menjalankan perintah caching di server:
     ```bash
     php artisan config:cache
     php artisan route:cache
     php artisan view:cache
     ```
   - Membuat pencadangan penuh (*Full Database Backup*) kondisi sebelum ujian.

---

## 3. Tahapan Hari-H: Sebelum Sesi Ujian Dimulai

1. **Pukul 06.30 (Teknisi IT)**:
   - Menyalakan server utama CBT dan memastikan layanan web server serta database berjalan aktif.
   - Memeriksa ketersediaan ruang penyimpanan (Disk Space) dan konektivitas switch LAN/Wi-Fi.
2. **Pukul 07.00 (Proktor & Pengawas Masuk Ruangan)**:
   - Menyalakan komputer klien siswa atau memastikan sinyal Access Point Wi-Fi stabil.
   - Membuka halaman login CBT di komputer klien: `http://[IP-SERVER]/login`.
   - Pengawas memeriksa kartu peserta ujian dan kesesuaian identitas fisik siswa.
3. **Pukul 07.15 (Siswa Masuk Ruang Ujian)**:
   - Siswa dilarang membawa buku, catatan, kalkulator, atau alat komunikasi lain (kecuali diizinkan khusus).
   - Siswa melakukan login ke aplikasi CBT menggunakan NISN dan Password masing-masing.
   - Siswa masuk ke menu `Daftar Ujian` dan menunggu pengumuman token.

---

## 4. Tahapan Hari-H: Saat Ujian Sedang Berlangsung

```
[ Siswa Masuk Ujian ] ──> [ Input Token dari Papan Tulis ] ──> [ Klik "Mulai Ujian" (Fullscreen Otomatis) ]
                                                                             │
                                                                 [ Pengerjaan & Autosave ]
                                                                             │
        ┌────────────────────────────────────────────────────────────────────┴────────────────────────────────┐
        │                                                                                                     │
 [ Berjalan Normal ]                                                                                 [ Terjadi Pelanggaran ]
        │                                                                                                     │
[ Klik "Selesai Ujian" ]                                                                       [ Sistem Mengunci Attempt: "DILANGGAR" ]
        │                                                                                                     │
[ Sesi Selesai (Skor Tersimpan) ]                                                              [ Melapor ke Proktor -> Konfirmasi Reset ]
```

1. **Rilis Token Ujian**:
   - Proktor membuka menu `Monitoring Ujian` pada akun guru/admin.
   - Proktor menyalin token 6 karakter aktif (misal: `FIS892`) dan menuliskannya di papan tulis kelas.
2. **Mulai Pengerjaan**:
   - Siswa mengetikkan token pada dialog SweetAlert2 dan menekan tombol **Mulai Ujian**.
   - Layar otomatis berpindah ke mode **Layar Penuh (*Fullscreen*)**.
3. **Pemantauan Selama Ujian**:
   - Pengawas berkeliling memantau ruangan.
   - Proktor memantau layar monitoring di laptop pengawas:
     - Hijau: Siswa sedang aktif mengerjakan.
     - Biru: Siswa telah menyelesaikan ujian (*Selesai*).
     - Merah: Siswa terdeteksi melanggar (*Dilanggar*).
4. **Sistem Autosave**:
   - Setiap klik opsi pilihan ganda atau ketikan essay siswa **otomatis tersimpan ke server secara instan**.
   - Jika browser siswa ter-refresh tidak sengaja, jawaban yang sudah dipilih tidak akan hilang.

---

## 5. Tahapan Hari-H: Pasca Ujian (Penutupan Sesi)

1. **Konfirmasi Submit Siswa**:
   - Sebelum waktu habis, siswa yang telah selesai meninjau daftar nomor soal (pastikan tidak ada nomor berwarna kuning/ragu-ragu).
   - Siswa menekan tombol **Selesai Ujian** dan mengonfirmasi dialog peringatan.
2. **Koreksi Manual Soal Essay (Guru Mata Pelajaran)**:
   - Guru membuka menu `Koreksi Ujian`.
   - Guru memeriksa jawaban uraian siswa satu per satu sambil meninjau ringkasan log audit aktivitas.
   - Guru memberikan nilai (0 s/d bobot poin soal) dan catatan umpan balik.
   - Setelah selesai, status ujian siswa otomatis menjadi tuntas dinilai.
3. **Rekapitulasi Nilai & Pencadangan**:
   - Guru atau Administrator membuka menu `Rekap Nilai` dan mengunduh berkas laporan dalam format **Excel (.xlsx)** atau **CSV**.
   - Teknisi IT menjalankan skrip backup database sesi hari tersebut:
     ```bash
     mysqldump -u cbtuser -p cbt_exam > backup_hari_selesai.sql
     ```

---

## 6. Protokol Penanganan Pelanggaran Anti-Cheat

Sistem CBT dilengkapi modul `anti-cheat.js` yang secara otomatis menghentikan sesi jika terdeteksi aksi ilegal:

### Aksi yang Memicu Status "DILANGGAR":
1. Menekan tombol `ESC` atau keluar dari mode layar penuh (*Fullscreen Exit*).
2. Membuka tab browser baru atau berpindah ke aplikasi lain (*Tab Hidden / Window Blur*).
3. Membuka alat pengembang peramban (*F12 / Inspect Element / DevTools*).
4. Menekan kombinasi tombol terlarang (`Ctrl+C`, `Ctrl+V`, `Ctrl+U`, `Ctrl+P`, `PrintScreen`).
5. Membuka sesi login ganda dari perangkat lain secara bersamaan (*Multi-Device Session*).

### Alur Penanganan di Ruangan:
1. Layar siswa seketika terkunci dan menampilkan notifikasi merah:  
   *"Sesi ujian Anda telah ditutup oleh sistem anti-cheat karena pelanggaran."*
2. Siswa wajib mengangkat tangan dan melapor kepada Pengawas/Proktor.
3. Proktor membuka menu `Monitoring Ujian` > klik tombol **Log Aktivitas** pada nama siswa tersebut.
4. Proktor memeriksa bukti riwayat pelanggaran (misalnya: *Terdeteksi Keluar Fullscreen pukul 08.24 WIB*).
5. **Kebijakan Tindakan Proktor**:
   - **Jika Tidak Sengaja (Misal: Notifikasi Windows Update / Pop-up Antivirus)**:
     - Proktor menekan tombol **Regenerasi Token** untuk mengubah token ujian.
     - Proktor menekan tombol **Izinkan Ulang / Reset Attempt** pada siswa tersebut.
     - Siswa login kembali, memasukkan token baru, dan melanjutkan sisa pengerjaan ujian.
   - **Jika Terbukti Curang (Membuka Google / Bertukar Pesan)**:
     - Attempt dibiarkan berstatus `dilanggar` atau nilai didiskualifikasi sesuai tata tertib sekolah.

---

## 7. Protokol Kedaruratan & Gangguan Teknis (Disaster Plan)

| Situasi Kedaruratan | Langkah Mitigasi Cepat (SOP) |
| :--- | :--- |
| **PC Klien Mati Mendadak / Hang** | 1. Pindahkan siswa ke PC Klien Cadangan.<br>2. Buka browser dan login dengan NISN siswa.<br>3. Jawaban siswa sebelumnya **tidak hilang** karena tersimpan di server.<br>4. Siswa melanjutkan sisa waktu ujian seperti biasa. |
| **Koneksi Jaringan LAN / Wi-Fi Putus Sementara** | 1. Jangan me-refresh browser secara paksa.<br>2. Aplikasi CBT memiliki fitur *Offline Grace Mode* yang menyimpan jawaban sementara di *LocalStorage* browser.<br>3. Begitu kabel terhubung kembali, jawaban akan otomatis tersinkronisasi ke server. |
| **Listrik Padam (Blackout)** | 1. Pastikan PC Server dan Switch utama terlindungi oleh perangkat UPS (tahan 15-30 menit).<br>2. Jika genset menyala, siswa dapat langsung login kembali ke akun masing-masing begitu komputer menyala. |
| **Siswa Lupa Password Akun** | 1. Proktor membuka menu `Data Pengguna` di akun Admin.<br>2. Cari nama/NISN siswa > klik tombol **Reset Password 1-Klik**.<br>3. Password siswa otomatis kembali ke default (`password`). Siswa dapat langsung login kembali. |
