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
    onFullscreenEntered?: () => void;
}

export function useExamAntiCheat({
    enabled,
    modalOpen,
    onViolation,
    onFullscreenEntered,
}: UseExamAntiCheatOptions) {
    const [needsFullscreenPrompt, setNeedsFullscreenPrompt] = useState(false);
    const disarmedRef = useRef(false);
    const hasEnteredFullscreenRef = useRef(false);
    const initializingRef = useRef(true);
    const modalOpenRef = useRef(modalOpen);
    const onViolationRef = useRef(onViolation);
    const onFullscreenEnteredRef = useRef(onFullscreenEntered);

    modalOpenRef.current = modalOpen;
    onViolationRef.current = onViolation;
    onFullscreenEnteredRef.current = onFullscreenEntered;

    const disarmAndExitFullscreen = useCallback(() => {
        disarmedRef.current = true;
        setNeedsFullscreenPrompt(false);
        exitFullscreenSafely();
    }, []);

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

        document.addEventListener(
            'contextmenu',
            (e) => {
                if (!isInputFocused()) e.preventDefault();
            },
            { signal },
        );

        (['copy', 'cut', 'paste'] as const).forEach((evt) => {
            document.addEventListener(
                evt,
                (e) => {
                    if (!isInputFocused()) e.preventDefault();
                },
                { signal },
            );
        });

        document.addEventListener(
            'keydown',
            (e) => {
                if (disarmedRef.current) return;
                const key = e.key.toLowerCase();
                if (
                    e.key === 'F12' ||
                    e.key === 'PrintScreen' ||
                    (e.ctrlKey && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
                    (e.ctrlKey && ['u', 's', 'p'].includes(key))
                ) {
                    e.preventDefault();
                }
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
