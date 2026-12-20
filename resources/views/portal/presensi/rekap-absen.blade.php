@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')

    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route($filterRoute) }}" class="flex flex-wrap items-end gap-3">
            <div class="w-48">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <select name="kelas_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelas->id === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Bulan</label>
                <input type="month" name="bulan" value="{{ $bulan }}" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <div class="flex items-center gap-2">
            <a
                href="{{ route($exportRoute, ['kelas_id' => $selectedKelas->id, 'bulan' => $bulan]) }}"
                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold"
            >
                Export Excel (.xlsx)
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold cursor-pointer"
            >
                Cetak F4
            </button>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">
                    Rekap Kehadiran Harian &mdash; Kelas {{ $selectedKelas->nama }}
                </h2>
                <p class="text-xs text-neutral-500">
                    Periode: <strong>{{ $bulanLabel }}</strong> &bull; Sumber: Guru Piket &bull; Keterangan: <strong>H</strong> = Hadir (<span class="font-bold">.</span> saat cetak/export), <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alpa
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse border border-neutral-300 dark:border-neutral-700">
                <thead>
                    <tr class="bg-neutral-100 dark:bg-neutral-800">
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-2 w-8 text-center" rowspan="2">No</th>
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-2 text-left min-w-[180px]" rowspan="2">Nama Siswa</th>
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-2 w-10 text-center" rowspan="2">JK</th>
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center" colspan="{{ max(1, count($dates)) }}">
                            Tanggal ({{ $bulanLabel }})
                        </th>
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center" colspan="3">Jumlah</th>
                    </tr>
                    <tr class="bg-neutral-50 dark:bg-neutral-800/70">
                        @forelse ($dates as $d)
                            <th class="border border-neutral-300 dark:border-neutral-700 px-1 py-1 text-center w-7">{{ $d['day'] }}</th>
                        @empty
                            <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center text-neutral-400">Belum ada data</th>
                        @endforelse
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center w-8 bg-amber-50 text-amber-800">S</th>
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center w-8 bg-blue-50 text-blue-800">I</th>
                        <th class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center w-8 bg-rose-50 text-rose-800">A</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="{{ $row['A'] >= 3 ? 'bg-rose-50/40 dark:bg-rose-950/10' : '' }}">
                            <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1.5 text-center">{{ $row['no'] }}</td>
                            <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1.5 font-medium">
                                {{ $row['name'] }}
                            </td>
                            <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1.5 text-center">{{ $row['jk'] }}</td>
                            @forelse ($dates as $d)
                                @php
                                    $sym = $row['symbols'][$d['date']] ?? '';
                                    $symClass = match ($sym) {
                                        'S' => 'text-amber-700 font-bold bg-amber-50',
                                        'I' => 'text-blue-700 font-bold bg-blue-50',
                                        'A' => 'text-rose-700 font-bold bg-rose-50',
                                        '.' => 'text-emerald-700 font-black text-sm leading-none',
                                        default => 'text-neutral-300',
                                    };
                                @endphp
                                <td class="border border-neutral-300 dark:border-neutral-700 px-1 py-1 text-center {{ $symClass }}">
                                    @if ($sym === '.')
                                        <span class="print:hidden text-xs font-bold">H</span><span class="hidden print:inline">.</span>
                                    @else
                                        {{ $sym }}
                                    @endif
                                </td>
                            @empty
                                <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1 text-center text-neutral-400">-</td>
                            @endforelse
                            <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1.5 text-center font-semibold">{{ $row['S'] ?: '' }}</td>
                            <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1.5 text-center font-semibold">{{ $row['I'] ?: '' }}</td>
                            <td class="border border-neutral-300 dark:border-neutral-700 px-2 py-1.5 text-center font-bold text-rose-700">{{ $row['A'] ?: '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 7 + count($dates) }}" class="border border-neutral-300 px-4 py-8 text-center text-neutral-500">
                                Belum ada siswa aktif pada kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
