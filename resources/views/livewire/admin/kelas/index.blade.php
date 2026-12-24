<div>
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Manajemen Data Kelas</h1>
            <p class="text-sm text-neutral-500 mt-1">Kelola rombongan belajar dan tingkatan kelas peserta ujian.</p>
        </div>
        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center space-x-2 px-4 py-2.5 bg-primary hover:bg-primary-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs shrink-0"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Kelas</span>
        </button>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs">
        <div class="max-w-md">
            <label for="search" class="sr-only">Cari Kelas</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-neutral-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input
                    type="text"
                    id="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari berdasarkan nama atau tingkat kelas..."
                    class="w-full pl-9 pr-4 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-neutral-900 placeholder-neutral-400"
                />
            </div>
        </div>
    </div>

    <!-- Tabel Data Kelas -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="px-4 py-2.5 border-b border-neutral-100 bg-neutral-50/50">
            <x-livewire-per-page :paginator="$kelasList" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-16">No</th>
                        <th class="px-5 py-3.5">Nama Kelas</th>
                        <th class="px-5 py-3.5">Tingkat</th>
                        <th class="px-5 py-3.5">Wali Kelas</th>
                        <th class="px-5 py-3.5">Jumlah Siswa</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5 text-right w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($kelasList as $index => $kelas)
                        <tr class="hover:bg-neutral-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-medium text-neutral-500">
                                {{ $kelasList->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-neutral-900">
                                {{ $kelas->nama }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($kelas->tingkat)
                                    <span class="inline-block px-2.5 py-0.5 rounded text-xs font-medium bg-neutral-100 text-neutral-800">
                                        Kelas {{ $kelas->tingkat }}
                                    </span>
                                @else
                                    <span class="text-neutral-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($kelas->waliKelas)
                                    <div class="font-medium text-neutral-900">{{ $kelas->waliKelas->name }}</div>
                                    <div class="text-[11px] text-neutral-500">{{ $kelas->waliKelas->role === 'wali_kelas' ? 'Wali Kelas' : 'Guru' }}{{ $kelas->waliKelas->nomor_induk ? ' • '.$kelas->waliKelas->nomor_induk : '' }}</div>
                                @else
                                    <span class="text-neutral-400 text-xs">Belum ditentukan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700">
                                    <span>{{ $kelas->siswas_count }}</span>
                                    <span>Siswa</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-neutral-500 max-w-xs truncate">
                                {{ $kelas->deskripsi ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2">
                                <button
                                    type="button"
                                    wire:click="edit({{ $kelas->id }})"
                                    class="p-1.5 text-primary hover:text-primary-800 hover:bg-primary-50 rounded transition cursor-pointer"
                                    title="Edit Kelas"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    onclick="confirmDeleteKelas({{ $kelas->id }}, '{{ addslashes($kelas->nama) }}')"
                                    class="p-1.5 text-danger hover:text-danger-800 hover:bg-danger-50 rounded transition cursor-pointer"
                                    title="Hapus Kelas"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-neutral-500">
                                Tidak ada data kelas yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($kelasList->hasPages())
            <div class="px-5 py-3 border-t border-neutral-200 bg-neutral-50">
                {{ $kelasList->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Kelas -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white rounded-xl shadow-lg border border-neutral-200 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900">
                        {{ $kelasId ? 'Edit Data Kelas' : 'Tambah Kelas Baru' }}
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
                        <label for="nama" class="block text-sm font-medium text-neutral-700 mb-1">
                            Nama Kelas <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="nama"
                            wire:model="nama"
                            placeholder="Contoh: X IPA 1, XII TKJ 2"
                            class="w-full px-3 py-2 rounded-md border text-sm @error('nama') border-danger-500 focus:ring-danger-500 @else border-neutral-300 focus:border-primary focus:ring-primary @enderror text-neutral-900 focus:outline-none focus:ring-1"
                        />
                        @error('nama')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tingkat" class="block text-sm font-medium text-neutral-700 mb-1">
                            Tingkat / Jenjang
                        </label>
                        <input
                            type="text"
                            id="tingkat"
                            wire:model="tingkat"
                            placeholder="Contoh: 10, 11, 12, atau VII, VIII, IX"
                            class="w-full px-3 py-2 rounded-md border border-neutral-300 text-sm focus:border-primary focus:ring-primary text-neutral-900 focus:outline-none focus:ring-1"
                        />
                        @error('tingkat')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="wali_kelas_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Wali Kelas (Opsional)
                        </label>
                        <x-searchable-select
                            id="wali_kelas_id"
                            wire:model="wali_kelas_id"
                            placeholder="Pilih Guru / Wali Kelas"
                        >
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach ($waliKelasOptions as $wk)
                                <option value="{{ $wk->id }}">{{ $wk->name }} ({{ $wk->role === 'wali_kelas' ? 'Wali Kelas' : 'Guru' }})</option>
                            @endforeach
                        </x-searchable-select>
                        @error('wali_kelas_id')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="deskripsi" class="block text-sm font-medium text-neutral-700 mb-1">
                            Deskripsi / Keterangan
                        </label>
                        <textarea
                            id="deskripsi"
                            wire:model="deskripsi"
                            rows="3"
                            placeholder="Keterangan tambahan mengenai kelas..."
                            class="w-full px-3 py-2 rounded-md border border-neutral-300 text-sm focus:border-primary focus:ring-primary text-neutral-900 focus:outline-none focus:ring-1"
                        ></textarea>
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
                            <span wire:loading.remove wire:target="save">Simpan Kelas</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function confirmDeleteKelas(id, nama) {
    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Hapus Kelas?',
            text: `Apakah Anda yakin ingin menghapus kelas "${nama}"? Seluruh data yang terkait dengan kelas ini dapat terpengaruh.`,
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
        if (confirm(`Hapus kelas "${nama}"?`)) {
            @this.call('delete', id);
        }
    }
}
</script>
