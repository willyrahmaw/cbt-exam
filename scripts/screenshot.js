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

const BASE_URL = args.url || process.env.APP_URL || 'http://127.0.0.1:8000';
const MODE = args.mode || 'all'; // 'all', 'desktop', 'mobile'
const TARGET_ROLE = args.role || 'all'; // 'all', 'admin', 'guru', 'siswa', 'guest'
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
        penjodohanSoalId: 76,
        koreksiAttemptId: 1,
        siswaAttemptId: 1,
    };
}

// 3. Konfigurasi Viewport
const VIEWPORTS = {
    desktop: {
        name: 'desktop',
        label: 'Desktop (1440 x 900)',
        width: 1440,
        height: 900,
        deviceScaleFactor: 2,
        isMobile: false,
        hasTouch: false,
    },
    mobile: {
        name: 'mobile',
        label: 'Mobile (iPhone / Android 390 x 844)',
        width: 390,
        height: 844,
        deviceScaleFactor: 2,
        isMobile: true,
        hasTouch: true,
        userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'
    }
};

const activeViewports = [];
if (MODE === 'all' || MODE === 'desktop') activeViewports.push(VIEWPORTS.desktop);
if (MODE === 'all' || MODE === 'mobile') activeViewports.push(VIEWPORTS.mobile);

