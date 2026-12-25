Kamu adalah Senior Full-Stack Architect (Go + React + MySQL). Tugasmu adalah melakukan rewrite penuh aplikasi **CBT Sekolah & Portal Akademik (`cbtv3`)** dari Laravel + Livewire ke **Backend Go (`backend/`) + Frontend React SPA (`frontend/`)** dengan **paritas UX, struktur menu, sistem CRUD modal, alur kerja, dan aturan bisnis 100% sama dengan versi Laravel aslinya**.

---

### 1. Stack & Arsitektur Target
- **Backend:** Go 1.24+, `go-chi/chi/v5`, `jmoiron/sqlx`, MySQL 8.0 / 9.x (atau MariaDB 10.6+), JWT auth (`effective_roles` claim), bcrypt, Redis opsional (`REDIS_ENABLED=false` harus tetap jalan normal), SSE untuk monitoring ujian real-time.
- **Frontend:** React 19 + TypeScript + Vite + Tailwind CSS v4 + TanStack Query + Zustand + Lucide Icons + KaTeX (`math-content`) + SweetAlert2 (`swalConfirm`, `swalAlert`, `swalToast`).
- **Single-Binary Ready:** Backend Go melayani `/api/v1/*`, `/images/*`, `/storage/*`, `/docs/*`, dan build statis `../frontend/dist` sebagai SPA fallback.
- **Catatan Kompatibilitas SQL:** Jangan gunakan `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` karena target bisa MySQL 9.x. Gunakan DDL standar `CREATE TABLE IF NOT EXISTS`.

---

### 2. Design System & UX Wajib (Identik dengan Laravel `cbtv3`)
1. **App Shell (`h-dvh overflow-hidden`):**
   - Sidebar & area konten utama **scroll terpisah** (`overflow-y-auto`), bukan seluruh halaman.
   - **Sidebar Desktop:** lebar `w-[268px]`, dapat **diciutkan** menjadi icon-only rail `w-[84px]` lewat tombol toggle di navbar.
   - **Mode Sidebar (UI Customizer):**
     - `floating`: `rounded-3xl my-3 ml-3 border` dengan `backdrop-blur-xl bg-white/95 dark:bg-slate-900/95`.
     - `docked`: menempel penuh dengan `border-r`.
   - **Header Sidebar (`h-[70px]`):** Logo sekolah atau badge gradien `rounded-2xl` + **Nama Sekolah** + subtitle **`Tahun Ajaran 2026/2027`**.
   - **Sidebar Item Style:** Setiap item punya wrapper ikon `w-8 h-8 rounded-lg` di sebelah kiri label; state aktif berlatar warna utama dengan ikon `bg-white/20 text-white`; state hover bergeser halus (`hover:translate-x-0.5`).
   - **Warna Aksen Per Role:** Admin = `primary/blue-indigo`, Guru = `accent/teal`, Siswa = `success/emerald`, Pengawas = `amber`.
   - **Mobile Drawer:** Backdrop gelap `bg-slate-950/60`, lebar `w-[272px]`, `rounded-r-3xl`, scroll independen.
   - **Navbar (`h-[64px]`):** Tombol menu mobile, tombol collapse sidebar desktop, pill badge `Portal {ROLE}`, toggle dark/light mode, tombol `Customizer` (drawer pengaturan radius, mode floating/docked, background canvas grid/edukasi/polos).
   - **Footer Sidebar:** Kartu ringkas profil pengguna (avatar inisial, nama, role/portal) + tombol logout.

2. **Kartu Statistik KPI (`StatCard` Vibe AdminLTE Modern):**
   - **Jangan polos.** Setiap kartu KPI memiliki:
     - Aksen garis gradien tipis di atas (`h-1 w-full bg-gradient-to-r ...`).
     - Ambient glow orb halus di sudut kanan atas.
     - **Ghost watermark icon** besar di sudut kanan bawah (`opacity-[0.07] -rotate-12`, membesar saat hover).
     - Icon badge bergradasi (`w-11 h-11 rounded-2xl shadow-md`) di kanan atas.
     - Angka besar `font-black tabular-nums` dan label uppercase `text-[11px] font-bold tracking-[0.08em]`.
     - Footer strip `Lihat detail →` menuju halaman terkait.

3. **Tabel & DataTables-Style Toolbar (Wajib di Semua Tabel Utama):**
   - Buat komponen reusable `<DataTableToolbar />` dan `<DataTablePagination />` untuk **semua tabel utama**:
     - Dropdown `Tampilkan 10 | 15 | 25 | 50 | 100 data`.
     - Input pencarian `?q=` + tombol Reset.
     - Info `Menampilkan X–Y dari Z data`.
     - Pagination server-side (atau client-side terstandar).
   - Styling tabel: header tegas (`bg-slate-100 dark:bg-slate-800`, `border-b-2`), baris belang (*striped*), garis kolom tipis, highlight hover teal lembut.

