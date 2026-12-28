@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')

    <div class="space-y-6">
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 space-y-3">
        <form method="GET" action="{{ route("{$routePrefix}.progres-nilai") }}" class="flex flex-wrap items-end gap-3">
            @if ($tingkatOptions->count() > 1)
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
            <div class="w-40">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <select name="kelas_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="0">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelasId === (int) $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-48">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Mata Pelajaran</label>
                <select name="mapel_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="0">Semua Mapel</option>
                    @foreach ($mapels as $m)
                        <option value="{{ $m->id }}" @selected($selectedMapelId === (int) $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-32">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Semester</label>
                <select name="semester" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="1(Ganjil)" @selected($semester === '1(Ganjil)')>1 (Ganjil)</option>
                    <option value="2(Genap)" @selected($semester === '2(Genap)')>2 (Genap)</option>
                </select>
            </div>
            <div class="w-28">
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
            <div class="w-40">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                    <option value="incomplete" @selected($statusFilter === 'incomplete')>Belum &amp; Sebagian</option>
                    <option value="belum" @selected($statusFilter === 'belum')>Belum Input</option>
                    <option value="sebagian" @selected($statusFilter === 'sebagian')>Sebagian</option>
                    <option value="selesai" @selected($statusFilter === 'selesai')>Selesai</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
            <a
                href="{{ route("{$routePrefix}.progres-nilai.export", request()->query()) }}"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"
            >
                Export Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <!-- KPI Ringkasan & Progress Bar Keseluruhan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-primary"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Total Kelas &times; Mapel</div>
            <div class="text-2xl font-black text-primary mt-1 tabular-nums">{{ $stats['total_pasangan'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Selesai Lengkap</div>
            <div class="text-2xl font-black text-emerald-600 mt-1 tabular-nums">{{ $stats['selesai'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-amber-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Terisi Sebagian</div>
            <div class="text-2xl font-black text-amber-600 mt-1 tabular-nums">{{ $stats['sebagian'] }}</div>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 pt-5 shadow-xs">
            <div class="absolute inset-x-0 top-0 h-1 bg-rose-500"></div>
            <div class="text-[11px] font-semibold text-neutral-500">Belum Input</div>
            <div class="text-2xl font-black text-rose-600 mt-1 tabular-nums">{{ $stats['belum'] }}</div>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 space-y-2">
        <div class="flex items-center justify-between text-xs font-bold">
            <span class="text-neutral-700 dark:text-neutral-200">Kesiapan Input Nilai Keseluruhan</span>
            <span class="text-emerald-600 tabular-nums">{{ $stats['percent_selesai'] }}% Selesai</span>
        </div>
        <div class="w-full h-3 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden border border-neutral-200 dark:border-neutral-700">
            <div class="h-full bg-emerald-500 transition-all duration-300" style="width: {{ max(0, min(100, (float) $stats['percent_selesai'])) }}%"></div>
        </div>
    </div>

    <!-- Tabel Checklist -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="font-bold text-base text-neutral-900 dark:text-white">Checklist Progres Input Nilai per Kelas &amp; Mata Pelajaran</h2>
            <p class="text-xs text-neutral-500 mt-0.5">
                Dasar: <strong>{{ $metric === 'na_sas' ? 'Nilai Murni SAS' : 'Nilai Rapor' }}</strong>
                &bull; Semester <strong>{{ $semester }}</strong>
                &bull; Tahun Pelajaran <strong>{{ $tahunPelajaran }}</strong>
                &bull; Urutan: yang belum selesai tampil paling atas.
            </p>
        </div>
        <x-table-toolbar :paginator="$rows" :action="route($routePrefix.'.progres-nilai')" placeholder="Cari kelas, mapel, atau guru..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">No</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Mata Pelajaran</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Guru Pengampu</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Terisi / Siswa</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Kosong</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[130px]">Progres</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $idx => $row)
                        @php
                            $badgeClass = match ($row['status']) {
                                'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'sebagian' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                            $badgeText = match ($row['status']) {
                                'selesai' => 'Selesai',
                                'sebagian' => 'Sebagian',
                                default => 'Belum Input',
                            };
                            $barClass = match ($row['status']) {
                                'selesai' => 'bg-emerald-500',
                                'sebagian' => 'bg-amber-500',
                                default => 'bg-rose-400',
                            };
                        @endphp
                        @php $rowNo = ($rows instanceof \Illuminate\Pagination\LengthAwarePaginator ? $rows->firstItem() : 1) + $idx; @endphp
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/40">
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $rowNo }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-bold whitespace-nowrap">{{ $row['kelas_nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $row['mapel_nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 {{ $row['has_gradebook'] ? 'text-neutral-700 dark:text-neutral-300' : 'text-neutral-400 italic' }}">
                                {{ $row['guru_nama'] }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center tabular-nums font-bold">
                                {{ $row['terisi'] }} / {{ $row['total_siswa'] }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center tabular-nums {{ $row['kosong'] > 0 ? 'text-rose-600 font-bold' : 'text-neutral-400' }}">
                                {{ $row['kosong'] }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                        <div class="h-full {{ $barClass }}" style="width: {{ max(0, min(100, (float) $row['percent'])) }}%"></div>
                                    </div>
                                    <span class="w-10 text-right text-[11px] font-bold tabular-nums">{{ $row['percent'] }}%</span>
                                </div>
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full border text-[10.5px] font-bold {{ $badgeClass }}">
                                    {{ $badgeText }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-neutral-500">
                                Tidak ada data kelas / mapel yang sesuai filter.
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
