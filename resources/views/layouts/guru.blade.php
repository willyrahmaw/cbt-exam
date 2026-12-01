<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Guru - CBT System' }}</title>

    <script>
        if (localStorage.getItem('cbt_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    class="h-full overflow-hidden antialiased text-neutral-800 dark:text-neutral-100 bg-neutral-100 dark:bg-neutral-950 font-sans"
    x-data="{
        sidebarCollapsed: localStorage.getItem('cbt_sidebar_collapsed') === 'true',
        mobileSidebarOpen: false,
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('cbt_sidebar_collapsed', this.sidebarCollapsed);
        }
    }"
>
    <!-- Backdrop Mobile Drawer -->
    <div
        x-show="mobileSidebarOpen"
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="mobileSidebarOpen = false"
        class="fixed inset-0 bg-neutral-950/60 z-40 lg:hidden"
        style="display: none;"
    ></div>

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar Guru (Clean Light by default, Dark in dark mode) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex flex-col bg-white dark:bg-neutral-900 text-neutral-800 dark:text-neutral-100 transition-all duration-200 ease-in-out lg:static lg:inset-auto shrink-0 border-r border-neutral-200 dark:border-neutral-800"
            :class="{
                'translate-x-0': mobileSidebarOpen,
                '-translate-x-full lg:translate-x-0': !mobileSidebarOpen,
                'w-64': !sidebarCollapsed || mobileSidebarOpen,
                'lg:w-20': sidebarCollapsed && !mobileSidebarOpen
            }"
        >
            <!-- Header Sidebar (Logo & Brand: Nama Sekolah & Tahun Ajaran) -->
            <div class="flex items-center justify-between h-16 px-4 bg-white dark:bg-neutral-900 border-b border-neutral-200 dark:border-neutral-800 shrink-0">
                <a href="{{ route('guru.dashboard') }}" class="flex items-center space-x-3 overflow-hidden min-w-0 group" title="{{ $cbtSchoolName ?? 'SMA Negeri 1 CBT Unggulan' }} - Tahun Ajaran {{ $cbtAcademicYear ?? '2026/2027' }}" aria-label="CBT GURU">
                    @if (!empty($cbtSchoolLogo))
                        <img src="{{ asset('storage/' . $cbtSchoolLogo) }}" alt="Logo Sekolah" class="w-9 h-9 rounded-xl object-contain bg-white border border-neutral-200 dark:border-neutral-700 p-0.5 shrink-0 shadow-xs">
                    @else
                        <div class="w-9 h-9 rounded-xl bg-accent-600 flex items-center justify-center text-white shrink-0 shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7"/>
                            </svg>
                        </div>
                    @endif
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="flex flex-col min-w-0 truncate">
                        <span class="font-bold text-sm text-neutral-900 dark:text-white tracking-tight truncate leading-tight group-hover:text-accent-600 transition-colors">
                            {{ $cbtSchoolName ?? 'SMA Negeri 1 CBT Unggulan' }}
                        </span>
                        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400 leading-tight truncate mt-0.5">
                            Tahun Ajaran {{ $cbtAcademicYear ?? '2026/2027' }}
                        </span>
                    </div>
                </a>

                <!-- Tombol Close Mobile -->
                <button
                    type="button"
                    @click="mobileSidebarOpen = false"
                    class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-800 dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 lg:hidden cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Menu Navigasi Berkategori -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
                <!-- Grup UTAMA -->
                <x-sidebar-group title="Menu Utama" />
                <x-sidebar-item href="{{ route('guru.dashboard') }}" :active="request()->routeIs('guru.dashboard')" title="Dashboard">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </x-sidebar-item>

                <!-- Grup BANK SOAL -->
                <x-sidebar-group title="Bank Soal" />
                <x-sidebar-item href="{{ route('guru.soal.index') }}" :active="request()->routeIs('guru.soal.index')" title="Kategori & Bank Soal">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('guru.soal.create') }}" :active="request()->routeIs('guru.soal.create')" title="Buat Soal Baru">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-sidebar-item>

                <!-- Grup UJIAN & PENILAIAN -->
                <x-sidebar-group title="Ujian & Penilaian" />
                <x-sidebar-item href="{{ route('guru.ujian.index') }}" :active="request()->routeIs('guru.ujian.*')" title="Jadwal & Token Ujian">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('guru.penilaian.koreksi-list') }}" :active="request()->routeIs('guru.penilaian.koreksi*')" title="Koreksi Essay">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('guru.penilaian.rekap') }}" :active="request()->routeIs('guru.penilaian.rekap')" title="Rekap Nilai Siswa">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('guru.cetak.kartu-peserta') }}" :active="request()->routeIs('guru.cetak.kartu-peserta*')" title="Cetak Kartu Siswa">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                    </svg>
                </x-sidebar-item>

                <!-- Grup DOKUMENTASI -->
                <x-sidebar-group title="Dokumentasi" />
                <x-sidebar-item href="{{ route('docs') }}" :active="false" title="Buku Panduan" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </x-sidebar-item>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar bg-neutral-100 dark:bg-neutral-950">
            <x-navbar roleTitle="Guru Pengampu" roleBadgeClass="bg-accent-700 text-white" />

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
