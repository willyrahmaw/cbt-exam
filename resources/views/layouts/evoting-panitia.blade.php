<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Panel Panitia E-Voting OSIS (Pemilos)' }}</title>

    @include('layouts.partials._layout-head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._brand-theme')
    @livewireStyles
    @stack('styles')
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

    @php
        $backRoute = auth()->user()?->isAdmin()
            ? route('admin.dashboard')
            : ((auth()->user()?->isKesiswaan() || auth()->user()?->isWakaKesiswaan()) ? route('kesiswaan.index') : route('siswa.dashboard'));
        $backLabel = auth()->user()?->isAdmin()
            ? 'Dashboard Admin'
            : ((auth()->user()?->isKesiswaan() || auth()->user()?->isWakaKesiswaan()) ? 'Portal Kesiswaan' : 'Dashboard Siswa');
        $activeEventParam = request()->query('event');
        $navQuery = $activeEventParam ? ['event' => $activeEventParam] : [];
    @endphp

    <div class="flex h-dvh overflow-hidden">
        <!-- Sidebar Panitia E-Voting (Floating / Docked via Customizer) -->
        <aside
            class="cbt-role-admin cbt-sidebar fixed inset-y-0 left-0 z-50 flex flex-col bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl text-neutral-800 dark:text-neutral-100 lg:static lg:inset-auto shrink-0 border-r border-neutral-200/80 dark:border-neutral-800/90"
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
                <a href="{{ route('evoting.panitia') }}" class="flex items-center space-x-3 overflow-hidden min-w-0 group" title="E-Voting OSIS (Pemilos)">
                    @if (!empty($cbtSchoolLogo))
                        <img src="{{ asset('storage/' . $cbtSchoolLogo) }}" alt="Logo Sekolah" class="w-10 h-10 rounded-2xl object-contain bg-white border border-neutral-200/80 dark:border-neutral-700 p-0.5 shrink-0 shadow-xs transition-transform duration-200 group-hover:scale-105">
                    @else
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-primary-600 to-indigo-600 flex items-center justify-center text-white shrink-0 shadow-md shadow-primary-600/25 font-black text-sm">
                            OS
                        </div>
                    @endif
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="flex flex-col min-w-0 truncate">
                        <span class="font-bold text-sm text-neutral-900 dark:text-white tracking-tight truncate leading-tight group-hover:text-primary transition-colors">
                            E-Voting OSIS
                        </span>
                        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400 leading-tight truncate mt-0.5">
                            {{ $cbtSchoolName ?? 'Pemilos Digital' }}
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

            <!-- Navigasi Menu Panitia -->
            <nav class="flex-1 overflow-y-auto py-3 px-3 space-y-1 cbt-custom-scrollbar">
                <x-sidebar-group title="Kelola Pemilos" />
                <x-sidebar-item href="{{ route('evoting.panitia', $navQuery) }}" :active="request()->routeIs('evoting.panitia')" title="Event Pemilihan">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.paslon', $navQuery) }}" :active="request()->routeIs('evoting.panitia.paslon')" title="Paslon / Kandidat">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.dpt', $navQuery) }}" :active="request()->routeIs('evoting.panitia.dpt')" title="DPT & Token Pemilih">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.hasil', $navQuery) }}" :active="request()->routeIs('evoting.panitia.hasil')" title="Rekap & Arsip Hasil">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.tampilan', $navQuery) }}" :active="request()->routeIs('evoting.panitia.tampilan')" title="Tampilan Bilik">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.audit-logs', $navQuery) }}" :active="request()->routeIs('evoting.panitia.audit-logs')" title="Log Aktivitas">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.bast') }}" :active="false" title="Cetak BAST" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.panitia.sk') }}" :active="false" title="SK Penetapan Pemenang" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                    </svg>
                </x-sidebar-item>

                <x-sidebar-group title="Publik & Monitoring" />
                <x-sidebar-item href="{{ route('evoting.live', $navQuery) }}" :active="false" title="Quick Count Live" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </x-sidebar-item>
                <x-sidebar-item href="{{ route('evoting.index', $navQuery) }}" :active="false" title="Bilik Suara" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-sidebar-item>

                <x-sidebar-group title="Navigasi Portal" />
                <x-sidebar-item href="{{ $backRoute }}" :active="false" :title="$backLabel">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                    </svg>
                </x-sidebar-item>
            </nav>

            <!-- Footer Sidebar Ringkas -->
            <div class="p-3 border-t border-neutral-100 dark:border-neutral-800/80 shrink-0">
                <div
                    class="flex items-center p-2 rounded-2xl bg-neutral-50/90 dark:bg-neutral-800/70 border border-neutral-200/60 dark:border-neutral-700/60"
                    :class="(sidebarCollapsed && !mobileSidebarOpen) ? 'justify-center' : 'space-x-2.5'"
                >
                    <div class="w-8 h-8 rounded-xl bg-primary-100 dark:bg-primary-900/60 text-primary-700 dark:text-primary-300 flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}
                    </div>
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-neutral-800 dark:text-neutral-100 truncate">{{ auth()->user()->name ?? 'Panitia' }}</p>
                        <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 truncate">Panitia Pemilos</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-0 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
            <x-navbar roleTitle="Pemilos" roleBadgeClass="bg-primary text-white" />

            <main class="flex-1 p-4 pb-24 sm:p-6 sm:pb-12 lg:p-8 lg:pb-8 cbt-fluid-main cbt-page-admin">
                @include('layouts.partials._default-password-banner')
                {{ $slot ?? '' }}
                @yield('content')
            </main>
            @include('layouts.partials._global-footer', ['footerSuffix' => 'E-Voting OSIS (Pemilos)'])
        </div>
    </div>

    <x-ui-customizer />

    @livewireScripts
    @include('layouts.partials._flash-swal')
</body>
</html>
