@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')
    <div class="space-y-6">
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route("{$routePrefix}.{$activeTab}") }}" class="flex flex-wrap items-end gap-3">
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <x-searchable-select name="kelas_id" placeholder="Pilih Kelas" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelas->id === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <div class="w-48">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Semester</label>
                <x-searchable-select name="semester" placeholder="Pilih Semester" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    <option value="1(Ganjil)" @selected($semester === '1(Ganjil)')>1 (Ganjil) — ASAS</option>
                    <option value="2(Genap)" @selected($semester === '2(Genap)')>2 (Genap) — ASAT</option>
                </x-searchable-select>
            </div>
            <div class="w-36">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Tahun Pelajaran</label>
                <x-searchable-select name="tahun_pelajaran" placeholder="Pilih Tahun" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($tahunPelajaranOptions as $yearOption)
                        <option value="{{ $yearOption }}" @selected($tahunPelajaran === $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            @if (\Illuminate\Support\Facades\Route::has("{$routePrefix}.piagam-ranking"))
                <a href="{{ route("{$routePrefix}.piagam-ranking", ['kelas_id' => $selectedKelas->id, 'semester' => $semester, 'tahun_pelajaran' => $tahunPelajaran, 'metric' => $metric]) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">
                    Cetak Piagam 10 Besar
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has("{$routePrefix}.export-arsip-zip"))
                <a href="{{ route("{$routePrefix}.export-arsip-zip", ['kelas' => $selectedKelas->id]) }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                    Arsip ZIP Kelas
                </a>
            @endif
            <a href="{{ route("{$routePrefix}.export-matrix", ['kelas_id' => $selectedKelas->id, 'semester' => $semester, 'tahun_pelajaran' => $tahunPelajaran, 'metric' => $metric]) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                Export Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="font-bold text-base">{{ $pageTitle }} — Kelas {{ $selectedKelas->nama }}</h2>
            <p class="text-xs text-neutral-500">Semester {{ $semester }} • Tahun Pelajaran {{ $tahunPelajaran }}</p>
        </div>
        <x-table-toolbar :paginator="$rows" :action="route($routePrefix.'.'.$activeTab)" placeholder="Cari nama atau NIS siswa..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-700 dark:text-neutral-200">
                    <tr>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">No</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 whitespace-nowrap">NIS / NISN</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[180px]">Nama Siswa</th>
                        @foreach ($mapels as $m)
                            <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center" title="{{ $m->nama }}">
                                {{ $m->kode ?: \Illuminate\Support\Str::limit($m->nama, 10) }}
                            </th>
                        @endforeach
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-blue-50/70 dark:bg-blue-950/30">Jumlah</th>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-emerald-50/70 dark:bg-emerald-950/30">Rata-rata</th>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Rank</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/40">
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['no'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-mono text-xs whitespace-nowrap">
                                {{ ($row['nis'] ?? '') !== '' && $row['nis'] !== '-' ? $row['nis'] : '-' }}
                                <span class="text-neutral-400">/</span>
                                {{ ($row['nomor_induk'] ?? '') !== '' && $row['nomor_induk'] !== '-' ? $row['nomor_induk'] : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $row['name'] }}</td>
                            @foreach ($mapels as $m)
                                <td class="px-2 py-2 border border-neutral-200 dark:border-neutral-800 text-center">
                                    {{ $row['scores'][$m->id] !== null ? $row['scores'][$m->id] : '-' }}
                                </td>
                            @endforeach
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $row['sum'] !== null ? number_format((float) $row['sum'], 0, ',', '.') : '-' }}</td>
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold text-emerald-600">{{ $row['avg'] !== null ? number_format((float) $row['avg'], 2, ',', '.') : '-' }}</td>
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $row['rank'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $mapels->count() }}" class="px-4 py-8 text-center text-neutral-500">Belum ada data siswa di kelas ini.</td>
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