// 4. Daftar Rute Modul CBT
const MODULES = [
    // --- GUEST / AUTH ---
    {
        role: 'guest',
        name: '01_login_page',
        title: 'Halaman Login CBT (2 Sisi)',
        path: '/login',
    },

    // --- ADMIN MODULE ---
    {
        role: 'admin',
        name: '01_admin_dashboard',
        title: 'Dashboard Administrator',
        path: '/admin/dashboard',
    },
    {
        role: 'admin',
        name: '02_admin_kelola_pengguna',
        title: 'Kelola Pengguna (Admin, Guru, Siswa)',
        path: '/admin/users',
    },
    {
        role: 'admin',
        name: '03_admin_data_kelas',
        title: 'Manajemen Data Kelas',
        path: '/admin/kelas',
    },
    {
        role: 'admin',
        name: '04_admin_mata_pelajaran',
        title: 'Manajemen Mata Pelajaran',
        path: '/admin/mapel',
    },
    {
        role: 'admin',
        name: '05_admin_penugasan_guru',
        title: 'Penugasan Guru Mapel',
        path: '/admin/guru-mapel',
    },
    {
        role: 'admin',
        name: '06_admin_monitoring_ujian',
        title: 'Monitoring Ujian Pusat',
        path: '/admin/monitoring',
    },
    {
        role: 'admin',
        name: '07_admin_rekapitulasi_nilai',
        title: 'Rekapitulasi Nilai & Ranking',
        path: '/admin/rekap',
    },
    {
        role: 'admin',
        name: '08_admin_kenaikan_kelas',
        title: 'Alat Kenaikan Kelas Siswa',
        path: '/admin/naik-kelas',
    },
    {
        role: 'admin',
        name: '09_admin_cetak_kartu_peserta',
        title: 'Cetak Kartu Peserta Ujian',
        path: '/admin/cetak/kartu-peserta',
    },
    {
        role: 'admin',
        name: '10_admin_pengaturan_sistem',
        title: 'Pengaturan Sistem CBT',
        path: '/admin/settings',
    },
    {
        role: 'admin',
        name: '11_admin_profil',
        title: 'Profil Akun Administrator',
        path: '/admin/profile',
    },

    // --- GURU MODULE ---
    {
        role: 'guru',
        name: '01_guru_dashboard',
        title: 'Dashboard Guru',
        path: '/guru/dashboard',
    },
    {
        role: 'guru',
        name: '02_guru_bank_soal',
        title: 'Bank Soal Matematika/Fisika/Kimia',
        path: '/guru/soal',
    },
    {
        role: 'guru',
        name: '03_guru_buat_soal_baru',
        title: 'Editor Soal Baru dengan KaTeX LaTeX',
        path: '/guru/soal/create',
    },
    {
        role: 'guru',
        name: '04_guru_edit_soal',
        title: 'Preview & Edit Soal Berumus',
        path: `/guru/soal/${dbData.soalId}/edit`,
    },
    {
        role: 'guru',
        name: '04b_guru_edit_soal_penjodohan',
        title: 'Editor Soal Penjodohan (Pasangan & Pengecoh)',
        path: `/guru/soal/${dbData.penjodohanSoalId}/edit`,
    },
    {
        role: 'guru',
        name: '05_guru_daftar_ujian',
        title: 'Manajemen Jadwal Ujian & Token',
        path: '/guru/ujian',
    },
    {
        role: 'guru',
        name: '06_guru_buat_ujian',
        title: 'Formulir Pembuatan Ujian Baru',
        path: '/guru/ujian/create',
    },
    {
        role: 'guru',
        name: '07_guru_monitoring_ujian',
        title: 'Monitoring Ujian Real-Time & Token Generator',
        path: `/guru/ujian/${dbData.ujianId}/monitoring`,
    },
    {
        role: 'guru',
        name: '08_guru_daftar_koreksi_essay',
        title: 'Daftar Antrean Koreksi Essay Siswa',
        path: '/guru/koreksi',
    },
    {
        role: 'guru',
        name: '09_guru_lembar_koreksi_siswa',
        title: 'Lembar Penilaian Essay & Log Anti-Cheat',
        path: `/guru/koreksi/${dbData.koreksiAttemptId}`,
    },
    {
        role: 'guru',
        name: '10_guru_rekap_nilai',
        title: 'Rekapitulasi Nilai Ujian Guru',
        path: '/guru/nilai',
    },
    {
        role: 'guru',
        name: '11_guru_cetak_kartu',
        title: 'Cetak Kartu Peserta Ujian',
        path: '/guru/cetak/kartu-peserta',
    },
    {
        role: 'guru',
        name: '12_guru_profil',
        title: 'Profil Guru',
        path: '/guru/profile',
    },

    // --- SISWA MODULE ---
    {
        role: 'siswa',
        name: '01_siswa_dashboard',
        title: 'Dashboard Siswa CBT',
        path: '/siswa/dashboard',
    },
    {
        role: 'siswa',
        name: '02_siswa_daftar_ujian',
        title: 'Daftar Ujian Tersedia & Input Token',
        path: '/siswa/ujian',
    },
    {
        role: 'siswa',
        name: '03_siswa_ruang_ujian',
        title: 'Ruang Pengerjaan Ujian CBT (Anti-Cheat & Timer)',
        path: `/siswa/ujian/${dbData.siswaAttemptId}/kerjakan`,
    },
    {
        role: 'siswa',
        name: '04_siswa_riwayat_nilai',
        title: 'Riwayat & Hasil Nilai Ujian Siswa',
        path: '/siswa/riwayat-nilai',
    },
    {
        role: 'siswa',
        name: '05_siswa_tata_tertib',
        title: 'Tata Tertib Pelaksanaan Ujian CBT',
        path: '/siswa/tata-tertib',
    },
    {
        role: 'siswa',
        name: '06_siswa_profil',
        title: 'Profil Peserta Didik',
        path: '/siswa/profile',
    },
];

// Cari Executable Browser (Bundled atau Chrome/Edge lokal)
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
    return undefined; // Gunakan default puppeteer jika ada
}

async function performLogin(page, email, password) {
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle2' });
    await new Promise(r => setTimeout(r, 600));

    // Ketik kredensial
    await page.type('input[type="text"], input[type="email"], input[name="login"]', email);
    await page.type('input[type="password"]', password);

    // Klik tombol submit
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 15000 }).catch(() => {}),
        page.click('button[type="submit"]')
    ]);

    await new Promise(r => setTimeout(r, 800));
}

