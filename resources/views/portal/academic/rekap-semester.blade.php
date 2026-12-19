@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route("{$routePrefix}.rekap-semester") }}" class="flex flex-wrap items-end gap-3">
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <x-searchable-select name="kelas_id" placeholder="Pilih Kelas" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelas->id === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <div class="w-60">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Mata Pelajaran</label>
                <x-searchable-select name="mapel_id" placeholder="Pilih Mapel" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($mapels as $m)
                        <option value="{{ $m->id }}" @selected($selectedMapelId === $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <div class="flex items-center gap-2">
            @if ($selectedMapelId > 0)
                <a href="{{ route("{$routePrefix}.export-semester", ['kelas_id' => $selectedKelas->id, 'mapel_id' => $selectedMapelId]) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                    Export TKAD / Ijazah (CSV)
                </a>
            @endif
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="font-bold text-base">Rekap Nilai Rapor Semester 1 s.d. 6 — Kelas {{ $selectedKelas->nama }}</h2>
            <p class="text-xs text-neutral-500">Digunakan untuk olah Nilai Ijazah &amp; pendaftaran TKAD.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">No</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">NIS</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Nama Siswa</th>
                        @for ($s = 1; $s <= 6; $s++)
                            <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Sem {{ $s }}</th>
                        @endfor
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-emerald-50 dark:bg-emerald-950/30">Rata-rata NR</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['no'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-mono">{{ $row['nomor_induk'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $row['name'] }}</td>
                            @for ($s = 1; $s <= 6; $s++)
                                <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['semesters'][$s] ?? '-' }}</td>
                            @endfor
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black text-emerald-600">{{ $row['nr_rata'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-neutral-500">Belum ada data siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
