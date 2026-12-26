<div class="space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-xl border border-neutral-200 shadow-sm">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-neutral-500 uppercase tracking-wider mb-1">
                <a href="{{ route('guru.ujian.index') }}" class="hover:text-accent-700 transition">Jadwal Ujian</a>
                <span>/</span>
                <span class="text-neutral-800">Monitoring Pelaksanaan</span>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900 tracking-tight">{{ $ujian->judul }}</h1>
            <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-neutral-500">
                <span class="px-2 py-0.5 rounded bg-neutral-100 font-semibold text-neutral-700">
                    {{ $ujian->mataPelajaran->nama ?? '-' }}
                </span>
                <span>•</span>
                <span>{{ $ujian->waktu_mulai->format('d M Y, H:i') }} - {{ $ujian->waktu_selesai->format('d M Y, H:i') }}</span>
                <span>•</span>
                <span>Durasi: {{ $ujian->durasi_menit }} Menit</span>
                <span>•</span>
                <span>KKM: {{ number_format($ujian->kkm, 0) }}</span>
                <span>•</span>
                @if ($ujian->is_anti_cheat)
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Proteksi Anti-Cheat Aktif
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400 border border-neutral-200 dark:border-neutral-700">
                        Mode Fleksibel (Tanpa Anti-Cheat)
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Tombol Siarkan Pengumuman -->
            <button
                type="button"
                wire:click="openBroadcastModal"
                class="px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer shadow-xs flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                <span>Siarkan Pengumuman</span>
            </button>

            <button
                type="button"
                x-data
                @click="window.cbtOpenBulkExtraTimeModal($wire, @js($ujian->judul . ($filterKelasId ? ' (Kelas Terpilih)' : ' (Semua Peserta Aktif)')))"
                class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold transition cursor-pointer shadow-xs flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>+ Waktu Semua</span>
            </button>

            <button
                type="button"
                x-data
                @click="
                    window.swalConfirm({
                        title: 'Paksa Selesai Semua Peserta?',
                        message: 'Seluruh peserta aktif (sedang mengerjakan, terkunci, atau baru habis waktu) akan diselesaikan & dinilai otomatis berdasarkan jawaban tersimpan.',
                        confirmText: 'Ya, Paksa Selesai Semua'
                    }).then(confirmed => {
                        if (confirmed) {
                            $wire.forceFinishAll();
                        }
                    })
                "
                class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer shadow-xs flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Paksa Selesai Semua</span>
            </button>

            <!-- Dropdown Cetak Dokumen Ujian -->
            <div x-data="{ openPrint: false }" class="relative">
                <button
                    type="button"
                    @click="openPrint = !openPrint"
                    class="px-3.5 py-2 rounded-lg border border-neutral-300 bg-white hover:bg-neutral-50 text-neutral-800 text-xs sm:text-sm font-semibold transition cursor-pointer shadow-xs flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Dokumen</span>
                    <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div
                    x-show="openPrint"
                    @click.outside="openPrint = false"
                    x-cloak
                    class="absolute right-0 mt-1 w-52 bg-white rounded-xl shadow-lg border border-neutral-200 py-1.5 z-20 text-xs font-semibold"
                >
                    <a
                        href="{{ route('guru.ujian.cetak-berita-acara', $ujian) }}"
                        target="_blank"
                        class="px-4 py-2 hover:bg-neutral-50 flex items-center gap-2 text-neutral-700"
                    >
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Cetak Berita Acara</span>
                    </a>
                    <a
                        href="{{ route('guru.ujian.cetak-daftar-hadir', $ujian) }}"
                        target="_blank"
                        class="px-4 py-2 hover:bg-neutral-50 flex items-center gap-2 text-neutral-700"
                    >
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>Cetak Daftar Hadir</span>
                    </a>
                    <div class="border-t border-neutral-100 my-1"></div>
                    <a
                        href="{{ route('guru.ujian.cetak-soal', ['ujian' => $ujian, 'layout' => '1']) }}"
                        target="_blank"
                        class="px-4 py-2 hover:bg-neutral-50 flex items-center gap-2 text-neutral-700"
                    >
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <span>Cetak Soal (1 Kolom)</span>
                    </a>
                    <a
                        href="{{ route('guru.ujian.cetak-soal', ['ujian' => $ujian, 'layout' => '2']) }}"
                        target="_blank"
                        class="px-4 py-2 hover:bg-neutral-50 flex items-center gap-2 text-neutral-700"
                    >
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v16M15 4v16M4 4h16M4 20h16"/></svg>
                        <span>Cetak Soal (2 Kolom)</span>
                    </a>
                    <a
                        href="{{ route('guru.ujian.cetak-soal', ['ujian' => $ujian, 'show_kunci' => 1]) }}"
                        target="_blank"
                        class="px-4 py-2 hover:bg-neutral-50 flex items-center gap-2 text-neutral-700"
                    >
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        <span>Cetak Master & Kunci</span>
                    </a>
                </div>
            </div>

            <a
                href="{{ route('guru.ujian.edit', $ujian) }}"
                class="px-3.5 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-50 text-xs sm:text-sm font-semibold transition cursor-pointer"
            >
                Edit Pengaturan
            </a>
            <a
                href="{{ route('guru.ujian.index') }}"
                class="px-3.5 py-2 rounded-lg bg-neutral-900 text-white hover:bg-black text-xs sm:text-sm font-semibold transition cursor-pointer"
            >
                Kembali
            </a>
        </div>
    </div>

    <!-- Banner Token Ujian Aktif -->
    <div class="bg-neutral-900 text-white p-6 rounded-2xl border border-neutral-800 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="space-y-1 text-center md:text-left">
            <span class="text-xs uppercase font-bold text-neutral-400 tracking-wider">Token Ujian Aktif</span>
            <div class="text-sm text-neutral-300">
                Berikan token ini kepada siswa untuk mulai mengerjakan. Jika siswa terkena pelanggaran, generate token baru untuk mengizinkan attempt ulang.
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3 shrink-0" x-data="{ copied: false }">
            <div class="flex items-center gap-2 bg-neutral-950 px-5 py-3 rounded-xl border border-neutral-800">
                <span class="text-2xl font-mono font-black tracking-widest text-accent-400 select-all">
                    {{ $ujian->token ?? '------' }}
                </span>
                <button
                    type="button"
                    @click="
                        navigator.clipboard.writeText('{{ $ujian->token }}');
                        copied = true;
                        setTimeout(() => copied = false, 2000);
                    "
                    title="Salin Token"
                    class="p-1.5 rounded-lg text-neutral-400 hover:text-white hover:bg-neutral-800 transition cursor-pointer"
                >
                    <svg x-show="!copied" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                    </svg>
                    <svg x-show="copied" class="w-5 h-5 text-success-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </button>
            </div>

            @if (auth()->user()?->canModule('monitoring_ujian', 'update'))
            <button
                type="button"
                x-data
                @click="
                    window.swalConfirm({
                        title: 'Izinkan Pindah Device Semua Peserta Aktif?',
                        message: 'Sesi lama seluruh siswa yang sedang berlangsung (sesuai filter kelas aktif) akan diputus agar dapat login di perangkat baru. Jawaban & sisa waktu tetap utuh.',
                        confirmText: 'Ya, Pindah Device'
                    }).then(confirmed => {
                        if (confirmed) {
                            $wire.allowDeviceSwitchAll();
                        }
                    })
                "
                class="px-4 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-semibold text-sm transition flex items-center gap-2 cursor-pointer shadow-sm"
                title="Putus sesi lama seluruh siswa berlangsung (jawaban & timer tetap utuh)"
            >
                Pindah Device Massal
            </button>
            @endif

            <button
                type="button"
                x-data
                @click="
                    window.swalConfirm({
                        title: 'Generate Token Baru?',
                        message: 'Token lama tidak akan dapat digunakan lagi. Siswa yang sedang mengerjakan atau akan masuk harus menggunakan token baru ini.',
                        confirmText: 'Ya, Buat Token Baru',
                        danger: false
                    }).then(confirmed => {
                        if (confirmed) {
                            $wire.regenerateToken();
                        }
                    })
                "
                class="px-4 py-3 rounded-xl bg-accent-700 hover:bg-accent-800 text-white font-semibold text-sm transition flex items-center gap-2 cursor-pointer shadow-sm"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Regenerate Token
            </button>
        </div>
    </div>

    <!-- Ringkasan Statistik Status Siswa -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <x-stat-card
            title="Total Peserta"
            :value="$stats['total']"
            subtitle="Kelas target"
            tone="neutral"
            :compact="true"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Belum Mulai"
            :value="$stats['belum_mulai']"
            subtitle="Belum input token"
            tone="warning"
            :compact="true"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Berlangsung"
            :value="$stats['berlangsung']"
            subtitle="Sedang menjawab"
            tone="primary"
            :compact="true"
            :pulse="$stats['berlangsung'] > 0"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Selesai"
            :value="$stats['selesai']"
            subtitle="Sudah submit"
            tone="success"
            :compact="true"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Dilanggar"
            :value="$stats['dilanggar']"
            subtitle="Anti-cheat aktif"
            tone="danger"
            :compact="true"
            valueClass="!text-danger-700 dark:!text-danger-400"
            class="col-span-2 sm:col-span-1"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </x-stat-card>
    </div>

    @if ($stats['belum_mulai'] > 0 && ! $ujian->is_remedial && ! $ujian->is_susulan)
        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
            <div class="text-sky-900 text-xs">
                Terdapat <strong>{{ $stats['belum_mulai'] }} siswa</strong> yang belum mengikuti ujian ini. Anda dapat menjadwalkan <strong>Ujian Susulan</strong> khusus bagi siswa tersebut.
            </div>
            <a
                href="{{ auth()->user()->isAdmin() ? route('admin.ujian.create', ['susulan_from' => $ujian->id, 'kelas_id' => $filterKelasId]) : route('guru.ujian.create', ['susulan_from' => $ujian->id, 'kelas_id' => $filterKelasId]) }}"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold whitespace-nowrap transition cursor-pointer shadow-xs"
            >
                + Jadwalkan Susulan ({{ $stats['belum_mulai'] }})
            </a>
        </div>
    @endif

    <!-- Alert / Tombol Aksi Cepat Izin Massal untuk Siswa Terkunci -->
    @if ($stats['dilanggar'] > 0)
        <div class="p-3.5 rounded-xl bg-danger-50 border border-danger-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5 text-danger-900 text-xs">
                <span class="flex h-2.5 w-2.5 relative shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-danger-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-danger-600"></span>
                </span>
                <span>Terdapat <strong>{{ $stats['dilanggar'] }} siswa</strong> yang terkunci oleh sistem anti-cheat. Pengawas dapat mengizinkan seluruhnya secara serentak.</span>
            </div>
            <button
                type="button"
                x-data
                @click="
                    window.swalConfirm({
                        title: 'Izinkan Semua Siswa Terkunci?',
                        message: 'Sebanyak {{ $stats['dilanggar'] }} siswa yang terkena pelanggaran akan diizinkan kembali melanjutkan ujian dengan token aktif di papan tulis. Lembar jawaban mereka tetap tersimpan aman.',
                        confirmText: 'Ya, Izinkan Semua Siswa'
                    }).then(confirmed => {
                        if (confirmed) {
                            $wire.allowResumeAllViolated();
                        }
                    })
                "
                class="px-3.5 py-1.5 rounded-lg bg-danger-600 hover:bg-danger-700 text-white text-xs font-bold whitespace-nowrap transition cursor-pointer shadow-xs text-center"
            >
                Izinkan Lanjut Semua Terkunci ({{ $stats['dilanggar'] }})
            </button>
        </div>
    @endif

    <!-- Sorotan Cepat Peserta Bermasalah (1-Klik Filter) -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-bold text-neutral-500 mr-1">Sorotan Cepat:</span>
        <button type="button" wire:click="$set('filterStatus', '')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === '' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
            Semua ({{ $stats['total'] }})
        </button>
        <button type="button" wire:click="$set('filterStatus', 'belum_mulai')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === 'belum_mulai' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
            Belum Mulai ({{ $stats['belum_mulai'] }})
        </button>
        <button type="button" wire:click="$set('filterStatus', 'dilanggar')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === 'dilanggar' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100' }}">
            Terkunci / Pelanggaran ({{ $stats['dilanggar'] }})
        </button>
        <button type="button" wire:click="$set('filterStatus', 'submit_cepat')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === 'submit_cepat' ? 'bg-orange-600 text-white border-orange-600' : 'bg-orange-50 text-orange-800 border-orange-200 hover:bg-orange-100' }}">
            Submit Terlalu Cepat ({{ $stats['submit_cepat'] ?? 0 }})
        </button>
    </div>

    <!-- Filter Progres Cepat -->
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <span class="font-bold text-neutral-500 mr-1">Filter Progres:</span>
        <button type="button" wire:click="$set('filterProgress', '')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === '' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
            Semua Progres
        </button>
        <button type="button" wire:click="$set('filterProgress', 'belum_jawab')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === 'belum_jawab' ? 'bg-slate-600 text-white border-slate-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
            Belum Jawab (0)
        </button>
        <button type="button" wire:click="$set('filterProgress', 'kurang_50')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === 'kurang_50' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
            Progres ≤ 50%
        </button>
        <button type="button" wire:click="$set('filterProgress', 'siap_submit')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === 'siap_submit' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' }}">
            100% Belum Submit
        </button>
    </div>

    <!-- Filter & Pencarian Peserta -->
    <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Nama / NISN Siswa</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Ketik nama atau NISN..."
                class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700"
            >
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Kelas</label>
            <x-searchable-select
                wire:model.live="filterKelasId"
                placeholder="Semua Kelas Sasaran"
            >
                <option value="">Semua Kelas Sasaran</option>
                @foreach ($kelasList as $kelas)
                    <option value="{{ $kelas->id }}">{{ $kelas->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Status Attempt</label>
            <x-searchable-select
                wire:model.live="filterStatus"
                placeholder="Semua Status Siswa"
            >
                <option value="">Semua Status Siswa</option>
                <option value="belum_mulai">Belum Mulai</option>
                <option value="berlangsung">Sedang Mengerjakan</option>
                <option value="selesai">Selesai</option>
                <option value="dilanggar">Terkena Pelanggaran</option>
            </x-searchable-select>
        </div>
    </div>

    <!-- Tabel Monitoring Siswa -->
    <div class="bg-white rounded-xl border border-neutral-200 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-neutral-100 bg-neutral-50/50">
            <x-livewire-per-page :paginator="$students" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-14">No</th>
                        <th class="px-5 py-3.5">Identitas Siswa</th>
                        <th class="px-5 py-3.5">Status Pengerjaan</th>
                        <th class="px-5 py-3.5">Token Dipakai</th>
                        <th class="px-5 py-3.5">Waktu Pengerjaan</th>
                        <th class="px-5 py-3.5">Pelanggaran</th>
                        <th class="px-5 py-3.5">Nilai Total</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 font-normal text-neutral-700">
                    @forelse ($students as $student)
                        @php
                            $attempt = $student->attempts->first();
                        @endphp
                        <tr wire:key="monitoring-student-{{ $student->id }}" class="hover:bg-neutral-50/80 transition-colors">
                            <!-- Nomor Urut Lintas Halaman -->
                            <td class="px-5 py-4 text-xs font-semibold text-neutral-500 whitespace-nowrap">
                                {{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}
                            </td>

                            <!-- Identitas Siswa -->
                            <td class="px-5 py-4">
                                <div class="font-bold text-neutral-900">{{ $student->name }}</div>
                                <div class="text-xs text-neutral-500 mt-0.5">
                                    NISN: {{ $student->nomor_induk ?? '-' }}
                                    @if ($student->nomor_peserta)
                                        • No. Peserta: <span class="font-mono font-semibold text-neutral-700">{{ $student->nomor_peserta }}</span>
                                    @endif
                                    • {{ $student->kelas->nama ?? 'Tanpa Kelas' }}
                                </div>
                            </td>

                            <!-- Status Pengerjaan -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if (! $attempt)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-600">
                                        Belum Mulai
                                    </span>
                                @elseif ($attempt->status === 'berlangsung')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary-100 text-primary-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary-600 animate-pulse"></span>
                                        Sedang Mengerjakan
                                    </span>
                                @elseif ($attempt->status === 'dilanggar')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-danger-100 text-danger-800">
                                        DILANGGAR
                                    </span>
                                @elseif ($attempt->status === 'waktu_habis')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-warning-100 text-warning-800">
                                        Waktu Habis
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-success-100 text-success-800">
                                        Selesai
                                    </span>
                                @endif
                                @include('livewire.partials._attempt-progress', ['attempt' => $attempt, 'totalSoal' => $totalSoal])
                            </td>

                            <!-- Token Dipakai -->
                            <td class="px-5 py-4 whitespace-nowrap font-mono font-bold text-xs">
                                {{ $attempt->token_used ?? '-' }}
                            </td>

                            <!-- Waktu Pengerjaan -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                @if ($attempt && $attempt->started_at)
                                    <div>Mulai: {{ $attempt->started_at->format('H:i:s') }}</div>
                                    @if ($attempt->finished_at)
                                        <div class="text-neutral-500">Selesai: {{ $attempt->finished_at->format('H:i:s') }}</div>
                                    @endif
                                @else
                                    <span class="text-neutral-400">-</span>
                                @endif
                            </td>

                            <!-- Pelanggaran -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($attempt && $attempt->violation_count > 0)
                                    <button
                                        type="button"
                                        wire:click="openLogs({{ $attempt->id }})"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-danger-100 text-danger-800 hover:bg-danger-200 transition cursor-pointer"
                                    >
                                        {{ $attempt->violation_count }} Pelanggaran
                                    </button>
                                @elseif ($attempt)
                                    <span class="text-xs text-neutral-400">0</span>
                                @else
                                    <span class="text-neutral-400">-</span>
                                @endif
                            </td>

                            <!-- Nilai Total -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs font-bold text-neutral-900">
                                @if ($attempt && in_array($attempt->status, ['selesai', 'waktu_habis']))
                                    {{ number_format($attempt->score_total, 1) }}
                                    @if ($attempt->needs_grading)
                                        <span class="text-[10px] text-warning-700 block font-normal">(Menunggu koreksi essay)</span>
                                    @endif
                                @else
                                    <span class="text-neutral-400">-</span>
                                @endif
                            </td>

                            <!-- Aksi Guru -->
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if ($attempt)
                                        <button
                                            type="button"
                                            wire:click="openLogs({{ $attempt->id }})"
                                            title="Lihat Log Aktivitas"
                                            class="p-1.5 rounded text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </button>

                                        @if (auth()->user()?->canModule('monitoring_ujian', 'update'))
                                        @if ($attempt->status === 'dilanggar')
                                            <!-- Tombol Izinkan Lanjut (Token Lama / Jawaban Utuh) -->
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Izinkan Siswa Melanjutkan Ujian?',
                                                        message: 'Siswa {{ addslashes($student->name) }} akan diizinkan kembali melanjutkan soal dengan token aktif saat ini di papan tulis. Seluruh jawaban sebelumnya tetap aman tersimpan.',
                                                        confirmText: 'Ya, Izinkan Lanjut'
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.allowResume({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Izinkan Siswa Melanjutkan Soal dengan Token yang Sama"
                                                class="px-2 py-1 rounded bg-success-600 hover:bg-success-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                            >
                                                Izinkan Lanjut
                                            </button>

                                            <!-- Tombol Reset Total (Mulai dari Nol) -->
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Reset Total / Ujian Ulang dari Awal?',
                                                        message: 'Seluruh lembar pengerjaan siswa {{ addslashes($student->name) }} akan dihapus dan siswa dapat mengulang ujian dari awal.',
                                                        confirmText: 'Ya, Reset dari Awal',
                                                        danger: true
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.resetAttempt({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Reset Total / Ujian Ulang dari Awal"
                                                class="px-2 py-1 rounded bg-danger-50 hover:bg-danger-100 text-danger-700 text-xs font-medium transition cursor-pointer border border-danger-200"
                                            >
                                                Reset
                                            </button>
                                        @elseif ($attempt->status === 'berlangsung')
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Izinkan Pindah Device?',
                                                        message: 'Sesi lama {{ addslashes($student->name) }} akan diputus agar bisa login di komputer/perangkat baru. Seluruh jawaban & sisa waktu tetap utuh.',
                                                        confirmText: 'Ya, Pindah Device'
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.allowDeviceSwitch({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Putus sesi lama agar siswa bisa pindah perangkat (jawaban & timer tetap utuh)"
                                                class="px-2 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                            >
                                                Pindah Device
                                            </button>
                                            <button
                                                type="button"
                                                x-data
                                                @click="window.cbtOpenExtraTimeModal($wire, {{ $attempt->id }}, @js($student->name), {{ (int) ($attempt->extra_minutes ?? 0) }})"
                                                title="Tambah atau koreksi waktu pengerjaan (menit)"
                                                class="px-2 py-1 rounded bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                            >
                                                + Waktu{{ ($attempt->extra_minutes ?? 0) > 0 ? ' (+'.$attempt->extra_minutes.'m)' : '' }}
                                            </button>
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Paksa Selesai Ujian?',
                                                        message: 'Ujian {{ addslashes($student->name) }} akan diselesaikan sekarang dan dinilai berdasarkan jawaban tersimpan.',
                                                        confirmText: 'Ya, Paksa Selesai',
                                                        danger: true
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.forceFinish({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Paksa selesaikan & nilai ujian sekarang"
                                                class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                            >
                                                Paksa Selesai
                                            </button>
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Reset Mengulang dari Awal?',
                                                        message: 'Seluruh lembar pengerjaan siswa {{ addslashes($student->name) }} akan dihapus sehingga siswa mengulang dari awal dengan waktu utuh.',
                                                        confirmText: 'Ya, Reset Ulang',
                                                        danger: true
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.resetAttempt({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Reset mengulang dari awal dengan waktu utuh"
                                                class="px-2 py-1 rounded bg-warning-600 hover:bg-warning-700 text-white text-xs font-medium transition cursor-pointer shadow-xs"
                                            >
                                                Reset Ulang
                                            </button>
                                        @elseif (in_array($attempt->status, ['selesai', 'waktu_habis']))
                                            <!-- Tombol Buka Sesi Kembali (Izinkan Lanjut / Koreksi Tambahan) -->
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Buka Kembali Sesi Siswa?',
                                                        message: 'Siswa {{ addslashes($student->name) }} akan diizinkan kembali masuk ke ruang ujian. Seluruh jawaban sebelumnya tetap aman tersimpan.',
                                                        confirmText: 'Ya, Buka Sesi'
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.allowResume({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Reset melanjutkan ujian dengan sisa waktu berjalan"
                                                class="px-2 py-1 rounded bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                            >
                                                Reset Lanjut
                                            </button>

                                            <button
                                                type="button"
                                                x-data
                                                @click="window.cbtOpenExtraTimeModal($wire, {{ $attempt->id }}, @js($student->name), {{ (int) ($attempt->extra_minutes ?? 0) }})"
                                                title="Tambah atau koreksi waktu pengerjaan (menit)"
                                                class="px-2 py-1 rounded bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                            >
                                                + Waktu{{ ($attempt->extra_minutes ?? 0) > 0 ? ' (+'.$attempt->extra_minutes.'m)' : '' }}
                                            </button>

                                            @if (in_array($attempt->status, ['berlangsung', 'dilanggar', 'waktu_habis'], true))
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Paksa Selesai Ujian?',
                                                            message: 'Ujian {{ addslashes($student->name) }} akan diselesaikan sekarang dan dinilai berdasarkan jawaban tersimpan.',
                                                            confirmText: 'Ya, Paksa Selesai',
                                                            danger: true
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.forceFinish({{ $attempt->id }});
                                                            }
                                                        })
                                                    "
                                                    title="Paksa selesaikan & nilai ujian sekarang"
                                                    class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                                                >
                                                    Paksa Selesai
                                                </button>
                                            @endif

                                            <!-- Tombol Reset Total / Ujian Ulang dari Awal (Waktu Utuh) -->
                                            <button
                                                type="button"
                                                x-data
                                                @click="
                                                    window.swalConfirm({
                                                        title: 'Reset Mengulang dari Awal?',
                                                        message: 'Seluruh lembar pengerjaan siswa {{ addslashes($student->name) }} akan dihapus sehingga siswa mengulang dari awal dengan waktu utuh.',
                                                        confirmText: 'Ya, Reset Ulang',
                                                        danger: true
                                                    }).then(confirmed => {
                                                        if (confirmed) {
                                                            $wire.resetAttempt({{ $attempt->id }});
                                                        }
                                                    })
                                                "
                                                title="Reset mengulang dari awal dengan waktu utuh"
                                                class="px-2 py-1 rounded bg-neutral-100 hover:bg-danger-50 text-neutral-700 hover:text-danger-700 text-xs font-medium transition cursor-pointer border border-neutral-300"
                                            >
                                                Reset Ulang
                                            </button>
                                        @endif
                                        @endif

                                        <!-- Tombol Reset Password Siswa Cepat -->
                                        <button
                                            type="button"
                                            x-data
                                            @click="
                                                window.swalConfirm({
                                                    title: 'Reset Password Siswa?',
                                                    message: 'Password akun {{ addslashes($student->name) }} akan direset ke nomor induk siswa.',
                                                    confirmText: 'Ya, Reset Password'
                                                }).then(confirmed => {
                                                    if (confirmed) {
                                                        $wire.resetPasswordSiswa({{ $student->id }});
                                                    }
                                                })
                                            "
                                            title="Reset Password Siswa ke Nomor Induk"
                                            class="p-1.5 rounded text-amber-600 hover:text-amber-800 hover:bg-amber-50 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                        </button>
                                    @else
                                        <!-- Siswa Belum Mulai: Opsi Reset Password -->
                                        <button
                                            type="button"
                                            x-data
                                            @click="
                                                window.swalConfirm({
                                                    title: 'Reset Password Siswa?',
                                                    message: 'Password akun {{ addslashes($student->name) }} akan direset ke nomor induk siswa.',
                                                    confirmText: 'Ya, Reset Password'
                                                }).then(confirmed => {
                                                    if (confirmed) {
                                                        $wire.resetPasswordSiswa({{ $student->id }});
                                                    }
                                                })
                                            "
                                            title="Reset Password Siswa ke Nomor Induk"
                                            class="p-1.5 rounded text-amber-600 hover:text-amber-800 hover:bg-amber-50 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                        </button>
                                        <span class="text-xs text-neutral-400 italic">Menunggu</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-neutral-400">
                                Tidak ada data siswa yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="px-5 py-3.5 border-t border-neutral-200 bg-neutral-50/60">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Log Aktivitas & Pelanggaran -->
    @if ($isLogModalOpen && $selectedAttempt)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-neutral-950/60 flex items-center justify-center p-4"
            x-data
            @keydown.escape.window="$wire.closeLogModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl border border-neutral-200 overflow-hidden flex flex-col max-h-[85vh]">
                <!-- Modal Header -->
                <div class="px-6 py-4 bg-neutral-900 text-white flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="font-bold text-base">Log Aktivitas & Pelanggaran</h3>
                        <p class="text-xs text-neutral-300 mt-0.5">
                            Siswa: {{ $selectedAttempt->user->name ?? '-' }} (NISN: {{ $selectedAttempt->user->nomor_induk ?? '-' }})
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeLogModal"
                        class="p-1 rounded text-neutral-400 hover:text-white transition cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Log Items -->
                <div class="p-6 overflow-y-auto space-y-3 flex-1">
                    @forelse ($activeLogs as $log)
                        <div class="p-3 rounded-lg border border-neutral-200 bg-neutral-50 space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold uppercase tracking-wider text-danger-700 bg-danger-50 px-2 py-0.5 rounded border border-danger-200">
                                    {{ $log['event_type'] }}
                                </span>
                                <span class="text-neutral-500 font-mono text-[11px]">
                                    {{ \Carbon\Carbon::parse($log['created_at'])->format('d M Y H:i:s') }}
                                </span>
                            </div>
                            <p class="text-xs text-neutral-800 font-medium">
                                {{ $log['description'] }}
                            </p>
                            @if (! empty($log['payload']))
                                <pre class="text-[10px] bg-neutral-900 text-neutral-200 p-2 rounded overflow-x-auto mt-1">{{ json_encode($log['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-neutral-400">
                            <p class="text-xs">Tidak ada catatan pelanggaran atau log aktivitas mencurigakan.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-3 bg-neutral-50 border-t border-neutral-200 flex justify-end shrink-0">
                    <button
                        type="button"
                        wire:click="closeLogModal"
                        class="px-4 py-2 rounded-lg bg-neutral-900 text-white text-xs font-medium hover:bg-black transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Siarkan Pengumuman ke Layar Siswa -->
    @if ($isBroadcastModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl border border-neutral-200 max-w-lg w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-neutral-100 flex items-center justify-between bg-sky-50">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-lg bg-sky-600 text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </div>
                        <h3 class="font-bold text-sm text-neutral-900">Siarkan Pengumuman ke Layar Siswa</h3>
                    </div>
                    <button type="button" wire:click="closeBroadcastModal" class="p-1 rounded text-neutral-400 hover:text-neutral-700 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit="sendBroadcast" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-neutral-700 mb-1">Tipe Pesan</label>
                        <x-searchable-select
                            wire:model="broadcastTipe"
                            placeholder="Pilih Tipe Pesan"
                            searchPlaceholder="Cari tipe pesan..."
                            buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-xs font-semibold focus:outline-none focus:border-sky-500 flex items-center justify-between text-left transition cursor-pointer"
                        >
                            <option value="info">Informasi (Biru - Info umum / ralat soal)</option>
                            <option value="warning">Peringatan (Kuning - Pengingat waktu / tata tertib)</option>
                            <option value="danger">Penting / Darurat (Merah - Instruksi segera)</option>
                        </x-searchable-select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-neutral-700 mb-1">Isi Pesan Pengumuman</label>
                        <textarea
                            wire:model="broadcastPesan"
                            rows="4"
                            placeholder="Contoh: Perhatian seluruh peserta, untuk butir soal no. 4 satuan besaran yang benar adalah m/s..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 text-xs text-neutral-900 focus:outline-none focus:border-sky-500 leading-relaxed"
                        ></textarea>
                        @error('broadcastPesan')
                            <span class="text-[11px] text-danger-600 font-semibold block mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="p-3 bg-neutral-50 rounded-xl border border-neutral-200 text-[11px] text-neutral-600 leading-relaxed">
                        Pesan ini akan langsung muncul di layar siswa yang sedang mengerjakan ujian secara real-time.
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeBroadcastModal" class="px-4 py-2 rounded-xl border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 text-white text-xs font-bold hover:bg-sky-700 transition cursor-pointer shadow-xs flex items-center gap-1.5">
                            <span>Kirim Pengumuman</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    @include('livewire.partials.extra-time-modal-script')
</div>
