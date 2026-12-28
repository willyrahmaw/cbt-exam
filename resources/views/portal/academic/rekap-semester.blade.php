@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')
    <div class="space-y-6">
    @php
        $maxSemester = $maxSemester ?? 6;
        $nrMode = $nrMode ?? '1-6';
    @endphp
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 flex flex-wrap items-end justify-between gap-4">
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
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Rentang Semester</label>
                <select name="nr_mode" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm cursor-pointer">
                    <option value="1-6" @selected($nrMode === '1-6')>Semester 1–6</option>
                    <option value="1-5" @selected($nrMode === '1-5')>Semester 1–5</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <div class="flex items-center gap-2">
            @if ($selectedMapelId > 0)
                <a href="{{ route("{$routePrefix}.export-semester", ['kelas_id' => $selectedKelas->id, 'mapel_id' => $selectedMapelId, 'nr_mode' => $nrMode]) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                    Export Excel (.xlsx)
                </a>
            @endif
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
    </div>

    <details class="no-print rounded-2xl border border-sky-200 dark:border-sky-800/60 bg-sky-50/70 dark:bg-sky-950/25 text-xs text-neutral-700 dark:text-neutral-200">
        <summary class="px-4 py-3 font-bold text-sky-800 dark:text-sky-300 cursor-pointer select-none flex items-center justify-between gap-2">
            <span>Cara Penghitungan Rata-rata NR (Semester {{ $nrMode }})</span>
            <span class="text-[11px] font-normal text-sky-600 dark:text-sky-400">Klik untuk buka / tutup</span>
        </summary>
        <div class="px-4 pb-3.5 pt-2 border-t border-sky-200/70 dark:border-sky-800/50 space-y-1.5 leading-relaxed">
            @if ($nrMode === '1-5')
                <p><strong>Rumus:</strong> <code>Rata-rata NR = (Sem 1 + Sem 2 + Sem 3 + Sem 4 + Sem 5) ÷ jumlah semester terisi (maks. 5)</code>. Kolom <strong>Sem 6 tidak dihitung</strong>.</p>
                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Contoh: <code>[80, 81, 82, 83, 84]</code> &rarr; <code>410 ÷ 5 = </code><strong>82,00</strong>.</p>
            @else
                <p><strong>Rumus:</strong> <code>Rata-rata NR = (Sem 1 + Sem 2 + Sem 3 + Sem 4 + Sem 5 + Sem 6) ÷ jumlah semester terisi (maks. 6)</code>.</p>
                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Contoh: <code>[80, 81, 82, 83, 84, 98]</code> &rarr; <code>508 ÷ 6 = 84,6666...</code> &rarr; <strong>84,66</strong> (2 angka di belakang koma <strong>tanpa pembulatan</strong>).</p>
            @endif
            <p class="text-[11px] text-neutral-500">Filter ini hanya memengaruhi tampilan &amp; Export Excel halaman ini (tidak mengubah data Nilai Ijazah tersimpan).</p>
        </div>
    </details>

    @php
        $selectedMapel = $mapels->firstWhere('id', $selectedMapelId);
    @endphp
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-base text-neutral-900 dark:text-white tracking-tight">
                    Rekapitulasi Nilai Rapor Semester 1–{{ $maxSemester }}
                </h2>
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-neutral-600 dark:text-neutral-300">
                    <span>Mata Pelajaran: <strong>{{ $selectedMapel?->nama ?? '-' }}</strong></span>
                    <span class="text-neutral-300 dark:text-neutral-700">&bull;</span>
                    <span>Kelas: <strong>{{ $selectedKelas->nama }}</strong></span>
                    <span class="text-neutral-300 dark:text-neutral-700">&bull;</span>
                    <span>Dasar NR: <strong>Semester 1 s.d. {{ $maxSemester }}</strong></span>
                </div>
            </div>
            <div class="no-print text-[11px] font-semibold text-neutral-500 dark:text-neutral-400">
                Keperluan Olah Nilai Ijazah &amp; Pendaftaran TKAD
            </div>
        </div>
        <x-table-toolbar :paginator="$rows" :action="route($routePrefix.'.rekap-semester')" placeholder="Cari nama, NIS, atau NISN siswa..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">No</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 whitespace-nowrap">NIS / NISN</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Nama Siswa</th>
                        @for ($s = 1; $s <= $maxSemester; $s++)
                            <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Sem {{ $s }}</th>
                        @endfor
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-emerald-50 dark:bg-emerald-950/30">Rata-rata NR ({{ $nrMode }})</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['no'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-mono text-xs whitespace-nowrap">
                                {{ ($row['nis'] ?? '') !== '' && $row['nis'] !== '-' ? $row['nis'] : '-' }}
                                <span class="text-neutral-400">/</span>
                                {{ ($row['nomor_induk'] ?? '') !== '' && $row['nomor_induk'] !== '-' ? $row['nomor_induk'] : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $row['name'] }}</td>
                            @for ($s = 1; $s <= $maxSemester; $s++)
                                <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['semesters'][$s] ?? '-' }}</td>
                            @endfor
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black text-emerald-600">{{ $row['nr_rata'] !== null ? number_format((float) $row['nr_rata'], 2, ',', '.') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $maxSemester }}" class="px-4 py-8 text-center text-neutral-500">Belum ada data siswa.</td>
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
