import { Head } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    BookOpen,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    Clock,
    Eraser,
    Flag,
    Grid,
    Keyboard,
    Maximize,
    Megaphone,
    Moon,
    Send,
    Shield,
    Sun,
    Wifi,
    WifiOff,
    X,
} from 'lucide-react';
import { KatexText } from '../../../components/KatexText';
import { QuestionRenderer } from '../../../components/QuestionRenderer';
import { useExamAntiCheat } from '../../../hooks/useExamAntiCheat';
import {
    postJson,
    readOfflineQueue,
    writeOfflineQueue,
    type ClientAnswerState,
    type ViolationResponse,
} from '../../../lib/examApi';
import type { ExamAnnouncement, ExamPageProps } from '../../../types/exam';

function formatTimer(sec: number): string {
    if (sec <= 0) return '00:00:00';
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    return [h, m, s].map((v) => String(v).padStart(2, '0')).join(':');
}

function isAnswered(ans?: ClientAnswerState): boolean {
    if (!ans) return false;
    return (
        ans.selected_opsi_ids.length > 0 ||
        ans.jawaban_teks.trim() !== '' ||
        Object.keys(ans.selected_pairs).length > 0 ||
        Object.keys(ans.multi_match_selections).length > 0 ||
        Object.keys(ans.matrix_selections).length > 0
    );
}

const FONT_CLASSES = ['text-sm', 'text-base', 'text-lg'] as const;

const TIPE_LABELS: Record<string, string> = {
    pilihan_ganda: 'Pilihan Ganda',
    pilihan_ganda_kompleks: 'PG Kompleks',
    benar_salah: 'Benar / Salah',
    matrik_benar_salah: 'Matrik Benar/Salah',
    pg_kategori: 'PG Kategori',
    klasifikasi: 'Klasifikasi',
    mengurutkan: 'Mengurutkan',
    penjodohan: 'Penjodohan',
    penjodohan_banyak: 'Penjodohan Banyak',
    isian_singkat: 'Isian Singkat',
    isian_angka: 'Isian Angka',
    essay: 'Uraian / Essay',
};

