import puppeteer from 'puppeteer';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');
const docsDir = path.resolve(projectRoot, 'docs');

function findBrowserExecutable() {
    const candidates = [
        process.env.PUPPETEER_EXECUTABLE_PATH,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    ].filter(Boolean);

    for (const p of candidates) {
        if (fs.existsSync(p)) return p;
    }
    return undefined;
}

// Ubah path gambar menjadi data URI base64 agar PDF 100% mandiri dan tidak bermasalah dengan file://
function imageToBase64(relPath) {
    const fullPath = path.resolve(docsDir, relPath);
    if (!fs.existsSync(fullPath)) return '';
    const ext = path.extname(fullPath).replace('.', '');
    const mime = ext === 'png' ? 'image/png' : (ext === 'jpg' || ext === 'jpeg' ? 'image/jpeg' : 'image/webp');
    const data = fs.readFileSync(fullPath).toString('base64');
    return `data:${mime};base64,${data}`;
}

const COMMON_CSS = `
    @page {
        size: A4;
        margin: 16mm 14mm 16mm 14mm;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        color: #1e293b;
        background: #ffffff;
        font-size: 11pt;
        line-height: 1.55;
    }

    /* Cover Page */
    .cover-page {
        page-break-after: always;
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 40px 20px 20px 20px;
    }
    .cover-top {
        display: flex;
        align-items: center;
        gap: 16px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 20px;
    }
    .cover-logo {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        color: #ffffff;
        font-weight: 900;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        letter-spacing: 1px;
    }
    .cover-instansi h2 {
        font-size: 14pt;
        font-weight: 800;
        color: #0f172a;
    }
    .cover-instansi p {
        font-size: 9.5pt;
        color: #64748b;
    }

    .cover-center {
        margin: auto 0;
        text-align: center;
    }
    .cover-badge {
        display: inline-block;
        font-size: 11pt;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 6px 18px;
        border-radius: 30px;
        margin-bottom: 16px;
    }
    .cover-title {
        font-size: 26pt;
        font-weight: 900;
        color: #0f172a;
        line-height: 1.25;
        margin-bottom: 12px;
    }
    .cover-subtitle {
        font-size: 13pt;
        color: #475569;
        max-width: 600px;
        margin: 0 auto;
    }

    .cover-footer {
        border-top: 1px solid #e2e8f0;
        padding-top: 16px;
        display: flex;
        justify-content: space-between;
        font-size: 9pt;
        color: #64748b;
    }

    /* Content Layout */
    .chapter {
        margin-top: 24px;
        page-break-inside: avoid;
    }
    .chapter-title {
        font-size: 16pt;
        font-weight: 800;
        color: #0f172a;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 6px;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .chapter-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        color: #ffffff;
        font-size: 11pt;
        font-weight: 900;
    }

    .section-block {
        margin-bottom: 20px;
        page-break-inside: avoid;
    }
    .section-title {
        font-size: 12.5pt;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .section-route {
        font-family: monospace;
        font-size: 8.5pt;
        background: #f1f5f9;
        padding: 2px 8px;
        border-radius: 4px;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .section-desc {
        font-size: 10pt;
        color: #334155;
        margin-bottom: 10px;
        text-align: justify;
    }

    /* Screenshot Card */
    .figure-box {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        margin: 10px 0 14px 0;
        page-break-inside: avoid;
        background: #f8fafc;
    }
    .figure-box img {
        width: 100%;
        display: block;
        max-height: 270px;
        object-fit: contain;
        background: #090d16;
    }
    .figure-caption {
        font-size: 8.5pt;
        color: #64748b;
        padding: 6px 12px;
        background: #f1f5f9;
        border-top: 1px solid #e2e8f0;
        font-weight: 600;
        text-align: center;
    }

    /* Steps */
    .step-list {
        padding-left: 20px;
        font-size: 10pt;
        color: #334155;
        margin-bottom: 12px;
    }
    .step-list li {
        margin-bottom: 6px;
    }

    /* Callouts */
    .callout {
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 9.5pt;
        margin: 10px 0;
        border-left: 4px solid;
        page-break-inside: avoid;
    }
    .callout-info { background: #eff6ff; border-color: #2563eb; color: #1e40af; }
    .callout-warning { background: #fffbeb; border-color: #d97706; color: #92400e; }
    .callout-danger { background: #fef2f2; border-color: #dc2626; color: #991b1b; }
    .callout-success { background: #ecfdf5; border-color: #059669; color: #065f46; }

    /* Tables */
    table.data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9pt;
        margin: 10px 0;
        page-break-inside: avoid;
    }
    table.data-table th, table.data-table td {
        border: 1px solid #cbd5e1;
        padding: 7px 10px;
        text-align: left;
    }
    table.data-table th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 700;
    }
    table.data-table tr:nth-child(even) {
        background: #f8fafc;
    }
`;

