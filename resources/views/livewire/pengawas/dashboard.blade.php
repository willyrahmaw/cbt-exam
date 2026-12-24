<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Ruang Pengawasan Ujian</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Pantau sesi ujian berjalan, bagikan token pengawas, buka kunci peserta, dan cetak Berita Acara serta Daftar Hadir ruang ujian.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-xs font-semibold text-amber-800 dark:text-amber-300 shrink-0">
            <span>Mode Pengawas Ruang: Naskah Soal &amp; Nilai Tersembunyi</span>
        </div>
    </div>

    <!-- Statistik Ruang -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card title="Ujian Berlangsung" :value="$stats['ujian_berlangsung']" subtitle="Sesi aktif saat ini" tone="primary">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </x-stat-card>

        <x-stat-card title="Peserta Mengerjakan" :value="$stats['peserta_aktif']" subtitle="Siswa sedang aktif" tone="accent">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card title="Selesai Submit" :value="$stats['total_selesai']" subtitle="Peserta tuntas" tone="success">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </x-stat-card>

        <x-stat-card title="Terkunci Pelanggaran" :value="$stats['total_pelanggaran']" subtitle="Butuh izin pengawas" tone="danger" valueClass="!text-danger dark:!text-danger-400">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </x-stat-card>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari judul ujian, token, guru..."
                class="w-full px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:outline-none focus:border-amber-600"
            >
        </div>

        <div>
            <x-searchable-select wire:model.live="filterMapelId" placeholder="Semua Mata Pelajaran">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapels as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <x-searchable-select wire:model.live="filterKelasId" placeholder="Semua Kelas">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <select wire:model.live="filterStatus" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800 text-neutral-800 dark:text-neutral-100">
                <option value="">Semua Jadwal</option>
                <option value="berlangsung">Sedang Berlangsung</option>
                <option value="akan_datang">Akan Datang</option>
                <option value="selesai">Sudah Selesai</option>
            </select>
        </div>
    </div>

    <!-- Daftar Ruang Ujian -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$ujians" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800 text-left text-xs">
                <thead class="bg-neutral-50 dark:bg-neutral-800/80 text-neutral-600 dark:text-neutral-300 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Ujian &amp; Mapel</th>
                        <th class="px-4 py-3.5">Kelas Sasaran</th>
                        <th class="px-4 py-3.5 text-center">Token Aktif</th>
                        <th class="px-4 py-3.5 text-center">Progres Peserta</th>
                        <th class="px-5 py-3.5 text-right">Aksi Pengawas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800 text-neutral-700 dark:text-neutral-300">
                    @forelse ($ujians as $uj)
                        @php $isRunning = $uj->isBerjalan(); @endphp
                        <tr class="hover:bg-neutral-50/80 dark:hover:bg-neutral-800/40 transition">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-neutral-900 dark:text-white">{{ $uj->judul }}</span>
                                    @if ($isRunning)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-success-100 text-success-800">AKTIF</span>
                                    @endif
                                    @if ($uj->is_mapel_agama && $uj->target_agama)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $uj->target_agama }}</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-neutral-500 mt-0.5">
                                    {{ $uj->mataPelajaran->nama ?? '-' }} • Pengampu: {{ $uj->guru->name ?? '-' }} • {{ $uj->waktu_mulai->format('d M Y H:i') }} ({{ $uj->durasi_menit }} mnt)
                                </div>
                                @if ($uj->ruangs->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                                        @foreach ($uj->ruangs as $tugasRuang)
                                            <span class="px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[10.5px] font-bold">
                                                Tugas: {{ $tugasRuang->ruangUjian?->nama ?? '-' }} ({{ $tugasRuang->sesi }} • {{ $tugasRuang->siswa_allocations_count }} siswa)
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1 max-w-[200px]">
                                    @foreach ($uj->kelas as $k)
                                        <span class="px-2 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 text-[10.5px] font-semibold">{{ $k->nama }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-block px-3 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 font-mono font-black text-sm text-amber-800 dark:text-amber-300 select-all">
                                    {{ $uj->token }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-2 text-[11px] font-bold">
                                    <span class="text-primary-700 dark:text-primary-400">Aktif: {{ $uj->active_attempts_count }}</span>
                                    <span class="text-danger-600 dark:text-danger-400">Pelanggaran: {{ $uj->violated_attempts_count }}</span>
                                    <span class="text-success-700 dark:text-success-400">Selesai: {{ $uj->done_attempts_count }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @php
                                    $primaryRuangId = $uj->ruangs->first()?->id;
                                    $docParams = $primaryRuangId ? ['ujian' => $uj, 'ruang_id' => $primaryRuangId] : $uj;
                                @endphp
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <a
                                        href="{{ route('pengawas.ujian.monitoring', $docParams) }}"
                                        wire:navigate
                                        class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold transition shadow-xs"
                                    >
                                        Monitoring Ruang
                                    </a>
                                    <a
                                        href="{{ route('pengawas.ujian.cetak-berita-acara', $docParams) }}"
                                        target="_blank"
                                        class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 font-semibold transition"
                                        title="Cetak Berita Acara"
                                    >
                                        Berita Acara
                                    </a>
                                    <a
                                        href="{{ route('pengawas.ujian.cetak-daftar-hadir', $docParams) }}"
                                        target="_blank"
                                        class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 font-semibold transition"
                                        title="Cetak Daftar Hadir"
                                    >
                                        Daftar Hadir
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-neutral-500">
                                Belum ada jadwal ujian yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ujians->hasPages())
            <div class="p-4 border-t border-neutral-200 dark:border-neutral-800">
                {{ $ujians->links() }}
            </div>
        @endif
    </div>
</div>
