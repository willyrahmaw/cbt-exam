<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-neutral-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 tracking-tight">Rekapitulasi Nilai Siswa</h1>
            <p class="text-sm text-neutral-500 mt-1">Pantau statistik capaian kelulusan KKM, analisis skor per kelas, dan unduh laporan hasil ujian.</p>
        </div>

        @if ($selectedUjian)
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('guru.penilaian.export-pdf', ['ujian' => $selectedUjian->id, 'kelas_id' => $filterKelasId]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-danger text-white text-xs font-semibold hover:bg-danger-700 transition cursor-pointer shadow-xs"
                    title="Cetak Laporan Format PDF"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Cetak PDF</span>
                </a>
                <a
                    href="{{ route('guru.penilaian.export', ['ujian' => $selectedUjian->id, 'kelas_id' => $filterKelasId, 'format' => 'xlsx']) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-success text-white text-xs font-semibold hover:bg-success-700 transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Excel</span>
                </a>
                <a
                    href="{{ route('guru.penilaian.export', ['ujian' => $selectedUjian->id, 'kelas_id' => $filterKelasId, 'format' => 'csv']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-semibold transition cursor-pointer"
                >
                    CSV
                </a>
            </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Pilih Jadwal Ujian</label>
            <x-searchable-select
                wire:model.live="filterUjianId"
                placeholder="Pilih Jadwal Ujian"
            >
                @foreach ($ujians as $uj)
                    <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Kelas Sasaran</label>
            <x-searchable-select
                wire:model.live="filterKelasId"
                placeholder="Semua Kelas Peserta"
            >
                <option value="">Semua Kelas Peserta</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Status Kelulusan KKM</label>
            <x-searchable-select
                wire:model.live="filterKelulusan"
                placeholder="Semua Status"
            >
                <option value="">Semua Status</option>
                <option value="tuntas">Tuntas (>= KKM)</option>
                <option value="belum_tuntas">Belum Tuntas (< KKM)</option>
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Siswa / NISN</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Ketik nama atau NISN..."
                class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700"
            >
        </div>
    </div>

    @if ($selectedUjian)
        <!-- Kartu Statistik Nilai & KKM -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm">
                <span class="text-xs font-semibold text-neutral-500 uppercase">Rata-rata</span>
                <div class="text-2xl font-black text-neutral-900 mt-1">{{ number_format($stats['rata_rata'], 1) }}</div>
                <span class="text-[11px] text-neutral-400">KKM: {{ number_format($selectedUjian->kkm, 0) }}</span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm">
                <span class="text-xs font-semibold text-neutral-500 uppercase">Tertinggi</span>
                <div class="text-2xl font-black text-success-700 mt-1">{{ number_format($stats['tertinggi'], 1) }}</div>
                <span class="text-[11px] text-neutral-400">Nilai puncak</span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm">
                <span class="text-xs font-semibold text-neutral-500 uppercase">Terendah</span>
                <div class="text-2xl font-black text-danger-700 mt-1">{{ number_format($stats['terendah'], 1) }}</div>
                <span class="text-[11px] text-neutral-400">Nilai dasar</span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm">
                <span class="text-xs font-semibold text-success-700 uppercase">Tuntas KKM</span>
                <div class="text-2xl font-black text-success-800 mt-1">{{ $stats['tuntas'] }}</div>
                <span class="text-[11px] text-success-600">
                    {{ $stats['total_peserta'] > 0 ? number_format(($stats['tuntas'] / $stats['total_peserta']) * 100, 0) . '%' : '0%' }}
                </span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm">
                <span class="text-xs font-semibold text-danger-700 uppercase">Belum Tuntas</span>
                <div class="text-2xl font-black text-danger-800 mt-1">{{ $stats['belum_tuntas'] }}</div>
                <span class="text-[11px] text-danger-600">Perlu remedial</span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-neutral-200 shadow-sm">
                <span class="text-xs font-semibold text-warning-700 uppercase">Menunggu Koreksi</span>
                <div class="text-2xl font-black text-warning-800 mt-1">{{ $stats['menunggu_koreksi'] }}</div>
                <span class="text-[11px] text-warning-600">Essay belum dinilai</span>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Nilai Siswa -->
        <div class="bg-white rounded-xl border border-neutral-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-neutral-50 text-neutral-600 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Identitas Siswa</th>
                            <th class="px-5 py-3.5">Skor Objektif</th>
                            <th class="px-5 py-3.5">Skor Essay</th>
                            <th class="px-5 py-3.5">Nilai Total</th>
                            <th class="px-5 py-3.5">Kelulusan KKM</th>
                            <th class="px-5 py-3.5">Status Koreksi</th>
                            <th class="px-5 py-3.5">Pelanggaran</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-neutral-700">
                        @forelse ($attempts as $attempt)
                            @php
                                $isTuntas = $attempt->score_total >= (float) $selectedUjian->kkm;
                            @endphp
                            <tr class="hover:bg-neutral-50/80 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-neutral-900">{{ $attempt->user->name ?? '-' }}</div>
                                    <div class="text-xs text-neutral-500 mt-0.5">
                                        NISN: {{ $attempt->user->nomor_induk ?? '-' }} • {{ $attempt->user->kelas->nama ?? '-' }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-neutral-700">
                                    {{ number_format($attempt->score_auto, 1) }}
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-neutral-700">
                                    {{ number_format($attempt->score_essay, 1) }}
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap text-sm font-black text-neutral-900">
                                    {{ number_format($attempt->score_total, 1) }}
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if ($isTuntas)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-success-100 text-success-800">
                                            Tuntas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-danger-100 text-danger-800">
                                            Belum Tuntas
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if ($attempt->needs_grading)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-warning-100 text-warning-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-warning-600 animate-pulse"></span>
                                            Menunggu Koreksi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-700">
                                            Selesai
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap text-xs">
                                    @if ($attempt->violation_count > 0)
                                        <span class="font-bold text-danger-700">{{ $attempt->violation_count }} Pelanggaran</span>
                                    @else
                                        <span class="text-neutral-400">0</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap text-right">
                                    <a
                                        href="{{ route('guru.penilaian.koreksi', $attempt) }}"
                                        class="p-1.5 rounded text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100 transition inline-block"
                                        title="Periksa Lembar Ujian"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center text-neutral-400">
                                    Belum ada data pengerjaan yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($attempts instanceof \Illuminate\Pagination\LengthAwarePaginator && $attempts->hasPages())
                <div class="px-5 py-4 border-t border-neutral-200 bg-neutral-50">
                    {{ $attempts->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="py-16 text-center bg-white rounded-xl border border-neutral-200">
            <p class="font-bold text-neutral-700">Pilih ujian terlebih dahulu untuk melihat rekapitulasi nilai.</p>
        </div>
    @endif
</div>
