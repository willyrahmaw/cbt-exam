@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')

    <div class="space-y-6">
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route("{$routePrefix}.perbandingan-kelas") }}" class="flex flex-wrap items-end gap-3">
            <div class="w-40">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Jenjang / Tingkat</label>
                <select name="tingkat" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    @foreach ($tingkatOptions as $t)
                        <option value="{{ $t }}" @selected($selectedTingkat === (string) $t)>Tingkat {{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-56">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Mata Pelajaran</label>
                <select name="mapel_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="0">Semua Mata Pelajaran</option>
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

        <div class="flex items-center gap-2">
            <a
                href="{{ route("{$routePrefix}.perbandingan-kelas.export", request()->query()) }}"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"
            >
                Export Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <!-- KPI Ringkasan Jenjang -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-primary"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Rata-rata Tingkat {{ $selectedTingkat }}</div>
            <div class="text-2xl font-black text-primary mt-1 tabular-nums">
                {{ $summary['jenjang_avg'] !== null ? number_format((float) $summary['jenjang_avg'], 2, ',', '.') : '-' }}
            </div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Kelas Tertinggi</div>
            <div class="text-xl font-black text-emerald-600 mt-1">{{ $summary['kelas_tertinggi'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-rose-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Kelas Perlu Perhatian</div>
            <div class="text-xl font-black text-rose-600 mt-1">{{ $summary['kelas_terendah'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Ketuntasan Jenjang</div>
            <div class="text-2xl font-black text-sky-600 mt-1 tabular-nums">
                {{ $summary['jenjang_ketuntasan'] !== null ? $summary['jenjang_ketuntasan'].'%' : '-' }}
            </div>
        </div>
    </div>

    <!-- Grafik Bar Perbandingan Antar Kelas -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-3">
        <div>
            <h2 class="font-bold text-base text-neutral-900 dark:text-white">Grafik Perbandingan Rata-rata Nilai — Tingkat {{ $selectedTingkat }}</h2>
            <p class="text-xs text-neutral-500 mt-0.5">
                @php $selectedMapel = $mapels->firstWhere('id', $selectedMapelId); @endphp
                {{ $selectedMapel ? 'Mata Pelajaran: '.$selectedMapel->nama : 'Semua Mata Pelajaran' }}
                &bull; Semester {{ $semester }} &bull; Tahun Pelajaran {{ $tahunPelajaran }}
            </p>
        </div>

        <div class="space-y-3 pt-2">
            @forelse ($allRows as $row)
                @php
                    $avgVal = $row['avg'] !== null ? (float) $row['avg'] : 0;
                    $barColor = match (true) {
                        $row['ketuntasan'] === null => 'bg-neutral-300',
                        $row['ketuntasan'] >= 85 => 'bg-emerald-500',
                        $row['ketuntasan'] >= 70 => 'bg-sky-500',
                        default => 'bg-amber-500',
                    };
                @endphp
                <div class="grid grid-cols-12 items-center gap-3 text-xs">
                    <div class="col-span-3 sm:col-span-2 font-bold text-neutral-800 dark:text-neutral-200 truncate">
                        {{ $row['kelas_nama'] }}
                    </div>
                    <div class="col-span-6 sm:col-span-8">
                        <div class="w-full h-5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden border border-neutral-200 dark:border-neutral-700">
                            <div
                                class="h-full {{ $barColor }} transition-all duration-300"
                                style="width: {{ max(0, min(100, $avgVal)) }}%"
                            ></div>
                        </div>
                    </div>
                    <div class="col-span-3 sm:col-span-2 text-right font-black tabular-nums text-neutral-900 dark:text-white">
                        {{ $row['avg'] !== null ? number_format((float) $row['avg'], 2, ',', '.') : '-' }}
                    </div>
                </div>
            @empty
                <p class="text-xs text-neutral-500 text-center py-6">Belum ada data kelas pada jenjang ini.</p>
            @endforelse
        </div>
    </div>

    <!-- Tabel Detail Perbandingan -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h3 class="font-bold text-sm text-neutral-900 dark:text-white">Tabel Evaluasi Nilai Antar Kelas</h3>
        </div>
        <x-table-toolbar :paginator="$rows" :action="route($routePrefix.'.perbandingan-kelas')" placeholder="Cari kelas atau wali kelas..." :default-per-page="10" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Wali Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Jml Siswa</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-sky-50 dark:bg-sky-950/30">Rata-rata</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Tertinggi</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Terendah</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Tuntas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Remedial</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">% Ketuntasan</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">vs Jenjang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/40">
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-bold">{{ $row['kelas_nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-neutral-600 dark:text-neutral-300">{{ $row['wali_kelas'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center tabular-nums">{{ $row['jumlah_siswa'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black tabular-nums">
                                {{ $row['avg'] !== null ? number_format((float) $row['avg'], 2, ',', '.') : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center tabular-nums">
                                {{ $row['max'] !== null ? number_format((float) $row['max'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center tabular-nums">
                                {{ $row['min'] !== null ? number_format((float) $row['min'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center text-emerald-700 font-bold tabular-nums">{{ $row['tuntas'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center text-rose-600 font-bold tabular-nums">{{ $row['remedial'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold tabular-nums">
                                {{ $row['ketuntasan'] !== null ? $row['ketuntasan'].'%' : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold tabular-nums">
                                @if ($row['delta'] !== null)
                                    <span class="{{ $row['delta'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $row['delta'] >= 0 ? '+' : '' }}{{ number_format((float) $row['delta'], 2, ',', '.') }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-neutral-500">Belum ada data kelas.</td>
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
