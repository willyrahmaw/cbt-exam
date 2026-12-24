<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Master Poin Pelanggaran &amp; Reward</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Atur katalog tata tertib, bobot poin, serta ambang batas peringatan SP otomatis untuk BK.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.buku-poin') }}" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-xs font-semibold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800">
                Lihat Buku Poin Siswa &rarr;
            </a>
            <button type="button" wire:click="openCreate" class="px-4 py-2 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-xs font-semibold cursor-pointer">
                + Tambah Item Poin
            </button>
        </div>
    </div>

    <!-- Pengaturan Ambang Batas Peringatan Otomatis (SP 1 / SP 2 / SP 3) -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Pengaturan Ambang Batas Peringatan Otomatis</h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Total poin pelanggaran siswa yang mencapai ambang di bawah ini otomatis muncul sebagai peringatan di halaman <strong>BK</strong>, <strong>Wali Kelas</strong>, dan <strong>Buku Poin</strong>.
                </p>
            </div>
            <form wire:submit="saveThresholds" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 items-end w-full lg:w-auto">
                <div>
                    <label class="block text-[11px] font-semibold text-amber-700 dark:text-amber-400 mb-1">Perhatian / SP 1 (&ge;)</label>
                    <input type="number" min="1" max="999" wire:model="thresholdSp1" class="w-full px-3 py-2 rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50/50 dark:bg-amber-950/20 text-sm font-bold text-neutral-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-orange-700 dark:text-orange-400 mb-1">SP 2 (&ge;)</label>
                    <input type="number" min="2" max="999" wire:model="thresholdSp2" class="w-full px-3 py-2 rounded-lg border border-orange-300 dark:border-orange-800 bg-orange-50/50 dark:bg-orange-950/20 text-sm font-bold text-neutral-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-rose-700 dark:text-rose-400 mb-1">SP 3 / Panggil Ortu (&ge;)</label>
                    <input type="number" min="3" max="999" wire:model="thresholdSp3" class="w-full px-3 py-2 rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/50 dark:bg-rose-950/20 text-sm font-bold text-neutral-900 dark:text-white">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-lg bg-neutral-900 dark:bg-white dark:text-neutral-900 hover:bg-neutral-800 text-white text-xs font-semibold cursor-pointer">
                    Simpan Ambang
                </button>
            </form>
        </div>
        @error('thresholdSp1') <p class="text-xs text-rose-600 mt-2">{{ $message }}</p> @enderror
        @error('thresholdSp2') <p class="text-xs text-rose-600 mt-2">{{ $message }}</p> @enderror
        @error('thresholdSp3') <p class="text-xs text-rose-600 mt-2">{{ $message }}</p> @enderror
    </div>

    <!-- Filter & Ringkasan -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-4 border-b border-neutral-200 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 font-semibold border border-rose-200 dark:border-rose-900">
                    Pelanggaran: {{ $totalPelanggaran }}
                </span>
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-semibold border border-emerald-200 dark:border-emerald-900">
                    Reward: {{ $totalReward }}
                </span>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <select wire:model.live="filterJenis" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisOptions as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode / nama / kategori..." class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs w-full sm:w-64">
            </div>
        </div>

        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$items" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/60 text-neutral-600 dark:text-neutral-300 uppercase text-[11px] border-b border-neutral-200 dark:border-neutral-800">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Nama Pelanggaran / Reward</th>
                        <th class="px-4 py-3 text-center">Poin</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($items as $item)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-4 py-3 font-mono font-semibold text-neutral-700 dark:text-neutral-300">{{ $item->kode ?: '-' }}</td>
                            <td class="px-4 py-3">
                                @if ($item->jenis === 'pelanggaran')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">Pelanggaran</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Reward</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-neutral-600 dark:text-neutral-300">{{ $item->kategori }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $item->nama }}</div>
                                @if ($item->keterangan)
                                    <div class="text-[11px] text-neutral-500 mt-0.5">{{ $item->keterangan }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold {{ $item->jenis === 'pelanggaran' ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $item->jenis === 'pelanggaran' ? '-' : '+' }}{{ $item->poin }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button type="button" wire:click="toggleActive({{ $item->id }})" class="px-2 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-neutral-100 text-neutral-500 border border-neutral-300' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $item->id }})" class="px-2.5 py-1 rounded-lg border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer">Edit</button>
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus item master poin ini?" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-neutral-500">Belum ada data master poin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-neutral-100 dark:border-neutral-800">
            {{ $items->links() }}
        </div>
    </div>

    <!-- Modal Form -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">{{ $editingId ? 'Edit Item Master Poin' : 'Tambah Item Master Poin' }}</h3>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="text-neutral-400 hover:text-neutral-600 text-lg cursor-pointer">&times;</button>
                </div>
                <form wire:submit="save" class="p-5 space-y-3.5 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kode (Opsional)</label>
                            <input type="text" wire:model="kode" placeholder="Misal: P-09 / R-07" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @error('kode') <span class="text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Jenis</label>
                            <select wire:model="jenis" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                                @foreach ($jenisOptions as $k => $label)
                                    <option value="{{ $k }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('jenis') <span class="text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kategori</label>
                            <select wire:model="kategori" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                                @foreach ($kategoriOptions as $k => $label)
                                    <option value="{{ $k }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nilai Poin</label>
                            <input type="number" min="1" max="500" wire:model="poin" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-bold">
                            @error('poin') <span class="text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama Pelanggaran / Reward</label>
                        <input type="text" wire:model="nama" placeholder="Contoh: Terlambat masuk sekolah > 15 menit" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        @error('nama') <span class="text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Keterangan (Opsional)</label>
                        <textarea wire:model="keterangan" rows="2" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-neutral-300">
                        <span class="font-medium text-neutral-700 dark:text-neutral-300">Aktif (bisa dipilih oleh Guru)</span>
                    </label>
                    <div class="pt-3 border-t border-neutral-200 dark:border-neutral-800 flex justify-end gap-2">
                        <button type="button" wire:click="$set('isModalOpen', false)" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-accent-600 hover:bg-accent-700 text-white font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
