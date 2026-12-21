<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Buku Poin Siswa</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Catat pelanggaran maupun reward/prestasi peserta didik secara cepat.
                @if ($canViewAll)
                    <span class="font-semibold text-indigo-600 dark:text-indigo-400">Mode Monitoring Semua Catatan.</span>
                @else
                    Menampilkan catatan yang Anda input.
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="openCreate('reward')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                + Catat Reward
            </button>
            <button type="button" wire:click="openCreate('pelanggaran')" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                + Catat Pelanggaran
            </button>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div class="text-[11px] font-semibold text-neutral-500 uppercase">Total Catatan</div>
            <div class="text-2xl font-black text-neutral-900 dark:text-white mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900 p-4">
            <div class="text-[11px] font-semibold text-rose-700 dark:text-rose-400 uppercase">Pelanggaran</div>
            <div class="text-2xl font-black text-rose-700 dark:text-rose-300 mt-1">{{ $stats['pelanggaran'] }} <span class="text-xs font-semibold">(-{{ $stats['total_poin_pelanggaran'] }} poin)</span></div>
        </div>
        <div class="rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900 p-4">
            <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase">Reward / Prestasi</div>
            <div class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $stats['reward'] }} <span class="text-xs font-semibold">(+{{ $stats['total_poin_reward'] }} poin)</span></div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div class="text-[11px] font-semibold text-neutral-500 uppercase">Skor Bersih</div>
            @php $net = $stats['total_poin_reward'] - $stats['total_poin_pelanggaran']; @endphp
            <div class="text-2xl font-black mt-1 {{ $net >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ $net > 0 ? '+' : '' }}{{ $net }}
            </div>
        </div>
    </div>

    <!-- Filter & Tabel -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-4 border-b border-neutral-200 dark:border-neutral-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari siswa / NIS / catatan..." class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
            <select wire:model.live="filterKelasId" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterJenis" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Jenis</option>
                <option value="pelanggaran">Pelanggaran</option>
                <option value="reward">Reward / Prestasi</option>
            </select>
            <input type="date" wire:model.live="filterDari" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
            <input type="date" wire:model.live="filterSampai" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/60 text-neutral-600 dark:text-neutral-300 uppercase text-[11px] border-b border-neutral-200 dark:border-neutral-800">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Siswa &amp; Kelas</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Keterangan / Kronologi</th>
                        <th class="px-4 py-3 text-center">Poin</th>
                        <th class="px-4 py-3">Status</th>
                        @if ($canViewAll)
                            <th class="px-4 py-3">Pencatat</th>
                        @endif
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($records as $row)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-600 dark:text-neutral-300">{{ $row->tanggal?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $row->siswa?->name ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $row->kelas?->nama ?? '-' }} &bull; {{ $row->siswa?->nomor_induk ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($row->jenis === 'pelanggaran')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">Pelanggaran</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Reward</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 max-w-xs">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $row->judul }}</div>
                                @if ($row->keterangan)
                                    <div class="text-[11px] text-neutral-500 mt-0.5">{{ $row->keterangan }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-bold whitespace-nowrap {{ $row->jenis === 'pelanggaran' ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ $row->jenis === 'pelanggaran' ? '-' : '+' }}{{ $row->poin }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($row->status === 'diproses_bk')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-100 text-indigo-800">Diproses BK</span>
                                @elseif ($row->status === 'selesai')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-neutral-200 text-neutral-700">Selesai</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">Aktif</span>
                                @endif
                            </td>
                            @if ($canViewAll)
                                <td class="px-4 py-3 text-neutral-600 dark:text-neutral-300 whitespace-nowrap">{{ $row->pencatat?->name ?? '-' }}</td>
                            @endif
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                @if (auth()->user()?->isAdmin() || ($row->pencatat_id === auth()->id() && $row->status === 'aktif'))
                                    <button type="button" wire:click="openEdit({{ $row->id }})" class="px-2 py-1 rounded border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer">Edit</button>
                                    <button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus catatan poin ini?" class="px-2 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                @else
                                    <span class="text-[11px] text-neutral-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canViewAll ? 8 : 7 }}" class="px-4 py-10 text-center text-neutral-500">
                                Belum ada catatan poin pada rentang filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-neutral-100 dark:border-neutral-800">
            {{ $records->links() }}
        </div>
    </div>

    <!-- Modal Input / Edit -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-xl rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden max-h-[92vh] flex flex-col">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between shrink-0">
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">
                        {{ $editingId ? 'Edit Catatan Poin' : ($jenis === 'reward' ? 'Catat Reward / Prestasi' : 'Catat Pelanggaran Siswa') }}
                    </h3>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="text-neutral-400 hover:text-neutral-600 text-lg cursor-pointer">&times;</button>
                </div>

                <form wire:submit="save" class="p-5 space-y-3.5 text-xs overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Jenis Catatan</label>
                            <select wire:model.live="jenis" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                                <option value="pelanggaran">Pelanggaran</option>
                                <option value="reward">Reward / Prestasi</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tanggal Kejadian</label>
                            <input type="date" wire:model="tanggal" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @error('tanggal') <span class="text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Filter Kelas</label>
                            <select wire:model.live="formKelasId" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                                <option value="">Semua Kelas</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2 relative">
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Cari &amp; Pilih Siswa</label>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="formSiswaSearch"
                                placeholder="Ketik nama atau NIS siswa..."
                                class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"
                            >
                            @if ($formSiswaId !== '')
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1 font-semibold">Siswa terpilih: {{ $formSiswaSearch }}</div>
                            @endif
                            @error('formSiswaId') <span class="text-rose-600 block mt-0.5">{{ $message }}</span> @enderror

                            <div class="mt-1.5 max-h-36 overflow-y-auto rounded-lg border border-neutral-200 dark:border-neutral-700 divide-y divide-neutral-100 dark:divide-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/40">
                                @forelse ($siswaSuggestions as $sw)
                                    <button
                                        type="button"
                                        wire:click="selectSiswa({{ $sw->id }}, @js($sw->name))"
                                        class="w-full text-left px-3 py-1.5 hover:bg-accent-50 dark:hover:bg-accent-950/40 flex items-center justify-between cursor-pointer {{ (string) $sw->id === $formSiswaId ? 'bg-accent-100/70 dark:bg-accent-900/40 font-bold' : '' }}"
                                    >
                                        <span class="truncate">{{ $sw->name }}</span>
                                        <span class="text-[10.5px] text-neutral-500 shrink-0 ml-2">{{ $sw->kelas?->nama ?? '-' }}</span>
                                    </button>
                                @empty
                                    <div class="px-3 py-2 text-neutral-400 text-[11px]">Tidak ada siswa cocok.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 pt-1 border-t border-neutral-100 dark:border-neutral-800">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-[11px] text-neutral-600 dark:text-neutral-300">
                            <input type="checkbox" wire:model.live="isManual" class="rounded border-neutral-300">
                            <span>Input manual (item belum ada di katalog Master Poin)</span>
                        </label>

                        @if (! $isManual)
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Pilih dari Katalog {{ $jenis === 'reward' ? 'Reward' : 'Pelanggaran' }}</label>
                                <select wire:model.live="masterPoinId" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                                    <option value="">-- Pilih item --</option>
                                    @foreach ($masterOptions as $m)
                                        <option value="{{ $m->id }}">[{{ $m->kategori }}] {{ $m->nama }} ({{ $m->jenis === 'pelanggaran' ? '-' : '+' }}{{ $m->poin }} poin)</option>
                                    @endforeach
                                </select>
                                @error('masterPoinId') <span class="text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div class="sm:col-span-3">
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Judul / Uraian Poin</label>
                                <input type="text" wire:model="judul" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" @readonly(! $isManual)>
                                @error('judul') <span class="text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Poin</label>
                                <input type="number" min="1" max="500" wire:model="poin" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-bold" @readonly(! $isManual && ! auth()->user()?->isAdmin())>
                                @error('poin') <span class="text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kronologi / Keterangan Tambahan (Opsional)</label>
                        <textarea wire:model="keterangan" rows="3" placeholder="Tuliskan detail lokasi, waktu, atau konteks kejadian..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>

                    <div class="pt-3 border-t border-neutral-200 dark:border-neutral-800 flex justify-end gap-2">
                        <button type="button" wire:click="$set('isModalOpen', false)" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-accent-600 hover:bg-accent-700 text-white font-semibold cursor-pointer">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
