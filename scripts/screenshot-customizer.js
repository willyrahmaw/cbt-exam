import puppeteer from 'puppeteer';
import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');

const args = process.argv.slice(2).reduce((acc, arg) => {
    const [key, value] = arg.replace(/^--/, '').split('=');
    acc[key] = value !== undefined ? value : true;
    return acc;
}, {});

const BASE_URL = args.url || process.env.APP_URL || 'http://127.0.0.1:8000';
const OUT_DIR = path.resolve(projectRoot, args.out || 'screenshots/customizer');
const VIEWPORT = {
    width: 1440,
    height: 900,
    deviceScaleFactor: 2,
    isMobile: false,
    hasTouch: false,
};

let dbData = {};
try {
    const rawData = execSync('php scripts/prepare-data.php', { cwd: projectRoot }).toString();
    dbData = JSON.parse(rawData);
} catch {
    dbData = {
        admin: { email: 'admin@cbt.com', password: 'password' },
        guru: { email: 'guru.matematika@cbt.com', password: 'password' },
        siswa: { email: 'siswa1@cbt.com', password: 'password' },
    };
}

const PRESETS = [
    {
        file: '01_admin_floating_edukasi_tajam_light.png',
        role: 'admin',
        route: '/admin/dashboard',
        title: 'Model 1: Floating Glass + Latar Edukasi + Sudut Tajam (0px) + Terang',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'sharp', collapsed: 'false', theme: 'light' },
    },
    {
        file: '02_admin_docked_grid_minimalis_light.png',
        role: 'admin',
        route: '/admin/dashboard',
        title: 'Model 2: Docked Tetap + Grid Buku + Minimalis (8px) + Terang',
        prefs: { sidebarMode: 'docked', navbarMode: 'docked', bgMode: 'grid', radiusMode: 'subtle', collapsed: 'false', theme: 'light' },
    },
    {
        file: '03_admin_floating_edukasi_modern_dark.png',
        role: 'admin',
        route: '/admin/dashboard',
        title: 'Model 3: Floating Glass + Latar Edukasi + Modern (16px) + Gelap',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'smooth', collapsed: 'false', theme: 'dark' },
    },
    {
        file: '04_admin_ringkas_polos_bulat_light.png',
        role: 'admin',
        route: '/admin/dashboard',
        title: 'Model 4: Sidebar Ringkas (Ikon) + Kanvas Polos + Ekstra Bulat (24px)',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'clean', radiusMode: 'pill', collapsed: 'true', theme: 'light' },
    },
    {
        file: '05_customizer_drawer_admin_terbuka.png',
        role: 'admin',
        route: '/admin/dashboard',
        title: 'Panel Drawer Kustomisasi Tampilan (Mode Floating Terang)',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'sharp', collapsed: 'false', theme: 'light' },
        openCustomizer: true,
    },
    {
        file: '06_customizer_drawer_dark_mode.png',
        role: 'admin',
        route: '/admin/dashboard',
        title: 'Panel Drawer Kustomisasi Tampilan (Mode Gelap + Modern 16px)',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'smooth', collapsed: 'false', theme: 'dark' },
        openCustomizer: true,
    },
    {
        file: '07_admin_monitoring_table_tajam.png',
        role: 'admin',
        route: '/admin/monitoring',
        title: 'Tabel Modern & Kartu Stat (Sudut Tajam 0px + Breadcrumb)',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'sharp', collapsed: 'false', theme: 'light' },
    },
    {
        file: '08_guru_dashboard_modern_dark.png',
        role: 'guru',
        route: '/guru/dashboard',
        title: 'Portal Guru: Welcome Banner Teal + Modern (16px) + Dark Mode',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'smooth', collapsed: 'false', theme: 'dark' },
    },
    {
        file: '09_guru_bank_soal_docked_minimalis.png',
        role: 'guru',
        route: '/guru/soal',
        title: 'Bank Soal Guru: Sidebar Tetap + Minimalis (8px) + Latar Edukasi',
        prefs: { sidebarMode: 'docked', navbarMode: 'docked', bgMode: 'education', radiusMode: 'subtle', collapsed: 'false', theme: 'light' },
    },
    {
        file: '10_siswa_dashboard_bulat_edukasi.png',
        role: 'siswa',
        route: '/siswa/dashboard',
        title: 'Portal Siswa: Hero Banner Emerald + Ekstra Bulat (24px) + Edukasi',
        prefs: { sidebarMode: 'floating', navbarMode: 'floating', bgMode: 'education', radiusMode: 'pill', collapsed: 'false', theme: 'light' },
    },
];

