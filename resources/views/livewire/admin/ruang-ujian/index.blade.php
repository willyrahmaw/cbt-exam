<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Ruang Ujian &amp; Penugasan Pengawas</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">Atur ruang kelas maupun lab komputer, kapasitas peserta, dan pengawas ruang (role Pengawas atau Guru).</p>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="$set('activeTab', 'plotting')"
                class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $activeTab === 'plotting' ? 'bg-primary text-white shadow-xs' : 'bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-200' }}"
            >
                Plotting Ruang Ujian
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'master')"
                class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $activeTab === 'master' ? 'bg-primary text-white shadow-xs' : 'bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-200' }}"
            >
                Master Ruang &amp; Lab ({{ $ruangTotalCount }})
            </button>
        </div>
    </div>

    @if ($activeTab === 'master')
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="openCreateRuang" class="px-4 py-2 rounded-lg bg-primary text-white text-xs font-bold cursor-pointer">
                        + Tambah Ruang / Lab
                    </button>
                    <button type="button" wire:click="generateDefaultLabs" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold cursor-pointer">
                        Generate 7 Lab Komputer (Kap. 7)
                    </button>
                    <button type="button" wire:click="generateFromKelas" class="px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                        Generate dari Rombel Kelas (Kap. 36)
                    </button>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode, nama ruang, atau lokasi..." class="flex-1 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                <select wire:model.live="filterJenis" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm sm:w-40">
                    <option value="">Semua Jenis</option>
                    <option value="lab">Lab Komputer</option>
                    <option value="kelas">Ruang Kelas</option>
                </select>
                <select wire:model.live="filterStatus" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm sm:w-36">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Non-aktif</option>
                </select>
                @if ($search !== '' || $filterJenis !== '' || $filterStatus !== '')
                    <button type="button" wire:click="resetFilters" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Reset</button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Kode</th>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Nama Ruang</th>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Jenis</th>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 text-center">Kapasitas</th>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Lokasi</th>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 text-center">Status</th>
                            <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @forelse ($ruangList as $ruang)
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold">{{ $ruang->kode }}</td>
                                <td class="px-4 py-3 font-semibold text-neutral-900 dark:text-white">{{ $ruang->nama }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $ruang->jenis === 'lab' ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300' : 'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300' }}">
                                        {{ $ruang->jenis === 'lab' ? 'Lab Komputer' : 'Ruang Kelas' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center font-bold">{{ $ruang->kapasitas }}</td>
                                <td class="px-4 py-3 text-neutral-500">{{ $ruang->lokasi ?: '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $ruang->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-neutral-200 text-neutral-600' }}">
                                        {{ $ruang->is_active ? 'Aktif' : 'Non-aktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button type="button" wire:click="editRuang({{ $ruang->id }})" class="text-xs font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                                    <button type="button" wire:click="deleteRuang({{ $ruang->id }})" class="text-xs font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-neutral-500">Belum ada data ruang ujian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- TAB PLOTTING RUANG & PENGAWAS -->
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl p-5 sm:p-6 space-y-5 shadow-xs">
            <!-- 1. Pilih Paket Ujian & Ringkasan Ujian Terpilih -->
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1.5">
                        1. Pilih Paket Ujian
                    </label>
                    <x-searchable-select wire:model.live="selectedUjianId" placeholder="Pilih Paket Ujian">
                        @foreach ($ujians as $uj)
                            <option value="{{ $uj->id }}">
                                {{ $uj->judul }} — {{ $uj->mataPelajaran?->nama ?? '-' }}@if ($uj->waktu_mulai) ({{ $uj->waktu_mulai->translatedFormat('d M Y, H:i') }})@endif
                            </option>
                        @endforeach
                    </x-searchable-select>
                </div>

                @if ($selectedUjian)
                    <div class="rounded-xl border border-primary-200/80 dark:border-primary-900/60 bg-primary-50/40 dark:bg-primary-950/20 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $selectedUjian->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-neutral-200 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300' }}">
                                    {{ $selectedUjian->is_active ? 'Aktif' : 'Non-aktif' }}
                                </span>
                                @if ($selectedUjian->mataPelajaran)
                                    <span class="px-2 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-700 text-[11px] font-semibold text-neutral-700 dark:text-neutral-200">
                                        {{ $selectedUjian->mataPelajaran->nama }}
                                    </span>
                                @endif
                                @if ($selectedUjian->durasi_menit)
                                    <span class="px-2 py-0.5 rounded-md bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-700 text-[11px] font-semibold text-neutral-600 dark:text-neutral-300">
                                        {{ $selectedUjian->durasi_menit }} menit
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-sm sm:text-base font-bold text-neutral-900 dark:text-white leading-snug">
                                {{ $selectedUjian->judul }}
                            </h2>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-600 dark:text-neutral-300">
                                <span>
                                    <strong>Jadwal:</strong>
                                    @if ($selectedUjian->waktu_mulai)
                                        {{ $selectedUjian->waktu_mulai->translatedFormat('d M Y, H:i') }}
                                        @if ($selectedUjian->waktu_selesai)
                                            &ndash; {{ $selectedUjian->waktu_selesai->translatedFormat('d M Y, H:i') }}
                                        @endif
                                    @else
                                        Belum dijadwalkan
                                    @endif
                                </span>
                                @if ($selectedUjian->kelas->isNotEmpty())
                                    <span>
                                        <strong>Kelas:</strong>
                                        {{ $selectedUjian->kelas->pluck('nama')->take(6)->join(', ') }}@if ($selectedUjian->kelas->count() > 6), +{{ $selectedUjian->kelas->count() - 6 }} lagi @endif
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a
                                href="{{ route('admin.monitoring') }}"
                                class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-semibold text-neutral-700 dark:text-neutral-200 transition"
                            >
                                Monitoring Ujian
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <!-- 2. Form Tambah Ruang & Penugasan Pengawas (Rapi 1 Baris) -->
            <div class="pt-4 border-t border-neutral-100 dark:border-neutral-800 space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                    2. Tambah Ruang &amp; Pengawas ke Ujian
                </div>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-300 mb-1">Ruang / Lab</label>
                        <x-searchable-select wire:model="plotRuangId" placeholder="-- Pilih Ruang --">
                            <option value="">-- Pilih Ruang --</option>
                            @foreach ($allActiveRuangs as $ruang)
                                <option value="{{ $ruang->id }}">{{ $ruang->kode }} — {{ $ruang->nama }} (Kap: {{ $ruang->kapasitas }})</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-300 mb-1">Pengawas Ruang (Pengawas / Guru)</label>
                        <x-searchable-select wire:model="plotPengawasId" placeholder="-- Pilih Pengawas / Guru --">
                            <option value="">-- Pilih Pengawas / Guru --</option>
                            @foreach ($pengawasCandidates as $cand)
                                <option value="{{ $cand->id }}">[{{ strtoupper($cand->role) }}] {{ $cand->name }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-300 mb-1">Sesi</label>
                        <input type="text" wire:model="plotSesi" placeholder="Sesi 1" class="w-full px-3.5 py-2.5 rounded-md border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm text-neutral-900 dark:text-white focus:outline-none focus:border-primary">
                    </div>
                    <div class="md:col-span-2">
                        <button type="button" wire:click="addPlotting" class="w-full px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer shadow-xs transition whitespace-nowrap">
                            + Tambah Ruang
                        </button>
                    </div>
                </div>
            </div>

            @if ($selectedUjian)
                <!-- Statistik Singkat & Aksi Otomatis -->
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pt-4 border-t border-neutral-100 dark:border-neutral-800">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-lg bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 font-semibold">
                            Sasaran: <strong>{{ $totalTargetSiswa }}</strong> siswa
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-semibold">
                            Terplot: <strong>{{ $totalPlottedSiswa }}</strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-semibold">
                            Belum Terplot: <strong>{{ max(0, $totalTargetSiswa - $totalPlottedSiswa) }}</strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-semibold">
                            Ruang: <strong>{{ $plottings->count() }}</strong>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="autoDistributeSiswa" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">
                            Bagi Siswa Otomatis Sesuai Kapasitas
                        </button>
                        <button type="button" wire:click="resetDistribusiUjian" class="px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-semibold cursor-pointer transition">
                            Reset Plotting Siswa
                        </button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" wire:model.live.debounce.300ms="searchPlotting" placeholder="Cari ruang, sesi, atau nama pengawas..." class="flex-1 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                    @if ($searchPlotting !== '')
                        <button type="button" wire:click="$set('searchPlotting', '')" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Reset</button>
                    @endif
                </div>

                @if (!empty($duplicatePengawasKeys))
                    <div class="px-3.5 py-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs">
                        <strong>Peringatan Bentrok:</strong> Ditemukan pengawas yang ditugaskan di lebih dari 1 ruang pada sesi yang sama. Aturan sistem: <strong>1 pengawas / guru = 1 ruang per sesi</strong>. Silakan ganti salah satu pengawas di tabel bawah.
                    </div>
                @endif

                <div class="overflow-x-auto pb-64 -mb-64">
                    <table class="w-full text-left text-xs sm:text-sm border-collapse">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Ujian</th>
                                <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Ruang / Lab</th>
                                <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Sesi</th>
                                <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">Pengawas Ruang (Pengawas / Guru)</th>
                                <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 text-center">Terisi / Kapasitas</th>
                                <th class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($plottings as $plot)
                                @php
                                    $plotConflictKey = !empty($plot->pengawas_id) ? mb_strtolower(trim((string) $plot->sesi)).'|'.$plot->pengawas_id : null;
                                    $isPengawasConflict = $plotConflictKey && in_array($plotConflictKey, $duplicatePengawasKeys ?? [], true);
                                @endphp
                                <tr wire:key="plot-row-{{ $plot->id }}-{{ $plot->pengawas_id ?? 0 }}" class="{{ $isPengawasConflict ? 'bg-amber-50/60 dark:bg-amber-950/20' : 'hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40' }}">
                                    <td class="px-4 py-3 min-w-[210px]">
                                        <div class="font-semibold text-neutral-900 dark:text-white leading-snug">
                                            {{ $selectedUjian->judul }}
                                        </div>
                                        <div class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-0.5">
                                            {{ $selectedUjian->mataPelajaran?->nama ?? '-' }}
                                            @if ($selectedUjian->waktu_mulai)
                                                &bull; {{ $selectedUjian->waktu_mulai->translatedFormat('d M Y, H:i') }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-neutral-900 dark:text-white whitespace-nowrap">
                                        {{ $plot->ruangUjian?->kode }} — {{ $plot->ruangUjian?->nama }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $plot->sesi }}</td>
                                    <td class="px-4 py-3 min-w-[240px]">
                                        <x-searchable-select
                                            wire:change="updatePengawas({{ $plot->id }}, $event.target.value)"
                                            placeholder="-- Belum Ditugaskan --"
                                            buttonClass="w-full px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs flex items-center justify-between text-left cursor-pointer"
                                        >
                                            <option value="">-- Belum Ditugaskan --</option>
                                            @foreach ($pengawasCandidates as $cand)
                                                <option value="{{ $cand->id }}" @selected($plot->pengawas_id === $cand->id)>
                                                    [{{ strtoupper($cand->role) }}] {{ $cand->name }}
                                                </option>
                                            @endforeach
                                        </x-searchable-select>
                                        @if ($isPengawasConflict)
                                            <p class="mt-1 text-[10px] font-bold text-amber-700 dark:text-amber-400">
                                                Bentrok: bertugas di &gt;1 ruang pada {{ $plot->sesi }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold whitespace-nowrap">
                                        {{ $plot->siswa_allocations_count }} / {{ $plot->ruangUjian?->kapasitas ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                        <button type="button" wire:click="$set('inspectUjianRuangId', {{ $plot->id }})" class="text-xs font-semibold text-primary hover:underline cursor-pointer">Lihat Siswa</button>
                                        <a href="{{ route('admin.ujian.cetak-daftar-hadir', ['ujian' => $selectedUjian->id, 'ruang_id' => $plot->id]) }}" target="_blank" class="text-xs font-semibold text-emerald-600 hover:underline">Daftar Hadir</a>
                                        <button type="button" wire:click="removePlotting({{ $plot->id }})" class="text-xs font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-neutral-500">Belum ada ruang yang di-plot untuk ujian ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($inspectedRuang)
                    <div class="p-4 rounded-xl bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-200 dark:border-neutral-700 space-y-2">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-sm">Peserta di {{ $inspectedRuang->ruangUjian?->nama }} ({{ $inspectedRuang->sesi }})</h3>
                            <button type="button" wire:click="$set('inspectUjianRuangId', null)" class="text-xs text-neutral-500 hover:underline cursor-pointer">Tutup</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
                            @forelse ($inspectedRuang->siswas as $idx => $s)
                                <div class="p-2 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-700">
                                    {{ $idx + 1 }}. <strong>{{ $s->name }}</strong> ({{ $s->kelas?->nama ?? '-' }})
                                </div>
                            @empty
                                <div class="text-neutral-500">Belum ada siswa ditempatkan di ruang ini.</div>
                            @endforelse
                        </div>
                    </div>
                @endif
            @endif
        </div>
    @endif

    @if ($isRuangModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-lg border border-neutral-200 dark:border-neutral-800 w-full max-w-md p-6 space-y-4">
                <h3 class="font-bold text-base">{{ $editingRuangId ? 'Edit Ruang Ujian' : 'Tambah Ruang Ujian' }}</h3>
                <form wire:submit="saveRuang" class="space-y-3 text-sm">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Kode Ruang</label>
                            <input type="text" wire:model="kode" required placeholder="LAB-01" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jenis</label>
                            <select wire:model="jenis" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                                <option value="lab">Lab Komputer</option>
                                <option value="kelas">Ruang Kelas</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama Ruang</label>
                        <input type="text" wire:model="nama" required placeholder="Lab Komputer 1" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Kapasitas</label>
                            <input type="number" wire:model="kapasitas" min="1" max="200" required class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Lokasi (Opsional)</label>
                            <input type="text" wire:model="lokasi" placeholder="Gedung A" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('isRuangModalOpen', false)" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white text-xs font-bold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
