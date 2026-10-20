import puppeteer from 'puppeteer';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');
const screenshotsDir = path.resolve(projectRoot, 'screenshots');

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

function imageToBase64(relPath) {
    const fullPath = path.resolve(screenshotsDir, relPath);
    if (!fs.existsSync(fullPath)) {
        console.warn('Image not found:', fullPath);
        return '';
    }
    const ext = path.extname(fullPath).replace('.', '');
    const mime = ext === 'png' ? 'image/png' : 'image/jpeg';
    const data = fs.readFileSync(fullPath).toString('base64');
    return `data:${mime};base64,${data}`;
}

async function generateShowcases() {
    console.log('🎨 MEMULAI GENERASI GAMBAR PRODUK PROMOSI CBT (16:9 & 1:1)...');

    const execPath = findBrowserExecutable();
    const browser = await puppeteer.launch({
        executablePath: execPath,
        headless: 'new',
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--font-render-hinting=none'],
    });

    const imgSiswaExam = imageToBase64('desktop/siswa/03_siswa_ruang_ujian.png');
    const imgGuruMon = imageToBase64('desktop/guru/07_guru_monitoring_ujian.png');
    const imgAdminDash = imageToBase64('desktop/admin/01_admin_dashboard.png');
    const imgMobileExam = imageToBase64('mobile/siswa/03_siswa_ruang_ujian_soal1.png');

    // ==========================================
    // 1. BANNER LANDSCAPE 16:9 (1920 x 1080)
    // ==========================================
    const html16x9 = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            width: 1920px;
            height: 1080px;
            background: #090d16;
            color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            overflow: hidden;
            position: relative;
        }

        /* Background Glows */
        .glow-1 {
            position: absolute;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(15, 118, 110, 0.35) 0%, rgba(9, 13, 22, 0) 70%);
            top: -200px;
            right: 100px;
            pointer-events: none;
        }
        .glow-2 {
            position: absolute;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(30, 64, 175, 0.25) 0%, rgba(9, 13, 22, 0) 70%);
            bottom: -150px;
            left: 200px;
            pointer-events: none;
        }

        .container {
            width: 100%;
            height: 100%;
            padding: 70px 80px;
            display: grid;
            grid-template-columns: 820px 1fr;
            gap: 60px;
            align-items: center;
            position: relative;
            z-index: 10;
        }

        /* Left Content Column */
        .left-col {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(15, 118, 110, 0.25);
            border: 1px solid rgba(20, 184, 166, 0.5);
            padding: 8px 18px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 800;
            color: #2dd4bf;
            letter-spacing: 1px;
            text-transform: uppercase;
            width: fit-content;
            margin-bottom: 24px;
        }

        h1.title {
            font-size: 52px;
            font-weight: 900;
            line-height: 1.15;
            letter-spacing: -1px;
            color: #ffffff;
            margin-bottom: 20px;
        }
        h1.title span.highlight {
            color: #2dd4bf;
        }

        p.desc {
            font-size: 19px;
            line-height: 1.55;
            color: #94a3b8;
            margin-bottom: 36px;
            max-width: 760px;
        }

        /* Feature Cards Grid */
        .features-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 40px;
        }
        .feat-card {
            background: rgba(19, 27, 46, 0.85);
            border: 1px solid rgba(30, 41, 59, 0.9);
            border-radius: 14px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .feat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #0f172a;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .feat-info h4 {
            font-size: 14.5px;
            font-weight: 800;
            color: #f1f5f9;
            margin-bottom: 2px;
        }
        .feat-info p {
            font-size: 12px;
            color: #64748b;
        }

        /* Tech Badges & Guarantee */
        .bottom-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-top: 24px;
            border-top: 1px solid rgba(30, 41, 59, 0.8);
        }
        .tech-pill {
            background: #1e293b;
            border: 1px solid #334155;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 700;
            color: #cbd5e1;
        }
        .included-tag {
            margin-left: auto;
            font-size: 13px;
            font-weight: 700;
            color: #38bdf8;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Right Mockup Showcase Column */
        .right-col {
            position: relative;
            height: 880px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Background Secondary Card (Monitoring Guru) */
        .bg-device {
            position: absolute;
            width: 820px;
            top: 40px;
            right: -80px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 35px 80px -15px rgba(0, 0, 0, 0.85);
            border: 1px solid #334155;
            transform: perspective(1200px) rotateY(-8deg) rotateX(4deg);
            opacity: 0.65;
            filter: brightness(0.75);
        }
        .bg-device img {
            width: 100%;
            display: block;
        }

        /* Main Desktop Card (Ruang Ujian Siswa) */
        .main-device {
            position: absolute;
            width: 860px;
            top: 160px;
            right: 0px;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.95), 0 0 40px rgba(15, 118, 110, 0.35);
            border: 2px solid #0f766e;
            transform: perspective(1200px) rotateY(-5deg) rotateX(2deg);
            z-index: 20;
            background: #020617;
        }
        .device-header {
            background: #0f172a;
            padding: 10px 16px;
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .dot { width: 10px; height: 10px; border-radius: 50%; }
        .dot-red { background: #ef4444; }
        .dot-yellow { background: #f59e0b; }
        .dot-green { background: #10b981; }
        .device-url {
            margin-left: 12px;
            background: #020617;
            padding: 3px 14px;
            border-radius: 6px;
            font-size: 11px;
            color: #64748b;
            font-family: monospace;
        }
        .main-device img {
            width: 100%;
            display: block;
        }

        /* Floating Mobile Frame */
        .mobile-device {
            position: absolute;
            width: 250px;
            bottom: 20px;
            left: -20px;
            border-radius: 36px;
            padding: 10px;
            background: #1e293b;
            border: 3px solid #475569;
            box-shadow: 0 30px 60px -10px rgba(0, 0, 0, 0.9), 0 0 30px rgba(45, 212, 191, 0.25);
            z-index: 30;
            transform: rotate(-3deg);
        }
        .mobile-screen {
            border-radius: 28px;
            overflow: hidden;
            background: #000000;
        }
        .mobile-screen img {
            width: 100%;
            display: block;
        }

        /* Floating Pill Badges */
        .float-badge {
            position: absolute;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(8px);
            border: 1px solid #334155;
            padding: 10px 18px;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 40;
            font-size: 13px;
            font-weight: 800;
        }
        .badge-cheat {
            top: 130px;
            left: 20px;
            color: #f87171;
            border-color: rgba(239, 68, 68, 0.4);
        }
        .badge-katex {
            bottom: 120px;
            right: 40px;
            color: #38bdf8;
            border-color: rgba(56, 189, 248, 0.4);
        }
    </style>
</head>
<body>
    <div class="glow-1"></div>
    <div class="glow-2"></div>

    <div class="container">
        <!-- Kolom Kiri -->
        <div class="left-col">
            <div class="pill-badge">
                <span>⚡ GENERASI BARU 2026</span>
                <span>•</span>
                <span>LARAVEL 13 & LIVEWIRE</span>
            </div>

            <h1 class="title">
                Sistem Ujian CBT<br>
                <span class="highlight">Anti-Curang</span> & Sains
            </h1>

            <p class="desc">
                Platform ujian berbasis komputer modern untuk SD, SMP, SMA, dan SMK. Dilengkapi sistem keamanan anti-cheat ketat berbasis server, formula sains KaTeX matematika & kimia, serta optimasi WebP hemat penyimpanan 80%.
            </p>

            <div class="features-grid">
                <div class="feat-card">
                    <div class="feat-icon">🔒</div>
                    <div class="feat-info">
                        <h4>Anti-Cheat Fullscreen</h4>
                        <p>Kunci attempt di server jika buka tab lain</p>
                    </div>
                </div>

                <div class="feat-card">
                    <div class="feat-icon">📐</div>
                    <div class="feat-info">
                        <h4>Formula KaTeX Sains</h4>
                        <p>Matematika, Fisika, & Reaksi Kimia</p>
                    </div>
                </div>

                <div class="feat-card">
                    <div class="feat-icon">⚡</div>
                    <div class="feat-info">
                        <h4>Auto WebP 82%</h4>
                        <p>Kompresi gambar otomatis, anti lag</p>
                    </div>
                </div>

                <div class="feat-card">
                    <div class="feat-icon">🖨️</div>
                    <div class="feat-info">
                        <h4>Cetak Kartu Massal</h4>
                        <p>Format 3 kolom A4 & PDF per role</p>
                    </div>
                </div>
            </div>

            <div class="bottom-bar">
                <span class="tech-pill">Laravel 13</span>
                <span class="tech-pill">Livewire v4</span>
                <span class="tech-pill">Tailwind CSS</span>
                <span class="tech-pill">MySQL</span>
                <div class="included-tag">
                    <span>📦 Full Source Code + 3 PDF Panduan</span>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (Visual Mockup) -->
        <div class="right-col">
            <!-- Background: Monitoring Guru -->
            <div class="bg-device">
                <img src="${imgGuruMon}" alt="Monitoring Ujian Guru">
            </div>

            <!-- Foreground Utama: Ruang Ujian Siswa -->
            <div class="main-device">
                <div class="device-header">
                    <div class="dot dot-red"></div>
                    <div class="dot dot-yellow"></div>
                    <div class="dot dot-green"></div>
                    <div class="device-url">https://cbt.sekolah.sch.id/siswa/ujian/1/kerjakan</div>
                </div>
                <img src="${imgSiswaExam}" alt="Ruang Ujian Siswa">
            </div>

            <!-- Floating Mobile View -->
            <div class="mobile-device">
                <div class="mobile-screen">
                    <img src="${imgMobileExam}" alt="Ujian Mobile">
                </div>
            </div>

            <!-- Floating Badges -->
            <div class="float-badge badge-cheat">
                <span>🛡️ Anti-Cheat Browser Aktif</span>
            </div>

            <div class="float-badge badge-katex">
                <span>✨ Formula KaTeX Sains Jernih</span>
            </div>
        </div>
    </div>
</body>
</html>`;

    // ==========================================
    // 2. POST SQUARE 1:1 (1080 x 1080)
    // ==========================================
    const html1x1 = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            width: 1080px;
            height: 1080px;
            background: #090d16;
            color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 56px 60px 48px 60px;
            position: relative;
        }

        .glow-top {
            position: absolute;
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, rgba(15, 118, 110, 0.4) 0%, rgba(9, 13, 22, 0) 70%);
            top: -200px;
            left: 50%;
            transform: translateX(-50%);
            pointer-events: none;
        }

        /* Header Area */
        .header {
            text-align: center;
            position: relative;
            z-index: 10;
        }
        .pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(15, 118, 110, 0.25);
            border: 1px solid rgba(20, 184, 166, 0.5);
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 800;
            color: #2dd4bf;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        h1.title {
            font-size: 38px;
            font-weight: 900;
            line-height: 1.2;
            color: #ffffff;
            margin-bottom: 8px;
        }
        h1.title span { color: #2dd4bf; }
        p.subtitle {
            font-size: 15px;
            color: #94a3b8;
            max-width: 760px;
            margin: 0 auto;
        }

        /* Mockup Center Area */
        .mockup-wrap {
            position: relative;
            height: 520px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 20px 0;
            z-index: 10;
        }
        .main-card {
            width: 780px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 35px 80px -15px rgba(0, 0, 0, 0.9), 0 0 40px rgba(15, 118, 110, 0.3);
            border: 2px solid #0f766e;
            background: #020617;
        }
        .card-bar {
            background: #0f172a;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            border-bottom: 1px solid #1e293b;
        }
        .dot { width: 8px; height: 8px; border-radius: 50%; }
        .dot-r { background: #ef4444; }
        .dot-y { background: #f59e0b; }
        .dot-g { background: #10b981; }
        .main-card img { width: 100%; display: block; }

        .phone-card {
            position: absolute;
            width: 190px;
            bottom: -10px;
            right: 60px;
            border-radius: 28px;
            padding: 8px;
            background: #1e293b;
            border: 3px solid #475569;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.9);
            transform: rotate(4deg);
            z-index: 20;
        }
        .phone-card img { width: 100%; border-radius: 22px; display: block; }

        /* Floating Tag */
        .floating-tag {
            position: absolute;
            background: #020617;
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 11.5px;
            font-weight: 800;
            top: 20px;
            left: 60px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.7);
            z-index: 30;
        }

        /* Feature Pills Bottom */
        .features-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            position: relative;
            z-index: 10;
        }
        .pill-box {
            background: #131b2e;
            border: 1px solid #1e293b;
            border-radius: 12px;
            padding: 14px 12px;
            text-align: center;
        }
        .pill-box .icon { font-size: 20px; margin-bottom: 4px; }
        .pill-box h5 { font-size: 12.5px; font-weight: 800; color: #f1f5f9; margin-bottom: 2px; }
        .pill-box p { font-size: 10.5px; color: #64748b; }

        /* Footer Branding */
        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid #1e293b;
            font-size: 12px;
            color: #64748b;
            position: relative;
            z-index: 10;
        }
        .footer strong { color: #cbd5e1; }
    </style>
</head>
<body>
    <div class="glow-top"></div>

    <div class="header">
        <div class="pill-badge">
            <span>✨ LARAVEL 13 • LIVEWIRE • TAILWIND CSS</span>
        </div>
        <h1 class="title">CBT SMART SYSTEM <span>v2.0</span></h1>
        <p class="subtitle">Aplikasi Ujian Berbasis Komputer & Formula Sains Interaktif (SD / SMP / SMA / SMK)</p>
    </div>

    <div class="mockup-wrap">
        <div class="floating-tag">🛡️ Anti-Cheat Fullscreen Paksa</div>
        <div class="main-card">
            <div class="card-bar">
                <div class="dot dot-r"></div>
                <div class="dot dot-y"></div>
                <div class="dot dot-g"></div>
            </div>
            <img src="${imgSiswaExam}" alt="Ruang Ujian Siswa">
        </div>

        <div class="phone-card">
            <img src="${imgMobileExam}" alt="Mobile Ujian">
        </div>
    </div>

    <div class="features-row">
        <div class="pill-box">
            <div class="icon">🔒</div>
            <h5>Anti-Cheat</h5>
            <p>Server Lockdown</p>
        </div>
        <div class="pill-box">
            <div class="icon">📐</div>
            <h5>KaTeX Sains</h5>
            <p>Matematika & Kimia</p>
        </div>
        <div class="pill-box">
            <div class="icon">⚡</div>
            <h5>Auto WebP</h5>
            <p>Hemat 80% Storage</p>
        </div>
        <div class="pill-box">
            <div class="icon">📄</div>
            <h5>3 PDF Panduan</h5>
            <p>Siap Cetak Resmi</p>
        </div>
    </div>

    <div class="footer">
        <span><strong>Full Source Code</strong> • Tanpa Biaya Berlangganan</span>
        <span>Dokumentasi Web & Cetak Kartu Massal A4</span>
    </div>
</body>
</html>`;

    // Render 16:9 Banner
    console.log('⏳ Merender Banner Promosi 16:9 (1920x1080)...');
    const page16x9 = await browser.newPage();
    await page16x9.setViewport({ width: 1920, height: 1080, deviceScaleFactor: 1 });
    await page16x9.setContent(html16x9, { waitUntil: 'networkidle0' });
    const bannerPath = path.join(screenshotsDir, 'promo_banner_16x9.png');
    await page16x9.screenshot({ path: bannerPath, type: 'png' });
    await page16x9.close();
    console.log(`✅ Banner 16:9 Berhasil Dibuat: screenshots/promo_banner_16x9.png`);

    // Render 1:1 Square Feed
    console.log('⏳ Merender Feed Promosi 1:1 (1080x1080)...');
    const page1x1 = await browser.newPage();
    await page1x1.setViewport({ width: 1080, height: 1080, deviceScaleFactor: 1 });
    await page1x1.setContent(html1x1, { waitUntil: 'networkidle0' });
    const feedPath = path.join(screenshotsDir, 'promo_feed_1x1.png');
    await page1x1.screenshot({ path: feedPath, type: 'png' });
    await page1x1.close();
    console.log(`✅ Feed 1:1 Berhasil Dibuat: screenshots/promo_feed_1x1.png`);

    await browser.close();
    console.log('\n🎉 SELURUH GAMBAR PRODUK PROMOSI TELAH SELESAI DIBUAT DENGAN RESOLUSI TINGGI!\n');
}

generateShowcases().catch(err => {
    console.error('Error generating product showcase:', err);
    process.exit(1);
});
