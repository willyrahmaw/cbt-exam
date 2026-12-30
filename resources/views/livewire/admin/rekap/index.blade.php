<div>
    <!-- Header Halaman & Export Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Statistik &amp; Rekapitulasi Hasil Ujian</h1>
            <p class="text-sm text-neutral-500 mt-1">Rekap hasil asesmen dikelompokkan per ujian seperti Monitoring. Klik <strong>Lihat Nilai</strong> untuk detail siswa atau ekspor langsung per ujian.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a
                href="{{ route('admin.rekap.export-pdf', ['ujian_id' => $filterUjianId, 'mapel_id' => $filterMapelId, 'kelas_id' => $filterKelasId, 'search' => $search]) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-danger text-white text-xs font-semibold hover:bg-danger-700 transition cursor-pointer shadow-xs"
                title="Cetak Laporan Rekap Nilai Format PDF (Landscape)"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Ekspor PDF</span>
            </a>

            <a
                href="{{ route('admin.rekap.export-excel', ['ujian_id' => $filterUjianId, 'mapel_id' => $filterMapelId, 'kelas_id' => $filterKelasId, 'search' => $search]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-success text-white text-xs font-semibold hover:bg-success-700 transition cursor-pointer shadow-xs"
                title="Unduh Rekapitulasi Format Excel (.xlsx)"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Ekspor Excel</span>
            </a>

            <a
                href="{{ route('admin.rekap.export-package', ['ujian_id' => $filterUjianId, 'mapel_id' => $filterMapelId, 'kelas_id' => $filterKelasId, 'search' => $search]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 text-white text-xs font-semibold hover:bg-sky-700 transition cursor-pointer shadow-xs"
                title="Ekspor paket rekap ujian (.json) untuk dipindahkan antar server"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Ekspor Paket (.json)</span>
            </a>

            <a
                href="{{ route('admin.akademik.sinkron-nilai', ['tab' => 'rekap']) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200 text-xs font-semibold hover:bg-sky-100 dark:hover:bg-sky-900/50 transition cursor-pointer shadow-xs"
                title="Impor paket rekap ujian (.json) dari server lain"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Impor Paket</span>
            </a>
        </div>
    </div>

    <!-- Kartu Metrik Evaluasi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card
            title="Total Berkas Selesai"
            :value="$totalSelesai"
            subtitle="Pengerjaan dikumpulkan"
            tone="neutral"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Rata-Rata Nilai"
            :value="$avgScore"
            subtitle="Skala 0 - 100"
            tone="primary"
            valueClass="!text-primary dark:!text-primary-400"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Nilai Tertinggi"
            :value="$maxScore"
            subtitle="Pencapaian skor maksimal"
            tone="success"
            valueClass="!text-success dark:!text-success-400"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Nilai Terendah"
            :value="$minScore"
            subtitle="Skor minimum pengerjaan"
            tone="warning"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
            </svg>
        </x-stat-card>
    </div>

    <!-- Filter & Pencarian Bar -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3 items-center">
        <div class="flex-1 w-full">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari judul ujian, nama guru, atau nama/NISN siswa..."
                class="w-full px-3.5 py-2.5 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary text-neutral-900 bg-white"
            />
        </div>
        <div class="w-full md:w-56">
            <x-searchable-select
                wire:model.live="filterUjianId"
                placeholder="Semua Ujian"
            >
                <option value="">Semua Ujian</option>
                @foreach ($ujians as $uj)
                    <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-48">
            <x-searchable-select
                wire:model.live="filterMapelId"
                placeholder="Semua Mapel"
            >
                <option value="">Semua Mapel</option>
                @foreach ($mapels as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-44">
            <x-searchable-select
                wire:model.live="filterKelasId"
                placeholder="Semua Kelas"
            >
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>
    </div>

    <!-- Tabel Rekapitulasi Per Ujian (Gaya Monitoring) -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Ujian &amp; Mata Pelajaran</th>
                        <th class="py-3 px-4">Guru Pengampu</th>
                        <th class="py-3 px-4 text-center">Peserta</th>
                        <th class="py-3 px-4 text-center">Rata-rata</th>
                        <th class="py-3 px-4 text-center">Tertinggi / Terendah</th>
                        <th class="py-3 px-4 text-center">Status Essay</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-xs">
                    @forelse ($examGroups as $grp)
                        @php $uj = $grp['ujian']; @endphp
                        <tr class="hover:bg-neutral-50/80 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-neutral-900 text-sm">{{ $uj?->judul ?? '-' }}</div>
                                <div class="text-neutral-500 text-[11px] mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span>{{ $uj?->mataPelajaran?->nama ?? '-' }}</span>
                                    @if ($uj?->kategori_evaluasi)
                                        <span class="px-1.5 py-0.5 rounded bg-neutral-100 text-neutral-700 font-semibold text-[10px]">
                                            {{ strtoupper($uj->kategori_evaluasi) }}
                                        </span>
                                    @endif
                                    @if ($uj?->waktu_mulai)
                                        <span>&bull; {{ $uj->waktu_mulai->translatedFormat('d M Y') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-neutral-800">
                                {{ $uj?->guru?->name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center align-middle">
                                <span class="inline-flex items-center justify-center text-center whitespace-nowrap px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 font-bold text-xs">
                                    {{ $grp['peserta_count'] }} siswa
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-sm font-black text-primary">
                                {{ $grp['avg_score'] }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs">
                                <span class="font-bold text-success">{{ $grp['max_score'] }}</span>
                                <span class="text-neutral-400 mx-0.5">/</span>
                                <span class="font-semibold text-amber-600">{{ $grp['min_score'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-center align-middle">
                                @if ($grp['pending_essay'] > 0)
                                    <span class="inline-flex items-center justify-center text-center whitespace-nowrap px-2.5 py-0.5 rounded text-[10px] font-bold bg-warning-100 text-warning-700">
                                        {{ $grp['pending_essay'] }} Belum Dinilai
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center text-center whitespace-nowrap px-2.5 py-0.5 rounded text-[10px] font-bold bg-success-100 text-success-800">
                                        Tuntas Dinilai
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openDetail({{ $grp['ujian_id'] }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-primary hover:bg-primary-700 text-white text-[11px] font-semibold transition cursor-pointer"
                                        title="Lihat daftar nilai siswa untuk ujian ini"
                                    >
                                        Lihat Nilai
                                    </button>
                                    <a
                                        href="{{ route('admin.rekap.export-package', ['ujian_id' => $grp['ujian_id'], 'kelas_id' => $filterKelasId]) }}"
                                        class="inline-flex items-center px-2 py-1.5 rounded-md bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-semibold transition"
                                        title="Ekspor ujian &amp; nilainya (.json)"
                                    >
                                        JSON
                                    </a>
                                    <a
                                        href="{{ route('admin.rekap.export-excel', ['ujian_id' => $grp['ujian_id'], 'kelas_id' => $filterKelasId]) }}"
                                        class="inline-flex items-center px-2 py-1.5 rounded-md bg-success hover:bg-success-700 text-white text-[11px] font-semibold transition"
                                        title="Ekspor Excel ujian ini"
                                    >
                                        XLSX
                                    </a>
                                    <a
                                        href="{{ route('admin.rekap.export-pdf', ['ujian_id' => $grp['ujian_id'], 'kelas_id' => $filterKelasId]) }}"
                                        target="_blank"
                                        class="inline-flex items-center px-2 py-1.5 rounded-md bg-danger hover:bg-danger-700 text-white text-[11px] font-semibold transition"
                                        title="Ekspor PDF ujian ini"
                                    >
                                        PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-neutral-400">
                                Belum ada data hasil ujian yang selesai diproses.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Detail Nilai Siswa per Ujian -->
    @if ($isDetailModalOpen && $selectedUjian)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl border border-neutral-200 shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 flex items-start justify-between gap-3 shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900">{{ $selectedUjian->judul }}</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">
                            {{ $selectedUjian->mataPelajaran->nama ?? '-' }} &bull; Guru: {{ $selectedUjian->guru->name ?? '-' }} &bull; {{ $selectedAttempts->count() }} peserta selesai
                        </p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-700 hover:bg-neutral-100 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="overflow-auto flex-1">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 sticky top-0 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-2.5 px-4">No</th>
                                <th class="py-2.5 px-4">Nama Siswa</th>
                                <th class="py-2.5 px-4">Kelas</th>
                                <th class="py-2.5 px-4 text-center">Objektif</th>
                                <th class="py-2.5 px-4 text-center">Essay</th>
                                <th class="py-2.5 px-4 text-center">Nilai Akhir</th>
                                <th class="py-2.5 px-4 text-center">Status</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($selectedAttempts as $idx => $att)
                                <tr class="hover:bg-neutral-50/80">
                                    <td class="py-2.5 px-4">{{ $idx + 1 }}</td>
                                    <td class="py-2.5 px-4">
                                        <div class="font-bold text-neutral-900">{{ $att->user->name ?? '-' }}</div>
                                        <div class="text-neutral-500 font-mono text-[10px]">{{ $att->user->nomor_induk ?? '-' }}</div>
                                    </td>
                                    <td class="py-2.5 px-4 font-semibold">{{ $att->user->kelas->nama ?? '-' }}</td>
                                    <td class="py-2.5 px-4 text-center font-mono">{{ $att->score_auto ?? 0 }}</td>
                                    <td class="py-2.5 px-4 text-center font-mono">{{ $att->score_essay ?? 0 }}</td>
                                    <td class="py-2.5 px-4 text-center font-mono font-black text-neutral-900 text-sm">{{ $att->score_total ?? 0 }}</td>
                                    <td class="py-2.5 px-4 text-center">
                                        @if ($att->needs_grading)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-warning-100 text-warning-700">Menunggu Essay</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-success-100 text-success-800">Tuntas</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.rekap.siswa-pdf', $att->user_id) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded bg-neutral-100 hover:bg-neutral-200 text-neutral-700 text-[11px] font-semibold border border-neutral-300"
                                        >
                                            Transkrip
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-3 border-t border-neutral-200 bg-neutral-50 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" wire:click="closeDetail" class="px-4 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold hover:bg-neutral-100 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