function findBrowserExecutable() {
    const candidates = [
        process.env.PUPPETEER_EXECUTABLE_PATH,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    ].filter(Boolean);

    return candidates.find((p) => fs.existsSync(p));
}

async function performLogin(page, email, password) {
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle2' });
    await new Promise((r) => setTimeout(r, 500));

    await page.type('input[type="text"], input[type="email"], input[name="login"]', email);
    await page.type('input[type="password"]', password);

    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 15000 }).catch(() => {}),
        page.click('button[type="submit"]'),
    ]);

    await new Promise((r) => setTimeout(r, 700));
}

async function applyPreferences(page, prefs) {
    await page.evaluate((p) => {
        localStorage.setItem('cbt_sidebar_mode', p.sidebarMode);
        localStorage.setItem('cbt_navbar_mode', p.navbarMode);
        localStorage.setItem('cbt_bg_mode', p.bgMode);
        localStorage.setItem('cbt_radius_mode', p.radiusMode);
        localStorage.setItem('cbt_sidebar_collapsed', p.collapsed);
        localStorage.setItem('cbt_theme', p.theme);
    }, prefs);
}

function writeHtmlIndex(results) {
    const html = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Preset Customizer - CBT System</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #f8fafc; padding: 24px; }
        h1 { margin: 0 0 6px; font-size: 22px; }
        p.sub { margin: 0 0 24px; color: #94a3b8; font-size: 14px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(420px, 1fr)); gap: 20px; }
        .card { background: #1e293b; border: 1px solid #334155; overflow: hidden; }
        .card img { width: 100%; display: block; border-bottom: 1px solid #334155; }
        .meta { padding: 14px 16px; }
        .meta h3 { margin: 0 0 6px; font-size: 14px; color: #fff; }
        .tags { display: flex; flex-wrap: wrap; gap: 6px; }
        .tag { font-size: 11px; padding: 3px 8px; background: #0f172a; border: 1px solid #334155; color: #cbd5e1; font-family: monospace; }
    </style>
</head>
<body>
    <h1>Galeri Model Customizer CBT (${results.length} Preset)</h1>
    <p class="sub">Kombinasi Floating/Docked Sidebar &amp; Navbar, Sudut Kartu (0px–24px), Latar Edukasi/Grid/Polos, dan Terang/Gelap.</p>
    <div class="grid">
        ${results.map((r) => `
        <div class="card">
            <a href="${r.file}" target="_blank"><img src="${r.file}" alt="${r.title}" loading="lazy"></a>
            <div class="meta">
                <h3>${r.title}</h3>
                <div class="tags">
                    <span class="tag">${r.role}</span>
                    <span class="tag">${r.prefs.sidebarMode}/${r.prefs.navbarMode}</span>
                    <span class="tag">bg:${r.prefs.bgMode}</span>
                    <span class="tag">radius:${r.prefs.radiusMode}</span>
                    <span class="tag">${r.prefs.theme}</span>
                </div>
            </div>
        </div>`).join('')}
    </div>
</body>
</html>`;

    fs.writeFileSync(path.join(OUT_DIR, 'index.html'), html);
}

async function run() {
    fs.mkdirSync(OUT_DIR, { recursive: true });
    const executablePath = findBrowserExecutable();
    const browser = await puppeteer.launch({
        headless: 'new',
        executablePath,
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--window-size=1440,900'],
    });

    const captured = [];
    for (const role of ['admin', 'guru', 'siswa']) {
        const items = PRESETS.filter((p) => p.role === role);
        if (items.length === 0) continue;

        const context = await browser.createBrowserContext();
        const page = await context.newPage();
        await page.setViewport(VIEWPORT);

        const cred = dbData[role];
        console.log(`\n🔐 Login role ${role.toUpperCase()} (${cred.email})...`);
        await performLogin(page, cred.email, cred.password);

        for (const item of items) {
            process.stdout.write(`  📸 ${item.file} ... `);
            await applyPreferences(page, item.prefs);
            await page.goto(`${BASE_URL}${item.route}`, { waitUntil: 'networkidle2' });
            await new Promise((r) => setTimeout(r, 900));

            if (item.openCustomizer) {
                await page.click('button[aria-label="Kustomisasi Tampilan"]');
                await new Promise((r) => setTimeout(r, 500));
            }

            const outPath = path.join(OUT_DIR, item.file);
            await page.screenshot({ path: outPath, fullPage: false });
            captured.push(item);
            console.log('✅');
        }

        await context.close();
    }

    await browser.close();
    writeHtmlIndex(captured);
    console.log(`\n🎉 Selesai! ${captured.length} screenshot preset customizer disimpan di: ${OUT_DIR}`);
}

run().catch((err) => {
    console.error('❌ Error:', err);
    process.exit(1);
});