4. **Konfirmasi & Notifikasi:**
   - **Semua** aksi hapus, reset password, kunci/buka kunci nilai, eskalasi BK, ubah Koordinator Utama / MGMP / Tugas Tambahan wajib memakai **SweetAlert2 (`swalConfirm`)**, **bukan** `window.confirm` bawaan browser.

5. **Error Pages Full-Screen Editorial:**
   - Buat halaman `403`, `404`, dan `500` full-screen editorial (light & dark mode, tanpa grid/glow neon ala AI) memakai aset WebP `/images/error-lock.webp` (`401/403`), `/images/error-desk.webp` (`404`), `/images/error-clock.webp` (`419/429`), `/images/error-maintenance.webp` (`500/503`).

---

### 3. Standar Sistem CRUD (Wajib Berbasis Modal, Bukan Form Inline)
- **Dilarang** menaruh form input tambah/edit langsung di atas tabel atau menyatu di halaman utama.
- **Struktur Halaman Daftar (List Page) yang Bersih:**
  1. **Header Card:** Judul halaman + subtitle singkat di kiri, tombol aksi utama **`+ Tambah [Nama Data]`** (plus tombol sekunder seperti *Import CSV* / *Export CSV* / *Template*) di kanan.
  2. **Toolbar & Filter:** `<DataTableToolbar />` (`Tampilkan 10|15|25|50|100 data`, pencarian `?q=`, filter dropdown kontekstual, tombol Reset).
  3. **Tabel Data:** Kolom jelas, badge status rapi, kolom **Aksi** di kanan (ikon Edit, Hapus, Detail/Cetak/Eskalasi).
  4. **Footer Tabel:** Info `Menampilkan X–Y dari Z data` + pagination.
- **Perilaku Modal Tambah / Edit:**
  - Dibuka saat klik **`+ Tambah ...`** atau tombol **Edit** pada baris tabel (satu modal reusable untuk Create & Edit).
  - Backdrop `fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4`.
  - Kontainer modal `w-full max-w-lg` (atau `max-w-2xl` untuk form lebar) dengan **`max-h-[90vh] flex flex-col`** sehingga **header modal & tombol footer (`Batal` / `Simpan`) tetap terlihat** saat isi form di-scroll.
  - Dapat ditutup dengan tombol `X`, klik `Batal`, klik area backdrop, atau tombol `Esc`.
  - Tampilkan error validasi inline di dalam modal (`422`), jangan langsung menutup modal jika gagal.
  - Disable tombol `Simpan` + tampilkan state *`Menyimpan...`* saat request berjalan.
- **Feedback Setelah Aksi:**
  - Setelah simpan berhasil: tutup modal otomatis, refresh data tabel (`invalidateQueries`), dan tampilkan **`swalToast('success', ...)`**.
  - Untuk **Hapus**, **Reset Password**, **Kunci/Buka Kunci Nilai**, **Eskalasi BK**, dan ubah **Tugas Tambahan / Koordinator**: wajib pakai **`swalConfirm`** (bukan `window.confirm`).
- **Pengecualian:** Form panjang khusus (seperti **Editor Soal 13 Tipe** dan **Editor Ujian**) tetap memakai halaman penuh (`/create` dan `/:id/edit`).

---

### 4. Struktur Kategori & Menu Sidebar Persis Laravel

#### A. Admin (`admin.blade.php`)
- **Menu Utama:** `Dashboard`
- **Master Data:** `Data Pengguna`, `Data Kelas`, `Kenaikan Kelas`, `Mata Pelajaran`, `Modul Muatan Lokal`, `Penugasan Guru`
- **Monitoring & Laporan:** `Jadwal Ujian Bersama`, `Monitoring Ujian`, `Ruang & Pengawas`, `Statistik & Rekap`, `Cetak Kartu Ujian`
- **Nilai & Akademik:** `Nilai Murni`, `Leger Rapor`, `Rapor Sem 1-5 / 1-6`, `Remedial (KKTP)`, `Perbandingan Kelas`, `Progres Input Nilai`, `Kunci & Log Nilai`, `Nilai Ijazah & SKL`, `Piagam Ranking`, `Rapor Karakter`, `Kriteria Rapor Karakter`, `Rekap Absen Harian`, `Catatan BK`, `Surat BK`, `Catatan Restitusi`, `Kolaborasi Ortu`, `Anak Berprestasi`, `Bank Wacana`, `Supervisi Pengawas`
- **Pengaturan:** `Hari Libur & Kalender`, `Jadwal Piket Guru`, `Tahun Pelajaran (TP)`, `Hak Akses Role`, `Audit Logs`, `Pengaturan CBT`, `Profil Saya`, `Panduan Pengguna`

