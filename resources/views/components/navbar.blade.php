@props(['roleTitle' => 'Pengguna', 'roleBadgeClass' => 'bg-primary text-white'])

@php
    $userRole = auth()->user()?->role ?? 'siswa';
    $dashboardRoute = match ($userRole) {
        'admin' => route('admin.dashboard'),
        'guru' => route('guru.dashboard'),
        default => route('siswa.dashboard'),
    };

    $routeName = request()->route()?->getName() ?? '';
    $tab = request()->query('tab');

    $crumbs = match ($routeName) {
        // Admin
        'admin.dashboard' => [['label' => 'Dashboard', 'url' => null]],
        'admin.profile' => [['label' => 'Akun', 'url' => null], ['label' => 'Profil Saya', 'url' => null]],
        'admin.users' => [['label' => 'Master Data', 'url' => null], ['label' => 'Data Pengguna', 'url' => null]],
        'admin.kelas' => [['label' => 'Master Data', 'url' => null], ['label' => 'Data Kelas', 'url' => null]],
        'admin.naik-kelas' => [['label' => 'Master Data', 'url' => null], ['label' => 'Kenaikan Kelas', 'url' => null]],
        'admin.mapel' => [['label' => 'Master Data', 'url' => null], ['label' => 'Mata Pelajaran', 'url' => null]],
        'admin.mulok' => [['label' => 'Master Data', 'url' => null], ['label' => 'Modul Muatan Lokal', 'url' => null]],
        'admin.guru-mapel' => [['label' => 'Master Data', 'url' => null], ['label' => 'Penugasan Guru', 'url' => null]],
        'admin.monitoring' => [['label' => 'Monitoring', 'url' => null], ['label' => 'Monitoring Ujian', 'url' => null]],
        'admin.rekap' => [['label' => 'Laporan', 'url' => null], ['label' => 'Statistik & Rekap', 'url' => null]],
        'admin.cetak.kartu-peserta' => [['label' => 'Laporan', 'url' => null], ['label' => 'Cetak Kartu Ujian', 'url' => null]],
        'admin.settings' => [['label' => 'Pengaturan', 'url' => null], ['label' => 'Pengaturan CBT', 'url' => null]],

        // Guru
        'guru.dashboard' => [['label' => 'Dashboard', 'url' => null]],
        'guru.profile' => [['label' => 'Akun', 'url' => null], ['label' => 'Profil Saya', 'url' => null]],
        'guru.soal.index' => [['label' => 'Bank Soal', 'url' => null], ['label' => 'Kategori & Bank Soal', 'url' => null]],
        'guru.soal.paket' => [['label' => 'Bank Soal', 'url' => route('guru.soal.index')], ['label' => 'Detail Paket Soal', 'url' => null]],
        'guru.soal.create' => [['label' => 'Bank Soal', 'url' => route('guru.soal.index')], ['label' => 'Buat Soal Baru', 'url' => null]],
        'guru.soal.edit' => [['label' => 'Bank Soal', 'url' => route('guru.soal.index')], ['label' => 'Edit Butir Soal', 'url' => null]],
        'guru.ujian.index' => [['label' => 'Ujian & Penilaian', 'url' => null], ['label' => 'Jadwal & Token Ujian', 'url' => null]],
        'guru.ujian.create' => [['label' => 'Jadwal Ujian', 'url' => route('guru.ujian.index')], ['label' => 'Buat Jadwal Baru', 'url' => null]],
        'guru.ujian.edit' => [['label' => 'Jadwal Ujian', 'url' => route('guru.ujian.index')], ['label' => 'Edit Jadwal Ujian', 'url' => null]],
        'guru.ujian.monitoring' => [['label' => 'Jadwal Ujian', 'url' => route('guru.ujian.index')], ['label' => 'Monitoring Ujian', 'url' => null]],
        'guru.penilaian.koreksi-list' => [['label' => 'Penilaian', 'url' => null], ['label' => 'Koreksi Essay', 'url' => null]],
        'guru.penilaian.koreksi' => [['label' => 'Koreksi Essay', 'url' => route('guru.penilaian.koreksi-list')], ['label' => 'Lembar Koreksi', 'url' => null]],
        'guru.penilaian.rekap' => [['label' => 'Penilaian', 'url' => null], ['label' => 'Rekap Nilai Siswa', 'url' => null]],
        'guru.cetak.kartu-peserta' => [['label' => 'Ujian & Penilaian', 'url' => null], ['label' => 'Cetak Kartu Siswa', 'url' => null]],

        // Siswa
        'siswa.dashboard' => [['label' => 'Dashboard', 'url' => null]],
        'siswa.profile' => [['label' => 'Akun', 'url' => null], ['label' => 'Profil Saya', 'url' => null]],
        'siswa.ujian.index' => match ($tab) {
            'riwayat' => [['label' => 'Ujian & Tes', 'url' => route('siswa.ujian.index')], ['label' => 'Riwayat & Hasil', 'url' => null]],
            'mendatang' => [['label' => 'Ujian & Tes', 'url' => route('siswa.ujian.index')], ['label' => 'Jadwal Mendatang', 'url' => null]],
            default => [['label' => 'Ujian & Tes', 'url' => null], ['label' => 'Ujian Tersedia', 'url' => null]],
        },
        'siswa.riwayat-nilai.index' => [['label' => 'Ujian & Tes', 'url' => null], ['label' => 'Riwayat Nilai & Transkrip', 'url' => null]],
        'siswa.tata-tertib' => [['label' => 'Informasi', 'url' => null], ['label' => 'Tata Tertib Ujian', 'url' => null]],

        // Umum
        'profile' => [['label' => 'Akun', 'url' => null], ['label' => 'Pengaturan Profil', 'url' => null]],
        default => [['label' => $roleTitle, 'url' => null]],
    };
