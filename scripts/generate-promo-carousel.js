import puppeteer from 'puppeteer';
import fs from 'fs';
import path from 'path';
import { fileURLToPath, pathToFileURL } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');
const promoHtmlPath = path.resolve(projectRoot, 'docs/promo.html');
const outDir = path.resolve(projectRoot, 'screenshots/promo');

const SLIDE_FILENAMES = [
    '01_hero.png',
    '02_soal_dinamis.png',
    '03_bank_soal_katex_mulok.png',
    '04_import_word_docx.png',
    '05_anti_cheat_proktor.png',
    '06_cetak_administrasi_a4.png',
    '07_demo_whatsapp_cta.png',
];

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

async function main() {
    if (!fs.existsSync(promoHtmlPath)) {
        throw new Error(`Tidak ditemukan: ${promoHtmlPath}`);
    }

    fs.mkdirSync(outDir, { recursive: true });

    const browser = await puppeteer.launch({
        executablePath: findBrowserExecutable(),
        headless: 'new',
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--font-render-hinting=none'],
    });

    try {
        const page = await browser.newPage();
        await page.setViewport({ width: 540, height: 675, deviceScaleFactor: 2 });
        await page.goto(pathToFileURL(promoHtmlPath).href, { waitUntil: 'load' });

        await page.addStyleTag({
            content: `
                body { padding: 0 !important; background: #ffffff !important; }
                .wrap { max-width: none !important; margin: 0 !important; }
                .topbar, .nav-bar, .caption-drawer, .demo-btn { display: none !important; }
                .stage { gap: 0 !important; }
                .card-frame {
                    width: 540px !important;
                    max-width: 540px !important;
                    height: 675px !important;
                    border: 0 !important;
                    border-top: 6px solid #0f766e !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                }
                .card-inner { padding: 40px 38px 34px !important; }
                .slide-title { font-size: 29px !important; }
                .slide-lead { font-size: 14.5px !important; }
                .point-title { font-size: 14px !important; }
                .point-desc { font-size: 13px !important; }
            `,
        });

        for (let i = 0; i < SLIDE_FILENAMES.length; i++) {
            await page.evaluate((idx) => window.goSlide(idx), i);
            await new Promise((r) => setTimeout(r, 80));

            const outPath = path.join(outDir, SLIDE_FILENAMES[i]);
            await page.screenshot({ path: outPath, type: 'png' });
            console.log(`Generated ${SLIDE_FILENAMES[i]}`);
        }
    } finally {
        await browser.close();
    }
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});
