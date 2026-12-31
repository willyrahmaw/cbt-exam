# BUKU PANDUAN PENGGUNA & TATA ATURAN RESMI (USER MANUAL)

## SISTEM COMPUTER BASED TEST (CBT) & PORTAL AKADEMIK TERPADU

> **Versi Dokumen:** 3.0  
> **Lingkup:** Tata Aturan Sistem, Alur Operasional, dan Panduan CRUD Lengkap Seluruh Peran  
> **Tech Stack Inti:** Laravel 13, Livewire v4, Inertia.js + React (Ruang Ujian Siswa), Tailwind CSS v4, KaTeX + mhchem

---

## DAFTAR ISI

1. [Bab 1: Pendahuluan, Tata Aturan Umum & Hak Akses](#bab-1-pendahuluan-tata-aturan-umum--hak-akses)
2. [Bab 2: Panduan & CRUD Lengkap Administrator (`/admin/*`)](#bab-2-panduan--crud-lengkap-administrator-admin)
3. [Bab 3: Panduan & CRUD Lengkap Guru Mata Pelajaran (`/guru/*`)](#bab-3-panduan--crud-lengkap-guru-mata-pelajaran-guru)
4. [Bab 4: Panduan Operasional Pengawas Ruang Ujian (`/pengawas/*`)](#bab-4-panduan-operasional-pengawas-ruang-ujian-pengawas)
5. [Bab 5: Portal Akademik & Eksekutif (Wali Kelas, Waka, KS, Pembina, Orang Tua)](#bab-5-portal-akademik--eksekutif-wali-kelas-waka-ks-pembina-orang-tua)
6. [Bab 6: Tata Aturan & Panduan Pengerjaan Siswa (`/siswa/*`)](#bab-6-tata-aturan--panduan-pengerjaan-siswa-siswa)
7. [Bab 7: Troubleshooting & Bantuan Cepat (FAQ)](#bab-7-troubleshooting--bantuan-cepat-faq)

---

# BAB 1: PENDAHULUAN, TATA ATURAN UMUM & HAK AKSES

## 1.1 Tentang Sistem

Aplikasi **CBT & Portal Akademik Terpadu** mengelola seluruh siklus evaluasi sekolah: mulai dari pengelolaan master data, bank soal (6 tipe soal + formula KaTeX/kimia), ruang & jadwal ujian, pengawasan ujian real-time (Inertia React di sisi siswa), koreksi & analisis soal, buku nilai (e-Rapor/e-Bantu), hingga rekap nilai semester, Nilai Ijazah, dan cetak **SKL (Surat Keterangan Lulus)**.

## 1.2 Daftar Peran (Role) & Portal

| Role / Portal | URL Prefix | Lingkup Wewenang Utama |
| :--- | :--- | :--- |
| **Administrator** (`admin`) | `/admin/*` | CRUD Master Data (Pengguna, Kelas, Mapel, Mulok, Ruang Ujian, Guru Mapel), Kenaikan Kelas, Monitoring Sekolah, Rekap & Export, Cetak Kartu/Dokumen, Pengaturan Kop & Sistem. |
| **Guru** (`guru`) | `/guru/*` | CRUD Bank Soal & Paket Soal (Excel/Word/Manual), CRUD Jadwal Ujian, Monitoring & Pengawasan Ujian, Koreksi Essay, Rekap Nilai, Analisis Soal, CRUD Buku Nilai. |
| **Pengawas Ruang** (`pengawas` / `guru` bertugas) | `/pengawas/*` | Monitoring peserta sesuai ruang/ujian, Siarkan Pengumuman, Tambah Waktu (per siswa / semua), Buka Kunci, Reset Sesi, Paksa Selesai, Cetak Berita Acara & Daftar Hadir. |
| **Wali Kelas** (`wali_kelas` / `guru`) | `/wali-kelas/*` | Melihat Nilai Murni, Leger Rapor, Rekap Sem 1–6, Rapor Karakter, serta Nilai Ijazah (read-only) & Cetak SKL khusus kelas perwalian. |
| **Waka Akademik** (`waka_akademik`) | `/waka/*` | Akses lintas seluruh kelas: Nilai Murni, Leger, Rekap Sem 1–6, CRUD & Kalkulasi Nilai Ijazah (Tarik NR & UT CBT), Cetak SKL, Rapor Karakter. |
| **Kepala Sekolah** (`kepala_sekolah`) | `/portal/kepala-sekolah` | Dashboard mutu akademik sekolah & menanggapi catatan supervisi Pengawas Pembina. |
| **Pengawas Pembina** (`pengawas_pembina`) | `/portal/pengawas-pembina` | Executive Summary lintas binaan, Grafik Analitik Longitudinal, Rapor Karakter, CRUD Catatan Pembinaan/Supervisi, Export CSV. |
| **Siswa** (`siswa`) | `/siswa/*` | Melihat jadwal ujian, membaca tata tertib, mengerjakan ujian (Ruang Ujian **Inertia React**), melihat riwayat nilai, mencetak kartu peserta mandiri. |
| **Portal Orang Tua** (Publik Terautentikasi) | `/portal/orang-tua` | Memantau capaian nilai dan perkembangan akademik putra/putri menggunakan kredensial siswa. |

## 1.3 Tata Aturan Keamanan Login & Single-Session Siswa

1. **Login Satu Sesi untuk Siswa (*Single-Session Lock*):**
   - Akun **Siswa** hanya dapat aktif di **1 perangkat/browser** pada satu waktu.
   - Jika siswa belum menekan tombol **Logout** pada perangkat sebelumnya, login di perangkat lain akan **ditolak** untuk mencegah joki/manipulasi ujian.
   - Jika perangkat sebelumnya mati/browser tertutup tanpa logout, hubungi **Admin** atau **Pengawas** untuk mereset sesi login/attempt siswa.
2. **Logout Wajib:** Seluruh pengguna wajib menekan **Logout** setelah selesai menggunakan perangkat bersama (lab komputer).

---

# BAB 2: PANDUAN & CRUD LENGKAP ADMINISTRATOR (`/admin/*`)

## 2.1 Dashboard Eksekutif & Mutu (`/admin/dashboard`)
- Menampilkan ringkasan capaian akademik, grafik analisis longitudinal antar periode (rata-rata nilai, KKTP, indeks integritas), grafik rata-rata per mapel & per kelas, grafik integritas & pelanggaran ujian, grafik bank soal, 5 log aktivitas penting terakhir, refleksi mutu Kepala Sekolah, dan catatan supervisi Pengawas Pembina.

## 2.2 CRUD Manajemen Pengguna (`/admin/users`)
- **Read & Filter:** Pencarian nama/email/NIS/NISN/NIP, filter per Role (`admin`, `guru`, `pengawas`, `wali_kelas`, `waka_akademik`, `kepala_sekolah`, `pengawas_pembina`, `siswa`), serta baris tabel expandable untuk melihat detail lengkap (No. Peserta, Email, Role, Kelas, Agama).
- **Create (Tambah Pengguna):** Klik **Tambah Pengguna**, isi Nama, Email, Role, Password, Kelas (untuk siswa), Agama, serta kolom terpisah **NIS** (siswa), **NISN** (siswa), dan **NIP** (pegawai/guru/pengawas).
- **Create Massal (Import Excel):** Unduh template melalui `/admin/users/template`, isi data sesuai kolom, lalu unggah untuk pembuatan akun massal.
- **Update (Edit & Reset Password):** Ubah data pengguna, ubah role/kelas, aktif/nonaktifkan akun (`is_active`), atau gunakan tombol **Reset Password** 1-klik.
- **Delete (Hapus):** Hapus akun pengguna yang tidak lagi digunakan.

## 2.3 CRUD Kelas & Rombongan Belajar (`/admin/kelas`)
- **Create / Update / Delete:** Kelola nama kelas (mis. `VII A`, `X MIPA 1`), tingkat (`7`–`12` / `VII`–`XII`), dan penunjukan **Wali Kelas**.

## 2.4 CRUD Ruang Ujian & Penugasan Pengawas (`/admin/ruang-ujian`)
- **Create / Update / Delete Ruang:** Buat ruang ujian (Lab Komputer/Ruang Kelas), kapasitas, dan sesi (`Sesi 1`, `Sesi 2`, dst.).
- **Penugasan Pengawas:** Pilih pengawas per ruang menggunakan dropdown berfitur pencarian (mendukung akun role `pengawas` maupun `guru` yang ditugaskan). Nama & NIP pengawas ini otomatis tercetak pada dokumen Berita Acara dan Daftar Hadir.

## 2.5 Alat Kenaikan Kelas (`/admin/naik-kelas`)
- Memindahkan siswa secara massal dari kelas asal ke kelas tujuan.
- **Aturan Validasi:** Perpindahan **tidak diizinkan** ke tingkat yang sama (misalnya kelas `X` tidak dapat dipindah ke sesama tingkat `X`, begitu pula `VII` ke `VII`).

## 2.6 CRUD Mata Pelajaran (`/admin/mapel`)
- **Create / Update / Delete:** Kelola kode & nama mata pelajaran.
- **Filter Mapel Agama:** Tandai `is_agama` dan `target_agama` (`Islam`, `Kristen`, `Katolik`, `Hindu`, `Buddha`, `Konghucu`) agar ujian agama hanya muncul pada siswa dengan agama yang sesuai.

## 2.7 CRUD Muatan Lokal & Bahasa Asing Pilihan (`/admin/muatan-lokal`)
- Mengaktifkan/menonaktifkan mata pelajaran muatan lokal atau bahasa asing pilihan per tingkat/kelas dengan konfirmasi SweetAlert.

## 2.8 CRUD Penugasan Guru Mata Pelajaran (`/admin/guru-mapel`)
- Menetapkan relasi Guru -> Mata Pelajaran -> Kelas yang diampu agar guru dapat mengelola bank soal, jadwal ujian, dan buku nilai untuk kelas tersebut.

## 2.9 Monitoring Ujian Tingkat Sekolah (`/admin/monitoring`)
Administrator dapat memantau seluruh ujian aktif dan membuka modal daftar peserta dengan kontrol penuh:
- **+ Waktu Semua:** Menambah waktu serentak ke seluruh peserta aktif (`berlangsung`, `dilanggar`, `waktu_habis`).
- **+ Waktu (Per Siswa):** Menambah menit tambahan, mengoreksi total menit tambahan, atau mereset ke `0` menit. Shortcut `+5`, `+10`, `+15`, `+30` menit dapat diklik berulang untuk menjumlahkan otomatis (maksimal `1440` menit).
- **Izinkan Lanjut (Tunggal / Massal):** Membuka kunci peserta yang berstatus `dilanggar` dengan sisa waktu berjalan.
- **Reset Sesi:**
  1. *Reset Melanjutkan Waktu Berjalan* (buka kunci/lanjut sisa waktu).
  2. *Reset Mengulang dari Awal dengan Waktu Utuh* (hapus pengerjaan lama dan mulai baru).
- **Paksa Selesai (Tombol Merah):** Menyelesaikan & menilai paksa ujian peserta berdasarkan jawaban terakhir yang tersimpan.

## 2.10 Rekap Nilai, Cetak Kartu, Dokumen & Pengaturan Sistem
- **Rekap Nilai (`/admin/rekap`):** Filter kelas/ujian dan ekspor ke PDF atau Excel (termasuk rapor per siswa).
- **Cetak Kartu Peserta (`/admin/cetak/kartu-peserta`):** Cetak kartu ujian dilengkapi QR Code, NISN, dan Nomor Peserta.
- **Dokumen Ujian:** Cetak Soal, Berita Acara, dan Daftar Hadir dengan kop resmi otomatis.
- **Pengaturan Admin (`/admin/settings`):** Atur nama sekolah, teks **Aksara Jawa**, **Logo Dinas Pendidikan** (kiri kop) & **Logo Sekolah** (kanan kop), alamat, telepon, faksimile, posel, laman web, dropdown **Tahun Pelajaran**, kebijakan anti-cheat default, dan status server.

---

# BAB 3: PANDUAN & CRUD LENGKAP GURU MATA PELAJARAN (`/guru/*`)

## 3.1 CRUD Bank Soal & Paket Soal (`/guru/soal`)
- **Kelola Paket Soal (`/guru/soal/paket/{kategori}`):** Kelompokkan soal per paket/kategori.
- **Create & Update Butir Soal (`/guru/soal/create`, `/guru/soal/{soal}/edit`):**
  Mendukung **6 Tipe Soal**:
  1. **Pilihan Ganda Biasa** (1 jawaban benar)
  2. **Pilihan Ganda Kompleks** (multi-jawaban benar)
  3. **Benar / Salah**
  4. **Isian Singkat**
  5. **Penjodohan / Menjodohkan** (pasangan premis & respon)
  6. **Essay / Uraian** (bobot poin manual)
- **Fitur Editor:** Wacana/stimulus bacaan, sisipkan gambar, dan penulisan rumus matematika/kimia dengan **KaTeX & mhchem** (`$...$`, `$$...$$`, `\ce{H2O}`).
- **Import & Export:** Unduh template Excel (`/guru/soal/template`) atau template Word (`/guru/soal/word-template`) untuk impor soal massal, serta ekspor bank soal (`/guru/soal/export`).

## 3.2 CRUD Jadwal Ujian & Token (`/guru/ujian`)
- **Create / Update / Delete Ujian (`/guru/ujian/create`, `/guru/ujian/{ujian}/edit`):**
  - Tentukan Judul Ujian, Paket Soal, Kelas Sasaran, Waktu Mulai & Selesai, Durasi (menit), Token Ujian (bisa di-regenerate), Acak Soal, Acak Opsi, Tampilkan Nilai ke Siswa, dan **Toggle Anti-Cheat Browser** per ujian.

## 3.3 Ruang Monitoring Guru (`/guru/ujian/{ujian}/monitoring`)
- **Siarkan Pengumuman:** Kirim pesan tipe `info`, `warning`, atau `danger` yang otomatis muncul di layar ruang ujian siswa (polling tiap 45 detik).
- **`+ Waktu Semua` & `+ Waktu` Per Siswa:** Menambah waktu serentak ke peserta aktif atau per siswa (dengan tombol cepat akumulatif +5/+10/+15/+30 mnt, koreksi total, dan reset 0).
- **Buka Kunci (Tunggal/Massal), Reset Sesi (Lanjut / Ulang Utuh), Paksa Selesai (Tombol Merah),** dan **Log Pelanggaran**.
- **Cetak Dokumen:** Cetak Soal, Berita Acara, dan Daftar Hadir.

## 3.4 Koreksi Essay, Rekap Nilai, Analisis Soal & Buku Nilai
- **Koreksi Essay (`/guru/koreksi`):** Beri skor tiap jawaban uraian sambil melihat catatan pelanggaran peserta.
- **Rekap Nilai (`/guru/nilai`):** Lihat dan ekspor Excel/PDF. **Aturan Penting:** Siswa yang tidak/belum mengikuti ujian tetap tercantum namanya dengan nilai `-` agar urutan absen kelas tidak berubah.
- **Analisis Butir Soal (`/guru/analisis-soal`):** Evaluasi tingkat kesulitan/daya pembeda soal & ekspor hasil analisis.
- **CRUD Buku Nilai (`/guru/buku-nilai`):** Input/kelola nilai rapor (pengetahuan/keterampilan/formatif/sumatif) dan ekspor format **e-Bantu** maupun **e-Rapor**.

---

# BAB 4: PANDUAN OPERASIONAL PENGAWAS RUANG UJIAN (`/pengawas/*`)

1. **Dashboard Pengawas (`/pengawas/dashboard`):** Melihat daftar ujian yang sedang berlangsung atau sesuai penugasan ruang/sesi.
2. **Monitoring Ruang (`/pengawas/ujian/{ujian}/monitoring`):**
   - Filter berdasarkan nama/NISN, kelas, atau status attempt.
   - **Siarkan Pengumuman** ke layar peserta ujian.
   - **`+ Waktu Semua`** atau **`+ Waktu` per siswa** (mendukung akumulasi cepat +5/+10/+15/+30 mnt).
   - **Buka Kunci Semua** atau per siswa yang terkena pelanggaran (`dilanggar`).
   - **Reset Sesi** (lanjut waktu berjalan atau ulang penuh dari awal) & **Paksa Selesai**.
3. **Cetak Dokumen Pengawasan:**
   - **Berita Acara** & **Daftar Hadir** (nama & NIP pengawas ruang terisi otomatis).
   - **Kartu Peserta** (`/pengawas/cetak/kartu-peserta`).

---

# BAB 5: PORTAL AKADEMIK & EKSEKUTIF

## 5.1 Wali Kelas (`/wali-kelas/*`)
- **Dashboard, Nilai Murni, Leger Rapor, Rekap Sem 1–6, Rapor Karakter** khusus kelas perwalian.
- **Nilai Ijazah (Read-Only) & Cetak SKL (`/wali-kelas/nilai-ijazah/cetak-skl`):** Mencetak **Surat Keterangan Lulus (SKL)** ukuran kertas **F4 (1 halaman penuh)** lengkap dengan kop sekolah berlogo Dinas & Sekolah, Aksara Jawa, identitas siswa (NIS/NISN), daftar nilai ijazah per mapel + rata-rata, dan tanda tangan Kepala Sekolah.

## 5.2 Waka Akademik & Kurikulum (`/waka/*`)
- Memiliki seluruh akses tampilan lintas seluruh kelas, ditambah **CRUD Nilai Ijazah** (`/waka/nilai-ijazah`):
  - **Tarik Nilai Rata-rata Rapor (Sem 1–6):** Menghitung otomatis NR dari `gradebook_entries`.
  - **Tarik Nilai Ujian Sekolah / UT CBT:** Mengambil nilai ujian CBT terkait.
  - **Simpan & Hitung Nilai Ijazah** serta **Cetak SKL** & **Export CSV**.

## 5.3 Kepala Sekolah & Pengawas Pembina (`/portal/*`)
- **Kepala Sekolah (`/portal/kepala-sekolah`):** Memantau ringkasan mutu sekolah dan membalas/menanggapi catatan supervisi dari Pengawas Pembina.
- **Pengawas Pembina (`/portal/pengawas-pembina`):** Melihat Executive Summary, Grafik Analitik, Rapor Karakter, serta melakukan **CRUD Catatan Pembinaan/Supervisi** dan ekspor CSV.

## 5.4 Portal Orang Tua (`/portal/orang-tua`)
- Orang tua dapat login menggunakan data siswa untuk memantau nilai ujian dan perkembangan akademik anak secara mandiri.

---

# BAB 6: TATA ATURAN & PANDUAN PENGERJAAN SISWA (`/siswa/*`)

## 6.1 Tata Tertib Ujian & Sistem Anti-Cheat (`/siswa/tata-tertib`)
Jika kebijakan Anti-Cheat diaktifkan pada ujian:
1. Ujian wajib dikerjakan dalam mode **Layar Penuh (Fullscreen)**.
2. **Dilarang keras** berpindah tab browser, membuka aplikasi lain, memperkecil jendela, menekan `F12` / *Inspect Element*, `PrintScreen`, atau melakukan `Copy/Paste`.
3. Setiap pelanggaran dicatat oleh server. Jika melebihi batas toleransi, status ujian otomatis **Terkunci (`dilanggar`)** dan siswa tidak dapat melanjutkan sebelum diizinkan oleh **Pengawas/Guru/Admin**.
4. **Satu Perangkat per Sesi:** Jangan menutup paksa browser tanpa logout; jika ingin berpindah perangkat, logout terlebih dahulu (atau minta Pengawas melakukan reset sesi).

## 6.2 Alur Pengerjaan di Ruang Ujian Inertia React
1. **Pilih Ujian (`/siswa/ujian`):** Klik ujian yang berstatus aktif.
2. **Halaman Konfirmasi (`/siswa/ujian/{ujian}/konfirmasi`):** Periksa identitas, jumlah soal, durasi, dan masukkan **Token Ujian** dari pengawas, lalu klik **Mulai Ujian**.
3. **Ruang Pengerjaan (`/siswa/ujian/{attempt}/kerjakan`):**
   - **Autosave & Offline-First:** Jawaban tersimpan otomatis ke server dan dicadangkan di penyimpanan lokal browser (`localStorage`), lalu disinkronkan ulang saat koneksi kembali stabil.
   - **Timer Server & Tambahan Waktu:** Sisa waktu mengikuti server; jika pengawas memberi tambahan waktu, timer peserta bertambah otomatis.
   - **Banner Pengumuman Pengawas:** Pengumuman yang disiarkan pengawas/guru akan muncul otomatis di bagian atas layar (diperiksa berkala setiap 45 detik).
   - **Navigasi Soal & Ragu-ragu:** Gunakan panel nomor soal untuk melompat antar soal dan tandai **Ragu-ragu** bila perlu ditinjau ulang.
   - **Submit Ujian:** Klik **Selesai / Kumpulkan Ujian** setelah semua soal terjawab.
4. **Riwayat Nilai & Kartu Mandiri:** Lihat hasil di `/siswa/riwayat-nilai` (ekspor PDF/Excel jika diaktifkan) dan cetak kartu peserta di `/siswa/cetak/kartu-peserta/print`.

---

# BAB 7: TROUBLESHOOTING & BANTUAN CEPAT (FAQ)

| Kendala | Penyebab Umum | Solusi Cepat |
| :--- | :--- | :--- |
| **Siswa gagal login ("Akun masih aktif di perangkat lain")** | Siswa belum logout di perangkat sebelumnya atau browser tertutup mendadak. | Admin/Pengawas melakukan **Reset Sesi** atau mengosongkan sesi aktif siswa. |
| **Siswa terkunci pelanggaran (`dilanggar`)** | Pindah tab, keluar fullscreen, atau menekan shortcut terlarang melebihi batas. | Pengawas/Guru/Admin klik **Izinkan Lanjut** (atau **Izinkan Semua Terkunci**) pada halaman Monitoring. |
| **Waktu ujian habis tapi siswa perlu perpanjangan** | Durasi awal sudah tercapai (`waktu_habis`). | Pengawas/Guru/Admin klik **`+ Waktu`** pada siswa terkait atau **`+ Waktu Semua`**; status `waktu_habis` otomatis kembali `berlangsung`. |
| **Koneksi internet ruang ujian terputus sebentar** | Wi-Fi/jaringan lokal tidak stabil. | Jawaban tetap tersimpan di `localStorage` perangkat dan otomatis di-sync saat koneksi pulih. |
| **Siswa tidak ikut ujian hilang dari urutan absen rekap** | Filter lama hanya menampilkan yang mengerjakan. | Versi terbaru **tetap menampilkan semua siswa kelas** dengan nilai `-` untuk yang belum ujian. |


---

## Pembaruan Terbaru: E-Voting OSIS (Pemilos) & Penyempurnaan CBTv3

### 1. Portal Mandiri E-Voting OSIS / Pemilos (`/evoting`)
- **Bilik Suara & Login Fokus (`/evoting`, `/evoting/bilik`, `/evoting/selesai`):** Mendukung mode login **NIS/NIP + Token Unik 6 karakter** (disamarkan dengan toggle intip), **Akun CBT (SSO)**, atau **Keduanya**, plus auto-fill via **Scan QR Code** pada Kartu Pemilih.
- **Kerahasiaan & Anti-Double Vote:** Kotak suara (`pemilos_votes`) terpisah tanpa `user_id`; partisipasi dikunci `UNIQUE(event_id, user_id)`. Mendukung opsi **Kotak Kosong / Abstain**.
- **Panel Panitia Bersidebar (`/evoting/panitia`):** Halaman terpisah untuk **Event Pemilihan** (+ Duplikat Multi-Jabatan), **Paslon / Kandidat** (foto otomatis WebP), **DPT & Token** (monitoring per kelas, Export Token & Belum Memilih `.xlsx`, reset token satuan/massal, reset uji coba khusus Admin), **Rekap & Arsip Hasil** (`/evoting/panitia/hasil` + tombol 1-klik **Buat Putaran Kedua** saat seri), dan **Tampilan Bilik** (`/evoting/panitia/tampilan`).
- **Quick Count Realtime (`/evoting/live`):** Murni menampilkan perolehan suara realtime (auto-refresh 5 detik) dan otomatis terkunci saat hasil belum dibuka.
- **Dokumen Resmi A4:** Kartu Pemilih 2 kolom (header light, QR Code offline, filter *Hanya Belum Memilih*), **Berita Acara**, **BAST Hasil E-Voting**, dan **SK Penetapan Pemenang** (deteksi suara seri otomatis).
- **Hak Akses:** Tersedia tugas tambahan `Panitia Pemilos` di `/admin/users` (Guru & Siswa OSIS/MPK) dan `/admin/guru-mapel` — shortcut otomatis tampil di sidebar Admin, Guru, dan Portal Kesiswaan.

### 2. Penyempurnaan CBTv3 Lainnya
- **Penomoran Surat Otomatis (ON/OFF + Romawi):** Tab **Nomor Surat** di `/admin/settings` untuk **SKL**, **Surat BK**, **BAST Pemilos**, dan **SK Pemilos**.
- **Arsip & Riwayat Cetak SKL:** Snapshot nilai & nomor surat, deteksi duplikat, edit nomor belakangan, dan cetak ulang konsisten.
- **Footer Web Global:** Pengaturan `footer_text` (mendukung `{TAHUN}` otomatis) dan `footer_badge` di `/admin/settings`.
- **Papan Piket Admin (`/admin/piket`) & Ruang Ujian (`/admin/ruang-ujian`):** Layout Admin khusus untuk Papan Piket, info lengkap ujian di plotting ruang, serta validasi **1 pengawas / guru = 1 ruang per sesi**.
- **Pantau Server (`/admin/server-monitor`), Filter Progres Monitoring, & Cetak Naskah Soal:** Dashboard kesehatan server + proteksi `APP_DEMO`, filter progres di Guru/Pengawas, serta perbaikan kunci jawaban & Lampiran Kunci 1 Halaman.
- **Portal Akademik:** Penyeragaman kolom **`NIS / NISN`**, jarak kartu `space-y-6`, dan accent bar KPI pada `perbandingan-kelas`, `progres-nilai`, `remedial`, `nilai-ijazah`, `rapor-karakter`, `rekap-matrix`, dan `rekap-semester`.

---

## Kontak Developer & Dukungan Teknis
- **Nama:** Willy Rahma Wijaya
- **Telepon / WhatsApp:** [+6289516516711](https://wa.me/6289516516711) / [+6285655845721](https://wa.me/6285655845721)
