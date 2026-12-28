<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950 scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $evotingSchoolName = $cbtSchoolName ?? \App\Models\CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan');
        $evotingSchoolLogo = $cbtSchoolLogo ?? (\App\Models\CbtSetting::get('school_logo') ?: null);
        $evotingAcademicYear = $cbtAcademicYear ?? \App\Models\CbtSetting::get('academic_year', '2026/2027');
    @endphp
    <title>{{ $title ?? 'E-Voting OSIS (Pemilos)' }} — {{ $evotingSchoolName }}</title>

    @include('layouts.partials._layout-head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._brand-theme')
    @livewireStyles
    @stack('styles')
</head>
<body class="min-h-screen antialiased text-neutral-800 dark:text-neutral-100 cbt-app-canvas font-sans flex flex-col">
    @if (empty($hideEvotingHeader))
        <header class="sticky top-0 z-30 bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl border-b border-neutral-200/80 dark:border-neutral-800/90 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-[70px] flex items-center justify-between gap-4">
                <a href="{{ route('evoting.index') }}" class="flex items-center space-x-3 overflow-hidden min-w-0 group">
                    @if ($evotingSchoolLogo)
                        <img src="{{ asset('storage/' . $evotingSchoolLogo) }}" alt="Logo Sekolah" class="w-10 h-10 rounded-2xl object-contain bg-white border border-neutral-200/80 dark:border-neutral-700 p-0.5 shrink-0 shadow-xs transition-transform duration-200 group-hover:scale-105">
                    @else
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-primary-600 to-indigo-600 flex items-center justify-center text-white font-black text-sm shrink-0 shadow-md shadow-primary-600/25">
                            OS
                        </div>
                    @endif
                    <div class="flex flex-col min-w-0 truncate">
                        <span class="font-bold text-sm text-neutral-900 dark:text-white tracking-tight truncate leading-tight group-hover:text-primary transition-colors">
                            {{ $evotingSchoolName }}
                        </span>
                        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400 leading-tight truncate mt-0.5">
                            Portal E-Voting OSIS (Pemilos) &bull; TA {{ $evotingAcademicYear }}
                        </span>
                    </div>
                </a>

                <div class="flex items-center gap-2 shrink-0">
                    @isset($headerActions)
                        {{ $headerActions }}
                    @endisset
                    @yield('headerActions')
                    <button
                        type="button"
                        onclick="const isDark = document.documentElement.classList.toggle('dark'); try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}"
                        class="p-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:text-primary hover:border-primary/40 transition cursor-pointer"
                        title="Ubah Mode Gelap / Terang"
                        aria-label="Ubah Mode Gelap / Terang"
                    >
                        <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                    </button>
                </div>
            </div>
        </header>
    @endif

    <main class="flex-1 w-full">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @if (empty($hideEvotingFooter))
        @include('layouts.partials._global-footer', [
            'footerContainerClass' => 'max-w-7xl mx-auto px-4 sm:px-6',
            'footerSuffix' => 'E-Voting OSIS (Pemilos)',
            'defaultFooterBadge' => 'Pilihan Rahasia (LUBERJURDIL)',
        ])
    @endif

    @livewireScripts
    @stack('scripts')
</body>
</html>
