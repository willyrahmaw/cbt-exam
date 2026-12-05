<div x-data x-init="if (window.renderKatex) window.renderKatex();" x-effect="setTimeout(() => { if (window.renderKatex) window.renderKatex(); }, 100)">
    <!-- Header Halaman & Aksi Global -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Bank Soal Guru</h1>
            <p class="text-sm text-neutral-500 mt-1">Kelola perbendaharaan paket soal (UTS, UAS, Ulangan Harian) dan butir soal mandiri dengan formula KaTeX.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a
                href="{{ route('guru.soal.export', ['mapel_id' => $filterMapelId]) }}"
                class="inline-flex items-center space-x-2 px-3 py-2 bg-white border border-neutral-300 hover:bg-neutral-50 text-neutral-700 rounded-md text-sm font-medium transition shadow-xs"
                title="Export Semua Soal ke Excel"
            >
                <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>
            <button
                type="button"
                wire:click="openImportModal"
                class="inline-flex items-center space-x-2 px-3 py-2 bg-white border border-neutral-300 hover:bg-neutral-50 text-neutral-700 rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
            >
                <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Import Excel</span>
            </button>
            <button
                type="button"
                wire:click="openWordDocxModal"
                class="inline-flex items-center space-x-1.5 px-3 py-2 bg-blue-50 border border-blue-300 hover:bg-blue-100 text-blue-800 rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
                title="Import Dokumen Microsoft Word (.docx)"
            >
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Import Word (.docx)</span>
            </button>
            <button
                type="button"
                wire:click="openWordPasteModal"
                class="inline-flex items-center space-x-1.5 px-3 py-2 bg-emerald-50 border border-emerald-300 hover:bg-emerald-100 text-emerald-800 rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
                title="Copy-Paste Teks Soal Langsung dari Word"
            >
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span>Copas dari Word</span>
            </button>
            <button
                type="button"
                wire:click="openCreatePaketModal"
                class="inline-flex items-center space-x-2 px-4 py-2 bg-primary hover:bg-primary-700 text-white rounded-md text-sm font-medium transition shadow-xs cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>+ Buat Paket Bank Soal</span>
            </button>
        </div>
    </div>

    <!-- Tab Navigasi: Paket Bank Soal vs Semua Butir Soal -->
    <div class="flex items-center space-x-2 border-b border-neutral-200 mb-6">
        <button
            type="button"
            wire:click="setTab('paket')"
            class="px-4 py-2.5 text-sm font-semibold border-b-2 transition flex items-center space-x-2 cursor-pointer {{ $activeTab === 'paket' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 hover:text-neutral-700' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
            </svg>
            <span>Paket Bank Soal (UTS, UAS, Harian)</span>
            <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'paket' ? 'bg-primary-100 text-primary-800' : 'bg-neutral-100 text-neutral-600' }}">
                {{ $pakets->total() }}
            </span>
        </button>

        <button
            type="button"
            wire:click="setTab('semua_soal')"
            class="px-4 py-2.5 text-sm font-semibold border-b-2 transition flex items-center space-x-2 cursor-pointer {{ $activeTab === 'semua_soal' ? 'border-primary text-primary' : 'border-transparent text-neutral-500 hover:text-neutral-700' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Semua Butir Soal (Daftar Global)</span>
            <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'semua_soal' ? 'bg-primary-100 text-primary-800' : 'bg-neutral-100 text-neutral-600' }}">
                {{ $soals->total() }}
            </span>
        </button>
    </div>

    @if ($activeTab === 'paket')
        <!-- TAB 1: DAFTAR PAKET BANK SOAL (UTS, UAS, HARIAN) -->
        <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3">
            <div class="flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama paket bank soal (misal: UTS, UAS, Ulangan Harian)..."
                    class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary text-neutral-900 placeholder-neutral-400"
                />
            </div>
            <div class="w-full md:w-56">
                <x-searchable-select
                    wire:model.live="filterMapelId"
                    placeholder="Semua Mata Pelajaran"
                >
                    <option value="">Semua Mata Pelajaran</option>
                    @foreach ($mapels as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                    @endforeach
                </x-searchable-select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($pakets as $p)
                <div class="cbt-card-lift group relative bg-gradient-to-br from-white via-white to-primary-50/40 dark:from-neutral-900 dark:via-neutral-900 dark:to-primary-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl shadow-xs hover:border-primary-300/80 dark:hover:border-primary-700 flex flex-col justify-between overflow-hidden">
                    <!-- Garis Aksen Atas & Ghost Element -->
                    <div class="h-1 w-full bg-gradient-to-r from-primary-500 via-accent-500 to-teal-500 opacity-85"></div>
                    <div class="pointer-events-none absolute bottom-10 -right-3 w-24 h-24 text-primary-500 dark:text-primary-400 opacity-[0.055] dark:opacity-[0.09] -rotate-12 group-hover:rotate-0 group-hover:scale-110 transition-all duration-300">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                        </svg>
                    </div>

                    <div class="relative p-5">
                        <div class="flex items-center justify-between mb-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-100 text-primary-800 border border-primary-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary-600"></span>
                                {{ $p->mataPelajaran->nama ?? 'Umum' }}
                            </span>
                            <div class="flex items-center space-x-1">
                                <button
                                    type="button"
                                    wire:click="openEditPaketModal({{ $p->id }})"
                                    class="p-1.5 text-neutral-400 hover:text-primary hover:bg-primary-50 rounded-lg transition cursor-pointer"
                                    title="Edit Paket"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    wire:click="deletePaket({{ $p->id }})"
                                    wire:confirm="PERINGATAN: Menghapus paket ini akan menghapus semua butir soal di dalamnya! Apakah Anda yakin?"
                                    class="p-1.5 text-neutral-400 hover:text-danger hover:bg-danger-50 rounded-lg transition cursor-pointer"
                                    title="Hapus Paket"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <h3 class="text-base font-bold text-neutral-900 dark:text-white mb-1 leading-snug">
                            {{ $p->nama }}
                        </h3>

                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mb-4 line-clamp-2">
                            {{ $p->deskripsi ?? 'Tidak ada deskripsi paket.' }}
                        </p>

                        <!-- Rincian Tipe Soal -->
                        <div class="bg-white/80 dark:bg-neutral-800/70 backdrop-blur-xs rounded-xl p-3 border border-neutral-200/70 dark:border-neutral-700/70 grid grid-cols-3 gap-2 text-center text-xs">
                            <div>
                                <span class="text-neutral-400 block text-[10px] font-semibold">PG</span>
                                <strong class="text-neutral-800 dark:text-white font-bold tabular-nums">{{ $p->pg_count }}</strong>
                            </div>
                            <div class="border-x border-neutral-200/70 dark:border-neutral-700/70">
                                <span class="text-neutral-400 block text-[10px] font-semibold">PGK / BS</span>
                                <strong class="text-neutral-800 dark:text-white font-bold tabular-nums">{{ $p->pgk_count + $p->bs_count }}</strong>
                            </div>
                            <div>
                                <span class="text-neutral-400 block text-[10px] font-semibold">Essay / Isian</span>
                                <strong class="text-neutral-800 dark:text-white font-bold tabular-nums">{{ $p->essay_count + $p->isian_count }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Kartu -->
                    <div class="px-5 py-3 bg-neutral-50 border-t border-neutral-200 flex items-center justify-between">
                        <span class="text-xs text-neutral-600 font-semibold">
                            Total: <span class="text-primary font-bold">{{ $p->total_soal }} Butir</span>
                        </span>

                        <a
                            href="{{ route('guru.soal.paket', $p->id) }}"
                            class="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-primary hover:bg-primary-700 text-white rounded text-xs font-semibold transition"
                        >
                            <span>Kelola Butir Soal</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white border border-neutral-200 rounded-lg p-12 text-center">
                    <div class="w-12 h-12 bg-neutral-100 rounded-full flex items-center justify-center mx-auto mb-3 text-neutral-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-neutral-800">Belum Ada Paket Bank Soal</h3>
                    <p class="text-xs text-neutral-500 mt-1 max-w-sm mx-auto">
                        Buat paket bank soal pertama Anda (misal: "Bank Soal UTS Matematika X" atau "Ulangan Harian 1") untuk memisahkan butir soal secara teratur.
                    </p>
                    <button
                        type="button"
                        wire:click="openCreatePaketModal"
                        class="mt-4 px-4 py-2 bg-primary hover:bg-primary-700 text-white rounded-md text-xs font-medium transition cursor-pointer"
                    >
                        + Buat Paket Bank Soal Baru
                    </button>
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $pakets->links() }}
        </div>
    @else
        <!-- TAB 2: SEMUA BUTIR SOAL (GLOBAL) -->
        <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3">
            <div class="flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari teks pertanyaan soal..."
                    class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary text-neutral-900 placeholder-neutral-400"
                />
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
            <div class="w-full md:w-48">
                <x-searchable-select
                    wire:model.live="filterKategoriId"
                    placeholder="Semua Paket / Kategori"
                >
                    <option value="">Semua Paket / Kategori</option>
                    @foreach ($kategoris as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <div class="w-full md:w-48">
                <x-searchable-select
                    wire:model.live="filterTipe"
                    placeholder="Semua Tipe Soal"
                >
                    <option value="">Semua Tipe Soal</option>
                    <option value="pilihan_ganda">Pilihan Ganda</option>
                    <option value="pilihan_ganda_kompleks">Pilihan Ganda Kompleks</option>
                    <option value="benar_salah">Benar / Salah</option>
                    <option value="isian_singkat">Isian Singkat</option>
                    <option value="penjodohan">Penjodohan</option>
                    <option value="essay">Essay</option>
                </x-searchable-select>
            </div>
        </div>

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
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-neutral-100 text-neutral-800">
                                        {{ $s->mataPelajaran->nama ?? '-' }}
                                    </span>
                                    @if ($s->kategoriSoal)
                                        <a href="{{ route('guru.soal.paket', $s->kategoriSoal->id) }}" class="px-2 py-0.5 rounded text-xs font-semibold bg-primary-100 text-primary-800 border border-primary-200 hover:underline">
                                            {{ $s->kategoriSoal->nama }}
                                        </a>
                                    @endif
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-neutral-50 text-neutral-600 border border-neutral-200">
                                        {{ str_replace('_', ' ', strtoupper($s->tipe)) }} &bull; {{ $s->poin }} poin
                                    </span>
                                </div>

                                <div class="text-neutral-800 text-sm leading-relaxed katex-render break-words">
                                    {!! nl2br(e($s->pertanyaan)) !!}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-1 shrink-0">
                            <a
                                href="{{ route('guru.soal.edit', $s->id) }}"
                                class="p-1.5 text-neutral-500 hover:text-primary hover:bg-neutral-100 rounded transition"
                                title="Edit Soal"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </a>
                            <button
                                type="button"
                                wire:click="delete({{ $s->id }})"
                                wire:confirm="Apakah Anda yakin ingin menghapus butir soal ini?"
                                class="p-1.5 text-neutral-500 hover:text-danger hover:bg-red-50 rounded transition cursor-pointer"
                                title="Hapus Soal"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-neutral-200 rounded-lg p-12 text-center">
                    <p class="text-sm text-neutral-500">Tidak ada butir soal yang sesuai filter pencarian.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $soals->links() }}
        </div>
    @endif

    <!-- Modal Buat / Edit Paket Bank Soal -->
    @if ($isPaketModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-900/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6" @click.away="$wire.closePaketModal()">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-lg font-bold text-neutral-900">
                        {{ $editingPaketId ? 'Edit Paket Bank Soal' : 'Buat Paket Bank Soal Baru' }}
                    </h3>
                    <button wire:click="closePaketModal" class="text-neutral-400 hover:text-neutral-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Nama Paket Bank Soal <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model="paketNama"
                            placeholder="Contoh: Bank Soal UTS Matematika X, Ulangan Harian 1"
                            class="w-full px-3 py-2 text-sm border border-neutral-300 rounded focus:outline-none focus:border-primary text-neutral-900"
                        />
                        @error('paketNama') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Mata Pelajaran <span class="text-danger">*</span></label>
                        <x-searchable-select
                            wire:model="paketMapelId"
                            placeholder="Pilih Mata Pelajaran"
                        >
                            <option value="">Pilih Mata Pelajaran</option>
                            @foreach ($mapels as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                            @endforeach
                        </x-searchable-select>
                        @error('paketMapelId') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Deskripsi / Catatan (Opsional)</label>
                        <textarea
                            wire:model="paketDeskripsi"
                            rows="3"
                            placeholder="Keterangan cakupan materi, semester, dll."
                            class="w-full px-3 py-2 text-sm border border-neutral-300 rounded focus:outline-none focus:border-primary text-neutral-900"
                        ></textarea>
                        @error('paketDeskripsi') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end space-x-3 pt-3 border-t border-neutral-200">
                    <button
                        type="button"
                        wire:click="closePaketModal"
                        class="px-4 py-2 border border-neutral-300 rounded text-xs font-medium text-neutral-700 hover:bg-neutral-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="savePaket"
                        class="px-4 py-2 bg-primary hover:bg-primary-700 text-white rounded text-xs font-medium transition"
                    >
                        {{ $editingPaketId ? 'Simpan Perubahan' : 'Buat Paket Sekarang' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Import Global -->
    @if ($isImportModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-900/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-lg w-full p-6" @click.away="$wire.closeImportModal()">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-lg font-bold text-neutral-900">Import Soal Excel / CSV</h3>
                    <button wire:click="closeImportModal" class="text-neutral-400 hover:text-neutral-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mt-4 space-y-4">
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
