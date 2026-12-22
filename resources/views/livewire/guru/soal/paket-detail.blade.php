<div x-data x-init="if (window.renderKatex) window.renderKatex();" x-effect="setTimeout(() => { if (window.renderKatex) window.renderKatex(); }, 100)">
    <!-- Breadcrumb & Header Paket -->
    <div class="mb-6">
        <nav class="flex items-center text-xs text-neutral-500 mb-2 space-x-2">
            <a href="{{ route('guru.soal.index') }}" class="hover:text-primary transition flex items-center space-x-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H7.414l5.293-5.293a1 1 0 00-1.414-1.414l-7 7a1 1 0 000 1.414l7 7a1 1 0 001.414-1.414L7.414 13H19a1 1 0 000-2z"/>
                </svg>
                <span>Daftar Paket Bank Soal</span>
            </a>
            <span>/</span>
            <span class="text-neutral-800 font-medium truncate max-w-xs sm:max-w-md">{{ $paket->nama }}</span>
        </nav>

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-5 sm:p-6 shadow-xs">
            <div>
                <div class="flex items-center space-x-2.5">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-100 text-primary-800 border border-primary-200">
                        {{ $paket->mataPelajaran->nama ?? 'Umum' }} ({{ $paket->mataPelajaran->kode ?? '-' }})
                    </span>
                    <h1 class="text-xl font-bold text-neutral-900">{{ $paket->nama }}</h1>
                </div>
                @if ($paket->deskripsi)
                    <p class="text-sm text-neutral-600 mt-1.5">{{ $paket->deskripsi }}</p>
                @endif
            </div>

            <!-- Tombol Aksi Paket -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('guru.soal.export', ['kategori_id' => $paket->id]) }}"
                    class="inline-flex items-center space-x-1.5 px-3 py-2 bg-white border border-neutral-300 hover:bg-neutral-50 text-neutral-700 rounded-md text-xs font-medium transition shadow-xs"
                    title="Export soal di paket ini ke Excel"
                >
                    <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Excel</span>
                </a>

                @if ($canManagePaket)
                    <button
                        type="button"
                        wire:click="openImportModal"
                        class="inline-flex items-center space-x-1.5 px-3 py-2 bg-white border border-neutral-300 hover:bg-neutral-50 text-neutral-700 rounded-md text-xs font-medium transition cursor-pointer shadow-xs"
                    >
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Import Excel</span>
                    </button>

                    <button
                        type="button"
                        wire:click="openWordDocxModal"
                        class="inline-flex items-center space-x-1.5 px-3 py-2 bg-blue-50 border border-blue-300 hover:bg-blue-100 text-blue-800 rounded-md text-xs font-medium transition cursor-pointer shadow-xs"
                    >
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Import Word (.docx)</span>
                    </button>

                    <button
                        type="button"
                        wire:click="openWordPasteModal"
                        class="inline-flex items-center space-x-1.5 px-3 py-2 bg-emerald-50 border border-emerald-300 hover:bg-emerald-100 text-emerald-800 rounded-md text-xs font-medium transition cursor-pointer shadow-xs"
                    >
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>Copas dari Word</span>
                    </button>

                    <a
                        href="{{ route('guru.soal.create', ['kategori_id' => $paket->id]) }}"
                        class="inline-flex items-center space-x-1.5 px-3.5 py-2 bg-primary hover:bg-primary-700 text-white rounded-md text-xs font-medium transition shadow-xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>+ Tambah Soal ke Paket</span>
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-md text-xs font-bold bg-neutral-100 text-neutral-600 border border-neutral-200">
                        Mode Hanya Lihat (Bank Soal Bersama)
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Statistik Rincian Soal di Paket Ini -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3 mb-6">
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-neutral-50 dark:from-neutral-900 dark:to-neutral-800/60 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-neutral-400 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">Total Soal</span>
            <p class="text-xl font-black text-neutral-900 dark:text-white mt-0.5 tabular-nums">{{ $stats['total'] }}</p>
        </div>
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-primary-50/50 dark:from-neutral-900 dark:to-primary-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-primary-500 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">Pilihan Ganda</span>
            <p class="text-xl font-black text-neutral-900 dark:text-white mt-0.5 tabular-nums">{{ $stats['pg'] }}</p>
        </div>
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-accent-50/50 dark:from-neutral-900 dark:to-accent-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-accent-500 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">PG Kompleks</span>
            <p class="text-xl font-black text-neutral-900 dark:text-white mt-0.5 tabular-nums">{{ $stats['pg_kompleks'] }}</p>
        </div>
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-warning-50/50 dark:from-neutral-900 dark:to-warning-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-warning-500 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">Benar / Salah</span>
            <p class="text-xl font-black text-neutral-900 dark:text-white mt-0.5 tabular-nums">{{ $stats['benar_salah'] }}</p>
        </div>
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-success-50/50 dark:from-neutral-900 dark:to-success-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-success-500 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">Isian Singkat</span>
            <p class="text-xl font-black text-neutral-900 dark:text-white mt-0.5 tabular-nums">{{ $stats['isian'] }}</p>
        </div>
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-purple-50/50 dark:from-neutral-900 dark:to-purple-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-purple-500 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">Essay</span>
            <p class="text-xl font-black text-neutral-900 dark:text-white mt-0.5 tabular-nums">{{ $stats['essay'] }}</p>
        </div>
        <div class="cbt-card-lift relative overflow-hidden bg-gradient-to-br from-white to-primary-50/60 dark:from-neutral-900 dark:to-primary-950/25 border border-primary-200/80 dark:border-primary-800/60 rounded-2xl p-3.5 text-center shadow-xs">
            <div class="h-0.5 w-8 mx-auto rounded-full bg-primary-600 mb-2"></div>
            <span class="text-[11px] text-neutral-500 font-semibold block">Total Poin</span>
            <p class="text-xl font-black text-primary mt-0.5 tabular-nums">{{ number_format($stats['total_poin'], 1) }}</p>
        </div>
    </div>

    <!-- Filter & Pencarian Butir Soal -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-5 shadow-xs flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari teks pertanyaan dalam paket ini..."
                class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary text-neutral-900 placeholder-neutral-400"
            />
        </div>
        <div class="w-full sm:w-56">
            <x-searchable-select
                wire:model.live="filterTipe"
                placeholder="Semua Tipe Soal"
            >
                <option value="">Semua Tipe Soal</option>
                @foreach (\App\Models\Soal::typeLabels() as $typeKey => $typeLabel)
                    <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                @endforeach
            </x-searchable-select>
        </div>
    </div>

    <!-- Daftar Butir Soal -->
    <div class="space-y-4">
        @forelse ($soals as $index => $s)
            <div class="cbt-card-lift bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-5 shadow-xs hover:border-neutral-300 dark:hover:border-neutral-700">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start space-x-3.5 flex-1">
                        <span class="flex items-center justify-center w-7 h-7 rounded-md bg-neutral-100 text-neutral-700 font-bold text-xs shrink-0 mt-0.5">
                            {{ $soals->firstItem() + $index }}
                        </span>
                        <div class="flex-1 space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                @php
                                    $tipeBadge = match($s->tipe) {
                                        'pilihan_ganda' => ['label' => 'Pilihan Ganda', 'bg' => 'bg-neutral-100', 'text' => 'text-neutral-800'],
                                        'pilihan_ganda_kompleks' => ['label' => 'PG Kompleks (MCMA)', 'bg' => 'bg-accent-100', 'text' => 'text-accent-800'],
                                        'benar_salah' => ['label' => 'Benar / Salah', 'bg' => 'bg-warning-100', 'text' => 'text-warning-800'],
                                        'matrik_benar_salah' => ['label' => 'Matrik Benar / Salah', 'bg' => 'bg-sky-100', 'text' => 'text-sky-800'],
                                        'isian_singkat' => ['label' => 'Isian Singkat', 'bg' => 'bg-success-100', 'text' => 'text-success-800'],
                                        'isian_angka' => ['label' => 'Isian Angka Toleransi', 'bg' => 'bg-teal-100', 'text' => 'text-teal-800'],
                                        'penjodohan' => ['label' => 'Penjodohkan', 'bg' => 'bg-indigo-100', 'text' => 'text-indigo-800'],
                                        'penjodohan_banyak' => ['label' => 'Penjodohan Banyak', 'bg' => 'bg-indigo-100', 'text' => 'text-indigo-800'],
                                        'mengurutkan' => ['label' => 'Mengurutkan', 'bg' => 'bg-amber-100', 'text' => 'text-amber-800'],
                                        'pg_kategori' => ['label' => 'PG Kategori', 'bg' => 'bg-violet-100', 'text' => 'text-violet-800'],
                                        'klasifikasi' => ['label' => 'Klasifikasi Drag & Drop', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-800'],
                                        'essay' => ['label' => 'Paragraf / Essay', 'bg' => 'bg-purple-100', 'text' => 'text-purple-800'],
                                        default => ['label' => \App\Models\Soal::typeLabel($s->tipe), 'bg' => 'bg-neutral-100', 'text' => 'text-neutral-800']
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $tipeBadge['bg'] }} {{ $tipeBadge['text'] }}">
                                    {{ $tipeBadge['label'] }}
                                </span>
                                @if ($s->wacana)
                                    <span class="px-2 py-0.5 rounded text-xs font-bold bg-sky-100 text-sky-800 border border-sky-200">
                                        Wacana: {{ \Illuminate\Support\Str::limit($s->wacana->judul, 28) }}
                                    </span>
                                @endif
                                @if ($s->isDynamic())
                                    <span class="px-2 py-0.5 rounded text-xs font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                        Dinamis ({{ count($s->param_config['variables'] ?? []) }} Var)
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded text-xs font-medium bg-neutral-50 text-neutral-600 border border-neutral-200">
                                    Bobot: <strong class="text-neutral-900 font-semibold">{{ $s->poin }} poin</strong>
                                </span>
                            </div>

                            <!-- Pertanyaan LaTeX -->
                            <div class="text-neutral-800 text-sm leading-relaxed katex-render break-words">
                                {!! nl2br(e($s->pertanyaan)) !!}
                            </div>

                            @if ($s->media_path)
                                <div class="mt-2">
                                    <img
                                        src="{{ asset('storage/' . $s->media_path) }}"
                                        alt="Lampiran Soal"
                                        class="max-h-48 rounded border border-neutral-200 object-contain"
                                    />
                                </div>
                            @endif

                            <!-- Preview Opsi / Kunci Singkat -->
                            @if (in_array($s->tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah']) && $s->opsis->isNotEmpty())
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2 border-t border-neutral-100">
                                    @foreach ($s->opsis as $op)
                                        <div class="flex items-center space-x-2 text-xs p-1.5 rounded {{ $op->is_benar ? 'bg-success-50 text-success-900 font-medium border border-success-200' : 'text-neutral-600' }}">
                                            <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 {{ $op->is_benar ? 'bg-success text-white font-bold' : 'bg-neutral-200 text-neutral-700' }}">
                                                {{ $op->label }}
                                            </span>
                                            <div class="flex-1 min-w-0">
                                                @if (!empty($op->teks))
                                                    <span class="katex-render truncate block">{!! e($op->teks) !!}</span>
                                                @endif
                                                @if (!empty($op->media_path))
                                                    <img src="{{ Storage::url($op->media_path) }}" class="h-8 w-auto rounded border border-neutral-200 bg-white p-0.5 mt-0.5" alt="Gambar Opsi">
                                                @endif
                                            </div>
                                            @if ($op->is_benar)
                                                <svg class="w-3.5 h-3.5 text-success ml-auto shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($s->tipe === 'penjodohan' && $s->opsis->isNotEmpty())
                                <div class="space-y-1.5 pt-2 border-t border-neutral-100">
                                    @foreach ($s->opsis as $op)
                                        @if ($op->is_benar)
                                            <div class="flex items-center gap-2 text-xs p-1.5 rounded bg-indigo-50/60 text-neutral-800 border border-indigo-200/70">
                                                <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white font-bold shrink-0">{{ $op->label }}</span>
                                                <span class="katex-render flex-1 min-w-0 truncate">{{ $op->teks }}</span>
                                                <span class="font-bold text-indigo-500 shrink-0">&harr;</span>
                                                <span class="katex-render flex-1 min-w-0 font-semibold text-emerald-800 truncate">{{ $op->pair_teks }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @elseif ($s->tipe === 'isian_singkat')
                                <div class="text-xs text-neutral-600 bg-neutral-50 p-2 rounded border border-neutral-200">
                                    Kunci Jawaban: <span class="font-semibold text-neutral-900">{{ $s->kunci_jawaban_singkat ?? '-' }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Tombol Edit & Hapus -->
                    @if ($canUpdateSoal || $canDeleteSoal)
                        <div class="flex items-center space-x-1 shrink-0">
                            @if ($canUpdateSoal)
                                <a
                                    href="{{ route('guru.soal.edit', $s->id) }}"
                                    class="p-1.5 text-neutral-500 hover:text-primary hover:bg-neutral-100 rounded transition"
                                    title="Edit Butir Soal"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($canDeleteSoal)
                                <button
                                    type="button"
                                    wire:click="deleteSoal({{ $s->id }})"
                                    wire:confirm="Yakin ingin menghapus butir soal ini dari paket?"
                                    class="p-1.5 text-neutral-500 hover:text-danger hover:bg-red-50 rounded transition cursor-pointer"
                                    title="Hapus Soal"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white border border-neutral-200 rounded-lg p-12 text-center">
                <div class="w-12 h-12 bg-neutral-100 rounded-full flex items-center justify-center mx-auto mb-3 text-neutral-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-neutral-800">Paket Bank Soal Masih Kosong</h3>
                <p class="text-xs text-neutral-500 mt-1 max-w-sm mx-auto">
                    @if ($canManagePaket)
                        Belum ada butir soal di paket '{{ $paket->nama }}'. Tambahkan soal baru atau gunakan fitur import Excel.
                    @else
                        Belum ada butir soal yang diupload oleh koordinator pada paket '{{ $paket->nama }}'.
                    @endif
                </p>
                @if ($canManagePaket)
                    <div class="mt-4 flex items-center justify-center space-x-3">
                        <a
                            href="{{ route('guru.soal.create', ['kategori_id' => $paket->id]) }}"
                            class="px-4 py-2 bg-primary hover:bg-primary-700 text-white rounded-md text-xs font-medium transition"
                        >
                            + Tambah Soal Pertama
                        </a>
                        <button
                            type="button"
                            wire:click="openWordDocxModal"
                            class="px-4 py-2 bg-blue-50 border border-blue-300 hover:bg-blue-100 text-blue-800 rounded-md text-xs font-medium transition cursor-pointer"
                        >
                            Import Word (.docx)
                        </button>
                        <button
                            type="button"
                            wire:click="openWordPasteModal"
                            class="px-4 py-2 bg-emerald-50 border border-emerald-300 hover:bg-emerald-100 text-emerald-800 rounded-md text-xs font-medium transition cursor-pointer"
                        >
                            Copas dari Word
                        </button>
                        <button
                            type="button"
                            wire:click="openImportModal"
                            class="px-4 py-2 bg-white border border-neutral-300 hover:bg-neutral-50 text-neutral-700 rounded-md text-xs font-medium transition cursor-pointer"
                        >
                            Import Excel
                        </button>
                    </div>
                @endif
            </div>
        @endforelse
    </div>

    <!-- Paginasi -->
    <div class="mt-6">
        {{ $soals->links() }}
    </div>

    <!-- Modal Import Soal ke Paket Ini -->
    @if ($isImportModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-900/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-lg w-full p-6" @click.away="$wire.closeImportModal()">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-lg font-bold text-neutral-900">Import Soal ke Paket Ini</h3>
                    <button wire:click="closeImportModal" class="text-neutral-400 hover:text-neutral-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <p class="text-xs text-neutral-600">
                        Soal yang diimpor akan langsung dimasukkan ke dalam paket <strong>{{ $paket->nama }}</strong> ({{ $paket->mataPelajaran->nama ?? 'Umum' }}).
                    </p>

                    <div class="p-3 bg-neutral-50 rounded border border-neutral-200 flex items-center justify-between">
                        <span class="text-xs text-neutral-600">Gunakan format file template resmi:</span>
                        <a
                            href="{{ route('guru.soal.template') }}"
                            class="text-xs text-primary font-semibold hover:underline flex items-center space-x-1"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Unduh Template</span>
                        </a>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Unggah Berkas (.xlsx, .csv)</label>
                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".xlsx,.xls,.csv"
                            class="w-full text-xs text-neutral-700 border border-neutral-300 rounded p-2 focus:outline-none focus:border-primary"
                        />
                        @error('importFile')
                            <p class="text-xs text-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    @if (!empty($importErrors))
                        <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-xs text-danger space-y-2 max-h-48 overflow-y-auto">
                            <p class="font-bold text-danger-800">Daftar Kesalahan Baris ({{ count($importErrors) }} baris gagal):</p>
                            @foreach ($importErrors as $err)
                                @if (is_array($err))
                                    <div class="p-2 bg-white rounded border border-red-100 text-neutral-800">
                                        <div class="font-semibold text-danger-700">Baris {{ $err['row'] ?? '-' }}: {{ $err['preview'] ?? '' }}</div>
                                        @if (!empty($err['errors']) && is_array($err['errors']))
                                            <ul class="list-disc list-inside mt-0.5 text-neutral-600 space-y-0.5">
                                                @foreach ($err['errors'] as $msg)
                                                    <li>{{ $msg }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @else
                                    <p>• {{ $err }}</p>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex items-center justify-end space-x-3 pt-3 border-t border-neutral-200">
                    <button
                        type="button"
                        wire:click="closeImportModal"
                        class="px-4 py-2 border border-neutral-300 rounded text-xs font-medium text-neutral-700 hover:bg-neutral-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="processImport"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 bg-primary hover:bg-primary-700 text-white rounded text-xs font-medium transition flex items-center space-x-1.5"
                    >
                        <span wire:loading.remove wire:target="processImport">Mulai Import</span>
                        <span wire:loading wire:target="processImport">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.guru.soal.partials._word-docx-modal')
    @include('livewire.guru.soal.partials._word-paste-modal')
</div>
