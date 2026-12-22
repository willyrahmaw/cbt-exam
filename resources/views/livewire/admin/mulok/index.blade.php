<div class="space-y-6 max-w-6xl">
    <!-- Header Halaman & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-primary transition">Dashboard</a>
                <span>/</span>
                <span class="text-neutral-700 dark:text-neutral-200 font-medium">Master Data</span>
                <span>/</span>
                <span class="text-primary font-semibold">Modul Muatan Lokal</span>
            </div>
            <h1 class="text-2xl font-black text-neutral-900 dark:text-white tracking-tight flex items-center gap-2.5">
                <span>Modul Muatan Lokal & Bahasa Asing</span>
            </h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Kelola status aktif/nonaktif mata pelajaran bahasa daerah dan bahasa asing pilihan sesuai kurikulum sekolah Anda.
            </p>
        </div>

        <!-- Tombol Aksi Cepat Massal -->
        <div class="flex items-center gap-2.5 shrink-0">
            <button
                type="button"
                @click="Swal.fire({ title: 'Aktifkan Semua Modul?', text: 'Apakah Anda yakin ingin mengaktifkan seluruh modul muatan lokal & bahasa?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Aktifkan', cancelButtonText: 'Batal' }).then((r) => { if (r.isConfirmed) $wire.enableAll(); })"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-800 dark:text-neutral-200 text-xs font-bold transition shadow-2xs cursor-pointer"
            >
                <svg class="w-4 h-4 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Aktifkan Semua</span>
            </button>
            <button
                type="button"
                @click="Swal.fire({ title: 'Nonaktifkan Semua Modul?', text: 'Apakah Anda yakin ingin menonaktifkan seluruh modul muatan lokal & bahasa?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Nonaktifkan', cancelButtonText: 'Batal' }).then((r) => { if (r.isConfirmed) $wire.disableAll(); })"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-800 dark:text-neutral-200 text-xs font-bold transition shadow-2xs cursor-pointer"
            >
                <svg class="w-4 h-4 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>Nonaktifkan Semua</span>
            </button>
        </div>
    </div>

    <!-- Kartu Statistik Modul -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <x-stat-card
            title="Total Modul"
            :value="count($modules)"
            subtitle="Muatan lokal & bahasa"
            tone="neutral"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Aktif"
            :value="$activeCount"
            subtitle="Sedang diajarkan / aktif"
            tone="success"
            valueClass="!text-success-600 dark:!text-success-400"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Nonaktif"
            :value="$inactiveCount"
            subtitle="Disembunyikan dari CBT"
            tone="warning"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Total Soal"
            :value="$totalQuestions"
            subtitle="Butir soal tersimpan"
            tone="primary"
            valueClass="!text-primary dark:!text-primary-400"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </x-stat-card>
    </div>

    <!-- Alert Edukasi / Petunjuk Sistem -->
    <div class="p-4 sm:p-4.5 rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 text-xs text-neutral-600 dark:text-neutral-300 flex items-start gap-3">
        <div class="p-1.5 rounded-lg bg-primary-50 dark:bg-primary-950/60 text-primary shrink-0 mt-0.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="leading-relaxed space-y-1">
            <p class="font-bold text-neutral-900 dark:text-white">Tentang Modul Muatan Lokal & Bahasa Asing:</p>
            <p>
                Ketika suatu modul <strong>dinonaktifkan (OFF)</strong>:
                (1) Mata pelajaran tersebut tidak akan muncul pada dropdown pembuatan ujian guru,
                (2) Tab bilah karakter khusus guru (seperti Furigana, Umlaut, Aksara Jawa) akan otomatis disembunyikan dari editor soal, dan
                (3) Papan tombol bantuan virtual siswa pada ruang ujian tidak akan menampilkan karakter bahasa tersebut.
            </p>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode, nama bahasa, atau deskripsi..." class="w-full pl-9 pr-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
        </div>
        <select wire:model.live="filterStatus" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm sm:w-40">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
        @if ($search !== '' || $filterStatus !== '')
            <button type="button" wire:click="resetFilters" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-xs font-semibold cursor-pointer shrink-0">Reset</button>
        @endif
    </div>

    <!-- Grid Daftar Kartu Modul Mulok -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($filteredModules as $code => $modul)
            <div
                class="cbt-card-lift group bg-gradient-to-br from-white via-white to-primary-50/35 dark:from-neutral-900 dark:via-neutral-900 dark:to-primary-950/20 rounded-2xl border shadow-xs flex flex-col justify-between overflow-hidden relative @if ($modul['is_active']) border-neutral-300/80 dark:border-neutral-700 @else border-neutral-200/80 dark:border-neutral-800 opacity-75 @endif"
            >
                <div class="h-1 w-full @if($modul['is_active']) bg-gradient-to-r from-primary-500 to-accent-500 @else bg-neutral-300 dark:bg-neutral-700 @endif"></div>
                <div class="pointer-events-none absolute -bottom-2 right-2 text-6xl opacity-[0.07] dark:opacity-[0.10] select-none transition-transform duration-300 group-hover:scale-110">
                    {{ $modul['flag'] }}
                </div>
                <!-- Card Top Header -->
                <div class="relative p-5 space-y-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <!-- Flag / Icon Box -->
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0 shadow-2xs @if ($modul['is_active']) bg-neutral-100 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 @else bg-neutral-100 dark:bg-neutral-850 border border-neutral-200 dark:border-neutral-800 grayscale @endif">
                                {{ $modul['flag'] }}
                            </div>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold tracking-wider uppercase @if ($modul['is_active']) bg-primary-50 dark:bg-primary-950/60 text-primary border border-primary-200 dark:border-primary-800/60 @else bg-neutral-100 dark:bg-neutral-800 text-neutral-500 border border-neutral-200 dark:border-neutral-700 @endif">
                                        {{ $modul['kode'] }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-neutral-400">
                                        {{ $modul['alias'] }}
                                    </span>
                                </div>
                                <h3 class="font-bold text-base text-neutral-900 dark:text-white leading-tight mt-1">
                                    {{ $modul['nama'] }}
                                </h3>
                            </div>
                        </div>

                        <!-- Toggle Switch Button -->
                        <div class="shrink-0 pt-1">
                            <button
                                type="button"
                                wire:click="toggleModule('{{ $modul['kode'] }}')"
                                role="switch"
                                aria-checked="{{ $modul['is_active'] ? 'true' : 'false' }}"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none @if ($modul['is_active']) bg-success-600 @else bg-neutral-300 dark:bg-neutral-700 @endif"
                                title="Klik untuk {{ $modul['is_active'] ? 'Menonaktifkan' : 'Mengaktifkan' }} modul"
                            >
                                <span class="sr-only">Toggle Modul</span>
                                <span
                                    aria-hidden="true"
                                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out @if ($modul['is_active']) translate-x-5 @else translate-x-0 @endif"
                                ></span>
                            </button>
                        </div>
                    </div>

                    <!-- Deskripsi Modul -->
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed min-h-[36px]">
                        {{ $modul['deskripsi'] }}
                    </p>

                    <!-- Status Badge -->
                    <div class="flex items-center gap-2 pt-1">
                        @if ($modul['is_active'])
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-success-50 dark:bg-success-950/60 text-success-700 dark:text-success-400 border border-success-200 dark:border-success-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-success-600"></span>
                                <span>Modul Aktif</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-neutral-100 dark:bg-neutral-800 text-neutral-500 border border-neutral-200 dark:border-neutral-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                <span>Nonaktif</span>
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Card Bottom Metadata -->
                <div class="px-5 py-3 bg-neutral-50 dark:bg-neutral-850/60 border-t border-neutral-100 dark:border-neutral-800 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400 font-medium">
                    <div class="flex items-center gap-1.5" title="Jumlah butir soal di bank soal">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span><strong>{{ $modul['soals_count'] }}</strong> Soal</span>
                    </div>
                    <div class="flex items-center gap-1.5" title="Jumlah guru pengampu mapel">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span><strong>{{ $modul['gurus_count'] }}</strong> Guru</span>
                    </div>
                    <div class="flex items-center gap-1.5" title="Jumlah paket ujian yang pernah dibuat">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span><strong>{{ $modul['ujians_count'] }}</strong> Ujian</span>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-10 text-center text-xs text-neutral-500">
                Tidak ada modul muatan lokal atau bahasa yang cocok dengan filter pencarian.
            </div>
        @endforelse
    </div>
</div>

