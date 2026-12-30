<div>
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Manajemen Mata Pelajaran</h1>
            <p class="text-sm text-neutral-500 mt-1">Daftar kurikulum dan mata pelajaran yang diujikan dalam CBT.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="exportExcel"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-success hover:bg-success-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
                title="Export daftar mata pelajaran sekaligus template import (.xlsx)"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Export Excel</span>
            </button>
            <button
                type="button"
                wire:click="openImportModal"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
                title="Import mata pelajaran dari file Excel (.xlsx)"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Import Excel</span>
            </button>
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center space-x-2 px-4 py-2.5 bg-primary hover:bg-primary-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Mapel</span>
            </button>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs">
        <div class="max-w-md">
            <label for="search" class="sr-only">Cari Mata Pelajaran</label>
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
                    placeholder="Cari berdasarkan nama atau kode mapel..."
                    class="w-full pl-9 pr-4 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-neutral-900 placeholder-neutral-400"
                />
            </div>
        </div>
    </div>

    <!-- Tabel Mata Pelajaran -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="px-4 py-2.5 border-b border-neutral-100 bg-neutral-50/50">
            <x-livewire-per-page :paginator="$mapelList" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-16">No</th>
                        <th class="px-5 py-3.5 w-28">Kode</th>
                        <th class="px-5 py-3.5">Nama Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Guru Pengampu</th>
                        <th class="px-5 py-3.5">Jumlah Soal</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5 text-right w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($mapelList as $index => $mapel)
                        <tr class="hover:bg-neutral-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-medium text-neutral-500">
                                {{ $mapelList->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-3.5 font-mono font-bold text-primary">
                                {{ $mapel->kode }}
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-neutral-900">
                                <div>{{ $mapel->nama }}</div>
                                @if ($mapel->agama)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Khusus Agama: {{ $mapel->agama }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-accent-50 text-accent-700">
                                    <span>{{ $mapel->gurus_count }}</span>
                                    <span>Guru</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-700">
                                    <span>{{ $mapel->soals_count }}</span>
                                    <span>Butir Soal</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-neutral-500 max-w-xs truncate">
                                {{ $mapel->deskripsi ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2">
                                <button
                                    type="button"
                                    wire:click="edit({{ $mapel->id }})"
                                    class="p-1.5 text-primary hover:text-primary-800 hover:bg-primary-50 rounded transition cursor-pointer"
                                    title="Edit Mata Pelajaran"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    onclick="confirmDeleteMapel({{ $mapel->id }}, '{{ addslashes($mapel->nama) }}')"
                                    class="p-1.5 text-danger hover:text-danger-800 hover:bg-danger-50 rounded transition cursor-pointer"
                                    title="Hapus Mata Pelajaran"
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
                                Tidak ada mata pelajaran yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($mapelList->hasPages())
            <div class="px-5 py-3 border-t border-neutral-200 bg-neutral-50">
                {{ $mapelList->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Mata Pelajaran -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white rounded-xl shadow-lg border border-neutral-200 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <h3 class="text-base font-bold text-neutral-900">
                        {{ $mapelId ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran Baru' }}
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
                        <label for="kode" class="block text-sm font-medium text-neutral-700 mb-1">
                            Kode Mata Pelajaran <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="kode"
                            wire:model="kode"
                            placeholder="Contoh: MTK, FIS, KIM, BIND"
                            class="w-full px-3 py-2 rounded-md border text-sm uppercase font-mono @error('kode') border-danger-500 focus:ring-danger-500 @else border-neutral-300 focus:border-primary focus:ring-primary @enderror text-neutral-900 focus:outline-none focus:ring-1"
                        />
                        @error('kode')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nama" class="block text-sm font-medium text-neutral-700 mb-1">
                            Nama Mata Pelajaran <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="nama"
                            wire:model="nama"
                            placeholder="Contoh: Matematika Peminatan, Fisika Dasar"
                            class="w-full px-3 py-2 rounded-md border text-sm @error('nama') border-danger-500 focus:ring-danger-500 @else border-neutral-300 focus:border-primary focus:ring-primary @enderror text-neutral-900 focus:outline-none focus:ring-1"
                        />
                        @error('nama')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="agama" class="block text-sm font-medium text-neutral-700 mb-1">
                            Khusus Agama <span class="text-xs text-neutral-400 font-normal">(Opsional — khusus mapel agama)</span>
                        </label>
                        <select
                            id="agama"
                            wire:model="agama"
                            class="w-full px-3 py-2 rounded-md border border-neutral-300 text-sm text-neutral-900 bg-white focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                        >
                            <option value="">Semua Siswa (Mapel Umum)</option>
                            @foreach (\App\Models\User::AGAMA_OPTIONS as $ag)
                                <option value="{{ $ag }}">Khusus Siswa {{ $ag }}</option>
                            @endforeach
                        </select>
                        @error('agama')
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
                            placeholder="Keterangan cakupan materi mata pelajaran..."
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
                            <span wire:loading.remove wire:target="save">Simpan Mapel</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Import Excel Mata Pelajaran -->
    @if ($isImportModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white rounded-xl border border-neutral-200 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900">Import Mata Pelajaran (.xlsx)</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Otomatis <em>upsert</em> berdasarkan <strong>KODE</strong> (tidak membuat duplikat).</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-700 hover:bg-neutral-100 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="importExcel" class="p-5 space-y-4 text-xs">
                    <div class="p-3 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 space-y-1">
                        <p class="font-bold">Kolom yang didukung:</p>
                        <p><code>KODE</code> (wajib), <code>NAMA</code> (wajib), <code>AGAMA</code> (opsional), <code>DESKRIPSI</code> (opsional), <code>IS_ACTIVE</code> (<code>1</code>/<code>0</code>).</p>
                        <button type="button" wire:click="exportExcel" class="mt-1 inline-flex items-center gap-1 font-bold text-sky-700 hover:underline cursor-pointer">
                            Download Template / Data Saat Ini (.xlsx) &rarr;
                        </button>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Pilih File Excel (.xlsx / .xls / .csv)</label>
                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".xlsx,.xls,.csv"
                            class="block w-full text-xs text-neutral-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-neutral-900 file:text-white border border-neutral-300 rounded-lg bg-white cursor-pointer"
                        >
                        @error('importFile')
                            <p class="text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-neutral-100">
                        <button type="button" wire:click="closeImportModal" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 font-semibold hover:bg-neutral-50 cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="importExcel,importFile"
                            class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white font-bold cursor-pointer disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="importExcel">Import Sekarang</span>
                            <span wire:loading wire:target="importExcel">Mengimpor...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function confirmDeleteMapel(id, nama) {
    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Hapus Mata Pelajaran?',
            text: `Apakah Anda yakin ingin menghapus "${nama}"? Semua soal dan bank soal yang terhubung dengan mapel ini akan terpengaruh.`,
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
        if (confirm(`Hapus mapel "${nama}"?`)) {
            @this.call('delete', id);
        }
    }
}
</script>