async function run() {
    console.log(`\n=======================================================`);
    console.log(`📸  CBT APPLICATION AUTOMATED SCREENSHOT SUITE`);
    console.log(`=======================================================`);
    console.log(`🌐 Base URL   : ${BASE_URL}`);
    console.log(`📱 Mode       : ${MODE.toUpperCase()}`);
    console.log(`👤 Role       : ${TARGET_ROLE.toUpperCase()}`);
    console.log(`📁 Output Dir : ${OUT_DIR}`);
    console.log(`=======================================================\n`);

    if (args['gallery-only'] || args.gallery) {
        console.log(`🖼️  Membuat ulang galeri HTML dari seluruh tangkapan layar di ${OUT_DIR}...`);
        generateHtmlGallery([], OUT_DIR);
        console.log(`✅ Selesai! Galeri HTML berhasil dibuat di: ${path.join(OUT_DIR, 'index.html')}\n`);
        return;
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
    const capturedGallery = [];

    for (const vp of activeViewports) {
        console.log(`\n📌 [VIEWPORT: ${vp.label.toUpperCase()}]`);
        const vpDir = path.join(OUT_DIR, vp.name);

        for (const role of ['guest', 'admin', 'guru', 'siswa']) {
            if (TARGET_ROLE !== 'all' && TARGET_ROLE !== role) continue;

            const roleModules = MODULES.filter(m => m.role === role);
            if (roleModules.length === 0) continue;

            const roleDir = path.join(vpDir, role);
            fs.mkdirSync(roleDir, { recursive: true });

            console.log(`\n  🔐 Sesi Role: ${role.toUpperCase()}`);
            const context = await browser.createBrowserContext();
            const page = await context.newPage();

            await page.setViewport({
                width: vp.width,
                height: vp.height,
                deviceScaleFactor: vp.deviceScaleFactor || 1,
                isMobile: vp.isMobile || false,
                hasTouch: vp.hasTouch || false,
            });

            if (vp.userAgent) {
                await page.setUserAgent(vp.userAgent);
            }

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
                    process.stdout.write(`    🔑 Melakukan otentikasi sebagai ${creds.email}... `);
                    try {
                        await performLogin(page, creds.email, creds.password);
                        console.log(`[BERHASIL]`);
                    } catch (e) {
                        console.log(`[GAGAL: ${e.message}]`);
                    }
                }
            }

            // Iterasi screenshot untuk modul dalam role ini
            for (const mod of roleModules) {
                const fullUrl = `${BASE_URL}${mod.path}`;
                const fileName = `${mod.name}.png`;
                const filePath = path.join(roleDir, fileName);
                const relPath = path.relative(OUT_DIR, filePath).replace(/\\/g, '/');

                process.stdout.write(`    📸 Mengambil: ${mod.title} (${mod.path})... `);

                try {
                    // Reset attempt jika menuju ruang ujian agar tidak terhalang deteksi anti-cheat sesi ganda
                    if (mod.name === '03_siswa_ruang_ujian') {
                        try {
                            execSync(`php scripts/reset-attempt.php ${dbData.siswaAttemptId}`, { cwd: projectRoot });
                        } catch (e) {}
                    }

                    await page.goto(fullUrl, { waitUntil: 'networkidle2', timeout: 20000 });
                    await new Promise(r => setTimeout(r, WAIT_DELAY));

                    // Pastikan dialog SweetAlert di halaman ujian tidak menutupi tampilan
                    const dismissSwal = async () => {
                        await page.evaluate(() => {
                            if (window.Swal) {
                                try { Swal.close(); } catch (e) {}
                            }
                            document.querySelectorAll('.swal2-container').forEach(el => el.remove());
                            document.body.classList.remove('swal2-shown', 'swal2-height-auto');
                        }).catch(() => {});
                    };

                    await dismissSwal();

                    // Penanganan Khusus Halaman Ujian Siswa (Tangkap ragam soal & lightbox gambar bersih)
                    if (mod.name === '03_siswa_ruang_ujian') {
                        await new Promise(r => setTimeout(r, 600));
                        await dismissSwal();

                        // 1. Screenshot Soal 1 (Pilihan Ganda biasa)
                        const p1Path = path.join(roleDir, '03_siswa_ruang_ujian_soal1.png');
                        await page.screenshot({ path: p1Path, fullPage: FULL_PAGE });
                        capturedGallery.push({
                            role: mod.role,
                            viewport: vp.name,
                            title: 'Ruang Ujian - Soal 1 (Pilihan Ganda)',
                            path: mod.path,
                            fileName: '03_siswa_ruang_ujian_soal1.png',
                            relPath: path.relative(OUT_DIR, p1Path).replace(/\\/g, '/'),
                        });

                        const navigateToNext = async () => {
                            const clicked = await page.evaluate(() => {
                                const nextBtn = document.querySelector('button[wire\\:click="nextQuestion"]') ||
                                                Array.from(document.querySelectorAll('button')).find(b => b.textContent.includes('Selanjutnya'));
                                if (nextBtn) {
                                    nextBtn.click();
                                    return true;
                                }
                                return false;
                            });
                            if (!clicked) {
                                await page.keyboard.press('n');
                            }
                        };

                        // 2. Berpindah ke Soal 2 (yang memiliki lampiran gambar grafik fungsi kuadrat)
                        try {
                            await navigateToNext();
                            await new Promise(r => setTimeout(r, 1400));
                            await dismissSwal();

                            const p2Path = path.join(roleDir, '03_siswa_ruang_ujian_soal2_gambar.png');
                            await page.screenshot({ path: p2Path, fullPage: FULL_PAGE });
                            fs.copyFileSync(p2Path, filePath); // Default thumbnail ruang ujian adalah soal 2 dengan gambar

                            capturedGallery.push({
                                role: mod.role,
                                viewport: vp.name,
                                title: 'Ruang Ujian - Soal 2 (Diagram Gambar & PG Kompleks)',
                                path: mod.path,
                                fileName: '03_siswa_ruang_ujian_soal2_gambar.png',
                                relPath: path.relative(OUT_DIR, p2Path).replace(/\\/g, '/'),
                            });

                            // 3. Klik gambar soal untuk mendemonstrasikan Lightbox Layar Penuh Bersih
                            const clickedImg = await page.evaluate(() => {
                                const img = document.querySelector('.exam-image-box img') || document.querySelector('img[alt="Lampiran Soal"]');
                                if (img) {
                                    img.click();
                                    return true;
                                }
                                return false;
                            });

                            if (clickedImg) {
                                await new Promise(r => setTimeout(r, 800));
                                const pLightbox = path.join(roleDir, '03_siswa_ruang_ujian_lightbox_bersih.png');
                                await page.screenshot({ path: pLightbox, fullPage: false });
                                capturedGallery.push({
                                    role: mod.role,
                                    viewport: vp.name,
                                    title: 'Ruang Ujian - Lightbox Gambar Bersih Layar Penuh',
                                    path: mod.path,
                                    fileName: '03_siswa_ruang_ujian_lightbox_bersih.png',
                                    relPath: path.relative(OUT_DIR, pLightbox).replace(/\\/g, '/'),
                                });

                                // Tutup lightbox dengan tombol Esc
                                await page.keyboard.press('Escape');
                                await new Promise(r => setTimeout(r, 500));
                            }

                            // 4. Berpindah ke Soal 3 (tipe Benar / Salah)
                            await navigateToNext();
                            await new Promise(r => setTimeout(r, 1400));
                            await dismissSwal();

                            const p3Path = path.join(roleDir, '03_siswa_ruang_ujian_soal3_benar_salah.png');
                            await page.screenshot({ path: p3Path, fullPage: FULL_PAGE });
                            capturedGallery.push({
                                role: mod.role,
                                viewport: vp.name,
                                title: 'Ruang Ujian - Soal 3 (Tombol Benar / Salah Hijau & Merah)',
                                path: mod.path,
                                fileName: '03_siswa_ruang_ujian_soal3_benar_salah.png',
                                relPath: path.relative(OUT_DIR, p3Path).replace(/\\/g, '/'),
                            });

                            // 5. Berpindah ke Soal 4 (tipe Isian Singkat)
                            await navigateToNext();
                            await new Promise(r => setTimeout(r, 1200));
                            await dismissSwal();

                            const p4Path = path.join(roleDir, '03_siswa_ruang_ujian_soal4_isian.png');
                            await page.screenshot({ path: p4Path, fullPage: FULL_PAGE });
                            capturedGallery.push({
                                role: mod.role,
                                viewport: vp.name,
                                title: 'Ruang Ujian - Soal 4 (Isian Singkat)',
                                path: mod.path,
                                fileName: '03_siswa_ruang_ujian_soal4_isian.png',
                                relPath: path.relative(OUT_DIR, p4Path).replace(/\\/g, '/'),
                            });

                            // 6. Berpindah ke Soal 5 (tipe Essay)
                            await navigateToNext();
                            await new Promise(r => setTimeout(r, 1200));
                            await dismissSwal();

                            const p5Path = path.join(roleDir, '03_siswa_ruang_ujian_soal5_essay.png');
                            await page.screenshot({ path: p5Path, fullPage: FULL_PAGE });
                            capturedGallery.push({
                                role: mod.role,
                                viewport: vp.name,
                                title: 'Ruang Ujian - Soal 5 (Uraian / Essay)',
                                path: mod.path,
                                fileName: '03_siswa_ruang_ujian_soal5_essay.png',
                                relPath: path.relative(OUT_DIR, p5Path).replace(/\\/g, '/'),
                            });

                            // 7. Berpindah ke Soal 6 (tipe Penjodohan Interaktif)
                            await navigateToNext();
                            await new Promise(r => setTimeout(r, 1400));
                            await dismissSwal();

                            // Pasangkan 1 item agar tampilan badge warna & slot aktif terlihat
                            await page.evaluate(() => {
                                const rightBtns = document.querySelectorAll('button[wire\\:click^="selectMatchRight"]');
                                const target = rightBtns[1] || rightBtns[0];
                                if (target) target.click();
                            });
                            await new Promise(r => setTimeout(r, 900));

                            const p6Path = path.join(roleDir, '03_siswa_ruang_ujian_soal6_penjodohan.png');
                            await page.screenshot({ path: p6Path, fullPage: FULL_PAGE });
                            capturedGallery.push({
                                role: mod.role,
                                viewport: vp.name,
                                title: 'Ruang Ujian - Soal 6 (Penjodohan 2 Kolom Interaktif)',
                                path: mod.path,
                                fileName: '03_siswa_ruang_ujian_soal6_penjodohan.png',
                                relPath: path.relative(OUT_DIR, p6Path).replace(/\\/g, '/'),
                            });
                        } catch (errNav) {
                            console.warn(`    ⚠️ Gagal capture variasi soal: ${errNav.message}`);
                        }
                    } else {
                        await page.screenshot({
                            path: filePath,
                            fullPage: FULL_PAGE,
                        });

                        capturedGallery.push({
                            role: mod.role,
                            viewport: vp.name,
                            title: mod.title,
                            path: mod.path,
                            fileName: fileName,
                            relPath: relPath,
                        });
                    }

                    console.log(`✅ [OK]`);
                } catch (e) {
                    console.log(`❌ [GAGAL: ${e.message}]`);
                }
            }

            await context.close();
        }
    }

    await browser.close();

    // 5. Buat Galeri HTML Interaktif untuk Preview Langsung
    generateHtmlGallery(capturedGallery, OUT_DIR);

    console.log(`\n🎉 SELESAI! Seluruh tangkapan layar berhasil disimpan di:`);
    console.log(`   📂 Folder : ${OUT_DIR}`);
    console.log(`   🌐 Galeri : ${path.join(OUT_DIR, 'index.html')}`);
    console.log(`   (Buka file index.html di browser untuk melihat katalog interaktif!)\n`);
}

