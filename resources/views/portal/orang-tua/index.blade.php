@extends($student ? 'layouts.portal' : 'layouts.guest')

@section('content')
    @if (! $student)
        <div
            class="min-h-dvh flex flex-col items-center justify-center p-4 sm:p-6 relative overflow-x-hidden"
            style="background-color: {{ $schoolUi['bg_color'] ?? '#f3f4f6' }};"
        >
            @if (($schoolUi['bg_mode'] ?? 'image') === 'text')
                <div
                    class="fixed inset-0 overflow-hidden pointer-events-none select-none"
                    style="opacity: {{ ((int) ($schoolUi['bg_opacity'] ?? 20)) / 100 }};"
                >
                    <div
                        class="absolute -inset-[55%] flex flex-wrap items-center justify-center content-center gap-x-3 gap-y-1"
                        style="transform: rotate({{ (int) ($schoolUi['bg_text_rotate'] ?? 0) }}deg);"
                    >
                        @for ($i = 0; $i < 420; $i++)
                            <span
                                class="font-bold tracking-wide whitespace-nowrap leading-tight uppercase"
                                style="color: {{ $schoolUi['bg_text_color'] ?? '#64748b' }}; font-size: {{ (int) ($schoolUi['bg_text_size'] ?? 14) }}px;"
                            >{{ $schoolUi['bg_text'] ?? $schoolUi['school_name'] }}</span>
                        @endfor
                    </div>
                </div>
            @else
                <div
                    class="fixed inset-0 {{ !empty($schoolUi['bg_image_is_custom']) ? 'bg-cover bg-center' : 'bg-repeat bg-center' }} pointer-events-none"
                    style="background-image: url('{{ $schoolUi['bg_image_url'] ?? '/images/doodle-bg.jpg' }}'); {{ !empty($schoolUi['bg_image_is_custom']) ? '' : 'background-size: 520px auto;' }} opacity: {{ ((int) ($schoolUi['bg_opacity'] ?? 40)) / 100 }};"
                ></div>
            @endif

            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-6 sm:p-8 space-y-5 shadow-2xl">
                <div class="flex flex-col items-center text-center pb-4 border-b border-neutral-100 dark:border-neutral-800">
                    @if (!empty($schoolUi['logo_url']))
                        <img src="{{ $schoolUi['logo_url'] }}" alt="Logo Sekolah" class="h-16 w-16 object-contain mb-2.5" />
                    @elseif (!empty($schoolUi['cover_url']) && ($schoolUi['cover_mode'] ?? 'cover') === 'logo')
                        <img src="{{ $schoolUi['cover_url'] }}" alt="Logo Sekolah" class="h-16 w-16 object-contain mb-2.5" />
                    @else
                        <div class="w-12 h-12 rounded-2xl bg-primary-100 text-primary-700 flex items-center justify-center mb-2.5">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                    @endif
                    <h2 class="text-lg font-black text-neutral-900 dark:text-white tracking-tight">Portal Pemantauan Orang Tua</h2>
                    <p class="text-xs font-semibold text-primary mt-0.5">{{ $schoolUi['school_name'] ?? config('app.name') }}</p>
                    @if (!empty($schoolUi['school_address']))
                        <p class="text-[11px] text-neutral-500 mt-0.5">{{ $schoolUi['school_address'] }}</p>
                    @endif
                </div>

                @if (session('error'))
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300 text-xs font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                <p class="text-xs text-neutral-500 leading-relaxed">
                    Masukkan <strong>NIS / NISN / Nomor Peserta</strong> anak dan <strong>PIN Akses Orang Tua</strong> (default: NIS / Nomor Induk anak jika PIN belum diatur).
                </p>

                <form method="POST" action="{{ route('portal.orang-tua.login') }}" class="space-y-4" x-data="{ showPin: false }">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">NIS / NISN / Nomor Peserta Anak</label>
                        <input
                            type="text"
                            name="identifier"
                            value="{{ old('identifier') }}"
                            required
                            placeholder="Contoh: 0012345671 atau CBT26-0001"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:outline-none focus:border-primary"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">PIN / Kode Akses</label>
                        <div class="relative">
                            <input
                                :type="showPin ? 'text' : 'password'"
                                name="pin"
                                required
                                placeholder="Masukkan PIN akses"
                                class="w-full px-3.5 py-2.5 pr-16 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:outline-none focus:border-primary"
                            />
                            <button
                                type="button"
                                @click="showPin = !showPin"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-neutral-500 hover:text-neutral-800 cursor-pointer"
                                x-text="showPin ? 'Tutup' : 'Lihat'"
                            ></button>
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white font-bold text-sm transition cursor-pointer shadow-xs">
                        Lihat Perkembangan Anak
                    </button>
                </form>

                <div class="pt-3 border-t border-neutral-100 dark:border-neutral-800 text-center">
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-neutral-500 hover:text-primary transition">
                        &larr; Kembali ke Halaman Login Utama
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="space-y-5">
            <!-- Header Profil Anak -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 shadow-xs">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-primary-100 dark:bg-primary-900/40 text-primary-800 dark:text-primary-200 flex items-center justify-center font-black text-lg shrink-0">
                        {{ strtoupper(substr($student->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-black text-lg text-neutral-900 dark:text-white truncate">{{ $student->name }}</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">
                            NIS: <strong>{{ $student->nis ?: ($student->nomor_induk ?? '-') }}</strong>
                            &bull; No. Peserta: <strong>{{ $student->nomor_peserta ?? '-' }}</strong>
                            &bull; Kelas: <strong>{{ $student->kelas?->nama ?? '-' }}</strong>
                            @if ($student->kelas?->waliKelas)
                                &bull; Wali Kelas: <strong>{{ $student->kelas->waliKelas->name }}</strong>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="no-print flex items-center gap-2">
                    <button
                        type="button"
                        onclick="window.print()"
                        class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 text-xs font-bold cursor-pointer"
                    >
                        Cetak Ringkasan
                    </button>
                    <form method="POST" action="{{ route('portal.orang-tua.logout') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">
                            Ganti Siswa / Keluar
                        </button>
                    </form>
                </div>
            </div>

            <!-- 1. DASHBOARD (RINGKASAN SAJA) -->
            @if (($activeTab ?? 'ringkasan') === 'ringkasan')
            <div class="space-y-5">
                @if (!empty($summaryStats['has_alpa_alert']) || ($summaryStats['total_perlu_tindak_lanjut'] ?? 0) > 0)
                    <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 p-4 text-xs text-amber-900 dark:text-amber-200 space-y-1">
                        <p class="font-bold">Perhatian &amp; Pendampingan Anak</p>
                        @if (!empty($summaryStats['has_alpa_alert']))
                            <p>&bull; Tercatat <strong>{{ $attendanceSummary['A'] }} hari Alpa (A)</strong>. Mohon koordinasi dengan Wali Kelas / Guru BK.</p>
                        @endif
                        @if (($summaryStats['total_perlu_tindak_lanjut'] ?? 0) > 0)
                            <p>&bull; Terdapat <strong>{{ $summaryStats['total_perlu_tindak_lanjut'] }} catatan perilaku</strong> yang memerlukan pendampingan bersama sekolah.</p>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 border-t-4 border-t-emerald-500 p-4 shadow-xs">
                        <div class="text-xs font-semibold text-neutral-500">Persentase Kehadiran</div>
                        <div class="text-2xl font-black text-emerald-600 mt-1.5 tabular-nums">
                            {{ $summaryStats['percent_hadir'] !== null ? $summaryStats['percent_hadir'].'%' : '-' }}
                        </div>
                        <div class="text-[11px] text-neutral-400 mt-0.5">{{ $attendanceSummary['H'] }} hadir dari {{ $attendanceSummary['total'] }} hari</div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 border-t-4 border-t-primary p-4 shadow-xs">
                        <div class="text-xs font-semibold text-neutral-500">Rata-rata Ujian CBT</div>
                        <div class="text-2xl font-black text-primary mt-1.5 tabular-nums">
                            {{ ($showParentCognitive ?? true) && $summaryStats['avg_ujian'] !== null ? number_format($summaryStats['avg_ujian'], 1) : '-' }}
                        </div>
                        <div class="text-[11px] text-neutral-400 mt-0.5">
                            {{ ($showParentCognitive ?? true) ? $summaryStats['total_ujian'].' ujian selesai' : 'Menunggu rilis sekolah' }}
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 border-t-4 border-t-teal-500 p-4 shadow-xs">
                        <div class="text-xs font-semibold text-neutral-500">Apresiasi / Positif</div>
                        <div class="text-2xl font-black text-teal-600 mt-1.5 tabular-nums">
                            {{ $summaryStats['total_apresiasi'] }}
                        </div>
                        <div class="text-[11px] text-neutral-400 mt-0.5">Catatan perilaku positif</div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 border-t-4 border-t-amber-500 p-4 shadow-xs">
                        <div class="text-xs font-semibold text-neutral-500">Catatan Restitusi</div>
                        <div class="text-2xl font-black text-amber-600 mt-1.5 tabular-nums">
                            {{ $summaryStats['total_restitusi'] }}
                        </div>
                        <div class="text-[11px] text-neutral-400 mt-0.5">Pendampingan karakter</div>
                    </div>
                </div>

                <!-- Pintasan Menu Portal Orang Tua -->
                <div class="no-print grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
                    <a href="{{ route('portal.orang-tua', ['tab' => 'kehadiran']) }}" class="group rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-emerald-400 hover:shadow-md p-4 transition shadow-xs flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-neutral-900 dark:text-white group-hover:text-emerald-700 transition">Kehadiran</p>
                            <p class="text-xs text-neutral-500 mt-0.5 leading-relaxed">Rekap H/S/I/A &amp; riwayat ketidakhadiran.</p>
                        </div>
                    </a>
                    @if ($showParentCognitive ?? true)
                    <a href="{{ route('portal.orang-tua', ['tab' => 'ujian']) }}" class="group rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-primary hover:shadow-md p-4 transition shadow-xs flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary-50 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-neutral-900 dark:text-white group-hover:text-primary transition">Nilai Ujian CBT</p>
                            <p class="text-xs text-neutral-500 mt-0.5 leading-relaxed">Lihat seluruh riwayat nilai ujian CBT anak.</p>
                        </div>
                    </a>
                    <a href="{{ route('portal.orang-tua', ['tab' => 'rapor']) }}" class="group rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-sky-400 hover:shadow-md p-4 transition shadow-xs flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-neutral-900 dark:text-white group-hover:text-sky-700 transition">Nilai Rapor</p>
                            <p class="text-xs text-neutral-500 mt-0.5 leading-relaxed">Lihat nilai rapor per mata pelajaran &amp; semester.</p>
                        </div>
                    </a>
                    @endif
                    @if ($showParentCharacter ?? true)
                    <a href="{{ route('portal.orang-tua', ['tab' => 'karakter']) }}" class="group rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-teal-400 hover:shadow-md p-4 transition shadow-xs flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-neutral-900 dark:text-white group-hover:text-teal-700 transition">Rapor Karakter</p>
                            <p class="text-xs text-neutral-500 mt-0.5 leading-relaxed">Kejujuran, disiplin &amp; integritas ujian.</p>
                        </div>
                    </a>
                    @endif
                    <a href="{{ route('portal.orang-tua', ['tab' => 'restitusi']) }}" class="group rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-amber-400 hover:shadow-md p-4 transition shadow-xs flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-neutral-900 dark:text-white group-hover:text-amber-700 transition">Restitusi &amp; Apresiasi</p>
                            <p class="text-xs text-neutral-500 mt-0.5 leading-relaxed">Catatan positif, restitusi &amp; kolaborasi.</p>
                        </div>
                    </a>
                </div>

                <!-- Kartu Prestasi & Poin Apresiasi -->
                <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-sm text-neutral-900 dark:text-white">Prestasi &amp; Poin Apresiasi</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Riwayat kejuaraan dan akumulasi poin apresiasi positif anak.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold tabular-nums">
                                +{{ $totalPoinApresiasi ?? 0 }} Poin Apresiasi
                            </span>
                            @if (!empty($showParentRank) && !empty($studentClassRank))
                                <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-bold">
                                    Peringkat ke-{{ $studentClassRank['rank'] }} Kelas {{ $studentClassRank['kelas_nama'] }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if (($prestasiRecords ?? collect())->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach ($prestasiRecords as $prestasi)
                                <div class="rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 p-3.5 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                                {{ $prestasi->peringkat }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-sky-100 text-sky-800 text-[10px] font-semibold">
                                                {{ $prestasi->kategori_lomba }} &bull; {{ $prestasi->tingkat }}
                                            </span>
                                        </div>
                                        <p class="text-xs font-bold text-neutral-900 dark:text-white">{{ $prestasi->nama_lomba }}</p>
                                        <p class="text-[11px] text-neutral-500 mt-0.5">
                                            {{ $prestasi->nama_penyelenggara }}
                                            @if ($prestasi->tanggal_lomba)
                                                &bull; {{ $prestasi->tanggal_lomba->translatedFormat('d M Y') }}
                                            @endif
                                        </p>
                                    </div>
                                    @if ($prestasi->poin_apresiasi > 0)
                                        <span class="shrink-0 px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold tabular-nums">
                                            +{{ $prestasi->poin_apresiasi }} poin
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-neutral-300 dark:border-neutral-700 p-4 text-center text-xs text-neutral-500">
                            Belum ada data prestasi lomba yang ditampilkan untuk anak Anda.
                        </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- 2. KEHADIRAN -->
            @if (($activeTab ?? 'ringkasan') === 'kehadiran')
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-sm text-neutral-900 dark:text-white">Rekap Kehadiran Anak (Dari Absen Piket)</h3>
                    <span class="text-xs text-neutral-500">Total tercatat: <strong>{{ $attendanceSummary['total'] }} hari</strong></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs">
                    <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900">
                        <div class="text-emerald-700 dark:text-emerald-300 font-semibold">Hadir (H)</div>
                        <div class="text-xl font-black text-emerald-800 dark:text-emerald-200 mt-0.5 tabular-nums">{{ $attendanceSummary['H'] }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900">
                        <div class="text-amber-700 dark:text-amber-300 font-semibold">Sakit (S)</div>
                        <div class="text-xl font-black text-amber-800 dark:text-amber-200 mt-0.5 tabular-nums">{{ $attendanceSummary['S'] }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900">
                        <div class="text-sky-700 dark:text-sky-300 font-semibold">Izin (I)</div>
                        <div class="text-xl font-black text-sky-800 dark:text-sky-200 mt-0.5 tabular-nums">{{ $attendanceSummary['I'] }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900">
                        <div class="text-rose-700 dark:text-rose-300 font-semibold">Alpa (A)</div>
                        <div class="text-xl font-black text-rose-800 dark:text-rose-200 mt-0.5 tabular-nums">{{ $attendanceSummary['A'] }}</div>
                    </div>
                </div>
                @if ($recentAbsences->isNotEmpty())
                    <div class="pt-3 border-t border-neutral-100 dark:border-neutral-800 text-xs space-y-1.5">
                        <div class="font-semibold text-neutral-700 dark:text-neutral-200">
                            Riwayat Ketidakhadiran ({{ method_exists($recentAbsences, 'total') ? $recentAbsences->total() : $recentAbsences->count() }} catatan):
                        </div>
                        @foreach ($recentAbsences as $abs)
                            <div class="flex items-center justify-between gap-2 text-neutral-600 dark:text-neutral-400">
                                <span>{{ $abs->header?->tanggal?->translatedFormat('d M Y') ?? '-' }} &bull; <strong>{{ \App\Models\AbsensiPiketDetail::STATUS_OPTIONS[$abs->status] ?? $abs->status }}</strong></span>
                                <span class="truncate">{{ $abs->keterangan ?: '-' }}</span>
                            </div>
                        @endforeach
                        @if (method_exists($recentAbsences, 'hasPages') && $recentAbsences->hasPages())
                            <div class="no-print pt-3">{{ $recentAbsences->appends(['tab' => 'kehadiran'])->links() }}</div>
                        @endif
                    </div>
                @endif
            </div>
            @endif

            <!-- 3. NILAI UJIAN CBT -->
            @if (($activeTab ?? 'ringkasan') === 'ujian')
                <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden shadow-xs">
                    <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-base text-neutral-900 dark:text-white">Riwayat Nilai Ujian CBT</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Menampilkan seluruh hasil ujian CBT yang telah diselesaikan anak.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-primary-50 text-primary text-xs font-bold shrink-0">
                            {{ method_exists($attempts, 'total') ? $attempts->total() : $attempts->count() }} Ujian
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                                <tr>
                                    <th class="px-4 py-3">Ujian / Mapel</th>
                                    <th class="px-4 py-3 text-center">Tanggal</th>
                                    <th class="px-4 py-3 text-center">Nilai</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                                @forelse ($attempts as $att)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-neutral-900 dark:text-white">{{ $att->ujian?->judul ?? '-' }}</div>
                                            <div class="text-[11px] text-neutral-400">{{ $att->ujian?->mataPelajaran?->nama ?? '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-center text-neutral-500 whitespace-nowrap">
                                            {{ $att->finished_at ? $att->finished_at->translatedFormat('d M Y') : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-black text-sm text-primary tabular-nums">
                                            {{ number_format((float) $att->score_total, 2) }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $att->status === 'waktu_habis' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $att->status === 'waktu_habis' ? 'Waktu Habis' : 'Selesai' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-8 text-center text-neutral-500">Belum ada ujian selesai.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (method_exists($attempts, 'hasPages') && $attempts->hasPages())
                        <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800">{{ $attempts->appends(['tab' => 'ujian'])->links() }}</div>
                    @endif
                </div>
            @endif

            <!-- 4. NILAI RAPOR -->
            @if (($activeTab ?? 'ringkasan') === 'rapor')
                <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden shadow-xs">
                    <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-base text-neutral-900 dark:text-white">Nilai Rapor &amp; Buku Nilai</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Rekap nilai akhir per mata pelajaran dan semester.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold shrink-0">
                            {{ method_exists($gradebookEntries, 'total') ? $gradebookEntries->total() : $gradebookEntries->count() }} Mapel
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                                <tr>
                                    <th class="px-4 py-3">Mata Pelajaran / Ujian</th>
                                    <th class="px-4 py-3 text-center">Semester / Tahun</th>
                                    <th class="px-4 py-3 text-center">Nilai SAS</th>
                                    <th class="px-4 py-3 text-center">Nilai Rapor</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                                @forelse ($gradebookEntries as $entry)
                                    @php
                                        $gbMap = (array) ($entry->gradebook?->sumatif_ujian_map ?? []);
                                        $gbUjianNames = [];
                                        foreach ($gbMap as $slot => $val) {
                                            $uId = is_array($val) ? (int) ($val['ujian_id'] ?? 0) : (int) $val;
                                            if ($uId > 0 && ! empty($ujianTitlesMap[$uId])) {
                                                $gbUjianNames[] = $ujianTitlesMap[$uId];
                                            } elseif (is_array($val) && ! empty($val['judul'])) {
                                                $gbUjianNames[] = (string) $val['judul'];
                                            }
                                        }
                                        $gbUjianNames = array_values(array_unique($gbUjianNames));
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-neutral-900 dark:text-white">{{ $entry->gradebook?->mataPelajaran?->nama ?? '-' }}</div>
                                            @if ($gbUjianNames !== [])
                                                <div class="text-[11px] text-neutral-500 mt-0.5 leading-snug">
                                                    {{ implode(' • ', $gbUjianNames) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center text-neutral-500 whitespace-nowrap">
                                            {{ $entry->gradebook?->semester ?? '-' }} &bull; {{ $entry->gradebook?->tahun_pelajaran ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-semibold tabular-nums">
                                            {{ $entry->na_sas !== null ? number_format((float) $entry->na_sas, 1) : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-black text-sm text-emerald-600 tabular-nums">
                                            {{ $entry->nilai_rapor !== null ? number_format((float) $entry->nilai_rapor, 1) : '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-8 text-center text-neutral-500">Belum ada rekap nilai rapor tercatat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (method_exists($gradebookEntries, 'hasPages') && $gradebookEntries->hasPages())
                        <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800">{{ $gradebookEntries->appends(['tab' => 'rapor'])->links() }}</div>
                    @endif
                </div>
            @endif

            <!-- 4. RAPOR KARAKTER -->
            @if (($activeTab ?? 'ringkasan') === 'karakter')
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">Rapor Karakter Saat Ujian</div>
                <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($characterReports as $rep)
                        <div class="p-4 space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-neutral-900 dark:text-white">{{ $rep->ujian?->judul ?? '-' }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-bold">
                                    {{ $rep->predikat }} ({{ $rep->integritas }})
                                </span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                                <div class="p-2 rounded-lg bg-neutral-50 dark:bg-neutral-800">Kejujuran: <strong>{{ $rep->kejujuran }}</strong></div>
                                <div class="p-2 rounded-lg bg-neutral-50 dark:bg-neutral-800">Kedisiplinan: <strong>{{ $rep->kedisiplinan }}</strong></div>
                                <div class="p-2 rounded-lg bg-neutral-50 dark:bg-neutral-800">Tanggung Jawab: <strong>{{ $rep->tanggung_jawab }}</strong></div>
                                <div class="p-2 rounded-lg bg-neutral-50 dark:bg-neutral-800">Integritas: <strong>{{ $rep->integritas }}</strong></div>
                            </div>
                            <p class="text-neutral-600 dark:text-neutral-300 leading-relaxed">{{ $rep->catatan_manual ?: $rep->catatan_deskripsi }}</p>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-neutral-500">Belum ada rapor karakter.</div>
                    @endforelse
                </div>
                @if (method_exists($characterReports, 'hasPages') && $characterReports->hasPages())
                    <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800">{{ $characterReports->appends(['tab' => 'karakter'])->links() }}</div>
                @endif
            </div>
            @endif

            <!-- 5. RESTITUSI & APRESIASI -->
            @if (($activeTab ?? 'ringkasan') === 'restitusi')
            <div class="space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <!-- Apresiasi / Reward -->
                    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm text-emerald-700 dark:text-emerald-400">
                            Apresiasi &amp; Perilaku Positif ({{ method_exists($apresiasiRecords, 'total') ? $apresiasiRecords->total() : $apresiasiRecords->count() }})
                        </div>
                        <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($apresiasiRecords as $ap)
                                <div class="p-4 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-neutral-900 dark:text-white">{{ $ap->judul }}</span>
                                        <span class="text-[11px] text-neutral-400 shrink-0">{{ $ap->tanggal ? \Carbon\Carbon::parse($ap->tanggal)->translatedFormat('d M Y') : '-' }}</span>
                                    </div>
                                    <p class="text-neutral-600 dark:text-neutral-300">{{ $ap->solusi_komitmen ?: ($ap->keterangan ?: 'Apresiasi positif') }}</p>
                                    <p class="text-[10.5px] text-neutral-400">Dicatat oleh: {{ $ap->pencatat?->name ?? 'Guru' }}</p>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-neutral-500">Belum ada catatan apresiasi.</div>
                            @endforelse
                        </div>
                        @if (method_exists($apresiasiRecords, 'hasPages') && $apresiasiRecords->hasPages())
                            <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800">{{ $apresiasiRecords->appends(['tab' => 'restitusi'])->links() }}</div>
                        @endif
                    </div>

                    <!-- Catatan Restitusi -->
                    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm text-amber-700 dark:text-amber-400">
                            Catatan Perilaku &amp; Restitusi ({{ method_exists($restitusiRecords, 'total') ? $restitusiRecords->total() : $restitusiRecords->count() }})
                        </div>
                        <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($restitusiRecords as $rs)
                                <div class="p-4 text-xs space-y-1.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="font-bold text-neutral-900 dark:text-white">{{ $rs->judul }}</span>
                                        <span class="text-[11px] text-neutral-400 shrink-0">{{ $rs->tanggal ? \Carbon\Carbon::parse($rs->tanggal)->translatedFormat('d M Y') : '-' }}</span>
                                    </div>
                                    @if ($rs->solusi_komitmen)
                                        <p class="text-neutral-600 dark:text-neutral-300"><strong>Komitmen / Solusi:</strong> {{ $rs->solusi_komitmen }}</p>
                                    @endif
                                    <div class="flex items-center justify-between text-[10.5px] text-neutral-400">
                                        <span>Oleh: {{ $rs->pencatat?->name ?? 'Guru' }}</span>
                                        <span class="px-2 py-0.5 rounded-full font-bold {{ $rs->status_restitusi === 'selesai' ? 'bg-emerald-100 text-emerald-700' : ($rs->status_restitusi === 'perlu_tindak_lanjut' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                            {{ \App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$rs->status_restitusi] ?? ucfirst((string) $rs->status_restitusi) }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-neutral-500">Tidak ada catatan restitusi untuk anak.</div>
                            @endforelse
                        </div>
                        @if (method_exists($restitusiRecords, 'hasPages') && $restitusiRecords->hasPages())
                            <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800">{{ $restitusiRecords->appends(['tab' => 'restitusi'])->links() }}</div>
                        @endif
                    </div>
                </div>

                <!-- Kolaborasi Orang Tua -->
                <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">
                        Riwayat Kolaborasi Orang Tua &amp; Sekolah ({{ method_exists($kolaborasiList, 'total') ? $kolaborasiList->total() : $kolaborasiList->count() }})
                    </div>
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse ($kolaborasiList as $kol)
                            <div class="p-4 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-primary">{{ \App\Models\KolaborasiOrtu::BENTUK_OPTIONS[$kol->bentuk_komunikasi] ?? $kol->bentuk_komunikasi }}</span>
                                    <span class="text-[11px] text-neutral-400">{{ $kol->tanggal ? \Carbon\Carbon::parse($kol->tanggal)->translatedFormat('d M Y') : '-' }}</span>
                                </div>
                                <p class="text-neutral-700 dark:text-neutral-200"><strong>Diskusi:</strong> {{ $kol->poin_diskusi }}</p>
                                @if ($kol->kesepakatan)
                                    <p class="text-neutral-600 dark:text-neutral-300"><strong>Kesepakatan:</strong> {{ $kol->kesepakatan }}</p>
                                @endif
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-neutral-500">Belum ada catatan kolaborasi orang tua.</div>
                        @endforelse
                    </div>
                    @if (method_exists($kolaborasiList, 'hasPages') && $kolaborasiList->hasPages())
                        <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800">{{ $kolaborasiList->appends(['tab' => 'restitusi'])->links() }}</div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    @endif
@endsection
