@php
    $schoolName = 'CBT System';
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('cbt_settings')) {
            $schoolName = \App\Models\CbtSetting::get('school_name', config('app.name', 'CBT System'));
        } else {
            $schoolName = config('app.name', 'CBT System');
        }
    } catch (\Throwable $e) {
        $schoolName = config('app.name', 'CBT System');
    }

    if ($schoolName === 'Laravel' || empty($schoolName)) {
        $schoolName = 'CBT System';
    }

    $homeUrl = auth()->check()
        ? auth()->user()->dashboardUrl()
        : route('login');

    $errorCode = trim($__env->yieldContent('code', '404'));
    $illustration = match ($errorCode) {
        '401', '403' => [
            'src' => asset('images/error-lock.webp'),
            'alt' => 'Ilustrasi pintu terkunci dan kartu akses',
        ],
        '419', '429' => [
            'src' => asset('images/error-clock.webp'),
            'alt' => 'Ilustrasi jam pasir dan meja belajar',
        ],
        '500', '503' => [
            'src' => asset('images/error-maintenance.webp'),
            'alt' => 'Ilustrasi pemeliharaan komputer',
        ],
        default => [
            'src' => asset('images/error-desk.webp'),
            'alt' => 'Ilustrasi meja belajar dan berkas',
        ],
    };

    $badgeColor = trim($__env->yieldContent('badge-color', 'primary'));
    $accentText = match ($badgeColor) {
        'danger' => 'text-rose-700 dark:text-rose-400',
        'warning' => 'text-amber-700 dark:text-amber-400',
        default => 'text-blue-700 dark:text-blue-400',
    };
    $accentBorder = match ($badgeColor) {
        'danger' => 'border-rose-500',
        'warning' => 'border-amber-500',
        default => 'border-blue-600',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ $schoolName }}</title>

    <script>
        if (localStorage.getItem('cbt_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh w-full bg-white dark:bg-neutral-950 text-neutral-900 dark:text-neutral-100 font-sans antialiased flex flex-col justify-between overflow-x-hidden">
    <!-- Header -->
    <header class="w-full px-6 sm:px-10 lg:px-16 py-6 flex items-center justify-between border-b border-neutral-100 dark:border-neutral-800/80">
        <a href="{{ $homeUrl }}" class="flex items-center gap-3 group" title="Kembali ke Beranda">
            <div class="w-9 h-9 rounded-lg bg-neutral-900 dark:bg-white text-white dark:text-neutral-900 flex items-center justify-center font-black text-sm shrink-0">
                {{ strtoupper(substr($schoolName, 0, 1)) ?: 'C' }}
            </div>
            <div class="text-left leading-tight">
                <span class="block text-sm font-bold text-neutral-900 dark:text-white">{{ $schoolName }}</span>
                <span class="block text-[11px] text-neutral-500 dark:text-neutral-400">Sistem Ujian &amp; Portal Akademik</span>
            </div>
        </a>

        <span class="font-mono text-xs font-semibold text-neutral-500 dark:text-neutral-400">
            Error @yield('code', '404')
        </span>
    </header>

    <!-- Main Full-Screen Split -->
    <main class="flex-1 w-full px-6 sm:px-10 lg:px-16 py-10 sm:py-14 flex items-center">
        <div class="w-full max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
            <!-- Ilustrasi Editorial -->
            <div class="lg:col-span-6 flex items-center justify-center order-first lg:order-last">
                <div class="w-full max-w-md lg:max-w-lg rounded-3xl dark:bg-[#faf8f4] dark:p-4 dark:shadow-xl">
                    <img
                        src="{{ $illustration['src'] }}"
                        alt="{{ $illustration['alt'] }}"
                        class="w-full h-auto object-contain select-none dark:mix-blend-normal"
                        draggable="false"
                    >
                </div>
            </div>

            <!-- Copy & Actions -->
            <div class="lg:col-span-6 space-y-6 text-left">
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5 text-xs font-bold uppercase tracking-widest {{ $accentText }}">
                        <span class="font-mono">@yield('code', '404')</span>
                        <span class="text-neutral-300 dark:text-neutral-700">/</span>
                        <span>@yield('badge-text', 'Terjadi Kesalahan')</span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-neutral-900 dark:text-white leading-[1.12]">
                        @yield('headline', 'Terjadi Kesalahan')
                    </h1>

                    <p class="text-base text-neutral-600 dark:text-neutral-400 leading-relaxed max-w-lg">
                        @yield('message', 'Halaman atau aksi yang Anda minta tidak dapat diselesaikan saat ini.')
                    </p>
                </div>

                @hasSection('system-info')
                <div class="max-w-lg pl-4 py-1 border-l-2 {{ $accentBorder }} text-sm text-neutral-600 dark:text-neutral-300 leading-relaxed">
                    <span class="font-semibold text-neutral-900 dark:text-white">Petunjuk:</span>
                    @yield('system-info')
                </div>
                @endif

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="{{ $homeUrl }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-neutral-900 hover:bg-neutral-800 dark:bg-white dark:hover:bg-neutral-200 text-white dark:text-neutral-900 text-sm font-semibold transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>{{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Login' }}</span>
                    </a>

                    @yield('extra-actions')

                    <button type="button" onclick="history.length > 1 ? history.back() : window.location.href='{{ $homeUrl }}'" class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-900 text-neutral-700 dark:text-neutral-200 text-sm font-medium transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>Kembali</span>
                    </button>

                    <button type="button" onclick="panggilProctor()" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 text-sm font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline underline-offset-4 transition cursor-pointer">
                        Bantuan Proctor
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full px-6 sm:px-10 lg:px-16 py-5 border-t border-neutral-100 dark:border-neutral-800/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-neutral-500 dark:text-neutral-400">
        <span>&copy; {{ date('Y') }} {{ $schoolName }}</span>
        <span class="font-mono text-[11px]">Kode Status: @yield('code', '404')</span>
    </footer>

    <script>
    function panggilProctor() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Bantuan Pengawas / Proctor',
                text: 'Silakan angkat tangan Anda di ruang ujian untuk meminta bantuan pengawas atau hubungi meja proctor CBT.',
                icon: 'info',
                confirmButtonColor: '#171717',
                confirmButtonText: 'Saya Mengerti'
            });
        } else {
            alert('Bantuan Pengawas: Silakan angkat tangan Anda di ruang ujian untuk memanggil pengawas ruang CBT.');
        }
    }
    </script>
</body>
</html>
