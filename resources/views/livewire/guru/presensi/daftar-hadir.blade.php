<div
    x-data="{
        printMode: 'dadir',
        printSheet(mode) {
            this.printMode = mode;
            let styleEl = document.getElementById('dadir-page-orientation');
            if (!styleEl) {
                styleEl = document.createElement('style');
                styleEl.id = 'dadir-page-orientation';
                document.head.appendChild(styleEl);
            }
            styleEl.textContent = mode === 'cover'
                ? '@page { size: 330mm 215mm; margin: 6mm; }'
                : '@page { size: 330mm 215mm; margin: 8mm; }';
            this.$nextTick(() => window.print());
        }
    }"
    class="space-y-6"
>
    <!-- Header (Hidden when printing) -->
    <div class="no-print bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Daftar Hadir Peserta Didik</h1>
            <p class="text-sm text-neutral-500 mt-1">Isi kehadiran siswa secara manual per pertemuan dan cetak format DADIR maupun cover resmi.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                @click="printSheet('cover')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-700 dark:text-neutral-200 text-xs font-semibold cursor-pointer transition shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span>Cetak Cover Resmi</span>
            </button>
            <button
                type="button"
                wire:click="exportExcel"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel (DADIR)</span>
            </button>
            <button
                type="button"
                wire:click="switchTab('rekap')"
                @click="setTimeout(() => printSheet('dadir'), 200)"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-700 hover:bg-accent-800 text-white text-xs font-semibold cursor-pointer transition shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Daftar Hadir</span>
            </button>
        </div>
    </div>

    <!-- Tabs & Filter Bar (Hidden when printing) -->
    <div class="no-print bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="flex border-b border-neutral-200 dark:border-neutral-800 px-4 pt-2 gap-1 bg-neutral-50/60 dark:bg-neutral-900">
            <button
                type="button"
                wire:click="switchTab('input')"
                class="px-4 py-2.5 text-sm font-semibold border-b-2 transition cursor-pointer {{ $activeTab === 'input' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 hover:text-neutral-800' }}"
            >
                Input Kehadiran Harian
            </button>
            <button
                type="button"
                wire:click="switchTab('rekap')"
                class="px-4 py-2.5 text-sm font-semibold border-b-2 transition cursor-pointer {{ $activeTab === 'rekap' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 hover:text-neutral-800' }}"
            >
                Rekap Matriks Bulanan (DADIR)
            </button>
        </div>

        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-xs font-semibold text-neutral-600 mb-1">Kelas</label>
                <select wire:model.live="kelasId" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-neutral-600 mb-1">Mata Pelajaran</label>
                <select wire:model.live="mapelId" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    <option value="">-- Pilih Mapel --</option>
                    @foreach ($mapelList as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            @if ($activeTab === 'input')
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Tanggal</label>
                    <input type="date" wire:model.live="tanggal" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Jam Ke (Opsional)</label>
                    <input type="text" wire:model.live.debounce.400ms="jamKe" placeholder="Contoh: 1-2" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Pertemuan Ke (Opsional)</label>
                    <input type="number" min="1" wire:model="pertemuanKe" placeholder="1" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
            @else
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Bulan Rekap</label>
                    <input type="month" wire:model.live="rekapBulan" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Tempat TTD</label>
                    <input type="text" wire:model.live.debounce.400ms="tempatTtd" placeholder="Contoh: Wonosari" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Tanggal TTD</label>
                    <input type="date" wire:model.live="tanggalTtd" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 1: INPUT KEHADIRAN -->
    @if ($activeTab === 'input')
        @if (!empty($selectedHoliday))
            <div class="no-print p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs flex items-center gap-2.5 shadow-xs">
                <span class="px-2 py-0.5 rounded bg-rose-600 text-white font-bold uppercase text-[10px]">Libur Nasional</span>
                <span>Tanggal <strong>{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</strong> adalah hari libur nasional: <strong>{{ $selectedHoliday }}</strong>.</span>
            </div>
        @endif
        <div class="no-print bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-3 bg-neutral-50/70 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-bold text-neutral-800 dark:text-neutral-200 mr-1">
                        {{ $editingSesiId ? 'Mengedit Sesi Tersimpan' : 'Sesi Baru' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">H: {{ $counts['H'] }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">S: {{ $counts['S'] }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold">I: {{ $counts['I'] }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold">A: {{ $counts['A'] }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama / NIS siswa..."
                        class="px-3 py-1.5 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 w-48 sm:w-56"
                    />
                    @if ($search !== '')
                        <button type="button" wire:click="$set('search', '')" class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Reset</button>
                    @endif
                    @if (auth()->user()?->canModule('daftar_hadir_mapel', $editingSesiId ? 'update' : 'create'))
                        <button
                            type="button"
                            wire:click="markAllPresent"
                            class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold cursor-pointer transition"
                        >
                            Tandai Semua Hadir
                        </button>
                        <button
                            type="button"
                            wire:click="save"
                            class="px-4 py-1.5 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer transition shadow-xs"
                        >
                            Simpan Daftar Hadir
                        </button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-neutral-50 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 font-semibold uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-700">
                        <tr>
                            <th class="px-4 py-3 w-12 text-center">No</th>
                            <th class="px-4 py-3">Nama Peserta Didik</th>
                            <th class="px-4 py-3 w-28">NIS</th>
                            <th class="px-4 py-3 w-52 text-center">Status Kehadiran</th>
                            <th class="px-4 py-3 w-64">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse ($students as $idx => $student)
                            @php $st = $rows[$student->id]['status'] ?? 'H'; @endphp
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                <td class="px-4 py-2.5 text-center font-mono text-neutral-500">{{ $idx + 1 }}</td>
                                <td class="px-4 py-2.5 font-semibold text-neutral-900 dark:text-white">{{ $student->name }}</td>
                                <td class="px-4 py-2.5 font-mono text-neutral-600 dark:text-neutral-400">{{ $student->nis ?: ($student->nomor_induk ?: '-') }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center justify-center gap-1">
                                        @foreach (['H' => ['label' => 'H', 'title' => 'Hadir', 'active' => 'bg-emerald-600 text-white border-emerald-700'], 'S' => ['label' => 'S', 'title' => 'Sakit', 'active' => 'bg-amber-500 text-white border-amber-600'], 'I' => ['label' => 'I', 'title' => 'Izin', 'active' => 'bg-sky-600 text-white border-sky-700'], 'A' => ['label' => 'A', 'title' => 'Alpa', 'active' => 'bg-rose-600 text-white border-rose-700']] as $code => $meta)
                                            <button
                                                type="button"
                                                wire:click="setStatus({{ $student->id }}, '{{ $code }}')"
                                                title="{{ $meta['title'] }}"
                                                class="w-9 h-8 rounded-lg border font-bold text-xs cursor-pointer transition {{ $st === $code ? $meta['active'].' shadow-xs' : 'bg-white dark:bg-neutral-800 border-neutral-300 dark:border-neutral-700 text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100' }}"
                                            >
                                                {{ $meta['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <input
                                        type="text"
                                        wire:model.defer="rows.{{ $student->id }}.keterangan"
                                        placeholder="Opsional (mis. surat dokter)"
                                        class="w-full px-2.5 py-1.5 text-xs rounded-md border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800"
                                    >
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-neutral-400">
                                    Pilih kelas yang memiliki siswa aktif untuk mulai mengisi daftar hadir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->isNotEmpty())
                <div class="px-5 py-3.5 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex-1">
                        <input
                            type="text"
                            wire:model="catatan"
                            placeholder="Catatan sesi pertemuan (opsional)..."
                            class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"
                        >
                    </div>
                    @if (auth()->user()?->canModule('daftar_hadir_mapel', $editingSesiId ? 'update' : 'create'))
                        <button
                            type="button"
                            wire:click="save"
                            class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer transition shadow-xs shrink-0"
                        >
                            Simpan Daftar Hadir
                        </button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 2: REKAP MATRIKS DADIR (SELALU KERTAS PUTIH SEPERTI PREVIEW EXCEL) -->
    <div :class="printMode === 'dadir' ? 'print-only-block' : 'no-print'" class="{{ $activeTab === 'rekap' ? 'block' : 'hidden print:block' }} {{ $students->count() <= 30 ? 'dadir-fit-one-page' : '' }} bg-white text-neutral-900 rounded-xl border border-neutral-300 shadow-sm overflow-hidden">
        <!-- Header Cetak DADIR sesuai Template Excel Sekolah -->
        <div style="padding: 8px 12px 6px;">
            <h2 style="text-align: center; font-weight: 800; font-size: 10.5pt; text-transform: uppercase; letter-spacing: 0.04em; color: #0f172a; margin: 0 0 6px;">
                DAFTAR HADIR PESERTA DIDIK
            </h2>
            <table style="width: 100%; border-collapse: collapse; font-size: 7.5pt; color: #0f172a;">
                <tr>
                    <td style="width: 125px; font-weight: 700; padding: 1px 0;">NAMA SEKOLAH</td>
                    <td style="width: 12px; padding: 1px 0;">:</td>
                    <td style="width: 44%; padding: 1px 0;">{{ $schoolMeta['name'] }}</td>
                    <td style="width: 135px; font-weight: 700; padding: 1px 0;">KELAS</td>
                    <td style="width: 12px; padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">{{ $selectedKelas->nama ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700; padding: 1px 0;">MATA PELAJARAN</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">{{ $selectedMapel->nama ?? '-' }}</td>
                    <td style="font-weight: 700; padding: 1px 0;">SEM / TH PELAJARAN</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">{{ $schoolMeta['semester'] }} / {{ $schoolMeta['academic_year'] }} ({{ $bulanDate->translatedFormat('F Y') }})</td>
                </tr>
            </table>
        </div>

        <div class="overflow-x-auto" style="padding: 0 12px 10px;">
            @php
                $totalDateCols = 39;
                $sessionSlots = $rekapSessions->values();
                $dateColCount = max($totalDateCols, $sessionSlots->count());
                $blankCols = max(0, $dateColCount - $sessionSlots->count());
                $dateColWidth = round(64.35 / $dateColCount, 3);
            @endphp
            <table class="dadir-print-table" style="width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 6.5pt; color: #0f172a;">
                <colgroup>
                    <col style="width: 2.6%;">
                    <col style="width: 19.0%;">
                    <col style="width: 5.4%;">
                    <col style="width: 2.2%;">
                    @for ($cw = 0; $cw < $dateColCount; $cw++)
                        <col style="width: {{ $dateColWidth }}%;">
                    @endfor
                    <col style="width: 2.15%;">
                    <col style="width: 2.15%;">
                    <col style="width: 2.15%;">
                </colgroup>
                <thead>
                    <tr style="background-color: #f1f5f9;">
                        <th rowspan="2" class="dadir-th">NO</th>
                        <th rowspan="2" class="dadir-th" style="text-align: left; padding-left: 6px;">NAMA PESERTA DIDIK</th>
                        <th rowspan="2" class="dadir-th">NIS</th>
                        <th rowspan="2" class="dadir-th">JK</th>
                        <th colspan="{{ $dateColCount }}" class="dadir-th">TANGGAL, BULAN, TAHUN</th>
                        <th colspan="3" class="dadir-th" style="font-size: 5.5pt;">KET/JML</th>
                    </tr>
                    <tr style="background-color: #f1f5f9;">
                        @foreach ($sessionSlots as $s)
                            @php $holidayName = $sessionHolidays[$s->id] ?? null; @endphp
                            <th
                                class="dadir-th"
                                style="font-size: 5.5pt; padding: 1px 0; overflow: hidden; line-height: 1.05; {{ $holidayName ? 'background-color: #ffe4e6; color: #9f1239;' : '' }}"
                                title="{{ $holidayName ? 'Libur Nasional: '.$holidayName : $s->tanggal->format('d/m/Y') }}"
                            >
                                <div style="border-bottom: 0.5px solid #64748b; padding-bottom: 0.5px;">{{ $s->tanggal->format('d') }}</div>
                                <div style="padding-top: 0.5px;">{{ $s->tanggal->format('m') }}</div>
                                @if ($holidayName)
                                    <div style="font-size: 4.5pt; font-weight: 800; line-height: 1;">LBR</div>
                                @endif
                                @if (auth()->user()?->canModule('daftar_hadir_mapel', 'delete'))
                                    <button
                                        type="button"
                                        wire:click="deleteSesi({{ $s->id }})"
                                        wire:confirm="Hapus sesi daftar hadir tanggal {{ $s->tanggal->format('d/m/Y') }}?"
                                        class="no-print text-rose-600 hover:text-rose-800 text-[9px] font-bold cursor-pointer leading-none"
                                        title="Hapus sesi {{ $s->tanggal->format('d/m/Y') }}"
                                    >
                                        &times;
                                    </button>
                                @endif
                            </th>
                        @endforeach
                        @for ($b = 0; $b < $blankCols; $b++)
                            <th class="dadir-th">&nbsp;</th>
                        @endfor
                        <th class="dadir-th" style="color: #92400e;">S</th>
                        <th class="dadir-th" style="color: #075985;">I</th>
                        <th class="dadir-th" style="color: #9f1239;">A</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $idx => $student)
                        @php $sum = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0]; @endphp
                        <tr>
                            <td class="dadir-td" style="text-align: center;">{{ $idx + 1 }}</td>
                            <td class="dadir-td" style="text-align: left; padding-left: 5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $student->name }}</td>
                            <td class="dadir-td" style="text-align: center; font-size: 6pt;">{{ $student->nis ?: ($student->nomor_induk ?: '-') }}</td>
                            <td class="dadir-td" style="text-align: center;">{{ $student->jenis_kelamin ?? '-' }}</td>
                            @foreach ($sessionSlots as $s)
                                @php
                                    $code = $rekapMatrix[$student->id][$s->id] ?? '';
                                    if (isset($sum[$code])) {
                                        $sum[$code]++;
                                    }
                                    $cellStyle = match ($code) {
                                        'H' => 'color: #047857; font-weight: 700;',
                                        'S' => 'color: #92400e; font-weight: 700; background-color: #fffbeb;',
                                        'I' => 'color: #075985; font-weight: 700; background-color: #f0f9ff;',
                                        'A' => 'color: #9f1239; font-weight: 700; background-color: #fff1f2;',
                                        default => 'color: #94a3b8;',
                                    };
                                @endphp
                                <td class="dadir-td" style="text-align: center; font-size: 6pt; line-height: 1; {{ $cellStyle }}">
                                    @if ($code === 'H')
                                        <span class="print:hidden">H</span><span class="hidden print:inline" style="font-size: 9pt;">.</span>
                                    @else
                                        {{ $code }}
                                    @endif
                                </td>
                            @endforeach
                            @for ($b = 0; $b < $blankCols; $b++)
                                <td class="dadir-td">&nbsp;</td>
                            @endfor
                            <td class="dadir-td" style="text-align: center;">{{ $sum['S'] ?: '' }}</td>
                            <td class="dadir-td" style="text-align: center;">{{ $sum['I'] ?: '' }}</td>
                            <td class="dadir-td" style="text-align: center;">{{ $sum['A'] ?: '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 7 + $dateColCount }}" class="dadir-td" style="text-align: center; padding: 24px; color: #94a3b8;">Belum ada data siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Blok Tanda Tangan (Tampil di Layar & Saat Cetak, 100% sejajar vertikal) -->
        @php
            $tglTtdFormatted = \Illuminate\Support\Carbon::parse($tanggalTtd ?: now()->format('Y-m-d'))->translatedFormat('d F Y');
            $tempatTanggalText = trim($tempatTtd) !== '' ? trim($tempatTtd).', '.$tglTtdFormatted : $tglTtdFormatted;
        @endphp
        <div class="dadir-sig-wrap" style="padding: 16px 12px 14px;">
            <table style="width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 7.5pt; color: #0f172a;">
                <colgroup>
                    <col style="width: 7.5%;">
                    <col style="width: 32%;">
                    <col style="width: 32.5%;">
                    <col style="width: 28%;">
                </colgroup>
                <tr>
                    <td></td>
                    <td style="vertical-align: top; line-height: 1.35;">
                        <div>Mengetahui,</div>
                        <div>Kepala Sekolah</div>
                    </td>
                    <td></td>
                    <td style="vertical-align: top; line-height: 1.35; white-space: nowrap;">
                        <div>{{ $tempatTanggalText }}</div>
                        <div>Guru Mata Pelajaran</div>
                    </td>
                </tr>
                <tr>
                    <td class="dadir-sig-space" style="height: 36px;"></td>
                    <td class="dadir-sig-space" style="height: 36px;"></td>
                    <td class="dadir-sig-space" style="height: 36px;"></td>
                    <td class="dadir-sig-space" style="height: 36px;"></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: bottom; line-height: 1.3;">
                        <div style="font-weight: 700; text-decoration: underline;">{{ $schoolMeta['headmaster_name'] ?: '______________________' }}</div>
                        <div>NIP. {{ $schoolMeta['headmaster_nip'] ?: '-' }}</div>
                    </td>
                    <td></td>
                    <td style="vertical-align: bottom; line-height: 1.3; white-space: nowrap;">
                        <div style="font-weight: 700; text-decoration: underline;">{{ auth()->user()->name }}</div>
                        <div>NIP. {{ auth()->user()->nomor_induk ?: '-' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- HALAMAN COVER RESMI (F4 LANDSCAPE, PRESISI PERSIS FORMAT SEKOLAH) -->
    <div
        x-show="printMode === 'cover'"
        style="display: none; font-family: 'Times New Roman', Times, Georgia, serif; position: relative; background: #fff; color: #000; width: 100%; height: 201mm; padding: 28px 46px; box-sizing: border-box; flex-direction: column; justify-content: center;"
        :class="printMode === 'cover' ? 'print-cover' : 'no-print'"
    >
        <!-- Bingkai Garis Hitam & Ornamen Sudut Klasik -->
        <div style="position: absolute; inset: 12px; border: 2px solid #000; pointer-events: none;"></div>
        <div style="position: absolute; inset: 16px; border: 0.75px solid #000; pointer-events: none;"></div>
        @foreach ([
            'top: 8px; left: 8px;',
            'top: 8px; right: 8px; transform: scaleX(-1);',
            'bottom: 8px; left: 8px; transform: scaleY(-1);',
            'bottom: 8px; right: 8px; transform: scale(-1, -1);',
        ] as $cornerStyle)
            <svg viewBox="0 0 60 60" style="position: absolute; width: 52px; height: 52px; {{ $cornerStyle }} background: #fff; pointer-events: none;" fill="none" stroke="#000">
                <path d="M4 56 V18 C4 10 10 4 18 4 H56" stroke-width="2.2"/>
                <path d="M10 50 V22 C10 14 14 10 22 10 H50" stroke-width="1"/>
                <path d="M14 14 C22 12 28 18 24 26 C20 32 12 26 14 14 Z" fill="#000" opacity="0.88"/>
                <circle cx="34" cy="14" r="3" fill="#000"/>
                <circle cx="14" cy="34" r="3" fill="#000"/>
                <path d="M26 26 C32 24 38 28 40 34 C34 32 28 32 26 26 Z" fill="#000" opacity="0.72"/>
            </svg>
        @endforeach

        <div style="position: relative; z-index: 1; display: flex; flex-direction: column; justify-content: flex-start; width: 100%; flex: 1; padding: 14px 24px 20px;">
            <!-- Kop Surat Resmi -->
            <div style="width: 100%; margin-top: 6px;">
                <table style="width: 82%; margin: 0 auto; border-collapse: collapse;">
                    <tr>
                        <td style="width: 96px; text-align: center; vertical-align: middle;">
                            @if (!empty($schoolMeta['dinas_logo']))
                                <img src="{{ asset('storage/'.$schoolMeta['dinas_logo']) }}" alt="Logo Dinas" style="width: 78px; height: 78px; object-fit: contain;">
                            @endif
                        </td>
                        <td style="text-align: center; vertical-align: middle; line-height: 1.25; padding: 0 12px;">
                            @if (!empty($schoolMeta['header_pemerintah']))
                                <div style="font-size: 13.5pt; letter-spacing: 0.02em; text-transform: uppercase;">{{ $schoolMeta['header_pemerintah'] }}</div>
                            @endif
                            @if (!empty($schoolMeta['header_dinas']))
                                <div style="font-size: 14.5pt; letter-spacing: 0.02em; text-transform: uppercase;">{{ $schoolMeta['header_dinas'] }}</div>
                            @endif
                            <div style="font-size: 16.5pt; font-weight: 700; text-transform: uppercase;">{{ $schoolMeta['name'] }}</div>
                            @if (!empty($schoolMeta['aksara_jawa']))
                                <div style="font-size: 14pt; margin: 2px 0; color: #333;">{{ $schoolMeta['aksara_jawa'] }}</div>
                            @endif
                            @if (!empty($schoolMeta['address']))
                                <div style="font-size: 10.5pt; font-style: italic;">{{ $schoolMeta['address'] }}</div>
                            @endif
                            @if (!empty($schoolMeta['phone']) || !empty($schoolMeta['fax']))
                                <div style="font-size: 10.5pt; font-style: italic;">
                                    @if (!empty($schoolMeta['phone']))Telepon: {{ $schoolMeta['phone'] }}@endif
                                    @if (!empty($schoolMeta['phone']) && !empty($schoolMeta['fax'])), @endif
                                    @if (!empty($schoolMeta['fax']))Faksimile: {{ $schoolMeta['fax'] }}@endif
                                </div>
                            @endif
                            @if (!empty($schoolMeta['email']) || !empty($schoolMeta['website']))
                                <div style="font-size: 10.5pt;">
                                    @if (!empty($schoolMeta['email']))Posel: {{ $schoolMeta['email'] }}@endif
                                    @if (!empty($schoolMeta['email']) && !empty($schoolMeta['website'])), @endif
                                    @if (!empty($schoolMeta['website']))Laman: {{ $schoolMeta['website'] }}@endif
                                </div>
                            @endif
                        </td>
                        <td style="width: 96px; text-align: center; vertical-align: middle;">
                            @if (!empty($schoolMeta['school_logo']))
                                <img src="{{ asset('storage/'.$schoolMeta['school_logo']) }}" alt="Logo Sekolah" style="width: 78px; height: 78px; object-fit: contain;">
                            @endif
                        </td>
                    </tr>
                </table>
                <div style="width: 80%; margin: 12px auto 0; border-top: 2.5px solid #000;"></div>
            </div>

            <!-- Judul & Identitas Cover (Tepi kiri NAMA GURU tepat sejajar huruf D pada DAFTAR) -->
            <div style="text-align: center; margin: 34px 0 0;">
                <div style="display: inline-block; text-align: left;">
                    <h1 style="font-size: 19pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; margin: 0 0 34px; white-space: nowrap;">
                        DAFTAR KEHADIRAN DAN DAFTAR NILAI PESERTA DIDIK
                    </h1>
                    <table style="border-collapse: collapse; font-size: 14pt; font-weight: 700; line-height: 1.55; color: #000;">
                        <tr>
                            <td style="width: 225px; padding: 2px 0;">NAMA GURU</td>
                            <td style="width: 26px; text-align: center;">:</td>
                            <td style="padding: 2px 0;">{{ auth()->user()->name }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">NIP</td>
                            <td style="text-align: center;">:</td>
                            <td style="padding: 2px 0;">{{ auth()->user()->nomor_induk ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">MATA PELAJARAN</td>
                            <td style="text-align: center;">:</td>
                            <td style="padding: 2px 0;">{{ $selectedMapel->nama ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">KELAS</td>
                            <td style="text-align: center;">:</td>
                            <td style="padding: 2px 0;">{{ $selectedKelas->nama ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">SEMESTER</td>
                            <td style="text-align: center;">:</td>
                            <td style="padding: 2px 0;">{{ $schoolMeta['semester'] }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">TAHUN PELAJARAN</td>
                            <td style="text-align: center;">:</td>
                            <td style="padding: 2px 0;">{{ $schoolMeta['academic_year'] }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .dadir-th {
            border: 1px solid #1e293b;
            padding: 1.5px 1px;
            text-align: center;
            vertical-align: middle;
            font-weight: 700;
            font-size: 6pt;
            line-height: 1.05;
            background-color: #f1f5f9;
        }
        .dadir-td {
            border: 1px solid #1e293b;
            padding: 1px 2px;
            height: 13px;
            vertical-align: middle;
            line-height: 1.05;
        }
        @media print {
            .no-print { display: none !important; }
            .print-only-block { display: block !important; border: none !important; box-shadow: none !important; border-radius: 0 !important; }
            .print-cover { display: flex !important; }
            .dadir-print-table thead { display: table-header-group; }
            .dadir-print-table tr { page-break-inside: avoid; break-inside: avoid; }
            .dadir-th,
            .dadir-td {
                border: 1px solid #1e293b !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .dadir-th {
                background-color: #f1f5f9 !important;
            }
            .dadir-fit-one-page .dadir-td {
                height: 12.5px !important;
                padding: 0.5px 1.5px !important;
                line-height: 1 !important;
                font-size: 6.5pt !important;
            }
            .dadir-fit-one-page .dadir-th {
                padding: 1px 0.5px !important;
                line-height: 1 !important;
                font-size: 5.5pt !important;
            }
            .dadir-fit-one-page .dadir-sig-space {
                height: 34px !important;
            }
            .dadir-sig-wrap {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</div>
