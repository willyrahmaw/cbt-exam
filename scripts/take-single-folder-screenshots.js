import puppeteer from 'puppeteer';
import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');

// 1. Parse Arguments CLI
const args = process.argv.slice(2).reduce((acc, arg) => {
    const [key, value] = arg.replace(/^--/, '').split('=');
    acc[key] = value !== undefined ? value : true;
    return acc;
}, {});

const BASE_URL = args.url || process.env.APP_URL || 'http://127.0.0.1:8003';
const OUT_DIR = path.resolve(projectRoot, args.out || 'screenshots');
const WAIT_DELAY = parseInt(args.delay || '1200', 10);
const FULL_PAGE = args.fullpage !== 'false';

// 2. Ambil data kredensial & ID dinamis dari Database CBT via prepare-data.php
console.log('🔄 Menyiapkan data & kredensial aplikasi dari database...');
let dbData = {};
try {
    const rawData = execSync('php scripts/prepare-data.php', { cwd: projectRoot }).toString();
    dbData = JSON.parse(rawData);
} catch (e) {
    console.warn('⚠️ Gagal menjalankan prepare-data.php, menggunakan data default:', e.message);
    dbData = {
        admin: { email: 'admin@cbt.com', password: 'password' },
        guru: { email: 'guru.matematika@cbt.com', password: 'password' },
        siswa: { email: 'siswa1@cbt.com', password: 'password' },
        ujianId: 1,
        soalId: 1,
        koreksiAttemptId: 1,
        siswaAttemptId: 1,
    };
}

// 3. Konfigurasi Viewport (Desktop 1440 x 900)
const VIEWPORT = {
    width: 1440,
    height: 900,
    deviceScaleFactor: 2,
    isMobile: false,
    hasTouch: false,
};

