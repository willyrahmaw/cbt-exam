<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'CBT System - Masuk' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._brand-theme')
    @livewireStyles
</head>
<body class="h-full antialiased text-neutral-800 bg-neutral-100 font-sans">
    {{ $slot ?? '' }}
    @yield('content')

    @livewireScripts
    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