export default function Kerjakan({
    attempt,
    ujian,
    student,
    questions,
    initialAnswers,
    pengumuman: initialPengumuman,
    endpoints,
}: ExamPageProps) {
    const [currentIdx, setCurrentIdx] = useState(0);
    const [answers, setAnswers] = useState<Record<number, ClientAnswerState>>(() => {
        const queued = readOfflineQueue(attempt.id);
        return { ...initialAnswers, ...queued };
    });

    const [fontScale, setFontScale] = useState<0 | 1 | 2>(1);
    const [isDark, setIsDark] = useState(() =>
        typeof document !== 'undefined' && document.documentElement.classList.contains('dark'),
    );
    const [isOnline, setIsOnline] = useState(() =>
        typeof navigator !== 'undefined' ? navigator.onLine : true,
    );
    const [syncState, setSyncState] = useState<'idle' | 'saving' | 'saved' | 'queued'>('idle');
    const [mobileNavOpen, setMobileNavOpen] = useState(false);
    const [wacanaOpen, setWacanaOpen] = useState(true);
    const [submitModalOpen, setSubmitModalOpen] = useState(false);
    const [shortcutModalOpen, setShortcutModalOpen] = useState(false);
    const [navFilter, setNavFilter] = useState<'all' | 'unanswered' | 'ragu'>('all');
    const [announcement, setAnnouncement] = useState<ExamAnnouncement | null>(initialPengumuman);
    const [announcementDismissedId, setAnnouncementDismissedId] = useState<number | null>(null);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [zoomImage, setZoomImage] = useState<{ src: string; title: string } | null>(null);
    const [violationAlert, setViolationAlert] = useState<{
        description: string;
        sisa: number;
        max: number;
    } | null>(null);

    // Wall-clock synced countdown timer
    const deadlineRef = useRef<number>(Date.now() + attempt.remaining_seconds * 1000);
    const [remainingSeconds, setRemainingSeconds] = useState(attempt.remaining_seconds);
    const submitUnlockAtRef = useRef<number>(Date.now() + (attempt.min_submit_wait_seconds ?? 0) * 1000);
    const [submitWaitSeconds, setSubmitWaitSeconds] = useState(attempt.min_submit_wait_seconds ?? 0);
    const canSubmit = remainingSeconds <= 0 || submitWaitSeconds <= 0;
    const formatWaitLabel = (sec: number) => {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    };
    const autoSubmittedRef = useRef(false);
    const debounceTimersRef = useRef<Record<number, number>>({});
    const answersRef = useRef(answers);
    answersRef.current = answers;

    const currentQuestion = questions[currentIdx];
    const currentAnswer: ClientAnswerState = currentQuestion
        ? answers[currentQuestion.soal_id] ?? {
              soal_id: currentQuestion.soal_id,
              selected_opsi_ids: [],
              jawaban_teks: '',
              selected_pairs: {},
              multi_match_selections: {},
              matrix_selections: {},
              is_ragu: false,
          }
        : {
              soal_id: 0,
              selected_opsi_ids: [],
              jawaban_teks: '',
              selected_pairs: {},
              multi_match_selections: {},
              matrix_selections: {},
              is_ragu: false,
          };

    const stats = useMemo(() => {
        let answeredCount = 0;
        let raguCount = 0;
        for (const q of questions) {
            const ans = answers[q.soal_id];
            if (isAnswered(ans)) answeredCount++;
            if (ans?.is_ragu) raguCount++;
        }
        return {
            total: questions.length,
            answered: answeredCount,
            ragu: raguCount,
            unanswered: questions.length - answeredCount,
        };
    }, [questions, answers]);

    const wacanaSiblings = useMemo(() => {
        const wacanaId = currentQuestion?.wacana?.id;
        if (!wacanaId) return [];
        return questions.filter((q) => q.wacana?.id === wacanaId);
    }, [questions, currentQuestion]);

    const filteredQuestions = useMemo(() => {
        if (navFilter === 'all') return questions;
        return questions.filter((q) => {
            const ans = answers[q.soal_id];
            if (navFilter === 'ragu') return Boolean(ans?.is_ragu);
            return !isAnswered(ans);
        });
    }, [questions, answers, navFilter]);

    const flushOfflineQueue = useCallback(async () => {
        const queue = readOfflineQueue(attempt.id);
        const list = Object.values(queue);
        if (list.length === 0) return;

        try {
            const { status, data } = await postJson<{
                synced?: number;
                remaining_seconds?: number;
                locked?: boolean;
                redirect_url?: string;
            }>(endpoints.syncOffline, { answers: list }, 'POST');

            if (status === 409 && data.redirect_url) {
                window.location.href = data.redirect_url;
                return;
            }
            if (status >= 200 && status < 300) {
                writeOfflineQueue(attempt.id, {});
                setSyncState('saved');
                if (typeof data.remaining_seconds === 'number') {
                    deadlineRef.current = Date.now() + data.remaining_seconds * 1000;
                }
            }
        } catch {
            setSyncState('queued');
        }
    }, [attempt.id, endpoints.syncOffline]);

    const persistAnswer = useCallback(
        async (payload: ClientAnswerState) => {
            setSyncState('saving');
            try {
                const { status, data } = await postJson<{
                    saved?: boolean;
                    remaining_seconds?: number;
                    locked?: boolean;
                    redirect_url?: string;
                }>(endpoints.saveAnswer, payload, 'PUT');

                if (status === 409 && data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }

                if (status >= 200 && status < 300) {
                    const q = readOfflineQueue(attempt.id);
                    if (q[payload.soal_id]) {
                        delete q[payload.soal_id];
                        writeOfflineQueue(attempt.id, q);
                    }
                    setSyncState('saved');
                    if (typeof data.remaining_seconds === 'number') {
                        deadlineRef.current = Date.now() + data.remaining_seconds * 1000;
                    }
                } else {
                    throw new Error('Save failed');
                }
            } catch {
                const q = readOfflineQueue(attempt.id);
                q[payload.soal_id] = payload;
                writeOfflineQueue(attempt.id, q);
                setSyncState('queued');
            }
        },
        [attempt.id, endpoints.saveAnswer],
    );

    const handleUpdateAnswer = useCallback(
        (patch: Partial<ClientAnswerState>, immediate = true) => {
            if (!currentQuestion) return;
            const soalId = currentQuestion.soal_id;
            const prev = answersRef.current[soalId] ?? {
                soal_id: soalId,
                selected_opsi_ids: [],
                jawaban_teks: '',
                selected_pairs: {},
                multi_match_selections: {},
                matrix_selections: {},
                is_ragu: false,
            };
            const next: ClientAnswerState = { ...prev, ...patch, soal_id: soalId };

            setAnswers((curr) => ({ ...curr, [soalId]: next }));

            if (debounceTimersRef.current[soalId]) {
                window.clearTimeout(debounceTimersRef.current[soalId]);
            }

            if (immediate) {
                void persistAnswer(next);
            } else {
                setSyncState('saving');
                debounceTimersRef.current[soalId] = window.setTimeout(() => {
                    void persistAnswer(next);
                }, 550);
            }
        },
        [currentQuestion, persistAnswer],
    );

    const handleViolation = useCallback(
        async (eventType: string, description: string) => {
            try {
                const { status, data } = await postJson<ViolationResponse>(
                    endpoints.violation,
                    { event_type: eventType, description },
                    'POST',
                );
                if (data.locked || status === 409) {
                    disarmRef.current?.();
                    window.location.href = data.redirect_url || endpoints.exitUrl;
                    return;
                }
                setViolationAlert({
                    description,
                    sisa: data.sisa ?? 0,
                    max: data.max_violations ?? attempt.max_violation_count,
                });
            } catch {
                // Ignore network glitch on violation report
            }
        },
        [attempt.max_violation_count, endpoints.exitUrl, endpoints.violation],
    );

    const disarmRef = useRef<(() => void) | null>(null);

    const { needsFullscreenPrompt, requestFullscreen, disarmAndExitFullscreen } = useExamAntiCheat({
        enabled: ujian.is_anti_cheat,
        modalOpen: submitModalOpen || shortcutModalOpen || Boolean(violationAlert) || Boolean(zoomImage),
        onViolation: (type, desc) => {
            void handleViolation(type, desc);
        },
        onFullscreenEntered: () => {
            void postJson(
                endpoints.activity,
                {
                    event_type: 'fullscreen_entered',
                    description: 'Siswa mengaktifkan mode layar penuh.',
                },
                'POST',
            ).catch(() => {});
        },
    });
    disarmRef.current = disarmAndExitFullscreen;

    const handleFinalSubmit = useCallback(
        async (reason: 'selesai' | 'waktu_habis' = 'selesai') => {
            if (isSubmitting) return;
            setIsSubmitting(true);
            disarmAndExitFullscreen();

            // Clear pending debounce timers and send any queued answers with submit
            Object.values(debounceTimersRef.current).forEach((t) => window.clearTimeout(t));
            const queued = Object.values(readOfflineQueue(attempt.id));
            const currentPending = currentQuestion ? answersRef.current[currentQuestion.soal_id] : null;
            const pendingMap = new Map<number, ClientAnswerState>();
            for (const item of queued) pendingMap.set(item.soal_id, item);
            if (currentPending) pendingMap.set(currentPending.soal_id, currentPending);

            try {
                const { data } = await postJson<{ redirect_url?: string }>(
                    endpoints.submit,
                    {
                        reason,
                        pending_answers: Array.from(pendingMap.values()),
                    },
                    'POST',
                );
                writeOfflineQueue(attempt.id, {});
                window.location.href = data.redirect_url || endpoints.exitUrl;
            } catch {
                setIsSubmitting(false);
                setSubmitModalOpen(false);
            }
        },
        [attempt.id, currentQuestion, disarmAndExitFullscreen, endpoints.exitUrl, endpoints.submit, isSubmitting],
    );

    // Countdown timer loop
    useEffect(() => {
        const interval = window.setInterval(() => {
            const left = Math.max(0, Math.ceil((deadlineRef.current - Date.now()) / 1000));
            setRemainingSeconds(left);
            setSubmitWaitSeconds(Math.max(0, Math.ceil((submitUnlockAtRef.current - Date.now()) / 1000)));
            if (left === 0 && !autoSubmittedRef.current) {
                autoSubmittedRef.current = true;
                void handleFinalSubmit('waktu_habis');
            }
        }, 1000);
        return () => window.clearInterval(interval);
    }, [handleFinalSubmit]);

    // Online / offline listeners
    useEffect(() => {
        const onOnline = () => {
            setIsOnline(true);
            void flushOfflineQueue();
        };
        const onOffline = () => setIsOnline(false);

        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);
        return () => {
            window.removeEventListener('online', onOnline);
            window.removeEventListener('offline', onOffline);
        };
    }, [flushOfflineQueue]);

    // Initial flush if there were queued answers from a previous reload
    useEffect(() => {
        if (navigator.onLine) {
            void flushOfflineQueue();
        }
    }, [flushOfflineQueue]);

    // Poll Pengumuman Pengawas every 45 seconds
    useEffect(() => {
        const poll = async () => {
            if (!navigator.onLine) return;
            try {
                const res = await fetch(endpoints.announcement, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const data = (await res.json()) as { pengumuman: ExamAnnouncement | null };
                setAnnouncement((prev) => {
                    if (data.pengumuman && prev?.id !== data.pengumuman.id) {
                        setAnnouncementDismissedId(null);
                    }
                    return data.pengumuman;
                });
            } catch {
                // Ignore transient network errors
            }
        };
        const timer = window.setInterval(() => void poll(), 45000);
        return () => window.clearInterval(timer);
    }, [endpoints.announcement]);

    // Keyboard shortcuts (ignored when typing or when modals are open)
    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            const target = e.target as HTMLElement | null;
            const isTyping =
                target &&
                (target.tagName === 'INPUT' ||
                    target.tagName === 'TEXTAREA' ||
                    target.tagName === 'SELECT' ||
                    target.isContentEditable);

            if (e.key === '?' && !isTyping) {
                e.preventDefault();
                setShortcutModalOpen((v) => !v);
                return;
            }
            if (e.key === 'Escape' && shortcutModalOpen) {
                setShortcutModalOpen(false);
                return;
            }

            if (isTyping || submitModalOpen || shortcutModalOpen || Boolean(violationAlert) || Boolean(zoomImage)) {
                return;
            }

            if (e.key === 'ArrowRight' || e.key === 'n' || e.key === 'N') {
                e.preventDefault();
                setCurrentIdx((i) => Math.min(questions.length - 1, i + 1));
            } else if (e.key === 'ArrowLeft' || e.key === 'p' || e.key === 'P') {
                e.preventDefault();
                setCurrentIdx((i) => Math.max(0, i - 1));
            } else if (e.key === 'r' || e.key === 'R') {
                if (currentQuestion) {
                    e.preventDefault();
                    handleUpdateAnswer({ is_ragu: !currentAnswer.is_ragu }, true);
                }
            } else if (
                currentQuestion &&
                (currentQuestion.tipe === 'pilihan_ganda' || currentQuestion.tipe === 'benar_salah')
            ) {
                const upper = e.key.toUpperCase();
                let optIdx = -1;
                if (['A', 'B', 'C', 'D', 'E'].includes(upper)) {
                    optIdx = upper.charCodeAt(0) - 65;
                } else if (['1', '2', '3', '4', '5'].includes(e.key)) {
                    optIdx = Number(e.key) - 1;
                }
                const opt = currentQuestion.opsis[optIdx];
                if (opt) {
                    e.preventDefault();
                    handleUpdateAnswer({ selected_opsi_ids: [opt.id] }, true);
                }
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [
        currentAnswer.is_ragu,
        currentQuestion,
        handleUpdateAnswer,
        questions.length,
        shortcutModalOpen,
        submitModalOpen,
        violationAlert,
        zoomImage,
    ]);

    const clearCurrentAnswer = () => {
        if (!currentQuestion) return;
        handleUpdateAnswer(
            {
                selected_opsi_ids: [],
                jawaban_teks: '',
                selected_pairs: {},
                multi_match_selections: {},
                matrix_selections: {},
            },
            true,
        );
    };

    const toggleDarkMode = () => {
        const next = !isDark;
        setIsDark(next);
        document.documentElement.classList.toggle('dark', next);
        localStorage.setItem('cbt_theme', next ? 'dark' : 'light');
    };

    const isLowTime = remainingSeconds <= 300;

    return (
        <>
            <Head title={`${ujian.judul} - Ujian`} />

            <div className="min-h-screen flex flex-col bg-neutral-100 dark:bg-neutral-950 text-neutral-900 dark:text-neutral-100">
                {/* Sticky Top Header */}
                <header className="sticky top-0 z-30 bg-white/95 dark:bg-neutral-900/95 backdrop-blur-md border-b border-neutral-200 dark:border-neutral-800 shadow-xs">
                    <div className="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-3">
                        <div className="min-w-0 flex items-center gap-3">
                            <div className="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-sm shrink-0 shadow-sm">
                                CBT
                            </div>
                            <div className="min-w-0">
                                <h1 className="font-bold text-sm sm:text-base truncate leading-tight">
                                    {ujian.judul}
                                </h1>
                                <p className="text-xs text-neutral-500 dark:text-neutral-400 truncate">
                                    {ujian.mapel_nama} • {student.name}
                                    {student.nomor_peserta ? ` (${student.nomor_peserta})` : ''}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-2 shrink-0">
                            {ujian.is_anti_cheat && (
                                <span
                                    className="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/30"
                                    title="Proteksi Anti-Cheat Aktif"
                                >
                                    <Shield className="w-3.5 h-3.5" />
                                    Anti-Cheat
                                </span>
                            )}

                            <span
                                className={`hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold border ${
                                    !isOnline || syncState === 'queued'
                                        ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/30'
                                        : syncState === 'saving'
                                          ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/30'
                                          : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30'
                                }`}
                            >
                                {isOnline ? <Wifi className="w-3.5 h-3.5" /> : <WifiOff className="w-3.5 h-3.5" />}
                                {!isOnline
                                    ? 'Offline (Antrean)'
                                    : syncState === 'saving'
                                      ? 'Menyimpan...'
                                      : syncState === 'queued'
                                        ? 'Menunggu Sync'
                                        : 'Tersimpan'}
                            </span>

                            {/* Timer */}
                            <div
                                className={`flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-mono font-bold text-sm sm:text-base border ${
                                    isLowTime
                                        ? 'bg-rose-600 text-white border-rose-700 animate-pulse'
                                        : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-900 dark:text-white border-neutral-200 dark:border-neutral-700'
                                }`}
                            >
                                <Clock className="w-4 h-4 shrink-0" />
                                <span>{formatTimer(remainingSeconds)}</span>
                            </div>

                            {/* Font Scale */}
                            <div className="hidden lg:flex items-center border border-neutral-200 dark:border-neutral-700 rounded-xl overflow-hidden">
                                {(['A-', 'A', 'A+'] as const).map((lbl, idx) => (
                                    <button
                                        key={lbl}
                                        type="button"
                                        onClick={() => setFontScale(idx as 0 | 1 | 2)}
                                        className={`px-2 py-1.5 text-xs font-bold cursor-pointer ${
                                            fontScale === idx
                                                ? 'bg-blue-600 text-white'
                                                : 'bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-700'
                                        }`}
                                    >
                                        {lbl}
                                    </button>
                                ))}
                            </div>

                            <button
                                type="button"
                                onClick={() => setShortcutModalOpen(true)}
                                className="hidden lg:inline-flex p-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 cursor-pointer"
                                title="Shortcut Keyboard (?)"
                            >
                                <Keyboard className="w-4 h-4" />
                            </button>

                            <button
                                type="button"
                                onClick={toggleDarkMode}
                                className="p-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 cursor-pointer"
                                title="Ubah Tema"
                            >
                                {isDark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
                            </button>

                            <button
                                type="button"
                                onClick={() => setMobileNavOpen(true)}
                                className="lg:hidden p-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 cursor-pointer"
                                title="Daftar Soal"
                            >
                                <Grid className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </header>

                {/* Main Content */}
                <main className="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-6 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {/* Question Panel */}
                    <section className="lg:col-span-8 xl:col-span-9 space-y-4">
                        {/* Pengumuman Pengawas Banner */}
                        {announcement && announcement.id !== announcementDismissedId && (
                            <div
                                className={`p-3.5 rounded-2xl border flex items-start gap-3 text-xs sm:text-sm ${
                                    announcement.tipe === 'danger'
                                        ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 dark:border-rose-800 text-rose-900 dark:text-rose-100'
                                        : announcement.tipe === 'warning'
                                          ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-100'
                                          : 'bg-blue-50 dark:bg-blue-950/40 border-blue-300 dark:border-blue-800 text-blue-900 dark:text-blue-100'
                                }`}
                            >
                                <Megaphone className="w-4 h-4 shrink-0 mt-0.5" />
                                <div className="flex-1 min-w-0">
                                    <div className="font-bold uppercase tracking-wider text-[11px]">
                                        Pengumuman Pengawas
                                    </div>
                                    <p className="mt-0.5 leading-relaxed">{announcement.pesan}</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setAnnouncementDismissedId(announcement.id)}
                                    className="p-1 rounded-lg opacity-70 hover:opacity-100 cursor-pointer"
                                    title="Tutup pengumuman"
                                >
                                    <X className="w-4 h-4" />
                                </button>
                            </div>
                        )}

                        {currentQuestion && (
                            <>
                                {/* Wacana Panel */}
                                {currentQuestion.wacana && (
                                    <div className="rounded-2xl border border-sky-200 dark:border-sky-800/80 bg-sky-50/70 dark:bg-sky-950/30 overflow-hidden shadow-xs">
                                        <div className="px-4 py-3 flex items-center justify-between gap-2 bg-sky-100/70 dark:bg-sky-900/40 border-b border-sky-200 dark:border-sky-800">
                                            <div className="flex items-center gap-2 min-w-0">
                                                <BookOpen className="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" />
                                                <h2 className="font-bold text-sm text-sky-950 dark:text-sky-100 truncate">
                                                    {currentQuestion.wacana.judul}
                                                </h2>
                                            </div>
                                            <div className="flex items-center gap-1.5 shrink-0">
                                                {wacanaSiblings.length > 1 && (
                                                    <div className="hidden sm:flex items-center gap-1 mr-2">
                                                        {wacanaSiblings.map((sib) => (
                                                            <button
                                                                key={sib.soal_id}
                                                                type="button"
                                                                onClick={() => setCurrentIdx(sib.index)}
                                                                className={`px-2 py-0.5 rounded text-xs font-bold cursor-pointer ${
                                                                    sib.index === currentIdx
                                                                        ? 'bg-sky-600 text-white'
                                                                        : 'bg-white/80 dark:bg-sky-950 text-sky-800 dark:text-sky-200 hover:bg-sky-200'
                                                                }`}
                                                            >
                                                                No.{sib.no}
                                                            </button>
                                                        ))}
                                                    </div>
                                                )}
                                                <button
                                                    type="button"
                                                    onClick={() => setWacanaOpen((v) => !v)}
                                                    className="p-1 rounded-lg hover:bg-sky-200/70 dark:hover:bg-sky-800 cursor-pointer"
                                                >
                                                    {wacanaOpen ? (
                                                        <ChevronUp className="w-4 h-4" />
                                                    ) : (
                                                        <ChevronDown className="w-4 h-4" />
                                                    )}
                                                </button>
                                            </div>
                                        </div>
                                        {wacanaOpen && (
                                            <div className="p-4 sm:p-5 space-y-3 max-h-80 overflow-y-auto">
                                                {currentQuestion.wacana.gambar && (
                                                    <img
                                                        src={currentQuestion.wacana.gambar}
                                                        alt={currentQuestion.wacana.judul}
                                                        onClick={() =>
                                                            setZoomImage({
                                                                src: currentQuestion.wacana!.gambar!,
                                                                title: currentQuestion.wacana!.judul,
                                                            })
                                                        }
                                                        className="max-h-56 mx-auto rounded-xl border border-sky-200 dark:border-sky-700 bg-white p-1 cursor-zoom-in"
                                                    />
                                                )}
                                                <div className={`${FONT_CLASSES[fontScale]} leading-relaxed`}>
                                                    <KatexText text={currentQuestion.wacana.konten} />
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* Question Card */}
                                <div className="rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-xs overflow-hidden">
                                    <div className="px-4 sm:px-6 py-3.5 border-b border-neutral-100 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-2 bg-neutral-50/70 dark:bg-neutral-900">
                                        <div className="flex items-center gap-2">
                                            <span className="px-3 py-1 rounded-lg bg-blue-600 text-white font-bold text-xs sm:text-sm">
                                                Soal No. {currentQuestion.no} / {questions.length}
                                            </span>
                                            <span className="px-2.5 py-1 rounded-lg bg-neutral-200/70 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-semibold">
                                                {TIPE_LABELS[currentQuestion.tipe] ?? currentQuestion.tipe}
                                            </span>
                                            <span className="text-xs text-neutral-500 dark:text-neutral-400 font-medium">
                                                ({currentQuestion.poin} poin)
                                            </span>
                                        </div>

                                        <div className="flex items-center gap-2">
                                            {isAnswered(currentAnswer) && (
                                                <button
                                                    type="button"
                                                    onClick={clearCurrentAnswer}
                                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:text-rose-600 hover:border-rose-300 transition-all cursor-pointer"
                                                    title="Kosongkan jawaban soal ini"
                                                >
                                                    <Eraser className="w-3.5 h-3.5" />
                                                    Kosongkan
                                                </button>
                                            )}

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleUpdateAnswer({ is_ragu: !currentAnswer.is_ragu }, true)
                                                }
                                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer ${
                                                    currentAnswer.is_ragu
                                                        ? 'bg-amber-500 text-white border-amber-600 shadow-xs'
                                                        : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-200 dark:border-neutral-700 hover:border-amber-400'
                                                }`}
                                            >
                                                <Flag className="w-3.5 h-3.5" />
                                                {currentAnswer.is_ragu ? 'Ditandai Ragu' : 'Ragu-ragu'}
                                            </button>
                                        </div>
                                    </div>

                                    <div className="p-4 sm:p-6 space-y-5">
                                        {currentQuestion.gambar && (
                                            <div className="flex justify-center">
                                                <img
                                                    src={currentQuestion.gambar}
                                                    alt={`Gambar Soal ${currentQuestion.no}`}
                                                    onClick={() =>
                                                        setZoomImage({
                                                            src: currentQuestion.gambar!,
                                                            title: `Gambar Soal No. ${currentQuestion.no}`,
                                                        })
                                                    }
                                                    className="max-h-64 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white p-1 cursor-zoom-in"
                                                />
                                            </div>
                                        )}

                                        <div className={`${FONT_CLASSES[fontScale]} leading-relaxed font-medium`}>
                                            <KatexText text={currentQuestion.pertanyaan} />
                                        </div>

                                        <QuestionRenderer
                                            key={currentQuestion.soal_id}
                                            question={currentQuestion}
                                            answer={currentAnswer}
                                            fontSizeClass={FONT_CLASSES[fontScale]}
                                            onUpdateAnswer={handleUpdateAnswer}
                                            onZoomImage={(src, title) => setZoomImage({ src, title })}
                                        />
                                    </div>

                                    {/* Footer Navigation */}
                                    <div className="px-4 sm:px-6 py-4 border-t border-neutral-100 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-900/60 flex items-center justify-between gap-3">
                                        <button
                                            type="button"
                                            disabled={currentIdx === 0}
                                            onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                                            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-semibold text-sm disabled:opacity-40 hover:bg-neutral-50 dark:hover:bg-neutral-700 cursor-pointer"
                                        >
                                            <ArrowLeft className="w-4 h-4" />
                                            Sebelumnya
                                        </button>

                                        {currentIdx < questions.length - 1 ? (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setCurrentIdx((i) => Math.min(questions.length - 1, i + 1))
                                                }
                                                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-xs cursor-pointer"
                                            >
                                                Selanjutnya
                                                <ArrowRight className="w-4 h-4" />
                                            </button>
                                        ) : (
                                            <button
                                                type="button"
                                                disabled={!canSubmit}
                                                onClick={() => canSubmit && setSubmitModalOpen(true)}
                                                title={!canSubmit ? `Tombol selesai aktif setelah menit ke-${ujian.min_submit_minutes}` : undefined}
                                                className={`inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm shadow-xs ${
                                                    canSubmit
                                                        ? 'bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer'
                                                        : 'bg-neutral-300 dark:bg-neutral-700 text-neutral-600 dark:text-neutral-300 cursor-not-allowed'
                                                }`}
                                            >
                                                <Send className="w-4 h-4" />
                                                {canSubmit ? 'Selesai Ujian' : `Selesai (${formatWaitLabel(submitWaitSeconds)})`}
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </>
                        )}
                    </section>

                    {/* Desktop Sidebar Navigation */}
                    <aside className="hidden lg:block lg:col-span-4 xl:col-span-3 sticky top-20 space-y-4">
                        <div className="rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-4 shadow-xs space-y-4">
                            <div className="flex items-center justify-between">
                                <h3 className="font-bold text-sm">Navigasi Soal</h3>
                                <span className="text-xs font-semibold text-neutral-500">
                                    {stats.answered}/{stats.total} terjawab
                                </span>
                            </div>

                            <div className="grid grid-cols-3 gap-2 text-center text-xs">
                                <div className="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">
                                    <div className="font-bold text-base">{stats.answered}</div>
                                    <div>Terjawab</div>
                                </div>
                                <div className="p-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300">
                                    <div className="font-bold text-base">{stats.ragu}</div>
                                    <div>Ragu</div>
                                </div>
                                <div className="p-2 rounded-xl bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300">
                                    <div className="font-bold text-base">{stats.unanswered}</div>
                                    <div>Kosong</div>
                                </div>
                            </div>

                            <div className="flex items-center gap-1 p-1 rounded-xl bg-neutral-100 dark:bg-neutral-800 text-xs font-semibold">
                                {(
                                    [
                                        { key: 'all', label: `Semua (${stats.total})` },
                                        { key: 'unanswered', label: `Kosong (${stats.unanswered})` },
                                        { key: 'ragu', label: `Ragu (${stats.ragu})` },
                                    ] as const
                                ).map((tab) => (
                                    <button
                                        key={tab.key}
                                        type="button"
                                        onClick={() => setNavFilter(tab.key)}
                                        className={`flex-1 py-1.5 rounded-lg transition cursor-pointer ${
                                            navFilter === tab.key
                                                ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-xs'
                                                : 'text-neutral-500 dark:text-neutral-400 hover:text-neutral-800 dark:hover:text-neutral-200'
                                        }`}
                                    >
                                        {tab.label}
                                    </button>
                                ))}
                            </div>

                            <div className="grid grid-cols-5 gap-2 max-h-80 overflow-y-auto p-0.5">
                                {filteredQuestions.map((q) => {
                                    const ans = answers[q.soal_id];
                                    const answered = isAnswered(ans);
                                    const ragu = Boolean(ans?.is_ragu);
                                    const active = q.index === currentIdx;

                                    let cls =
                                        'bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-200 dark:border-neutral-700';
                                    if (ragu) {
                                        cls = 'bg-amber-500 text-white border-amber-600';
                                    } else if (answered) {
                                        cls = 'bg-emerald-600 text-white border-emerald-700';
                                    }

                                    return (
                                        <button
                                            key={q.soal_id}
                                            type="button"
                                            onClick={() => setCurrentIdx(q.index)}
                                            className={`h-10 rounded-xl border font-bold text-xs transition-all cursor-pointer ${cls} ${
                                                active ? 'ring-2 ring-blue-600 ring-offset-2 dark:ring-offset-neutral-900' : ''
                                            }`}
                                        >
                                            {q.no}
                                        </button>
                                    );
                                })}
                            </div>

                            <button
                                type="button"
                                disabled={!canSubmit}
                                onClick={() => canSubmit && setSubmitModalOpen(true)}
                                title={!canSubmit ? `Tombol selesai aktif setelah menit ke-${ujian.min_submit_minutes}` : undefined}
                                className={`w-full py-3 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-xs ${
                                    canSubmit
                                        ? 'bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer'
                                        : 'bg-neutral-200 dark:bg-neutral-800 text-neutral-500 dark:text-neutral-400 cursor-not-allowed'
                                }`}
                            >
                                <CheckCircle2 className="w-4 h-4" />
                                {canSubmit ? 'Kumpulkan Ujian' : `Tunggu ${formatWaitLabel(submitWaitSeconds)} (Mnt ${ujian.min_submit_minutes})`}
                            </button>
                        </div>
                    </aside>
                </main>
            </div>

            {/* Mobile Question Drawer */}
            {mobileNavOpen && (
                <div className="fixed inset-0 z-50 lg:hidden bg-black/60 backdrop-blur-xs flex justify-end">
                    <div className="w-80 max-w-full bg-white dark:bg-neutral-900 h-full p-4 flex flex-col gap-4 overflow-y-auto">
                        <div className="flex items-center justify-between">
                            <h3 className="font-bold text-base">Daftar Soal ({stats.answered}/{stats.total})</h3>
                            <button
                                type="button"
                                onClick={() => setMobileNavOpen(false)}
                                className="p-1.5 rounded-lg hover:bg-neutral-100 dark:hover:bg-neutral-800"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <div className="flex items-center gap-1 p-1 rounded-xl bg-neutral-100 dark:bg-neutral-800 text-xs font-semibold">
                            {(
                                [
                                    { key: 'all', label: `Semua (${stats.total})` },
                                    { key: 'unanswered', label: `Kosong (${stats.unanswered})` },
                                    { key: 'ragu', label: `Ragu (${stats.ragu})` },
                                ] as const
                            ).map((tab) => (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => setNavFilter(tab.key)}
                                    className={`flex-1 py-1.5 rounded-lg transition cursor-pointer ${
                                        navFilter === tab.key
                                            ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-xs'
                                            : 'text-neutral-500 dark:text-neutral-400'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>
                        <div className="grid grid-cols-5 gap-2">
                            {filteredQuestions.map((q) => {
                                const ans = answers[q.soal_id];
                                const answered = isAnswered(ans);
                                const ragu = Boolean(ans?.is_ragu);
                                const active = q.index === currentIdx;
                                let cls = 'bg-neutral-100 dark:bg-neutral-800 border-neutral-200 dark:border-neutral-700';
                                if (ragu) cls = 'bg-amber-500 text-white border-amber-600';
                                else if (answered) cls = 'bg-emerald-600 text-white border-emerald-700';

                                return (
                                    <button
                                        key={q.soal_id}
                                        type="button"
                                        onClick={() => {
                                            setCurrentIdx(q.index);
                                            setMobileNavOpen(false);
                                        }}
                                        className={`h-10 rounded-xl border font-bold text-xs ${cls} ${
                                            active ? 'ring-2 ring-blue-600' : ''
                                        }`}
                                    >
                                        {q.no}
                                    </button>
                                );
                            })}
                        </div>
                        <button
                            type="button"
                            disabled={!canSubmit}
                            onClick={() => {
                                if (!canSubmit) return;
                                setMobileNavOpen(false);
                                setSubmitModalOpen(true);
                            }}
                            className={`mt-auto w-full py-3 rounded-xl font-bold text-sm ${
                                canSubmit
                                    ? 'bg-emerald-600 text-white cursor-pointer'
                                    : 'bg-neutral-200 dark:bg-neutral-800 text-neutral-500 dark:text-neutral-400 cursor-not-allowed'
                            }`}
                        >
                            {canSubmit ? 'Kumpulkan Ujian' : `Tunggu ${formatWaitLabel(submitWaitSeconds)} (Mnt ${ujian.min_submit_minutes})`}
                        </button>
                    </div>
                </div>
            )}

            {/* Fullscreen Prompt Overlay */}
            {needsFullscreenPrompt && !violationAlert && (
                <div className="fixed inset-0 z-50 bg-neutral-950/90 backdrop-blur-md flex items-center justify-center p-4">
                    <div className="max-w-md w-full rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-6 text-center space-y-4 shadow-2xl">
                        <div className="w-14 h-14 rounded-2xl bg-blue-600/10 text-blue-600 flex items-center justify-center mx-auto">
                            <Maximize className="w-7 h-7" />
                        </div>
                        <h2 className="text-lg font-bold">Mode Layar Penuh Wajib</h2>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Ujian ini dilindungi sistem Anti-Cheat. Klik tombol di bawah untuk masuk ke mode layar penuh dan mulai mengerjakan.
                        </p>
                        <button
                            type="button"
                            onClick={() => void requestFullscreen()}
                            className="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm cursor-pointer"
                        >
                            Aktifkan Layar Penuh & Mulai
                        </button>
                    </div>
                </div>
            )}

            {/* Violation Warning Modal */}
            {violationAlert && (
                <div className="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="max-w-md w-full rounded-2xl bg-white dark:bg-neutral-900 border-2 border-rose-500 p-6 space-y-4 shadow-2xl">
                        <div className="flex items-center gap-3 text-rose-600">
                            <AlertTriangle className="w-7 h-7 shrink-0" />
                            <h2 className="text-lg font-bold">Peringatan Pelanggaran!</h2>
                        </div>
                        <p className="text-sm text-neutral-700 dark:text-neutral-300">
                            {violationAlert.description}
                        </p>
                        <div className="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                            Sisa toleransi pelanggaran: {violationAlert.sisa} dari {violationAlert.max}. Jika habis, sesi ujian akan ditutup otomatis.
                        </div>
                        <button
                            type="button"
                            onClick={() => {
                                setViolationAlert(null);
                                if (ujian.is_anti_cheat) {
                                    void requestFullscreen();
                                }
                            }}
                            className="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm cursor-pointer"
                        >
                            Saya Mengerti & Kembali ke Ujian
                        </button>
                    </div>
                </div>
            )}

            {/* Submit Confirmation Modal */}
            {submitModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="max-w-md w-full rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-6 space-y-4 shadow-2xl">
                        <h2 className="text-lg font-bold">Konfirmasi Pengumpulan Ujian</h2>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Pastikan semua jawaban sudah Anda periksa sebelum mengakhiri ujian.
                        </p>
                        <div className="grid grid-cols-3 gap-2 text-center text-xs">
                            <div className="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">
                                <div className="font-bold text-lg">{stats.answered}</div>
                                <div>Terjawab</div>
                            </div>
                            <div className="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300">
                                <div className="font-bold text-lg">{stats.ragu}</div>
                                <div>Ragu</div>
                            </div>
                            <div className="p-2.5 rounded-xl bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                                <div className="font-bold text-lg">{stats.unanswered}</div>
                                <div>Kosong</div>
                            </div>
                        </div>
                        <div className="flex items-center justify-end gap-2 pt-2">
                            <button
                                type="button"
                                disabled={isSubmitting}
                                onClick={() => setSubmitModalOpen(false)}
                                className="px-4 py-2.5 rounded-xl border border-neutral-200 dark:border-neutral-700 font-semibold text-sm cursor-pointer"
                            >
                                Kembali
                            </button>
                            <button
                                type="button"
                                disabled={isSubmitting}
                                onClick={() => void handleFinalSubmit('selesai')}
                                className="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm cursor-pointer disabled:opacity-50"
                            >
                                {isSubmitting ? 'Mengumpulkan...' : 'Ya, Kumpulkan Sekarang'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Keyboard Shortcuts Modal */}
            {shortcutModalOpen && (
                <div
                    className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4"
                    onClick={() => setShortcutModalOpen(false)}
                >
                    <div
                        className="max-w-md w-full rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-6 space-y-4 shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <Keyboard className="w-5 h-5 text-blue-600" />
                                <h2 className="text-base font-bold">Shortcut Keyboard</h2>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShortcutModalOpen(false)}
                                className="p-1.5 rounded-lg hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>
                        <dl className="divide-y divide-neutral-100 dark:divide-neutral-800 text-xs sm:text-sm">
                            {[
                                ['← atau P', 'Soal sebelumnya'],
                                ['→ atau N', 'Soal selanjutnya'],
                                ['A – E atau 1 – 5', 'Pilih opsi Pilihan Ganda / Benar-Salah'],
                                ['R', 'Tandai / batal tandai Ragu-ragu'],
                                ['?', 'Tampilkan bantuan shortcut'],
                            ].map(([key, desc]) => (
                                <div key={key} className="py-2.5 flex items-center justify-between gap-4">
                                    <dt className="font-mono font-bold px-2 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 text-xs">
                                        {key}
                                    </dt>
                                    <dd className="text-neutral-600 dark:text-neutral-300 text-right">{desc}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </div>
            )}

            {/* Image Zoom Modal */}
            {zoomImage && (
                <div
                    className="fixed inset-0 z-50 bg-black/85 flex items-center justify-center p-4"
                    onClick={() => setZoomImage(null)}
                >
                    <div
                        className="max-w-4xl max-h-[90vh] flex flex-col items-center gap-3"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between w-full text-white text-sm font-semibold">
                            <span>{zoomImage.title}</span>
                            <button
                                type="button"
                                onClick={() => setZoomImage(null)}
                                className="p-1.5 rounded-lg bg-white/10 hover:bg-white/20"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <img
                            src={zoomImage.src}
                            alt={zoomImage.title}
                            className="max-h-[82vh] rounded-xl bg-white p-2 object-contain"
                        />
                    </div>
                </div>
            )}
        </>
    );
}
