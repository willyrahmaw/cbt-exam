import Swal from 'sweetalert2';

export function exitFullscreenSafely() {
    try {
        const fsEl =
            document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.mozFullScreenElement ||
            document.msFullscreenElement;

        if (!fsEl) return Promise.resolve();

        if (document.exitFullscreen) {
            return document.exitFullscreen().catch(() => {});
        } else if (document.webkitExitFullscreen) {
            return Promise.resolve(document.webkitExitFullscreen());
        } else if (document.mozCancelFullScreen) {
            return Promise.resolve(document.mozCancelFullScreen());
        } else if (document.msExitFullscreen) {
            return Promise.resolve(document.msExitFullscreen());
        }
    } catch (e) {
        // Abaikan jika browser menolak keluar fullscreen di luar konteks aktif
    }
    return Promise.resolve();
}

/**
 * Anti-Cheat Module untuk CBT System
 * Mendeteksi aktivitas mencurigakan dan melaporkannya ke server secara real-time.
 */
export function initAntiCheat(wire) {
    if (!wire) return;

    const controller = new AbortController();
    const { signal } = controller;

    let isTerminated = false;
    let initialFullscreenPromptShown = false;
    let hasEnteredFullscreen = false;
    let isInitializing = true;
    let wakeLockSentinel = null;
    let resizeTimer = null;
    let blurTimeout = null;
    let touchCancelResetTimer = null;
    let focusHeartbeatInterval = null;

    function cleanupAntiCheat({ exitFullscreen = true } = {}) {
        if (isTerminated && !exitFullscreen) return;
        isTerminated = true;

        clearTimeout(resizeTimer);
        clearTimeout(blurTimeout);
        clearTimeout(touchCancelResetTimer);
        if (focusHeartbeatInterval) {
            clearInterval(focusHeartbeatInterval);
            focusHeartbeatInterval = null;
        }

        controller.abort();

        if (wakeLockSentinel && typeof wakeLockSentinel.release === 'function') {
            wakeLockSentinel.release().catch(() => {});
            wakeLockSentinel = null;
        }

        if (typeof window !== 'undefined') {
            window._cbtAntiCheatStarted = false;
            window._cbtActiveAntiCheatCleanup = null;
        }

        if (exitFullscreen) {
            exitFullscreenSafely();
        }
    }

    if (typeof window !== 'undefined') {
        window._cbtActiveAntiCheatCleanup = cleanupAntiCheat;
    }

    // Beri masa tenggang 3 detik saat awal pemuatan halaman untuk stabilisasi browser
    setTimeout(() => {
        isInitializing = false;
    }, 3000);

    // 0. Screen Wake Lock API (Mencegah layar HP mati/sleep otomatis saat ujian)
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
    }, { signal });

    // Listener selesai ujian atau navigasi keluar halaman ujian -> matikan proteksi & keluar fullscreen
    window.addEventListener('exam:finished', () => {
        cleanupAntiCheat({ exitFullscreen: true });
    }, { signal });

    document.addEventListener('livewire:navigating', () => {
        cleanupAntiCheat({ exitFullscreen: true });
    }, { signal });

    // Listener penutupan ujian saat batas pelanggaran habis
    window.addEventListener('anti-cheat:terminated', (event) => {
        cleanupAntiCheat({ exitFullscreen: true });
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
    }, { signal });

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
    }, { signal });

    // 3. Deteksi Layar Terbelah & Jendela Bebas (Split Screen / Pop-up View / Multi-Window di Mobile)
    const isMobileDevice = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.matchMedia('(max-width: 1024px)').matches;
    const initialScreenHeight = window.screen.availHeight || window.innerHeight;
    const initialScreenWidth = window.screen.availWidth || window.innerWidth;

    function checkViewportDimensions() {
        if (isTerminated || isInitializing || isInputFocused()) return;

        const currentHeight = window.innerHeight;
        const currentWidth = window.innerWidth;
        const baseHeight = window.screen.availHeight || initialScreenHeight;
        const baseWidth = window.screen.availWidth || initialScreenWidth;

        const heightRatio = currentHeight / baseHeight;
        const widthRatio = currentWidth / baseWidth;

        // Jika tinggi viewport menyusut lebih dari 35% atau lebar menyusut drastis tanpa ada input aktif
        // menandakan mode split screen (layar terbelah) atau pop-up floating window aktif
        if (heightRatio < 0.65 || widthRatio < 0.70) {
            triggerViolation('split_screen', 'Siswa mengaktifkan mode layar terbelah (Split Screen) atau jendela pop-up bebas.', {
                currentHeight,
                currentWidth,
                baseHeight,
                baseWidth,
                timestamp: new Date().toISOString()
            });
        }
    }

    window.addEventListener('resize', () => {
        if (isTerminated || isInitializing || isInputFocused()) return;

        if (isMobileDevice) {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(checkViewportDimensions, 700);
        }
    }, { signal });

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', () => {
            if (isTerminated || isInitializing || isInputFocused()) return;
            if (isMobileDevice) {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(checkViewportDimensions, 700);
            }
        }, { signal });
    }

    // 4. Deteksi Visibility Change (Pindah Tab / Minimize Browser / Switch App)
    document.addEventListener('visibilitychange', () => {
        if (!isTerminated && !isInitializing && document.hidden) {
            triggerViolation('tab_hidden', 'Siswa beralih tab atau meminimalkan jendela browser.', {
                timestamp: new Date().toISOString()
            });
        } else if (document.visibilityState === 'visible' && !isTerminated) {
            requestWakeLock();
        }
    }, { signal });

    // 4a. Deteksi Window Blur & Jendela Mengambang (Floating Window / Pop-up Overlay di HP)
    window.addEventListener('blur', () => {
        if (isTerminated || isInitializing) return;

        // Jangan picu pelanggaran jika dialog SweetAlert2 sedang aktif
        if (Swal.isVisible && Swal.isVisible()) return;

        // Toleransi 1000ms untuk memvalidasi hilangnya fokus ke aplikasi lain atau jendela mengambang
        blurTimeout = setTimeout(() => {
            if (!document.hasFocus() && !isTerminated && !(Swal.isVisible && Swal.isVisible())) {
                const eventType = isMobileDevice ? 'floating_overlay' : 'window_blur';
                const desc = isMobileDevice
                    ? 'Terdeteksi interaksi pada aplikasi mengambang (Floating Window / Pop-up View) atau beralih aplikasi di HP.'
                    : 'Jendela browser kehilangan fokus / membuka aplikasi lain.';

                triggerViolation(eventType, desc, {
                    isMobile: isMobileDevice,
                    timestamp: new Date().toISOString()
                });
            }
        }, 1000);
    }, { signal });

    window.addEventListener('focus', () => {
        if (blurTimeout) {
            clearTimeout(blurTimeout);
        }
    }, { signal });

    // 4b. Active Focus Heartbeat (Mendeteksi sentuhan pada jendela overlay/mengambang yang tidak memicu blur seketika)
    let unfocusedTicks = 0;
    focusHeartbeatInterval = setInterval(() => {
        if (isTerminated) {
            clearInterval(focusHeartbeatInterval);
            return;
        }

        if (isInitializing) return;
        if (Swal.isVisible && Swal.isVisible()) return;
        if (document.hidden) return; // ditangani oleh visibilitychange

        if (!document.hasFocus() && !isInputFocused()) {
            unfocusedTicks++;
            if (unfocusedTicks >= 2) { // 2 detik berturut-turut tanpa fokus layar ujian
                unfocusedTicks = 0;
                const eventType = isMobileDevice ? 'floating_overlay' : 'window_blur';
                const desc = isMobileDevice
                    ? 'Terdeteksi interaksi pada aplikasi mengambang (Floating Window / Overlay) di atas layar ujian.'
                    : 'Hilangnya fokus aktif jendela ujian secara terus-menerus.';

                triggerViolation(eventType, desc, {
                    isMobile: isMobileDevice,
                    unfocusedDuration: '2s+',
                    timestamp: new Date().toISOString()
                });
            }
        } else {
            unfocusedTicks = 0;
        }
    }, 1000);

    // 4c. Deteksi Intersepsi Sentuhan Berulang oleh Overlay Sistem Operasi
    let touchCancelCount = 0;
    document.addEventListener('touchcancel', () => {
        if (isTerminated || isInitializing || (Swal.isVisible && Swal.isVisible())) return;
        touchCancelCount++;
        clearTimeout(touchCancelResetTimer);
        touchCancelResetTimer = setTimeout(() => {
            touchCancelCount = 0;
        }, 3000);

        // Jika sentuhan dibatalkan 3x berturut-turut oleh gesture sidebar / overlay dock HP
        if (touchCancelCount >= 3) {
            touchCancelCount = 0;
            triggerViolation('floating_overlay', 'Terdeteksi interaksi gesture sidebar / overlay aplikasi sistem operasi.', {
                touchCancelCount: 3,
                timestamp: new Date().toISOString()
            });
        }
    }, { passive: true, signal });

    // 5. Blokir Klik Kanan (Context Menu)
    document.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        wire.logActivity('context_menu', 'Mencoba membuka menu klik kanan (Context Menu diblokir).');
        return false;
    }, { signal });

    // 6. Blokir Copy, Cut, Paste
    ['copy', 'cut', 'paste'].forEach((eventName) => {
        document.addEventListener(eventName, (e) => {
            e.preventDefault();
            wire.logActivity(eventName, `Mencoba melakukan tindakan ${eventName.toUpperCase()} teks.`);
            return false;
        }, { signal });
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
    }, { signal });

    return {
        requestFullscreen,
        cleanup: cleanupAntiCheat,
        isTerminated: () => isTerminated
    };
}

// Daftarkan ke window agar dapat dipanggil dari Alpine / Blade
window.initAntiCheat = initAntiCheat;
window.exitExamFullscreen = function () {
    if (typeof window._cbtActiveAntiCheatCleanup === 'function') {
        window._cbtActiveAntiCheatCleanup({ exitFullscreen: true });
    } else {
        exitFullscreenSafely();
    }
};
if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('anticheat:ready'));
}
