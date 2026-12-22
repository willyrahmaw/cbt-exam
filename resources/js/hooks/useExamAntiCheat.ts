import { useCallback, useEffect, useRef, useState } from 'react';

export function exitFullscreenSafely(): void {
    try {
        const fsEl =
            document.fullscreenElement ||
            (document as unknown as { webkitFullscreenElement?: Element }).webkitFullscreenElement;
        if (!fsEl) return;
        if (document.exitFullscreen) {
            void document.exitFullscreen().catch(() => {});
        }
    } catch {
        // Ignore if browser rejects exiting fullscreen outside active context
    }
}

export function requestFullscreenSafely(): Promise<void> {
    try {
        if (document.documentElement.requestFullscreen) {
            return document.documentElement.requestFullscreen().catch(() => {});
        }
    } catch {
        // Ignore
    }
    return Promise.resolve();
}

interface UseExamAntiCheatOptions {
    enabled: boolean;
    modalOpen: boolean;
    onViolation: (eventType: string, description: string) => void;
    onSilentLog?: (eventType: string, description: string) => void;
    onFullscreenEntered?: () => void;
}

export function useExamAntiCheat({
    enabled,
    modalOpen,
    onViolation,
    onSilentLog,
    onFullscreenEntered,
}: UseExamAntiCheatOptions) {
    const [needsFullscreenPrompt, setNeedsFullscreenPrompt] = useState(false);
    const disarmedRef = useRef(false);
    const hasEnteredFullscreenRef = useRef(false);
    const initializingRef = useRef(true);
    const modalOpenRef = useRef(modalOpen);
    const onViolationRef = useRef(onViolation);
    const onSilentLogRef = useRef(onSilentLog);
    const onFullscreenEnteredRef = useRef(onFullscreenEntered);
    const lastSilentLogRef = useRef<Record<string, number>>({});

    modalOpenRef.current = modalOpen;
    onViolationRef.current = onViolation;
    onSilentLogRef.current = onSilentLog;
    onFullscreenEnteredRef.current = onFullscreenEntered;

    const disarmAndExitFullscreen = useCallback(() => {
        disarmedRef.current = true;
        setNeedsFullscreenPrompt(false);
        exitFullscreenSafely();
    }, []);

    // Silent audit logging untuk klik kanan, copy/cut/paste & shortcut berbahaya
    // Tetap berjalan diam-diam (tanpa notifikasi ke siswa), dibatasi maks 1 log / 5 detik per jenis aksi.
    useEffect(() => {
        const controller = new AbortController();
        const { signal } = controller;

        const isInputFocused = () => {
            const active = document.activeElement;
            if (!active) return false;
            const tag = active.tagName.toLowerCase();
            return tag === 'input' || tag === 'textarea' || (active as HTMLElement).isContentEditable;
        };

        const emitSilentLog = (eventType: string, description: string) => {
            if (disarmedRef.current || !onSilentLogRef.current) return;
            const now = Date.now();
            const last = lastSilentLogRef.current[eventType] ?? 0;
            if (now - last < 5000) return;
            lastSilentLogRef.current[eventType] = now;
            onSilentLogRef.current(eventType, description);
        };

        document.addEventListener(
            'contextmenu',
            (e) => {
                if (enabled && !isInputFocused()) e.preventDefault();
                emitSilentLog('context_menu', 'Siswa menekan klik kanan (Context Menu) di halaman ujian.');
            },
            { signal },
        );

        (['copy', 'cut', 'paste'] as const).forEach((evt) => {
            document.addEventListener(
                evt,
                (e) => {
                    if (enabled && !isInputFocused()) e.preventDefault();
                    emitSilentLog(evt, `Siswa mencoba melakukan aksi ${evt.toUpperCase()} di halaman ujian.`);
                },
                { signal },
            );
        });

        document.addEventListener(
            'keydown',
            (e) => {
                if (disarmedRef.current) return;
                const key = e.key.toLowerCase();
                if (e.key === 'F12') {
                    if (enabled) e.preventDefault();
                    emitSilentLog('dev_tools', 'Siswa menekan tombol F12 (Developer Tools).');
                } else if (e.key === 'PrintScreen') {
                    if (enabled) e.preventDefault();
                    emitSilentLog('print_screen', 'Siswa menekan tombol PrintScreen.');
                } else if (e.ctrlKey && e.shiftKey && ['i', 'j', 'c'].includes(key)) {
                    if (enabled) e.preventDefault();
                    emitSilentLog('dev_tools', `Siswa menekan shortcut Ctrl+Shift+${key.toUpperCase()}.`);
                } else if (e.ctrlKey && key === 'u') {
                    if (enabled) e.preventDefault();
                    emitSilentLog('view_source', 'Siswa menekan shortcut Ctrl+U (View Source).');
                } else if (e.ctrlKey && key === 'p') {
                    if (enabled) e.preventDefault();
                    emitSilentLog('print_attempt', 'Siswa menekan shortcut Ctrl+P (Cetak).');
                } else if (e.ctrlKey && key === 's') {
                    if (enabled) e.preventDefault();
                    emitSilentLog('save_attempt', 'Siswa menekan shortcut Ctrl+S (Simpan halaman).');
                }
            },
            { signal },
        );

        return () => {
            controller.abort();
        };
    }, [enabled]);

    useEffect(() => {
        if (!enabled) return;

        disarmedRef.current = false;
        initializingRef.current = true;
        const controller = new AbortController();
        const { signal } = controller;

        const isFullscreen = () => Boolean(document.fullscreenElement);
        if (isFullscreen()) {
            hasEnteredFullscreenRef.current = true;
        } else {
            setNeedsFullscreenPrompt(true);
        }

        const initTimer = window.setTimeout(() => {
            initializingRef.current = false;
        }, 2500);

        const isInputFocused = () => {
            const el = document.activeElement;
            return Boolean(el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA'));
        };

        const emitViolation = (eventType: string, desc: string) => {
            if (disarmedRef.current || initializingRef.current || modalOpenRef.current) return;
            onViolationRef.current(eventType, desc);
        };

        document.addEventListener(
            'fullscreenchange',
            () => {
                if (isFullscreen()) {
                    const firstTime = !hasEnteredFullscreenRef.current;
                    hasEnteredFullscreenRef.current = true;
                    setNeedsFullscreenPrompt(false);
                    if (firstTime) {
                        onFullscreenEnteredRef.current?.();
                    }
                } else if (!disarmedRef.current && hasEnteredFullscreenRef.current && !initializingRef.current) {
                    emitViolation('fullscreen_exit', 'Siswa keluar dari mode layar penuh (Fullscreen Exit).');
                }
            },
            { signal },
        );

        document.addEventListener(
            'visibilitychange',
            () => {
                if (document.hidden) {
                    emitViolation('tab_hidden', 'Siswa beralih tab atau meminimalkan jendela browser.');
                }
            },
            { signal },
        );

        let blurTimer: number | undefined;
        window.addEventListener(
            'blur',
            () => {
                if (disarmedRef.current || initializingRef.current || modalOpenRef.current) return;
                blurTimer = window.setTimeout(() => {
                    if (!document.hasFocus()) {
                        emitViolation('window_blur', 'Jendela browser kehilangan fokus / membuka aplikasi lain.');
                    }
                }, 900);
            },
            { signal },
        );

        window.addEventListener(
            'focus',
            () => {
                if (blurTimer) window.clearTimeout(blurTimer);
            },
            { signal },
        );

        return () => {
            window.clearTimeout(initTimer);
            if (blurTimer) window.clearTimeout(blurTimer);
            controller.abort();
        };
    }, [enabled]);

    return {
        needsFullscreenPrompt,
        requestFullscreen: () => requestFullscreenSafely(),
        disarmAndExitFullscreen,
    };
}
