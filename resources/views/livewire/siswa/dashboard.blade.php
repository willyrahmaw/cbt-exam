<div class="space-y-6">
    <!-- 1. HERO GREETING BANNER -->
    <x-welcome-banner
        tone="success"
        :title="'Halo, ' . auth()->user()->name . '!'"
        subtitle="Ruang ujian digital dan asesmen terpadu. Pastikan perangkat siap, koneksi stabil, dan periksa jadwal asesmen Anda di bawah."
    >
        <x-slot:avatar>
            @if (auth()->user()->foto)
                <img src="{{ asset('storage/' . auth()->user()->foto) }}" alt="{{ auth()->user()->name }}" class="cbt-hero-avatar w-16 h-16 sm:w-20 sm:h-20 rounded-none object-cover border-2 border-emerald-400/50 shadow-md ring-4 ring-white/10">
            @else
                <div class="cbt-hero-avatar w-16 h-16 sm:w-20 sm:h-20 rounded-none bg-emerald-500/20 border-2 border-emerald-400/50 text-emerald-200 flex items-center justify-center font-black text-xl sm:text-2xl shadow-md ring-4 ring-white/10">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
            @endif
        </x-slot:avatar>

        <x-slot:badges>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 backdrop-blur-xs">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Peserta Ujian CBT</span>
            </span>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-slate-200 border border-white/15 backdrop-blur-xs">
                <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span>Kelas: <strong class="text-white">{{ $stats['kelas_nama'] }}</strong></span>
            </span>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-slate-200 border border-white/15 backdrop-blur-xs">
                <span>NISN: <strong class="text-white">{{ auth()->user()->nomor_induk ?? '-' }}</strong></span>
            </span>
            @if (! auth()->user()->foto)
                <a href="{{ route('siswa.profile') }}" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-200 border border-amber-400/40 hover:bg-amber-500/30 transition" title="Unggah pas foto untuk kartu ujian">
                    <span>Pas Foto: Belum Ada</span>
                    <span class="underline font-bold text-[11px]">Unggah</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30">
                    <span>&#10003; Pas Foto Kartu Ujian Terpasang</span>
                </span>
            @endif
        </x-slot:badges>

        <x-slot:actions>
            <a
                href="{{ route('siswa.ujian.index') }}"
                class="cbt-hero-action cbt-hero-action-primary inline-flex items-center space-x-2 px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-900 rounded-none text-xs font-bold transition cursor-pointer shadow-sm"
            >
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span>Ruang Ujian</span>
            </a>
            <a
                href="{{ route('siswa.riwayat-nilai.index') }}"
                class="cbt-hero-action inline-flex items-center space-x-2 px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-white/15 backdrop-blur-xs"
            >
                <svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span>Riwayat Nilai</span>
            </a>
            <a
                href="{{ route('siswa.tata-tertib') }}"
                class="cbt-hero-action inline-flex items-center space-x-1.5 px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-white/15 backdrop-blur-xs"
            >
                <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span>Tata Tertib</span>
            </a>
            <a
                href="{{ route('siswa.cetak.kartu-peserta.print') }}"
                target="_blank"
                class="cbt-hero-action inline-flex items-center space-x-1.5 px-3.5 py-2.5 bg-emerald-600/90 hover:bg-emerald-500 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-emerald-400/40"
                title="Cetak Kartu Peserta Ujian Resmi (A4)"
            >
                <svg class="w-4 h-4 text-emerald-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                </svg>
                <span>Cetak Kartu</span>
            </a>
        </x-slot:actions>
    </x-welcome-banner>

    @php
        $activePemilosEvent = \App\Models\PemilosEvent::where('status', 'aktif')->latest('id')->first();
        $isPemilosOpen = $activePemilosEvent && $activePemilosEvent->isOpenForVoting();
        $studentHasVotedPemilos = $activePemilosEvent && auth()->check()
            ? \App\Models\PemilosVoter::where('event_id', $activePemilosEvent->id)
                ->where('user_id', auth()->id())
                ->exists()
            : false;
        $canManagePemilosStudent = auth()->user()?->canManagePemilos() ?? false;
    @endphp
    @if ($isPemilosOpen || $canManagePemilosStudent)
        <div class="rounded-2xl border border-indigo-200 dark:border-indigo-900/70 bg-indigo-50/70 dark:bg-indigo-950/30 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-0.5">
                <div class="text-[11px] font-black uppercase tracking-wider text-indigo-700 dark:text-indigo-300">
                    Program Kesiswaan &bull; E-Voting OSIS
                </div>
                <div class="text-sm sm:text-base font-black text-neutral-900 dark:text-white">
                    {{ $activePemilosEvent ? $activePemilosEvent->judul : 'Portal Panitia E-Voting OSIS (Pemilos)' }}
                </div>
                <p class="text-xs text-neutral-600 dark:text-neutral-300">
                    @if ($isPemilosOpen && $studentHasVotedPemilos)
                        Terima kasih, hak pilih Anda telah tercatat secara rahasia (LUBERJURDIL).
                    @elseif ($isPemilosOpen)
                        Pemungutan suara sedang dibuka. Gunakan hak pilih Anda secara rahasia (1 siswa 1 suara).
                    @else
                        Anda terdaftar sebagai Panitia Pemilos. Kelola jadwal, paslon, dan DPT di panel panitia.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($isPemilosOpen)
                    @if ($studentHasVotedPemilos)
                        <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-black">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Sudah Memilih</span>
                        </span>
                    @else
                        <a href="{{ $activePemilosEvent->allowsSsoLogin() ? route('evoting.bilik') : route('evoting.index') }}" class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-black shadow-xs transition">
                            Gunakan Hak Pilihmu
                        </a>
                    @endif
                @endif
                @if ($canManagePemilosStudent)
                    <a href="{{ route('evoting.panitia') }}" class="px-4 py-2.5 rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-neutral-900 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-50 transition">
                        Panel Panitia Pemilos
                    </a>
                @endif
            </div>
        </div>
    @endif

    <!-- 2. HIGH PRIORITY: ONGOING EXAM ALERT -->
    @if ($activeAttempt)
        <div class="bg-primary-50 dark:bg-primary-950/50 border-2 border-primary-500 dark:border-primary-600 rounded-2xl p-5 sm:p-6 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shrink-0 font-bold shadow-xs">
                        <svg class="w-6 h-6 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-primary-100 dark:bg-primary-900 text-primary-800 dark:text-primary-200">
                                Sesi Berlangsung
                            </span>
                            <span class="text-xs text-neutral-500 dark:text-neutral-400">
                                Dimulai pada {{ $activeAttempt->started_at?->format('H:i') }}
                            </span>
                        </div>
                        <h2 class="text-base sm:text-lg font-bold text-neutral-900 dark:text-white mt-0.5">
                            {{ $activeAttempt->ujian->judul }}
                        </h2>
                        <p class="text-xs text-neutral-600 dark:text-neutral-300 mt-0.5">
                            Mata Pelajaran: <strong>{{ $activeAttempt->ujian->mataPelajaran->nama ?? 'Umum' }}</strong> &bull; Durasi: {{ $activeAttempt->ujian->durasi_menit }} Menit. Jawaban Anda tersimpan otomatis.
                        </p>
                    </div>
                </div>

                <div class="shrink-0 flex items-center">
                    <a
                        href="{{ route('siswa.ujian.kerjakan', $activeAttempt->id) }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 px-5 py-3 rounded-xl bg-primary hover:bg-primary-700 active:bg-primary-800 text-white font-bold text-sm transition shadow-sm cursor-pointer"
                    >
                        <span>Lanjutkan Pengerjaan Ujian</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- 3. STATISTIC METRIC CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card
            title="Ujian Tersedia"
            :value="$stats['ujian_tersedia']"
            subtitle="Siap dikerjakan sekarang"
            tone="primary"
            :href="route('siswa.ujian.index', ['tab' => 'tersedia'])"
            actionLabel="Buka"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Jadwal Mendatang"
            :value="$stats['ujian_mendatang']"
            subtitle="Diagendakan sekolah"
            tone="accent"
            :href="route('siswa.ujian.index', ['tab' => 'mendatang'])"
            actionLabel="Jadwal"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Telah Diselesaikan"
            :value="$stats['ujian_selesai']"
            subtitle="Asesmen tuntas"
            tone="success"
            :href="route('siswa.ujian.index', ['tab' => 'riwayat'])"
            actionLabel="Riwayat"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Rata-Rata Nilai"
            :value="$stats['rata_rata_nilai'] !== null ? $stats['rata_rata_nilai'] : '-'"
            :subtitle="$stats['rata_rata_nilai'] !== null ? 'Skor akumulasi nilai' : 'Belum ada nilai rilis'"
            tone="warning"
            :href="route('siswa.riwayat-nilai.index')"
            actionLabel="Rapor"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
            </svg>
        </x-stat-card>
    </div>

    <!-- 4. MAIN TWO-COLUMN CONTENT GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT COLUMN (2 Cols): Ujian Siap & Riwayat Terbaru -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Box A: Ujian Yang Siap Dikerjakan -->
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-primary"></div>
                        <h2 class="text-base font-bold text-neutral-900 dark:text-white">Ujian Siap Dikerjakan</h2>
                    </div>
                    <a href="{{ route('siswa.ujian.index', ['tab' => 'tersedia']) }}" class="text-xs font-semibold text-primary hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if (count($tersediaList) > 0)
                    <div class="space-y-3">
                        @foreach ($tersediaList as $item)
                            @php
                                $uj = $item['ujian'];
                                $att = $item['attempt'];
                            @endphp
                            <div class="p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/40 hover:border-neutral-300 dark:hover:border-neutral-700 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                                <div class="space-y-1.5 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-primary-100 dark:bg-primary-950 text-primary-800 dark:text-primary-300 border border-primary-200 dark:border-primary-800">
                                            {{ $uj->mataPelajaran->nama ?? 'Umum' }}
                                        </span>
                                        @if ($att && $att->status === 'dilanggar')
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-danger-100 dark:bg-danger-950 text-danger-800 dark:text-danger-300 border border-danger-200 dark:border-danger-800">
                                                Status: Dilanggar
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-success-100 dark:bg-success-950 text-success-800 dark:text-success-300 border border-success-200 dark:border-success-800">
                                                Aktif Sekarang
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">
                                        {{ $uj->judul }}
                                    </h3>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-neutral-500 dark:text-neutral-400">
                                        <span>Durasi: <strong>{{ $uj->durasi_menit }} Menit</strong></span>
                                        <span>&bull;</span>
                                        <span>Soal: <strong>{{ $uj->soals_count ?? $uj->soals()->count() }} Butir</strong></span>
                                        <span>&bull;</span>
                                        <span>Batas: {{ $uj->waktu_selesai->format('d M, H:i') }}</span>
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    <a
                                        href="{{ route('siswa.ujian.index', ['tab' => 'tersedia']) }}"
                                        class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl bg-primary hover:bg-primary-700 active:bg-primary-800 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                    >
                                        <span>Masuk Ujian</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7m0 0l-7 7m7-7H3"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center space-y-2">
                        <div class="w-12 h-12 rounded-2xl bg-neutral-100 dark:bg-neutral-800 text-neutral-400 mx-auto flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-neutral-800 dark:text-neutral-200">Tidak ada ujian yang perlu dikerjakan saat ini</p>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 max-w-sm mx-auto">
                            Semua asesmen aktif untuk kelas Anda telah diselesaikan atau belum dimulai. Tetap semangat belajar!
                        </p>
                    </div>
                @endif
            </div>

            <!-- Box B: Riwayat Asesmen Terbaru Siswa -->
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-success"></div>
                        <h2 class="text-base font-bold text-neutral-900 dark:text-white">Riwayat Asesmen Terkini</h2>
                    </div>
                    <a href="{{ route('siswa.riwayat-nilai.index') }}" class="text-xs font-semibold text-success-700 dark:text-success-400 hover:underline">
                        Lihat Riwayat &rarr;
                    </a>
                </div>

                @if ($recentResults->isNotEmpty())
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @foreach ($recentResults as $attempt)
                            <div class="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                                            {{ $attempt->ujian->mataPelajaran->nama ?? 'Umum' }}
                                        </span>
                                        <h4 class="text-xs sm:text-sm font-bold text-neutral-900 dark:text-white">
                                            {{ $attempt->ujian->judul }}
                                        </h4>
                                    </div>
                                    <div class="text-[11px] text-neutral-500 dark:text-neutral-400">
                                        Diserahkan: {{ $attempt->finished_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($attempt->needs_grading)
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-warning-50 dark:bg-warning-950/60 text-warning-700 dark:text-warning-300 border border-warning-200 dark:border-warning-800 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-warning-500 animate-pulse"></span>
                                            <span>Menunggu Koreksi Guru</span>
                                        </span>
                                    @elseif ($attempt->ujian->isScoreVisibleToStudent())
                                        <div class="text-right">
                                            <span class="text-base font-black {{ ($attempt->score_total ?? 0) >= ($attempt->ujian->kkm ?? 75) ? 'text-success-700 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">
                                                {{ $attempt->score_total ?? 0 }}
                                            </span>
                                            <span class="text-[10px] text-neutral-400 block">
                                                KKM: {{ $attempt->ujian->kkm ?? 75 }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300">
                                            Tuntas (Nilai Tertutup)
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-6 text-center text-xs text-neutral-400 dark:text-neutral-500">
                        Belum ada riwayat asesmen yang diselesaikan. Hasil ujian yang Anda kerjakan akan muncul di sini.
                    </div>
                @endif
            </div>
        </div>

        <!-- RIGHT COLUMN (1 Col): Profil & Security Guide -->
        <div class="space-y-6">
            <!-- Box 1: Info Akun Siswa -->
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-xs space-y-4">
                <div class="flex items-center gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <div class="w-2.5 h-2.5 rounded-full bg-accent"></div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">Identitas Peserta</h2>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between items-center py-1.5 border-b border-neutral-100 dark:border-neutral-800/80">
                        <span class="text-neutral-500 dark:text-neutral-400">Nama Lengkap</span>
                        <span class="font-bold text-neutral-900 dark:text-white text-right">{{ auth()->user()->name }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1.5 border-b border-neutral-100 dark:border-neutral-800/80">
                        <span class="text-neutral-500 dark:text-neutral-400">NISN / No. Induk</span>
                        <span class="font-mono font-bold text-neutral-900 dark:text-white text-right">{{ auth()->user()->nomor_induk ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1.5 border-b border-neutral-100 dark:border-neutral-800/80">
                        <span class="text-neutral-500 dark:text-neutral-400">Rombongan Belajar</span>
                        <span class="font-bold text-primary text-right">{{ $stats['kelas_nama'] }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1.5 border-b border-neutral-100 dark:border-neutral-800/80">
                        <span class="text-neutral-500 dark:text-neutral-400">Status Akun</span>
                        <span class="inline-flex items-center space-x-1 text-success-700 dark:text-success-400 font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                            <span>Terdaftar Aktif</span>
                        </span>
                    </div>
                    <div class="flex justify-between items-center py-1.5">
                        <span class="text-neutral-500 dark:text-neutral-400">Zona Waktu Server</span>
                        <span class="font-bold text-neutral-800 dark:text-neutral-200 text-right">{{ $stats['timezone_code'] }} (UTC+{{ $stats['timezone_code'] === 'WITA' ? '8' : ($stats['timezone_code'] === 'WIT' ? '9' : '7') }})</span>
                    </div>
                </div>

                <div class="pt-2">
                    <a
                        href="{{ route('siswa.profile') }}"
                        class="w-full inline-flex items-center justify-center space-x-2 px-3 py-2 rounded-xl bg-neutral-100 hover:bg-neutral-200 dark:bg-neutral-800 dark:hover:bg-neutral-700 text-neutral-700 dark:text-neutral-300 font-semibold text-xs transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Pengaturan Akun & Password</span>
                    </a>
                </div>
            </div>

            <!-- Box 2: Pengingat Tata Tertib & Anti-Cheat -->
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-6 shadow-xs space-y-4">
                <div class="flex items-center gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <div class="w-2.5 h-2.5 rounded-full bg-warning-500"></div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">Protokol Keamanan CBT</h2>
                </div>

                <div class="space-y-3 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                    <div class="flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md bg-warning-50 dark:bg-warning-950 text-warning-600 flex items-center justify-center font-bold text-[10px] shrink-0 mt-0.5">
                            1
                        </div>
                        <p>
                            <strong>Layar Penuh (Fullscreen):</strong> Halaman pengerjaan otomatis terkunci layar penuh.
                        </p>
                    </div>

                    <div class="flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md bg-danger-50 dark:bg-danger-950 text-danger-600 flex items-center justify-center font-bold text-[10px] shrink-0 mt-0.5">
                            2
                        </div>
                        <p>
                            <strong>Dilarang Ganti Tab:</strong> Berpindah jendela/tab akan otomatis menutup attempt dan mencatat pelanggaran di server.
                        </p>
                    </div>

                    <div class="flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md bg-primary-50 dark:bg-primary-950 text-primary-600 flex items-center justify-center font-bold text-[10px] shrink-0 mt-0.5">
                            3
                        </div>
                        <p>
                            <strong>Penyimpanan Otomatis:</strong> Setiap jawaban pilihan atau isian langsung tersimpan (*autosave*) secara berkala.
                        </p>
                    </div>

                    <div class="flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md bg-accent-50 dark:bg-accent-950 text-accent-600 flex items-center justify-center font-bold text-[10px] shrink-0 mt-0.5">
                            4
                        </div>
                        <p>
                            <strong>Timer Server:</strong> Hitungan mundur waktu sinkron dengan server sekolah dan tidak terpengaruh jam perangkat.
                        </p>
                    </div>
                </div>

                <div class="pt-2 border-t border-neutral-100 dark:border-neutral-800/80">
                    <a
                        href="{{ route('siswa.tata-tertib') }}"
                        class="text-xs font-semibold text-warning-600 dark:text-warning-500 hover:underline flex items-center gap-1"
                    >
                        <span>Baca Tata Tertib & Sanksi Selengkapnya</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
