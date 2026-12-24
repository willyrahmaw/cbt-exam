<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Data Anak Berprestasi</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Pendataan prestasi lomba Dinas Pendidikan (OSN, O2SN, FLSN, FL2SN) maupun lomba di luar Dinas Pendidikan beserta foto dokumentasi &amp; sertifikat.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @php
                $prestasiPrefix = match (auth()->user()?->role) {
                    'admin' => 'admin',
                    'kesiswaan' => 'kesiswaan',
                    'waka_akademik' => 'waka',
                    'kepala_sekolah' => 'kepala-sekolah',
                    default => 'guru',
                };
                $flyerBaseRoute = $prestasiPrefix.'.prestasi.flyer';
            @endphp
            <a
                href="{{ route($prestasiPrefix.'.prestasi.cetak-buku') }}"
                target="_blank"
                class="no-print px-3.5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition"
            >
                Cetak Buku / Poster
            </a>
            <a
                href="{{ route($flyerBaseRoute.'.manual') }}"
                class="px-3.5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition"
            >
                Buat Flyer Manual
            </a>
            <button
                type="button"
                wire:click="exportExcel"
                class="px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer"
            >
                Export Excel (.xlsx)
            </button>
            <button
                type="button"
                onclick="window.print()"
                class="no-print px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-neutral-50 text-xs font-bold cursor-pointer"
            >
                Cetak
            </button>
            @if ($canCreate)
                <button
                    type="button"
                    wire:click="openCreate"
                    class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold shadow-xs transition cursor-pointer"
                >
                    + Tambah Prestasi
                </button>
            @endif
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs">
            <div class="text-[11px] font-semibold text-neutral-500">Total Prestasi</div>
            <div class="text-2xl font-black text-neutral-900 dark:text-white mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs">
            <div class="text-[11px] font-semibold text-sky-600">Kabupaten</div>
            <div class="text-2xl font-black text-sky-700 mt-1">{{ $stats['kabupaten'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs">
            <div class="text-[11px] font-semibold text-indigo-600">Provinsi</div>
            <div class="text-2xl font-black text-indigo-700 mt-1">{{ $stats['provinsi'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs">
            <div class="text-[11px] font-semibold text-emerald-600">Nasional / Int.</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['nasional'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs col-span-2 lg:col-span-1">
            <div class="text-[11px] font-semibold text-amber-600">Luar Dinas</div>
            <div class="text-2xl font-black text-amber-700 mt-1">{{ $stats['luar_dinas'] }}</div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Siswa / Lomba / Juara</label>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, NIS, cabang lomba..." class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Kategori</label>
            <select wire:model.live="filterKategori" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriOptions as $key => $label)
                    <option value="{{ $key }}">{{ $key }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Tingkat</label>
            <select wire:model.live="filterTingkat" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                <option value="">Semua Tingkat</option>
                @foreach ($tingkatOptions as $t)
                    <option value="{{ $t }}">{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Kelas</label>
            <select wire:model.live="filterKelasId" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Tahun Pelajaran</label>
            <select wire:model.live="filterTahun" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                <option value="">Semua TP</option>
                @foreach ($tahunOptions as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>
        @if ($search !== '' || $filterKategori !== '' || $filterTingkat !== '' || $filterTahun !== '' || $filterKelasId)
            <div class="lg:col-span-1">
                <button type="button" wire:click="resetFilters" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 text-xs font-semibold cursor-pointer">
                    Reset
                </button>
            </div>
        @endif
    </div>

    <!-- Bar Aksi Batch Flyer -->
    @if (count($selectedIds) > 0)
        <div class="no-print rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs sm:text-sm font-semibold text-indigo-900 dark:text-indigo-200">
                <span class="font-black">{{ count($selectedIds) }}</span> data prestasi dipilih untuk generate flyer massal.
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="clearSelection"
                    class="px-3 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-700 bg-white dark:bg-neutral-900 text-xs font-semibold text-neutral-600 dark:text-neutral-300 hover:bg-neutral-50 cursor-pointer"
                >
                    Batal Pilih
                </button>
                <a
                    href="{{ route($prestasiPrefix.'.prestasi.flyer.batch', ['ids' => implode(',', $selectedIds)]) }}"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition"
                >
                    Download Flyer Massal (ZIP)
                </a>
            </div>
        </div>
    @endif

    <!-- Tabel Daftar Prestasi -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden shadow-xs">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$items" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-[11px] uppercase tracking-wide text-neutral-600 dark:text-neutral-300">
                    <tr>
                        <th class="no-print px-3 py-3 w-10 text-center">
                            <input type="checkbox" wire:model.live="selectAll" title="Pilih semua yang tampil (maks. 50)" class="rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4 cursor-pointer" />
                        </th>
                        <th class="px-4 py-3 w-20 text-center">Foto</th>
                        <th class="px-4 py-3">Siswa &amp; Kelas</th>
                        <th class="px-4 py-3">Lomba &amp; Penyelenggara</th>
                        <th class="px-4 py-3 text-center">Kategori / Tingkat</th>
                        <th class="px-4 py-3 text-center">Capaian</th>
                        <th class="px-4 py-3 text-center">Bukti</th>
                        <th class="no-print px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($items as $item)
                        <tr wire:key="prestasi-row-{{ $item->id }}" class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40 transition">
                            <td class="no-print px-3 py-3 text-center">
                                <input type="checkbox" value="{{ $item->id }}" wire:model.live="selectedIds" class="rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4 cursor-pointer" />
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($item->foto_path)
                                    <button
                                        type="button"
                                        wire:click="$set('previewFotoUrl', '{{ asset('storage/'.$item->foto_path) }}')"
                                        class="w-12 aspect-[3/4] mx-auto rounded-lg overflow-hidden border border-neutral-200 dark:border-neutral-700 shadow-xs block cursor-pointer hover:ring-2 hover:ring-primary/40 transition"
                                        title="Klik untuk memperbesar foto"
                                    >
                                        <img src="{{ asset('storage/'.$item->foto_path) }}" alt="Foto {{ $item->siswa?->name }}" class="w-full h-full object-cover object-top" />
                                    </button>
                                @else
                                    <div class="w-12 aspect-[3/4] mx-auto rounded-lg bg-neutral-100 dark:bg-neutral-800 border border-dashed border-neutral-300 dark:border-neutral-700 flex items-center justify-center text-[10px] text-neutral-400">
                                        -
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-neutral-900 dark:text-white">{{ $item->siswa?->name ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500 mt-0.5">
                                    {{ $item->kelas?->nama ?? '-' }} &bull; NIS: {{ $item->siswa?->nis ?: ($item->siswa?->nomor_induk ?: '-') }}
                                </div>
                                <div class="text-[10px] text-neutral-400 mt-0.5">
                                    {{ $item->tanggal_lomba?->translatedFormat('d M Y') }} &bull; {{ $item->tahun_pelajaran }} ({{ $item->semester }})
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $item->nama_lomba }}</div>
                                <div class="text-[11px] text-neutral-500 mt-0.5">{{ $item->nama_penyelenggara }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $item->penyelenggara_tipe === 'luar_dinas' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-sky-50 text-sky-800 border border-sky-200' }}">
                                    {{ $item->penyelenggara_tipe === 'luar_dinas' ? 'Luar Dinas Pendidikan' : 'Dinas Pendidikan' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="inline-block px-2 py-0.5 rounded-md bg-primary-50 text-primary font-bold text-[11px] border border-primary/20">
                                    {{ $item->kategori_lomba }}
                                </span>
                                <div class="text-[11px] font-semibold text-neutral-600 dark:text-neutral-300 mt-1">
                                    {{ $item->tingkat }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold">
                                    {{ $item->peringkat }}
                                </span>
                                @if ($item->catatan_poin_id && $item->poin_apresiasi > 0)
                                    <div class="mt-1">
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Tersinkron ke Buku Poin / Rapor Karakter">
                                            +{{ $item->poin_apresiasi }} poin karakter
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($item->bukti_path)
                                    <a href="{{ asset('storage/'.$item->bukti_path) }}" target="_blank" class="text-xs font-semibold text-primary hover:underline">
                                        Lihat
                                    </a>
                                @else
                                    <span class="text-xs text-neutral-400">-</span>
                                @endif
                            </td>
                            <td class="no-print px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                <a
                                    href="{{ route($flyerBaseRoute, ['prestasi' => $item->id]) }}"
                                    class="inline-block px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 text-xs font-bold"
                                >
                                    Buat Flyer
                                </a>
                                @if ($canUpdate)
                                    <button type="button" wire:click="openEdit({{ $item->id }})" class="px-2.5 py-1 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 text-xs font-semibold cursor-pointer">
                                        Edit
                                    </button>
                                @endif
                                @if ($canDelete)
                                    <button
                                        type="button"
                                        wire:click="delete({{ $item->id }})"
                                        wire:confirm="Hapus data prestasi {{ addslashes($item->siswa?->name ?? 'siswa') }}?"
                                        class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-xs text-neutral-500">
                                Belum ada data anak berprestasi yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="no-print px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Tambah / Edit -->
    @if ($isModalOpen)
        <div class="no-print fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/60 backdrop-blur-xs overflow-y-auto">
            <div class="w-full max-w-2xl rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-2xl overflow-hidden my-6">
                <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between">
                    <h3 class="font-bold text-base text-neutral-900 dark:text-white">
                        {{ $editingId ? 'Edit Data Anak Berprestasi' : 'Tambah Data Anak Berprestasi' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-neutral-400 hover:text-neutral-700 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs sm:text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Pilih Siswa <span class="text-rose-600">*</span></label>
                            <x-searchable-select wire:model="siswa_id" placeholder="-- Cari nama atau NIS siswa --">
                                <option value="">-- Pilih Siswa --</option>
                                @foreach ($students as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->kelas?->nama ?? '-' }} • {{ $s->nis ?: ($s->nomor_induk ?: '-') }})</option>
                                @endforeach
                            </x-searchable-select>
                            @error('siswa_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kategori Lomba <span class="text-rose-600">*</span></label>
                            <select wire:model.live="kategori_lomba" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                                @foreach ($kategoriOptions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('kategori_lomba') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Jenis Penyelenggara <span class="text-rose-600">*</span></label>
                            <select wire:model="penyelenggara_tipe" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                                @foreach ($penyelenggaraOptions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama / Cabang Lomba <span class="text-rose-600">*</span></label>
                            <input type="text" wire:model="nama_lomba" placeholder="Contoh: OSN Matematika / Renang Gaya Bebas / Poster Digital" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                            @error('nama_lomba') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama Penyelenggara <span class="text-rose-600">*</span></label>
                            <input type="text" wire:model="nama_penyelenggara" placeholder="Contoh: Dinas Pendidikan Kab. Gunungkidul / Kemendikdasmen" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                            @error('nama_penyelenggara') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tingkat <span class="text-rose-600">*</span></label>
                            <select wire:model.live="tingkat" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                                @foreach ($tingkatOptions as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Peringkat / Juara <span class="text-rose-600">*</span></label>
                            <input type="text" wire:model.live.debounce.300ms="peringkat" placeholder="Contoh: Juara 1 / Medali Perak / Finalis" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                            @error('peringkat') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tanggal Lomba <span class="text-rose-600">*</span></label>
                            <input type="date" wire:model="tanggal_lomba" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                            @error('tanggal_lomba') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tahun Pelajaran</label>
                                <input type="text" wire:model="tahun_pelajaran" placeholder="2026/2027" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Semester</label>
                                <select wire:model="semester" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm">
                                    <option value="Ganjil">Ganjil</option>
                                    <option value="Genap">Genap</option>
                                </select>
                            </div>
                        </div>

                        <!-- Foto Siswa / Dokumentasi (Opsional, Portrait) -->
                        <div class="p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/50 space-y-2">
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                                Foto Dokumentasi <span class="text-neutral-400 font-normal">(Opsional, rasio portrait 3:4)</span>
                            </label>
                            <div class="flex items-start gap-3">
                                @if ($foto)
                                    <img src="{{ $foto->temporaryUrl() }}" alt="Preview Foto" class="w-16 aspect-[3/4] rounded-lg object-cover object-top border border-neutral-300 shrink-0" />
                                @elseif ($current_foto_path)
                                    <div class="relative shrink-0">
                                        <img src="{{ asset('storage/'.$current_foto_path) }}" alt="Foto Saat Ini" class="w-16 aspect-[3/4] rounded-lg object-cover object-top border border-neutral-300" />
                                        <button type="button" wire:click="removeFoto" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] font-bold cursor-pointer">&times;</button>
                                    </div>
                                @else
                                    <div class="w-16 aspect-[3/4] rounded-lg border border-dashed border-neutral-300 flex items-center justify-center text-[10px] text-neutral-400 shrink-0">3:4</div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <input type="file" wire:model="foto" accept="image/*" class="block w-full text-[11px] text-neutral-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-primary-50 file:text-primary hover:file:bg-primary-100" />
                                    <p class="text-[10px] text-neutral-400 mt-1">JPG/PNG/WebP, maks. 3 MB.</p>
                                    @error('foto') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Sertifikat / Piagam (Opsional) -->
                        <div class="p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/50 space-y-2">
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                                Sertifikat / Piagam <span class="text-neutral-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="file" wire:model="bukti" accept="image/*,.pdf" class="block w-full text-[11px] text-neutral-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" />
                            <p class="text-[10px] text-neutral-400">JPG/PNG/WebP/PDF, maks. 3 MB.</p>
                            @if ($current_bukti_path)
                                <div class="flex items-center justify-between text-[11px] pt-1">
                                    <a href="{{ asset('storage/'.$current_bukti_path) }}" target="_blank" class="text-primary font-semibold hover:underline">Lihat berkas tersimpan</a>
                                    <button type="button" wire:click="removeBukti" class="text-rose-600 font-semibold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @endif
                            @error('bukti') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Catatan Tambahan (Opsional)</label>
                            <textarea rows="2" wire:model="catatan" placeholder="Keterangan pembimbing, lokasi lomba, dll." class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs sm:text-sm"></textarea>
                        </div>

                        <label class="sm:col-span-2 flex items-center gap-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 cursor-pointer">
                            <input type="checkbox" wire:model="tampil_di_ortu" class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4" />
                            <span>Tampilkan pada Portal Orang Tua</span>
                        </label>

                        <label class="sm:col-span-2 flex items-start gap-2.5 p-3 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 text-xs cursor-pointer">
                            <input type="checkbox" wire:model="auto_sync_poin" class="mt-0.5 rounded border-amber-300 text-amber-600 focus:ring-amber-500 h-4 w-4 shrink-0" />
                            <div>
                                <div class="font-bold text-amber-900 dark:text-amber-200">
                                    Otomatis tambahkan poin apresiasi (+{{ $previewPoinApresiasi }} poin) ke Buku Poin / Rapor Karakter
                                </div>
                                <div class="text-[11px] text-amber-700 dark:text-amber-300/80 mt-0.5">
                                    Poin dihitung otomatis dari tingkat ({{ $tingkat }}) &amp; peringkat ({{ $peringkat !== '' ? $peringkat : 'peserta' }}) dan langsung tercatat sebagai apresiasi positif.
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-neutral-50 dark:bg-neutral-800/60 border-t border-neutral-100 dark:border-neutral-800 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer disabled:opacity-50">
                        <span wire:loading.remove wire:target="save">Simpan Prestasi</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Preview Foto Besar (Portrait) -->
    @if ($previewFotoUrl)
        <div
            class="no-print fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/80 backdrop-blur-xs"
            wire:click="$set('previewFotoUrl', null)"
        >
            <div class="relative max-w-md w-full" @click.stop>
                <button
                    type="button"
                    wire:click="$set('previewFotoUrl', null)"
                    class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-white text-neutral-900 font-bold shadow-lg cursor-pointer"
                >&times;</button>
                <img src="{{ $previewFotoUrl }}" alt="Preview Foto Prestasi" class="w-full max-h-[82vh] object-contain rounded-2xl shadow-2xl bg-neutral-900" />
            </div>
        </div>
    @endif
</div>
