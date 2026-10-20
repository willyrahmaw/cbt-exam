import Swal from 'sweetalert2';

/**
 * Anti-Cheat Module untuk CBT System
 * Mendeteksi aktivitas mencurigakan dan melaporkannya ke server secara real-time.
 */
export function initAntiCheat(wire) {
    if (!wire) return;

    let isTerminated = false;
    let initialFullscreenPromptShown = false;
    let hasEnteredFullscreen = false;
    let isInitializing = true;

    // Beri masa tenggang 3 detik saat awal pemuatan halaman untuk stabilisasi browser
    setTimeout(() => {
        isInitializing = false;
    }, 3000);

    // 0. Screen Wake Lock API (Mencegah layar HP mati/sleep otomatis saat ujian)
    let wakeLockSentinel = null;
    async function requestWakeLock() {
        try {
            if ('wakeLock' in navigator && navigator.wakeLock && navigator.wakeLock.request) {
                wakeLockSentinel = await navigator.wakeLock.request('screen');
            }
        } catch (e) {
            // Browser tidak mendukung atau dinonaktifkan sistem hemat baterai
        }
    }
    requestWakeLock();

    // 1. Fullscreen Enforcement
    function requestFullscreen() {
        const docEl = document.documentElement;
        if (docEl.requestFullscreen) {
            return docEl.requestFullscreen().then(() => {
                hasEnteredFullscreen = true;
            });
        } else if (docEl.webkitRequestFullscreen) {
            return docEl.webkitRequestFullscreen().then(() => {
                hasEnteredFullscreen = true;
            });
        } else if (docEl.msRequestFullscreen) {
            return docEl.msRequestFullscreen().then(() => {
                hasEnteredFullscreen = true;
            });
        }
        return Promise.reject('Fullscreen API not supported');
    }

    function isFullscreenActive() {
        return !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
    }

    function enforceFullscreenPrompt() {
        if (isTerminated || isFullscreenActive()) return;

        Swal.fire({
            title: 'Wajib Layar Penuh (Fullscreen)',
            html: '<p class="text-sm text-neutral-600 dark:text-neutral-300 mb-2">Untuk menjaga integritas ujian, Anda wajib mengaktifkan mode layar penuh.</p><p class="text-xs text-amber-600 dark:text-amber-400 font-medium">📱 Tips Mobile: Sematkan Aplikasi (App Pinning) di HP Anda agar tidak sengaja keluar/beralih aplikasi.</p>',
            icon: 'warning',
            confirmButtonText: 'Aktifkan Layar Penuh',
            confirmButtonColor: '#0f766e',
            allowOutsideClick: false,
            allowEscapeKey: false,
        }).then((result) => {
            if (result.isConfirmed) {
                requestFullscreen().catch(() => {
                    // Jika browser memblokir fullscreen tanpa user gesture
                });
            }
        });
    }

    // Auto-prompt fullscreen saat pertama kali dibuka jika belum fullscreen
    setTimeout(() => {
        if (!isFullscreenActive() && !initialFullscreenPromptShown && !isTerminated) {
            initialFullscreenPromptShown = true;
            enforceFullscreenPrompt();
        } else if (isFullscreenActive()) {
            hasEnteredFullscreen = true;
        }
    }, 600);

    // Fungsi pengiriman laporan pelanggaran ke Livewire
    function triggerViolation(eventType, description, payload = {}) {
        if (isTerminated) return;

        // Jangan kirim pelanggaran baru jika dialog SweetAlert sedang aktif
        if (Swal.isVisible && Swal.isVisible()) return;

        wire.recordViolation(eventType, description, payload);
    }

    // Listener peringatan toleransi pelanggaran dari server
    window.addEventListener('anti-cheat:warning', (event) => {
        const data = event.detail ? (Array.isArray(event.detail) ? event.detail[0] : event.detail) : {};

        Swal.fire({
            title: `⚠️ Peringatan Pelanggaran (${data.count} dari ${data.max})`,
            html: `<div class="text-left text-sm text-neutral-700 dark:text-neutral-300">
                <p class="mb-2">Terdeteksi: <strong class="text-neutral-900 dark:text-white">${data.description}</strong></p>
                <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs">
                    <strong>Peringatan Sistem:</strong> Anda terdeteksi keluar dari layar ujian. Tindakan ini dicatat ke log pengawas. 
                    Jika Anda melanggar <strong>${data.sisa} kali lagi</strong>, sesi ujian Anda akan <strong>otomatis ditutup</strong> dan dibatalkan!
                </div>
            </div>`,
            icon: 'warning',
            confirmButtonText: 'Saya Mengerti & Lanjutkan Ujian',
            confirmButtonColor: '#0f766e',
            allowOutsideClick: false,
            allowEscapeKey: false,
        }).then(() => {
            isTerminated = false;
            requestFullscreen().catch(() => {});
        });
    });

    // Listener penutupan ujian saat batas pelanggaran habis
    window.addEventListener('anti-cheat:terminated', (event) => {
        isTerminated = true;
        const data = event.detail ? (Array.isArray(event.detail) ? event.detail[0] : event.detail) : {};

        Swal.fire({
            title: '⛔ Ujian Dihentikan!',
            html: `<div class="text-left text-sm text-neutral-700 dark:text-neutral-300">
                <p class="mb-2">Terdeteksi: <strong class="text-neutral-900 dark:text-white">${data.description}</strong></p>
                <div class="p-3 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-xs">
                    <strong>Batas Pelanggaran Habis:</strong> Sesi ujian Anda telah resmi ditutup oleh sistem anti-cheat. Seluruh jawaban yang sempat Anda pilih telah disimpan. Silakan hubungi pengawas ruang untuk meminta token baru jika diizinkan.
                </div>
            </div>`,
            icon: 'error',
            confirmButtonText: 'Tutup & Kembali ke Lobi Ujian',
            confirmButtonColor: '#dc2626',
            allowOutsideClick: false,
            allowEscapeKey: false,
        }).then(() => {
            if (data.redirectUrl) {
                window.location.href = data.redirectUrl;
            }
        });
    });

    // Helper pendeteksi elemen input aktif (mencegah false-positive saat keyboard HP terbuka)
    function isInputFocused() {
        const el = document.activeElement;
        return el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.isContentEditable);
    }

    // 2. Deteksi Keluar Fullscreen (Hanya dipicu jika sudah pernah masuk fullscreen)
    document.addEventListener('fullscreenchange', () => {
        if (isFullscreenActive()) {
            hasEnteredFullscreen = true;
        } else if (!isTerminated && hasEnteredFullscreen && !isInitializing) {
            triggerViolation('fullscreen_exit', 'Siswa keluar dari mode layar penuh (Fullscreen Exit).', {
                timestamp: new Date().toISOString()
            });
        }
    });

    // 3. Deteksi Layar Terbelah (Split Screen / Multi-Window di Mobile)
    const isMobileDevice = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.matchMedia('(max-width: 1024px)').matches;
    const initialScreenHeight = window.screen.availHeight || window.innerHeight;
    const initialScreenWidth = window.screen.availWidth || window.innerWidth;
    let resizeTimer = null;

    window.addEventListener('resize', () => {
        if (isTerminated || isInitializing) return;

        // Abaikan resize jika keyboard virtual HP sedang terbuka (fokus di input/textarea)
        if (isInputFocused()) return;

        if (isMobileDevice) {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (isTerminated || isInputFocused()) return;

                const currentHeight = window.innerHeight;
                const currentWidth = window.innerWidth;
                const heightRatio = currentHeight / (window.screen.availHeight || initialScreenHeight);
                const widthRatio = currentWidth / (window.screen.availWidth || initialScreenWidth);

                // Jika tinggi viewport menyusut lebih dari 35% atau lebar menyusut drastis tanpa ada input aktif
                // menandakan mode split screen (layar terbelah) atau floating window aktif
                if (heightRatio < 0.65 || widthRatio < 0.70) {
                    triggerViolation('split_screen', 'Siswa mengaktifkan mode layar terbelah (Split Screen / Multi-Window).', {
                        currentHeight,
                        currentWidth,
                        screenHeight: window.screen.availHeight,
                        screenWidth: window.screen.availWidth,
                        timestamp: new Date().toISOString()
                    });
                }
            }, 800);
        }
    });

    // 4. Deteksi Visibility Change (Pindah Tab / Minimize Browser / Switch App)
    document.addEventListener('visibilitychange', () => {
        if (!isTerminated && !isInitializing && document.hidden) {
            triggerViolation('tab_hidden', 'Siswa beralih tab atau meminimalkan jendela browser.', {
                timestamp: new Date().toISOString()
            });
        } else if (document.visibilityState === 'visible' && !isTerminated) {
            requestWakeLock();
        }
    });

    // 4. Deteksi Window Blur (Fokus Hilang / Berpindah Aplikasi)
    let blurTimeout = null;
    window.addEventListener('blur', () => {
        if (isTerminated || isInitializing) return;

        // Jangan picu pelanggaran jika dialog SweetAlert2 sedang aktif
        if (Swal.isVisible && Swal.isVisible()) return;

        // Beri toleransi 1500ms untuk mencegah false-positive pada interaksi input/focus sistem operasi
        blurTimeout = setTimeout(() => {
            if (!document.hasFocus() && !isTerminated && !(Swal.isVisible && Swal.isVisible())) {
                triggerViolation('window_blur', 'Jendela browser kehilangan fokus / membuka aplikasi lain.', {
                    timestamp: new Date().toISOString()
                });
            }
        }, 1500);
    });

    window.addEventListener('focus', () => {
        if (blurTimeout) {
            clearTimeout(blurTimeout);
        }
    });

    // 5. Blokir Klik Kanan (Context Menu)
    document.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        wire.logActivity('context_menu', 'Mencoba membuka menu klik kanan (Context Menu diblokir).');
        return false;
    });

    // 6. Blokir Copy, Cut, Paste
    ['copy', 'cut', 'paste'].forEach((eventName) => {
        document.addEventListener(eventName, (e) => {
            e.preventDefault();
            wire.logActivity(eventName, `Mencoba melakukan tindakan ${eventName.toUpperCase()} teks.`);
            return false;
        });
    });

    // 7. Blokir Shortcut Berbahaya (F12, Inspect Element, Print, View Source)
    document.addEventListener('keydown', (e) => {
        const isCtrl = e.ctrlKey || e.metaKey;
        const isShift = e.shiftKey;
        const key = e.key;

        // F12 Developer Tools
        if (key === 'F12') {
            e.preventDefault();
            triggerViolation('dev_tools', 'Mencoba membuka Developer Tools (F12).');
            return false;
        }

        // Print Screen
        if (key === 'PrintScreen') {
            e.preventDefault();
            wire.logActivity('print_screen', 'Mencoba mengambil tangkapan layar (PrintScreen).');
            return false;
        }

        // Ctrl + Shift + I/J/C (Developer Tools)
        if (isCtrl && isShift && ['I', 'i', 'J', 'j', 'C', 'c'].includes(key)) {
            e.preventDefault();
            triggerViolation('dev_tools', `Mencoba membuka Developer Tools shortcut (Ctrl+Shift+${key.toUpperCase()}).`);
            return false;
        }

        // Ctrl + U (View Source)
        if (isCtrl && (key === 'U' || key === 'u')) {
            e.preventDefault();
            wire.logActivity('view_source', 'Mencoba melihat kode sumber halaman (Ctrl+U).');
            return false;
        }

        // Ctrl + P (Print)
        if (isCtrl && (key === 'P' || key === 'p')) {
            e.preventDefault();
            wire.logActivity('print_attempt', 'Mencoba mencetak halaman ujian (Ctrl+P).');
            return false;
        }

        // Ctrl + S (Save Page)
        if (isCtrl && (key === 'S' || key === 's')) {
            e.preventDefault();
            wire.logActivity('save_page', 'Mencoba menyimpan halaman ujian (Ctrl+S).');
            return false;
        }
    });

    return {
        requestFullscreen,
        isTerminated: () => isTerminated
    };
}

// Daftarkan ke window agar dapat dipanggil dari Alpine / Blade
window.initAntiCheat = initAntiCheat;
if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('anticheat:ready'));
}
