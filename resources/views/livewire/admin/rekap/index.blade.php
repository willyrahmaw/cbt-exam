<div>
    <!-- Header Halaman & Export Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Statistik & Rekapitulasi Hasil Ujian</h1>
            <p class="text-sm text-neutral-500 mt-1">Laporan komprehensif performa akademik siswa, skor objektif, nilai essay, dan evaluasi capaian asesmen.</p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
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
        </div>
    </div>

    <!-- Kartu Metrik Evaluasi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-neutral-500">Total Berkas Selesai</p>
                    <p class="text-2xl font-black text-neutral-900 mt-1">{{ $totalSelesai }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-neutral-800 text-white flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-xs text-neutral-500">
                Pengerjaan dikumpulkan
            </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-neutral-500">Rata-Rata Nilai</p>
                    <p class="text-2xl font-black text-primary mt-1">{{ $avgScore }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-primary text-white flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-xs text-neutral-500">
                Skala 0 - 100
            </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-neutral-500">Nilai Tertinggi</p>
                    <p class="text-2xl font-black text-success mt-1">{{ $maxScore }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-success text-white flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-xs text-neutral-500">
                Pencapaian skor maksimal
            </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-neutral-500">Nilai Terendah</p>
                    <p class="text-2xl font-black text-neutral-900 mt-1">{{ $minScore }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-neutral-600 text-white flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-xs text-neutral-500">
                Skor minimum pengerjaan
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Bar -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3 items-center">
        <div class="flex-1 w-full">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama siswa atau nomor induk/NISN..."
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

    <!-- Tabel Rekapitulasi Nilai Siswa -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Nama Siswa</th>
                        <th class="py-3 px-4">Kelas</th>
                        <th class="py-3 px-4">Mata Pelajaran & Ujian</th>
                        <th class="py-3 px-4 text-center">Skor Objektif</th>
                        <th class="py-3 px-4 text-center">Skor Essay</th>
                        <th class="py-3 px-4 text-center">Nilai Akhir</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-xs">
                    @forelse ($attempts as $att)
                        <tr class="hover:bg-neutral-50/80 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-neutral-900 text-sm">{{ $att->user->name ?? '-' }}</div>
                                <div class="text-neutral-500 font-mono text-[11px]">{{ $att->user->nomor_induk ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-neutral-800">
                                {{ $att->user->kelas->nama ?? 'Alumni / Tanpa Kelas' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-neutral-900">{{ $att->ujian->judul ?? '-' }}</div>
                                <div class="text-neutral-500 text-[11px]">
                                    {{ $att->ujian->mataPelajaran->nama ?? '-' }} &bull; Guru: {{ $att->ujian->guru->name ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-medium text-neutral-800">
                                {{ $att->score_auto ?? 0 }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-medium text-neutral-800">
                                {{ $att->score_essay ?? 0 }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="text-sm font-black font-mono text-neutral-900">
                                    {{ $att->score_total ?? 0 }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($att->needs_grading)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-warning-100 text-warning-700">
                                        Menunggu Essay
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-success-100 text-success-800">
                                        Tuntas Dinilai
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('admin.rekap.siswa-pdf', $att->user_id) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-neutral-100 hover:bg-neutral-200 text-neutral-700 text-[11px] font-semibold transition cursor-pointer border border-neutral-300"
                                    title="Cetak Transkrip Riwayat Nilai Siswa Ini (PDF)"
                                >
                                    <svg class="w-3.5 h-3.5 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span>Transkrip</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-neutral-400">
                                Belum ada data hasil ujian yang selesai diproses.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
