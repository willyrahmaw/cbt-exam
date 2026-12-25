<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Buku Catatan Perilaku &amp; Restitusi Siswa</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Berbasis Disiplin Positif &ndash; Kurikulum Merdeka.
                <span class="inline-block ml-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-semibold text-[11px]">{{ $roleAccessLabel }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="$set('isPanduanOpen', true)" class="px-3 py-2 rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold cursor-pointer">
                Panduan Guru
            </button>
            @if (auth()->user()?->canModule('restitusi', 'create'))
                <button type="button" wire:click="openKolaborasi()" class="px-3 py-2 rounded-xl border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-semibold cursor-pointer">
                    + Kolaborasi Ortu
                </button>
            @endif
            <a href="{{ route('buku-poin.cetak-kelas', array_filter(['kelas_id' => $filterKelasId, 'dari' => $filterDari, 'sampai' => $filterSampai, 'status_restitusi' => $filterStatusRestitusi])) }}" target="_blank" class="px-3 py-2 rounded-xl border border-neutral-300 bg-white text-neutral-800 hover:bg-neutral-50 text-xs font-semibold">
                Cetak Per Kelas (F4)
            </a>
            @if (auth()->user()?->canModule('restitusi', 'create'))
                <button type="button" wire:click="openCreate('reward')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                    + Catat Apresiasi
                </button>
                <button type="button" wire:click="openCreate('pelanggaran')" class="px-4 py-2 rounded-xl bg-[#1e3a5f] hover:bg-[#162d4b] text-white text-xs font-semibold cursor-pointer">
                    + Catat Restitusi
                </button>
            @endif
        </div>
    </div>

    <!-- Ringkasan Statistik Penanganan (Sesuai Sheet 1 Workbook) -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-3.5">
            <div class="text-[10.5px] font-semibold text-neutral-500 uppercase">Total Catatan</div>
            <div class="text-xl font-black text-neutral-900 dark:text-white mt-0.5">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-teal-50/70 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-teal-700 dark:text-teal-400 uppercase">Apresiasi</div>
            <div class="text-xl font-black text-teal-700 dark:text-teal-300 mt-0.5">{{ $stats['apresiasi'] }}</div>
        </div>
        <div class="rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase">Selesai</div>
            <div class="text-xl font-black text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $stats['selesai'] }}</div>
        </div>
        <div class="rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-amber-700 dark:text-amber-400 uppercase">Dalam Pemantauan</div>
            <div class="text-xl font-black text-amber-700 dark:text-amber-300 mt-0.5">{{ $stats['dalam_pemantauan'] }}</div>
        </div>
        <div class="rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-rose-700 dark:text-rose-400 uppercase">Tindak Lanjut</div>
            <div class="text-xl font-black text-rose-700 dark:text-rose-300 mt-0.5">{{ $stats['perlu_tindak_lanjut'] }}</div>
        </div>
        <div class="rounded-2xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-sky-700 dark:text-sky-400 uppercase">Kolaborasi Ortu</div>
            <div class="text-xl font-black text-sky-700 dark:text-sky-300 mt-0.5">{{ $stats['kolaborasi'] }}</div>
        </div>
    </div>

    <!-- Filter & Tabel Rekap Harian (Sesuai Sheet 3 Workbook) -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-4 border-b border-neutral-200 dark:border-neutral-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5 text-xs">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari siswa / kejadian..." class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
            <x-searchable-select wire:model.live="filterJenis" placeholder="Semua Jenis" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Jenis</option>
                <option value="pelanggaran">Pembinaan &amp; Restitusi</option>
                <option value="reward">Apresiasi / Reward</option>
            </x-searchable-select>
            <x-searchable-select wire:model.live="filterKelasId" placeholder="Semua Kelas" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
            <x-searchable-select wire:model.live="filterKategori" placeholder="Semua Kategori" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Kategori</option>
                @foreach (\App\Models\CatatanPoinSiswa::KATEGORI_MASALAH_OPTIONS as $kmKey => $kmLabel)
                    <option value="{{ $kmKey }}">{{ $kmLabel }}</option>
                @endforeach
            </x-searchable-select>
            <x-searchable-select wire:model.live="filterTingkat" placeholder="Semua Tingkat" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Tingkat</option>
                @foreach (\App\Models\CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS as $tkKey => $tkLabel)
                    <option value="{{ $tkKey }}">{{ $tkLabel }}</option>
                @endforeach
            </x-searchable-select>
            <x-searchable-select wire:model.live="filterStatusRestitusi" placeholder="Semua Status" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Status</option>
                @foreach (\App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS as $srKey => $srLabel)
                    <option value="{{ $srKey }}">{{ $srLabel }}</option>
                @endforeach
            </x-searchable-select>
            <input type="date" wire:model.live="filterDari" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
            <input type="date" wire:model.live="filterSampai" class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>

        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$records" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#1e3a5f] text-white uppercase text-[10.5px]">
                    <tr>
                        <th class="px-3.5 py-3">Hari / Tanggal</th>
                        <th class="px-3.5 py-3">Nama Siswa</th>
                        <th class="px-3.5 py-3">Deskripsi Kejadian (Fakta Objektif)</th>
                        <th class="px-3.5 py-3">Keyakinan Kelas / Sekolah</th>
                        <th class="px-3.5 py-3">Solusi / Komitmen Perbaikan</th>
                        <th class="px-3.5 py-3 text-center">Tindak Lanjut / Status</th>
                        @if ($canViewAll)
                            <th class="px-3.5 py-3">Guru</th>
                        @endif
                        <th class="px-3.5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($records as $row)
                        @php
                            $statusClass = match ($row->status_restitusi) {
                                'selesai' => 'bg-emerald-100 text-emerald-800',
                                'perlu_tindak_lanjut' => 'bg-rose-100 text-rose-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                        @endphp
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40 align-top">
                            <td class="px-3.5 py-3 whitespace-nowrap text-neutral-700 dark:text-neutral-300">
                                {{ $row->tanggal?->translatedFormat('l, d/m/Y') }}
                            </td>
                            <td class="px-3.5 py-3 whitespace-nowrap">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $row->siswa?->name ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $row->kelas?->nama ?? '-' }}</div>
                            </td>
                            <td class="px-3.5 py-3 max-w-xs">
                                @php
                                    $tingkatBadge = match ($row->tingkat_kasus) {
                                        'berat' => 'bg-rose-100 text-rose-800',
                                        'sedang' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-sky-100 text-sky-800',
                                    };
                                @endphp
                                <div class="flex flex-wrap items-center gap-1 mb-1">
                                    @if ($row->jenis === 'reward')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Apresiasi</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-neutral-100 text-neutral-700 border border-neutral-200">{{ $row->kategori_masalah ?: 'Sikap & Karakter' }}</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-neutral-100 text-neutral-700 border border-neutral-200">{{ $row->kategori_masalah ?: 'Kedisiplinan' }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $tingkatBadge }}">{{ \App\Models\CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS[$row->tingkat_kasus] ?? 'Ringan' }}</span>
                                    @endif
                                </div>
                                <div class="font-medium text-neutral-900 dark:text-white">{{ $row->judul }}</div>
                                @if ($row->keterangan)
                                    <div class="text-[11px] text-neutral-500 mt-0.5 whitespace-pre-line">{{ $row->keterangan }}</div>
                                @endif
                                @if ($row->evaluasi_pimpinan)
                                    <div class="mt-1.5 p-1.5 rounded bg-indigo-50 border border-indigo-200 text-[10.5px] text-indigo-900">
                                        <strong>Evaluasi Pimpinan:</strong> {{ $row->evaluasi_pimpinan }}
                                        @if ($row->evaluasiBy)
                                            <span class="opacity-75">&mdash; {{ $row->evaluasiBy->name }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-3.5 py-3 max-w-xs text-neutral-700 dark:text-neutral-300">
                                {{ $row->keyakinan_kelas ?: '-' }}
                            </td>
                            <td class="px-3.5 py-3 max-w-xs text-neutral-700 dark:text-neutral-300">
                                {{ $row->solusi_komitmen ?: '-' }}
                            </td>
                            <td class="px-3.5 py-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusClass }}">
                                    {{ \App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$row->status_restitusi] ?? 'Dalam Pemantauan' }}
                                </span>
                            </td>
                            @if ($canViewAll)
                                <td class="px-3.5 py-3 text-neutral-600 dark:text-neutral-300 whitespace-nowrap">{{ $row->pencatat?->name ?? '-' }}</td>
                            @endif
                            <td class="px-3.5 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('buku-poin.cetak-individu', ['siswa' => $row->siswa_id, 'dari' => $filterDari, 'sampai' => $filterSampai]) }}" target="_blank" class="inline-block px-2 py-1 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100">Individu</a>
                                @if ($row->jenis !== 'reward')
                                    <a href="{{ route('buku-poin.restitusi', $row->id) }}" target="_blank" class="inline-block px-2 py-1 rounded border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100">Lembar A4</a>
                                    @if ($row->status_restitusi !== 'perlu_tindak_lanjut' && auth()->user()?->canModule('restitusi', 'update'))
                                        <button
                                            type="button"
                                            x-data
                                            @click="
                                                window.swalConfirm({
                                                    title: 'Eskalasi ke Guru BK?',
                                                    message: 'Catatan perilaku ini akan ditandai Perlu Tindak Lanjut dan diteruskan ke Guru BK.',
                                                    confirmText: 'Ya, Eskalasi'
                                                }).then(confirmed => {
                                                    if (confirmed) {
                                                        $wire.eskalasiKeBk({{ $row->id }});
                                                    }
                                                })
                                            "
                                            class="px-2 py-1 rounded border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 cursor-pointer"
                                        >Eskalasi BK</button>
                                    @endif
                                @endif
                                @if (auth()->user()?->isAdmin() || ($row->pencatat_id === auth()->id() && $row->status === 'aktif'))
                                    @if (auth()->user()?->canModule('restitusi', 'update'))
                                        <button type="button" wire:click="openEdit({{ $row->id }})" class="px-2 py-1 rounded border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer">Edit</button>
                                    @endif
                                    @if (auth()->user()?->canModule('restitusi', 'delete'))
                                        <button
                                            type="button"
                                            x-data
                                            @click="
                                                window.swalConfirm({
                                                    title: 'Hapus Catatan Restitusi?',
                                                    message: 'Catatan perilaku &amp; restitusi ini akan dihapus permanen.',
                                                    confirmText: 'Ya, Hapus'
                                                }).then(confirmed => {
                                                    if (confirmed) {
                                                        $wire.delete({{ $row->id }});
                                                    }
                                                })
                                            "
                                            class="px-2 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >Hapus</button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canViewAll ? 8 : 7 }}" class="px-4 py-10 text-center text-neutral-500">
                                Belum ada catatan perilaku &amp; restitusi pada rentang filter ini.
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

    @if ($recentKolaborasi->isNotEmpty())
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
                <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Catatan Kolaborasi Orang Tua / Wali Terbaru</h2>
            </div>
            <div class="divide-y divide-neutral-100 dark:divide-neutral-800 text-xs">
                @foreach ($recentKolaborasi as $rk)
                    <div class="px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-neutral-900 dark:text-white">{{ $rk->siswa?->name ?? '-' }}</span>
                            <span class="text-neutral-500">({{ $rk->kelas?->nama ?? '-' }}) &bull; {{ \App\Models\KolaborasiOrtu::BENTUK_OPTIONS[$rk->bentuk_komunikasi] ?? $rk->bentuk_komunikasi }}</span>
                            <div class="text-neutral-700 dark:text-neutral-300 mt-0.5">{{ $rk->poin_diskusi }}</div>
                            @if ($rk->kesepakatan)
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-400"><strong>Kesepakatan:</strong> {{ $rk->kesepakatan }}</div>
                            @endif
                        </div>
                        <div class="text-[11px] text-neutral-500 whitespace-nowrap">{{ $rk->tanggal?->format('d/m/Y') }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Modal Form Catatan Perilaku & Restitusi -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-2xl rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden max-h-[92vh] flex flex-col">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between bg-[#1e3a5f] text-white shrink-0">
                    <div>
                        <h3 class="text-sm font-bold">{{ $editingId ? 'Edit Catatan Perilaku & Restitusi' : 'Catat Perilaku & Restitusi Siswa' }}</h3>
                        <p class="text-[11px] opacity-85">Berbasis Disiplin Positif &ndash; Segitiga Restitusi</p>
                    </div>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="text-white/80 hover:text-white text-xl cursor-pointer">&times;</button>
                </div>

                <form wire:submit="save" class="p-5 space-y-3.5 text-xs overflow-y-auto">
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-neutral-100 dark:bg-neutral-800">
                        <button type="button" wire:click="$set('jenis', 'pelanggaran')" class="py-2 rounded-lg font-bold transition cursor-pointer {{ $jenis === 'pelanggaran' ? 'bg-[#1e3a5f] text-white shadow-sm' : 'text-neutral-600 dark:text-neutral-300' }}">
                            Pembinaan &amp; Restitusi
                        </button>
                        <button type="button" wire:click="$set('jenis', 'reward')" class="py-2 rounded-lg font-bold transition cursor-pointer {{ $jenis === 'reward' ? 'bg-emerald-600 text-white shadow-sm' : 'text-neutral-600 dark:text-neutral-300' }}">
                            Apresiasi / Reward
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Hari / Tanggal</label>
                            <input type="date" wire:model="tanggal" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @error('tanggal') <span class="text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        @if ($jenis !== 'reward')
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tindak Lanjut / Status</label>
                                <x-searchable-select wire:model="status_restitusi" placeholder="Pilih status..." button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                    @foreach (\App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS as $srKey => $srLabel)
                                        <option value="{{ $srKey }}">{{ $srLabel }}</option>
                                    @endforeach
                                </x-searchable-select>
                            </div>
                        @else
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Bentuk Apresiasi</label>
                                <x-searchable-select wire:model="bentuk_apresiasi" placeholder="Pilih bentuk apresiasi..." button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                    @foreach (\App\Models\CatatanPoinSiswa::BENTUK_APRESIASI_OPTIONS as $baKey => $baLabel)
                                        <option value="{{ $baKey }}">{{ $baLabel }}</option>
                                    @endforeach
                                </x-searchable-select>
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Filter Kelas</label>
                            <x-searchable-select wire:model.live="formKelasId" placeholder="Semua Kelas" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                <option value="">Semua Kelas</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Cari &amp; Pilih Siswa</label>
                            <input type="text" wire:model.live.debounce.250ms="formSiswaSearch" placeholder="Ketik nama atau NIS siswa..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @if ($formSiswaId !== '')
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1 font-semibold">Siswa terpilih: {{ $formSiswaSearch }}</div>
                            @endif
                            @error('formSiswaId') <span class="text-rose-600 block mt-0.5">{{ $message }}</span> @enderror
                            <div class="mt-1.5 max-h-32 overflow-y-auto rounded-lg border border-neutral-200 dark:border-neutral-700 divide-y divide-neutral-100 dark:divide-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/40">
                                @forelse ($siswaSuggestions as $sw)
                                    <button type="button" wire:click="selectSiswa({{ $sw->id }}, @js($sw->name))" class="w-full text-left px-3 py-1.5 hover:bg-sky-50 dark:hover:bg-sky-950/40 flex items-center justify-between cursor-pointer {{ (string) $sw->id === $formSiswaId ? 'bg-sky-100/70 dark:bg-sky-900/40 font-bold' : '' }}">
                                        <span class="truncate">{{ $sw->name }}</span>
                                        <span class="text-[10.5px] text-neutral-500 shrink-0 ml-2">{{ $sw->kelas?->nama ?? '-' }}</span>
                                    </button>
                                @empty
                                    <div class="px-3 py-2 text-neutral-400 text-[11px]">Tidak ada siswa cocok.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl {{ $jenis === 'reward' ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900' : 'bg-neutral-50 dark:bg-neutral-800/40 border border-neutral-200 dark:border-neutral-700' }}">
                        <div class="{{ $jenis === 'reward' ? 'sm:col-span-2' : '' }}">
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">{{ $jenis === 'reward' ? 'Kategori Apresiasi / Prestasi' : 'Kategori Masalah' }}</label>
                            <x-searchable-select wire:model.live="kategori_masalah" placeholder="Pilih kategori..." button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                @foreach ($kategoriFormOptions as $kmKey => $kmLabel)
                                    <option value="{{ $kmKey }}">{{ $kmLabel }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                        @if ($jenis !== 'reward')
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tingkat Kasus</label>
                                <x-searchable-select wire:model="tingkat_kasus" placeholder="Pilih tingkat..." button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                    @foreach ($allowedTingkatForm as $atk)
                                        <option value="{{ $atk }}">{{ \App\Models\CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS[$atk] ?? $atk }}</option>
                                    @endforeach
                                </x-searchable-select>
                                @error('tingkat_kasus') <span class="text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">{{ $jenis === 'reward' ? 'Pilih Cepat Praktik Baik / Prestasi (Opsional)' : 'Pilih Cepat Jenis Kejadian (Opsional)' }}</label>
                            <x-searchable-select wire:model.live="masalahPreset" placeholder="-- Pilih dari daftar atau ketik manual di bawah --" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                <option value="">-- Pilih dari daftar atau ketik manual di bawah --</option>
                                @foreach ($presetOptions as $pr)
                                    <option value="{{ $pr['label'] }}">{{ $jenis === 'reward' ? $pr['label'] : '['.ucfirst($pr['tingkat']).'] '.$pr['label'] }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">{{ $jenis === 'reward' ? 'Deskripsi Perilaku Positif / Prestasi' : '1. Deskripsi Kejadian (Fakta Objektif)' }}</label>
                        <textarea wire:model="deskripsi_kejadian" rows="2" placeholder="{{ $jenis === 'reward' ? 'Contoh: Membantu merapikan kelas dan membimbing teman belajar.' : 'Contoh: Terlambat masuk kelas 15 menit setelah jam istirahat.' }}" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        @error('deskripsi_kejadian') <span class="text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    @if ($jenis !== 'reward')
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">2. Validasi Tindakan: Alasan atau kebutuhan siswa yang ingin dipenuhi</label>
                            <textarea wire:model="alasan_validasi" rows="2" placeholder="Misal: ingin diperhatikan, merasa bosan, butuh istirahat, atau terbawa emosi..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        </div>

                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">3. Keyakinan Kelas / Sekolah yang Belum Terpenuhi</label>
                            <input type="text" wire:model="keyakinan_kelas" placeholder="Contoh: Menghargai waktu & tanggung jawab." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">4. Solusi / Komitmen Perbaikan (Hasil Restitusi)</label>
                                <textarea wire:model="solusi_komitmen" rows="2" placeholder="Apa yang bisa dilakukan untuk memperbaiki keadaan..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                            </div>
                            <div>
                                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">5. Langkah Agar Tidak Terulang</label>
                                <textarea wire:model="langkah_pencegahan" rows="2" placeholder="Langkah pencegahan ke depan..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                            </div>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-neutral-200 dark:border-neutral-800 flex justify-end gap-2">
                        <button type="button" wire:click="$set('isModalOpen', false)" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#1e3a5f] hover:bg-[#162d4b] text-white font-semibold cursor-pointer">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Panduan Guru -->
    @if ($isPanduanOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-2xl rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between bg-[#1e3a5f] text-white">
                    <div>
                        <h3 class="text-sm font-bold">Prinsip Pengisian &amp; Panduan Disiplin Positif</h3>
                        <p class="text-[11px] opacity-85">Posisi Kontrol Manajer &amp; Segitiga Restitusi</p>
                    </div>
                    <button type="button" wire:click="$set('isPanduanOpen', false)" class="text-white/80 hover:text-white text-xl cursor-pointer">&times;</button>
                </div>
                <div class="p-5 space-y-4 text-xs overflow-y-auto">
                    <div>
                        <div class="font-bold text-neutral-900 dark:text-white mb-1.5">A. Prinsip Dasar Pengisian</div>
                        <ul class="space-y-1.5 text-neutral-700 dark:text-neutral-300 list-disc pl-5">
                            <li><strong>Fokus pada Solusi:</strong> Catat fakta perilaku secara objektif dan spesifik. Hindari memberi label negatif pada siswa.</li>
                            <li><strong>Posisi Kontrol Manajer:</strong> Berperan sebagai pembimbing yang menuntun siswa memahami kesalahannya dan mencari jalan keluar.</li>
                            <li><strong>Berbasis Keyakinan Kelas:</strong> Kaitkan setiap tindakan perbaikan dengan nilai kebajikan atau keyakinan kelas/sekolah.</li>
                            <li><strong>Rahasia &amp; Profesional:</strong> Dokumen pendampingan karakter siswa, bukan untuk mempermalukan siswa di depan umum.</li>
                        </ul>
                    </div>
                    <div>
                        <div class="font-bold text-neutral-900 dark:text-white mb-1.5">B. 3 Langkah Segitiga Restitusi</div>
                        <div class="space-y-2">
                            <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900">
                                <div class="font-bold text-sky-900 dark:text-sky-300">1. Menstabilkan Identitas</div>
                                <div class="italic mt-0.5">&ldquo;Setiap orang pernah membuat kesalahan. Bapak/Ibu tidak sedang mencari siapa yang salah, kita akan bersama-sama mencari solusinya.&rdquo;</div>
                            </div>
                            <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900">
                                <div class="font-bold text-amber-900 dark:text-amber-300">2. Validasi Tindakan yang Salah</div>
                                <div class="italic mt-0.5">&ldquo;Kamu tentu punya alasan mengapa melakukan hal tersebut. Sebetulnya kebutuhan apa yang sedang kamu coba penuhi saat itu?&rdquo;</div>
                            </div>
                            <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900">
                                <div class="font-bold text-emerald-900 dark:text-emerald-300">3. Menanyakan Keyakinan</div>
                                <div class="italic mt-0.5">&ldquo;Keyakinan kelas/sekolah mana yang belum kamu jalankan? Apa yang bisa kamu lakukan sekarang untuk memperbaiki keadaan ini?&rdquo;</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Kolaborasi Orang Tua / Wali -->
    @if ($isKolaborasiOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden max-h-[92vh] flex flex-col">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Catat Kolaborasi Orang Tua / Wali</h3>
                    <button type="button" wire:click="$set('isKolaborasiOpen', false)" class="text-neutral-400 hover:text-neutral-600 text-lg cursor-pointer">&times;</button>
                </div>
                <form wire:submit="saveKolaborasi" class="p-5 space-y-3 text-xs overflow-y-auto">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tanggal</label>
                            <input type="date" wire:model="kolabTanggal" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Bentuk Komunikasi</label>
                            <x-searchable-select wire:model="kolabBentuk" placeholder="Pilih komunikasi..." button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                                @foreach (\App\Models\KolaborasiOrtu::BENTUK_OPTIONS as $bk => $bl)
                                    <option value="{{ $bk }}">{{ $bl }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Cari &amp; Pilih Siswa</label>
                        <input type="text" wire:model.live.debounce.250ms="kolabSiswaSearch" placeholder="Ketik nama atau NIS siswa..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        @if ($kolabSiswaId !== '')
                            <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1 font-semibold">Siswa terpilih: {{ $kolabSiswaSearch }}</div>
                        @endif
                        @error('kolabSiswaId') <span class="text-rose-600">{{ $message }}</span> @enderror
                        <div class="mt-1.5 max-h-32 overflow-y-auto rounded-lg border border-neutral-200 dark:border-neutral-700 divide-y divide-neutral-100 dark:divide-neutral-800">
                            @foreach ($kolabSuggestions as $ks)
                                <button type="button" wire:click="selectKolabSiswa({{ $ks->id }}, @js($ks->name))" class="w-full text-left px-3 py-1.5 hover:bg-sky-50 flex justify-between cursor-pointer">
                                    <span>{{ $ks->name }}</span>
                                    <span class="text-[10.5px] text-neutral-500">{{ $ks->kelas?->nama ?? '-' }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Poin Diskusi bersama Orang Tua</label>
                        <textarea wire:model="kolabDiskusi" rows="3" placeholder="Ringkasan komunikasi dengan orang tua/wali..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        @error('kolabDiskusi') <span class="text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kesepakatan Pendampingan di Rumah (Opsional)</label>
                        <textarea wire:model="kolabKesepakatan" rows="2" placeholder="Langkah bersama yang disepakati..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>
                    <div class="pt-3 border-t border-neutral-200 dark:border-neutral-800 flex justify-end gap-2">
                        <button type="button" wire:click="$set('isKolaborasiOpen', false)" class="px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold cursor-pointer">Simpan Kolaborasi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