#### B. Guru (`guru.blade.php`)
- **Menu Utama:** `Dashboard`
- **Bank Soal:** `Kategori & Bank Soal`, `Buat Soal Baru`
- **Ujian & Penilaian:** `Jadwal & Token Ujian`, `Koreksi Essay`, `Rekap Nilai Siswa`, `Analisis Soal 0 & 1`, `Buku Nilai & e-Rapor`, `Cetak Kartu Siswa`
- **Presensi & Agenda:** `Daftar Hadir Siswa` (Absensi Sesi), `Agenda Harian`, `Rekap Absen Harian`, `Catatan Restitusi` (Buku Poin), `Bimbingan Konseling` (BK), `Surat BK`, `Kolaborasi Ortu`
- **Tugas Tambahan (dinamis sesuai flag user):** `Portal Kepala Sekolah`, `Portal Waka Akademik`, `Portal Waka Kesiswaan`, `Sekretaris Akademik`, `Portal Wali Kelas`
- **Akun & Bantuan:** `Profil Saya`, `Panduan Pengguna`

#### C. Siswa (`siswa.blade.php`)
- **Menu Utama:** `Dashboard`
- **Ujian & Tes:** `Ujian Tersedia`, `Riwayat & Hasil`, `Riwayat Nilai & Transkrip`, `Cetak Kartu Peserta`
- **Informasi:** `Tata Tertib Ujian`, `Buku Panduan`

#### D. Pengawas Ruang (`pengawas.blade.php`)
- **Pengawasan Ujian:** `Ruang & Jadwal Ujian` (Monitoring live, unlock pelanggaran, reset token, broadcast)
- **Administrasi Ruang:** `Cetak Kartu Siswa`, `Buku Panduan`

#### E. Portal Orang Tua (`/parent`)
- Login menggunakan **NISN / No. Induk / No. Peserta** + **PIN (`parent_access_code`, fallback ke NIS)**.
- Menampilkan ringkasan kehadiran (`H/S/I/A`), **Prestasi & Poin Apresiasi** (`tampil_di_ortu = 1`), dan **Peringkat Kelas** opsional (hanya tampil jika setting `show_parent_rank = true`).

> **Aturan Menu:** Pisahkan setiap modul menjadi menu tersendiri (jangan digabung dalam satu menu generik seperti *"Modul Tambahan"*). Jika memakai halaman bertab, arahkan langsung via `?tab=` dan highlight active state sesuai pathname + query string.

---

### 5. Skema Database (42 Tabel Domain)
Pastikan migrasi SQL mendukung seluruh tabel domain berikut (kecuali 8 tabel plumbing Laravel: `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions`):
- **Core CBT:** `kelas` (+`wali_kelas_id`), `users` (+`nis`, `parent_access_code`, `jenis_kelamin ENUM('L','P')`, `agama`, dan flag tugas tambahan), `mata_pelajaran` (+`agama`), `guru_mapel`, `kategori_soal`, `wacana`, `soal` (+`is_dynamic`, `param_config`), `soal_opsi`, `ruang_ujian`, `ujian`, `ujian_kelas`, `ujian_ruang`, `ujian_ruang_siswa`, `ujian_siswa`, `ujian_soal`, `ujian_pengumuman`, `exam_attempts`, `exam_answers` (+`rendered_params`, `expected_answer`), `exam_activity_logs`, `cbt_settings`.
- **Akademik & Audit:** `gradebooks` (+`is_locked`, `locked_at`, `locked_by`, `lock_note`, `was_reopened`), `gradebook_entries`, `grade_audit_logs`, `ijazah_entries`, `exam_character_reports`, `audit_logs`, `role_permissions`.
- **Karakter, Presensi & Operasional:** `tahun_pelajarans`, `hari_libur`, `jadwal_piket`, `absensi_piket_harian`, `absensi_piket_detail` *(singular!)*, `absensi_sesi`, `absensi_detail`, `agenda_harian`, `master_poin_siswa`, `catatan_poin_siswa`, `catatan_bk` *(singular!)*, `surat_bk`, `kolaborasi_ortu`, `prestasi_siswas`, `supervision_notes`.