// 4. Daftar Modul CBT dengan penamaan role_nama_menu
const MODULES = [
    // --- GUEST ---
    {
        role: 'guest',
        fileName: 'guest_login.png',
        title: 'Login CBT (2 Sisi)',
        path: '/login',
    },

    // --- ADMIN ---
    {
        role: 'admin',
        fileName: 'admin_dashboard.png',
        title: 'Dashboard Admin',
        path: '/admin/dashboard',
    },
    {
        role: 'admin',
        fileName: 'admin_data_pengguna.png',
        title: 'Data Pengguna',
        path: '/admin/users',
    },
    {
        role: 'admin',
        fileName: 'admin_data_kelas.png',
        title: 'Data Kelas',
        path: '/admin/kelas',
    },
    {
        role: 'admin',
        fileName: 'admin_kenaikan_kelas.png',
        title: 'Kenaikan Kelas',
        path: '/admin/naik-kelas',
    },
    {
        role: 'admin',
        fileName: 'admin_mata_pelajaran.png',
        title: 'Mata Pelajaran',
        path: '/admin/mapel',
    },
    {
        role: 'admin',
        fileName: 'admin_modul_muatan_lokal.png',
        title: 'Modul Muatan Lokal',
        path: '/admin/muatan-lokal',
    },
    {
        role: 'admin',
        fileName: 'admin_penugasan_guru.png',
        title: 'Penugasan Guru Mapel',
        path: '/admin/guru-mapel',
    },
    {
        role: 'admin',
        fileName: 'admin_monitoring_ujian.png',
        title: 'Monitoring Ujian Pusat',
        path: '/admin/monitoring',
    },
    {
        role: 'admin',
        fileName: 'admin_statistik_rekap.png',
        title: 'Statistik & Rekapitulasi',
        path: '/admin/rekap',
    },
    {
        role: 'admin',
        fileName: 'admin_cetak_kartu_ujian.png',
        title: 'Cetak Kartu Ujian',
        path: '/admin/cetak/kartu-peserta',
    },
    {
        role: 'admin',
        fileName: 'admin_pengaturan_cbt.png',
        title: 'Pengaturan CBT',
        path: '/admin/settings',
    },
    {
        role: 'admin',
        fileName: 'admin_profil.png',
        title: 'Profil Akun Admin',
        path: '/admin/profile',
    },

    // --- GURU ---
    {
        role: 'guru',
        fileName: 'guru_dashboard.png',
        title: 'Dashboard Guru',
        path: '/guru/dashboard',
    },
    {
        role: 'guru',
        fileName: 'guru_bank_soal.png',
        title: 'Bank Soal',
        path: '/guru/soal',
    },
    {
        role: 'guru',
        fileName: 'guru_buat_soal.png',
        title: 'Buat Soal KaTeX',
        path: '/guru/soal/create',
    },
    {
        role: 'guru',
        fileName: 'guru_edit_soal.png',
        title: 'Edit Soal & Preview',
        path: `/guru/soal/${dbData.soalId}/edit`,
    },
    {
        role: 'guru',
        fileName: 'guru_jadwal_ujian.png',
        title: 'Jadwal & Token Ujian',
        path: '/guru/ujian',
    },
    {
        role: 'guru',
        fileName: 'guru_buat_ujian.png',
        title: 'Buat Ujian Baru',
        path: '/guru/ujian/create',
    },
    {
        role: 'guru',
        fileName: 'guru_monitoring_ujian.png',
        title: 'Monitoring Pelaksanaan Ujian',
        path: `/guru/ujian/${dbData.ujianId}/monitoring`,
    },
    {
        role: 'guru',
        fileName: 'guru_koreksi_essay.png',
        title: 'Koreksi Essay',
        path: '/guru/koreksi',
    },
    {
        role: 'guru',
        fileName: 'guru_lembar_koreksi.png',
        title: 'Lembar Koreksi Siswa',
        path: `/guru/koreksi/${dbData.koreksiAttemptId}`,
    },
    {
        role: 'guru',
        fileName: 'guru_rekap_nilai_siswa.png',
        title: 'Rekap Nilai Siswa',
        path: '/guru/nilai',
    },
    {
        role: 'guru',
        fileName: 'guru_cetak_kartu_siswa.png',
        title: 'Cetak Kartu Siswa',
        path: '/guru/cetak/kartu-peserta',
    },
    {
        role: 'guru',
        fileName: 'guru_cetak_berita_acara.png',
        title: 'Dokumen Berita Acara Ujian',
        path: `/guru/ujian/${dbData.ujianId}/cetak-berita-acara`,
    },
    {
        role: 'guru',
        fileName: 'guru_cetak_daftar_hadir.png',
        title: 'Dokumen Daftar Hadir Peserta',
        path: `/guru/ujian/${dbData.ujianId}/cetak-daftar-hadir`,
    },
    {
        role: 'guru',
        fileName: 'guru_cetak_naskah_soal.png',
        title: 'Dokumen Naskah Soal Ujian (Times New Roman)',
        path: `/guru/ujian/${dbData.ujianId}/cetak-soal`,
    },
    {
        role: 'guru',
        fileName: 'guru_profil.png',
        title: 'Profil Guru',
        path: '/guru/profile',
    },

    // --- SISWA ---
    {
        role: 'siswa',
        fileName: 'siswa_dashboard.png',
        title: 'Dashboard Siswa',
        path: '/siswa/dashboard',
    },
    {
        role: 'siswa',
        fileName: 'siswa_ujian_tersedia.png',
        title: 'Ujian Tersedia & Input Token',
        path: '/siswa/ujian',
    },
    {
        role: 'siswa',
        fileName: 'siswa_ruang_ujian.png',
        title: 'Ruang Pengerjaan Ujian',
        path: `/siswa/ujian/${dbData.siswaAttemptId}/kerjakan`,
    },
    {
        role: 'siswa',
        fileName: 'siswa_riwayat_nilai.png',
        title: 'Riwayat Nilai & Hasil Ujian',
        path: '/siswa/riwayat-nilai',
    },
    {
        role: 'siswa',
        fileName: 'siswa_cetak_kartu_peserta.png',
        title: 'Cetak Kartu Peserta Mandiri',
        path: '/siswa/cetak/kartu-peserta/print',
    },
    {
        role: 'siswa',
        fileName: 'siswa_tata_tertib.png',
        title: 'Tata Tertib Ujian',
        path: '/siswa/tata-tertib',
    },
    {
        role: 'siswa',
        fileName: 'siswa_profil.png',
        title: 'Profil Siswa',
        path: '/siswa/profile',
    },
];

// 5. Cari Executable Browser
function findBrowserExecutable() {
    const candidates = [
        process.env.PUPPETEER_EXECUTABLE_PATH,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    ].filter(Boolean);

    for (const p of candidates) {
        if (fs.existsSync(p)) {
            return p;
        }
    }
    return undefined;
}