function generateHtmlGallery(passedItems, outDir) {
    const METADATA_MAP = {
        '01_login_page': { title: 'Halaman Login CBT (2 Sisi)', path: '/login', role: 'guest' },
        
        // Admin
        '01_admin_dashboard': { title: 'Dashboard Administrator', path: '/admin/dashboard', role: 'admin' },
        '02_admin_kelola_pengguna': { title: 'Kelola Pengguna (Admin, Guru, Siswa)', path: '/admin/users', role: 'admin' },
        '03_admin_data_kelas': { title: 'Manajemen Data Kelas', path: '/admin/kelas', role: 'admin' },
        '04_admin_mata_pelajaran': { title: 'Manajemen Mata Pelajaran', path: '/admin/mapel', role: 'admin' },
        '05_admin_penugasan_guru': { title: 'Penugasan Guru Mapel', path: '/admin/guru-mapel', role: 'admin' },
        '06_admin_monitoring_ujian': { title: 'Monitoring Ujian Pusat', path: '/admin/monitoring', role: 'admin' },
        '07_admin_rekapitulasi_nilai': { title: 'Rekapitulasi Nilai & Ranking', path: '/admin/rekap', role: 'admin' },
        '08_admin_kenaikan_kelas': { title: 'Alat Kenaikan Kelas Siswa', path: '/admin/naik-kelas', role: 'admin' },
        '09_admin_cetak_kartu_peserta': { title: 'Cetak Kartu Peserta Ujian', path: '/admin/cetak/kartu-peserta', role: 'admin' },
        '10_admin_pengaturan_sistem': { title: 'Pengaturan Sistem CBT', path: '/admin/settings', role: 'admin' },
        '11_admin_profil': { title: 'Profil Akun Administrator', path: '/admin/profile', role: 'admin' },

        // Guru
        '01_guru_dashboard': { title: 'Dashboard Guru', path: '/guru/dashboard', role: 'guru' },
        '02_guru_bank_soal': { title: 'Bank Soal Matematika/Fisika/Kimia', path: '/guru/soal', role: 'guru' },
        '03_guru_buat_soal_baru': { title: 'Editor Soal Baru dengan KaTeX LaTeX', path: '/guru/soal/create', role: 'guru' },
        '04_guru_edit_soal': { title: 'Preview & Edit Soal Berumus', path: '/guru/soal/{id}/edit', role: 'guru' },
        '04b_guru_edit_soal_penjodohan': { title: 'Editor Soal Penjodohan (Pasangan & Pengecoh)', path: '/guru/soal/{id}/edit', role: 'guru' },
        '05_guru_daftar_ujian': { title: 'Manajemen Jadwal Ujian & Token', path: '/guru/ujian', role: 'guru' },
        '06_guru_buat_ujian': { title: 'Formulir Pembuatan Ujian Baru', path: '/guru/ujian/create', role: 'guru' },
        '07_guru_monitoring_ujian': { title: 'Monitoring Ujian Real-Time & Token Generator', path: '/guru/ujian/{id}/monitoring', role: 'guru' },
        '08_guru_daftar_koreksi_essay': { title: 'Daftar Antrean Koreksi Essay Siswa', path: '/guru/koreksi', role: 'guru' },
        '09_guru_lembar_koreksi_siswa': { title: 'Lembar Penilaian Essay & Log Anti-Cheat', path: '/guru/koreksi/{id}', role: 'guru' },
        '10_guru_rekap_nilai': { title: 'Rekapitulasi Nilai Ujian Guru', path: '/guru/nilai', role: 'guru' },
        '11_guru_cetak_kartu': { title: 'Cetak Kartu Peserta Ujian', path: '/guru/cetak/kartu-peserta', role: 'guru' },
        '12_guru_profil': { title: 'Profil Guru', path: '/guru/profile', role: 'guru' },

        // Siswa
        '01_siswa_dashboard': { title: 'Dashboard Siswa CBT', path: '/siswa/dashboard', role: 'siswa' },
        '02_siswa_daftar_ujian': { title: 'Daftar Ujian Tersedia & Input Token', path: '/siswa/ujian', role: 'siswa' },
        '03_siswa_ruang_ujian': { title: 'Ruang Ujian - Tampilan Utama', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_soal1': { title: 'Ruang Ujian - Soal 1 (Pilihan Ganda)', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_soal2_gambar': { title: 'Ruang Ujian - Soal 2 (Diagram Kurva Fungsi Kuadrat)', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_lightbox_bersih': { title: 'Ruang Ujian - Lightbox Gambar Bersih Layar Penuh', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_soal3_benar_salah': { title: 'Ruang Ujian - Soal 3 (Tombol Benar / Salah Hijau & Merah)', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_soal4_isian': { title: 'Ruang Ujian - Soal 4 (Isian Singkat)', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_soal5_essay': { title: 'Ruang Ujian - Soal 5 (Uraian / Essay)', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '03_siswa_ruang_ujian_soal6_penjodohan': { title: 'Ruang Ujian - Soal 6 (Penjodohan 2 Kolom Interaktif)', path: '/siswa/ujian/{id}/kerjakan', role: 'siswa' },
        '04_siswa_riwayat_nilai': { title: 'Riwayat & Hasil Nilai Ujian Siswa', path: '/siswa/riwayat-nilai', role: 'siswa' },
        '05_siswa_tata_tertib': { title: 'Tata Tertib Pelaksanaan Ujian CBT', path: '/siswa/tata-tertib', role: 'siswa' },
        '06_siswa_profil': { title: 'Profil Peserta Didik', path: '/siswa/profile', role: 'siswa' },
    };

    // Scan seluruh berkas .png yang tersimpan di disk outDir
    const items = [];
    const viewports = ['desktop', 'mobile'];
    const roles = ['guest', 'admin', 'guru', 'siswa'];

    for (const vp of viewports) {
        for (const r of roles) {
            const dir = path.join(outDir, vp, r);
            if (!fs.existsSync(dir)) continue;

            const files = fs.readdirSync(dir).filter(f => f.endsWith('.png'));
            for (const file of files) {
                // Hindari duplikasi 03_siswa_ruang_ujian jika variasi spesifik ada
                if (file === '03_siswa_ruang_ujian.png' && files.includes('03_siswa_ruang_ujian_soal2_gambar.png')) {
                    continue;
                }

                const baseKey = file.replace(/\.png$/, '');
                const meta = METADATA_MAP[baseKey] || {
                    title: baseKey.replace(/_/g, ' ').toUpperCase(),
                    path: `/${r}/${baseKey}`,
                    role: r
                };

                const relPath = `${vp}/${r}/${file}`;
                items.push({
                    role: r,
                    viewport: vp,
                    title: meta.title,
                    path: meta.path,
                    fileName: file,
                    relPath: relPath,
                });
            }
        }
    }

    // Urutkan: Desktop dulu baru Mobile, lalu Guest -> Admin -> Guru -> Siswa
    const roleOrder = { guest: 1, admin: 2, guru: 3, siswa: 4 };
    items.sort((a, b) => {
        if (a.viewport !== b.viewport) return a.viewport === 'desktop' ? -1 : 1;
        if (a.role !== b.role) return (roleOrder[a.role] || 99) - (roleOrder[b.role] || 99);
        return a.fileName.localeCompare(b.fileName);
    });

    const totalCount = items.length;
    const desktopCount = items.filter(i => i.viewport === 'desktop').length;
    const mobileCount = items.filter(i => i.viewport === 'mobile').length;

    const htmlContent = `<!DOCTYPE html>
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
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); gap: 20px; }
        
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
        .badge-admin { background: #450a0a; color: #fca5a5; border: 1px solid #7f1d1d; }
        .badge-guru { background: #172554; color: #93c5fd; border: 1px solid #1e40af; }
        .badge-siswa { background: #064e3b; color: #6ee7b7; border: 1px solid #047857; }
        .badge-guest { background: #3b0764; color: #d8b4fe; border: 1px solid #6b21a8; }
        .badge-vp { background: #334155; color: #cbd5e1; }
        
        .card-title { font-size: 13px; font-weight: 700; color: #ffffff; line-height: 1.4; margin-bottom: 8px; }
        .card-path { font-size: 10px; font-family: monospace; color: #94a3b8; background: #0f172a; padding: 5px 8px; border-radius: 6px; border: 1px solid #334155; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Modal Lightbox Interaktif di Galeri */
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
                    <h1>CBT System - Galeri Tangkapan Layar</h1>
                    <p>Total <span id="countDisplay">${totalCount}</span> Halaman Modul Terekam (Desktop: ${desktopCount} | Mobile: ${mobileCount})</p>
                </div>
            </div>

            <div class="controls">
                <input type="text" id="searchInput" placeholder="Cari modul / rute..." oninput="filterGallery()" class="search-input">
                
                <select id="viewportFilter" onchange="filterGallery()" class="select-filter">
                    <option value="all">Semua Viewport (${totalCount})</option>
                    <option value="desktop">Desktop (${desktopCount})</option>
                    <option value="mobile">Mobile (${mobileCount})</option>
                </select>

                <select id="roleFilter" onchange="filterGallery()" class="select-filter">
                    <option value="all">Semua Role</option>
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
                <div class="card gallery-item" data-role="${item.role}" data-viewport="${item.viewport}" data-search="${(item.title + ' ' + item.path + ' ' + item.role + ' ' + item.viewport).toLowerCase()}">
                    <div class="thumb-box" onclick="openLightbox('${item.relPath}', '${item.title.replace(/'/g, "\\'")}', '${item.path}')">
                        <img src="${item.relPath}" alt="${item.title}" loading="lazy">
                        <div class="thumb-overlay">
                            <button type="button" class="zoom-btn">Perbesar Gambar 🔍</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div>
                            <div class="badges">
                                <span class="badge badge-${item.role}">${item.role}</span>
                                <span class="badge badge-vp">${item.viewport}</span>
                            </div>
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

    <!-- Modal Lightbox Terintegrasi -->
    <div id="lightboxModal" class="lightbox-modal" onclick="closeLightbox(event)">
        <button type="button" class="lightbox-close" onclick="closeLightbox(event)" title="Tutup (Esc)">✕</button>
        <div class="lightbox-content" onclick="event.stopPropagation()">
            <img id="lightboxImg" class="lightbox-img" src="" alt="Pratinjau Layar Penuh">
            <div class="lightbox-info">
                <span id="lightboxTitle"></span>
                <a id="lightboxNewTab" href="" target="_blank">Buka di Tab Baru ↗</a>
            </div>
        </div>
    </div>

    <script>
        function filterGallery() {
            const vp = document.getElementById('viewportFilter').value;
            const role = document.getElementById('roleFilter').value;
            const search = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.gallery-item');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardVp = card.getAttribute('data-viewport');
                const cardRole = card.getAttribute('data-role');
                const cardSearch = card.getAttribute('data-search');

                const vpMatch = (vp === 'all' || cardVp === vp);
                const roleMatch = (role === 'all' || cardRole === role);
                const searchMatch = !search || cardSearch.includes(search);

                if (vpMatch && roleMatch && searchMatch) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            document.getElementById('emptyNotice').style.display = visibleCount === 0 ? 'block' : 'none';
            document.getElementById('countDisplay').textContent = visibleCount;
        }

        function openLightbox(src, title, routePath) {
            document.getElementById('lightboxImg').src = src;
            document.getElementById('lightboxTitle').textContent = title + ' (' + routePath + ')';
            document.getElementById('lightboxNewTab').href = src;
            document.getElementById('lightboxModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox(e) {
            if (e) e.stopPropagation();
            document.getElementById('lightboxModal').classList.remove('active');
            document.getElementById('lightboxImg').src = '';
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLightbox();
        });
    </script>
</body>
</html>`;

    fs.writeFileSync(path.join(outDir, 'index.html'), htmlContent);
}

run().catch(err => {
    console.error('Fatal Error:', err);
    process.exit(1);
});
