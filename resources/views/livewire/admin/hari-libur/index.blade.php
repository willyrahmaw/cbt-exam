<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Hari Libur &amp; Kalender Sekolah</h1>
            <p class="text-sm text-neutral-500 mt-1">Kelola tanggal libur nasional tahun-tahun berikutnya, cuti bersama, maupun libur semester. Otomatis terdeteksi pada Daftar Hadir &amp; Agenda Guru.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="importBuiltInForYear"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-50 text-neutral-700 dark:text-neutral-200 text-xs font-semibold cursor-pointer transition"
            >
                <span>Muat Bawaan {{ $filterTahun }}</span>
            </button>
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer transition shadow-xs"
            >
                <span>+ Tambah Hari Libur</span>
            </button>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-2 lg:col-span-4">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Hari Libur</label>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama hari libur..." class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Tahun</label>
            <select wire:model.live="filterTahun" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                @foreach ($yearOptions as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Jenis Libur</label>
            <select wire:model.live="filterTipe" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Jenis</option>
                @foreach (\App\Models\HariLibur::TIPE_LABELS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Status</label>
            <select wire:model.live="filterStatus" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </div>
        @if ($search !== '' || $filterTipe !== '' || $filterStatus !== '')
            <div class="lg:col-span-1">
                <button type="button" wire:click="resetFilters" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-xs font-semibold cursor-pointer">
                    Reset
                </button>
            </div>
        @endif
    </div>

    <!-- Tabel -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-neutral-50 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-700">
                    <tr>
                        <th class="px-4 py-3 w-36">Tanggal</th>
                        <th class="px-4 py-3">Nama Hari Libur</th>
                        <th class="px-4 py-3 w-44 text-center">Jenis</th>
                        <th class="px-4 py-3 w-24 text-center">Status</th>
                        <th class="px-4 py-3 w-32 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($holidays as $h)
                        @php
                            $badgeCls = match ($h->tipe) {
                                'nasional' => 'bg-rose-100 text-rose-800',
                                'cuti_bersama' => 'bg-amber-100 text-amber-800',
                                default => 'bg-sky-100 text-sky-800',
                            };
                        @endphp
                        <tr class="hover:bg-neutral-50/70">
                            <td class="px-4 py-3 font-mono font-semibold text-neutral-900 dark:text-white whitespace-nowrap">
                                {{ $h->tanggal->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3 font-medium text-neutral-800 dark:text-neutral-200">{{ $h->nama }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badgeCls }}">
                                    {{ \App\Models\HariLibur::TIPE_LABELS[$h->tipe] ?? $h->tipe }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $h->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-neutral-200 text-neutral-600' }}">
                                    {{ $h->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $h->id }})" class="px-2.5 py-1 rounded bg-neutral-100 hover:bg-neutral-200 text-neutral-700 font-semibold cursor-pointer">Edit</button>
                                <button type="button" wire:click="delete({{ $h->id }})" wire:confirm="Hapus tanggal libur ini?" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer ml-1">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-neutral-400">
                                Belum ada data libur custom di database untuk tahun {{ $filterTahun }}. Klik <strong>Muat Bawaan {{ $filterTahun }}</strong> atau <strong>+ Tambah Hari Libur</strong>.<br>
                                <span class="text-[11px]">(Catatan: 5 tanggal tetap &amp; libur nasional SKB 2025–2027 tetap otomatis aktif.)</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah / Edit -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl shadow-xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200 dark:border-neutral-800">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                        {{ $editingId ? 'Edit Hari Libur' : 'Tambah Hari Libur' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-neutral-400 hover:text-neutral-600 cursor-pointer text-xl leading-none">&times;</button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" wire:model="tanggal" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        @error('tanggal') <p class="text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Nama Hari Libur <span class="text-danger">*</span></label>
                        <input type="text" wire:model="nama" placeholder="Mis. Hari Raya Idul Fitri 1449 H" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        @error('nama') <p class="text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Jenis Libur</label>
                        <select wire:model="tipe" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @foreach (\App\Models\HariLibur::TIPE_LABELS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="is_active" class="rounded border-neutral-300 text-primary">
                        <span class="font-medium text-neutral-700 dark:text-neutral-300">Aktif (tandai otomatis sebagai hari libur)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-neutral-200 dark:border-neutral-800">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 cursor-pointer">Batal</button>
                    <button type="button" wire:click="save" class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">Simpan</button>
                </div>
            </div>
        </div>
    @endif
</div>
