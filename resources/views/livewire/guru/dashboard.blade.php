<div class="space-y-6">
    <!-- 1. HERO WELCOME CARD -->
    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 sm:p-7 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-accent-50 dark:bg-accent-950/60 text-accent-700 dark:text-accent-300 border border-accent-200 dark:border-accent-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
                        <span>Portal Guru Pengampu</span>
                    </span>
                    <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                        <svg class="w-3.5 h-3.5 text-neutral-500 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-neutral-900 dark:text-white tracking-tight">
                    Selamat Datang, {{ auth()->user()->name }}!
                </h1>
                <p class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400">
                    Kelola bank butir soal berumus LaTeX, susun jadwal ujian, serta pantau dan koreksi hasil pengerjaan siswa.
                </p>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('guru.soal.create') }}"
                    class="inline-flex items-center space-x-2 px-3.5 py-2.5 bg-primary hover:bg-primary-700 active:bg-primary-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Soal Baru</span>
                </a>
                <a
                    href="{{ route('guru.ujian.create') }}"
                    class="inline-flex items-center space-x-2 px-3.5 py-2.5 bg-accent-700 hover:bg-accent-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Jadwalkan Ujian</span>
                </a>
                <a
                    href="{{ route('guru.penilaian.koreksi-list') }}"
                    class="inline-flex items-center space-x-1.5 px-3.5 py-2.5 bg-neutral-100 hover:bg-neutral-200 dark:bg-neutral-800 dark:hover:bg-neutral-700 text-neutral-700 dark:text-neutral-200 rounded-xl text-xs font-semibold transition cursor-pointer border border-neutral-200 dark:border-neutral-700"
                >
                    <svg class="w-4 h-4 text-warning-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Koreksi Essay</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC METRIC CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Bank Soal -->
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">Bank Soal Saya</span>
                    <p class="text-2xl sm:text-3xl font-black text-neutral-900 dark:text-white mt-1.5">{{ number_format($stats['total_soal']) }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-primary-50 dark:bg-primary-950/60 text-primary flex items-center justify-center font-bold shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-100 dark:border-neutral-800/80 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400">
                <span>{{ $stats['total_paket'] }} Paket Bank Soal</span>
                <a href="{{ route('guru.soal.index') }}" class="text-primary hover:underline font-semibold flex items-center gap-1">
                    Lihat &rarr;
                </a>
            </div>
        </div>

        <!-- Card 2: Total Ujian -->
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">Total Ujian</span>
                    <p class="text-2xl sm:text-3xl font-black text-neutral-900 dark:text-white mt-1.5">{{ number_format($stats['total_ujian']) }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-accent-50 dark:bg-accent-950/60 text-accent flex items-center justify-center font-bold shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-100 dark:border-neutral-800/80 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400">
                <span>Jadwal tersusun</span>
                <a href="{{ route('guru.ujian.index') }}" class="text-accent hover:underline font-semibold flex items-center gap-1">
                    Kelola &rarr;
                </a>
            </div>
        </div>

        <!-- Card 3: Ujian Aktif -->
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">Ujian Aktif</span>
                    <p class="text-2xl sm:text-3xl font-black text-neutral-900 dark:text-white mt-1.5">{{ number_format($stats['ujian_aktif']) }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-success-50 dark:bg-success-950/60 text-success flex items-center justify-center font-bold shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-100 dark:border-neutral-800/80 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full {{ $stats['ujian_aktif'] > 0 ? 'bg-success' : 'bg-neutral-400' }}"></span>
                    <span>{{ $stats['ujian_aktif'] > 0 ? 'Siap dikerjakan' : 'Tidak ada sesi' }}</span>
                </span>
                <a href="{{ route('guru.ujian.index') }}" class="text-success-700 dark:text-success-400 hover:underline font-semibold flex items-center gap-1">
                    Pantau &rarr;
                </a>
            </div>
        </div>

        <!-- Card 4: Antrean Koreksi Essay -->
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">Koreksi Menunggu</span>
                    <p class="text-2xl sm:text-3xl font-black text-neutral-900 dark:text-white mt-1.5">{{ number_format($stats['antrean_koreksi']) }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-warning-50 dark:bg-warning-950/60 text-warning-600 flex items-center justify-center font-bold shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-100 dark:border-neutral-800/80 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400">
                <span>Lembar jawaban essay</span>
                <a href="{{ route('guru.penilaian.koreksi-list') }}" class="text-warning-600 hover:underline font-semibold flex items-center gap-1">
                    Nilai Sekarang &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- 3. RECENT EXAMS & JADWAL TERBARU -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Jadwal Ujian Terbaru Guru (2 cols) -->
        <div class="lg:col-span-2 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-neutral-100 dark:border-neutral-800 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-2.5 h-2.5 rounded-full bg-accent"></div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">Ujian Terjadwal Terbaru</h2>
                </div>
                <a href="{{ route('guru.ujian.index') }}" class="text-xs font-semibold text-accent hover:underline">
                    Semua Ujian &rarr;
                </a>
            </div>

            @if ($recentExams->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($recentExams as $uj)
                        <div class="p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 hover:border-neutral-300 dark:hover:border-neutral-700 bg-neutral-50/60 dark:bg-neutral-800/40 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-accent-100 dark:bg-accent-950 text-accent-800 dark:text-accent-300 border border-accent-200 dark:border-accent-800">
                                        {{ $uj->mataPelajaran->kode ?? 'CBT' }}
                                    </span>
                                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">{{ $uj->judul }}</h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-neutral-500 dark:text-neutral-400">
                                    <span>Token: <strong class="font-mono text-neutral-900 dark:text-white">{{ $uj->token }}</strong></span>
                                    <span>&bull;</span>
                                    <span>Durasi: {{ $uj->durasi_menit }} Menit</span>
                                    <span>&bull;</span>
                                    <span>{{ $uj->kelas->pluck('nama')->implode(', ') }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <a
                                    href="{{ route('guru.ujian.monitoring', $uj->id) }}"
                                    class="px-3 py-1.5 rounded-lg bg-neutral-900 hover:bg-neutral-800 dark:bg-neutral-800 dark:hover:bg-neutral-700 text-white text-xs font-medium transition flex items-center gap-1.5"
                                >
                                    <svg class="w-3.5 h-3.5 text-accent-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Monitoring</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-8 text-center text-xs text-neutral-400 dark:text-neutral-500">
                    Belum ada jadwal ujian yang dibuat. Silakan klik tombol <strong>Jadwalkan Ujian</strong> di atas.
                </div>
            @endif
        </div>

        <!-- Panduan Teknis & Akses Cepat Guru (1 col) -->
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-xs space-y-4">
            <div class="flex items-center gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                <div class="w-2.5 h-2.5 rounded-full bg-primary"></div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">Fitur Bank Soal Sains</h2>
            </div>

            <div class="space-y-3 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                <div class="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-200 dark:border-neutral-700/60">
                    <span class="font-bold text-neutral-900 dark:text-white block mb-1">Editor Rumus LaTeX (KaTeX)</span>
                    Mendukung penulisan rumus Matematika menggunakan sintaks <code>$...$</code> atau <code>$$...$$</code> dengan rendering instan.
                </div>

                <div class="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-200 dark:border-neutral-700/60">
                    <span class="font-bold text-neutral-900 dark:text-white block mb-1">Notasi Kimia & Fisika (mhchem)</span>
                    Tuliskan persamaan reaksi kimia dengan mudah menggunakan sintaks <code>\ce{...}</code> seperti <code>\ce{H2O}</code> atau <code>\ce{2H2 + O2 -&gt; 2H2O}</code>.
                </div>

                <div class="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-200 dark:border-neutral-700/60">
                    <span class="font-bold text-neutral-900 dark:text-white block mb-1">Import / Export Excel</span>
                    Unggah puluhan butir soal sekaligus dengan template Excel/CSV resmi tanpa merusak susunan formula rumus.
                </div>
            </div>
        </div>
    </div>
</div>
