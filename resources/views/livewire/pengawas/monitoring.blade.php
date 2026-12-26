<div class="space-y-6" wire:poll.10s>
    <!-- Header Pengawasan -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-neutral-500 uppercase tracking-wider mb-1">
                <a href="{{ route('pengawas.dashboard') }}" wire:navigate class="hover:text-amber-600 transition">Ruang Pengawasan</a>
                <span>/</span>
                <span class="text-neutral-800 dark:text-neutral-200">Monitoring Peserta</span>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">{{ $ujian->judul }}</h1>
            <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                <span class="px-2 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 font-semibold text-neutral-700 dark:text-neutral-200">
                    {{ $ujian->mataPelajaran->nama ?? '-' }}
                </span>
                <span>•</span>
                <span>Pengampu: {{ $ujian->guru->name ?? '-' }}</span>
                <span>•</span>
                <span>{{ $ujian->waktu_mulai->format('d M Y, H:i') }} - {{ $ujian->waktu_selesai->format('d M Y, H:i') }}</span>
                <span>•</span>
                <span>Durasi: {{ $ujian->durasi_menit }} Menit</span>
                @if ($ujian->is_mapel_agama && $ujian->target_agama)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Agama: {{ $ujian->target_agama }}</span>
                @endif
                @if (! empty($activeRuang))
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        Ruang Tugas: {{ $activeRuang->ruangUjian?->nama ?? '-' }} ({{ $activeRuang->sesi }})
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if (! empty($assignedRuangs) && $assignedRuangs->count() > 1)
                <x-searchable-select
                    wire:model.live="ruangId"
                    placeholder="Pilih Ruang Tugas"
                    containerClass="relative w-56"
                    buttonClass="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs font-semibold flex items-center justify-between text-left cursor-pointer"
                >
                    @foreach ($assignedRuangs as $ar)
                        <option value="{{ $ar->id }}">{{ $ar->ruangUjian?->nama }} ({{ $ar->sesi }})</option>
                    @endforeach
                </x-searchable-select>
            @endif
            @php
                $printParams = ! empty($activeRuang) ? ['ujian' => $ujian, 'ruang_id' => $activeRuang->id] : $ujian;
            @endphp
            @if (auth()->user()?->canModule('monitoring_ujian', 'update'))
            <button
                type="button"
                @click="Swal.fire({ title: 'Izinkan Pindah Device 1 Ruang?', text: 'Sesi lama seluruh siswa berlangsung di ruang ini akan diputus agar dapat pindah ke komputer lain. Jawaban & sisa waktu tetap utuh.', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Pindah Device 1 Ruang', cancelButtonText: 'Batal' }).then((r) => { if (r.isConfirmed) $wire.allowDeviceSwitchAll(); })"
                class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold transition cursor-pointer shadow-xs"
            >
                Pindah Device 1 Ruang
            </button>
            @endif
            <button
                type="button"
                wire:click="openBroadcastModal"
                class="px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer shadow-xs flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                <span>Siarkan Pengumuman</span>
            </button>

            <a
                href="{{ route('pengawas.ujian.cetak-berita-acara', $printParams) }}"
                target="_blank"
                class="px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 text-neutral-800 dark:text-neutral-200 text-xs sm:text-sm font-semibold transition shadow-xs"
            >
                Cetak Berita Acara
            </a>

            <a
                href="{{ route('pengawas.ujian.cetak-daftar-hadir', $printParams) }}"
                target="_blank"
                class="px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 text-neutral-800 dark:text-neutral-200 text-xs sm:text-sm font-semibold transition shadow-xs"
            >
                Cetak Daftar Hadir
            </a>
        </div>
    </div>

    <!-- Token Ujian & Pengumuman -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-neutral-900 p-5 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-neutral-500">Token Masuk Ujian</p>
                <div class="text-3xl font-black font-mono tracking-widest text-amber-600 dark:text-amber-400 mt-1 select-all">
                    {{ $ujian->token }}
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    x-data="{ copied: false }"
                    @click="navigator.clipboard.writeText('{{ $ujian->token }}'); copied = true; setTimeout(() => copied = false, 1500);"
                    class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 text-neutral-700 dark:text-neutral-200 text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5"
                    title="Salin Token"
                >
                    <svg x-show="!copied" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <svg x-show="copied" style="display:none" class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span x-text="copied ? 'Tersalin!' : 'Salin'">Salin</span>
                </button>
                <button
                    type="button"
                    wire:click="regenerateToken"
                    class="px-3 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition cursor-pointer"
                >
                    Perbarui Token
                </button>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-neutral-900 p-5 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-neutral-500 mb-2">Pengumuman Aktif ke Layar Peserta</p>
            @forelse ($announcements->take(2) as $ann)
                <div class="flex items-center justify-between gap-2 text-xs py-1.5 border-b last:border-b-0 border-neutral-100 dark:border-neutral-800">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ann->is_active ? 'bg-success-100 text-success-800' : 'bg-neutral-100 text-neutral-500' }}">
                            {{ $ann->is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                        <span class="truncate text-neutral-800 dark:text-neutral-200">{{ $ann->pesan }}</span>
                    </div>
                    @if ($ann->is_active)
                        <button type="button" wire:click="disableAnnouncement({{ $ann->id }})" class="text-danger-600 hover:underline font-semibold shrink-0 cursor-pointer">
                            Tarik
                        </button>
                    @endif
                </div>
            @empty
                <p class="text-xs text-neutral-400">Belum ada pengumuman yang disiarkan pada sesi ujian ini.</p>
            @endforelse
        </div>
    </div>

    <!-- Kartu Statistik Peserta -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <x-stat-card title="Total Peserta" :value="$stats['total']" subtitle="Terdaftar" tone="primary" :compact="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </x-stat-card>
        <x-stat-card title="Belum Mulai" :value="$stats['belum_mulai']" subtitle="Belum login/token" tone="warning" :compact="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </x-stat-card>
        <x-stat-card title="Mengerjakan" :value="$stats['berlangsung']" subtitle="Aktif di ujian" tone="accent" :compact="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
        </x-stat-card>
        <x-stat-card title="Selesai" :value="$stats['selesai']" subtitle="Sudah submit" tone="success" :compact="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        </x-stat-card>
        <x-stat-card title="Pelanggaran" :value="$stats['dilanggar']" subtitle="Terkunci anti-cheat" tone="danger" :compact="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </x-stat-card>
    </div>

    <!-- Sorotan Cepat Peserta Bermasalah (1-Klik Filter) -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-bold text-neutral-500 mr-1">Sorotan Cepat:</span>
        <button type="button" wire:click="$set('filterStatus', '')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === '' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
            Semua ({{ $stats['total'] }})
        </button>
        <button type="button" wire:click="$set('filterStatus', 'belum_mulai')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === 'belum_mulai' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
            Belum Mulai ({{ $stats['belum_mulai'] }})
        </button>
        <button type="button" wire:click="$set('filterStatus', 'dilanggar')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === 'dilanggar' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100' }}">
            Terkunci / Pelanggaran ({{ $stats['dilanggar'] }})
        </button>
        <button type="button" wire:click="$set('filterStatus', 'submit_cepat')" class="px-3 py-1.5 rounded-full border font-semibold cursor-pointer transition {{ $filterStatus === 'submit_cepat' ? 'bg-orange-600 text-white border-orange-600' : 'bg-orange-50 text-orange-800 border-orange-200 hover:bg-orange-100' }}">
            Submit Terlalu Cepat ({{ $stats['submit_cepat'] ?? 0 }})
        </button>
    </div>

    <!-- Filter Progres Cepat -->
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <span class="font-bold text-neutral-500 mr-1">Filter Progres:</span>
        <button type="button" wire:click="$set('filterProgress', '')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === '' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
            Semua Progres
        </button>
        <button type="button" wire:click="$set('filterProgress', 'belum_jawab')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === 'belum_jawab' ? 'bg-slate-600 text-white border-slate-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
            Belum Jawab (0)
        </button>
        <button type="button" wire:click="$set('filterProgress', 'kurang_50')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === 'kurang_50' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
            Progres ≤ 50%
        </button>
        <button type="button" wire:click="$set('filterProgress', 'siap_submit')" class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition {{ $filterProgress === 'siap_submit' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' }}">
            100% Belum Submit
        </button>
    </div>

    <!-- Filter & Tombol Unlock Massal -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col md:flex-row gap-3 items-center justify-between">
        <div class="flex flex-wrap flex-1 gap-3 w-full">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama, NISN, nomor peserta..."
                class="flex-1 min-w-[200px] px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800"
            >
            <select wire:model.live="filterKelasId" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800">
                <option value="">Semua Status</option>
                <option value="belum_mulai">Belum Mulai</option>
                <option value="berlangsung">Sedang Mengerjakan</option>
                <option value="dilanggar">Terkunci Pelanggaran</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>

        <button
            type="button"
            x-data
            @click="window.cbtOpenBulkExtraTimeModal($wire, @js($ujian->judul . ($filterKelasId ? ' (Kelas Terpilih)' : ' (Semua Peserta Aktif)')))"
            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer shrink-0"
        >
            + Waktu Semua
        </button>

        <button
            type="button"
            x-data
            @click="
                window.swalConfirm({
                    title: 'Paksa Selesai Semua Peserta?',
                    message: 'Seluruh peserta aktif (sedang mengerjakan, terkunci, atau baru habis waktu) akan diselesaikan & dinilai otomatis berdasarkan jawaban tersimpan.',
                    confirmText: 'Ya, Paksa Selesai Semua'
                }).then(confirmed => {
                    if (confirmed) {
                        $wire.forceFinishAll();
                    }
                })
            "
            class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer shrink-0"
        >
            Paksa Selesai Semua
        </button>

        @if ($stats['dilanggar'] > 0)
            <button
                type="button"
                wire:click="allowResumeAllViolated"
                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer shrink-0"
            >
                Buka Kunci Semua ({{ $stats['dilanggar'] }})
            </button>
        @endif
    </div>

    <!-- Tabel Peserta -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$attempts" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800 text-left text-xs">
                <thead class="bg-neutral-50 dark:bg-neutral-800/80 text-neutral-600 dark:text-neutral-300 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Identitas Peserta</th>
                        <th class="px-4 py-3.5">Status Ujian</th>
                        <th class="px-4 py-3.5 text-center">Pelanggaran</th>
                        <th class="px-5 py-3.5 text-right">Kendali Pengawas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($students as $student)
                        @php $attempt = $student->attempts->first(); @endphp
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-sm text-neutral-900 dark:text-white">{{ $student->name }}</div>
                                <div class="text-[11px] text-neutral-500">
                                    {{ $student->kelas->nama ?? '-' }} • NISN: {{ $student->nomor_induk ?? '-' }}
                                    @if ($student->nomor_peserta) • No. Peserta: {{ $student->nomor_peserta }} @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if (! $attempt)
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-neutral-100 text-neutral-600">Belum Mulai</span>
                                @elseif ($attempt->status === 'berlangsung')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800">Mengerjakan</span>
                                @elseif ($attempt->status === 'dilanggar')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-danger-100 text-danger-800">Terkunci Pelanggaran</span>
                                @elseif ($attempt->status === 'waktu_habis')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Waktu Habis</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-success-100 text-success-800">Selesai</span>
                                @endif
                                @include('livewire.partials._attempt-progress', ['attempt' => $attempt, 'totalSoal' => $totalSoal])
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold {{ ($attempt?->violation_count ?? 0) > 0 ? 'text-danger-600' : 'text-neutral-400' }}">
                                {{ $attempt?->violation_count ?? 0 }}x
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if ($attempt)
                                        @if (($attempt->extra_minutes ?? 0) > 0)
                                            <span class="px-2 py-1 rounded bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 font-bold text-[10px]">
                                                +{{ $attempt->extra_minutes }} mnt
                                            </span>
                                        @endif
                                        @if (auth()->user()?->canModule('monitoring_ujian', 'update'))
                                        @if ($attempt->status === 'berlangsung')
                                            <button
                                                type="button"
                                                @click="Swal.fire({ title: 'Izinkan Pindah Device?', text: 'Sesi lama {{ addslashes($student->name) }} akan diputus agar bisa login di komputer/perangkat baru. Jawaban & sisa waktu tetap utuh.', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Pindah Device', cancelButtonText: 'Batal' }).then((r) => { if (r.isConfirmed) $wire.allowDeviceSwitch({{ $attempt->id }}); })"
                                                class="px-2.5 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white font-bold cursor-pointer"
                                                title="Putus sesi lama agar siswa bisa pindah perangkat (jawaban & timer tetap utuh)"
                                            >
                                                Pindah Device
                                            </button>
                                        @endif
                                        @if (in_array($attempt->status, ['dilanggar', 'waktu_habis', 'berlangsung', 'selesai'], true))
                                            <button type="button" wire:click="allowResume({{ $attempt->id }})" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer" title="Reset & lanjutkan dengan sisa waktu berjalan">
                                                Reset Lanjut
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            @click="window.cbtOpenExtraTimeModal($wire, {{ $attempt->id }}, @js($student->name), {{ (int) ($attempt->extra_minutes ?? 0) }})"
                                            class="px-2.5 py-1 rounded bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer"
                                            title="Tambah atau koreksi waktu pengerjaan (menit)"
                                        >
                                            + Waktu
                                        </button>
                                        @if (in_array($attempt->status, ['berlangsung', 'dilanggar', 'waktu_habis'], true))
                                            <button
                                                type="button"
                                                @click="Swal.fire({ title: 'Paksa Selesai Ujian?', text: 'Ujian {{ addslashes($student->name) }} akan diselesaikan sekarang dan dinilai berdasarkan jawaban tersimpan.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Paksa Selesai', cancelButtonText: 'Batal' }).then((r) => { if (r.isConfirmed) $wire.forceFinish({{ $attempt->id }}); })"
                                                class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer"
                                                title="Paksa selesaikan & nilai ujian sekarang"
                                            >
                                                Paksa Selesai
                                            </button>
                                        @endif
                                        <button type="button" wire:click="openLogs({{ $attempt->id }})" class="px-2.5 py-1 rounded border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 font-semibold cursor-pointer">
                                            Log
                                        </button>
                                        @endif
                                        @if (auth()->user()?->canModule('monitoring_ujian', 'update'))
                                        <button
                                            type="button"
                                            @click="Swal.fire({ title: 'Reset Mengulang dari Awal?', text: 'Seluruh jawaban {{ addslashes($student->name) }} akan dihapus dan waktu kembali utuh.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Ulang Awal', cancelButtonText: 'Batal' }).then((r) => { if (r.isConfirmed) $wire.resetAttempt({{ $attempt->id }}); })"
                                            class="px-2.5 py-1 rounded border border-danger-300 text-danger-600 hover:bg-danger-50 font-semibold cursor-pointer"
                                            title="Reset mengulang dari awal dengan waktu utuh"
                                        >
                                            Reset Ulang
                                        </button>
                                        @endif
                                    @endif
                                    <button type="button" wire:click="resetPasswordSiswa({{ $student->id }})" class="px-2.5 py-1 rounded border border-amber-300 text-amber-700 hover:bg-amber-50 font-semibold cursor-pointer">
                                        Reset Password
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-neutral-500">Tidak ada peserta ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="p-4 border-t border-neutral-200 dark:border-neutral-800">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Broadcast Pengumuman -->
    @if ($isBroadcastModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-950/60 p-4">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">Siarkan Pengumuman Ruang</h3>
                    <button type="button" wire:click="closeBroadcastModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tipe Notifikasi</label>
                        <select wire:model="broadcastTipe" class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            <option value="info">Informasi</option>
                            <option value="warning">Peringatan</option>
                            <option value="danger">Penting / Darurat</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Isi Pengumuman</label>
                        <textarea wire:model="broadcastPesan" rows="4" placeholder="Contoh: Sisa waktu pengerjaan 10 menit lagi..." class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        @error('broadcastPesan') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closeBroadcastModal" class="px-4 py-2 rounded-lg border border-neutral-300 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" wire:click="sendBroadcast" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">Kirim Pengumuman</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Log Aktivitas Peserta -->
    @if ($isLogModalOpen && $selectedAttempt)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-950/60 p-4">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xl w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">Log Aktivitas: {{ $selectedAttempt->user->name ?? 'Siswa' }}</h3>
                    <button type="button" wire:click="closeLogModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>
                <div class="max-h-72 overflow-y-auto space-y-2">
                    @forelse ($activeLogs as $log)
                        <div class="p-3 rounded-lg border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/40 text-xs">
                            <div class="flex items-center justify-between font-bold text-neutral-800 dark:text-neutral-200">
                                <span>{{ strtoupper((string) $log['event_type']) }}</span>
                                <span class="text-[10px] text-neutral-400">{{ $log['created_at'] ?? '' }}</span>
                            </div>
                            <p class="text-neutral-600 dark:text-neutral-400 mt-1">{{ $log['description'] ?? '-' }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-neutral-500 text-center py-4">Belum ada catatan aktivitas.</p>
                    @endforelse
                </div>
                <div class="flex justify-end">
                    <button type="button" wire:click="closeLogModal" class="px-4 py-2 rounded-lg border border-neutral-300 text-xs font-semibold cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    @endif
    @include('livewire.partials.extra-time-modal-script')
</div>
