<div>
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Penugasan Guru Mata Pelajaran</h1>
            <p class="text-sm text-neutral-500 mt-1">Tetapkan pengajar untuk setiap mata pelajaran dan rombongan belajar kelas.</p>
        </div>
        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center space-x-2 px-4 py-2.5 bg-primary hover:bg-primary-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs shrink-0"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Penugasan</span>
        </button>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3">
        <div class="flex-1">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama guru atau mata pelajaran..."
                class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-neutral-900 placeholder-neutral-400"
            />
        </div>
        <div class="w-full md:w-56">
            <x-searchable-select
                wire:model.live="filterGuruId"
                placeholder="Semua Guru"
            >
                <option value="">Semua Guru</option>
                @foreach ($gurus as $g)
                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-56">
            <x-searchable-select
                wire:model.live="filterMapelId"
                placeholder="Semua Mapel"
            >
                <option value="">Semua Mapel</option>
                @foreach ($mapels as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                @endforeach
            </x-searchable-select>
        </div>
    </div>

    <!-- Tabel Penugasan -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-16">No</th>
                        <th class="px-5 py-3.5">Nama Guru</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Kelas Ditugaskan</th>
                        <th class="px-5 py-3.5 text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($assignments as $index => $item)
                        <tr class="hover:bg-neutral-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-medium text-neutral-500">
                                {{ $assignments->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-neutral-900">{{ $item->guru->name }}</div>
                                <div class="text-xs text-neutral-500">NIP: {{ $item->guru->nomor_induk ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-medium text-neutral-900">{{ $item->mataPelajaran->nama }}</span>
                                <span class="ml-1 text-xs px-2 py-0.5 rounded bg-primary-50 text-primary-700 font-mono">{{ $item->mataPelajaran->kode }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($item->kelas)
                                    <span class="inline-block px-2.5 py-0.5 rounded text-xs font-semibold bg-neutral-100 text-neutral-800">
                                        {{ $item->kelas->nama }}
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded text-xs font-semibold bg-accent-50 text-accent-700">
                                        Semua Kelas
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button
                                    type="button"
                                    onclick="confirmDeletePenugasan({{ $item->id }})"
                                    class="p-1.5 text-danger hover:text-danger-800 hover:bg-danger-50 rounded transition cursor-pointer"
                                    title="Hapus Penugasan"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-neutral-500">
                                Belum ada data penugasan guru yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($assignments->hasPages())
            <div class="px-5 py-3 border-t border-neutral-200 bg-neutral-50">
                {{ $assignments->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Penugasan -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white rounded-xl shadow-lg border border-neutral-200 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900">
                        Tambah Penugasan Guru
                    </h3>
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="text-neutral-400 hover:text-neutral-700 cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit.prevent="save" class="p-6 space-y-4">
                    <div>
                        <label for="guru_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Pilih Guru Pengampu <span class="text-danger">*</span>
                        </label>
                        <x-searchable-select
                            id="guru_id"
                            wire:model="guru_id"
                            placeholder="-- Pilih Guru --"
                        >
                            <option value="">-- Pilih Guru --</option>
                            @foreach ($gurus as $g)
                                <option value="{{ $g->id }}">{{ $g->name }} (NIP: {{ $g->nomor_induk ?? '-' }})</option>
                            @endforeach
                        </x-searchable-select>
                        @error('guru_id')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="mata_pelajaran_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Mata Pelajaran <span class="text-danger">*</span>
                        </label>
                        <x-searchable-select
                            id="mata_pelajaran_id"
                            wire:model="mata_pelajaran_id"
                            placeholder="-- Pilih Mata Pelajaran --"
                        >
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach ($mapels as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                            @endforeach
                        </x-searchable-select>
                        @error('mata_pelajaran_id')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kelas_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Kelas (Opsional)
                        </label>
                        <x-searchable-select
                            id="kelas_id"
                            wire:model="kelas_id"
                            placeholder="-- Semua Kelas (Global) --"
                        >
                            <option value="">-- Semua Kelas (Global) --</option>
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </x-searchable-select>
                        <p class="mt-1 text-xs text-neutral-500">Biarkan kosong jika guru mengampu di seluruh tingkatan kelas.</p>
                    </div>

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-neutral-200">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="px-4 py-2 border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-sm font-medium rounded-md transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-sm font-medium rounded-md transition cursor-pointer flex items-center space-x-2"
                        >
                            <span wire:loading.remove wire:target="save">Simpan Penugasan</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function confirmDeletePenugasan(id) {
    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Hapus Penugasan Guru?',
            text: 'Apakah Anda yakin ingin membatalkan penugasan guru untuk mata pelajaran ini?',
            icon: 'warning',
            confirmText: 'Ya, Hapus',
            cancelText: 'Batal',
            confirmColor: '#dc2626',
        }).then((result) => {
            if (result.isConfirmed) {
                @this.call('delete', id);
            }
        });
    } else {
        if (confirm('Hapus penugasan ini?')) {
            @this.call('delete', id);
        }
    }
}
</script>
