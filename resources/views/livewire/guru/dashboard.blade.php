<div class="space-y-6">
    <!-- 1. HERO WELCOME CARD -->
    <x-welcome-banner
        tone="accent"
        :title="'Selamat Datang, ' . auth()->user()->name . '!'"
        subtitle="Kelola bank butir soal berumus LaTeX, susun jadwal ujian, serta pantau dan koreksi hasil pengerjaan siswa."
    >
        <x-slot:badges>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-500/20 text-teal-200 border border-teal-400/30 backdrop-blur-xs">
                <span class="w-1.5 h-1.5 rounded-full bg-teal-400 animate-pulse"></span>
                <span>Portal Guru Pengampu</span>
            </span>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/10 text-slate-200 border border-white/15 backdrop-blur-xs">
                <svg class="w-3.5 h-3.5 text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ now()->translatedFormat('l, d F Y') }}</span>
            </span>
        </x-slot:badges>

        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/10 border border-white/10 text-xs text-slate-200">
                <span class="w-1.5 h-1.5 rounded-full bg-teal-400"></span>
                Bank Soal: <strong class="text-white">{{ $stats['total_soal'] ?? 0 }}</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/10 border border-white/10 text-xs text-slate-200">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                Perlu Koreksi: <strong class="text-white">{{ $stats['perlu_koreksi'] ?? 0 }}</strong>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a
                href="{{ route('guru.soal.create') }}"
                class="cbt-hero-action cbt-hero-action-primary inline-flex items-center space-x-2 px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-900 rounded-none text-xs font-bold transition cursor-pointer shadow-sm"
            >
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Soal Baru</span>
            </a>
            <a
                href="{{ route('guru.ujian.create') }}"
                class="cbt-hero-action inline-flex items-center space-x-2 px-3.5 py-2.5 bg-teal-600/90 hover:bg-teal-500 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-teal-400/40"
            >
                <svg class="w-4 h-4 text-teal-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Jadwalkan Ujian</span>
            </a>
            <a
                href="{{ route('guru.penilaian.koreksi-list') }}"
                class="cbt-hero-action inline-flex items-center space-x-1.5 px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-none text-xs font-semibold transition cursor-pointer border border-white/15 backdrop-blur-xs"
            >
                <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Koreksi Essay</span>
            </a>
        </x-slot:actions>
    </x-welcome-banner>

    <!-- 2. STATISTIC METRIC CARDS -->
    @if (($extraDuties['is_wali_kelas'] ?? false) || ($extraDuties['is_pengawas'] ?? false) || ($extraDuties['is_bk'] ?? false) || ($extraDuties['is_sekretaris'] ?? false) || ($extraDuties['is_any_piket'] ?? false))
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">Tugas Tambahan Saya</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @if ($extraDuties['is_wali_kelas'] ?? false)
                    <a href="{{ route('wali-kelas.dashboard') }}" class="p-3.5 rounded-xl border border-blue-200 dark:border-blue-900 bg-blue-50/70 dark:bg-blue-950/30 hover:border-blue-400 transition">
                        <div class="text-xs font-bold text-blue-800 dark:text-blue-300">Wali Kelas</div>
                        <div class="text-sm font-black text-neutral-900 dark:text-white mt-0.5 truncate">{{ ! empty($extraDuties['wali_kelas_names']) ? implode(', ', $extraDuties['wali_kelas_names']) : 'Portal Wali Kelas' }}</div>
                        <div class="text-[11px] text-blue-700 dark:text-blue-400 mt-1">Lihat rekap absen &amp; nilai &rarr;</div>
                    </a>
                @endif
                @if ($extraDuties['is_any_piket'] ?? false)
                    <a href="{{ route('guru.piket') }}" class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/30 hover:border-emerald-400 transition">
                        <div class="text-xs font-bold text-emerald-800 dark:text-emerald-300">{{ ($extraDuties['is_piket_today'] ?? false) ? 'Piket Hari Ini' : 'Guru Piket' }}</div>
                        <div class="text-sm font-black text-neutral-900 dark:text-white mt-0.5">{{ $extraDuties['piket_done_today'] }} / {{ $extraDuties['total_kelas'] }} kelas</div>
                        <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1">Buka papan absen piket &rarr;</div>
                    </a>
                @endif
                @if ($extraDuties['is_pengawas'] ?? false)
                    <a href="{{ route('pengawas.dashboard') }}" class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-900 bg-amber-50/70 dark:bg-amber-950/30 hover:border-amber-400 transition">
                        <div class="text-xs font-bold text-amber-800 dark:text-amber-300">Pengawas Ruang</div>
                        <div class="text-sm font-black text-neutral-900 dark:text-white mt-0.5">Tugas Mengawas Ujian</div>
                        <div class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">Buka portal pengawas &rarr;</div>
                    </a>
                @endif
                @if ($extraDuties['is_bk'] ?? false)
                    <a href="{{ route('guru.bk') }}" class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-900 bg-indigo-50/70 dark:bg-indigo-950/30 hover:border-indigo-400 transition">
                        <div class="text-xs font-bold text-indigo-800 dark:text-indigo-300">Guru BK</div>
                        <div class="text-sm font-black text-neutral-900 dark:text-white mt-0.5">Bimbingan Konseling</div>
                        <div class="text-[11px] text-indigo-700 dark:text-indigo-400 mt-1">Catat konseling siswa &rarr;</div>
                    </a>
                @endif
                @if ($extraDuties['is_sekretaris'] ?? false)
                    <a href="{{ route('sekretaris.index') }}" class="p-3.5 rounded-xl border border-sky-200 dark:border-sky-900 bg-sky-50/70 dark:bg-sky-950/30 hover:border-sky-400 transition">
                        <div class="text-xs font-bold text-sky-800 dark:text-sky-300">Sekretaris Akademik</div>
                        <div class="text-sm font-black text-neutral-900 dark:text-white mt-0.5">Administrasi &amp; Nilai</div>
                        <div class="text-[11px] text-sky-700 dark:text-sky-400 mt-1">Cetak kartu, dadir &amp; ijazah &rarr;</div>
                    </a>
                @endif
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card
            title="Bank Soal Saya"
            :value="number_format($stats['total_soal'])"
            :subtitle="$stats['total_paket'] . ' Paket Bank Soal'"
            tone="primary"
            :href="route('guru.soal.index')"
            actionLabel="Lihat"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Total Ujian"
            :value="number_format($stats['total_ujian'])"
            subtitle="Jadwal tersusun"
            tone="accent"
            :href="route('guru.ujian.index')"
            actionLabel="Kelola"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Ujian Aktif"
            :value="number_format($stats['ujian_aktif'])"
            :subtitle="$stats['ujian_aktif'] > 0 ? 'Siap dikerjakan' : 'Tidak ada sesi'"
            tone="success"
            :href="route('guru.ujian.index')"
            actionLabel="Pantau"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Koreksi Menunggu"
            :value="number_format($stats['antrean_koreksi'])"
            subtitle="Lembar jawaban essay"
            tone="warning"
            :href="route('guru.penilaian.koreksi-list')"
            actionLabel="Nilai"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </x-stat-card>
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

                <div class="p-3.5 rounded-2xl bg-neutral-50/90 dark:bg-neutral-800/50 border border-neutral-200/70 dark:border-neutral-700/60">
                    <span class="font-bold text-neutral-900 dark:text-white block mb-1">Import Word (.docx), Copas &amp; Excel</span>
                    Unggah puluhan soal sekaligus dari file Word (.docx beserta gambar), copy-paste langsung, atau template Excel/CSV resmi.
                </div>
            </div>
        </div>
    </div>
</div>