---

### 6. Aturan Bisnis Kritis (Wajib Dipertahankan)
1. **13 Varian Tipe Soal:** `pilihan_ganda`, `pilihan_ganda_kompleks`, `benar_salah`, `matrik_benar_salah`, `isian_singkat`, `isian_angka`, `penjodohan`, `penjodohan_banyak`, `mengurutkan`, `pg_kategori`, `klasifikasi`, `essay`, ditambah mode dinamis (`is_dynamic = 1` + `param_config` JSON).
2. **Jenis Kelamin & Filter Ujian Mapel Agama:**
   - `users` memiliki `jenis_kelamin` (`L`/`P`) dan `agama` (`Islam`, `Kristen`, `Katolik`, `Hindu`, `Buddha`, `Konghucu`).
   - `mata_pelajaran` memiliki `agama` opsional (`NULL`/kosong = umum untuk semua siswa).
   - Pada daftar ujian siswa **dan** endpoint mulai ujian (`start`), wajib terapkan filter:
     `(m.agama IS NULL OR m.agama = '' OR LOWER(TRIM(m.agama)) = LOWER(TRIM(COALESCE(s.agama, ''))))`.
3. **Multi-Role Tugas Tambahan Guru:**
   - Flag di `users`: `is_kepala_sekolah`, `is_waka_akademik`, `is_waka_kesiswaan`, `is_bk`, `is_sekretaris_akademik`, `is_anggota_kesiswaan`, `can_access_all_mapel` (Koordinator Utama), `can_manage_central_exam` (Koordinator MGMP).
   - **Jangan** tampilkan *Waka Sarpras* & *Waka Humas* di UI karena modulnya belum ada.
   - Label UI gunakan **"Tugas Tambahan"** (bukan *"Jabatan Struktural"*).
   - Setiap penetapan/pencabutan tugas tambahan wajib dicatat ke `audit_logs` (`duty.tugas_tambahan_assigned` / `duty.tugas_tambahan_revoked`).
   - Sediakan filter `?duty=` di **Data Pengguna** & **Penugasan Guru** serta UI toggle 2 mode (di `/admin/users` & `/admin/guru-mapel`).
4. **Penguncian Nilai & Log Perubahan (Grade Audit):**
   - Hanya `admin` dan `waka_akademik` yang boleh mengunci/membuka kunci buku nilai (`gradebooks`).
   - Jika `is_locked = 1`, endpoint simpan nilai guru **wajib** mengembalikan **HTTP `423 Locked`**.
   - Jika `was_reopened = 1`, simpan nilai **wajib** menyertakan `reason` (jika kosong kembalikan **HTTP `422`**).
   - Setiap perubahan nilai lama → nilai baru otomatis dicatat di `grade_audit_logs`, dan guru dapat melihat tombol **Riwayat Revisi (N)** (read-only) di halaman **Buku Nilai**.
5. **Perhitungan Leger, Ranking, & SKL:**
   - Rata-rata NR Semester 1–5 / 1–6 wajib **2 desimal tanpa pembulatan** (`Truncate2Decimals`).
   - Ranking memakai **Dense Ranking** (nilai seri mendapat peringkat sama).
   - **SKL hanya boleh diakses** oleh `admin`, `waka_akademik`, dan `sekretaris_akademik` (`403` untuk `wali_kelas` / `guru` biasa).
   - Export **CSV** wajib memakai **UTF-8 BOM** (`\xEF\xBB\xBF`) agar rapi saat dibuka di Excel.
6. **Cetak Dokumen & Tanda Tangan:**
   - Pisahkan pengaturan `school_tempat_ttd` (mis. `Wonosari`) dari `school_kabupaten` (mis. `Gunungkidul`) dengan fallback ke `school_kabupaten` jika kosong.
   - Pastikan **tidak ada double Kop Surat** pada halaman cetak portal.

---

### 7. Cara Kerja & Verifikasi
- Kerjakan bertahap per modul (Auth & Shell → Master Data & Multi-Role → Bank Soal & Exam Room → Koreksi, Monitoring SSE, Rekap → Akademik, Kunci Nilai, Leger/SKL/Piagam → Karakter, BK, Presensi, Ortu).
- Setiap selesai satu batch, **wajib jalankan dan laporkan:**
  - `go build ./... && go test ./...`
  - `npm run build` (`tsc -b && vite build`)
- Catat progres setiap batch di `docs/REWRITE_GO_REACT_ARCHITECTURE.md`.
- Gunakan bahasa Indonesia yang ringkas dan jelas pada seluruh label UI, pesan validasi, dan alert.
