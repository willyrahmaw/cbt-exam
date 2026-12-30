<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $portalTitle ?? 'Portal Akademik - CBT System' }}</title>

    @include('layouts.partials._layout-head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._brand-theme')
    @livewireStyles
    @stack('styles')

    <style>
        .print-only {
            display: none;
        }
        @media print {
            @page {
                size: 330mm 215mm;
                margin: 1cm;
            }
            .print-only {
                display: block !important;
            }
            .print-only-grid {
                display: grid !important;
            }
            html, body {
                height: auto !important;
                overflow: visible !important;
                background: #fff !important;
                color: #000 !important;
                font-size: 9pt !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            html, body,
            .h-full, .h-screen, .h-dvh, .min-h-screen, .min-h-0,
            .overflow-hidden, .overflow-x-hidden, .overflow-y-auto, .overflow-x-auto, .overflow-auto {
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                overflow: visible !important;
                display: block !important;
            }
            .no-print, aside, header, nav, .cbt-navbar, .cbt-customizer, [role="dialog"] {
                display: none !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            main > div.rounded-2xl {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                background: #fff !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 8.5pt !important;
            }
            table th, table td {
                border: 1px solid #374151 !important;
                padding: 4px 6px !important;
            }
            table thead th {
                background-color: #f3f4f6 !important;
                color: #111827 !important;
                font-weight: 700 !important;
            }
            thead {
                display: table-header-group;
            }
            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            input[type="number"], input[type="text"], select {
                border: none !important;
                background: transparent !important;
                padding: 0 !important;
                appearance: none !important;
                -webkit-appearance: none !important;
            }
        }
    </style>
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
        <!-- Sidebar Portal -->
        <aside
            class="cbt-sidebar fixed inset-y-0 left-0 z-50 flex flex-col bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl text-neutral-800 dark:text-neutral-100 lg:static lg:inset-auto shrink-0 border-r border-neutral-200/80 dark:border-neutral-800/90"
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
                <a href="{{ url()->current() }}" class="flex items-center space-x-3 overflow-hidden min-w-0 group" title="{{ $portalTitle ?? 'Portal Akademik' }}">
                    @if (!empty($cbtSchoolLogo))
                        <img src="{{ asset('storage/' . $cbtSchoolLogo) }}" alt="Logo Sekolah" class="w-10 h-10 rounded-2xl object-contain bg-white border border-neutral-200/80 dark:border-neutral-700 p-0.5 shrink-0 shadow-xs">
                    @else
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center text-white font-black text-xs shrink-0 shadow-md shadow-blue-600/25">
                            CBT
                        </div>
                    @endif
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="flex flex-col min-w-0 truncate">
                        <span class="font-bold text-sm text-neutral-900 dark:text-white tracking-tight truncate leading-tight">
                            {{ $portalTitle ?? 'Portal Akademik' }}
                        </span>
                        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400 leading-tight truncate mt-0.5">
                            {{ $cbtSchoolName ?? 'CBT System' }}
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

            <!-- Menu Navigasi -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
                @if (!empty($navLinks))
                    @php
                        $groupedPortalNav = [];
                        foreach ($navLinks as $nav) {
                            $lbl = mb_strtolower((string) ($nav['label'] ?? ''));
                            $groupName = $nav['group'] ?? match (true) {
                                str_contains($lbl, 'dashboard'),
                                str_contains($lbl, 'executive summary'),
                                str_contains($lbl, 'grafik analitik') => 'Utama',
                                str_contains($lbl, 'administrasi ujian'),
                                str_contains($lbl, 'kartu peserta') => 'Ujian & Administrasi',
                                str_contains($lbl, 'nilai'),
                                str_contains($lbl, 'leger'),
                                str_contains($lbl, 'rapor sem'),
                                str_contains($lbl, 'remedial'),
                                str_contains($lbl, 'perbandingan'),
                                str_contains($lbl, 'progres input'),
                                str_contains($lbl, 'kunci & log'),
                                str_contains($lbl, 'ijazah'),
                                str_contains($lbl, 'skl') => 'Nilai & Akademik',
                                str_contains($lbl, 'karakter'),
                                str_contains($lbl, 'absen'),
                                str_contains($lbl, 'kehadiran'),
                                str_contains($lbl, 'catatan bk'),
                                str_contains($lbl, 'restitusi'),
                                str_contains($lbl, 'apresiasi'),
                                str_contains($lbl, 'prestasi'),
                                str_contains($lbl, 'pembinaan') => 'Karakter & Kesiswaan',
                                default => 'Menu',
                            };
                            $groupedPortalNav[$groupName][] = $nav;
                        }
                    @endphp

                    @foreach ($groupedPortalNav as $groupTitle => $items)
                        <x-sidebar-group :title="$groupTitle" />
                        @foreach ($items as $nav)
                            @php
                                $navLabelLower = mb_strtolower((string) ($nav['label'] ?? ''));
                                $iconPath = match (true) {
                                    str_contains($navLabelLower, 'dashboard') => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                                    str_contains($navLabelLower, 'leger') => 'M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z',
                                    str_contains($navLabelLower, 'rapor sem') => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                                    str_contains($navLabelLower, 'remedial') => 'M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z',
                                    str_contains($navLabelLower, 'perbandingan'),
                                    str_contains($navLabelLower, 'grafik') => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                                    str_contains($navLabelLower, 'kunci') => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
                                    str_contains($navLabelLower, 'progres'),
                                    str_contains($navLabelLower, 'absen'),
                                    str_contains($navLabelLower, 'kehadiran') => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                                    str_contains($navLabelLower, 'ijazah') => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
                                    str_contains($navLabelLower, 'karakter') => 'M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                    str_contains($navLabelLower, 'catatan bk') => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
                                    str_contains($navLabelLower, 'restitusi'),
                                    str_contains($navLabelLower, 'apresiasi') => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                                    str_contains($navLabelLower, 'prestasi') => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                                    str_contains($navLabelLower, 'kartu') => 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
                                    default => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                                };
                            @endphp
                            <x-sidebar-item href="{{ $nav['url'] }}" :active="!empty($nav['active'])" :title="$nav['label']">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"/>
                                </svg>
                            </x-sidebar-item>
                        @endforeach
                    @endforeach
                @else
                    <x-sidebar-group title="Menu" />
                    <x-sidebar-item href="{{ url()->current() }}" :active="true" title="{{ $portalTitle ?? 'Dashboard' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                    </x-sidebar-item>
                @endif

                @auth
                    @if (auth()->user()->role === 'guru')
                        <x-sidebar-group title="Lainnya" />
                        <x-sidebar-item href="{{ route('guru.dashboard') }}" :active="false" title="Kembali ke Portal Guru">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                            </svg>
                        </x-sidebar-item>
                    @elseif (auth()->user()->role === 'admin')
                        <x-sidebar-group title="Lainnya" />
                        <x-sidebar-item href="{{ route('admin.dashboard') }}" :active="false" title="Kembali ke Admin">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                @endauth
            </nav>

            <!-- Footer Sidebar -->
            <div class="p-3 border-t border-neutral-100 dark:border-neutral-800/80 shrink-0">
                @auth
                    <a
                        href="{{ route('profile') }}"
                        class="flex items-center p-2 rounded-2xl bg-neutral-50/90 dark:bg-neutral-800/70 hover:bg-blue-50/70 dark:hover:bg-neutral-800 border border-neutral-200/60 dark:border-neutral-700/60 transition-all group"
                        :class="(sidebarCollapsed && !mobileSidebarOpen) ? 'justify-center' : 'space-x-2.5'"
                        title="Profil Pengguna"
                    >
                        <div class="w-8 h-8 rounded-xl bg-blue-100 dark:bg-blue-900/60 text-blue-800 dark:text-blue-300 flex items-center justify-center font-bold text-xs shrink-0">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-neutral-800 dark:text-neutral-100 truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 truncate">{{ $portalSubtitle ?? strtoupper(auth()->user()->role) }}</p>
                        </div>
                    </a>
                @else
                    <div class="p-2 rounded-2xl bg-neutral-50/90 dark:bg-neutral-800/70 border border-neutral-200/60 dark:border-neutral-700/60 text-xs text-center text-neutral-500" x-show="!sidebarCollapsed || mobileSidebarOpen">
                        {{ $portalSubtitle ?? 'Pemantauan Orang Tua' }}
                    </div>
                @endauth
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-0 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
            @auth
                <x-navbar :roleTitle="$portalTitle ?? 'Akademik'" roleBadgeClass="bg-blue-600 text-white" />
            @else
                <header
                    class="no-print cbt-navbar shrink-0 h-[66px] px-4 sm:px-6 flex items-center justify-between bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl border-b border-neutral-200/80 dark:border-neutral-800/90 z-30"
                    :class="{
                        'lg:mx-3 lg:mt-3 lg:rounded-2xl lg:border': navbarMode === 'floating',
                        'lg:mx-0 lg:mt-0 lg:rounded-none': navbarMode === 'docked'
                    }"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="mobileSidebarOpen = true"
                            class="lg:hidden p-2 rounded-xl border border-neutral-200 dark:border-neutral-700 text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer"
                            aria-label="Buka menu"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <button
                            type="button"
                            @click="toggleSidebar()"
                            class="hidden lg:inline-flex p-2 rounded-xl text-neutral-500 hover:text-neutral-900 dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer transition"
                            title="Perkecil / Perluas Sidebar"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/></svg>
                        </button>
                        <span class="font-bold text-sm text-neutral-900 dark:text-white truncate">{{ $portalTitle ?? 'Pemantauan' }}</span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs font-medium text-neutral-500 hidden sm:inline">{{ now()->translatedFormat('l, d F Y') }}</span>
                        <button
                            type="button"
                            @click="customizerOpen = true"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 text-neutral-700 dark:text-neutral-200 text-xs font-semibold transition cursor-pointer"
                            title="Kustomisasi Tampilan"
                        >
                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                            </svg>
                            <span class="hidden sm:inline">Tampilan</span>
                        </button>
                    </div>
                </header>
            @endauth

            <main class="flex-1 p-4 pb-24 sm:p-6 sm:pb-12 lg:p-8 lg:pb-8 cbt-fluid-main space-y-6">
                <!-- Kop Surat Resmi Landscape (Hanya Tampil Saat Cetak) -->
                <div class="print-only pb-3 mb-4 border-b-4 border-double border-neutral-900">
                    @php
                        $printDinasLogo = \App\Models\CbtSetting::get('dinas_logo') ?: null;
                        $printHeaderPemerintah = \App\Models\CbtSetting::get('school_header_pemerintah', '');
                        $printHeaderDinas = \App\Models\CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN');
                        $printSchoolLogo = $cbtSchoolLogo ?? (\App\Models\CbtSetting::get('school_logo') ?: null);
                        $printAksaraJawa = \App\Models\CbtSetting::get('school_aksara_jawa', '');
                    @endphp
                    <div class="flex items-center justify-between gap-6 px-2">
                        <div class="w-20 h-20 flex items-center justify-center shrink-0">
                            @if (!empty($printDinasLogo))
                                <img src="{{ asset('storage/' . $printDinasLogo) }}" alt="Logo Dinas" class="w-20 h-20 object-contain">
                            @endif
                        </div>
                        <div class="flex-1 text-center leading-snug">
                            @if (!empty($printHeaderPemerintah))
                                <div class="text-[10.5pt] font-bold uppercase tracking-wide text-neutral-900">{{ $printHeaderPemerintah }}</div>
                            @endif
                            @if (!empty($printHeaderDinas))
                                <div class="text-[10.5pt] font-bold uppercase tracking-wide text-neutral-900">{{ $printHeaderDinas }}</div>
                            @endif
                            <div class="text-[15pt] font-black uppercase tracking-wide text-neutral-900">
                                {{ $cbtSchoolName ?? \App\Models\CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan') }}
                            </div>
                            @if (!empty($printAksaraJawa))
                                <div class="text-[11.5pt] text-neutral-900 mt-0.5" style="font-family: 'Noto Sans Javanese', 'Javanese Text', sans-serif;">{{ $printAksaraJawa }}</div>
                            @endif
                            <div class="text-[9.5pt] text-neutral-800 mt-0.5">
                                {{ \App\Models\CbtSetting::get('school_address', 'Sistem Asesmen & Akademik Terpadu') }}
                            </div>
                            @php
                                $pPhone = \App\Models\CbtSetting::get('school_phone', '');
                                $pFax = \App\Models\CbtSetting::get('school_fax', '');
                                $pEmail = \App\Models\CbtSetting::get('school_email', '');
                                $pWeb = \App\Models\CbtSetting::get('school_website', '');
                                $pTelpFax = array_filter([
                                    $pPhone !== '' ? 'Telepon: ' . $pPhone : null,
                                    $pFax !== '' ? 'Faksimile: ' . $pFax : null,
                                ]);
                                $pPoselLaman = array_filter([
                                    $pEmail !== '' ? 'Posel: ' . $pEmail : null,
                                    $pWeb !== '' ? 'Laman: ' . $pWeb : null,
                                ]);
                            @endphp
                            @if ($pTelpFax !== [] || $pPoselLaman !== [])
                                <div class="text-[9pt] text-neutral-800">
                                    {{ implode(' • ', array_filter([implode(', ', $pTelpFax), implode(', ', $pPoselLaman)])) }}
                                </div>
                            @endif
                            <div class="text-[8.5pt] text-neutral-600 mt-0.5">
                                <span class="font-bold uppercase">{{ $portalTitle ?? 'Dokumen Akademik' }}</span> • Dicetak: {{ now()->format('d/m/Y H:i') }}
                            </div>
                        </div>
                        <div class="w-20 h-20 flex items-center justify-center shrink-0">
                            @if (!empty($printSchoolLogo))
                                <img src="{{ asset('storage/' . $printSchoolLogo) }}" alt="Logo Sekolah" class="w-20 h-20 object-contain">
                            @endif
                        </div>
                    </div>
                </div>

                @if (session('success'))
                    <div class="no-print p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="no-print p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                @include('layouts.partials._default-password-banner')
                {{ $slot ?? '' }}
                @yield('content')

                <!-- Blok Tanda Tangan Resmi (Hanya Tampil Saat Cetak) -->
                @php
                    $leftRole = $printLeftRole ?? 'Kepala Sekolah';
                    $leftName = $printLeftName ?? \App\Models\CbtSetting::get('headmaster_name', 'Kepala Sekolah');
                    $leftNip = $printLeftNip ?? (\App\Models\CbtSetting::get('headmaster_nip') ?: '-');
                    $rightRole = $printRightRole ?? ($portalTitle ?? 'Petugas Akademik');
                    $rightName = $printRightName ?? (auth()->user()?->name ?? 'Panitia Akademik');
                    $rightNip = $printRightNip ?? (auth()->user()?->nomor_induk ?: '-');
                @endphp
                <div class="print-only pt-6 mt-6 break-inside-avoid">
                    <div class="grid grid-cols-2 gap-8 text-[10pt] text-neutral-900">
                        <div class="text-center">
                            <div>Mengetahui,</div>
                            <div class="font-semibold">{{ $leftRole }}</div>
                            <div class="h-16"></div>
                            <div class="font-bold underline">{{ $leftName }}</div>
                            <div class="text-[9.5pt]">NIP. {{ $leftNip }}</div>
                        </div>
                        <div class="text-center">
                            <div>{{ now()->translatedFormat('d F Y') }}</div>
                            <div class="font-semibold">{{ $rightRole }}</div>
                            <div class="h-16"></div>
                            <div class="font-bold underline">{{ $rightName }}</div>
                            <div class="text-[9.5pt]">NIP. {{ $rightNip }}</div>
                        </div>
                    </div>
                </div>
            </main>
            @include('layouts.partials._global-footer', ['footerSuffix' => 'Portal Akademik'])
        </div>
    </div>

    <x-ui-customizer />

    @livewireScripts
    @include('layouts.partials._flash-swal')
</body>
</html>
