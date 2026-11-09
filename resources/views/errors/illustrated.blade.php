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

    $homeUrl = route('login');
    if (auth()->check()) {
        $role = auth()->user()->role;
        if ($role === 'admin') {
            $homeUrl = route('admin.dashboard');
        } elseif ($role === 'guru') {
            $homeUrl = route('guru.dashboard');
        } elseif ($role === 'siswa') {
            $homeUrl = route('siswa.dashboard');
        }
    }

    $badgeColor = trim($__env->yieldContent('badge-color', 'primary'));
    $badgeClasses = match($badgeColor) {
        'danger' => 'bg-danger-50 dark:bg-danger-950/60 text-danger-700 dark:text-danger-400 border-danger-200 dark:border-danger-800',
        'warning' => 'bg-warning-50 dark:bg-warning-950/60 text-warning-700 dark:text-warning-400 border-warning-200 dark:border-warning-800',
        default => 'bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-400 border-primary-200 dark:border-primary-800',
    };
    $dotColor = match($badgeColor) {
        'danger' => 'bg-danger-600',
        'warning' => 'bg-warning-600',
        default => 'bg-primary-600',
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
<body class="min-h-screen bg-neutral-100 dark:bg-neutral-950 text-neutral-800 dark:text-neutral-100 font-sans flex flex-col justify-between antialiased p-4 sm:p-6">
    <!-- Header Ringkas -->
    <header class="w-full max-w-2xl mx-auto flex items-center justify-between py-2">
        <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 group transition" title="Kembali ke Beranda">
            <div class="w-9 h-9 rounded-xl bg-primary text-white flex items-center justify-center font-black text-sm tracking-wider shadow-xs shrink-0">
                {{ strtoupper(substr($schoolName, 0, 1)) ?: 'C' }}
            </div>
            <div class="text-left">
                <span class="block text-sm font-bold text-neutral-900 dark:text-white leading-tight">{{ $schoolName }}</span>
                <span class="block text-[11px] text-neutral-500 dark:text-neutral-400 font-medium">Sistem Ujian Berbasis Komputer</span>
            </div>
        </a>

        <div class="text-xs text-neutral-400 font-mono">
            Kode: <span class="font-bold text-neutral-700 dark:text-neutral-300">@yield('code', '404')</span>
        </div>
    </header>

    <!-- Kartu Pesan Error Utama -->
    <main class="w-full max-w-xl mx-auto my-auto py-6">
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 text-center space-y-5">
            <!-- Kode & Badge Status -->
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                    <span class="w-2 h-2 rounded-full {{ $dotColor }} animate-pulse"></span>
                    <span>@yield('badge-text', 'Terjadi Kesalahan')</span>
                </div>
                <div class="text-6xl sm:text-7xl font-black font-mono tracking-tight text-neutral-900 dark:text-white">
                    @yield('code', '404')
                </div>
            </div>

            <!-- Judul & Deskripsi -->
            <div class="space-y-2">
                <h1 class="text-xl sm:text-2xl font-black text-neutral-900 dark:text-white tracking-tight">
                    @yield('headline', 'Terjadi Kesalahan')
                </h1>
                <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed max-w-md mx-auto">
                    @yield('message', 'Halaman atau aksi yang Anda minta tidak dapat diselesaikan saat ini.')
                </p>
            </div>

            <!-- Kotak Info Tambahan Sistem -->
            @hasSection('system-info')
            <div class="text-xs text-neutral-600 dark:text-neutral-400 bg-neutral-50 dark:bg-neutral-800/60 rounded-xl p-3.5 border border-neutral-200 dark:border-neutral-700/80 text-left flex items-start gap-2.5">
                <svg class="w-4 h-4 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="leading-relaxed">
                    <strong class="font-bold text-neutral-800 dark:text-neutral-200">Petunjuk:</strong>
                    <span>@yield('system-info')</span>
                </div>
            </div>
            @endif

            <!-- Tombol Navigasi / Aksi -->
            <div class="pt-2 flex flex-wrap items-center justify-center gap-2.5">
                <a href="{{ $homeUrl }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-700 transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>{{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Halaman Login' }}</span>
                </a>

                @yield('extra-actions')

                <button type="button" onclick="history.length > 1 ? history.back() : window.location.href='{{ $homeUrl }}'" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-700 dark:text-neutral-200 text-xs font-bold transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Halaman Sebelumnya</span>
                </button>

                <button type="button" onclick="panggilProctor()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-600 dark:text-neutral-300 text-xs font-bold transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-warning-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span>Bantuan Proctor</span>
                </button>
            </div>
        </div>
    </main>

    <!-- Footer Ringkas -->
    <footer class="w-full max-w-2xl mx-auto py-3 text-center text-xs text-neutral-400 dark:text-neutral-500">
        <span>&copy; {{ date('Y') }} {{ $schoolName }}. Hak Cipta Dilindungi.</span>
    </footer>

    <script>
    function panggilProctor() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Bantuan Pengawas / Proctor',
                text: 'Silakan angkat tangan Anda di ruang ujian untuk meminta bantuan pengawas atau hubungi meja proctor CBT.',
                icon: 'info',
                confirmButtonColor: '#1d4ed8',
                confirmButtonText: 'Saya Mengerti'
            });
        } else {
            alert('Bantuan Pengawas: Silakan angkat tangan Anda di ruang ujian untuk memanggil pengawas ruang CBT.');
        }
    }
    </script>
</body>
</html>
