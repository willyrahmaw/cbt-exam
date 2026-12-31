# BERITA ACARA SERAH TERIMA (BAST)
## Modul E-Voting OSIS (Pemilos) & Penyempurnaan Sistem CBTv3

**Nomor:** `___/BAST/CBT-PEMILOS/XII/2026`  
**Tanggal:** 28 Desember 2026  

---

### I. Para Pihak
Pada hari ini, **Senin, 28 Desember 2026**, telah dilaksanakan serah terima pengembangan modul **E-Voting OSIS (Pemilos)** beserta penyempurnaan sistem **CBTv3** antara:

1. **Pihak Pertama (Pengembang):**
   - Nama: ______________________________
   - Jabatan: Developer / Tim Teknis CBTv3

2. **Pihak Kedua (Penerima / Sekolah):**
   - Nama: ______________________________
   - Jabatan: ______________________________
   - Instansi: ______________________________

---

### II. Ruang Lingkup Fitur yang Diserahkan

#### A. Portal Mandiri E-Voting OSIS / Pemilos (`/evoting`)
| No | Fitur | Keterangan | Status |
|---|---|---|---|
| 1 | Portal Pemilih Fokus (ala *myVote*) | Halaman masuk `/evoting`, bilik suara `/evoting/bilik`, dan konfirmasi selesai `/evoting/selesai` bebas distraksi | Selesai |
| 2 | Mode Login Ganda (Per Event) | Mendukung **`NIS + Token Unik 6 Karakter`**, **`Akun CBT (SSO)`**, atau **`Keduanya`** | Selesai |
| 3 | Scan QR Code pada Kartu Pemilih | Kartu pemilih A4 dilengkapi QR Code SVG offline (`chillerlan/php-qrcode`) untuk pengisian otomatis NIS & Token | Selesai |
| 4 | Kerahasiaan Suara (*LUBERJURDIL*) | Tabel `pemilos_votes` **tanpa `user_id`**, terpisah dari `pemilos_voters` (`UNIQUE(event_id, user_id)`) | Selesai |
| 5 | Opsi Kotak Kosong / Abstain | Dapat diaktifkan/nonaktifkan per event (mendukung calon tunggal) | Selesai |
| 6 | Panel Panitia Bersidebar (`/evoting/panitia`) | Halaman terpisah untuk **Event Pemilihan**, **Paslon / Kandidat** (foto otomatis WebP), **DPT & Token**, serta **Rekap & Arsip Hasil** (`/evoting/panitia/hasil`) | Selesai |
| 7 | Multi-Jabatan / Pemilihan Terpisah | Fitur **Duplikat Event** untuk mempermudah pemilihan OSIS, MPK, Ketua Ekskul, atau angkatan secara terpisah | Selesai |
| 8 | Quick Count Realtime (`/evoting/live`) | Murni menampilkan grafik bar perolehan suara realtime (auto-refresh 5 detik), otomatis terkunci jika `tampilkan_hasil_live = false` | Selesai |
| 9 | Monitoring & Export Excel | Rekap partisipasi per kelas, export daftar **Token (.xlsx)**, **Belum Memilih (.xlsx)**, dan **Rekap Hasil (.xlsx)** | Selesai |
| 10 | Cetak Kartu Pemilih & Berita Acara | Cetak A4 siap potong + Berita Acara resmi memakai Kop Surat otomatis dari Pengaturan CBT | Selesai |
| 11 | Keamanan & Simulasi | Reset token satuan/massal + **Reset Suara Uji Coba** khusus Admin + pencatatan `AuditLog` | Selesai |
| 12 | Tugas Tambahan `Panitia Pemilos` | Tersedia di `/admin/users` (Guru & Siswa OSIS/MPK) dan `/admin/guru-mapel` — tetap hanya dapat memilih 1x | Selesai |

#### B. Penyempurnaan Sistem CBTv3 Terkait
| No | Fitur | Status |
|---|---|---|
| 1 | Penomoran Surat Otomatis **ON/OFF** + Format Bebas (Romawi) untuk SKL & Surat BK | Selesai |
| 2 | **Arsip & Riwayat Cetak SKL** (mode manual & otomatis, deteksi duplikat, cetak ulang snapshot) | Selesai |
| 3 | Route & Menu **Papan Piket Harian** khusus Admin (`/admin/piket`) | Selesai |
| 4 | Perbaikan halaman **Ruang Ujian & Penugasan Pengawas** + validasi **1 guru/pengawas = 1 ruang per sesi** | Selesai |
| 5 | Filter progres monitoring pengerjaan siswa di Guru & Pengawas | Selesai |
| 6 | Pantau Server Admin (`/admin/server-monitor`) dengan proteksi `APP_DEMO` | Selesai |
| 7 | Perbaikan tampil kunci jawaban & Lampiran Kunci 1 Halaman pada Cetak Naskah Soal | Selesai |

---

### III. Daftar Rute Utama Modul E-Voting OSIS
- `/evoting` — Login pemilih (`NIS + Token` / `SSO`)
- `/evoting/bilik` — Bilik suara digital
- `/evoting/selesai` — Konfirmasi selesai (rahasia)
- `/evoting/live` — Perolehan suara realtime (layar proyektor)
- `/evoting/panitia` — Manajemen Event Pemilihan (+ Duplikat Event)
- `/evoting/panitia/paslon` — Manajemen Paslon / Kandidat
- `/evoting/panitia/dpt` — DPT, Token Unik, Partisipasi per Kelas, Export Excel
- `/evoting/panitia/hasil` — Rekap & Arsip Hasil Pemilihan (+ Export Excel)
- `/evoting/panitia/{event}/kartu-pemilih` — Cetak Kartu Pemilih + QR Code (A4)
- `/evoting/panitia/{event}/berita-acara` — Cetak Berita Acara Resmi (A4)

---

### IV. Verifikasi Teknis
- **Migrasi Database:**
  - `2026_12_28_012548_create_pemilos_tables` — **DONE**
  - `2026_12_28_015337_add_abstain_support_to_pemilos_tables` — **DONE**
- **Automated Testing:** `tests/Feature/PemilosEvotingTest.php` — **4 passed, 29 assertions** (validasi token sekali pakai, tidak ada kolom `user_id` di kotak suara, blokir double vote SSO, penguncian `/evoting/live`, dan validasi abstain).
- **Code Quality:** `vendor/bin/pint --dirty --format agent` — **passed**.

---

### V. Pernyataan Serah Terima
Pihak Kedua menyatakan telah menerima, memeriksa, dan menyetujui bahwa seluruh fitur pada ruang lingkup di atas telah berfungsi dengan baik dan siap digunakan.

| Pihak Pertama (Pengembang) | Pihak Kedua (Perwakilan Sekolah) |
|---|---|
| <br><br><br>___________________________<br>Nama & Tanda Tangan | <br><br><br>___________________________<br>Nama & Tanda Tangan |
