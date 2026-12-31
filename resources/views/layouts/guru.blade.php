<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-100 dark:bg-neutral-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Guru - CBT System' }}</title>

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
        <!-- Sidebar Guru (Floating / Docked via Customizer) -->
        <aside
            class="cbt-role-guru cbt-sidebar fixed inset-y-0 left-0 z-50 flex flex-col bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl text-neutral-800 dark:text-neutral-100 lg:static lg:inset-auto shrink-0 border-r border-neutral-200/80 dark:border-neutral-800/90"
            :class="{
                'translate-x-0': mobileSidebarOpen,
                '-translate-x-full lg:translate-x-0': !mobileSidebarOpen,
                'w-[268px]': !sidebarCollapsed || mobileSidebarOpen,
                'lg:w-[84px]': sidebarCollapsed && !mobileSidebarOpen,
                'rounded-r-3xl lg:rounded-3xl lg:my-3 lg:ml-3 lg:border': sidebarMode === 'floating',
                'rounded-r-2xl lg:rounded-none lg:my-0 lg:ml-0 lg:border-y-0 lg:border-l-0': sidebarMode === 'docked'
            }"
        >
            <!-- Header Sidebar (Logo & Brand: Nama Sekolah & Tahun Ajaran) -->
            <div class="flex items-center justify-between h-[70px] px-4 border-b border-neutral-100 dark:border-neutral-800/80 shrink-0">
                <a href="{{ route('guru.dashboard') }}" class="flex items-center space-x-3 overflow-hidden min-w-0 group" title="{{ $cbtSchoolName ?? 'SMA Negeri 1 CBT Unggulan' }} - Tahun Ajaran {{ $cbtAcademicYear ?? '2026/2027' }}" aria-label="CBT GURU">
                    @if (!empty($cbtSchoolLogo))
                        <img src="{{ asset('storage/' . $cbtSchoolLogo) }}" alt="Logo Sekolah" class="w-10 h-10 rounded-2xl object-contain bg-white border border-neutral-200/80 dark:border-neutral-700 p-0.5 shrink-0 shadow-xs transition-transform duration-200 group-hover:scale-105">
                    @else
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-accent-600 to-teal-700 flex items-center justify-center text-white shrink-0 shadow-md shadow-accent-600/25 transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7"/>
                            </svg>
                        </div>
                    @endif
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="flex flex-col min-w-0 truncate">
                        <span class="font-bold text-sm text-neutral-900 dark:text-white tracking-tight truncate leading-tight group-hover:text-accent-600 transition-colors">
                            {{ $cbtSchoolName ?? 'SMA Negeri 1 CBT Unggulan' }}
                        </span>
                        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400 leading-tight truncate mt-0.5">
                            Tahun Ajaran {{ $cbtAcademicYear ?? '2026/2027' }}
                        </span>
                    </div>
                </a>

                <!-- Tombol Close Mobile -->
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

            <!-- Menu Navigasi Berkategori -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
                <!-- Grup UTAMA -->
                <x-sidebar-group title="Menu Utama" />
                <x-sidebar-item href="{{ route('guru.dashboard') }}" :active="request()->routeIs('guru.dashboard')" title="Dashboard">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </x-sidebar-item>

                @php
                    $guruUser = auth()->user();
                    $canBankSoalRead = $guruUser?->canModule('bank_soal', 'read') ?? false;
                    $canBankSoalCreate = $guruUser?->canModule('bank_soal', 'create') ?? false;
                    $canUjianRead = $guruUser?->canModule('ujian', 'read') ?? false;
                    $canKoreksiRead = $guruUser?->canModule('koreksi_nilai', 'read') ?? false;
                    $canAdminUjianRead = $guruUser?->canModule('administrasi_ujian', 'read') ?? false;
                    $canDaftarHadirRead = $guruUser?->canModule('daftar_hadir_mapel', 'read') ?? false;
                    $canAgendaRead = $guruUser?->canModule('agenda_harian', 'read') ?? false;
                    $canAbsenPiketRead = $guruUser?->canModule('absen_piket', 'read') ?? false;
                    $canRestitusiRead = $guruUser?->canModule('restitusi', 'read') ?? false;
                    $canBkRead = ($guruUser?->isBk() || $guruUser?->isAdmin()) && ($guruUser?->canModule('bk_konseling', 'read') ?? false);
                @endphp

                <!-- Grup BANK SOAL -->
                @if ($canBankSoalRead || $canBankSoalCreate)
                    <x-sidebar-group title="Bank Soal" />
                    @if ($canBankSoalRead)
                        <x-sidebar-item href="{{ route('guru.soal.index') }}" :active="request()->routeIs('guru.soal.index')" title="Kategori & Bank Soal">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canBankSoalCreate)
                        <x-sidebar-item href="{{ route('guru.soal.create') }}" :active="request()->routeIs('guru.soal.create')" title="Buat Soal Baru">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                @endif

                <!-- Grup UJIAN & PENILAIAN -->
                @if ($canUjianRead || $canKoreksiRead || $canAdminUjianRead)
                    <x-sidebar-group title="Ujian & Penilaian" />
                    @if ($canUjianRead)
                        <x-sidebar-item href="{{ route('guru.ujian.index') }}" :active="request()->routeIs('guru.ujian.*')" title="Jadwal & Token Ujian">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canKoreksiRead)
                        <x-sidebar-item href="{{ route('guru.penilaian.koreksi-list') }}" :active="request()->routeIs('guru.penilaian.koreksi*')" title="Koreksi Essay">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </x-sidebar-item>
                        <x-sidebar-item href="{{ route('guru.penilaian.rekap') }}" :active="request()->routeIs('guru.penilaian.rekap')" title="Rekap Nilai Siswa">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </x-sidebar-item>
                        <x-sidebar-item href="{{ route('guru.penilaian.analisis') }}" :active="request()->routeIs('guru.penilaian.analisis*')" title="Analisis Soal 0 & 1">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                            </svg>
                        </x-sidebar-item>
                        <x-sidebar-item href="{{ route('guru.penilaian.buku-nilai') }}" :active="request()->routeIs('guru.penilaian.buku-nilai*')" title="Buku Nilai & e-Rapor">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canAdminUjianRead)
                        <x-sidebar-item href="{{ route('guru.cetak.kartu-peserta') }}" :active="request()->routeIs('guru.cetak.kartu-peserta*')" title="Cetak Kartu Siswa">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                @endif

                @if ($canDaftarHadirRead || $canAgendaRead || $canAbsenPiketRead || $canRestitusiRead || $canBkRead)
                    <x-sidebar-group title="Presensi & Agenda" />
                    @if ($canDaftarHadirRead)
                        <x-sidebar-item href="{{ route('guru.presensi.daftar-hadir') }}" :active="request()->routeIs('guru.presensi.daftar-hadir')" title="Daftar Hadir Siswa">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canAgendaRead)
                        <x-sidebar-item href="{{ route('guru.presensi.agenda-harian') }}" :active="request()->routeIs('guru.presensi.agenda-harian')" title="Agenda Harian">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canAbsenPiketRead)
                        <x-sidebar-item href="{{ route('guru.rekap-absen') }}" :active="request()->routeIs('guru.rekap-absen')" title="Rekap Absen Harian">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canRestitusiRead)
                        <x-sidebar-item href="{{ route('guru.buku-poin') }}" :active="request()->routeIs('guru.buku-poin*')" title="Catatan Restitusi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($canBkRead)
                        <x-sidebar-item href="{{ route('guru.bk') }}" :active="request()->routeIs('guru.bk*')" title="Bimbingan Konseling">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                @endif

                @php
                    $showPengawasTask = ($guruUser?->isPengawasRuang() ?? false) && (($guruUser?->canModule('monitoring_ujian', 'read') ?? false) || $canAdminUjianRead);
                    $showPiketTask = ($guruUser?->isAnyPiketOfficer() || $guruUser?->isAdmin() || $guruUser?->isKesiswaan()) && $canAbsenPiketRead;
                    $showWaliKelasTask = $guruUser?->isWaliKelas() ?? false;
                    $showSekretarisTask = $guruUser?->isSekretarisAkademik() ?? false;
                    $showWakaAkademikTask = $guruUser?->is_waka_akademik ?? false;
                    $showWakaKesiswaanTask = $guruUser?->is_waka_kesiswaan ?? false;
                $showPanitiaPemilosTask = $guruUser?->canManagePemilos() ?? false;
                    $showKepalaSekolahTask = $guruUser?->is_kepala_sekolah ?? false;
                @endphp
                @if ($showPengawasTask || $showPiketTask || $showWaliKelasTask || $showSekretarisTask || $showWakaAkademikTask || $showWakaKesiswaanTask || $showPanitiaPemilosTask || $showKepalaSekolahTask)
                    <x-sidebar-group title="Tugas Tambahan" />
                    @if ($showKepalaSekolahTask)
                        <x-sidebar-item href="{{ route('portal.kepala-sekolah') }}" :active="request()->routeIs('portal.kepala-sekolah*')" title="Portal Kepala Sekolah">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h6M9 13h6M9 17h6"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showWakaAkademikTask)
                        <x-sidebar-item href="{{ route('waka.dashboard') }}" :active="request()->routeIs('waka.*')" title="Portal Waka Akademik">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showWakaKesiswaanTask)
                        <x-sidebar-item href="{{ route('kesiswaan.rekap-absen') }}" :active="request()->routeIs('kesiswaan.*')" title="Portal Waka Kesiswaan">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showPanitiaPemilosTask)
                        <x-sidebar-item href="{{ route('evoting.panitia') }}" :active="request()->routeIs('evoting.*')" title="E-Voting OSIS (Pemilos)">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showSekretarisTask)
                        <x-sidebar-item href="{{ route('sekretaris.index') }}" :active="request()->routeIs('sekretaris.*')" title="Sekretaris Akademik">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showWaliKelasTask)
                        <x-sidebar-item href="{{ route('wali-kelas.dashboard') }}" :active="false" title="Portal Wali Kelas">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showPengawasTask)
                        <x-sidebar-item href="{{ route('pengawas.dashboard') }}" :active="false" title="Tugas Pengawas Ruang">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                    @if ($showPiketTask)
                        <x-sidebar-item href="{{ route('guru.piket') }}" :active="request()->routeIs('guru.piket*')" title="Absen Piket Harian">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-sidebar-item>
                    @endif
                @endif
                @if (auth()->check() && (auth()->user()->isBk() || auth()->user()->isAnggotaKesiswaan()) && auth()->user()->canModule('prestasi_siswa', 'read'))
                    <x-sidebar-item href="{{ route('guru.prestasi') }}" :active="request()->routeIs('guru.prestasi*')" title="Anak Berprestasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                        </svg>
                    </x-sidebar-item>
                @endif

                <!-- Grup DOKUMENTASI -->
                <x-sidebar-group title="Dokumentasi" />
                <x-sidebar-item href="{{ route('docs', ['path' => 'panduan-guru/index.html']) }}" :active="false" title="Panduan Guru" target="_blank">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </x-sidebar-item>
            </nav>

            <!-- Footer Sidebar Ringkas -->
            <div class="p-3 border-t border-neutral-100 dark:border-neutral-800/80 shrink-0">
                <a
                    href="{{ route('guru.profile') }}"
                    class="flex items-center p-2 rounded-2xl bg-neutral-50/90 dark:bg-neutral-800/70 hover:bg-accent-50/70 dark:hover:bg-neutral-800 border border-neutral-200/60 dark:border-neutral-700/60 transition-all group"
                    :class="(sidebarCollapsed && !mobileSidebarOpen) ? 'justify-center' : 'space-x-2.5'"
                    title="Profil Guru Pengampu"
                >
                    <div class="w-8 h-8 rounded-xl bg-accent-100 dark:bg-accent-900/60 text-accent-800 dark:text-accent-300 flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'G', 0, 1)) }}
                    </div>
                    <div x-show="!sidebarCollapsed || mobileSidebarOpen" class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-neutral-800 dark:text-neutral-100 truncate">{{ auth()->user()->name ?? 'Guru Pengampu' }}</p>
                        <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 truncate">Portal Guru</p>
                    </div>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-0 overflow-y-auto overflow-x-hidden cbt-custom-scrollbar">
            <x-navbar roleTitle="Guru Pengampu" roleBadgeClass="bg-accent-700 text-white" />

            <main class="flex-1 p-4 pb-24 sm:p-6 sm:pb-12 lg:p-8 lg:pb-8 cbt-fluid-main cbt-page-guru">
                @include('layouts.partials._default-password-banner')
                {{ $slot ?? '' }}
                @yield('content')
            </main>
            @include('layouts.partials._global-footer', ['footerSuffix' => 'Portal Guru'])
        </div>
    </div>

    <x-ui-customizer />

    @livewireScripts
    @include('layouts.partials._flash-swal')
</body>
</html>
