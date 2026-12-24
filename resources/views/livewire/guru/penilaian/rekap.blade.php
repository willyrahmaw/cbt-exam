<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-neutral-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 tracking-tight">Rekapitulasi Nilai Siswa</h1>
            <p class="text-sm text-neutral-500 mt-1">Pantau statistik capaian kelulusan KKM, analisis skor per kelas, dan unduh laporan hasil ujian.</p>
        </div>

        @if ($selectedUjian)
            <div class="flex flex-wrap items-center gap-2">
                @if ($stats['belum_tuntas'] > 0)
                    <a
                        href="{{ auth()->user()->isAdmin() ? route('admin.ujian.create', ['remedial_from' => $selectedUjian->id, 'kelas_id' => $filterKelasId]) : route('guru.ujian.create', ['remedial_from' => $selectedUjian->id, 'kelas_id' => $filterKelasId]) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-amber-500 text-white text-xs font-bold hover:bg-amber-600 transition cursor-pointer shadow-xs"
                        title="Buat jadwal ujian remidi khusus siswa di bawah KKTP tanpa menimpa nilai asli"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Jadwalkan Remidi ({{ $stats['belum_tuntas'] }})</span>
                    </a>
                @endif
                @if (($stats['belum_ikut'] ?? 0) > 0 && ! $selectedUjian->is_remedial && ! $selectedUjian->is_susulan)
                    <a
                        href="{{ auth()->user()->isAdmin() ? route('admin.ujian.create', ['susulan_from' => $selectedUjian->id, 'kelas_id' => $filterKelasId]) : route('guru.ujian.create', ['susulan_from' => $selectedUjian->id, 'kelas_id' => $filterKelasId]) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 text-white text-xs font-bold hover:bg-sky-700 transition cursor-pointer shadow-xs"
                        title="Buat jadwal ujian susulan khusus siswa yang belum pernah mengikuti ujian"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                        </svg>
                        <span>Jadwalkan Susulan ({{ $stats['belum_ikut'] }})</span>
                    </a>
                @endif
                <a
                    href="{{ route('guru.penilaian.analisis', ['ujian' => $selectedUjian->id]) }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-700 text-white text-xs font-semibold hover:bg-accent-800 transition cursor-pointer shadow-xs"
                    title="Lihat Tingkat Kesukaran, Daya Pembeda & Matriks 0/1"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                    </svg>
                    <span>Analisis 0 &amp; 1</span>
                </a>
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
            <x-stat-card
                title="Rata-rata"
                :value="number_format($stats['rata_rata'], 1)"
                :subtitle="'KKM: ' . number_format($selectedUjian->kkm, 0)"
                tone="primary"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Tertinggi"
                :value="number_format($stats['tertinggi'], 1)"
                subtitle="Nilai puncak"
                tone="success"
                :compact="true"
                valueClass="!text-success-700 dark:!text-success-400"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Terendah"
                :value="number_format($stats['terendah'], 1)"
                subtitle="Nilai dasar"
                tone="danger"
                :compact="true"
                valueClass="!text-danger-700 dark:!text-danger-400"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Tuntas KKM"
                :value="$stats['tuntas']"
                :subtitle="$stats['total_peserta'] > 0 ? number_format(($stats['tuntas'] / $stats['total_peserta']) * 100, 0) . '%' : '0%'"
                tone="accent"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Belum Tuntas"
                :value="$stats['belum_tuntas']"
                subtitle="Perlu remedial"
                tone="danger"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-stat-card>

            <x-stat-card
                title="Koreksi Essay"
                :value="$stats['menunggu_koreksi']"
                subtitle="Belum dinilai"
                tone="warning"
                :compact="true"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </x-stat-card>
        </div>

        <!-- Tabel Rekapitulasi Nilai Siswa -->
        <div class="bg-white rounded-xl border border-neutral-200 shadow-sm overflow-hidden">
            <div class="px-4 py-2.5 border-b border-neutral-100 bg-neutral-50/50">
                <x-livewire-per-page :paginator="$attempts" />
            </div>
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
