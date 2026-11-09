<div class="space-y-6">
    @if (session()->has('swal_alert'))
        @php
            $flashAlert = session('swal_alert');
        @endphp
        <div
            x-data
            x-init="
                $nextTick(() => {
                    if (window.Swal) {
                        Swal.fire({
                            icon: '{{ $flashAlert['type'] ?? 'info' }}',
                            title: '{{ $flashAlert['title'] ?? 'Pemberitahuan' }}',
                            text: '{{ addslashes($flashAlert['message'] ?? '') }}',
                            confirmButtonColor: '{{ ($flashAlert['type'] ?? '') === 'error' ? '#dc2626' : '#0f766e' }}',
                            confirmButtonText: 'Tutup'
                        });
                    }
                });
            "
        ></div>
    @endif

    <!-- Header Halaman -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Daftar Ujian & Tes</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">Pilih ujian aktif dan masukkan token yang diberikan pengawas untuk mulai mengerjakan.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-semibold border border-neutral-200 dark:border-neutral-700">
                <span class="w-2 h-2 rounded-full bg-success"></span>
                Kelas: {{ Auth::user()->kelas->nama ?? 'Tanpa Kelas' }}
            </span>
        </div>
    </div>

    <!-- Tab Pilihan -->
    <div class="flex border-b border-neutral-200 dark:border-neutral-800 gap-2">
        <button
            type="button"
            wire:click="$set('activeTab', 'tersedia')"
            class="pb-3 px-4 text-sm font-bold border-b-2 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'tersedia' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 dark:text-neutral-400 hover:text-neutral-800 dark:hover:text-neutral-200' }}"
        >
            Ujian Tersedia
            <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'tersedia' ? 'bg-primary-100 dark:bg-primary-950 text-primary-800 dark:text-primary-300' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400' }}">
                {{ count($tersedia) }}
            </span>
        </button>

        <button
            type="button"
            wire:click="$set('activeTab', 'mendatang')"
            class="pb-3 px-4 text-sm font-bold border-b-2 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'mendatang' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 dark:text-neutral-400 hover:text-neutral-800 dark:hover:text-neutral-200' }}"
        >
            Akan Datang
            <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'mendatang' ? 'bg-primary-100 dark:bg-primary-950 text-primary-800 dark:text-primary-300' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400' }}">
                {{ count($mendatang) }}
            </span>
        </button>

        <button
            type="button"
            wire:click="$set('activeTab', 'riwayat')"
            class="pb-3 px-4 text-sm font-bold border-b-2 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'riwayat' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 dark:text-neutral-400 hover:text-neutral-800 dark:hover:text-neutral-200' }}"
        >
            Riwayat Pengerjaan
            <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'riwayat' ? 'bg-primary-100 dark:bg-primary-950 text-primary-800 dark:text-primary-300' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400' }}">
                {{ count($riwayat) }}
            </span>
        </button>
    </div>

    <!-- Konten Tab Ujian Tersedia -->
    @if ($activeTab === 'tersedia')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($tersedia as $item)
                @php
                    $ujian = $item['ujian'];
                    $attempt = $item['attempt'];
                @endphp
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col justify-between hover:border-neutral-300 dark:hover:border-neutral-700 transition">
                    <div class="p-5 space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <span class="px-2.5 py-1 rounded bg-neutral-100 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 text-xs font-semibold border border-neutral-200 dark:border-neutral-700">
                                {{ $ujian->mataPelajaran->nama ?? 'Mapel' }}
                            </span>

                            @if (! $attempt)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-100 dark:bg-success-950 text-success-800 dark:text-success-300 border border-success-200 dark:border-success-800">
                                    <span class="w-1.5 h-1.5 rounded-full bg-success animate-pulse"></span>
                                    Siap Dikerjakan
                                </span>
                            @elseif ($attempt->status === 'berlangsung')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-100 dark:bg-primary-950 text-primary-800 dark:text-primary-300 border border-primary-200 dark:border-primary-800">
                                    <span class="w-1.5 h-1.5 rounded-full bg-primary-600 animate-pulse"></span>
                                    Sedang Berlangsung
                                </span>
                            @elseif ($attempt->status === 'dilanggar')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-danger-100 dark:bg-danger-950 text-danger-800 dark:text-danger-300 border border-danger-200 dark:border-danger-800">
                                    TERKENA PELANGGARAN
                                </span>
                            @endif
                        </div>

                        <div>
                            <h3 class="font-bold text-base text-neutral-900 dark:text-white line-clamp-2">{{ $ujian->judul }}</h3>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Guru: {{ $ujian->guru->name ?? '-' }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs p-3 rounded-lg bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-100 dark:border-neutral-800">
                            <div>
                                <span class="text-neutral-400 block text-[10px] uppercase font-semibold">Durasi</span>
                                <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $ujian->durasi_menit }} Menit</span>
                            </div>
                            <div>
                                <span class="text-neutral-400 block text-[10px] uppercase font-semibold">Total Soal</span>
                                <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $ujian->soals->count() }} Butir</span>
                            </div>
                            <div>
                                <span class="text-neutral-400 block text-[10px] uppercase font-semibold">Waktu Mulai</span>
                                <span class="font-medium text-neutral-700 dark:text-neutral-300 text-[11px]">{{ $ujian->waktu_mulai->format('d M, H:i') }}</span>
                            </div>
                            <div>
                                <span class="text-neutral-400 block text-[10px] uppercase font-semibold">Waktu Selesai</span>
                                <span class="font-medium text-neutral-700 dark:text-neutral-300 text-[11px]">{{ $ujian->waktu_selesai->format('d M, H:i') }}</span>
                            </div>
                        </div>

                        @if ($attempt && $attempt->status === 'dilanggar')
                            <div class="p-3 rounded-lg bg-danger-50 dark:bg-danger-950/60 border border-danger-200 dark:border-danger-800 text-danger-900 dark:text-danger-200 text-xs space-y-1">
                                <div class="font-bold flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-danger-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    Ujian Dihentikan
                                </div>
                                <p class="text-[11px] text-danger-700 dark:text-danger-300">Terdeteksi aktivitas mencurigakan. Anda harus meminta <strong>token baru</strong> kepada pengawas untuk dapat mengulang.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Action Button Area -->
                    <div class="p-5 pt-0 space-y-2">
                        @if (! $attempt)
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    x-data
                                    @click="
                                        Swal.fire({
                                            title: 'Mulai Ujian',
                                            html: '<p class=\'text-sm text-neutral-600 dark:text-neutral-300 mb-2\'>Masukkan token 6-digit yang diberikan oleh pengawas ujian:</p><p class=\'text-xs text-amber-700 dark:text-amber-400 font-medium bg-amber-50 dark:bg-amber-950/40 p-2 rounded-lg border border-amber-200 dark:border-amber-800 text-left mb-2\'>📱 <strong>Tips HP/Mobile:</strong> Gunakan fitur <em>Sematkan Aplikasi (App Pinning)</em> agar layar HP terkunci dan tidak sengaja keluar/beralih aplikasi saat ujian.</p>',
                                            input: 'text',
                                            inputPlaceholder: 'TOKEN UJIAN',
                                            inputAttributes: {
                                                maxlength: '10',
                                                autocapitalize: 'characters',
                                                style: 'text-transform: uppercase; font-family: monospace; font-size: 1.25rem; font-weight: bold; text-align: center; letter-spacing: 0.2em;'
                                            },
                                            showCancelButton: true,
                                            confirmButtonText: 'Mulai Pengerjaan',
                                            cancelButtonText: 'Batal',
                                            confirmButtonColor: '#0f766e',
                                            preConfirm: (val) => {
                                                if (!val || !val.trim()) {
                                                    Swal.showValidationMessage('Token ujian wajib diisi!');
                                                }
                                                return val;
                                            }
                                        }).then(res => {
                                            if (res.isConfirmed && res.value) {
                                                if (document.documentElement.requestFullscreen) {
                                                    document.documentElement.requestFullscreen().catch(() => {});
                                                }
                                                $wire.startExam({{ $ujian->id }}, res.value);
                                            }
                                        })
                                    "
                                    class="flex-1 py-2.5 px-4 rounded-xl bg-primary hover:bg-primary-700 active:bg-primary-800 text-white font-semibold text-sm transition text-center cursor-pointer shadow-xs flex items-center justify-center gap-2"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Mulai</span>
                                </button>
                                <a
                                    href="{{ route('siswa.ujian.cetak-soal', $ujian) }}"
                                    target="_blank"
                                    title="Cetak Naskah Soal (A4 1/2 Kolom)"
                                    class="p-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 transition cursor-pointer shadow-xs shrink-0 flex items-center justify-center"
                                >
                                    <svg class="w-4 h-4 text-neutral-600 dark:text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </a>
                            </div>
                        @elseif ($attempt->status === 'berlangsung')
                            <a
                                href="{{ route('siswa.ujian.kerjakan', $attempt) }}"
                                class="w-full py-2.5 px-4 rounded-xl bg-primary-700 hover:bg-primary-800 text-white font-semibold text-sm transition text-center cursor-pointer shadow-xs block"
                            >
                                Lanjutkan Pengerjaan Ujian
                            </a>
                        @elseif ($attempt->status === 'dilanggar')
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    x-data
                                    @click="
                                        Swal.fire({
                                            title: 'Ujian Ulang (Token Baru)',
                                            html: '<p class=\'text-sm text-neutral-600 dark:text-neutral-300 mb-2\'>Masukkan <strong>token baru</strong> yang diberikan oleh pengawas (token lama tidak berlaku):</p><p class=\'text-xs text-amber-700 dark:text-amber-400 font-medium bg-amber-50 dark:bg-amber-950/40 p-2 rounded-lg border border-amber-200 dark:border-amber-800 text-left mb-2\'>📱 <strong>Tips HP/Mobile:</strong> Gunakan fitur <em>Sematkan Aplikasi (App Pinning)</em> agar layar HP terkunci dan tidak sengaja keluar/beralih aplikasi saat ujian.</p>',
                                            input: 'text',
                                            inputPlaceholder: 'TOKEN BARU',
                                            inputAttributes: {
                                                maxlength: '10',
                                                autocapitalize: 'characters',
                                                style: 'text-transform: uppercase; font-family: monospace; font-size: 1.25rem; font-weight: bold; text-align: center; letter-spacing: 0.2em;'
                                            },
                                            showCancelButton: true,
                                            confirmButtonText: 'Mulai Ujian Kembali',
                                            cancelButtonText: 'Batal',
                                            confirmButtonColor: '#b91c1c',
                                            preConfirm: (val) => {
                                                if (!val || !val.trim()) {
                                                    Swal.showValidationMessage('Token baru wajib diisi!');
                                                }
                                                return val;
                                            }
                                        }).then(res => {
                                            if (res.isConfirmed && res.value) {
                                                if (document.documentElement.requestFullscreen) {
                                                    document.documentElement.requestFullscreen().catch(() => {});
                                                }
                                                $wire.startExam({{ $ujian->id }}, res.value);
                                            }
                                        })
                                    "
                                    class="flex-1 py-2.5 px-4 rounded-xl bg-danger-600 hover:bg-danger-700 text-white font-semibold text-sm transition text-center cursor-pointer shadow-xs"
                                >
                                    Masukkan Token Baru
                                </button>
                                <a
                                    href="{{ route('siswa.ujian.cetak-soal', $ujian) }}"
                                    target="_blank"
                                    title="Cetak Naskah Soal (A4 1/2 Kolom)"
                                    class="p-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 transition cursor-pointer shadow-xs shrink-0 flex items-center justify-center"
                                >
                                    <svg class="w-4 h-4 text-neutral-600 dark:text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800">
                    <svg class="w-12 h-12 mx-auto text-neutral-300 dark:text-neutral-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <p class="font-bold text-neutral-700 dark:text-neutral-300">Tidak ada ujian yang sedang aktif saat ini.</p>
                    <p class="text-xs text-neutral-400 mt-1">Silakan periksa tab "Akan Datang" untuk jadwal ujian berikutnya.</p>
                </div>
            @endforelse
        </div>
    @endif

    <!-- Konten Tab Ujian Akan Datang -->
    @if ($activeTab === 'mendatang')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($mendatang as $item)
                @php $ujian = $item['ujian']; @endphp
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-1 rounded bg-neutral-100 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 text-xs font-semibold border border-neutral-200 dark:border-neutral-700">
                            {{ $ujian->mataPelajaran->nama ?? 'Mapel' }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400 border border-neutral-200 dark:border-neutral-700">
                            Akan Datang
                        </span>
                    </div>

                    <div>
                        <h3 class="font-bold text-base text-neutral-900 dark:text-white">{{ $ujian->judul }}</h3>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Guru: {{ $ujian->guru->name ?? '-' }}</p>
                    </div>

                    <div class="p-3 rounded-lg bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-100 dark:border-neutral-800 text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-neutral-500 dark:text-neutral-400">Mulai:</span>
                            <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $ujian->waktu_mulai->format('d M Y, H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-neutral-500 dark:text-neutral-400">Durasi:</span>
                            <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $ujian->durasi_menit }} Menit</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-neutral-500 dark:text-neutral-400">Jumlah Soal:</span>
                            <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $ujian->soals->count() }} Butir</span>
                        </div>
                    </div>

                    <div class="pt-1">
                        <a
                            href="{{ route('siswa.ujian.cetak-soal', $ujian) }}"
                            target="_blank"
                            class="w-full py-2 px-3 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-semibold transition flex items-center justify-center gap-1.5"
                        >
                            <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Naskah Soal</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800">
                    <p class="font-bold text-neutral-700 dark:text-neutral-300">Belum ada jadwal ujian mendatang.</p>
                </div>
            @endforelse
        </div>
    @endif

    <!-- Konten Tab Riwayat Pengerjaan -->
    @if ($activeTab === 'riwayat')
        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800 text-left text-sm">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/80 text-neutral-600 dark:text-neutral-300 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Mata Pelajaran & Judul</th>
                            <th class="px-5 py-3.5">Waktu Pengerjaan</th>
                            <th class="px-5 py-3.5">Status Pengerjaan</th>
                            <th class="px-5 py-3.5 text-center">Nilai Akhir</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800 text-neutral-700 dark:text-neutral-300">
                        @forelse ($riwayat as $item)
                            @php
                                $ujian = $item['ujian'];
                                $attempt = $item['attempt'];
                            @endphp
                            <tr class="hover:bg-neutral-50/80 dark:hover:bg-neutral-800/50 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-neutral-900 dark:text-white">{{ $ujian->judul }}</div>
                                    <div class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                                        {{ $ujian->mataPelajaran->nama ?? '-' }} • Guru: {{ $ujian->guru->name ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-neutral-600 dark:text-neutral-300">
                                    @if ($attempt && $attempt->started_at)
                                        <div>Mulai: {{ $attempt->started_at->format('d M Y, H:i') }}</div>
                                        @if ($attempt->finished_at)
                                            <div class="text-neutral-400 dark:text-neutral-500">Selesai: {{ $attempt->finished_at->format('H:i') }}</div>
                                        @endif
                                    @else
                                        <span class="text-neutral-400 dark:text-neutral-500">Tidak mengikuti ujian</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if (! $attempt)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400">
                                             Tidak Hadir
                                        </span>
                                    @elseif ($attempt->status === 'dilanggar')
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-danger-100 dark:bg-danger-950 text-danger-800 dark:text-danger-300 border border-danger-200 dark:border-danger-800">
                                            DILANGGAR
                                        </span>
                                    @elseif ($attempt->status === 'waktu_habis')
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-warning-100 dark:bg-warning-950 text-warning-800 dark:text-warning-300 border border-warning-200 dark:border-warning-800">
                                            Waktu Habis
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-100 dark:bg-success-950 text-success-800 dark:text-success-300 border border-success-200 dark:border-success-800">
                                            Selesai
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    @if ($attempt && in_array($attempt->status, ['selesai', 'waktu_habis']))
                                        @if ($ujian->tampilkan_nilai)
                                            <span class="text-base font-black text-neutral-900 dark:text-white">
                                                {{ number_format($attempt->score_total, 1) }}
                                            </span>
                                            @if ($attempt->needs_grading)
                                                <span class="text-[10px] text-warning-700 dark:text-warning-400 block">(Koreksi essay berjalan)</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-neutral-500 dark:text-neutral-400 italic">Disembunyikan guru</span>
                                        @endif
                                    @else
                                        <span class="text-neutral-400 dark:text-neutral-500">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right">
                                    <a
                                        href="{{ route('siswa.ujian.cetak-soal', $ujian) }}"
                                        target="_blank"
                                        title="Cetak Naskah Soal Ujian Ini"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-semibold transition cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak Soal</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-neutral-400 dark:text-neutral-500">
                                    Belum ada riwayat ujian yang telah diselesaikan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
