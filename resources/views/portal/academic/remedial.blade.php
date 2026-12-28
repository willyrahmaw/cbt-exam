@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')

    <div class="space-y-6">
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 space-y-3">
        <form method="GET" action="{{ route("{$routePrefix}.remedial") }}" class="flex flex-wrap items-end gap-3">
            @if ($isWaka && $tingkatOptions->count() > 1)
                <div class="w-36">
                    <label class="block text-xs font-semibold text-neutral-500 mb-1">Jenjang</label>
                    <select name="tingkat" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                        <option value="">Semua Jenjang</option>
                        @foreach ($tingkatOptions as $t)
                            <option value="{{ $t }}" @selected($selectedTingkat === (string) $t)>Tingkat {{ $t }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <select name="kelas_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    @if ($kelasList->count() > 1)
                        <option value="0">Semua Kelas</option>
                    @endif
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelasId === (int) $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-52">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Mata Pelajaran</label>
                <select name="mapel_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="0">Semua Mapel</option>
                    @foreach ($mapels as $m)
                        <option value="{{ $m->id }}" @selected($selectedMapelId === (int) $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Semester</label>
                <select name="semester" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="1(Ganjil)" @selected($semester === '1(Ganjil)')>1 (Ganjil)</option>
                    <option value="2(Genap)" @selected($semester === '2(Genap)')>2 (Genap)</option>
                </select>
            </div>
            <div class="w-32">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Tahun</label>
                <select name="tahun_pelajaran" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    @foreach ($tahunPelajaranOptions as $yr)
                        <option value="{{ $yr }}" @selected($tahunPelajaran === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Dasar Nilai</label>
                <select name="metric" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="nilai_rapor" @selected($metric === 'nilai_rapor')>Nilai Rapor</option>
                    <option value="na_sas" @selected($metric === 'na_sas')>Nilai Murni SAS</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
            <a
                href="{{ route("{$routePrefix}.remedial.export", request()->query()) }}"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"
            >
                Export Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <!-- KPI Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-rose-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Total Kasus Remedial</div>
            <div class="text-2xl font-black text-rose-600 mt-1 tabular-nums">{{ $stats['total_kasus'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-amber-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Siswa Terdampak</div>
            <div class="text-2xl font-black text-amber-600 mt-1 tabular-nums">{{ $stats['siswa_terdampak'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-indigo-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Mapel Terbanyak Remedial</div>
            <div class="text-sm font-black text-indigo-700 dark:text-indigo-300 mt-1.5 truncate" title="{{ $stats['mapel_terbanyak'] }}">
                {{ $stats['mapel_terbanyak'] }}
            </div>
            @if ($stats['mapel_terbanyak_count'] > 0)
                <div class="text-[11px] text-neutral-400">{{ $stats['mapel_terbanyak_count'] }} kasus</div>
            @endif
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-neutral-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Rata-rata Kekurangan</div>
            <div class="text-2xl font-black text-neutral-800 dark:text-neutral-200 mt-1 tabular-nums">
                {{ $stats['total_kasus'] > 0 ? '-'.number_format((float) $stats['avg_selisih'], 2, ',', '.') : '-' }}
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Remedial -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="font-bold text-base text-neutral-900 dark:text-white">Daftar Siswa di Bawah KKTP (Perlu Remedial)</h2>
            <p class="text-xs text-neutral-500 mt-0.5">
                Dasar: <strong>{{ $metric === 'na_sas' ? 'Nilai Murni SAS' : 'Nilai Rapor' }}</strong>
                &bull; Semester <strong>{{ $semester }}</strong>
                &bull; Tahun Pelajaran <strong>{{ $tahunPelajaran }}</strong>
            </p>
        </div>
        <x-table-toolbar :paginator="$rows" :action="route($routePrefix.'.remedial')" placeholder="Cari nama, NIS, kelas, mapel, guru..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">No</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 whitespace-nowrap">NIS / NISN</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[160px]">Nama Siswa</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Mata Pelajaran</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Guru Pengampu</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Nilai</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">KKTP</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $idx => $row)
                        @php $rowNo = ($rows instanceof \Illuminate\Pagination\LengthAwarePaginator ? $rows->firstItem() : 1) + $idx; @endphp
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/40">
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $rowNo }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-mono text-xs whitespace-nowrap">
                                {{ ($row['nis'] ?? '') !== '' && $row['nis'] !== '-' ? $row['nis'] : '-' }}
                                @if (isset($row['nomor_induk']))
                                    <span class="text-neutral-400">/</span>
                                    {{ $row['nomor_induk'] !== '' && $row['nomor_induk'] !== '-' ? $row['nomor_induk'] : '-' }}
                                @endif
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $row['name'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center whitespace-nowrap">{{ $row['kelas_nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800">{{ $row['mapel_nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-neutral-600 dark:text-neutral-300">{{ $row['guru_nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black text-rose-600 tabular-nums">
                                {{ number_format((float) $row['score'], 2, ',', '.') }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center tabular-nums">
                                {{ number_format((float) $row['kktp'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px] tabular-nums">
                                    -{{ number_format((float) $row['selisih'], 2, ',', '.') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-neutral-500">
                                Tidak ada siswa di bawah KKTP untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rows instanceof \Illuminate\Pagination\LengthAwarePaginator && $rows->hasPages())
            <div class="no-print px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
    </div>
@endsection
