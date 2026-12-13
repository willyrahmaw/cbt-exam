<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Analisis Soal &amp; Butir Soal (0 &amp; 1)</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Evaluasi matriks skor biner 0/1 per siswa, Tingkat Kesukaran (P), Daya Pembeda (D), Reliabilitas KR-20, dan Efektivitas Pengecoh.
            </p>
        </div>

        @if ($selectedUjian)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ route('guru.penilaian.rekap') }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-semibold transition"
                >
                    <span>Rekap Nilai</span>
                </a>
                <a
                    href="{{ route('guru.penilaian.analisis.export', ['ujian' => $selectedUjian->id, 'kelas_id' => $filterKelasId, 'sort' => $sortBy]) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-success text-white text-xs font-semibold hover:bg-success-700 transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Download Excel (0 &amp; 1)</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Pilih Jadwal Ujian</label>
            <x-searchable-select wire:model.live="filterUjianId" placeholder="Pilih Jadwal Ujian">
                @foreach ($ujians as $uj)
                    <option value="{{ $uj->id }}">{{ $uj->judul }} ({{ $uj->mataPelajaran->nama ?? '-' }})</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Filter Kelas</label>
            <x-searchable-select wire:model.live="filterKelasId" placeholder="Semua Kelas Peserta">
                <option value="">Semua Kelas Peserta</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Urutan Matriks Siswa</label>
            <select
                wire:model.live="sortBy"
                class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-800 dark:text-neutral-100 focus:outline-none focus:border-accent-700"
            >
                <option value="name">Urut Abjad Nama (A-Z)</option>
                <option value="score_desc">Peringkat Skor Tertinggi</option>
            </select>
        </div>
    </div>

    @if ($analysis)
        @php
            $summary = $analysis['summary'];
            $items = $analysis['items'];
            $rows = $analysis['rows'];
        @endphp

        <!-- Kartu Statistik Ringkasan -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <x-stat-card
                title="Total Peserta"
                :value="$summary['total_peserta']"
                :subtitle="$summary['group_method']"
                tone="primary"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Jumlah Soal"
                :value="$summary['total_soal']"
                :subtitle="'Rata2 skor: ' . number_format($summary['rata_rata_skor'], 1)"
                tone="accent"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Reliabilitas KR-20"
                :value="$summary['reliabilitas_kr20'] !== null ? number_format($summary['reliabilitas_kr20'], 3) : '-'"
                :subtitle="$summary['reliabilitas_kr20'] !== null && $summary['reliabilitas_kr20'] >= 0.7 ? 'Reliabel (>= 0.70)' : 'Butir heterogen'"
                tone="primary"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Soal Sedang / Ideal"
                :value="$summary['sedang_count']"
                :subtitle="'Mudah: ' . $summary['mudah_count'] . ' | Sukar: ' . $summary['sukar_count']"
                tone="success"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Daya Pembeda Baik"
                :value="$summary['layak_count']"
                subtitle="D >= 0.40"
                tone="success"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Perlu Revisi / Ganti"
                :value="$summary['revisi_count'] + $summary['jelek_count']"
                :subtitle="'Cukup: ' . $summary['revisi_count'] . ' | Jelek: ' . $summary['jelek_count']"
                tone="warning"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </x-stat-card>
        </div>

        <!-- Tabs -->
        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/50">
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        wire:click="setTab('butir')"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $activeTab === 'butir' ? 'bg-accent-700 text-white shadow-xs' : 'bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100' }}"
                    >
                        Analisis Kualitas Butir Soal
                    </button>
                    <button
                        type="button"
                        wire:click="setTab('matriks')"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $activeTab === 'matriks' ? 'bg-accent-700 text-white shadow-xs' : 'bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100' }}"
                    >
                        Matriks Skor Biner (0 &amp; 1)
                    </button>
                    <button
                        type="button"
                        wire:click="setTab('pengecoh')"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $activeTab === 'pengecoh' ? 'bg-accent-700 text-white shadow-xs' : 'bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100' }}"
                    >
                        Analisis Pengecoh (Opsi)
                    </button>
                </div>

                <span class="text-[11px] text-neutral-500 dark:text-neutral-400">
                    Skor <strong>1</strong> = benar penuh • Skor <strong>0</strong> = salah / kosong • Kelompok Atas &amp; Bawah ({{ $summary['group_size'] }} siswa/kelompok)
                </span>
            </div>

            <!-- TAB 1: ANALISIS BUTIR SOAL -->
            @if ($activeTab === 'butir')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800 text-left text-xs">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center w-14">No</th>
                                <th class="px-4 py-3">Ringkasan Soal &amp; Tipe</th>
                                <th class="px-3 py-3 text-center">Benar (1)</th>
                                <th class="px-3 py-3 text-center">Salah (0)</th>
                                <th class="px-3 py-3 text-center">Kesukaran (P)</th>
                                <th class="px-3 py-3 text-center">P Atas / Bawah</th>
                                <th class="px-3 py-3 text-center">Daya Pembeda (D)</th>
                                <th class="px-4 py-3">Rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800 text-neutral-700 dark:text-neutral-300">
                            @forelse ($items as $item)
                                <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-4 py-3 text-center font-bold text-neutral-900 dark:text-white">{{ $item['nomor'] }}</td>
                                    <td class="px-4 py-3 max-w-md">
                                        <div class="font-medium text-neutral-900 dark:text-neutral-100">{{ $item['pertanyaan_ringkas'] }}</div>
                                        <div class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-0.5">
                                            {{ $item['tipe_label'] }} • Bobot: {{ number_format($item['bobot'], 1) }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-center font-bold text-success-700 dark:text-success-400">{{ $item['jumlah_benar'] }}</td>
                                    <td class="px-3 py-3 text-center font-medium text-danger-600 dark:text-danger-400">{{ $item['jumlah_salah'] }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold">{{ number_format($item['p'], 3) }}</div>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold
                                            {{ $item['kesukaran_kategori'] === 'Sedang' ? 'bg-success-100 text-success-800 dark:bg-success-900/40 dark:text-success-300' : ($item['kesukaran_kategori'] === 'Mudah' ? 'bg-primary-100 text-primary-800 dark:bg-primary-900/40 dark:text-primary-300' : 'bg-warning-100 text-warning-800 dark:bg-warning-900/40 dark:text-warning-300') }}">
                                            {{ $item['kesukaran_kategori'] }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono text-[11px]">
                                        {{ number_format($item['p_atas'], 2) }} / {{ number_format($item['p_bawah'], 2) }}
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold">{{ number_format($item['d'], 3) }}</div>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold
                                            {{ in_array($item['daya_pembeda_kategori'], ['Sangat Baik', 'Baik'], true) ? 'bg-success-100 text-success-800 dark:bg-success-900/40 dark:text-success-300' : ($item['daya_pembeda_kategori'] === 'Cukup' ? 'bg-warning-100 text-warning-800 dark:bg-warning-900/40 dark:text-warning-300' : 'bg-danger-100 text-danger-800 dark:bg-danger-900/40 dark:text-danger-300') }}">
                                            {{ $item['daya_pembeda_kategori'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-medium">{{ $item['rekomendasi'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-10 text-center text-neutral-500">Belum ada butir soal pada ujian ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            <!-- TAB 2: MATRIKS SKOR 0 & 1 -->
            @if ($activeTab === 'matriks')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800 text-xs">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/80 text-neutral-700 dark:text-neutral-200 font-bold">
                            <tr>
                                <th class="px-3 py-2.5 text-center sticky left-0 z-20 bg-neutral-100 dark:bg-neutral-800 border-r border-neutral-200 dark:border-neutral-700 w-10">No</th>
                                <th class="px-3 py-2.5 text-left sticky left-10 z-20 bg-neutral-100 dark:bg-neutral-800 border-r border-neutral-200 dark:border-neutral-700 min-w-[200px]">Nama Siswa</th>
                                <th class="px-3 py-2.5 text-center">Kelompok</th>
                                @foreach ($items as $item)
                                    <th class="px-2 py-2.5 text-center min-w-[40px]" title="{{ $item['pertanyaan_ringkas'] }}">
                                        S{{ $item['nomor'] }}
                                    </th>
                                @endforeach
                                <th class="px-3 py-2.5 text-center bg-accent-50 dark:bg-accent-950/40 font-bold">Total 1</th>
                                <th class="px-3 py-2.5 text-center bg-primary-50 dark:bg-primary-950/40 font-bold">Skor CBT</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($rows as $idx => $row)
                                <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/40">
                                    <td class="px-3 py-2 text-center sticky left-0 z-10 bg-white dark:bg-neutral-900 border-r border-neutral-200 dark:border-neutral-800 font-semibold">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2 sticky left-10 z-10 bg-white dark:bg-neutral-900 border-r border-neutral-200 dark:border-neutral-800">
                                        <div class="font-semibold text-neutral-900 dark:text-white truncate max-w-[220px]">{{ $row['name'] }}</div>
                                        <div class="text-[10px] text-neutral-400">{{ $row['kelas_nama'] }} • {{ $row['nomor_induk'] }}</div>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                            {{ $row['kelompok'] === 'Atas' ? 'bg-success-100 text-success-800' : ($row['kelompok'] === 'Bawah' ? 'bg-danger-100 text-danger-800' : 'bg-neutral-100 text-neutral-600') }}">
                                            {{ $row['kelompok'] }}
                                        </span>
                                    </td>
                                    @foreach ($items as $item)
                                        @php $bin = $row['binaries'][$item['soal_id']] ?? 0; @endphp
                                        <td class="px-2 py-2 text-center font-mono font-bold {{ $bin === 1 ? 'text-success-700 bg-success-50/70 dark:text-success-400 dark:bg-success-950/20' : 'text-danger-600 bg-danger-50/50 dark:text-danger-400 dark:bg-danger-950/20' }}">
                                            {{ $bin }}
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2 text-center font-bold bg-accent-50/60 dark:bg-accent-950/20">{{ $row['total_benar'] }}</td>
                                    <td class="px-3 py-2 text-center font-bold bg-primary-50/60 dark:bg-primary-950/20">{{ number_format($row['score_total'], 1) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 5 + count($items) }}" class="px-4 py-10 text-center text-neutral-500">
                                        Belum ada siswa yang menyelesaikan ujian ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if (count($rows) > 0 && count($items) > 0)
                            <tfoot class="bg-neutral-100 dark:bg-neutral-800 font-bold text-[11px] border-t-2 border-neutral-300 dark:border-neutral-700">
                                <tr>
                                    <td colspan="3" class="px-3 py-2 text-right">Jumlah Benar (B)</td>
                                    @foreach ($items as $item)
                                        <td class="px-2 py-2 text-center">{{ $item['jumlah_benar'] }}</td>
                                    @endforeach
                                    <td colspan="2"></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="px-3 py-2 text-right">Tingkat Kesukaran (P)</td>
                                    @foreach ($items as $item)
                                        <td class="px-2 py-2 text-center">{{ number_format($item['p'], 2) }}</td>
                                    @endforeach
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif

            <!-- TAB 3: ANALISIS PENGECOH -->
            @if ($activeTab === 'pengecoh')
                <div class="p-4 space-y-4">
                    @php
                        $distractorItems = collect($items)->filter(fn ($i) => ! empty($i['distractors']));
                    @endphp

                    @forelse ($distractorItems as $item)
                        <div class="p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm font-bold text-neutral-900 dark:text-white">
                                    Soal #{{ $item['nomor'] }} — <span class="font-normal text-neutral-600 dark:text-neutral-300">{{ $item['pertanyaan_ringkas'] }}</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-neutral-200 dark:bg-neutral-700 text-neutral-700 dark:text-neutral-200">
                                    {{ $item['tipe_label'] }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2">
                                @foreach ($item['distractors'] as $dist)
                                    <div class="p-2.5 rounded-lg border {{ $dist['is_benar'] ? 'border-success-400 bg-success-50/70 dark:bg-success-950/30' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900' }}">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-xs {{ $dist['is_benar'] ? 'text-success-700 dark:text-success-300' : 'text-neutral-800 dark:text-neutral-200' }}">
                                                Opsi {{ $dist['label'] }} @if($dist['is_benar']) (Kunci) @endif
                                            </span>
                                            <span class="text-xs font-bold">{{ $dist['count'] }} ({{ number_format($dist['percentage'], 1) }}%)</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-neutral-200 dark:bg-neutral-700 rounded-full mt-1.5 overflow-hidden">
                                            <div class="h-full {{ $dist['is_benar'] ? 'bg-success-600' : 'bg-accent-600' }}" x-bind:style="{ width: '{{ min(100, (float) $dist['percentage']) }}%' }"></div>
                                        </div>
                                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-1 truncate">{{ $dist['teks'] }}</p>
                                        <p class="text-[10px] font-semibold mt-0.5 {{ $dist['is_benar'] ? 'text-success-700' : ($dist['count'] === 0 ? 'text-danger-600' : 'text-neutral-600 dark:text-neutral-400') }}">
                                            {{ $dist['status'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-neutral-500">
                            Analisis pengecoh tersedia untuk butir soal Pilihan Ganda, Benar/Salah, dan MCMA.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    @else
        <div class="bg-white dark:bg-neutral-900 p-12 rounded-xl border border-neutral-200 dark:border-neutral-800 text-center text-neutral-500">
            Silakan pilih jadwal ujian terlebih dahulu untuk menampilkan analisis soal dan matriks 0/1.
        </div>
    @endif
</div>
