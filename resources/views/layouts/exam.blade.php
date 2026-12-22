<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Ujian Berlangsung - CBT System' }}</title>

    <script>
        if (localStorage.getItem('cbt_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._brand-theme')
    @livewireStyles

    <style>
        [x-cloak] {
            display: none !important;
        }
        /* Mobile Anti-Cheat Hardening: Cegah pull-to-refresh dan callout menu sentuh */
        body, html {
            overscroll-behavior-y: none;
            -webkit-touch-callout: none;
            -webkit-user-select: none;
            user-select: none;
        }
        input, textarea {
            -webkit-user-select: text;
            user-select: text;
        }
    </style>
</head>
<body class="min-h-full flex flex-col antialiased text-neutral-800 dark:text-neutral-100 bg-neutral-100 dark:bg-neutral-950 font-sans select-none">
    <div class="flex-1 flex flex-col bg-neutral-100 dark:bg-neutral-950">
        {{ $slot ?? '' }}
        @yield('content')
    </div>

    @livewireScripts
</body>
</html>
