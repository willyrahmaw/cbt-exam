<div class="space-y-6">
    <!-- Header & Pemilih Tanggal -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Absen Piket Harian</h1>
            <p class="text-sm text-neutral-500 mt-0.5">Rekap kehadiran global harian semua kelas ({{ $dateLabel }}) — otomatis ditarik ke Wali Kelas (e-Rapor) &amp; Kesiswaan.</p>
        </div>
        <div class="flex items-center gap-2">
            <input
                type="date"
                wire:model.live="tanggal"
                class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm font-medium text-neutral-900 dark:text-white"
            />
            @if ($selectedKelas)
                <button
                    type="button"
                    wire:click="backToBoard"
                    class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm font-semibold text-neutral-700 dark:text-neutral-200 cursor-pointer"
                >
                    &larr; Papan Kelas
                </button>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if ($isWeekend || $holidayName)
        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-sm font-medium">
            {{ $holidayName ? "Hari Libur Nasional: {$holidayName}." : 'Akhir pekan (Sabtu / Minggu).' }}
            Pengisian absen piket biasanya tidak diperlukan pada tanggal ini.
        </div>
    @endif

    @if (! $selectedKelas)
        <!-- Progres & Daftar Petugas Piket Hari Ini -->
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="text-sm font-semibold text-neutral-800 dark:text-neutral-100">
                    Progres Pengisian Hari Ini:
                    <span class="text-emerald-600 font-bold">{{ $doneCount }} / {{ $totalClasses }} kelas</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($piketToday as $pt)
                        <span class="px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 text-xs font-semibold">
                            {{ $pt->guru?->name }}
                        </span>
                    @empty
                        <span class="text-xs text-neutral-400">Belum ada jadwal petugas piket untuk hari ini.</span>
                    @endforelse
                </div>
            </div>
            @php
                $pct = $totalClasses > 0 ? round(($doneCount / $totalClasses) * 100) : 0;
            @endphp
            <div class="w-full h-2.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $pct }}%"></div>
            </div>
        </div>

        <!-- Pencarian Kelas -->
        <div class="flex flex-col sm:flex-row gap-2">
            <input
                type="text"
                wire:model.live.debounce.300ms="searchKelas"
                placeholder="Cari nama kelas..."
                class="w-full sm:max-w-xs px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-xs sm:text-sm"
            />
            @if ($searchKelas !== '')
                <button type="button" wire:click="$set('searchKelas', '')" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Reset</button>
            @endif
        </div>

        <!-- Papan 21 Kartu Kelas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
            @foreach ($kelasList as $kelas)
                @php
                    $record = $savedToday->get($kelas->id);
                    $jmlSiswa = (int) ($studentCounts[$kelas->id] ?? 0);
                    $countH = $record ? $record->details->where('status', 'H')->count() : 0;
                    $countS = $record ? $record->details->where('status', 'S')->count() : 0;
                    $countI = $record ? $record->details->where('status', 'I')->count() : 0;
                    $countA = $record ? $record->details->where('status', 'A')->count() : 0;
                @endphp
                <button
                    type="button"
                    wire:click="openKelas({{ $kelas->id }})"
                    class="text-left p-4 rounded-2xl border transition cursor-pointer {{ $record ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border-emerald-300 dark:border-emerald-800 hover:border-emerald-400' : 'bg-white dark:bg-neutral-900 border-neutral-200 dark:border-neutral-800 hover:border-primary/60' }}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-base font-bold text-neutral-900 dark:text-white">{{ $kelas->nama }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $record ? 'bg-emerald-600 text-white' : 'bg-neutral-200 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300' }}">
                            {{ $record ? 'Selesai' : 'Belum' }}
                        </span>
                    </div>
                    <p class="text-xs text-neutral-500 mt-1">{{ $jmlSiswa }} siswa aktif</p>

                    @if ($record)
                        <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-bold">
                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">H: {{ $countH }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">S: {{ $countS }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800">I: {{ $countI }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800">A: {{ $countA }}</span>
                        </div>
                        <p class="text-[11px] text-neutral-500 mt-2 truncate">
                            Oleh: {{ $record->petugas?->name ?? '-' }} &bull; {{ $record->updated_at?->format('H:i') }}
                        </p>
                    @else
                        <p class="mt-3 text-xs font-semibold text-primary">Klik untuk input absen &rarr;</p>
                    @endif
                </button>
            @endforeach
        </div>
    @else
        <!-- Form Input Cepat per Kelas -->
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="p-4 border-b border-neutral-100 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-neutral-900 dark:text-white">Kelas {{ $selectedKelas->nama }}</h2>
                    <p class="text-xs text-neutral-500">{{ count($students) }} siswa &bull; Tanggal {{ $dateLabel }} (output cetak otomatis: Hadir = titik <strong>.</strong>, S/I/A)</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="searchSiswa"
                        placeholder="Cari nama / NIS siswa..."
                        class="px-3 py-1.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs w-48 sm:w-56"
                    />
                    <button
                        type="button"
                        wire:click="markAllHadir"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer"
                    >
                        &#10003; Centang Semua Masuk (H)
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-neutral-50 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 w-12 text-center">No</th>
                            <th class="px-4 py-3">Nama Siswa</th>
                            <th class="px-4 py-3 w-16 text-center">JK</th>
                            <th class="px-4 py-3">Keterangan (Opsional)</th>
                            <th class="px-4 py-3 w-40 text-center">Status (H/S/I/A)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse ($students as $idx => $student)
                            @php $st = $statuses[$student->id] ?? 'H'; @endphp
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40 {{ $st !== 'H' ? 'bg-amber-50/40 dark:bg-amber-950/10' : '' }}">
                                <td class="px-4 py-2.5 text-center text-xs text-neutral-500">{{ $idx + 1 }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-neutral-900 dark:text-white">{{ $student->name }}</div>
                                    <div class="text-xs text-neutral-500">{{ $student->nomor_induk ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-center text-xs font-semibold text-neutral-600 dark:text-neutral-300">{{ $student->jenis_kelamin ?: '-' }}</td>
                                <td class="px-4 py-2.5">
                                    <input
                                        type="text"
                                        wire:model="keterangans.{{ $student->id }}"
                                        placeholder="Catatan (opsional)"
                                        class="w-full px-3 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <select
                                        wire:model.live="statuses.{{ $student->id }}"
                                        class="w-full px-2.5 py-1.5 rounded-lg border text-xs font-bold cursor-pointer {{ match($st) { 'S' => 'border-amber-400 bg-amber-50 text-amber-800', 'I' => 'border-blue-400 bg-blue-50 text-blue-800', 'A' => 'border-rose-400 bg-rose-50 text-rose-800', default => 'border-emerald-300 bg-emerald-50 text-emerald-800' } }}"
                                    >
                                        @foreach ($statusOptions as $code => $label)
                                            <option value="{{ $code }}">{{ $code }} - {{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-neutral-500">Belum ada siswa aktif di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-neutral-100 dark:border-neutral-800 space-y-3 bg-neutral-50/50 dark:bg-neutral-800/30">
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Catatan Kelas (Opsional)</label>
                    <input
                        type="text"
                        wire:model="catatan"
                        placeholder="Contoh: 1 siswa terlambat jam pertama..."
                        class="w-full px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm"
                    />
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button
                        type="button"
                        wire:click="save(false)"
                        class="px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-semibold cursor-pointer"
                    >
                        Simpan
                    </button>
                    <button
                        type="button"
                        wire:click="save(true)"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer"
                    >
                        Simpan &amp; Lanjut Kelas Berikutnya &rarr;
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