async function performLogin(page, email, password) {
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle2' });
    await new Promise(r => setTimeout(r, 600));

    await page.type('input[type="text"], input[type="email"], input[name="login"]', email);
    await page.type('input[type="password"]', password);

    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 15000 }).catch(() => {}),
        page.click('button[type="submit"]')
    ]);

    await new Promise(r => setTimeout(r, 800));
}

async function run() {
    console.log(`\n=======================================================`);
    console.log(`📸  CBT SINGLE-FOLDER SCREENSHOT SUITE`);
    console.log(`=======================================================`);
    console.log(`🌐 Base URL   : ${BASE_URL}`);
    console.log(`📁 Output Dir : ${OUT_DIR} (Semua file dalam 1 folder)`);
    console.log(`🏷️ Naming      : {role}_{nama_menu}.png`);
    console.log(`=======================================================\n`);

    if (!fs.existsSync(OUT_DIR)) {
        fs.mkdirSync(OUT_DIR, { recursive: true });
    }

    const executablePath = findBrowserExecutable();
    const launchOptions = {
        headless: 'new',
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-accelerated-2d-canvas',
            '--disable-gpu',
            '--window-size=1440,900'
        ],
    };
    if (executablePath) {
        launchOptions.executablePath = executablePath;
        console.log(`🚀 Menggunakan browser: ${executablePath}`);
    }

    const browser = await puppeteer.launch(launchOptions);
    const capturedItems = [];

    for (const role of ['guest', 'admin', 'guru', 'siswa']) {
        const roleModules = MODULES.filter(m => m.role === role);
        if (roleModules.length === 0) continue;

        console.log(`\n🔐 Sesi Role: ${role.toUpperCase()}`);
        const context = await browser.createBrowserContext();
        const page = await context.newPage();

        await page.setViewport(VIEWPORT);

        // Emulasi fullscreen aktif agar anti-cheat tidak memblokir viewport dengan modal
        await page.evaluateOnNewDocument(() => {
            try {
                Object.defineProperty(document, 'fullscreenElement', {
                    get: () => document.documentElement,
                    configurable: true
                });
                Object.defineProperty(document, 'webkitFullscreenElement', {
                    get: () => document.documentElement,
                    configurable: true
                });
            } catch (e) {}
        });

        // Lakukan login jika bukan guest
        if (role !== 'guest') {
            const creds = dbData[role];
            if (creds) {
                process.stdout.write(`   🔑 Login sebagai ${creds.email}... `);
                try {
                    await performLogin(page, creds.email, creds.password);
                    console.log(`[BERHASIL]`);
                } catch (e) {
                    console.log(`[GAGAL: ${e.message}]`);
                }
            }
        }

        for (const mod of roleModules) {
            const fullUrl = `${BASE_URL}${mod.path}`;
            const targetFilePath = path.join(OUT_DIR, mod.fileName);

            process.stdout.write(`   📸 [${mod.fileName}] ${mod.title} (${mod.path})... `);

            try {
                // Reset attempt jika menuju ruang ujian agar status 'berlangsung' dan timer aktif
                if (mod.fileName === 'siswa_ruang_ujian.png') {
                    try {
                        execSync(`php scripts/reset-attempt.php ${dbData.siswaAttemptId}`, { cwd: projectRoot });
                    } catch (e) {}
                }

                await page.goto(fullUrl, { waitUntil: 'networkidle2', timeout: 20000 });
                await new Promise(r => setTimeout(r, WAIT_DELAY));

                // Pastikan SweetAlert ditutup
                await page.evaluate(() => {
                    if (window.Swal) {
                        try { Swal.close(); } catch (e) {}
                    }
                    document.querySelectorAll('.swal2-container').forEach(el => el.remove());
                    document.body.classList.remove('swal2-shown', 'swal2-height-auto');
                }).catch(() => {});

                await page.screenshot({
                    path: targetFilePath,
                    fullPage: FULL_PAGE,
                });

                capturedItems.push({
                    role: mod.role,
                    title: mod.title,
                    path: mod.path,
                    fileName: mod.fileName,
                });

                console.log(`✅ [OK]`);
            } catch (e) {
                console.log(`❌ [GAGAL: ${e.message}]`);
            }
        }

        await context.close();
    }

    await browser.close();

    // Buat index.html interaktif di folder screenshots
    generateHtmlGallery(capturedItems, OUT_DIR);

    console.log(`\n🎉 SELESAI! Seluruh ${capturedItems.length} tangkapan layar tersimpan dalam satu folder:`);
    console.log(`   📂 Direktori: ${OUT_DIR}`);
    console.log(`   🌐 Galeri   : ${path.join(OUT_DIR, 'index.html')}\n`);
}

