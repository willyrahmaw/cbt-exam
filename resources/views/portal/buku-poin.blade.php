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
            <h2 class="text-base font-bold uppercase tracking-wide">REKAP BUKU POIN PELANGGARAN &amp; REWARD SISWA</h2>
            <p class="text-xs text-neutral-600">Periode: {{ \Carbon\Carbon::parse($filters['dari'])->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($filters['sampai'])->translatedFormat('d F Y') }}</p>
        </div>
    </div>

    <!-- Header Layar -->
    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Rekap Buku Poin Siswa</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Ambang aktif: <strong class="text-amber-600">SP 1 &ge; {{ $thresholds['sp1'] }}</strong> &bull;
                <strong class="text-orange-600">SP 2 &ge; {{ $thresholds['sp2'] }}</strong> &bull;
                <strong class="text-rose-600">SP 3 &ge; {{ $thresholds['sp3'] }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($isAdmin)
                <a href="{{ route('admin.master-poin') }}" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-xs font-semibold hover:bg-neutral-50">
                    Atur Master &amp; Ambang SP
                </a>
            @endif
            <a href="{{ route($exportRouteName, request()->query()) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                Export Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-semibold cursor-pointer">
                Cetak (F4)
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="no-print px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- Filter -->
    <form method="GET" class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs items-end">
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Cari Siswa / Uraian</label>
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama / NIS / uraian..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Kelas</label>
            <select name="kelas_id" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($filters['kelas_id'] === (string) $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Jenis</label>
            <select name="jenis" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua</option>
                <option value="pelanggaran" @selected($filters['jenis'] === 'pelanggaran')>Pelanggaran</option>
                <option value="reward" @selected($filters['jenis'] === 'reward')>Reward</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Dari Tanggal</label>
            <input type="date" name="dari" value="{{ $filters['dari'] }}" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai" value="{{ $filters['sampai'] }}" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-accent-600 hover:bg-accent-700 text-white font-semibold cursor-pointer">
            Terapkan Filter
        </button>
    </form>

    <!-- Ringkasan per Siswa -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Ringkasan Akumulasi Poin per Siswa</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/60 text-[11px] uppercase text-neutral-600 dark:text-neutral-300 border-b border-neutral-200 dark:border-neutral-800">
                    <tr>
                        <th class="px-4 py-2.5">No</th>
                        <th class="px-4 py-2.5">Nama Siswa</th>
                        <th class="px-4 py-2.5">Kelas</th>
                        <th class="px-4 py-2.5 text-center">Pelanggaran</th>
                        <th class="px-4 py-2.5 text-center">Reward</th>
                        <th class="px-4 py-2.5 text-center">Skor Bersih</th>
                        <th class="px-4 py-2.5 text-center">Status Peringatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($rekapSiswa as $idx => $s)
                        @php
                            $badgeClass = match ($s->warning['color']) {
                                'rose' => 'bg-rose-100 text-rose-800',
                                'orange' => 'bg-orange-100 text-orange-800',
                                'amber' => 'bg-amber-100 text-amber-800',
                                default => 'bg-emerald-100 text-emerald-800',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-2.5">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-semibold text-neutral-900 dark:text-white">{{ $s->siswa?->name ?? '-' }}</td>
                            <td class="px-4 py-2.5">{{ $s->siswa?->kelas?->nama ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-center font-bold text-rose-600">-{{ (int) $s->total_pelanggaran }}</td>
                            <td class="px-4 py-2.5 text-center font-bold text-emerald-600">+{{ (int) $s->total_reward }}</td>
                            <td class="px-4 py-2.5 text-center font-bold {{ $s->skor_bersih >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $s->skor_bersih > 0 ? '+' : '' }}{{ $s->skor_bersih }}
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">{{ $s->warning['label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-neutral-500">Belum ada data poin pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Detail -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Riwayat Lengkap Catatan Poin ({{ $records->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/60 text-[11px] uppercase text-neutral-600 dark:text-neutral-300 border-b border-neutral-200 dark:border-neutral-800">
                    <tr>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Siswa &amp; Kelas</th>
                        <th class="px-4 py-2.5">Jenis</th>
                        <th class="px-4 py-2.5">Uraian</th>
                        <th class="px-4 py-2.5 text-center">Poin</th>
                        <th class="px-4 py-2.5">Pencatat</th>
                        @if ($isAdmin)
                            <th class="no-print px-4 py-2.5 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($records as $row)
                        <tr>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $row->tanggal?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $row->siswa?->name ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $row->kelas?->nama ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $row->jenis === 'reward' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $row->jenis === 'reward' ? 'Reward' : 'Pelanggaran' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-neutral-900 dark:text-white">{{ $row->judul }}</div>
                                @if ($row->keterangan)
                                    <div class="text-[11px] text-neutral-500">{{ $row->keterangan }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center font-bold {{ $row->jenis === 'reward' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $row->jenis === 'reward' ? '+' : '-' }}{{ $row->poin }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $row->pencatat?->name ?? '-' }}</td>
                            @if ($isAdmin)
                                <td class="no-print px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('admin.buku-poin.destroy', $row->id) }}" onsubmit="return confirm('Hapus catatan poin ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAdmin ? 7 : 6 }}" class="px-4 py-6 text-center text-neutral-500">Belum ada riwayat catatan poin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
