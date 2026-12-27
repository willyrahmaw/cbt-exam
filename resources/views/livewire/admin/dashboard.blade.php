<div class="space-y-6">
    <!-- 1. HERO WELCOME & QUICK ACTIONS -->
    <x-welcome-banner tone="primary" :title="'Selamat Datang, ' . auth()->user()->name . '!'">
        <x-slot:badges>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-500/20 text-primary-200 border border-primary-400/30 backdrop-blur-xs">
                <span class="w-1.5 h-1.5 rounded-full bg-primary-400 animate-pulse"></span>
                <span>Administrator Panel</span>
            </span>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-slate-200 border border-white/15 backdrop-blur-xs">
                <svg class="w-3.5 h-3.5 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $currentTime->translatedFormat('l, d F Y') }} &bull; {{ $currentTime->format('H:i') }} {{ $currentZoneLabel }}</span>
            </span>
        </x-slot:badges>

        <x-slot:description>
            <span class="font-semibold text-white">{{ $schoolSettings['school_name'] }}</span>
            &bull; Tahun Ajaran {{ $schoolSettings['academic_year'] }} (Semester {{ $schoolSettings['semester'] }})
        </x-slot:description>

        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/10 border border-white/10 text-xs text-slate-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Ujian Aktif: <strong class="text-white">{{ $examLiveStats['ujian_aktif'] ?? 0 }}</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/10 border border-white/10 text-xs text-slate-200">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                Peserta Mengerjakan: <strong class="text-white">{{ $examLiveStats['peserta_berlangsung'] ?? 0 }}</strong>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a
                href="{{ route('admin.users') }}"
                class="cbt-hero-action cbt-hero-action-primary inline-flex items-center space-x-2 px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-900 rounded-none text-xs font-bold transition cursor-pointer shadow-sm"
            >
                <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
                <span>Kelola Pengguna</span>
            </a>
            <a
                href="{{ route('admin.monitoring') }}"
                class="cbt-hero-action inline-flex items-center space-x-2 px-3.5 py-2.5 bg-primary-600/90 hover:bg-primary-500 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-primary-400/40"
            >
                <svg class="w-4 h-4 text-sky-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span>Monitoring Ujian</span>
            </a>
            <a
                href="{{ route('admin.settings') }}"
                class="cbt-hero-action inline-flex items-center space-x-1.5 px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-white/15 backdrop-blur-xs"
            >
                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Pengaturan</span>
            </a>
        </x-slot:actions>
    </x-welcome-banner>

    <!-- 2. REAL-TIME EXAM ACTIVITY SUMMARY (SOLID CARDS) -->
    @if (($piketSummary['total'] ?? 0) > 0)
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-neutral-500">Status Absen Piket Hari Ini</div>
                <div class="text-sm font-semibold text-neutral-900 dark:text-white">
                    <span class="text-emerald-600 font-black">{{ $piketSummary['done'] }}</span> / {{ $piketSummary['total'] }} kelas sudah diabsen
                </div>
                @if (! empty($piketSummary['missing']))
                    <div class="flex flex-wrap gap-1 pt-1">
                        <span class="text-[11px] text-rose-600 font-semibold mr-1">Belum:</span>
                        @foreach (array_slice($piketSummary['missing'], 0, 8) as $mName)
                            <span class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-[10px] font-semibold border border-rose-200 dark:border-rose-900">{{ $mName }}</span>
                        @endforeach
                        @if (count($piketSummary['missing']) > 8)
                            <span class="text-[10px] text-neutral-500 self-center">+{{ count($piketSummary['missing']) - 8 }} kelas lainnya</span>
                        @endif
                    </div>
                @else
                    <div class="text-xs text-emerald-600 font-semibold">Seluruh kelas sudah selesai diabsen hari ini.</div>
                @endif
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.piket') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Buka Papan Piket</a>
                <a href="{{ route('admin.akademik.rekap-absen') }}" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold">Rekap Absen</a>
            </div>
        </div>
    @endif

    <div>
        <div class="flex items-center justify-between mb-3 px-1">
            <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-success"></span>
                <span>Aktivitas Ujian Real-Time Hari Ini</span>
            </h2>
            <a href="{{ route('admin.monitoring') }}" class="text-xs font-semibold text-primary dark:text-primary-400 hover:underline">
                Lihat Semua Monitoring &rarr;
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <x-stat-card
                title="Ujian Aktif"
                :value="$examLiveStats['ujian_aktif']"
                subtitle="Siap dikerjakan"
                tone="success"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Sedang Ujian"
                :value="$examLiveStats['peserta_berlangsung']"
                subtitle="Peserta live"
                tone="primary"
                :compact="true"
                :pulse="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Selesai Submit"
                :value="$examLiveStats['peserta_selesai']"
                subtitle="Attempt tuntas"
                tone="accent"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Pelanggaran"
                :value="$examLiveStats['peserta_dilanggar']"
                subtitle="Ditutup server"
                tone="danger"
                :compact="true"
                :valueClass="$examLiveStats['peserta_dilanggar'] > 0 ? '!text-danger' : ''"
                :subtitleClass="$examLiveStats['peserta_dilanggar'] > 0 ? '!text-danger font-bold' : '!text-neutral-400 dark:!text-neutral-500'"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Koreksi Essay"
                :value="$examLiveStats['menunggu_koreksi']"
                subtitle="Menunggu guru"
                tone="warning"
                :compact="true"
                class="col-span-2 sm:col-span-1"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </x-stat-card>
        </div>
    </div>

    <!-- 3. DATA MASTER OVERVIEW (4 CARDS) -->
    <div>
        <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-3 px-1">
            Data Master & Kapasitas Sistem
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card
                title="Total Siswa"
                :value="number_format($stats['total_siswa'])"
                subtitle="Terdaftar di sistem"
                tone="primary"
                :href="route('admin.users', ['filterRole' => 'siswa'])"
                actionLabel="Kelola"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Total Guru"
                :value="number_format($stats['total_guru'])"
                subtitle="Pengampu & Pembuat Soal"
                tone="accent"
                :href="route('admin.users', ['filterRole' => 'guru'])"
                actionLabel="Kelola"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Kelas & Mapel"
                :value="$stats['total_kelas'] . ' / ' . $stats['total_mapel']"
                subtitle="Rombongan belajar aktif"
                tone="neutral"
                :href="route('admin.kelas')"
                actionLabel="Lihat"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Bank Soal & Ujian"
                :value="number_format($stats['total_soal']) . ' / ' . $stats['total_ujian']"
                subtitle="Butir soal berbobot"
                tone="warning"
                :href="route('admin.rekap')"
                actionLabel="Rekap"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </x-stat-card>
        </div>
    </div>

    <!-- 4. TWO-COLUMN: RECENT EXAMS & ANTI-CHEAT FEED -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- LEFT: JADWAL & STATUS UJIAN TERBARU (7 cols) -->
        <div class="lg:col-span-7 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Jadwal & Status Ujian Terkini</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Daftar paket asesmen dan token aktif di sekolah.</p>
                </div>
                <a
                    href="{{ route('admin.monitoring') }}"
                    class="text-xs font-semibold text-primary dark:text-primary-400 hover:text-primary-800 dark:hover:text-primary-300 transition"
                >
                    Lihat Semua
                </a>
            </div>

            <div class="divide-y divide-neutral-100 dark:divide-neutral-800 overflow-x-auto flex-1">
                @forelse ($recentExams as $ujian)
                    <div class="p-4 sm:p-5 hover:bg-neutral-50 dark:hover:bg-neutral-800/60 transition flex items-center justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold px-2 py-0.5 rounded bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300 border border-primary-200 dark:border-primary-800">
                                    {{ $ujian->mataPelajaran->kode ?? 'MAPEL' }}
                                </span>
                                <h4 class="text-sm font-semibold text-neutral-900 dark:text-white truncate">
                                    {{ $ujian->judul }}
                                </h4>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-neutral-500 dark:text-neutral-400">
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-neutral-400 dark:text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    {{ $ujian->guru->name ?? 'Guru' }}
                                </span>
                                <span>&bull;</span>
                                <span>Durasi: {{ $ujian->durasi_menit }} Menit</span>
                                <span>&bull;</span>
                                <span>{{ $ujian->kelas->pluck('nama')->join(', ') ?: 'Semua Kelas' }}</span>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3 shrink-0">
                            <!-- Token Badge -->
                            <div class="text-right">
                                <span class="text-[10px] font-semibold text-neutral-400 dark:text-neutral-500 block uppercase">Token</span>
                                <span class="px-2.5 py-1 bg-neutral-900 dark:bg-neutral-800 text-white font-mono font-bold text-xs rounded tracking-widest border border-transparent dark:border-neutral-700">
                                    {{ $ujian->token }}
                                </span>
                            </div>

                            <a
                                href="{{ route('admin.monitoring', ['filterUjianId' => $ujian->id]) }}"
                                class="p-2 text-neutral-400 hover:text-primary dark:hover:text-primary-400 hover:bg-neutral-100 dark:hover:bg-neutral-800 rounded-lg transition"
                                title="Lihat Monitoring"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-neutral-400 dark:text-neutral-500 text-xs">
                        Belum ada jadwal ujian yang dibuat oleh guru.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- RIGHT: ANTI-CHEAT RADAR & RECENT VIOLATIONS (5 cols) -->
        <div class="lg:col-span-5 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-danger animate-pulse"></span>
                        <span>Radar Anti-Cheat Browser</span>
                    </h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Insiden pelanggaran siswa terdeteksi otomatis.</p>
                </div>
                <span class="text-[11px] font-semibold text-neutral-400 dark:text-neutral-500 uppercase tracking-wider">
                    Live Audit
                </span>
            </div>

            <div class="divide-y divide-neutral-100 dark:divide-neutral-800 flex-1">
                @forelse ($recentViolations as $log)
                    <div class="p-4 hover:bg-neutral-50 dark:hover:bg-neutral-800/60 transition space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-neutral-900 dark:text-white truncate block">
                                    {{ $log->attempt->user->name ?? 'Siswa' }}
                                </span>
                                <span class="text-[11px] text-neutral-500 dark:text-neutral-400 truncate block">
                                    {{ $log->attempt->ujian->judul ?? 'Ujian CBT' }}
                                </span>
                            </div>
                            <!-- Badge Tipe Pelanggaran -->
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-danger-50 dark:bg-danger-950/60 text-danger border border-danger-200 dark:border-danger-800 shrink-0">
                                {{ str_replace('_', ' ', $log->event_type) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-neutral-500 dark:text-neutral-400 pt-0.5">
                            <span class="truncate">{{ $log->description ?: 'Terdeteksi meninggalkan ruang ujian' }}</span>
                            <span class="shrink-0 text-neutral-400 dark:text-neutral-500 ml-2">
                                {{ $log->created_at ? $log->created_at->diffForHumans() : '-' }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-full bg-success-50 dark:bg-success-950/50 text-success flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-neutral-900 dark:text-white">Sistem Aman & Tertib</h4>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                                Belum ada pelanggaran atau kecurangan terdeteksi selama sesi pengerjaan ujian berlangsung.
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="p-3.5 bg-neutral-50 dark:bg-neutral-800/60 border-t border-neutral-100 dark:border-neutral-800 text-center">
                <a
                    href="{{ route('admin.monitoring') }}"
                    class="text-xs font-semibold text-primary dark:text-primary-400 hover:text-primary-800 dark:hover:text-primary-300 transition"
                >
                    Buka Panel Monitoring Lengkap &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- DASHBOARD SUMMARY EKSEKUTIF & ANALITIK MUTU -->
    @include('portal.academic._summary-analytics', ['analytics' => $analytics])

    <!-- STATUS SPESIFIKASI SISTEM & KONFIGURASI CBT -->
    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-sm">
        <div class="border-b border-neutral-100 dark:border-neutral-800 pb-3.5 mb-4 flex items-center justify-between">
            <h3 class="text-sm font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-neutral-500 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                </svg>
                Status Server & Konfigurasi Sistem CBT
            </h3>
            <span class="inline-flex items-center space-x-1.5 text-xs text-success font-semibold">
                <span class="w-2 h-2 rounded-full bg-success"></span>
                <span>Server CBT Online</span>
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="p-3.5 rounded-xl bg-neutral-50 dark:bg-neutral-800/80 border border-neutral-200 dark:border-neutral-700/80">
                <span class="text-neutral-500 dark:text-neutral-400 block font-medium">Zona Waktu Sekolah</span>
                <span class="font-bold text-neutral-900 dark:text-white text-sm mt-0.5 block">{{ $schoolSettings['timezone'] }}</span>
                <span class="text-[11px] text-neutral-500 dark:text-neutral-400">{{ $currentZoneLabel }}</span>
            </div>

            <div class="p-3.5 rounded-xl bg-neutral-50 dark:bg-neutral-800/80 border border-neutral-200 dark:border-neutral-700/80">
                <span class="text-neutral-500 dark:text-neutral-400 block font-medium">Proteksi Anti-Cheat Server</span>
                <span class="font-bold text-neutral-900 dark:text-white text-sm mt-0.5 block">
                    {{ $schoolSettings['enable_anti_cheat'] ? 'Aktif (Lockdown)' : 'Non-aktif' }}
                </span>
                <span class="text-[11px] text-neutral-500 dark:text-neutral-400">Auto-Fullscreen & Blokir Pintas</span>
            </div>

            <div class="p-3.5 rounded-xl bg-neutral-50 dark:bg-neutral-800/80 border border-neutral-200 dark:border-neutral-700/80">
                <span class="text-neutral-500 dark:text-neutral-400 block font-medium">Password Default Reset</span>
                <span class="font-bold text-neutral-900 dark:text-white font-mono text-sm mt-0.5 block">{{ $schoolSettings['default_password'] }}</span>
                <span class="text-[11px] text-neutral-500 dark:text-neutral-400">Fitur reset 1-klik aktif</span>
            </div>

            <div class="p-3.5 rounded-xl bg-neutral-50 dark:bg-neutral-800/80 border border-neutral-200 dark:border-neutral-700/80">
                <span class="text-neutral-500 dark:text-neutral-400 block font-medium">Lingkungan Sistem</span>
                <span class="font-bold text-neutral-900 dark:text-white text-sm mt-0.5 block">Laravel {{ app()->version() }}</span>
                <span class="text-[11px] text-neutral-500 dark:text-neutral-400">PHP {{ PHP_VERSION }} • Livewire 4</span>
            </div>
        </div>
    </div>
</div>
