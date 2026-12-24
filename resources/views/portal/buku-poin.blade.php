@extends($layout)

@section('content')
<style>
    @media print {
        @page {
            size: 210mm 330mm;
            margin: 12mm 14mm;
        }
        .no-print {
            display: none !important;
        }
        body, main {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
    }
</style>

<div class="space-y-5">
    <!-- Kop Surat saat dicetak -->
    <div class="hidden print:block mb-4">
        @if ($layout !== 'layouts.portal')
            @include('print._kop-surat')
        @endif
        <div class="text-center mt-3 mb-4">
            <h2 class="text-base font-bold uppercase tracking-wide">BUKU CATATAN PERILAKU &amp; RESTITUSI SISWA</h2>
            <p class="text-xs italic text-neutral-600">Berbasis Disiplin Positif &ndash; Kurikulum Merdeka</p>
            <p class="text-xs text-neutral-600">Periode: {{ \Carbon\Carbon::parse($filters['dari'])->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($filters['sampai'])->translatedFormat('d F Y') }}</p>
        </div>
    </div>

    <!-- Header Layar -->
    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Rekap Catatan Perilaku &amp; Restitusi</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Berbasis Disiplin Positif &ndash; Kurikulum Merdeka.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @php
                $buUser = auth()->user();
                $canOpenRestitusiInput = $buUser
                    && $buUser->canModule('restitusi', 'create')
                    && (in_array($buUser->role, ['guru', 'wali_kelas', 'kesiswaan', 'admin'], true) || $buUser->isBk());
                $restitusiInputRoute = match (true) {
                    request()->routeIs('admin.*') && \Illuminate\Support\Facades\Route::has('admin.buku-poin.input') => 'admin.buku-poin.input',
                    request()->routeIs('kesiswaan.*') && \Illuminate\Support\Facades\Route::has('kesiswaan.buku-poin.input') => 'kesiswaan.buku-poin.input',
                    request()->routeIs('wali-kelas.*') && \Illuminate\Support\Facades\Route::has('wali-kelas.buku-poin.input') => 'wali-kelas.buku-poin.input',
                    default => 'guru.buku-poin',
                };
            @endphp
            @if ($canOpenRestitusiInput)
                <a href="{{ route($restitusiInputRoute) }}" class="px-3.5 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold shadow-xs">
                    + Tambah Catatan
                </a>
            @endif
            <a href="{{ route($exportRouteName, request()->query()) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                Export Excel (.xlsx)
            </a>
            <a href="{{ route('buku-poin.cetak-kelas', request()->query()) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-[#1e3a5f] hover:bg-[#162d4b] text-white text-xs font-semibold">
                Cetak Rekap Kelas (F4)
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="no-print px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- Ringkasan Statistik Penanganan (Sesuai Sheet 1 Workbook) -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-3.5">
            <div class="text-[10.5px] font-semibold text-neutral-500 uppercase">Total Catatan</div>
            <div class="text-xl font-black text-neutral-900 dark:text-white mt-0.5">{{ $restitusiStats['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-teal-50/70 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-teal-700 dark:text-teal-400 uppercase">Apresiasi</div>
            <div class="text-xl font-black text-teal-700 dark:text-teal-300 mt-0.5">{{ $restitusiStats['apresiasi'] ?? 0 }}</div>
        </div>
        <div class="rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase">Selesai</div>
            <div class="text-xl font-black text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $restitusiStats['selesai'] }}</div>
        </div>
        <div class="rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-amber-700 dark:text-amber-400 uppercase">Dalam Pemantauan</div>
            <div class="text-xl font-black text-amber-700 dark:text-amber-300 mt-0.5">{{ $restitusiStats['dalam_pemantauan'] }}</div>
        </div>
        <div class="rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-rose-700 dark:text-rose-400 uppercase">Tindak Lanjut</div>
            <div class="text-xl font-black text-rose-700 dark:text-rose-300 mt-0.5">{{ $restitusiStats['perlu_tindak_lanjut'] }}</div>
        </div>
        <div class="rounded-2xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-900 p-3.5">
            <div class="text-[10.5px] font-semibold text-sky-700 dark:text-sky-400 uppercase">Kolaborasi Ortu</div>
            <div class="text-xl font-black text-sky-700 dark:text-sky-300 mt-0.5">{{ $restitusiStats['kolaborasi'] }}</div>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs items-end">
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Cari Siswa / Kejadian</label>
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama / NIS / kejadian..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Kelas</label>
            <x-searchable-select name="kelas_id" placeholder="Semua Kelas" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($filters['kelas_id'] === (string) $k->id)>{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Kategori Masalah</label>
            <x-searchable-select name="kategori_masalah" placeholder="Semua Kategori" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Kategori</option>
                @foreach (\App\Models\CatatanPoinSiswa::KATEGORI_MASALAH_OPTIONS as $kmKey => $kmLabel)
                    <option value="{{ $kmKey }}" @selected($filters['kategori_masalah'] === $kmKey)>{{ $kmLabel }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Tingkat Kasus</label>
            <x-searchable-select name="tingkat_kasus" placeholder="Semua Tingkat" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Tingkat</option>
                @foreach (\App\Models\CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS as $tkKey => $tkLabel)
                    <option value="{{ $tkKey }}" @selected($filters['tingkat_kasus'] === $tkKey)>{{ $tkLabel }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Status Penanganan</label>
            <x-searchable-select name="status_restitusi" placeholder="Semua Status" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Status</option>
                @foreach (\App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS as $srKey => $srLabel)
                    <option value="{{ $srKey }}" @selected($filters['status_restitusi'] === $srKey)>{{ $srLabel }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Dari Tanggal</label>
            <input type="date" name="dari" value="{{ $filters['dari'] }}" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai" value="{{ $filters['sampai'] }}" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#1e3a5f] hover:bg-[#162d4b] text-white font-semibold cursor-pointer">
            Terapkan Filter
        </button>
    </form>

    <!-- Rekap Harian (Sesuai Sheet 3 Workbook) -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Rekapitulasi Catatan Perilaku &amp; Restitusi Harian ({{ $records->total() }})</h2>
        </div>
        <x-table-toolbar :paginator="$records" placeholder="Cari siswa, NIS, kejadian, guru..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#1e3a5f] text-white text-[10.5px] uppercase">
                    <tr>
                        <th class="px-3.5 py-2.5">No</th>
                        <th class="px-3.5 py-2.5">Hari / Tanggal</th>
                        <th class="px-3.5 py-2.5">Nama Siswa</th>
                        <th class="px-3.5 py-2.5">Deskripsi Kejadian (Fakta Objektif)</th>
                        <th class="px-3.5 py-2.5">Keyakinan Kelas / Sekolah</th>
                        <th class="px-3.5 py-2.5">Solusi / Komitmen Perbaikan</th>
                        <th class="px-3.5 py-2.5 text-center">Status</th>
                        <th class="px-3.5 py-2.5">Guru</th>
                        <th class="no-print px-3.5 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($records as $idx => $row)
                        @php
                            $statusClass = match ($row->status_restitusi) {
                                'selesai' => 'bg-emerald-100 text-emerald-800',
                                'perlu_tindak_lanjut' => 'bg-rose-100 text-rose-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                        @endphp
                        <tr class="align-top">
                            <td class="px-3.5 py-2.5">{{ ($records->firstItem() ?? 1) + $idx }}</td>
                            <td class="px-3.5 py-2.5 whitespace-nowrap">{{ $row->tanggal?->translatedFormat('l, d/m/Y') }}</td>
                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $row->siswa?->name ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $row->kelas?->nama ?? '-' }}</div>
                            </td>
                            <td class="px-3.5 py-2.5 max-w-xs">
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
                                    <div class="text-[11px] text-neutral-500 whitespace-pre-line">{{ $row->keterangan }}</div>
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
                            <td class="px-3.5 py-2.5 max-w-xs">{{ $row->keyakinan_kelas ?: '-' }}</td>
                            <td class="px-3.5 py-2.5 max-w-xs">{{ $row->solusi_komitmen ?: '-' }}</td>
                            <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusClass }}">
                                    {{ \App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$row->status_restitusi] ?? 'Dalam Pemantauan' }}
                                </span>
                            </td>
                            <td class="px-3.5 py-2.5 whitespace-nowrap">{{ $row->pencatat?->name ?? '-' }}</td>
                            <td class="no-print px-3.5 py-2.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('buku-poin.cetak-individu', ['siswa' => $row->siswa_id, 'dari' => $filters['dari'], 'sampai' => $filters['sampai']]) }}" target="_blank" class="inline-block px-2 py-1 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100">Individu</a>
                                @if ($row->jenis !== 'reward')
                                    <a href="{{ route('buku-poin.restitusi', $row->id) }}" target="_blank" class="inline-block px-2 py-1 rounded border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100">Lembar A4</a>
                                @endif
                                @if ($canEvaluate)
                                    <button
                                        type="button"
                                        onclick="openEvalModal({{ $row->id }}, @js($row->siswa?->name ?? 'Siswa'), @js($row->evaluasi_pimpinan ?? ''))"
                                        class="px-2 py-1 rounded border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 cursor-pointer"
                                    >
                                        {{ $row->evaluasi_pimpinan ? 'Edit Evaluasi' : 'Beri Evaluasi' }}
                                    </button>
                                @endif
                                @if ($isAdmin)
                                    <form method="POST" action="{{ route('admin.buku-poin.destroy', $row->id) }}" class="inline-block" onsubmit="return confirm('Hapus catatan restitusi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-6 text-center text-neutral-500">Belum ada catatan perilaku &amp; restitusi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="no-print px-4 py-3 border-t border-neutral-200 dark:border-neutral-800">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    <!-- Catatan Kolaborasi Orang Tua / Wali (Sesuai Sheet 5 Workbook) -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Catatan Kolaborasi Orang Tua / Wali ({{ $kolaborasiList->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#1e3a5f] text-white text-[10.5px] uppercase">
                    <tr>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Siswa &amp; Kelas</th>
                        <th class="px-4 py-2.5">Bentuk Komunikasi</th>
                        <th class="px-4 py-2.5">Poin Diskusi &amp; Kesepakatan di Rumah</th>
                        <th class="px-4 py-2.5">Guru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($kolaborasiList as $k)
                        <tr>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $k->tanggal?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $k->siswa?->name ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $k->kelas?->nama ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ \App\Models\KolaborasiOrtu::BENTUK_OPTIONS[$k->bentuk_komunikasi] ?? $k->bentuk_komunikasi }}</td>
                            <td class="px-4 py-2.5">
                                <div>{{ $k->poin_diskusi }}</div>
                                @if ($k->kesepakatan)
                                    <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-0.5"><strong>Kesepakatan:</strong> {{ $k->kesepakatan }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $k->pencatat?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-neutral-500">Belum ada sesi kolaborasi orang tua pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($canEvaluate)
    <div id="eval-modal" class="no-print hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between bg-[#1e3a5f] text-white">
                <h3 class="text-sm font-bold">Evaluasi / Arahan Pimpinan</h3>
                <button type="button" onclick="closeEvalModal()" class="text-white/80 hover:text-white text-xl cursor-pointer">&times;</button>
            </div>
            <form id="eval-form" method="POST" action="" class="p-5 space-y-3 text-xs">
                @csrf
                <div class="text-neutral-600 dark:text-neutral-300">Siswa: <strong id="eval-student-name">-</strong></div>
                <div>
                    <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Catatan Evaluasi / Arahan</label>
                    <textarea id="eval-text" name="evaluasi_pimpinan" rows="4" required placeholder="Tuliskan evaluasi, arahan tindak lanjut, atau apresiasi pembinaan..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEvalModal()" class="px-4 py-2 rounded-lg border border-neutral-300 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#1e3a5f] hover:bg-[#162d4b] text-white font-semibold cursor-pointer">Simpan Evaluasi</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openEvalModal(id, studentName, currentEval) {
            const form = document.getElementById('eval-form');
            form.action = @js(url('/buku-poin')) + '/' + id + '/evaluasi';
            document.getElementById('eval-student-name').textContent = studentName;
            document.getElementById('eval-text').value = currentEval || '';
            document.getElementById('eval-modal').classList.remove('hidden');
        }
        function closeEvalModal() {
            document.getElementById('eval-modal').classList.add('hidden');
        }
    </script>
@endif
@endsection