// 1. DATA PANDUAN ADMINISTRATOR
function getAdminHtml() {
    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Panduan Administrator - CBT Terpadu</title>
    <style>
        ${COMMON_CSS}
        .theme-color { color: #991b1b; }
        .theme-bg { background-color: #991b1b; }
        .cover-logo { background-color: #991b1b; }
        .cover-badge { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .chapter-number { background-color: #991b1b; }
    </style>
</head>
<body>
    <!-- Cover -->
    <div class="cover-page">
        <div class="cover-top">
            <div class="cover-logo">CBT</div>
            <div class="cover-instansi">
                <h2>SMA NEGERI 1 CBT UNGGULAN</h2>
                <p>Sistem Ujian Sekolah Berbasis Komputer & Sains Interaktif Terpadu</p>
            </div>
        </div>

        <div class="cover-center">
            <span class="cover-badge">MODUL KHUSUS ADMINISTRATOR</span>
            <h1 class="cover-title">BUKU PANDUAN OPERASIONAL ADMINISTRATOR</h1>
            <p class="cover-subtitle">Petunjuk Teknis Pengelolaan Master Data Pengguna, Rombongan Belajar, Penugasan Guru, Monitoring Pusat, dan Pengaturan Sistem CBT</p>
        </div>

        <div class="cover-footer">
            <span>Versi Aplikasi: 2.0 (Laravel 13 + Livewire)</span>
            <span>Dokumentasi Resmi Sekolah &copy; 2026</span>
        </div>
    </div>

    <!-- Bab 1 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">1</span>
            <span>Akses Masuk & Dashboard Eksekutif</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>1.1 Autentikasi Masuk Administrator</span>
                <span class="section-route">/login</span>
            </div>
            <p class="section-desc">Administrator dapat masuk ke portal CBT menggunakan alamat email resmi atau nomor induk staf administrasi yang telah terdaftar.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guest/01_login_page.png')}" alt="Halaman Login">
                <div class="figure-caption">Gambar 1.1: Halaman Masuk CBT (Login 2 Sisi dengan Proteksi Rate-Limiting)</div>
            </div>
            <ol class="step-list">
                <li>Buka peramban dan kunjungi alamat URL sistem CBT: <code>http://[server-cbt]/login</code>.</li>
                <li>Masukkan email (contoh: <code>admin@cbt.com</code>) atau nomor induk administrator.</li>
                <li>Ketikkan kata sandi Anda (kata sandi bawaan seeder: <code>password</code>).</li>
                <li>Klik tombol <strong>Masuk ke CBT</strong>. Anda akan diarahkan ke Dashboard Administrator.</li>
            </ol>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>1.2 Dashboard Statistik Administrator</span>
                <span class="section-route">/admin/dashboard</span>
            </div>
            <p class="section-desc">Pusat ringkasan eksekutif yang menyajikan data real-time: total siswa aktif, guru pengampu, kelas rombel, mapel, sesi ujian aktif, serta grafik kelulusan KKM.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/01_admin_dashboard.png')}" alt="Dashboard Admin">
                <div class="figure-caption">Gambar 1.2: Tampilan Dashboard Eksekutif Administrator</div>
            </div>
        </div>
    </div>

    <!-- Bab 2 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">2</span>
            <span>Manajemen Pengguna & Reset Password 1-Klik</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>2.1 Kelola Akun & Reset Password 1-Klik</span>
                <span class="section-route">/admin/users</span>
            </div>
            <p class="section-desc">Mengelola seluruh data akun pengguna (Admin, Guru, Siswa). Dilengkapi fitur pencarian cepat, filter kelas, tombol aktivasi akun, dan tombol Reset Password Darurat 1-Klik.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/02_admin_kelola_pengguna.png')}" alt="Kelola Pengguna">
                <div class="figure-caption">Gambar 2.1: Tabel Manajemen Pengguna & Tombol Reset Password 1-Klik</div>
            </div>
            <div class="callout callout-success">
                <strong>⚡ Fitur Reset Password 1-Klik:</strong> Jika siswa atau guru lupa kata sandi saat ujian berlangsung, klik ikon gembok kuning pada baris nama yang bersangkutan. Kata sandi akan otomatis direset ke password default sistem (<code>password123</code> atau sesuai pengaturan) seketika tanpa perlu formulir panjang.
            </div>
        </div>
    </div>

    <!-- Bab 3 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">3</span>
            <span>Master Data Akademik (Kelas, Mapel, Guru Mapel)</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.1 Data Kelas & Rombongan Belajar</span>
                <span class="section-route">/admin/kelas</span>
            </div>
            <p class="section-desc">Menetapkan nama kelas, jenjang tingkat (10, 11, 12), serta jurusan peminatan (MIPA/IPS/Bahasa).</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/03_admin_data_kelas.png')}" alt="Data Kelas">
                <div class="figure-caption">Gambar 3.1: Manajemen Data Kelas dan Rombongan Belajar</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.2 Manajemen Mata Pelajaran & Standar KKM</span>
                <span class="section-route">/admin/mapel</span>
            </div>
            <p class="section-desc">Mendaftarkan mata pelajaran resmi sekolah beserta kode unik dan standar Kriteria Ketuntasan Minimal (KKM).</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/04_admin_mata_pelajaran.png')}" alt="Mata Pelajaran">
                <div class="figure-caption">Gambar 3.2: Daftar Mata Pelajaran dan Nilai KKM</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.3 Penugasan Guru Mata Pelajaran</span>
                <span class="section-route">/admin/guru-mapel</span>
            </div>
            <p class="section-desc">Menghubungkan guru pengampu dengan mata pelajaran dan kelas binaan dengan validasi anti-duplikasi penugasan.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/05_admin_penugasan_guru.png')}" alt="Penugasan Guru">
                <div class="figure-caption">Gambar 3.3: Penetapan Penugasan Guru Mata Pelajaran per Kelas</div>
            </div>
        </div>
    </div>

    <!-- Bab 4 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">4</span>
            <span>Monitoring Ujian & Rekapitulasi Nilai Sekolah</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>4.1 Monitoring Ujian Pusat Sekolah</span>
                <span class="section-route">/admin/monitoring</span>
            </div>
            <p class="section-desc">Memantau seluruh sesi ujian yang berlangsung di seluruh tingkatan kelas secara terpusat, memantau token aktif, dan memeriksa status pelanggaran siswa.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/06_admin_monitoring_ujian.png')}" alt="Monitoring Ujian">
                <div class="figure-caption">Gambar 4.1: Dashboard Monitoring Ujian Pusat Sekolah</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>4.2 Rekapitulasi Nilai & Ranking Sekolah</span>
                <span class="section-route">/admin/rekap</span>
            </div>
            <p class="section-desc">Tabel rekapitulasi nilai komprehensif lintas kelas dengan ekspor lembar kerja Excel (.xlsx) dan dokumen cetak PDF.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/07_admin_rekapitulasi_nilai.png')}" alt="Rekap Nilai">
                <div class="figure-caption">Gambar 4.2: Rekapitulasi Nilai Siswa dan Ekspor Laporan</div>
            </div>
        </div>
    </div>

    <!-- Bab 5 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">5</span>
            <span>Administrasi Akhir Tahun & Pengaturan CBT</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>5.1 Alat Kenaikan Kelas Siswa Massal</span>
                <span class="section-route">/admin/naik-kelas</span>
            </div>
            <p class="section-desc">Memindahkan seluruh siswa dari kelas asal ke kelas tujuan baru pada pergantian tahun ajaran hanya dalam satu kali proses.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/08_admin_kenaikan_kelas.png')}" alt="Kenaikan Kelas">
                <div class="figure-caption">Gambar 5.1: Formulir Pemindahan dan Kenaikan Kelas Siswa</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>5.2 Cetak Kartu Peserta Ujian Massal</span>
                <span class="section-route">/admin/cetak/kartu-peserta</span>
            </div>
            <p class="section-desc">Mencetak kartu peserta ujian berukuran standar (3 kartu per lembar A4) lengkap dengan foto, NISN, dan kredensial login.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/09_admin_cetak_kartu_peserta.png')}" alt="Cetak Kartu">
                <div class="figure-caption">Gambar 5.2: Tata Letak Kartu Peserta Ujian Siap Cetak</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>5.3 Pengaturan Identitas & Zona Waktu CBT</span>
                <span class="section-route">/admin/settings</span>
            </div>
            <p class="section-desc">Konfigurasi nama sekolah, tahun ajaran aktif, nama kepala sekolah, batas toleransi anti-cheat, serta sinkronisasi zona waktu resmi Indonesia (WIB, WITA, WIT).</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/admin/10_admin_pengaturan_sistem.png')}" alt="Pengaturan CBT">
                <div class="figure-caption">Gambar 5.3: Halaman Pengaturan Identitas dan Parameter Sistem CBT</div>
            </div>
        </div>
    </div>
</body>
</html>`;
}

// 2. DATA PANDUAN GURU
function getGuruHtml() {
    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Panduan Guru - CBT Terpadu</title>
    <style>
        ${COMMON_CSS}
        .theme-color { color: #1e40af; }
        .theme-bg { background-color: #1e40af; }
        .cover-logo { background-color: #1e40af; }
        .cover-badge { background-color: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
        .chapter-number { background-color: #1e40af; }
    </style>
</head>
<body>
    <!-- Cover -->
    <div class="cover-page">
        <div class="cover-top">
            <div class="cover-logo">CBT</div>
            <div class="cover-instansi">
                <h2>SMA NEGERI 1 CBT UNGGULAN</h2>
                <p>Sistem Ujian Sekolah Berbasis Komputer & Sains Interaktif Terpadu</p>
            </div>
        </div>

        <div class="cover-center">
            <span class="cover-badge">MODUL KHUSUS GURU MATA PELAJARAN</span>
            <h1 class="cover-title">BUKU PANDUAN OPERASIONAL GURU PENGAMPU</h1>
            <p class="cover-subtitle">Petunjuk Teknis Pembuatan Bank Soal KaTeX Sains, Penjadwalan Ujian, Monitoring Token Real-Time, Koreksi Essay Terintegrasi Log Anti-Cheat, dan Ekspor Nilai</p>
        </div>

        <div class="cover-footer">
            <span>Versi Aplikasi: 2.0 (Laravel 13 + Livewire)</span>
            <span>Dokumentasi Resmi Sekolah &copy; 2026</span>
        </div>
    </div>

    <!-- Bab 1 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">1</span>
            <span>Dashboard & Bank Soal KaTeX Sains</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>1.1 Dashboard Guru Pengampu</span>
                <span class="section-route">/guru/dashboard</span>
            </div>
            <p class="section-desc">Menampilkan ringkasan bank soal yang dimiliki, jadwal ujian yang sedang aktif, dan indikator jumlah jawaban essay siswa yang masih perlu dinilai.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/01_guru_dashboard.png')}" alt="Dashboard Guru">
                <div class="figure-caption">Gambar 1.1: Tampilan Dashboard Guru Pengampu</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>1.2 Bank Soal & Formula Ilmiah</span>
                <span class="section-route">/guru/soal</span>
            </div>
            <p class="section-desc">Repositori soal guru. Mendukung 5 tipe butir soal, pembobotan poin mandiri, upload ilustrasi/diagram, serta ekspor/impor file Excel tanpa merusak rumus LaTeX.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/02_guru_bank_soal.png')}" alt="Bank Soal Guru">
                <div class="figure-caption">Gambar 1.2: Repositori Bank Soal dan Manajemen Paket Soal</div>
            </div>
            <div class="callout callout-info">
                <strong>📐 Format Penulisan Rumus Sains:</strong><br>
                • <strong>Matematika / Fisika:</strong> Apit dengan tanda dollar <code>$...$</code>, contoh: <code>$f(x) = ax^2 + bx + c$</code> atau <code>$\\int_0^\\pi \\sin(x)dx$</code><br>
                • <strong>Kimia (mhchem):</strong> Gunakan <code>$\\ce{...}$</code>, contoh: <code>$\\ce{2H2 + O2 -> 2H2O}$</code> atau <code>$\\ce{CaCO3 + 2HCl -> CaCl2 + H2O + CO2 ^}$</code>
            </div>
        </div>
    </div>

    <!-- Bab 2 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">2</span>
            <span>Editor 5 Tipe Soal & Konversi Otomatis WebP</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>2.1 Editor Soal dengan Live-Preview KaTeX</span>
                <span class="section-route">/guru/soal/create</span>
            </div>
            <p class="section-desc">Dilengkapi bilah pintasan cepat rumus (pecahan, akar, pangkat, integral, kimia), bobot poin mandiri, dan pratinjau instan di panel samping.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/03_guru_buat_soal_baru.png')}" alt="Editor Soal Baru">
                <div class="figure-caption">Gambar 2.1: Editor Butir Soal Baru dengan Live Preview Rumus KaTeX</div>
            </div>
            <div class="callout callout-success">
                <strong>⚡ Konversi Otomatis Gambar ke WebP:</strong> Setiap gambar diagram/kurva/soal yang diunggah guru otomatis dikonversi oleh sistem ke format <strong>WebP terkompresi (kualitas 82%)</strong> dan di-resize maksimal 1200 px. Ukuran file berkurang 70-80% sehingga ratusan siswa dapat memuat soal secara instan tanpa lag.
            </div>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/04_guru_edit_soal.png')}" alt="Edit Soal">
                <div class="figure-caption">Gambar 2.2: Formulir Pengeditan Soal Berumus dan Kunci Jawaban</div>
            </div>
        </div>
    </div>

    <!-- Bab 3 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">3</span>
            <span>Jadwal Ujian, Token, & Monitoring Real-Time</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.1 Penjadwalan Ujian & Konfigurasi Lengkap</span>
                <span class="section-route">/guru/ujian/create</span>
            </div>
            <p class="section-desc">Modul perencanaan evaluasi belajar terpadu dengan tata letak 2 kolom (Split-Screen): konfigurasi jadwal, token, dan target kelas di sebelah kiri, serta perakitan butir soal di sebelah kanan.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/05_guru_daftar_ujian.png')}" alt="Daftar Jadwal Ujian">
                <div class="figure-caption">Gambar 3.1: Tabel Jadwal Ujian dan Token Aktif</div>
            </div>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/06_guru_buat_ujian.png')}" alt="Formulir Buat Ujian">
                <div class="figure-caption">Gambar 3.2: Formulir Konfigurasi Jadwal Ujian dan Pemilihan Butir Soal 2 Kolom</div>
            </div>

            <table class="table-custom" style="margin-top: 14px;">
                <thead>
                    <tr>
                        <th style="width: 28%;">Parameter & Panel</th>
                        <th>Penjelasan Pengaturan & Kebijakan Sistem</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Mata Pelajaran</strong></td>
                        <td>Terkunci otomatis jika guru mengampu 1 mapel. Jika mengampu &gt; 1 mapel, tersedia dropdown yang hanya memuat mapel resmi guru tersebut.</td>
                    </tr>
                    <tr>
                        <td><strong>Judul & Petunjuk</strong></td>
                        <td>Nama resmi ujian (maks 150 karakter) dan kotak petunjuk pengerjaan khusus yang tampil di layar ujian siswa.</td>
                    </tr>
                    <tr>
                        <td><strong>Token Ujian 6 Karakter</strong></td>
                        <td>Token unik alfanumerik anti-rancu (misal: <code>FIS892</code>). Tombol <strong>"Acak Baru"</strong> memungkinkan guru mengganti kombinasi sebelum dirilis.</td>
                    </tr>
                    <tr>
                        <td><strong>Rentang Waktu & Durasi</strong></td>
                        <td>Waktu Mulai, Waktu Selesai, Durasi Menit (1–600 menit), dan KKM kelulusan (0–100) untuk evaluasi rekap nilai.</td>
                    </tr>
                    <tr>
                        <td><strong>Kelas Sasaran (Multi-Select)</strong></td>
                        <td>Centang satu kelas atau banyak kelas paralel (misal: <em>X MIPA 1, X MIPA 2</em>). Siswa di luar kelas terpilih tidak dapat mengakses ujian.</td>
                    </tr>
                    <tr>
                        <td><strong>Proteksi Anti-Cheat Browser</strong></td>
                        <td>
                            • <strong>Aktif (Ketat - Default):</strong> Wajib fullscreen otomatis, blokir pindah tab / split-screen, blokir klik kanan & inspect element.<br>
                            • <strong>Nonaktif (Fleksibel):</strong> Ujian bebas tanpa fullscreen paksa, sangat ideal untuk kuis santai, latihan mandiri, atau PR di rumah.
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Acak Soal & Acak Opsi</strong></td>
                        <td>Mengacak urutan nomor soal dan mengacak pilihan ganda A–E secara mandiri per siswa untuk mencegah tindak contek-mencontek.</td>
                    </tr>
                    <tr>
                        <td><strong>Tampilkan Nilai</strong></td>
                        <td>Jika aktif, siswa dapat langsung melihat perolehan nilai otomatis setelah menekan tombol submit ujian.</td>
                    </tr>
                </tbody>
            </table>

            <div class="callout callout-info" style="margin-top: 12px;">
                <strong>📋 Fitur Perakitan Butir Soal (Kolom Kanan):</strong><br>
                • <strong>Ringkasan Real-Time:</strong> Menghitung jumlah soal dan akumulasi <strong>Total Bobot Poin</strong> otomatis.<br>
                • <strong>Modal Pemilih Bank Soal:</strong> Dilengkapi pencarian teks pertanyaan, filter paket kategori soal, tombol <em>"Pilih Semua dari Kategori Ini"</em>, filter 5 tipe soal, dan <strong>Live Preview KaTeX Math</strong>.<br>
                • <strong>Penyusunan Urutan:</strong> Tombol panah <strong>Naik (Move Up)</strong> dan <strong>Turun (Move Down)</strong> untuk menyusun alur nomor soal.<br>
                • <strong>Override Bobot Poin:</strong> Guru dapat menyesuaikan bobot poin butir soal khusus pada ujian ini tanpa mengubah nilai asli di Bank Soal master.
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.2 Ruang Monitoring Ujian & Regenerasi Token</span>
                <span class="section-route">/guru/ujian/{id}/monitoring</span>
            </div>
            <p class="section-desc">Ruang kerja pengawas selama sesi ujian: kartu token besar untuk proyektor kelas, tombol ganti token instan, indikator peserta online, dan reset attempt siswa bermasalah.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/07_guru_monitoring_ujian.png')}" alt="Monitoring Ujian Guru">
                <div class="figure-caption">Gambar 3.3: Layar Monitoring Ujian Real-Time dan Kartu Token Besar</div>
            </div>
        </div>
    </div>

    <!-- Bab 4 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">4</span>
            <span>Koreksi Essay Manual & Rekapitulasi Nilai</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>4.1 Lembar Koreksi Essay & Timeline Log Anti-Cheat</span>
                <span class="section-route">/guru/koreksi/{id}</span>
            </div>
            <p class="section-desc">Menilai jawaban uraian siswa secara transparan dengan panduan rekam jejak integritas (berapa kali siswa keluar fullscreen atau membuka tab lain selama ujian).</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/08_guru_daftar_koreksi_essay.png')}" alt="Antrean Koreksi">
                <div class="figure-caption">Gambar 4.1: Daftar Antrean Siswa yang Membutuhkan Koreksi Essay</div>
            </div>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/09_guru_lembar_koreksi_siswa.png')}" alt="Lembar Koreksi">
                <div class="figure-caption">Gambar 4.2: Lembar Penilaian Essay Siswa Terintegrasi Audit Log Pelanggaran</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>4.2 Rekapitulasi Nilai Kelas & Ekspor Excel</span>
                <span class="section-route">/guru/nilai</span>
            </div>
            <p class="section-desc">Melihat nilai objektif, nilai essay, nilai akhir total, dan status ketuntasan siswa per kelas serta mengunduh berkas laporan format Excel (.xlsx).</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guru/10_guru_rekap_nilai.png')}" alt="Rekap Nilai Guru">
                <div class="figure-caption">Gambar 4.3: Lembar Rekap Nilai Ujian Guru dan Unduh Spreadsheet</div>
            </div>
        </div>
    </div>
</body>
</html>`;
}

// 3. DATA PANDUAN SISWA
function getSiswaHtml() {
    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Panduan Peserta Didik (Siswa) - CBT Terpadu</title>
    <style>
        ${COMMON_CSS}
        .theme-color { color: #047857; }
        .theme-bg { background-color: #047857; }
        .cover-logo { background-color: #047857; }
        .cover-badge { background-color: #d1fae5; color: #047857; border: 1px solid #a7f3d0; }
        .chapter-number { background-color: #047857; }
    </style>
</head>
<body>
    <!-- Cover -->
    <div class="cover-page">
        <div class="cover-top">
            <div class="cover-logo">CBT</div>
            <div class="cover-instansi">
                <h2>SMA NEGERI 1 CBT UNGGULAN</h2>
                <p>Sistem Ujian Sekolah Berbasis Komputer & Sains Interaktif Terpadu</p>
            </div>
        </div>

        <div class="cover-center">
            <span class="cover-badge">PANDUAN RESMI PESERTA DIDIK (SISWA)</span>
            <h1 class="cover-title">PANDUAN PENGERJAAN UJIAN CBT SISWA</h1>
            <p class="cover-subtitle">Petunjuk Lengkap Tata Cara Masuk, Validasi Token, Tata Tertib Anti-Cheat, Navigasi Soal Autosave, Soal Bergambar Lightbox, dan Pengecekan Nilai</p>
        </div>

        <div class="cover-footer">
            <span>Versi Aplikasi: 2.0 (Laravel 13 + Livewire)</span>
            <span>Dokumentasi Resmi Sekolah &copy; 2026</span>
        </div>
    </div>

    <!-- Bab 1 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">1</span>
            <span>Akses Masuk & Memilih Jadwal Ujian</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>1.1 Masuk Akun Menggunakan NISN</span>
                <span class="section-route">/login</span>
            </div>
            <p class="section-desc">Siswa dapat masuk ke aplikasi CBT menggunakan Nomor Induk Siswa Nasional (NISN) atau alamat email terdaftar.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/guest/01_login_page.png')}" alt="Login Siswa">
                <div class="figure-caption">Gambar 1.1: Formulir Masuk Siswa dengan NISN</div>
            </div>
            <ol class="step-list">
                <li>Buka peramban Google Chrome atau Microsoft Edge. Kunjungi: <code>http://[server-cbt]/login</code>.</li>
                <li>Pada kolom <strong>Email atau Nomor Induk</strong>, ketikkan <strong>NISN</strong> Anda (contoh: <code>0071234561</code>).</li>
                <li>Ketikkan <strong>Kata Sandi</strong> akun ujian Anda.</li>
                <li>Klik tombol <strong>Masuk ke CBT</strong>. Anda akan masuk ke Dashboard Siswa.</li>
            </ol>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>1.2 Dashboard Siswa</span>
                <span class="section-route">/siswa/dashboard</span>
            </div>
            <p class="section-desc">Menampilkan identitas siswa, kelas rombel, jadwal ujian hari ini, dan riwayat nilai evaluasi yang telah diselesaikan.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/01_siswa_dashboard.png')}" alt="Dashboard Siswa">
                <div class="figure-caption">Gambar 1.2: Halaman Dashboard Utama Peserta Didik</div>
            </div>
        </div>
    </div>

    <!-- Bab 2 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">2</span>
            <span>Daftar Ujian, Token, & Tata Tertib Anti-Cheat</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>2.1 Memasukkan Token Ujian (6 Karakter)</span>
                <span class="section-route">/siswa/ujian</span>
            </div>
            <p class="section-desc">Pilih ujian yang sedang aktif untuk kelas Anda, lalu masukkan token ujian yang diberikan oleh Bapak/Ibu pengawas di papan tulis / proyektor.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/02_siswa_daftar_ujian.png')}" alt="Daftar Ujian">
                <div class="figure-caption">Gambar 2.1: Daftar Ujian Aktif dan Modal Input Token SweetAlert2</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>2.2 Tata Tertib & Ketentuan Sensor Anti-Cheat</span>
                <span class="section-route">/siswa/tata-tertib</span>
            </div>
            <div class="callout callout-danger">
                <strong>🚫 ATURAN KETAT ANTI-CHEAT CBT:</strong><br>
                1. <strong>Wajib Layar Penuh (Fullscreen):</strong> Jangan menekan tombol <code>Escape</code>, <code>F11</code>, atau mengecilkan jendela.<br>
                2. <strong>Dilarang Membuka Tab Baru / Aplikasi Lain:</strong> Membuka aplikasi lain (WhatsApp, Google, Catatan) akan langsung memicu peringatan pelanggaran.<br>
                3. <strong>Pintasan Tombol Terkunci:</strong> Tombol <code>F12</code>, <code>Ctrl+C</code> (Salin), <code>Ctrl+V</code> (Tempel), <code>Ctrl+U</code>, dan <code>PrintScreen</code> dinonaktifkan sepenuhnya.<br>
                4. <strong>Akun Multi-Sesi Dilarang:</strong> Jangan membuka akun ujian Anda di HP saat komputer sedang ujian.<br>
                5. <strong>Konsekuensi:</strong> Jika melanggar melebihi batas toleransi, ujian Anda akan <strong>OTOMATIS DIKUNCI OLEH SERVER</strong> dengan status <em>DILANGGAR</em>.
            </div>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/05_siswa_tata_tertib.png')}" alt="Tata Tertib">
                <div class="figure-caption">Gambar 2.2: Lembar Tata Tertib dan Ketentuan Pelaksanaan Ujian</div>
            </div>
        </div>
    </div>

    <!-- Bab 3 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">3</span>
            <span>Ruang Pengerjaan Ujian CBT (Autosave & Navigasi)</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.1 Tampilan Soal Pilihan Ganda & Palet Navigasi</span>
                <span class="section-route">/siswa/ujian/{id}/kerjakan</span>
            </div>
            <p class="section-desc">Ruang ujian didesain fokus dan bebas distraksi. Dilengkapi Timer Mundur Server akurat, tombol Ragu-Ragu kuning, dan autosave otomatis seketika Anda memilih jawaban.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/03_siswa_ruang_ujian_soal1.png')}" alt="Ruang Ujian Soal 1">
                <div class="figure-caption">Gambar 3.1: Ruang Pengerjaan Soal Pilihan Ganda dan Palet Nomor</div>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Warna Nomor Soal</th>
                        <th>Arti / Keterangan</th>
                        <th>Tindakan yang Harus Dilakukan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>🟩 Hijau</strong></td>
                        <td>Sudah Dijawab (Yakin)</td>
                        <td>Jawaban telah tersimpan aman di database server.</td>
                    </tr>
                    <tr>
                        <td><strong>🟨 Kuning</strong></td>
                        <td>Ragu-Ragu</td>
                        <td>Sudah dijawab tetapi ingin ditinjau kembali sebelum submit.</td>
                    </tr>
                    <tr>
                        <td><strong>⬜ Abu-Abu</strong></td>
                        <td>Belum Dijawab</td>
                        <td>Wajib diisi sebelum waktu ujian habis.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.2 Soal Bergambar & Mode Lightbox Bersih</span>
            </div>
            <p class="section-desc">Jika soal memuat gambar grafik, diagram kurva, atau ilustrasi reaksi kimia, klik gambar untuk membuka mode perbesaran layar penuh tanpa tombol yang menghalangi.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/03_siswa_ruang_ujian_soal2_gambar.png')}" alt="Soal Bergambar">
                <div class="figure-caption">Gambar 3.2: Tampilan Soal dengan Lampiran Gambar Kurva Matematika</div>
            </div>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/03_siswa_ruang_ujian_lightbox_bersih.png')}" alt="Lightbox Bersih">
                <div class="figure-caption">Gambar 3.3: Mode Lightbox Bersih Layar Penuh (Klik Luar untuk Menutup)</div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>3.3 Pengerjaan Soal Tipe Benar / Salah</span>
            </div>
            <p class="section-desc">Pilih kartu tombol <strong>BENAR (Hijau)</strong> atau <strong>SALAH (Merah)</strong> secara tegas sesuai pernyataan butir soal.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/03_siswa_ruang_ujian_soal3_benar_salah.png')}" alt="Soal Benar Salah">
                <div class="figure-caption">Gambar 3.4: Pilihan Jawaban Benar / Salah Interaktif</div>
            </div>
        </div>
    </div>

    <!-- Bab 4 -->
    <div class="chapter">
        <div class="chapter-title">
            <span class="chapter-number">4</span>
            <span>Mengakhiri Ujian (Submit) & Melihat Hasil Nilai</span>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>4.1 Pengiriman Jawaban Ujian</span>
            </div>
            <ol class="step-list">
                <li>Periksa seluruh nomor pada palet navigasi di sebelah kanan. Pastikan tidak ada yang berwarna abu-abu (kosong) atau kuning (ragu-ragu).</li>
                <li>Pada nomor soal terakhir, klik tombol <strong>Kirim Jawaban & Selesai</strong>.</li>
                <li>Dialog konfirmasi SweetAlert2 akan menanyakan kepastian Anda mengakhiri ujian. Klik <strong>Ya, Kirim Ujian</strong>.</li>
            </ol>
        </div>

        <div class="section-block">
            <div class="section-title">
                <span>4.2 Pemeriksaan Riwayat Nilai & Hasil Evaluasi</span>
                <span class="section-route">/siswa/riwayat-nilai</span>
            </div>
            <p class="section-desc">Melihat daftar ujian yang telah dikerjakan, skor objektif, skor total, dan status ketuntasan KKM sekolah.</p>
            <div class="figure-box">
                <img src="${imageToBase64('assets/siswa/04_siswa_riwayat_nilai.png')}" alt="Riwayat Nilai">
                <div class="figure-caption">Gambar 4.1: Daftar Riwayat Nilai dan Transkrip Hasil Ujian Siswa</div>
            </div>
            <div class="callout callout-info">
                <strong>💡 Catatan Ujian Essay:</strong> Jika ujian memuat soal essay, nilai total akan berstatus <em>"Menunggu Koreksi Guru"</em> sampai Bapak/Ibu guru selesai menilai seluruh uraian Anda.
            </div>
        </div>
    </div>
</body>
</html>`;
}

// 4. GENERATOR PDF UTAMA
async function generateAllPdfs() {
    console.log('\\n=======================================================');
    console.log('📄 GENERATOR BUKU PANDUAN PENGGUNA PDF PER PERAN (ROLE)');
    console.log('=======================================================');

    const executablePath = findBrowserExecutable();
    const launchOptions = {
        headless: 'new',
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--disable-gpu'],
    };
    if (executablePath) {
        launchOptions.executablePath = executablePath;
        console.log(`🚀 Browser: ${executablePath}`);
    }

    const browser = await puppeteer.launch(launchOptions);

    const roles = [
        {
            name: 'ADMINISTRATOR',
            fileName: 'PANDUAN_ADMINISTRATOR.pdf',
            html: getAdminHtml(),
            roleName: 'Modul Administrator',
            color: '#991b1b',
        },
        {
            name: 'GURU',
            fileName: 'PANDUAN_GURU.pdf',
            html: getGuruHtml(),
            roleName: 'Modul Guru Pengampu',
            color: '#1e40af',
        },
        {
            name: 'SISWA',
            fileName: 'PANDUAN_SISWA.pdf',
            html: getSiswaHtml(),
            roleName: 'Panduan Peserta Didik (Siswa)',
            color: '#047857',
        },
    ];

    for (const r of roles) {
        process.stdout.write(`\n⏳ Memproses render PDF untuk ${r.name}...`);
        const page = await browser.newPage();
        await page.setContent(r.html, { waitUntil: 'networkidle0' });

        const outPath = path.join(docsDir, r.fileName);

        const pdfBuffer = await page.pdf({
            format: 'A4',
            printBackground: true,
            margin: {
                top: '16mm',
                bottom: '16mm',
                left: '14mm',
                right: '14mm',
            },
            displayHeaderFooter: true,
            headerTemplate: `
                <div style="font-size: 8pt; font-family: -apple-system, sans-serif; color: #94a3b8; width: 100%; padding: 0 14mm; display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">
                    <span>SMA Negeri 1 CBT Unggulan &bull; ${r.roleName}</span>
                    <span>Sistem CBT Terpadu</span>
                </div>
            `,
            footerTemplate: `
                <div style="font-size: 8pt; font-family: -apple-system, sans-serif; color: #94a3b8; width: 100%; padding: 0 14mm; display: flex; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 4px;">
                    <span>Dokumen Panduan Resmi 2026</span>
                    <span>Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></span>
                </div>
            `,
        });

        await page.close();

        let finalPath = outPath;
        try {
            fs.writeFileSync(outPath, pdfBuffer);
        } catch (writeErr) {
            if (writeErr.code === 'EBUSY') {
                const altPath = path.join(docsDir, r.fileName.replace('.pdf', '_BARU.pdf'));
                fs.writeFileSync(altPath, pdfBuffer);
                finalPath = altPath;
                console.warn(`\n  ⚠️ File ${r.fileName} sedang dibuka di PDF viewer/browser. Hasil disimpan sebagai: ${path.basename(altPath)}`);
            } else {
                throw writeErr;
            }
        }

        const stats = fs.statSync(finalPath);
        const sizeKb = (stats.size / 1024).toFixed(1);
        console.log(` ✅ Selesai! (${sizeKb} KB) -> docs/${path.basename(finalPath)}`);
    }

    await browser.close();
    console.log('\n🎉 SELURUH DOKUMEN PANDUAN PDF BERHASIL DISUSUN DENGAN SEMPURNA!\n');
}

generateAllPdfs().catch(err => {
    console.error('Fatal Error:', err);
    process.exit(1);
});