@endphp

<header
    class="sticky z-30 flex items-center justify-between shrink-0 px-3.5 sm:px-5 cbt-navbar bg-white/85 dark:bg-neutral-900/85 border-neutral-200/75 dark:border-neutral-800/80 transition-all duration-200 rounded-none"
    :class="navbarMode === 'docked'
        ? 'top-0 mx-0 mt-0 h-16 max-h-16 border-b'
        : 'top-3 mx-4 sm:mx-6 lg:mx-8 mt-3 h-15 max-h-15 border'"
>
    <!-- Sisi Kiri: Tombol Toggle Sidebar & Breadcrumb Navigasi -->
    <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0">
        <!-- Toggle Mobile Drawer -->
        <button
            type="button"
            @click="mobileSidebarOpen = true"
            class="p-2 text-neutral-600 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-neutral-100/80 dark:hover:bg-neutral-800 rounded-xl lg:hidden cursor-pointer focus:outline-none transition-colors shrink-0"
            aria-label="Buka Menu"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <!-- Toggle Desktop Collapse -->
        <button
            type="button"
            @click="toggleSidebar()"
            class="hidden lg:flex p-2 text-neutral-600 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-neutral-100/80 dark:hover:bg-neutral-800 rounded-xl cursor-pointer focus:outline-none transition-all duration-200 active:scale-95 shrink-0"
            title="Sembunyikan / Tampilkan Sidebar"
            aria-label="Toggle Sidebar"
        >
            <svg class="w-5 h-5 transition-transform duration-300" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
            </svg>
        </button>

        <!-- Breadcrumb Navigasi -->
        <nav aria-label="Breadcrumb" class="flex items-center min-w-0 text-xs sm:text-[13px]">
            <ol class="flex items-center gap-1.5 min-w-0">
                <li class="shrink-0 flex items-center">
                    <a
                        href="{{ $dashboardRoute }}"
                        class="p-1.5 rounded-lg text-neutral-500 dark:text-neutral-400 hover:text-primary dark:hover:text-primary-400 hover:bg-neutral-100/80 dark:hover:bg-neutral-800 transition-colors flex items-center gap-1.5"
                        title="Ke Dashboard"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span class="hidden md:inline font-medium">{{ $roleTitle }}</span>
                    </a>
                </li>

                @foreach ($crumbs as $crumb)
                    @php $isLast = $loop->last; @endphp
                    <li class="flex items-center gap-1.5 min-w-0 {{ !$isLast ? 'hidden sm:flex' : '' }}">
                        <svg class="w-3.5 h-3.5 text-neutral-400 dark:text-neutral-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>

                        @if ($crumb['url'] && !$isLast)
                            <a
                                href="{{ $crumb['url'] }}"
                                class="font-medium text-neutral-500 dark:text-neutral-400 hover:text-primary dark:hover:text-primary-400 transition-colors truncate"
                            >
                                {{ $crumb['label'] }}
                            </a>
                        @elseif ($isLast)
                            <span class="cbt-crumb-chip font-semibold text-neutral-900 dark:text-white px-2.5 py-1 rounded-none bg-neutral-100/90 dark:bg-neutral-800/90 truncate max-w-[170px] sm:max-w-xs">
                                {{ $crumb['label'] }}
                            </span>
                        @else
                            <span class="font-medium text-neutral-500 dark:text-neutral-400 truncate">
                                {{ $crumb['label'] }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    </div>

    <!-- Sisi Kanan: Dark Mode Toggle, Profil & Logout Dropdown -->
    <div
        class="flex items-center space-x-2 sm:space-x-3"
        x-data="{
            userMenuOpen: false,
            isDark: document.documentElement.classList.contains('dark'),
            toggleDark() {
                if (window.toggleCbtTheme) {
                    this.isDark = window.toggleCbtTheme();
                } else {
                    this.isDark = !this.isDark;
                    if (this.isDark) {
                        document.documentElement.classList.add('dark');
                        localStorage.setItem('cbt_theme', 'dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                        localStorage.setItem('cbt_theme', 'light');
                    }
                }
            }
        }"
        x-init="
            window.addEventListener('cbt-theme-changed', (e) => {
                isDark = e.detail.isDark;
            });
        "
    >
        <!-- Toggle Switch Dark Mode (Uiverse.io by jubayer-10) -->
        <div class="w-[78px] h-9 flex items-center justify-center shrink-0 overflow-visible">
            <div class="transform scale-[0.68] origin-center shrink-0">
                <label class="inline-flex items-center relative cursor-pointer select-none" :title="isDark ? 'Beralih ke Mode Terang (Light)' : 'Beralih ke Mode Gelap (Dark)'">
                    <input
                        class="peer hidden"
                        id="toggle-dark-mode"
                        type="checkbox"
                    :checked="isDark"
                    @change="toggleDark()"
                    aria-label="Toggle Dark Mode"
                />
                <div
                    class="relative w-[110px] h-[50px] bg-neutral-200 dark:bg-zinc-600 peer-checked:bg-zinc-500 rounded-full after:absolute after:content-[''] after:w-[40px] after:h-[40px] after:bg-gradient-to-r after:from-orange-500 after:to-yellow-400 peer-checked:after:from-zinc-900 peer-checked:after:to-zinc-900 after:rounded-full after:top-[5px] after:left-[5px] active:after:w-[50px] peer-checked:after:left-[105px] peer-checked:after:translate-x-[-100%] shadow-inner duration-300 after:duration-300 after:shadow-md"
                ></div>
                <!-- Sun Icon SVG -->
                <svg
                    viewBox="0 0 24 24"
                    data-name="Layer 1"
                    id="Layer_1_sun"
                    xmlns="http://www.w3.org/2000/svg"
                    class="fill-white peer-checked:opacity-40 absolute w-6 h-6 left-[13px] pointer-events-none transition-opacity duration-300 z-10"
                >
                    <path
                        d="M12,17c-2.76,0-5-2.24-5-5s2.24-5,5-5,5,2.24,5,5-2.24,5-5,5ZM13,0h-2V5h2V0Zm0,19h-2v5h2v-5ZM5,11H0v2H5v-2Zm19,0h-5v2h5v-2Zm-2.81-6.78l-1.41-1.41-3.54,3.54,1.41,1.41,3.54-3.54ZM7.76,17.66l-1.41-1.41-3.54,3.54,1.41,1.41,3.54-3.54Zm0-11.31l-3.54-3.54-1.41,1.41,3.54,3.54,1.41-1.41Zm13.44,13.44l-3.54-3.54-1.41,1.41,3.54,3.54,1.41-1.41Z"
                    ></path>
                </svg>
                <!-- Moon Icon SVG -->
                <svg
                    viewBox="0 0 24 24"
                    data-name="Layer 1"
                    id="Layer_1_moon"
                    xmlns="http://www.w3.org/2000/svg"
                    class="fill-neutral-400 opacity-60 peer-checked:opacity-100 peer-checked:fill-white absolute w-6 h-6 right-[13px] pointer-events-none transition-all duration-300 z-10"
                >
                    <path
                        d="M12.009,24A12.067,12.067,0,0,1,.075,10.725,12.121,12.121,0,0,1,10.1.152a13,13,0,0,1,5.03.206,2.5,2.5,0,0,1,1.8,1.8,2.47,2.47,0,0,1-.7,2.425c-4.559,4.168-4.165,10.645.807,14.412h0a2.5,2.5,0,0,1-.7,4.319A13.875,13.875,0,0,1,12.009,24Zm.074-22a10.776,10.776,0,0,0-1.675.127,10.1,10.1,0,0,0-8.344,8.8A9.928,9.928,0,0,0,4.581,18.7a10.473,10.473,0,0,0,11.093,2.734.5.5,0,0,0,.138-.856h0C9.883,16.1,9.417,8.087,14.865,3.124a.459.459,0,0,0,.127-.465.491.491,0,0,0-.356-.362A10.68,10.68,0,0,0,12.083,2ZM20.5,12a1,1,0,0,1-.97-.757l-.358-1.43L17.74,9.428a1,1,0,0,1,.035-1.94l1.4-.325.351-1.406a1,1,0,0,1,1.94,0l.355,1.418,1.418.355a1,1,0,0,1,0,1.94l-1.418.355-.355,1.418A1,1,0,0,1,20.5,12ZM16,14a1,1,0,0,0,2,0A1,1,0,0,0,16,14Zm6,4a1,1,0,0,0,2,0A1,1,0,0,0,22,18Z"
                    ></path>
                </svg>
            </label>
            </div>
        </div>

        <!-- Tombol Kustomisasi Tampilan (Floating / Tetap Sidebar & Navbar) -->
        <button
            type="button"
            @click="customizerOpen = true"
            class="p-2 rounded-xl text-neutral-600 dark:text-neutral-300 hover:text-primary dark:hover:text-primary-400 hover:bg-primary-50/70 dark:hover:bg-neutral-800 transition-all duration-150 cursor-pointer focus:outline-none relative"
            title="Atur Gaya Sidebar & Tampilan"
            aria-label="Kustomisasi Tampilan"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
            </svg>
            <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 rounded-full bg-primary"></span>
        </button>

        <div class="h-5 w-px bg-neutral-200 dark:bg-neutral-700"></div>

        <!-- Profil Dropdown -->
        <div class="relative">
            <button
                type="button"
                @click="userMenuOpen = !userMenuOpen"
                @click.away="userMenuOpen = false"
                class="flex items-center space-x-2.5 px-2 py-1.5 rounded-xl hover:bg-neutral-100/80 dark:hover:bg-neutral-800/80 focus:outline-none cursor-pointer transition-all duration-150"
                aria-expanded="false"
            >
                <!-- Avatar Foto atau Inisial -->
                @if (auth()->user()?->foto)
                    <img src="{{ asset('storage/' . auth()->user()->foto) }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-neutral-200/80 dark:ring-neutral-700 shrink-0">
                @else
                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-neutral-800 to-neutral-700 dark:from-neutral-700 dark:to-neutral-600 text-white flex items-center justify-center font-bold text-sm shrink-0 shadow-xs">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>
                @endif
                
                <div class="hidden md:flex flex-col text-left">
                    <span class="text-sm font-semibold text-neutral-900 dark:text-neutral-100 leading-tight">
                        {{ auth()->user()->name ?? 'Pengguna' }}
                    </span>
                    <span class="text-[11px] text-neutral-500 dark:text-neutral-400 leading-tight">
                        {{ auth()->user()->nomor_induk ?? auth()->user()->email ?? '-' }}
                    </span>
                </div>

                <svg class="w-4 h-4 text-neutral-400 dark:text-neutral-400 transition-transform duration-200 hidden sm:block" :class="userMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <!-- Dropdown Menu -->
            <div
                x-show="userMenuOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="transform opacity-0 scale-95 -translate-y-1"
                x-transition:enter-end="transform opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="transform opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="transform opacity-0 scale-95 -translate-y-1"
                class="cbt-dropdown-panel absolute right-0 mt-2.5 w-60 bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl rounded-none shadow-xl border border-neutral-200/80 dark:border-neutral-800 p-1.5 z-50 text-neutral-700 dark:text-neutral-200"
                style="display: none;"
            >
                <div class="px-4 py-2 border-b border-neutral-100 dark:border-neutral-800 flex items-center gap-2.5">
                    @if (auth()->user()?->foto)
                        <img src="{{ asset('storage/' . auth()->user()->foto) }}" alt="{{ auth()->user()->name }}" class="w-10 h-10 rounded-full object-cover border border-neutral-200 dark:border-neutral-700 shrink-0">
                    @endif
                    <div class="overflow-hidden min-w-0">
                        <p class="text-xs text-neutral-500 dark:text-neutral-400">Masuk sebagai</p>
                        <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 truncate">{{ auth()->user()->email }}</p>
                    </div>
                </div>

                <div class="py-1 space-y-0.5">
                    <a
                        href="{{ route('profile') }}"
                        class="w-full text-left px-3 py-2 rounded-xl text-sm text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100/80 dark:hover:bg-neutral-800 hover:text-neutral-900 dark:hover:text-white flex items-center space-x-2.5 transition font-medium"
                    >
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Pengaturan Profil</span>
                    </a>

                    <a
                        href="{{ route('docs') }}"
                        target="_blank"
                        class="w-full text-left px-3 py-2 rounded-xl text-sm text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100/80 dark:hover:bg-neutral-800 hover:text-neutral-900 dark:hover:text-white flex items-center space-x-2.5 transition font-medium"
                    >
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <span>Buku Panduan & Unduh PDF</span>
                    </a>

                    <button
                        type="button"
                        onclick="confirmLogout()"
                        class="w-full text-left px-3 py-2 rounded-xl text-sm text-danger hover:bg-danger-50 dark:hover:bg-danger-950/30 flex items-center space-x-2.5 transition cursor-pointer font-medium"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar (Logout)</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Form Logout Tersembunyi -->
<form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
    @csrf
</form>

<script>
function confirmLogout() {
    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Konfirmasi Keluar',
            text: 'Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem?',
            icon: 'question',
            confirmText: 'Ya, Keluar',
            cancelText: 'Batal',
            confirmColor: '#dc2626', // solid danger
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('logout-form').submit();
            }
        });
    } else {
        document.getElementById('logout-form').submit();
    }
}
</script>
