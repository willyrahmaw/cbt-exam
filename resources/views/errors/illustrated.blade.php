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
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="web_standard" name="shell-type">
    <title>@yield('title') - {{ $schoolName }}</title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    <!-- Vite Assets (App CSS & JS with SweetAlert2) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Tailwind Config for Play CDN Fallback -->
    <script id="tailwind-config">
    window.tailwind = window.tailwind || {};
    window.tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                colors: {
                    "tertiary-container": "#331d00",
                    "inverse-surface": "#213145",
                    "tertiary-fixed-dim": "#ffb95f",
                    "on-tertiary-fixed": "#2a1700",
                    "on-secondary-fixed": "#00174b",
                    "on-tertiary-container": "#c07a00",
                    "on-secondary-fixed-variant": "#003ea8",
                    "on-primary": "#ffffff",
                    "on-surface": "#0b1c30",
                    "on-tertiary-fixed-variant": "#653e00",
                    "primary": "#070235",
                    "surface-dim": "#cbdbf5",
                    "surface-variant": "#d3e4fe",
                    "surface-container-low": "#eff4ff",
                    "on-background": "#0b1c30",
                    "surface-container-lowest": "#ffffff",
                    "inverse-on-surface": "#eaf1ff",
                    "primary-fixed": "#e3dfff",
                    "surface-tint": "#5b598c",
                    "outline-variant": "#c8c5d0",
                    "surface-container-highest": "#d3e4fe",
                    "on-secondary-container": "#fefcff",
                    "surface-container": "#e5eeff",
                    "tertiary-fixed": "#ffddb8",
                    "surface-bright": "#f8f9ff",
                    "inverse-primary": "#c4c1fb",
                    "on-secondary": "#ffffff",
                    "secondary-fixed-dim": "#b4c5ff",
                    "error": "#ba1a1a",
                    "on-surface-variant": "#47464f",
                    "surface-container-high": "#dce9ff",
                    "outline": "#787680",
                    "on-error-container": "#93000a",
                    "tertiary": "#140900",
                    "primary-fixed-dim": "#c4c1fb",
                    "primary-container": "#1e1b4b",
                    "on-error": "#ffffff",
                    "on-primary-fixed": "#181445",
                    "secondary": "#0051d5",
                    "error-container": "#ffdad6",
                    "secondary-fixed": "#dbe1ff",
                    "on-primary-fixed-variant": "#444173",
                    "on-tertiary": "#ffffff",
                    "surface": "#f8f9ff",
                    "background": "#f8f9ff",
                    "on-primary-container": "#8683ba",
                    "secondary-container": "#316bf3"
                },
                borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
                spacing: { "margin": "2rem", "space-lg": "1.5rem", "space-md": "1rem", "margin-mobile": "1rem", "gutter": "1.5rem", "gutter-mobile": "1rem", "space-sm": "0.5rem", "space-xl": "2.5rem", "space-xs": "0.25rem" },
                fontFamily: {
                    "body-md": ["Inter", "sans-serif"],
                    "display-hero": ["Plus Jakarta Sans", "sans-serif"],
                    "label-lg": ["Plus Jakarta Sans", "sans-serif"],
                    "body-sm": ["Inter", "sans-serif"],
                    "title-md": ["Plus Jakarta Sans", "sans-serif"],
                    "label-sm": ["Plus Jakarta Sans", "sans-serif"],
                    "label-md": ["Plus Jakarta Sans", "sans-serif"],
                    "body-lg": ["Inter", "sans-serif"],
                    "headline-md": ["Plus Jakarta Sans", "sans-serif"],
                    "headline-lg": ["Plus Jakarta Sans", "sans-serif"],
                    "headline-lg-mobile": ["Plus Jakarta Sans", "sans-serif"],
                    "display-hero-mobile": ["Plus Jakarta Sans", "sans-serif"],
                    "headline-sm": ["Plus Jakarta Sans", "sans-serif"]
                },
                fontSize: {
                    "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                    "display-hero": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800" }],
                    "label-lg": ["14px", { "lineHeight": "20px", "letterSpacing": "0.01em", "fontWeight": "600" }],
                    "body-sm": ["14px", { "lineHeight": "20px", "fontWeight": "400" }],
                    "title-md": ["18px", { "lineHeight": "24px", "fontWeight": "600" }],
                    "label-sm": ["11px", { "lineHeight": "14px", "letterSpacing": "0.04em", "fontWeight": "700" }],
                    "label-md": ["12px", { "lineHeight": "16px", "letterSpacing": "0.02em", "fontWeight": "600" }],
                    "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                    "headline-md": ["24px", { "lineHeight": "32px", "letterSpacing": "-0.01em", "fontWeight": "700" }],
                    "headline-lg": ["36px", { "lineHeight": "44px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                    "headline-lg-mobile": ["26px", { "lineHeight": "34px", "letterSpacing": "-0.01em", "fontWeight": "700" }],
                    "display-hero-mobile": ["32px", { "lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "800" }],
                    "headline-sm": ["20px", { "lineHeight": "28px", "fontWeight": "600" }]
                }
            }
        }
    };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Bulletproof CSS Styles for Error Page (Guaranteed Render in All Scenarios) -->
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
        }
        ::-webkit-scrollbar { display: none; }

        /* Material Symbols Outlined Icon Display */
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined', -apple-system, sans-serif !important;
            font-weight: normal;
            font-style: normal;
            font-size: 24px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            font-feature-settings: 'liga';
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
            vertical-align: middle;
        }

        /* Typography */
        .font-headline-lg { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 700; }
        .font-title-md { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 600; }
        .font-label-lg { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 600; }
        .font-label-md { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 600; }
        .font-label-sm { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 700; }
        .font-body-md { font-family: 'Inter', system-ui, sans-serif; font-weight: 400; }
        .font-body-sm { font-family: 'Inter', system-ui, sans-serif; font-weight: 400; }

        .text-headline-lg { font-size: 36px; line-height: 44px; letter-spacing: -0.02em; }
        .text-title-md { font-size: 18px; line-height: 24px; }
        .text-label-lg { font-size: 14px; line-height: 20px; letter-spacing: 0.01em; }
        .text-label-md { font-size: 12px; line-height: 16px; letter-spacing: 0.02em; }
        .text-label-sm { font-size: 11px; line-height: 14px; letter-spacing: 0.04em; }
        .text-body-md { font-size: 16px; line-height: 24px; }
        .text-body-sm { font-size: 14px; line-height: 20px; }

        /* Colors */
        .bg-background { background-color: #f8f9ff; }
        .bg-primary { background-color: #070235; }
        .bg-primary-container { background-color: #1e1b4b; }
        .bg-secondary { background-color: #0051d5; }
        .bg-secondary-container { background-color: #316bf3; }
        .bg-secondary-fixed { background-color: #dbe1ff; }
        .bg-secondary-fixed\/30 { background-color: rgba(219, 225, 255, 0.3); }
        .bg-surface-container-high { background-color: #dce9ff; }
        .bg-surface-container-low { background-color: #eff4ff; }
        .bg-surface-container-lowest { background-color: #ffffff; }
        .bg-surface-container { background-color: #e5eeff; }
        .bg-surface-variant { background-color: #d3e4fe; }
        .bg-surface-variant\/50 { background-color: rgba(211, 228, 254, 0.5); }
        .bg-tertiary-fixed { background-color: #ffddb8; }
        .bg-error { background-color: #ba1a1a; }

        .text-primary { color: #070235; }
        .text-secondary { color: #0051d5; }
        .text-on-primary { color: #ffffff; }
        .text-on-secondary { color: #ffffff; }
        .text-on-secondary-fixed { color: #00174b; }
        .text-on-tertiary-fixed { color: #2a1700; }
        .text-on-surface { color: #0b1c30; }
        .text-on-surface-variant { color: #47464f; }
        .text-on-surface-variant\/80 { color: rgba(71, 70, 79, 0.8); }
        .text-outline { color: #787680; }
        .text-error { color: #ba1a1a; }
        .text-on-error { color: #ffffff; }

        .border-surface-container { border-color: #e5eeff; }
        .border-surface-container\/60 { border-color: rgba(229, 238, 255, 0.6); }
        .border-secondary\/20 { border-color: rgba(0, 81, 213, 0.2); }

        /* Spacings */
        .px-margin { padding-left: 2rem; padding-right: 2rem; }
        .py-space-lg { padding-top: 1.5rem; padding-bottom: 1.5rem; }
        .p-space-md { padding: 1rem; }
        .p-space-sm { padding: 0.5rem; }
        .px-space-md { padding-left: 1rem; padding-right: 1rem; }
        .pt-space-lg { padding-top: 1.5rem; }
        .mb-space-lg { margin-bottom: 1.5rem; }
        .mb-space-md { margin-bottom: 1rem; }
        .mb-space-sm { margin-bottom: 0.5rem; }
        .mb-space-xl { margin-bottom: 2.5rem; }
        .gap-space-md { gap: 1rem; }
        .gap-space-sm { gap: 0.5rem; }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-background font-body-md text-on-surface antialiased min-h-screen flex flex-col selection:bg-secondary-fixed selection:text-on-secondary-fixed">
    @php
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
    @endphp

    <main class="w-full min-h-screen bg-background flex flex-col justify-between py-space-lg px-margin selection:bg-secondary-fixed selection:text-on-secondary-fixed relative overflow-hidden">
        <div class="w-full max-w-4xl mx-auto flex flex-col items-center justify-center flex-1 my-auto text-center relative z-10">
            <div class="pointer-events-none absolute -top-32 left-1/2 -translate-x-1/2 w-96 h-96 rounded-full bg-secondary-fixed/30 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-0 right-10 w-72 h-72 rounded-full bg-surface-variant/50 blur-2xl"></div>
            
            <a class="inline-flex items-center gap-2.5 mb-space-lg group transition-transform hover:scale-105" href="{{ $homeUrl }}">
                <div class="w-9 h-9 rounded-xl bg-primary text-white flex items-center justify-center font-black text-base shadow-xs shrink-0">
                    {{ strtoupper(substr($schoolName, 0, 1)) ?: 'C' }}
                </div>
                <div class="flex flex-col text-left">
                    <span class="font-title-md text-title-md text-primary font-bold leading-tight tracking-tight">{{ $schoolName }}</span>
                    <span class="font-label-sm text-label-sm text-secondary tracking-wider uppercase font-semibold">Portal Ujian Berbasis Komputer</span>
                </div>
            </a>

            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container-high text-secondary font-label-sm text-label-sm font-bold uppercase tracking-wider mb-space-md">
                <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                <span>@yield('badge-text', 'Kesalahan 404 • Halaman Tidak Ditemukan')</span>
            </div>

            <h1 class="font-headline-lg text-headline-lg sm:text-[44px] text-primary tracking-tight font-extrabold max-w-2xl mb-space-sm leading-tight">
                @yield('headline', 'Halaman Portal CBT Tidak Ditemukan')
            </h1>

            <p class="font-body-md text-body-md text-on-surface-variant max-w-xl mx-auto mb-space-lg">
                @yield('message', 'Alamat tautan (URL) atau rute portal CBT yang Anda tuju tidak tersedia, salah ketik, atau telah dipindahkan. Jangan khawatir, progres sesi ujian serta data akun peserta Anda tetap aman tersimpan di server pusat.')
            </p>

            <div class="w-full max-w-xl bg-surface-container-lowest p-2 rounded-xl shadow-md border border-surface-container mb-space-md">
                <form class="flex flex-col sm:flex-row gap-2" id="cbt-token-form" action="{{ $homeUrl }}" method="GET">
                    <div class="relative flex-1 flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-secondary text-[22px] pointer-events-none">search</span>
                        <input class="w-full bg-surface-container-low text-on-surface placeholder:text-outline font-body-sm text-body-sm pl-11 pr-4 py-2.5 rounded-lg outline-none focus:bg-surface-container-lowest transition-all" id="token-query" name="q" placeholder="Cari menu ujian, panduan CBT, atau ruang kelas..." type="text">
                    </div>
                    <button class="px-space-md py-2.5 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md font-semibold hover:bg-secondary-container transition-all flex items-center justify-center gap-1.5 shadow-sm cursor-pointer" type="submit">
                        <span>Cari Halaman</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                </form>
            </div>

            <div class="w-full max-w-xl mb-space-md p-space-sm px-4 rounded-lg bg-secondary-fixed/30 border border-secondary/20 flex items-center gap-2.5 text-left text-on-surface font-body-sm text-body-sm">
                <span class="material-symbols-outlined text-secondary text-[20px] flex-shrink-0">security_update_warning</span>
                <p class="leading-tight">
                    <strong class="font-semibold text-primary">Informasi Sistem:</strong>
                    @yield('system-info', 'Pastikan Anda mengakses URL resmi dari kartu ujian atau pengawas. Jika masalah berlanjut, kembali ke beranda lobi ujian atau hubungi teknisi proctor.')
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-space-sm mb-space-xl">
                <a class="px-5 py-2.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold hover:bg-primary-container transition-all shadow-sm flex items-center gap-2 group cursor-pointer" href="{{ $homeUrl }}">
                    <span class="material-symbols-outlined text-[18px] group-hover:-translate-x-0.5 transition-transform">computer</span>
                    <span>{{ auth()->check() ? 'Kembali ke Lobi Ujian' : 'Kembali ke Halaman Login' }}</span>
                </a>
                @yield('extra-actions')
                <button type="button" onclick="panggilProctor()" class="px-4 py-2.5 rounded-lg bg-surface-container-lowest text-primary border border-surface-container font-label-md text-label-md font-semibold hover:bg-surface-container-high transition-all shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] text-error">support_agent</span>
                    <span>Panggil Pengawas / Proctor</span>
                </button>
            </div>

            <div class="w-full grid grid-cols-1 md:grid-cols-3 gap-space-md text-left">
                <a class="group bg-surface-container-lowest p-space-md rounded-xl border border-surface-container hover:shadow-md transition-all flex items-start gap-3" href="{{ $homeUrl }}">
                    <div class="w-10 h-10 rounded-lg bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed flex-shrink-0">
                        <span class="material-symbols-outlined text-[22px]">sync_saved_locally</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-0.5">
                            <h3 class="font-label-lg text-label-lg text-primary font-bold group-hover:text-secondary transition-colors truncate">Cek Status Sesi Ujian</h3>
                            <span class="material-symbols-outlined text-outline text-[16px] group-hover:translate-x-0.5 transition-transform">chevron_right</span>
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">Periksa sinkronisasi jawaban lokal dengan server pengawas.</p>
                    </div>
                </a>
                <a class="group bg-surface-container-lowest p-space-md rounded-xl border border-surface-container hover:shadow-md transition-all flex items-start gap-3" href="{{ auth()->check() && auth()->user()->role === 'siswa' ? route('siswa.tata-tertib') : url('/') }}">
                    <div class="w-10 h-10 rounded-lg bg-tertiary-fixed flex items-center justify-center text-on-tertiary-fixed flex-shrink-0">
                        <span class="material-symbols-outlined text-[22px]">menu_book</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-0.5">
                            <h3 class="font-label-lg text-label-lg text-primary font-bold group-hover:text-secondary transition-colors truncate">Panduan Teknis & FAQ</h3>
                            <span class="material-symbols-outlined text-outline text-[16px] group-hover:translate-x-0.5 transition-transform">chevron_right</span>
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">Solusi kendala browser terkunci (SEB), koneksi putus, atau timer beku.</p>
                    </div>
                </a>
                <div onclick="panggilProctor()" class="group bg-surface-container-lowest p-space-md rounded-xl border border-surface-container hover:shadow-md transition-all flex items-start gap-3 cursor-pointer">
                    <div class="w-10 h-10 rounded-lg bg-surface-variant flex items-center justify-center text-primary flex-shrink-0">
                        <span class="material-symbols-outlined text-[22px]">headset_mic</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-0.5">
                            <h3 class="font-label-lg text-label-lg text-primary font-bold group-hover:text-secondary transition-colors truncate">Hubungi Meja Pengawas</h3>
                            <span class="material-symbols-outlined text-outline text-[16px] group-hover:translate-x-0.5 transition-transform">chevron_right</span>
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">Bantuan darurat proctor dan reset sesi ujian terkunci.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full max-w-4xl mx-auto pt-space-lg mt-auto text-center font-label-sm text-label-sm text-on-surface-variant/80 border-t border-surface-container/60 relative z-10 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>© {{ date('Y') }} {{ $schoolName }} • ID Sesi: CBT-SES-{{ substr(md5(request()->ip() . date('Ymd')), 0, 8) }}</span>
            <div class="flex items-center gap-space-md">
                <span>Butuh bantuan pengawas?</span>
                <button type="button" onclick="panggilProctor()" class="text-secondary hover:underline font-semibold cursor-pointer">Helpdesk CBT</button>
                <span>•</span>
                <span class="text-outline">Server CBT: Online & Terenkripsi</span>
            </div>
        </div>
    </main>

    <script>
    function panggilProctor() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Bantuan Pengawas / Proctor CBT',
                text: 'Silakan angkat tangan Anda di ruang ujian untuk memanggil pengawas ruang CBT, atau laporkan kendala ke meja proctor.',
                icon: 'info',
                confirmButtonColor: '#0051d5',
                confirmButtonText: 'Tutup Notifikasi'
            });
        } else {
            alert('Bantuan Pengawas: Silakan angkat tangan Anda di ruang ujian untuk memanggil pengawas ruang CBT.');
        }
    }
    </script>
</body>
</html>
