<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Pengawas Ujian - CBT System' }}</title>

    @include('layouts.partials._layout-head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._brand-theme')
    @livewireStyles
</head>
<body
    class="h-full overflow-hidden antialiased text-neutral-800 dark:text-neutral-100 cbt-app-canvas font-sans"
    x-data="cbtLayoutShell()"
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

    <div class="flex h-dvh overflow-hidden">
        <!-- Sidebar Pengawas -->
        <aside
            class="cbt-role-pengawas cbt-sidebar fixed inset-y-0 left-0 z-50 flex flex-col bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl text-neutral-800 dark:text-neutral-100 lg:static lg:inset-auto shrink-0 border-r border-neutral-200/80 dark:border-neutral-800/90"
            :class="{
                'translate-x-0': mobileSidebarOpen,
                '-translate-x-full lg:translate-x-0': !mobileSidebarOpen,
                'w-[268px]': !sidebarCollapsed || mobileSidebarOpen,
                'lg:w-[84px]': sidebarCollapsed && !mobileSidebarOpen,
                'rounded-r-3xl lg:rounded-3xl lg:my-3 lg:ml-3 lg:border': sidebarMode === 'floating',
                'rounded-r-2xl lg:rounded-none lg:my-0 lg:ml-0 lg:border-y-0 lg:border-l-0': sidebarMode === 'docked'
            }"
        >
            <!-- Header Sidebar -->
            <div class="flex items-center justify-between h-[70px] px-4 border-b border-neutral-100 dark:border-neutral-800/80 shrink-0">
                <a href="{{ route('pengawas.dashboard') }}" class="flex items-center space-x-3 overflow-hidden min-w-0 group" title="{{ $cbtSchoolName ?? 'CBT System' }} - Tahun Ajaran {{ $cbtAcademicYear ?? '2026/2027' }}">
                    @if (!empty($cbtSchoolLogo))
                        <img src="{{ asset('storage/' . $cbtSchoolLogo) }}" alt="Logo Sekolah" class="w-10 h-10 rounded-2xl object-contain bg-white border border-neutral-200/80 dark:border-neutral-700 p-0.5 shrink-0 shadow-xs">
                    @else
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-amber-500 to-amber-700 flex items-center justify-center text-white shrink-0 shadow-md shadow-amber-600/25">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                    @endif
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="flex flex-col min-w-0 truncate">
                        <span class="font-bold text-sm text-neutral-900 dark:text-white tracking-tight truncate leading-tight group-hover:text-amber-600 transition-colors">
                            {{ $cbtSchoolName ?? 'CBT Pengawas' }}
                        </span>
                        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400 leading-tight truncate mt-0.5">
                            Ruang Pengawasan Ujian
                        </span>
                    </div>
                </a>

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

            <!-- Menu Navigasi Pengawas -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
                @php
                    $pengawasUser = auth()->user();
                    $canMonitoringRead = $pengawasUser?->canModule('monitoring_ujian', 'read') ?? false;
                    $canAdminUjianRead = $pengawasUser?->canModule('administrasi_ujian', 'read') ?? false;
                @endphp
                @if ($canMonitoringRead)
                    <x-sidebar-group title="Pengawasan Ujian" />
                    <x-sidebar-item href="{{ route('pengawas.dashboard') }}" :active="request()->routeIs('pengawas.dashboard') || request()->routeIs('pengawas.ujian.*')" title="Ruang & Jadwal Ujian">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </x-sidebar-item>
                @endif

                <x-sidebar-group title="Administrasi Ruang" />
                @if ($canAdminUjianRead)
                    <x-sidebar-item href="{{ route('pengawas.cetak.kartu-peserta') }}" :active="request()->routeIs('pengawas.cetak.kartu-peserta*')" title="Cetak Kartu Siswa">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                        </svg>
                    </x-sidebar-item>
                @endif
                <x-sidebar-item href="{{ route('docs', ['path' => 'panduan-pengawas/index.html']) }}" :active="false" title="Panduan Pengawas" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </x-sidebar-item>
                @if (auth()->user()?->role === 'guru')
                    <x-sidebar-group title="Lainnya" />
                    <x-sidebar-item href="{{ route('guru.dashboard') }}" :active="false" title="Kembali ke Portal Guru">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                        </svg>
                    </x-sidebar-item>
                @endif
            </nav>

            <!-- Footer Sidebar -->
            <div class="p-3 border-t border-neutral-100 dark:border-neutral-800/80 shrink-0">
                <a
                    href="{{ route('profile') }}"
                    class="flex items-center p-2 rounded-2xl bg-neutral-50/90 dark:bg-neutral-800/70 hover:bg-amber-50/70 dark:hover:bg-neutral-800 border border-neutral-200/60 dark:border-neutral-700/60 transition-all group"
                    :class="(sidebarCollapsed && !mobileSidebarOpen) ? 'justify-center' : 'space-x-2.5'"
                    title="Profil Pengawas"
                >
                    <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}
                    </div>
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-neutral-800 dark:text-neutral-100 truncate">{{ auth()->user()->name ?? 'Pengawas Ujian' }}</p>
                        <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 truncate">Pengawas Ruang</p>
                    </div>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-0 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
            <x-navbar roleTitle="Pengawas Ujian" roleBadgeClass="bg-amber-600 text-white" />

            <main class="flex-1 p-4 pb-24 sm:p-6 sm:pb-12 lg:p-8 lg:pb-8 cbt-fluid-main cbt-page-pengawas">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    <x-ui-customizer />

    @livewireScripts
    @include('layouts.partials._flash-swal')
</body>
</html>
