<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Koreksi Lembar Essay Siswa</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">Periksa jawaban essay, berikan penilaian manual, dan pantau log aktivitas mencurigakan siswa selama ujian.</p>
        </div>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('guru.penilaian.rekap') }}"
                class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium transition cursor-pointer"
            >
                Lihat Rekap Nilai
            </a>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Siswa / NISN</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Ketik nama atau NISN..."
                class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700"
            >
        </div>

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Pilih Ujian</label>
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

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Kelas</label>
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

        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Status Koreksi</label>
            <x-searchable-select
                wire:model.live="filterStatus"
                placeholder="Status Koreksi"
            >
                <option value="menunggu">Menunggu Koreksi</option>
                <option value="selesai">Selesai Dinilai</option>
                <option value="semua">Semua Status</option>
            </x-searchable-select>
        </div>
    </div>

    <!-- Tabel Daftar Attempt Koreksi -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$attempts" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Identitas Siswa</th>
                        <th class="px-5 py-3.5">Informasi Ujian</th>
                        <th class="px-5 py-3.5">Waktu Selesai</th>
                        <th class="px-5 py-3.5">Status Koreksi</th>
                        <th class="px-5 py-3.5">Pelanggaran</th>
                        <th class="px-5 py-3.5">Nilai Sementara</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 text-neutral-700">
                    @forelse ($attempts as $attempt)
                        <tr class="hover:bg-neutral-50/80 transition-colors">
                            <td class="px-5 py-4">
                                <div class="font-bold text-neutral-900">{{ $attempt->user->name ?? '-' }}</div>
                                <div class="text-xs text-neutral-500 mt-0.5">
                                    NISN: {{ $attempt->user->nomor_induk ?? '-' }} • {{ $attempt->user->kelas->nama ?? 'Tanpa Kelas' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-bold text-neutral-900 text-xs">{{ $attempt->ujian->judul ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500 mt-0.5">
                                    {{ $attempt->ujian->mataPelajaran->nama ?? '-' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-xs text-neutral-600">
                                {{ $attempt->finished_at ? $attempt->finished_at->format('d M Y, H:i') : '-' }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($attempt->needs_grading)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-warning-100 text-warning-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning-600 animate-pulse"></span>
                                        Menunggu Koreksi
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-success-100 text-success-800">
                                        Selesai Dinilai
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($attempt->violation_count > 0)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-danger-100 text-danger-800">
                                        {{ $attempt->violation_count }} Pelanggaran
                                    </span>
                                @else
                                    <span class="text-xs text-success-700 font-medium">Bersih (0)</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                <div class="font-bold text-neutral-900">Total: {{ number_format($attempt->score_total, 1) }}</div>
                                <div class="text-[11px] text-neutral-500">
                                    Obj: {{ number_format($attempt->score_auto, 1) }} | Essay: {{ number_format($attempt->score_essay, 1) }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <a
                                    href="{{ route('guru.penilaian.koreksi', $attempt) }}"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-700 hover:bg-accent-800 text-white text-xs font-semibold transition cursor-pointer shadow-sm"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    {{ $attempt->needs_grading ? 'Koreksi Essay' : 'Tinjau Nilai' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-neutral-400">
                                <svg class="w-12 h-12 mx-auto text-neutral-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <p class="font-medium text-neutral-600">Tidak ada lembar pengerjaan yang perlu dikoreksi.</p>
                                <p class="text-xs text-neutral-400 mt-1">Seluruh lembar ujian siswa telah selesai dikoreksi.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attempts->hasPages())
            <div class="px-5 py-4 border-t border-neutral-200 bg-neutral-50">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>
</div>
