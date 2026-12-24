<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Tahun Pelajaran (TP)</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Kelola daftar Tahun Pelajaran &amp; Semester secara terpisah. Menonaktifkan TP <strong>tidak menghapus</strong> riwayat nilai Semester 1–6 maupun Nilai Ijazah.
            </p>
        </div>
        <button
            type="button"
            wire:click="openCreate"
            class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold shadow-xs transition cursor-pointer shrink-0"
        >
            + Tambah Tahun Pelajaran
        </button>
    </div>

    <!-- Banner TP Aktif -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <div class="text-xs sm:text-sm">
            <span class="text-neutral-500">Tahun Pelajaran Aktif Saat Ini:</span>
            @if ($activeTp)
                <strong class="ml-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold">
                    {{ $activeTp->nama }} &bull; Semester {{ $activeTp->semester }}
                </strong>
                @if ($activeNrModeLabel)
                    <span class="ml-1.5 px-2.5 py-1 rounded-full bg-sky-100 text-sky-800 border border-sky-200 text-xs font-bold">
                        NR Ijazah: {{ $activeNrModeLabel }}
                    </span>
                @endif
            @else
                <strong class="ml-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold">
                    Belum ada TP aktif
                </strong>
            @endif
        </div>
        <span class="text-[11px] text-neutral-500">Mengaktifkan 1 TP otomatis menonaktifkan TP lain &amp; menyinkronkan ke seluruh portal.</span>
    </div>

    <!-- Filter & Pencarian -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                </svg>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari tahun pelajaran atau semester..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm focus:ring-primary focus:border-primary"
                />
            </div>
            <select
                wire:model.live="filterSemester"
                class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm sm:w-40"
            >
                <option value="">Semua Semester</option>
                <option value="Ganjil">Ganjil</option>
                <option value="Genap">Genap</option>
            </select>
            <select
                wire:model.live="filterStatus"
                class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm sm:w-36"
            >
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
            @if ($search !== '' || $filterSemester !== '' || $filterStatus !== '')
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-xs font-semibold text-neutral-700 dark:text-neutral-200 cursor-pointer shrink-0"
                >
                    Reset
                </button>
            @endif
        </div>
    </div>

    <!-- Tabel Daftar TP -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-[11px] uppercase tracking-wide text-neutral-600 dark:text-neutral-300">
                    <tr>
                        <th class="px-4 py-3">Tahun Pelajaran</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3 text-center">Dasar NR Ijazah</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($items as $tp)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40 transition">
                            <td class="px-4 py-3 font-bold text-neutral-900 dark:text-white">{{ $tp->nama }}</td>
                            <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">{{ $tp->semester }}</td>
                            <td class="px-4 py-3 text-xs text-neutral-500 whitespace-nowrap">
                                @if ($tp->tanggal_mulai || $tp->tanggal_selesai)
                                    {{ $tp->tanggal_mulai ? \Carbon\Carbon::parse($tp->tanggal_mulai)->translatedFormat('d M Y') : '?' }}
                                    &ndash;
                                    {{ $tp->tanggal_selesai ? \Carbon\Carbon::parse($tp->tanggal_selesai)->translatedFormat('d M Y') : '?' }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php $modeKey = $nrModes[$tp->id] ?? '1-6'; @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $modeKey === '1-5' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-sky-100 text-sky-800 border border-sky-200' }}">
                                    {{ $modeKey === '1-5' ? 'Sem 1–5' : 'Sem 1–6' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($tp->is_active)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-neutral-100 text-neutral-600 border border-neutral-200">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                @if ($tp->is_active)
                                    <button
                                        type="button"
                                        wire:click="deactivate({{ $tp->id }})"
                                        class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold cursor-pointer"
                                    >
                                        Nonaktifkan
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="activate({{ $tp->id }})"
                                        class="px-2.5 py-1 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold cursor-pointer"
                                    >
                                        Aktifkan
                                    </button>
                                @endif
                                <button
                                    type="button"
                                    wire:click="openEdit({{ $tp->id }})"
                                    class="px-2.5 py-1 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-xs font-semibold cursor-pointer"
                                >
                                    Edit
                                </button>
                                @if (! $tp->is_active)
                                    <button
                                        type="button"
                                        wire:click="delete({{ $tp->id }})"
                                        wire:confirm="Hapus Tahun Pelajaran {{ $tp->nama }} ({{ $tp->semester }})?"
                                        class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-xs text-neutral-500">
                                Belum ada data Tahun Pelajaran. Klik <strong>+ Tambah Tahun Pelajaran</strong> untuk mulai menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Tambah / Edit -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/60 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between">
                    <h3 class="font-bold text-base text-neutral-900 dark:text-white">
                        {{ $editingId ? 'Edit Tahun Pelajaran' : 'Tambah Tahun Pelajaran' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tahun Pelajaran (Format: YYYY/YYYY)</label>
                        <input type="text" wire:model="nama" placeholder="2026/2027" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
                        @error('nama') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Semester</label>
                        <select wire:model="semester" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                        @error('semester') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tanggal Mulai</label>
                            <input type="date" wire:model="tanggal_mulai" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
                            @error('tanggal_mulai') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tanggal Selesai</label>
                            <input type="date" wire:model="tanggal_selesai" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
                            @error('tanggal_selesai') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Dasar NR Nilai Ijazah (Global untuk TP Ini)</label>
                        <select wire:model="ijazah_nr_mode" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                            <option value="1-6">Semester 1–6 (S1 s.d. S6)</option>
                            <option value="1-5">Semester 1–5 (S1 s.d. S5 — S6 tidak dihitung)</option>
                        </select>
                        <p class="text-[11px] text-neutral-500 mt-1">Berlaku otomatis untuk seluruh portal Nilai Ijazah, Excel &amp; SKL pada TP ini. Data S6 tetap tersimpan aman.</p>
                        @error('ijazah_nr_mode') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4" />
                        <span>Jadikan Tahun Pelajaran Aktif</span>
                    </label>
                </div>
                <div class="px-5 py-3.5 bg-neutral-50 dark:bg-neutral-800/60 border-t border-neutral-100 dark:border-neutral-800 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" wire:click="save" class="px-4 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">Simpan</button>
                </div>
            </div>
        </div>
    @endif
</div>
