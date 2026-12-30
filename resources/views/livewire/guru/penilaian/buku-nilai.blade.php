<div
    class="space-y-5"
    x-data="{ dirty: @js($hasUnsavedChanges) }"
    x-effect="dirty = $wire.hasUnsavedChanges"
>
    <!-- Header & Tombol Aksi -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Buku Nilai E-Bantu &amp; Export e-Rapor</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Isi manual nilai PBT atau tarik otomatis dari ujian CBT (Sumatif 1–8 &amp; SAS), lalu klik <strong>Simpan Nilai</strong> sebelum mengunduh template e-Rapor Kemendikdasmen.
            </p>
        </div>

        @if ($gradebook)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="saveAll"
                    wire:loading.attr="disabled"
                    wire:target="saveAll"
                    :class="dirty ? 'bg-emerald-600 hover:bg-emerald-700 ring-2 ring-emerald-400/50 animate-pulse' : 'bg-emerald-600 hover:bg-emerald-700'"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-white text-xs font-bold transition cursor-pointer shadow-sm disabled:opacity-60"
                >
                    <svg wire:loading.remove wire:target="saveAll" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <svg wire:loading wire:target="saveAll" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="saveAll">Simpan Nilai</span>
                    <span wire:loading wire:target="saveAll">Menyimpan...</span>
                </button>
                <button
                    type="button"
                    wire:click="openRevisionModal"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-700 dark:text-neutral-200 text-xs font-semibold transition cursor-pointer shadow-xs"
                    title="Lihat riwayat perubahan nilai (Read-Only)"
                >
                    <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Riwayat Revisi ({{ $revisionLogs->count() }})</span>
                </button>
                <button
                    type="button"
                    wire:click="openImportModal"
                    @disabled($gradebook->is_locked)
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-xs font-semibold transition cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                    title="{{ $gradebook->is_locked ? 'Buku nilai terkunci' : 'Export/Import Excel per kolom dengan proteksi Ulangan Harian' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>
                <button
                    type="button"
                    wire:click="openEraporModal"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-700 text-white text-xs font-semibold hover:bg-accent-800 transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                    </svg>
                    <span>Salin Nilai e-Rapor</span>
                </button>
                <a
                    href="{{ route(($exportRoutePrefix ?? 'guru.penilaian.buku-nilai').'.export-erapor', ['gradebook' => $gradebook->id]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-success text-white text-xs font-semibold hover:bg-success-700 transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Excel Siap e-Rapor</span>
                </a>
                <a
                    href="{{ route(($exportRoutePrefix ?? 'guru.penilaian.buku-nilai').'.export-ebantu', ['gradebook' => $gradebook->id]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-primary-700 transition cursor-pointer shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Download E-Bantu (.xlsx)</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Banner Status Penguncian Nilai -->
    @if ($gradebook && $gradebook->is_locked)
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 text-xs text-rose-900 dark:text-rose-200 shadow-xs">
            <div>
                <p class="font-bold">🔒 Nilai Terkunci (Read-Only)</p>
                <p class="mt-0.5">
                    Buku nilai ini dikunci
                    @if ($gradebook->locked_at)
                        pada <strong>{{ $gradebook->locked_at->translatedFormat('d M Y H:i') }}</strong>
                    @endif
                    @if ($gradebook->lock_note)
                        &mdash; {{ $gradebook->lock_note }}
                    @endif
                    . Hubungi Admin / Waka Akademik jika perlu membuka kunci sementara untuk revisi darurat.
                </p>
            </div>
        </div>
    @elseif ($gradebook && $gradebook->was_reopened)
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 py-3 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-300 dark:border-sky-800 text-xs text-sky-900 dark:text-sky-200 shadow-xs">
            <div class="flex-1">
                <p class="font-bold">🔓 Mode Revisi Pasca Buka Kunci</p>
                <p class="mt-0.5">Setiap perubahan nilai akan dicatat otomatis ke <strong>Log Perubahan Nilai (Grade Audit)</strong>. Wajib isi alasan revisi sebelum menyimpan:</p>
            </div>
            <input
                type="text"
                wire:model="revisionReason"
                placeholder="Alasan revisi nilai (wajib)..."
                class="w-full sm:w-72 px-3 py-2 rounded-lg border border-sky-300 dark:border-sky-700 bg-white dark:bg-neutral-900 text-xs"
            >
        </div>
    @endif

    <!-- Banner Perubahan Belum Disimpan -->
    <div
        x-show="dirty"
        x-cloak
        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 shadow-xs"
    >
        <div class="flex items-center gap-2 font-semibold">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse shrink-0"></span>
            <span>Ada perubahan nilai pada tabel yang belum disimpan. Klik <strong>Simpan Nilai</strong> untuk menghitung ulang nilai rapor dan menyimpan ke database.</span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="discardChanges"
                @click="dirty = false"
                class="px-3 py-1.5 rounded-lg border border-amber-300 dark:border-amber-700 bg-white dark:bg-neutral-900 text-amber-800 dark:text-amber-300 font-semibold hover:bg-amber-100 cursor-pointer"
            >
                Batalkan Perubahan
            </button>
            <button
                type="button"
                wire:click="saveAll"
                wire:loading.attr="disabled"
                class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer shadow-xs"
            >
                Simpan Nilai Sekarang
            </button>
        </div>
    </div>

    <!-- Filter Buku Nilai -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="flex items-center justify-between text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">
                    <span>Mata Pelajaran</span>
                    @if ($isMapelLocked)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 dark:text-amber-400" title="Terkunci sesuai penugasan Guru Mapel">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Terkunci
                        </span>
                    @endif
                </label>
                <x-searchable-select
                    wire:model.live="mataPelajaranId"
                    :disabled="$isMapelLocked"
                    placeholder="Pilih Mapel"
                >
                    @foreach ($mapels as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Kelas</label>
                <x-searchable-select wire:model.live="kelasId" placeholder="Pilih Kelas">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Semester</label>
                <x-searchable-select wire:model.live="semester" placeholder="Pilih Semester">
                    <option value="1(Ganjil)">1 (Ganjil)</option>
                    <option value="2(Genap)">2 (Genap)</option>
                </x-searchable-select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Tahun Pelajaran</label>
                <x-searchable-select wire:model.live="tahunPelajaran" placeholder="Pilih Tahun">
                    @foreach ($tahunPelajaranOptions as $yearOption)
                        <option value="{{ $yearOption }}">{{ $yearOption }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
        </div>

        <!-- Bar Pengaturan KKTP & Tanda Tangan -->
        <div x-data="{ openKop: false }" class="pt-2 border-t border-neutral-100 dark:border-neutral-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-neutral-600 dark:text-neutral-400">Tampilan Kolom:</span>
                    @foreach (['1-4' => 'Sumatif 1–4 + Rapor', '5-8' => 'Sumatif 5–8 + Rapor', 'sas' => 'SAS & Rapor', 'all' => 'Semua Kolom (1–8)'] as $rk => $rl)
                        <button
                            type="button"
                            wire:click="$set('visibleRange', '{{ $rk }}')"
                            class="px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $visibleRange === $rk ? 'bg-accent-700 text-white' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:bg-neutral-200' }}"
                        >
                            {{ $rl }}
                        </button>
                    @endforeach
                </div>

                <button type="button" @click="openKop = !openKop" class="text-xs font-semibold text-accent-700 dark:text-accent-400 hover:underline cursor-pointer">
                    <span x-text="openKop ? 'Tutup Kop & TTD E-Bantu' : 'Atur KKTP & Tanda Tangan Cetak'"></span>
                </button>
            </div>

            <div x-show="openKop" style="display:none;" class="mt-3 pt-3 border-t border-dashed border-neutral-200 dark:border-neutral-700 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mb-1">KKTP</label>
                    <input type="text" wire:model="kktp" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Kepala Sekolah</label>
                    <input type="text" wire:model="kepalaSekolah" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Guru Mata Pelajaran</label>
                    <input type="text" wire:model="namaGuru" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Tempat &amp; Tanggal</label>
                    <input type="text" wire:model="tempatTanggal" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                </div>
                <div>
                    <button type="button" wire:click="saveMetadata" class="w-full px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-bold hover:bg-primary-700 transition cursor-pointer">
                        Simpan Kop
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Legend Rumus E-Bantu -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-xl bg-accent-50/70 dark:bg-accent-950/30 border border-accent-200 dark:border-accent-800 text-[11px] text-accent-900 dark:text-accent-200">
        <div>
            <strong>Rumus E-Bantu Aktif:</strong>
            NAS = <span class="font-mono">60% Tes (R/P atau Ttls) + 40% Tgs</span> •
            NR(AS) = <span class="font-mono">Rata-rata NAS</span> •
            NA(SAS) = <span class="font-mono">50% Non-Tes + 50% Tes</span> •
            N Rapor = <span class="font-mono">ROUND((NR(AS)×3 + NA(SAS)) / 4)</span>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-accent-600 inline-block"></span> Ditarik dari CBT</span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-neutral-400 inline-block"></span> Input Manual (PBT)</span>
        </div>
    </div>

    <!-- Tabel Spreadsheet E-Bantu -->
    @php
        $rows = $bookData['rows'];
        $summary = $bookData['summary'];
        $visibleSlots = match ($visibleRange) {
            '1-4' => [1, 2, 3, 4],
            '5-8' => [5, 6, 7, 8],
            'sas' => [],
            default => [1, 2, 3, 4, 5, 6, 7, 8],
        };
    @endphp

    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-neutral-100 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-neutral-50/60 dark:bg-neutral-900">
            <span class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">
                Menampilkan <strong>{{ count($rows) }}</strong> siswa
            </span>
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama / NIS siswa..."
                    class="px-3 py-1.5 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 w-full sm:w-64"
                />
                @if ($search !== '')
                    <button type="button" wire:click="$set('search', '')" class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Reset</button>
                @endif
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-[11px]">
                <thead class="bg-neutral-100 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 font-bold">
                    <!-- Row Header 1: Group Utama -->
                    <tr>
                        <th rowspan="3" class="px-2 py-2 border border-neutral-200 dark:border-neutral-700 text-center sticky left-0 z-20 bg-neutral-100 dark:bg-neutral-800 w-9">NO</th>
                        <th rowspan="3" class="px-3 py-2 border border-neutral-200 dark:border-neutral-700 text-left sticky left-9 z-20 bg-neutral-100 dark:bg-neutral-800 min-w-[200px]">NAMA SISWA</th>
                        @if (count($visibleSlots) > 0)
                            <th colspan="{{ count($visibleSlots) * 4 }}" class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center bg-primary-50/70 dark:bg-primary-950/40">
                                SUMATIF LINGKUP MATERI
                            </th>
                        @endif
                        <th rowspan="3" class="px-2 py-2 border border-neutral-200 dark:border-neutral-700 text-center bg-warning-50 dark:bg-warning-950/30 min-w-[58px]">NR<br>(AS)</th>
                        <th colspan="5" class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center bg-accent-50/70 dark:bg-accent-950/40">
                            NA SUMATIF AKHIR SEMESTER
                        </th>
                        <th rowspan="3" class="px-2 py-2 border border-neutral-200 dark:border-neutral-700 text-center bg-success-100 dark:bg-success-950/50 text-success-900 dark:text-success-200 min-w-[64px]">N<br>RAPOR</th>
                    </tr>

                    <!-- Row Header 2: Slot Sumatif & Subgrup SAS -->
                    <tr>
                        @foreach ($visibleSlots as $s)
                            <th colspan="4" class="px-2 py-1 border border-neutral-200 dark:border-neutral-700 text-center">
                                SUMATIF {{ $s }}
                            </th>
                        @endforeach
                        <th colspan="2" class="px-2 py-1 border border-neutral-200 dark:border-neutral-700 text-center">NON TES</th>
                        <th colspan="2" class="px-2 py-1 border border-neutral-200 dark:border-neutral-700 text-center">TES</th>
                        <th rowspan="2" class="px-2 py-1 border border-neutral-200 dark:border-neutral-700 text-center bg-accent-100/60 dark:bg-accent-950/40 min-w-[56px]">NA<br>(SAS)</th>
                    </tr>

                    <!-- Row Header 3: Kolom Input & Tombol Tarik CBT / Paste -->
                    <tr>
                        @foreach ($visibleSlots as $s)
                            <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[66px]">
                                <div>Ttls</div>
                                <div class="flex items-center justify-center gap-0.5 mt-0.5">
                                    <button type="button" wire:click="openPullModal('s{{ $s }}')" class="px-1 py-0.5 rounded bg-accent-600 text-white text-[9px] hover:bg-accent-700 cursor-pointer" title="Tarik nilai dari ujian CBT">CBT</button>
                                    <button type="button" wire:click="openPasteModal('s{{ $s }}.ttls')" class="px-1 py-0.5 rounded bg-neutral-200 dark:bg-neutral-700 text-neutral-700 dark:text-neutral-200 text-[9px] hover:bg-neutral-300 cursor-pointer" title="Tempel kolom dari Excel">Paste</button>
                                </div>
                            </th>
                            <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[54px]">R/P</th>
                            <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[54px]">
                                <div>Tgs</div>
                                <button type="button" wire:click="openPasteModal('s{{ $s }}.tgs')" class="mt-0.5 px-1 py-0.5 rounded bg-neutral-200 dark:bg-neutral-700 text-[9px] cursor-pointer">Paste</button>
                            </th>
                            <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center bg-neutral-200/70 dark:bg-neutral-700/60 min-w-[50px]">NAS{{ $s }}</th>
                        @endforeach

                        <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[58px]">
                            <div>Prkt</div>
                            <button type="button" wire:click="openPasteModal('sas_nontes_prkt')" class="mt-0.5 px-1 py-0.5 rounded bg-neutral-200 dark:bg-neutral-700 text-[9px] cursor-pointer">Paste</button>
                        </th>
                        <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[54px]">R/P</th>
                        <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[66px]">
                            <div>Ttls</div>
                            <div class="flex items-center justify-center gap-0.5 mt-0.5">
                                <button type="button" wire:click="openPullModal('sas_tes')" class="px-1 py-0.5 rounded bg-accent-600 text-white text-[9px] hover:bg-accent-700 cursor-pointer">CBT</button>
                                <button type="button" wire:click="openPasteModal('sas_tes_ttls')" class="px-1 py-0.5 rounded bg-neutral-200 dark:bg-neutral-700 text-[9px] cursor-pointer">Paste</button>
                            </div>
                        </th>
                        <th class="px-1 py-1 border border-neutral-200 dark:border-neutral-700 text-center min-w-[54px]">R/P</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $sid = $row['siswa_id'];
                            $calc = $row['calc'];
                        @endphp
                        <tr
                            wire:key="gb-row-{{ $sid }}"
                            x-data="cbtGradebookRow(@js($calc['slots']), {
                                nontes_prkt: @js($calc['sas_nontes_prkt']),
                                nontes_rp: @js($calc['sas_nontes_rp']),
                                tes_ttls: @js($calc['sas_tes_ttls']),
                                tes_rp: @js($calc['sas_tes_rp']),
                            })"
                            x-effect="syncFromWire($wire.entries?.[{{ $sid }}])"
                            class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40"
                        >
                            <td class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-800 text-center font-semibold sticky left-0 z-10 bg-white dark:bg-neutral-900">{{ $row['no'] }}</td>
                            <td class="px-3 py-1.5 border border-neutral-200 dark:border-neutral-800 sticky left-9 z-10 bg-white dark:bg-neutral-900">
                                <div class="font-semibold text-neutral-900 dark:text-white truncate max-w-[195px]">{{ $row['name'] }}</div>
                                <div class="text-[10px] text-neutral-400">{{ $row['nomor_induk'] }} @if($row['agama']) • {{ $row['agama'] }} @endif</div>
                            </td>

                            @foreach ($visibleSlots as $s)
                                @php $slot = $calc['slots'][$s]; @endphp
                                <td class="p-0.5 border border-neutral-200 dark:border-neutral-800 {{ $slot['source'] === 'cbt' ? 'bg-accent-50/60 dark:bg-accent-950/20' : '' }}">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        wire:model="entries.{{ $sid }}.sumatifs.{{ $s }}.ttls"
                                        @input="dirty = true; setSlot({{ $s }}, 'ttls', $event.target.value)"
                                        class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600"
                                    >
                                </td>
                                <td class="p-0.5 border border-neutral-200 dark:border-neutral-800">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        wire:model="entries.{{ $sid }}.sumatifs.{{ $s }}.rp"
                                        @input="dirty = true; setSlot({{ $s }}, 'rp', $event.target.value)"
                                        class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600"
                                    >
                                </td>
                                <td class="p-0.5 border border-neutral-200 dark:border-neutral-800">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        wire:model="entries.{{ $sid }}.sumatifs.{{ $s }}.tgs"
                                        @input="dirty = true; setSlot({{ $s }}, 'tgs', $event.target.value)"
                                        class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600"
                                    >
                                </td>
                                <td class="px-1.5 py-1 border border-neutral-200 dark:border-neutral-800 text-center font-bold bg-neutral-50 dark:bg-neutral-800/50 text-neutral-800 dark:text-neutral-200" x-text="fmt(nas({{ $s }}), 1)">
                                    {{ $slot['nas'] !== null ? number_format($slot['nas'], 1) : '' }}
                                </td>
                            @endforeach

                            <!-- NR (AS) -->
                            <td class="px-2 py-1 border border-neutral-200 dark:border-neutral-800 text-center font-bold bg-warning-50/50 dark:bg-warning-950/20" x-text="fmt(nrAs(), 2)">
                                {{ $calc['nr_as'] !== null ? number_format($calc['nr_as'], 2) : '' }}
                            </td>

                            <!-- SAS Non-Tes & Tes -->
                            <td class="p-0.5 border border-neutral-200 dark:border-neutral-800">
                                <input type="number" step="0.01" min="0" max="100" wire:model="entries.{{ $sid }}.sas_nontes_prkt" @input="dirty = true; setSas('nontes_prkt', $event.target.value)" class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600">
                            </td>
                            <td class="p-0.5 border border-neutral-200 dark:border-neutral-800">
                                <input type="number" step="0.01" min="0" max="100" wire:model="entries.{{ $sid }}.sas_nontes_rp" @input="dirty = true; setSas('nontes_rp', $event.target.value)" class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600">
                            </td>
                            <td class="p-0.5 border border-neutral-200 dark:border-neutral-800 {{ $calc['sas_tes_source'] === 'cbt' ? 'bg-accent-50/60 dark:bg-accent-950/20' : '' }}">
                                <input type="number" step="0.01" min="0" max="100" wire:model="entries.{{ $sid }}.sas_tes_ttls" @input="dirty = true; setSas('tes_ttls', $event.target.value)" class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600">
                            </td>
                            <td class="p-0.5 border border-neutral-200 dark:border-neutral-800">
                                <input type="number" step="0.01" min="0" max="100" wire:model="entries.{{ $sid }}.sas_tes_rp" @input="dirty = true; setSas('tes_rp', $event.target.value)" class="w-full px-1 py-1 text-center text-[11px] bg-transparent focus:bg-white dark:focus:bg-neutral-800 rounded focus:outline-none focus:ring-1 focus:ring-accent-600">
                            </td>

                            <!-- NA (SAS) -->
                            <td class="px-2 py-1 border border-neutral-200 dark:border-neutral-800 text-center font-bold bg-accent-50/50 dark:bg-accent-950/20" x-text="fmt(naSas(), 2)">
                                {{ $calc['na_sas'] !== null ? number_format($calc['na_sas'], 2) : '' }}
                            </td>

                            <!-- N RAPOR -->
                            <td class="px-2 py-1 border border-neutral-200 dark:border-neutral-800 text-center text-xs font-black bg-success-50 dark:bg-success-950/40 text-success-800 dark:text-success-300" x-text="nilaiRapor() ?? ''">
                                {{ $calc['nilai_rapor'] !== null ? $calc['nilai_rapor'] : '' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 8 + (count($visibleSlots) * 4) }}" class="px-4 py-10 text-center text-sm text-neutral-500">
                                Tidak ada siswa aktif ditemukan untuk filter kelas/agama ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if (count($rows) > 0 && ! empty($summary))
                    <tfoot class="bg-neutral-100 dark:bg-neutral-800 font-bold text-[10.5px] border-t-2 border-neutral-300 dark:border-neutral-700">
                        @foreach (['avg' => 'Rata-rata', 'max' => 'Tertinggi', 'min' => 'Terendah', 'daya_serap' => '% Daya Serap'] as $metricKey => $metricLabel)
                            <tr>
                                <td colspan="2" class="px-3 py-1.5 border border-neutral-200 dark:border-neutral-700 text-right sticky left-0 z-10 bg-neutral-100 dark:bg-neutral-800">
                                    {{ $metricLabel }}
                                </td>
                                @foreach ($visibleSlots as $s)
                                    <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center">
                                        {{ $summary["s{$s}_ttls"][$metricKey] !== null ? number_format($summary["s{$s}_ttls"][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                    </td>
                                    <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center text-neutral-400">-</td>
                                    <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center text-neutral-400">-</td>
                                    <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center">
                                        {{ $summary["s{$s}_nas"][$metricKey] !== null ? number_format($summary["s{$s}_nas"][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                    </td>
                                @endforeach
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center">
                                    {{ $summary['nr_as'][$metricKey] !== null ? number_format($summary['nr_as'][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                </td>
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center">
                                    {{ $summary['sas_nontes_prkt'][$metricKey] !== null ? number_format($summary['sas_nontes_prkt'][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                </td>
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center text-neutral-400">-</td>
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center">
                                    {{ $summary['sas_tes_ttls'][$metricKey] !== null ? number_format($summary['sas_tes_ttls'][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                </td>
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center text-neutral-400">-</td>
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center">
                                    {{ $summary['na_sas'][$metricKey] !== null ? number_format($summary['na_sas'][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                </td>
                                <td class="px-1 py-1.5 border border-neutral-200 dark:border-neutral-700 text-center bg-success-50 dark:bg-success-950/30">
                                    {{ $summary['nilai_rapor'][$metricKey] !== null ? number_format($summary['nilai_rapor'][$metricKey], 1) . ($metricKey === 'daya_serap' ? '%' : '') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- Modal 1: Tarik Nilai dari Ujian CBT -->
    @if ($isPullModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-950/60 p-4">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xl w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                        Tarik Nilai Ujian CBT ke {{ $pullSlot === 'sas_tes' ? 'SAS Tes Tulis' : 'Sumatif ' . str_replace('s', '', $pullSlot) . ' (Ttls)' }}
                    </h3>
                    <button type="button" wire:click="closePullModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Pilih Ujian CBT Sumber</label>
                        <x-searchable-select
                            wire:model="pullUjianId"
                            placeholder="-- Pilih Ujian CBT --"
                        >
                            <option value="">-- Pilih Ujian CBT --</option>
                            @foreach ($availableUjians as $uj)
                                <option value="{{ $uj->id }}">{{ $uj->judul }} ({{ $uj->mataPelajaran->nama ?? '-' }})</option>
                            @endforeach
                        </x-searchable-select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Jika Siswa Punya >1 Percobaan</label>
                        <select wire:model="pullStrategy" class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            <option value="highest">Ambil Skor Tertinggi</option>
                            <option value="latest">Ambil Percobaan Terakhir</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-neutral-700 dark:text-neutral-300 cursor-pointer">
                        <input type="checkbox" wire:model="pullOverwriteManual" class="rounded border-neutral-300 text-accent-600">
                        <span>Timpa nilai manual (PBT) yang sudah diisi di kolom ini jika siswa memiliki nilai CBT</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closePullModal" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" wire:click="executePullFromCbt" class="px-4 py-2 rounded-lg bg-accent-700 text-white text-xs font-semibold hover:bg-accent-800 cursor-pointer">Tarik Nilai Sekarang</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal 2: Paste Kolom Nilai PBT -->
    @if ($isPasteModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-950/60 p-4">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">Tempel Kolom Nilai ({{ $pasteField }})</h3>
                    <button type="button" wire:click="closePasteModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>
                <p class="text-xs text-neutral-500">Salin kolom nilai dari Excel/Spreadsheet (1 angka per baris, sesuai urutan abjad siswa di tabel), lalu tempel di bawah ini.</p>
                <textarea wire:model="pasteText" rows="8" placeholder="85&#10;90&#10;78&#10;..." class="w-full px-3 py-2 text-xs font-mono rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closePasteModal" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" wire:click="applyPasteColumn" class="px-4 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-primary-700 cursor-pointer">Terapkan Nilai</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal 3: Salin Nilai Siap Paste Template e-Rapor Kemendikdasmen -->
    @if ($isEraporModalOpen)
        @php
            $nilaiOnlyLines = collect($rows)->map(fn ($r) => $r['calc']['nilai_rapor'] !== null ? (string) $r['calc']['nilai_rapor'] : '')->implode("\n");
            $fullTsvLines = collect($rows)->map(fn ($r) => ($r['nomor_induk'] ?? '-') . "\t" . $r['name'] . "\t" . ($r['calc']['nilai_rapor'] ?? ''))->implode("\n");
        @endphp
        <div
            x-data="{
                mode: 'nilai_only',
                copied: false,
                copyText(txt) {
                    navigator.clipboard.writeText(txt).then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    });
                }
            }"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-950/60 p-4"
        >
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xl w-full max-w-xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">Siap Copy-Paste ke Template e-Rapor Kemendikdasmen</h3>
                    <button type="button" wire:click="closeEraporModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>

                <div class="flex gap-2">
                    <button type="button" @click="mode = 'nilai_only'" :class="mode === 'nilai_only' ? 'bg-accent-700 text-white' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300'" class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">
                        Kolom Nilai Rapor Saja (Untuk Paste di Kolom Nilai e-Rapor)
                    </button>
                    <button type="button" @click="mode = 'full_tsv'" :class="mode === 'full_tsv' ? 'bg-accent-700 text-white' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300'" class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">
                        NISN + Nama + Nilai Rapor
                    </button>
                </div>

                <textarea x-show="mode === 'nilai_only'" readonly rows="10" class="w-full px-3 py-2 text-xs font-mono rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800">{{ $nilaiOnlyLines }}</textarea>
                <textarea x-show="mode === 'full_tsv'" style="display:none;" readonly rows="10" class="w-full px-3 py-2 text-xs font-mono rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800">{{ $fullTsvLines }}</textarea>

                <div class="flex items-center justify-between">
                    <span x-show="copied" style="display:none;" class="text-xs font-bold text-success-600">Tersalin ke clipboard! Tinggal Ctrl+V di Excel / e-Rapor.</span>
                    <div class="flex gap-2 ml-auto">
                        <button type="button" wire:click="closeEraporModal" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Tutup</button>
                        <button
                            type="button"
                            @click="copyText(mode === 'nilai_only' ? @js($nilaiOnlyLines) : @js($fullTsvLines))"
                            class="px-4 py-2 rounded-lg bg-success text-white text-xs font-semibold hover:bg-success-700 cursor-pointer"
                        >
                            Salin ke Clipboard
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Modal Riwayat Revisi Nilai (Read-Only) -->
    @if ($isRevisionModalOpen && $gradebook)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-4xl max-h-[85vh] flex flex-col rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Riwayat Perubahan Nilai (Read-Only)</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">
                            {{ $gradebook->kelas?->nama ?? '-' }} &bull; {{ $gradebook->mataPelajaran?->nama ?? '-' }} &bull; {{ $gradebook->semester }} ({{ $gradebook->tahun_pelajaran }})
                        </p>
                    </div>
                    <button type="button" wire:click="closeRevisionModal" class="text-neutral-400 hover:text-neutral-700 dark:hover:text-white text-xl cursor-pointer">&times;</button>
                </div>

                <div class="flex-1 overflow-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-[11px] uppercase text-neutral-600 dark:text-neutral-300 sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 whitespace-nowrap">Waktu</th>
                                <th class="px-4 py-2.5">Aksi</th>
                                <th class="px-4 py-2.5">Siswa</th>
                                <th class="px-4 py-2.5">Kolom</th>
                                <th class="px-4 py-2.5 text-center">Perubahan</th>
                                <th class="px-4 py-2.5">Oleh</th>
                                <th class="px-4 py-2.5">Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($revisionLogs as $rlog)
                                @php
                                    $rBadge = match ($rlog->action) {
                                        'lock' => 'bg-rose-100 text-rose-800',
                                        'unlock' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-sky-100 text-sky-800',
                                    };
                                @endphp
                                <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-4 py-2.5 whitespace-nowrap text-[11px] text-neutral-500">{{ $rlog->created_at?->translatedFormat('d M Y, H:i') }}</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $rBadge }}">{{ $rlog->actionLabel() }}</span>
                                    </td>
                                    <td class="px-4 py-2.5">{{ $rlog->siswa?->name ?? '-' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-[11px]">{{ $rlog->fieldLabel() }}</td>
                                    <td class="px-4 py-2.5 text-center whitespace-nowrap tabular-nums">
                                        <span class="text-neutral-500">{{ $rlog->old_value ?? '-' }}</span>
                                        <span class="mx-1 text-neutral-400">&rarr;</span>
                                        <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $rlog->new_value ?? '-' }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">{{ $rlog->user?->name ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-[11px] text-neutral-600 dark:text-neutral-300">{{ $rlog->reason ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-neutral-500">Belum ada riwayat perubahan atau penguncian untuk buku nilai ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-3 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/30 flex justify-end shrink-0">
                    <button type="button" wire:click="closeRevisionModal" class="px-4 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Import Excel (Field-Level Protection) -->
    @if ($isImportModalOpen && $gradebook)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-start justify-between gap-3 shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900 dark:text-white">Import / Sync Excel Buku Nilai</h3>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                            Mencocokkan siswa otomatis berdasarkan <strong>NISN &rarr; NIS &rarr; No. Peserta</strong> (aman antar server). Sel kosong tidak menghapus nilai lama.
                        </p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-5 text-xs">
                    <!-- Download Template / Export -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
                        <div>
                            <p class="font-bold text-sky-900 dark:text-sky-200">1. Unduh Template / Export Data Saat Ini</p>
                            <p class="text-sky-800/80 dark:text-sky-300/80 mt-0.5">Format siap isi &amp; siap transfer antar server (Dinas Pendidikan &harr; Hosting Mandiri). Sudah terisi NISN, NIS, No. Peserta, dan nilai aktif.</p>
                        </div>
                        <a
                            href="{{ route(($exportRoutePrefix ?? 'guru.penilaian.buku-nilai').'.export-template', ['gradebook' => $gradebook->id]) }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold shrink-0 transition shadow-xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Download Template (.xlsx)</span>
                        </a>
                    </div>

                    <!-- Pilih Kolom yang Diimpor (Proteksi Ulangan Harian) -->
                    <div class="space-y-2.5">
                        <p class="font-bold text-neutral-800 dark:text-neutral-200">2. Pilih Kolom yang Diizinkan Masuk (Proteksi Field-Level)</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $importIncludeSasTes ? 'border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50' }}">
                                <input type="checkbox" wire:model.live="importIncludeSasTes" class="mt-0.5 rounded border-neutral-300 text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <span class="font-bold text-neutral-900 dark:text-white block">SAS Tes (Ttls &amp; R/P)</span>
                                    <span class="text-[11px] text-neutral-600 dark:text-neutral-400">Default aktif &mdash; nilai ujian SAS dari server Dinas.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $importIncludeSasNonTes ? 'border-amber-400 bg-amber-50/70 dark:bg-amber-950/30' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50' }}">
                                <input type="checkbox" wire:model.live="importIncludeSasNonTes" class="mt-0.5 rounded border-neutral-300 text-amber-600 focus:ring-amber-500">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-neutral-900 dark:text-white">SAS Non-Tes</span>
                                        @if (! $importIncludeSasNonTes)
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">Dilindungi</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-neutral-600 dark:text-neutral-400">Nilai praktik &amp; R/P guru. Tidak tersentuh jika tidak dicentang.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $importIncludeSumatif ? 'border-amber-400 bg-amber-50/70 dark:bg-amber-950/30' : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50' }}">
                                <input type="checkbox" wire:model.live="importIncludeSumatif" class="mt-0.5 rounded border-neutral-300 text-amber-600 focus:ring-amber-500">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-neutral-900 dark:text-white">Sumatif 1&ndash;8</span>
                                        @if (! $importIncludeSumatif)
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">Dilindungi</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-neutral-600 dark:text-neutral-400">Ulangan harian &amp; tugas guru. Aman jika tidak dicentang.</span>
                                </div>
                            </label>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 pt-1">
                            <span class="font-semibold text-neutral-600 dark:text-neutral-400">Saat kolom terpilih sudah ada nilainya:</span>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" wire:model.live="importConflictMode" value="fill_empty" class="text-emerald-600 focus:ring-emerald-500">
                                <span class="font-medium text-neutral-800 dark:text-neutral-200">Hanya isi yang kosong (Aman)</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" wire:model.live="importConflictMode" value="overwrite" class="text-amber-600 focus:ring-amber-500">
                                <span class="font-medium text-neutral-800 dark:text-neutral-200">Timpa nilai pada kolom yang dicentang</span>
                            </label>
                        </div>
                    </div>

                    <!-- Upload File -->
                    <div class="space-y-2">
                        <label class="block font-bold text-neutral-800 dark:text-neutral-200">3. Upload File Excel (.xlsx / .xls / .csv)</label>
                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".xlsx,.xls,.csv"
                            class="block w-full text-xs text-neutral-600 dark:text-neutral-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-neutral-900 file:text-white dark:file:bg-neutral-700 hover:file:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 rounded-xl bg-white dark:bg-neutral-800 cursor-pointer"
                        >
                        @error('importFile')
                            <p class="text-rose-600 font-semibold">{{ $message }}</p>
                        @enderror
                        <div wire:loading wire:target="importFile,generateImportPreview,importIncludeSasTes,importIncludeSasNonTes,importIncludeSumatif,importConflictMode" class="text-sky-600 font-semibold">
                            Memproses file &amp; menyiapkan preview...
                        </div>
                    </div>

                    <!-- Preview Hasil Matching -->
                    @if ($importPreview)
                        <div class="space-y-3 pt-2 border-t border-neutral-200 dark:border-neutral-800">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <div class="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700">
                                    <p class="text-[11px] text-neutral-500">Total Baris</p>
                                    <p class="text-lg font-bold text-neutral-900 dark:text-white">{{ $importPreview['total_rows'] }}</p>
                                </div>
                                <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
                                    <p class="text-[11px] text-sky-700 dark:text-sky-300">Siswa Cocok</p>
                                    <p class="text-lg font-bold text-sky-700 dark:text-sky-300">{{ $importPreview['matched_count'] }}</p>
                                </div>
                                <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                                    <p class="text-[11px] text-emerald-700 dark:text-emerald-300">Akan Diupdate</p>
                                    <p class="text-lg font-bold text-emerald-700 dark:text-emerald-300">{{ $importPreview['will_update_count'] }}</p>
                                </div>
                                <div class="p-3 rounded-xl {{ $importPreview['unmatched_count'] > 0 ? 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800' : 'bg-neutral-50 dark:bg-neutral-800 border-neutral-200 dark:border-neutral-700' }} border">
                                    <p class="text-[11px] {{ $importPreview['unmatched_count'] > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-neutral-500' }}">Tidak Cocok</p>
                                    <p class="text-lg font-bold {{ $importPreview['unmatched_count'] > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-neutral-900 dark:text-white' }}">{{ $importPreview['unmatched_count'] }}</p>
                                </div>
                            </div>

                            @foreach ($importPreview['warnings'] as $warning)
                                <div class="px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 font-medium">
                                    {{ $warning }}
                                </div>
                            @endforeach

                            @if (! empty($importPreview['unmatched_samples']))
                                <div class="p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800">
                                    <p class="font-bold text-rose-800 dark:text-rose-300 mb-1">Sampel Baris Tidak Cocok (dilewati otomatis):</p>
                                    <ul class="list-disc list-inside text-[11px] text-rose-700 dark:text-rose-300 space-y-0.5">
                                        @foreach ($importPreview['unmatched_samples'] as $u)
                                            <li>Baris {{ $u['row'] }}: <strong>{{ $u['identifier'] }}</strong> &mdash; {{ $u['nama'] }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (! empty($importPreview['preview_rows']))
                                <div class="rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-x-auto max-h-64 overflow-y-auto">
                                    <table class="w-full text-left border-collapse text-[11px]">
                                        <thead class="bg-neutral-100 dark:bg-neutral-800 sticky top-0 text-neutral-600 dark:text-neutral-300">
                                            <tr>
                                                <th class="px-3 py-2 font-semibold">Baris</th>
                                                <th class="px-3 py-2 font-semibold">Siswa</th>
                                                <th class="px-3 py-2 font-semibold">Cocok Via</th>
                                                <th class="px-3 py-2 font-semibold">Perubahan (Lama &rarr; Baru)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                            @foreach ($importPreview['preview_rows'] as $pr)
                                                <tr class="{{ $pr['will_update'] ? 'bg-emerald-50/30 dark:bg-emerald-950/10' : 'opacity-65' }}">
                                                    <td class="px-3 py-2 whitespace-nowrap">{{ $pr['row'] }}</td>
                                                    <td class="px-3 py-2 font-semibold text-neutral-900 dark:text-white">{{ $pr['name'] }}</td>
                                                    <td class="px-3 py-2 whitespace-nowrap">
                                                        <span class="px-1.5 py-0.5 rounded bg-sky-100 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 font-semibold">{{ $pr['matched_by'] }}</span>
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        @if (! empty($pr['changes']))
                                                            <div class="flex flex-wrap gap-1.5">
                                                                @foreach ($pr['changes'] as $ch)
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700">
                                                                        <span class="font-semibold text-neutral-700 dark:text-neutral-300">{{ $ch['label'] }}:</span>
                                                                        <span class="text-neutral-400">{{ $ch['old'] ?? '-' }}</span>
                                                                        <span class="text-neutral-400">&rarr;</span>
                                                                        <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $ch['new'] }}</span>
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <span class="text-neutral-400">Tidak ada perubahan (dilewati)</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/30 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" wire:click="closeImportModal" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer">
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="applyImportExcel"
                        wire:loading.attr="disabled"
                        wire:target="applyImportExcel"
                        @disabled(! $importPreview || ($importPreview['will_update_count'] ?? 0) === 0)
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span wire:loading.remove wire:target="applyImportExcel">Terapkan Import ({{ $importPreview['will_update_count'] ?? 0 }} Siswa)</span>
                        <span wire:loading wire:target="applyImportExcel">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    window.cbtGradebookRow = window.cbtGradebookRow || function (initialSlots, initialSas) {
        const parseScore = (val) => {
            if (val === null || val === undefined || val === '') return null;
            const n = Number(val);
            if (!Number.isFinite(n)) return null;
            return Math.min(100, Math.max(0, Math.round(n * 100) / 100));
        };

        const round2 = (n) => Math.round(n * 100) / 100;

        return {
            slots: initialSlots || {},
            sas: initialSas || {},

            setSlot(s, field, val) {
                if (!this.slots[s]) this.slots[s] = {};
                this.slots[s][field] = parseScore(val);
            },

            setSas(field, val) {
                this.sas[field] = parseScore(val);
            },

            syncFromWire(entry) {
                if (!entry) return;
                if (entry.sumatifs) {
                    for (let i = 1; i <= 8; i++) {
                        const raw = entry.sumatifs[i] || entry.sumatifs[String(i)];
                        if (raw) {
                            this.slots[i] = {
                                ...(this.slots[i] || {}),
                                ttls: parseScore(raw.ttls),
                                rp: parseScore(raw.rp),
                                tgs: parseScore(raw.tgs),
                            };
                        }
                    }
                }
                this.sas = {
                    nontes_prkt: parseScore(entry.sas_nontes_prkt),
                    nontes_rp: parseScore(entry.sas_nontes_rp),
                    tes_ttls: parseScore(entry.sas_tes_ttls),
                    tes_rp: parseScore(entry.sas_tes_rp),
                };
            },

            nas(s) {
                const slot = this.slots[s] || {};
                const ttls = parseScore(slot.ttls);
                const rp = parseScore(slot.rp);
                const tgs = parseScore(slot.tgs);
                const effTes = rp !== null ? rp : ttls;
                if (effTes !== null && tgs !== null) return round2((effTes * 6 + tgs * 4) / 10);
                if (effTes !== null) return round2(effTes);
                if (tgs !== null) return round2(tgs);
                return null;
            },

            nrAs() {
                const vals = [];
                for (let i = 1; i <= 8; i++) {
                    const v = this.nas(i);
                    if (v !== null) vals.push(v);
                }
                if (vals.length === 0) return null;
                return round2(vals.reduce((a, b) => a + b, 0) / vals.length);
            },

            naSas() {
                const nonTesEff = parseScore(this.sas.nontes_rp) ?? parseScore(this.sas.nontes_prkt);
                const tesEff = parseScore(this.sas.tes_rp) ?? parseScore(this.sas.tes_ttls);
                if (nonTesEff !== null && tesEff !== null) return round2((nonTesEff + tesEff) / 2);
                if (nonTesEff !== null) return round2(nonTesEff);
                if (tesEff !== null) return round2(tesEff);
                return null;
            },

            nilaiRapor() {
                const nr = this.nrAs();
                const ns = this.naSas();
                if (nr === null || ns === null) return null;
                return Math.round((nr * 3 + ns) / 4);
            },

            fmt(val, decimals) {
                if (val === null || val === undefined) return '';
                return Number(val).toFixed(decimals);
            },
        };
    };
</script>