function generateHtmlGallery(items, outDir) {
    const roleBadges = {
        guest: 'background: #581c87; color: #e9d5ff; border: 1px solid #7e22ce;',
        admin: 'background: #7f1d1d; color: #fecaca; border: 1px solid #b91c1c;',
        guru: 'background: #1e3a8a; color: #bfdbfe; border: 1px solid #2563eb;',
        siswa: 'background: #064e3b; color: #a7f3d0; border: 1px solid #059669;',
    };

    const html = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBT System - Galeri Tangkapan Layar Lengkap</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #0f172a; color: #f8fafc; min-height: 100vh; }
        header { position: sticky; top: 0; z-index: 40; background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(8px); border-bottom: 1px solid #334155; padding: 14px 24px; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .logo { width: 38px; height: 38px; border-radius: 10px; background: #0f766e; color: #ffffff; font-weight: 900; display: flex; align-items: center; justify-content: center; font-size: 13px; letter-spacing: 0.5px; }
        .title h1 { font-size: 16px; font-weight: 800; color: #ffffff; }
        .title p { font-size: 11px; color: #94a3b8; }
        .controls { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
        .search-input { background: #1e293b; border: 1px solid #475569; color: #ffffff; font-size: 12px; border-radius: 10px; padding: 7px 12px; outline: none; width: 220px; transition: border-color 0.2s; }
        .search-input:focus { border-color: #0f766e; }
        .select-filter { background: #1e293b; border: 1px solid #475569; color: #ffffff; font-size: 12px; border-radius: 10px; padding: 7px 10px; outline: none; cursor: pointer; }
        
        main { max-width: 1400px; margin: 0 auto; padding: 24px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; transition: transform 0.2s, border-color 0.2s, box-shadow 0.2s; }
        .card:hover { transform: translateY(-3px); border-color: #0f766e; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.5); }
        .thumb-box { position: relative; background: #020617; aspect-ratio: 16 / 10; overflow: hidden; border-bottom: 1px solid #334155; cursor: pointer; display: flex; align-items: flex-start; justify-content: center; }
        .thumb-box img { width: 100%; height: 100%; object-fit: cover; object-position: top; transition: transform 0.3s; }
        .card:hover .thumb-box img { transform: scale(1.03); }
        .thumb-overlay { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.7); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.2s; }
        .card:hover .thumb-overlay { opacity: 1; }
        .zoom-btn { background: #0f766e; color: #ffffff; font-size: 11px; font-weight: 700; padding: 8px 14px; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        
        .card-body { padding: 14px 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .badges { display: flex; align-items: center; gap: 6px; margin-bottom: 8px; }
        .badge { font-size: 10px; font-family: monospace; font-weight: 700; text-transform: uppercase; padding: 3px 7px; border-radius: 5px; }
        .file-name { font-size: 11px; font-family: monospace; color: #38bdf8; word-break: break-all; margin-bottom: 4px; font-weight: 600; }
        
        .card-title { font-size: 13px; font-weight: 700; color: #ffffff; line-height: 1.4; margin-bottom: 8px; }
        .card-path { font-size: 10px; font-family: monospace; color: #94a3b8; background: #0f172a; padding: 5px 8px; border-radius: 6px; border: 1px solid #334155; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .lightbox-modal { display: none; position: fixed; inset: 0; z-index: 100; background: rgba(0, 0, 0, 0.92); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px; }
        .lightbox-modal.active { display: flex; }
        .lightbox-close { position: fixed; top: 16px; right: 16px; width: 42px; height: 42px; border-radius: 50%; background: rgba(255, 255, 255, 0.15); color: #ffffff; border: none; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: background 0.2s; z-index: 101; }
        .lightbox-close:hover { background: rgba(255, 255, 255, 0.3); }
        .lightbox-content { max-width: 95vw; max-height: 90vh; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .lightbox-img { max-width: 100%; max-height: 82vh; object-fit: contain; border-radius: 10px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7); }
        .lightbox-info { margin-top: 12px; text-align: center; color: #e2e8f0; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 12px; }
        .lightbox-info a { color: #2dd4bf; text-decoration: none; font-size: 11px; background: rgba(15, 118, 110, 0.3); padding: 4px 10px; border-radius: 6px; border: 1px solid #0f766e; }
        .lightbox-info a:hover { background: #0f766e; color: #ffffff; }

        .empty-state { grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #64748b; font-size: 14px; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="brand">
                <div class="logo">CBT</div>
                <div class="title">
                    <h1>CBT System - Tangkapan Layar Terpadu</h1>
                    <p>Total <span id="countDisplay">${items.length}</span> Berkas Screenshot di Satu Folder</p>
                </div>
            </div>

            <div class="controls">
                <input type="text" id="searchInput" placeholder="Cari nama menu / berkas..." oninput="filterGallery()" class="search-input">
                
                <select id="roleFilter" onchange="filterGallery()" class="select-filter">
                    <option value="all">Semua Role (${items.length})</option>
                    <option value="guest">Guest</option>
                    <option value="admin">Administrator</option>
                    <option value="guru">Guru</option>
                    <option value="siswa">Siswa</option>
                </select>
            </div>
        </div>
    </header>

    <main>
        <div id="galleryGrid" class="grid">
            ${items.map(item => `
                <div class="card gallery-item" data-role="${item.role}" data-search="${(item.title + ' ' + item.path + ' ' + item.fileName + ' ' + item.role).toLowerCase()}">
                    <div class="thumb-box" onclick="openLightbox('${item.fileName}', '${item.title.replace(/'/g, "\\'")}', '${item.path}')">
                        <img src="${item.fileName}" alt="${item.title}" loading="lazy">
                        <div class="thumb-overlay">
                            <button type="button" class="zoom-btn">Perbesar Gambar 🔍</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div>
                            <div class="badges">
                                <span class="badge" style="${roleBadges[item.role] || ''}">${item.role}</span>
                            </div>
                            <div class="file-name">${item.fileName}</div>
                            <h3 class="card-title">${item.title}</h3>
                        </div>
                        <p class="card-path">${item.path}</p>
                    </div>
                </div>
            `).join('')}
        </div>
        <div id="emptyNotice" class="empty-state" style="display: none;">
            Tidak ditemukan tangkapan layar yang sesuai dengan filter pencarian.
        </div>
    </main>

    <div id="lightboxModal" class="lightbox-modal" onclick="closeLightbox(event)">
        <button type="button" class="lightbox-close" onclick="closeLightbox(event)" title="Tutup (Esc)">✕</button>
        <div class="lightbox-content" onclick="event.stopPropagation()">
            <img id="lightboxImg" class="lightbox-img" src="" alt="Pratinjau Layar Penuh">
            <div class="lightbox-info">
                <span id="lightboxTitle"></span>
                <a id="lightboxNewTab" href="" target="_blank">Buka Berkas ↗</a>
            </div>
        </div>
    </div>

    <script>
        function filterGallery() {
            const role = document.getElementById('roleFilter').value;
            const search = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.gallery-item');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardRole = card.getAttribute('data-role');
                const cardSearch = card.getAttribute('data-search');

                const roleMatch = (role === 'all' || cardRole === role);
                const searchMatch = !search || cardSearch.includes(search);

                if (roleMatch && searchMatch) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            document.getElementById('countDisplay').textContent = visibleCount;
            document.getElementById('emptyNotice').style.display = visibleCount === 0 ? 'block' : 'none';
        }

        function openLightbox(imgSrc, title, path) {
            const modal = document.getElementById('lightboxModal');
            const img = document.getElementById('lightboxImg');
            const titleEl = document.getElementById('lightboxTitle');
            const newTabEl = document.getElementById('lightboxNewTab');

            img.src = imgSrc;
            titleEl.textContent = title + ' (' + path + ')';
            newTabEl.href = imgSrc;

            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox(e) {
            const modal = document.getElementById('lightboxModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeLightbox();
            }
        });
    </script>
</body>
</html>`;

    fs.writeFileSync(path.join(outDir, 'index.html'), html);
}

run().catch(e => {
    console.error('Fatal error:', e);
    process.exit(1);
});
