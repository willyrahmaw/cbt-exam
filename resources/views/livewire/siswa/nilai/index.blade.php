<div class="space-y-6">
    <!-- Header Halaman & Tombol Ekspor -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white border border-neutral-200 rounded-xl p-5 shadow-xs">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 tracking-tight">Riwayat Nilai & Transkrip Ujian</h1>
            <p class="text-xs text-neutral-500 mt-1">
                Pantau seluruh rekapitulasi capaian hasil evaluasi belajar dan cetak transkrip nilai resmi Anda.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <!-- Tombol Ekspor PDF -->
            <a
                href="{{ route('siswa.riwayat-nilai.export-pdf', ['mapel_id' => $filterMapelId]) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-danger text-white text-xs font-semibold hover:bg-danger-700 transition cursor-pointer shadow-xs"
                title="Unduh Transkrip Nilai Format PDF Resmi"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Cetak PDF</span>
            </a>

            <!-- Tombol Ekspor Excel -->
            <a
                href="{{ route('siswa.riwayat-nilai.export-excel', ['mapel_id' => $filterMapelId]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-success text-white text-xs font-semibold hover:bg-success-700 transition cursor-pointer shadow-xs"
                title="Unduh Rekap Nilai Format Spreadsheet Excel"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Ekspor Excel</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Siswa -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-xs">
            <span class="text-xs font-semibold text-neutral-500 uppercase tracking-wider">Total Ujian Selesai</span>
            <div class="text-2xl font-black text-neutral-900 mt-1">{{ $stats['total_selesai'] }}</div>
            <span class="text-[11px] text-neutral-400">Evaluasi yang telah tuntas</span>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-xs">
            <span class="text-xs font-semibold text-primary uppercase tracking-wider">Rata-Rata Nilai</span>
            <div class="text-2xl font-black text-primary mt-1">{{ number_format($stats['avg_score'], 1) }}</div>
            <span class="text-[11px] text-primary-400">Akumulasi seluruh ujian</span>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-xs">
            <span class="text-xs font-semibold text-success uppercase tracking-wider">Nilai Tertinggi</span>
            <div class="text-2xl font-black text-success mt-1">{{ number_format($stats['max_score'], 1) }}</div>
            <span class="text-[11px] text-success-400">Skor capaian terbaik Anda</span>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-xs">
            <span class="text-xs font-semibold text-accent uppercase tracking-wider">Tuntas KKM</span>
            <div class="text-2xl font-black text-accent mt-1">{{ $stats['tuntas_percent'] }}%</div>
            <span class="text-[11px] text-accent-400">Tingkat kelulusan standar</span>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Judul Ujian / Mapel</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Ketik judul ujian atau mata pelajaran..."
                class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 focus:outline-none focus:border-primary bg-white text-neutral-900"
            />
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Mata Pelajaran</label>
            <x-searchable-select
                wire:model.live="filterMapelId"
                placeholder="Semua Mata Pelajaran"
            >
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapels as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Status Kelulusan</label>
            <x-searchable-select
                wire:model.live="filterStatus"
                placeholder="Semua Status"
            >
                <option value="">Semua Status</option>
                <option value="lulus">Tuntas (Lulus KKM)</option>
                <option value="remidi">Belum Tuntas (Remidi)</option>
                <option value="menunggu">Menunggu Koreksi Essay</option>
            </x-searchable-select>
        </div>
    </div>

    <!-- Tabel Riwayat Nilai Siswa -->
    <div class="bg-white border border-neutral-200 rounded-xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-14 text-center">No</th>
                        <th class="px-5 py-3.5">Mata Pelajaran & Judul Ujian</th>
                        <th class="px-5 py-3.5">Tanggal Selesai</th>
                        <th class="px-5 py-3.5 text-center">KKM</th>
                        <th class="px-5 py-3.5 text-center">Skor Objektif</th>
                        <th class="px-5 py-3.5 text-center">Skor Essay</th>
                        <th class="px-5 py-3.5 text-center">Nilai Akhir</th>
                        <th class="px-5 py-3.5 text-center w-36">Status</th>
                        <th class="px-5 py-3.5 text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-xs">
                    @forelse ($attempts as $index => $att)
                        @php
                            $ujian = $att->ujian;
                            $kkm = (float) ($ujian->kkm ?? 75);
                            $nilai = (float) $att->score_total;
                            $isLulus = $nilai >= $kkm;
                        @endphp
                        <tr class="hover:bg-neutral-50/75 transition-colors">
                            <td class="px-5 py-4 text-center font-medium text-neutral-500">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-neutral-900 text-sm">{{ $ujian->judul ?? '-' }}</div>
                                <div class="text-neutral-500 mt-0.5">
                                    {{ $ujian->mataPelajaran->nama ?? '-' }} &bull; Guru: {{ $ujian->guru->name ?? '-' }}
                                </div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-neutral-600">
                                {{ $att->finished_at ? $att->finished_at->format('d M Y, H:i') : '-' }} WIB
                            </td>
                            <td class="px-5 py-4 text-center font-mono font-bold text-neutral-700">
                                {{ $kkm }}
                            </td>
                            <td class="px-5 py-4 text-center font-mono text-neutral-700">
                                {{ number_format($att->score_auto, 1) }}
                            </td>
                            <td class="px-5 py-4 text-center font-mono text-neutral-700">
                                {{ number_format($att->score_essay, 1) }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($ujian->tampilkan_nilai)
                                    <span class="text-base font-black font-mono {{ $isLulus ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($nilai, 1) }}
                                    </span>
                                @else
                                    <span class="text-xs text-neutral-400 italic">Disembunyikan</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($att->status === 'dilanggar')
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-danger-100 text-danger-800">
                                        DILANGGAR
                                    </span>
                                @elseif ($att->needs_grading)
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-semibold bg-warning-100 text-warning-800">
                                        Koreksi Essay
                                    </span>
                                @elseif ($isLulus)
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-success-100 text-success-800">
                                        Lulus KKM
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-danger-100 text-danger-800">
                                        Remidi
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('siswa.ujian.cetak-soal', $ujian) }}"
                                    target="_blank"
                                    title="Cetak Naskah Soal Ujian"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-xs font-semibold transition"
                                >
                                    <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Cetak</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-neutral-400">
                                Belum ada riwayat nilai ujian yang sesuai kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
