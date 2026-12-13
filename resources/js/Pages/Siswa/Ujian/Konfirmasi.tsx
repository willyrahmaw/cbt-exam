import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import {
    AlertTriangle,
    ArrowLeft,
    BookOpen,
    Clock,
    FileText,
    KeyRound,
    Maximize,
    Play,
    Shield,
    UserCheck,
} from 'lucide-react';
import { exitFullscreenSafely, requestFullscreenSafely } from '../../../hooks/useExamAntiCheat';
import { postJson } from '../../../lib/examApi';

interface KonfirmasiProps {
    student: {
        name: string;
        nomor_induk: string;
        nomor_peserta: string;
        kelas: string;
    };
    ujian: {
        id: number;
        judul: string;
        mapel_nama: string;
        durasi_menit: number;
        jumlah_soal: number;
        waktu_mulai: string;
        waktu_selesai: string;
        is_anti_cheat: boolean;
        is_mapel_agama: boolean;
        target_agama: string | null;
    };
    attemptStatus: {
        id: number;
        status: string;
    } | null;
    endpoints: {
        startUrl: string;
        backUrl: string;
    };
}

export default function Konfirmasi({
    student,
    ujian,
    attemptStatus,
    endpoints,
}: KonfirmasiProps) {
    const isResuming = attemptStatus?.status === 'berlangsung';
    const isViolated = attemptStatus?.status === 'dilanggar';

    const [token, setToken] = useState('');
    const [loading, setLoading] = useState(false);
    const [errorMsg, setErrorMsg] = useState<string | null>(null);

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        if (loading) return;

        if (!isResuming && !token.trim()) {
            setErrorMsg(isViolated ? 'Token baru wajib diisi.' : 'Token ujian wajib diisi.');
            return;
        }

        setErrorMsg(null);
        setLoading(true);

        // Trigger fullscreen immediately inside the user click gesture
        if (ujian.is_anti_cheat) {
            await requestFullscreenSafely();
        }

        try {
            const { status, data } = await postJson<{
                ok?: boolean;
                message?: string;
                redirect_url?: string;
            }>(endpoints.startUrl, { token: token.trim() }, 'POST');

            if (status >= 200 && status < 300 && data.ok && data.redirect_url) {
                // Use Inertia SPA navigation so fullscreen remains active into Kerjakan.tsx
                router.visit(data.redirect_url);
                return;
            }

            if (ujian.is_anti_cheat) {
                exitFullscreenSafely();
            }
            setErrorMsg(data.message || 'Gagal memulai ujian. Periksa kembali token Anda.');
            setLoading(false);
        } catch {
            if (ujian.is_anti_cheat) {
                exitFullscreenSafely();
            }
            setErrorMsg('Koneksi ke server terputus. Silakan coba lagi.');
            setLoading(false);
        }
    };

    return (
        <>
            <Head title={`Konfirmasi - ${ujian.judul}`} />

            <div className="min-h-screen bg-neutral-100 dark:bg-neutral-950 text-neutral-900 dark:text-neutral-100 flex flex-col">
                <header className="bg-white/95 dark:bg-neutral-900/95 border-b border-neutral-200 dark:border-neutral-800">
                    <div className="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                        <div className="flex items-center gap-3 min-w-0">
                            <div className="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-sm shrink-0">
                                CBT
                            </div>
                            <div className="min-w-0">
                                <h1 className="font-bold text-sm sm:text-base truncate">
                                    Konfirmasi Peserta & Token Ujian
                                </h1>
                                <p className="text-xs text-neutral-500 dark:text-neutral-400 truncate">
                                    Periksa biodata Anda sebelum memulai pengerjaan
                                </p>
                            </div>
                        </div>

                        <a
                            href={endpoints.backUrl}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm font-semibold hover:bg-neutral-50 dark:hover:bg-neutral-700 shrink-0"
                        >
                            <ArrowLeft className="w-4 h-4" />
                            Kembali
                        </a>
                    </div>
                </header>

                <main className="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Biodata Peserta */}
                    <section className="lg:col-span-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-xs overflow-hidden">
                        <div className="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center gap-2.5 bg-neutral-50/70 dark:bg-neutral-900">
                            <UserCheck className="w-5 h-5 text-blue-600" />
                            <h2 className="font-bold text-sm sm:text-base">Biodata Peserta</h2>
                        </div>
                        <dl className="divide-y divide-neutral-100 dark:divide-neutral-800 text-sm">
                            <div className="px-5 py-3.5 flex justify-between gap-4">
                                <dt className="text-neutral-500 dark:text-neutral-400">Nama Lengkap</dt>
                                <dd className="font-bold text-right">{student.name}</dd>
                            </div>
                            <div className="px-5 py-3.5 flex justify-between gap-4">
                                <dt className="text-neutral-500 dark:text-neutral-400">NIS / Nomor Induk</dt>
                                <dd className="font-semibold text-right font-mono">{student.nomor_induk}</dd>
                            </div>
                            <div className="px-5 py-3.5 flex justify-between gap-4">
                                <dt className="text-neutral-500 dark:text-neutral-400">Nomor Peserta</dt>
                                <dd className="font-semibold text-right font-mono">{student.nomor_peserta}</dd>
                            </div>
                            <div className="px-5 py-3.5 flex justify-between gap-4">
                                <dt className="text-neutral-500 dark:text-neutral-400">Kelas</dt>
                                <dd className="font-semibold text-right">{student.kelas}</dd>
                            </div>
                        </dl>
                    </section>

                    {/* Detail Ujian & Input Token */}
                    <section className="lg:col-span-7 rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-xs overflow-hidden">
                        <div className="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between gap-2 bg-neutral-50/70 dark:bg-neutral-900">
                            <div className="flex items-center gap-2.5 min-w-0">
                                <BookOpen className="w-5 h-5 text-emerald-600 shrink-0" />
                                <h2 className="font-bold text-sm sm:text-base truncate">{ujian.judul}</h2>
                            </div>
                            {ujian.is_anti_cheat && (
                                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/30 shrink-0">
                                    <Shield className="w-3.5 h-3.5" />
                                    Anti-Cheat
                                </span>
                            )}
                        </div>

                        <form onSubmit={handleSubmit} className="p-5 sm:p-6 space-y-5">
                            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs sm:text-sm">
                                <div className="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/70">
                                    <div className="text-neutral-500 dark:text-neutral-400 text-xs">Mata Pelajaran</div>
                                    <div className="font-bold mt-0.5 truncate">{ujian.mapel_nama}</div>
                                </div>
                                <div className="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/70">
                                    <div className="text-neutral-500 dark:text-neutral-400 text-xs flex items-center gap-1">
                                        <Clock className="w-3.5 h-3.5" /> Durasi
                                    </div>
                                    <div className="font-bold mt-0.5">{ujian.durasi_menit} Menit</div>
                                </div>
                                <div className="col-span-2 sm:col-span-1 p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/70">
                                    <div className="text-neutral-500 dark:text-neutral-400 text-xs flex items-center gap-1">
                                        <FileText className="w-3.5 h-3.5" /> Jumlah Soal
                                    </div>
                                    <div className="font-bold mt-0.5">{ujian.jumlah_soal} Butir</div>
                                </div>
                            </div>

                            {ujian.is_anti_cheat && (
                                <div className="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-200 flex items-start gap-2.5">
                                    <Maximize className="w-4 h-4 shrink-0 mt-0.5" />
                                    <div>
                                        <strong>Mode Layar Penuh Otomatis:</strong> Saat Anda menekan tombol mulai, browser akan masuk ke mode layar penuh dan mengaktifkan pengawasan anti-cheat.
                                    </div>
                                </div>
                            )}

                            {isViolated && (
                                <div className="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-200 flex items-start gap-2.5">
                                    <AlertTriangle className="w-4 h-4 shrink-0 mt-0.5" />
                                    <div>
                                        Sesi Anda sebelumnya ditutup oleh sistem anti-cheat. Masukkan <strong>token baru</strong> dari pengawas untuk melanjutkan.
                                    </div>
                                </div>
                            )}

                            {isResuming ? (
                                <div className="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 text-xs sm:text-sm text-blue-800 dark:text-blue-200">
                                    Anda memiliki sesi ujian yang sedang berlangsung. Klik tombol di bawah untuk melanjutkan pengerjaan.
                                </div>
                            ) : (
                                <div className="space-y-2">
                                    <label className="block text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                                        <span className="inline-flex items-center gap-1.5">
                                            <KeyRound className="w-3.5 h-3.5" />
                                            {isViolated ? 'Token Baru dari Pengawas' : 'Token Ujian'}
                                        </span>
                                    </label>
                                    <input
                                        type="text"
                                        value={token}
                                        onChange={(e) => setToken(e.target.value.toUpperCase())}
                                        maxLength={10}
                                        autoFocus
                                        placeholder={isViolated ? 'TOKEN BARU' : 'MASUKKAN TOKEN'}
                                        className="w-full px-4 py-3.5 rounded-xl border-2 border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-950 text-center font-mono text-xl font-bold tracking-[0.25em] uppercase focus:border-blue-600 focus:outline-none"
                                    />
                                </div>
                            )}

                            {errorMsg && (
                                <div className="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs sm:text-sm font-semibold">
                                    {errorMsg}
                                </div>
                            )}

                            <button
                                type="submit"
                                disabled={loading}
                                className={`w-full py-3.5 px-5 rounded-xl text-white font-bold text-sm sm:text-base flex items-center justify-center gap-2 shadow-sm transition cursor-pointer disabled:opacity-60 ${
                                    isViolated
                                        ? 'bg-rose-600 hover:bg-rose-700'
                                        : 'bg-emerald-600 hover:bg-emerald-700'
                                }`}
                            >
                                <Play className="w-4 h-4" />
                                {loading
                                    ? 'Mempersiapkan Ruang Ujian...'
                                    : isResuming
                                      ? 'Lanjutkan Pengerjaan Ujian'
                                      : isViolated
                                        ? 'Verifikasi Token & Lanjutkan'
                                        : 'Mulai Pengerjaan Ujian'}
                            </button>
                        </form>
                    </section>
                </main>
            </div>
        </>
    );
}
