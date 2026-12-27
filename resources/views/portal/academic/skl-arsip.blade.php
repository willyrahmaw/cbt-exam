@extends($layout ?? 'layouts.portal')

@section('content')
    <div class="space-y-5" x-data="{ editItem: null }">
        <!-- Header -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg font-bold text-neutral-900 dark:text-white">Arsip &amp; Riwayat Cetak SKL</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isAutoNumberMode ? 'bg-blue-100 text-blue-800 dark:bg-blue-950/50 dark:text-blue-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300' }}">
                        Mode Nomor: {{ $isAutoNumberMode ? 'Otomatis (ON)' : 'Manual (OFF)' }}
                    </span>
                </div>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">
                    Menyimpan snapshot SKL yang pernah diterbitkan (baik nomor manual maupun otomatis). Anda dapat melengkapi nomor surat belakangan dan mencetak ulang tanpa mengubah nilai awal.
                    @if ($lastArchiveNomor)
                        <span class="block sm:inline mt-0.5 sm:mt-0 sm:ml-2">
                            Nomor terakhir: <code class="font-mono font-bold text-neutral-800 dark:text-neutral-200">{{ $lastArchiveNomor }}</code>
                        </span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route("{$routePrefix}.nilai-ijazah") }}"
                    class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800"
                >
                    &larr; Nilai Ijazah
                </a>
                @if (Route::has("{$routePrefix}.nilai-ijazah.cetak-skl") && $filters['kelas_id'] > 0)
                    <a
                        href="{{ route("{$routePrefix}.nilai-ijazah.cetak-skl", ['kelas_id' => $filters['kelas_id'], 'tahun_pelajaran' => $filters['tahun_pelajaran'] ?: null]) }}"
                        target="_blank"
                        class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold"
                    >
                        + Cetak SKL Baru
                    </a>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-medium">
                {{ session('warning') }}
            </div>
        @endif

        <!-- Filter -->
        <form method="GET" action="{{ route("{$routePrefix}.nilai-ijazah.skl-arsip") }}" class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Cari Siswa / No. Surat</label>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Nama, NISN, atau nomor surat..."
                    class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"
                />
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Kelas</label>
                <select name="kelas_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($filters['kelas_id'] === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Tahun Pelajaran</label>
                <select name="tahun_pelajaran" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                    <option value="">Semua TP</option>
                    @foreach ($tahunOptions as $tp)
                        <option value="{{ $tp }}" @selected($filters['tahun_pelajaran'] === $tp)>{{ $tp }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Status Nomor</label>
                <select name="nomor_status" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                    <option value="">Semua</option>
                    <option value="bernomor" @selected($filters['nomor_status'] === 'bernomor')>Sudah Bernomor</option>
                    <option value="kosong" @selected($filters['nomor_status'] === 'kosong')>Belum Bernomor</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-xl bg-primary text-white text-xs font-bold cursor-pointer">
                    Filter
                </button>
                <a href="{{ route("{$routePrefix}.nilai-ijazah.skl-arsip") }}" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-semibold text-neutral-600 dark:text-neutral-300">
                    Reset
                </a>
            </div>
        </form>

        <!-- Tabel Arsip -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 uppercase text-[11px] border-b border-neutral-200 dark:border-neutral-800">
                        <tr>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3">Kelas / TP</th>
                            <th class="px-4 py-3">Nomor Surat</th>
                            <th class="px-4 py-3 text-center">Rata-rata</th>
                            <th class="px-4 py-3">Tanggal Lulus &amp; Cetak</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse ($archives as $archive)
                            @php
                                $isDuplicate = $archive->nomor_surat && in_array($archive->nomor_surat, $duplicateNumbers, true);
                            @endphp
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-neutral-900 dark:text-white">{{ $archive->siswa?->name ?? 'Siswa Dihapus' }}</div>
                                    <div class="text-[11px] text-neutral-500">
                                        NIS: {{ $archive->siswa?->nis ?: '-' }} &bull; NISN: {{ $archive->siswa?->nomor_induk ?: '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-neutral-800 dark:text-neutral-200">{{ $archive->kelas?->nama ?? '-' }}</div>
                                    <div class="text-[11px] text-neutral-500">{{ $archive->tahun_pelajaran }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($archive->nomor_surat)
                                        <div class="font-mono font-bold text-neutral-900 dark:text-white">{{ $archive->nomor_surat }}</div>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $archive->is_auto_number ? 'bg-blue-100 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300' }}">
                                                {{ $archive->is_auto_number ? 'Otomatis' : 'Manual' }}
                                            </span>
                                            @if ($isDuplicate)
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                    Duplikat
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Belum Bernomor
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-neutral-900 dark:text-white">
                                    {{ $archive->rata_rata !== null ? number_format($archive->rata_rata, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-neutral-800 dark:text-neutral-200">{{ $archive->tanggal_lulus ?: '-' }}</div>
                                    <div class="text-[11px] text-neutral-500">
                                        Dicetak: {{ $archive->printed_at?->translatedFormat('d M Y H:i') ?? '-' }}
                                        @if ($archive->pencetak)
                                            &bull; {{ $archive->pencetak->name }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a
                                            href="{{ route("{$routePrefix}.nilai-ijazah.skl-arsip.cetak", $archive->id) }}"
                                            target="_blank"
                                            class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold"
                                        >
                                            Cetak Ulang
                                        </a>
                                        <button
                                            type="button"
                                            @click="editItem = {{ \Illuminate\Support\Js::from([
                                                'id' => $archive->id,
                                                'url' => route("{$routePrefix}.nilai-ijazah.skl-arsip.update", $archive->id),
                                                'siswa' => $archive->siswa?->name ?? 'Siswa',
                                                'nomor_surat' => $archive->nomor_surat ?? '',
                                                'tempat_surat' => $archive->tempat_surat ?? '',
                                                'tanggal_lulus' => $archive->tanggal_lulus ?? '',
                                            ]) }}"
                                            class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-[11px] font-semibold cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <form
                                            method="POST"
                                            action="{{ route("{$routePrefix}.nilai-ijazah.skl-arsip.destroy", $archive->id) }}"
                                            class="inline"
                                            @submit.prevent="if (window.Swal) { window.Swal.fire({ title: 'Hapus arsip SKL?', text: 'Riwayat cetak ini akan dihapus permanen.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#e11d48' }).then((r) => { if (r.isConfirmed) $el.submit(); }); } else { $el.submit(); }"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-neutral-500">
                                    Belum ada riwayat cetak SKL yang tersimpan di arsip.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($archives->hasPages())
                <div class="px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
                    {{ $archives->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Edit Nomor / Tanggal Arsip -->
        <div
            x-show="editItem !== null"
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @keydown.escape.window="editItem = null"
        >
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl p-6 space-y-4" @click.outside="editItem = null">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-neutral-900 dark:text-white">
                        Edit Arsip SKL &mdash; <span x-text="editItem?.siswa"></span>
                    </h2>
                    <button type="button" @click="editItem = null" class="text-neutral-400 hover:text-neutral-600 text-lg leading-none cursor-pointer">&times;</button>
                </div>

                <form method="POST" :action="editItem?.url" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nomor Surat</label>
                        <input type="text" name="nomor_surat" x-model="editItem.nomor_surat" placeholder="Contoh: 421.3/001/SKL/IV/2026" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tempat Surat</label>
                        <input type="text" name="tempat_surat" x-model="editItem.tempat_surat" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tanggal Lulus</label>
                        <input type="text" name="tanggal_lulus" x-model="editItem.tanggal_lulus" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editItem = null" class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-white font-bold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
