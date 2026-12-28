@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')
    <div class="space-y-6">
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-neutral-100 dark:border-neutral-800">
            <div class="inline-flex rounded-xl bg-neutral-100 dark:bg-neutral-800 p-1 text-xs font-bold">
                <a
                    href="{{ route("{$routePrefix}.nilai-ijazah", ['kelas_id' => $selectedKelas->id, 'tahun_pelajaran' => $tahunPelajaran, 'mode' => 'leger']) }}"
                    class="px-3.5 py-1.5 rounded-lg transition {{ $mode === 'leger' ? 'bg-white dark:bg-neutral-900 text-blue-600 shadow-xs' : 'text-neutral-600 dark:text-neutral-300' }}"
                >
                    Rekap Semua Mapel (Nilai Ijazah)
                </a>
                <a
                    href="{{ route("{$routePrefix}.nilai-ijazah", ['kelas_id' => $selectedKelas->id, 'tahun_pelajaran' => $tahunPelajaran, 'mode' => 'detail', 'mapel_id' => $selectedMapelId]) }}"
                    class="px-3.5 py-1.5 rounded-lg transition {{ $mode === 'detail' ? 'bg-white dark:bg-neutral-900 text-blue-600 shadow-xs' : 'text-neutral-600 dark:text-neutral-300' }}"
                >
                    {{ $canEditIjazah ? 'Olah / Input Per Mapel' : 'Rincian Per Mapel' }}
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (\Illuminate\Support\Facades\Route::has("{$routePrefix}.nilai-ijazah.cetak-skl"))
                    <a
                        href="{{ route("{$routePrefix}.nilai-ijazah.cetak-skl", ['kelas_id' => $selectedKelas->id, 'tahun_pelajaran' => $tahunPelajaran]) }}"
                        target="_blank"
                        class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold"
                    >
                        Cetak SKL 1 Kelas
                    </a>
                @endif
                @if (\Illuminate\Support\Facades\Route::has("{$routePrefix}.nilai-ijazah.skl-arsip"))
                    <a
                        href="{{ route("{$routePrefix}.nilai-ijazah.skl-arsip", ['kelas_id' => $selectedKelas->id, 'tahun_pelajaran' => $tahunPelajaran]) }}"
                        class="px-3.5 py-2 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 text-xs font-bold"
                    >
                        Arsip SKL
                    </a>
                @endif
                <a
                    href="{{ route("{$routePrefix}.export-ijazah", ['kelas_id' => $selectedKelas->id, 'tahun_pelajaran' => $tahunPelajaran, 'mode' => $mode, 'mapel_id' => $mode === 'detail' ? $selectedMapelId : 0, 'nr_mode' => $nrMode]) }}"
                    class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold"
                >
                    Export Excel (.xlsx)
                </a>
                <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                    Cetak
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route("{$routePrefix}.nilai-ijazah") }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <x-searchable-select name="kelas_id" placeholder="Pilih Kelas" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelas->id === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            @if ($mode === 'detail')
                <div class="w-60">
                    <label class="block text-xs font-semibold text-neutral-500 mb-1">Mata Pelajaran</label>
                    <x-searchable-select name="mapel_id" placeholder="Pilih Mapel" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                        @foreach ($mapels as $m)
                            <option value="{{ $m->id }}" @selected($selectedMapelId === $m->id)>{{ $m->nama }}</option>
                        @endforeach
                    </x-searchable-select>
                </div>
            @endif
            <div class="w-36">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Tahun Pelajaran</label>
                <x-searchable-select name="tahun_pelajaran" placeholder="Pilih Tahun" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($tahunPelajaranOptions as $yearOption)
                        <option value="{{ $yearOption }}" @selected($tahunPelajaran === $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <div class="w-40">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Rentang NR</label>
                <select name="nr_mode" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold cursor-pointer">
                    <option value="1-6" @selected($nrMode === '1-6')>Semester 1–6</option>
                    <option value="1-5" @selected($nrMode === '1-5')>Semester 1–5</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        @if ($nrMode === '1-5')
            <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2">
                Filter aktif: <strong>Sem 1–5</strong> — Kolom S6 tidak dihitung pada tampilan &amp; perhitungan NR (data S6 tetap tersimpan).
            </div>
        @endif

        <details class="no-print rounded-xl border border-sky-200 dark:border-sky-800/60 bg-sky-50/70 dark:bg-sky-950/25 text-xs text-neutral-700 dark:text-neutral-200">
            <summary class="px-3.5 py-2.5 font-bold text-sky-800 dark:text-sky-300 cursor-pointer select-none flex items-center justify-between gap-2">
                <span>Cara Penghitungan Nilai Ijazah ({{ $nrModeLabel }})</span>
                <span class="text-[11px] font-normal text-sky-600 dark:text-sky-400">Klik untuk buka / tutup</span>
            </summary>
            <div class="px-3.5 pb-3.5 pt-2 border-t border-sky-200/70 dark:border-sky-800/50 grid grid-cols-1 md:grid-cols-3 gap-3 leading-relaxed">
                <div class="p-2.5 rounded-lg bg-white/80 dark:bg-neutral-900/60 border border-sky-100 dark:border-sky-900/50">
                    <div class="font-bold text-neutral-900 dark:text-white mb-1">1. Rata-rata Rapor (NR)</div>
                    @if ($nrMode === '1-5')
                        <p><code>NR = (S1 + S2 + S3 + S4 + S5) ÷ jumlah terisi (maks. 5)</code></p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-300 mt-1">Kolom <strong>S6 tidak dihitung</strong>, namun datanya tetap tersimpan.</p>
                    @else
                        <p><code>NR = (S1 + S2 + S3 + S4 + S5 + S6) ÷ jumlah terisi (maks. 6)</code></p>
                        <p class="text-[11px] text-neutral-500 mt-1">Hanya semester yang sudah terisi yang menjadi pembagi.</p>
                    @endif
                </div>
                <div class="p-2.5 rounded-lg bg-white/80 dark:bg-neutral-900/60 border border-sky-100 dark:border-sky-900/50">
                    <div class="font-bold text-neutral-900 dark:text-white mb-1">2. Asesmen Sekolah (AS)</div>
                    <p>&bull; Jika <strong>Ada UP</strong> (praktik): <code>AS = (UT + UP) ÷ 2</code></p>
                    <p class="mt-0.5">&bull; Jika <strong>tanpa UP</strong>: <code>AS = UT</code></p>
                </div>
                <div class="p-2.5 rounded-lg bg-white/80 dark:bg-neutral-900/60 border border-sky-100 dark:border-sky-900/50">
                    <div class="font-bold text-neutral-900 dark:text-white mb-1">3. Nilai Ijazah (NI)</div>
                    <p><code>NI = (60% × NR) + (40% × AS)</code></p>
                    <p class="text-[11px] text-neutral-500 mt-1">
                        Contoh: NR {{ $nrMode === '1-5' ? '80,00' : '83,00' }}, AS 90,00 &rarr; NI <strong>{{ $nrMode === '1-5' ? '84,00' : '85,80' }}</strong>
                    </p>
                </div>
            </div>
        </details>

        @if ($mode === 'detail' && $canEditIjazah && $selectedMapelId > 0)
            <div class="pt-3 border-t border-neutral-100 dark:border-neutral-800 flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route("{$routePrefix}.nilai-ijazah.pull-nr") }}">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                    <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                    <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                        Get NR Rapor {{ $nrModeLabel }}
                    </button>
                </form>

                @if ($ujians->isNotEmpty())
                    <form method="POST" action="{{ route("{$routePrefix}.nilai-ijazah.pull-cbt") }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                        <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                        <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                        <x-searchable-select name="ujian_id" placeholder="Pilih Ujian CBT" containerClass="relative w-56" buttonClass="w-full px-2.5 py-1.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs flex items-center justify-between text-left cursor-pointer">
                            @foreach ($ujians as $uj)
                                <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                            @endforeach
                        </x-searchable-select>
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                            Tarik UT dari CBT
                        </button>
                    </form>
                @endif

                <div class="w-full pt-2 border-t border-neutral-100 dark:border-neutral-800 flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route("{$routePrefix}.nilai-ijazah.template", ['kelas_id' => $selectedKelas->id, 'mapel_id' => $selectedMapelId, 'tahun_pelajaran' => $tahunPelajaran]) }}"
                        class="px-3 py-1.5 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold"
                    >
                        Download Template Excel
                    </a>
                    <form method="POST" action="{{ route("{$routePrefix}.nilai-ijazah.import") }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                        <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                        <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                        <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="text-xs text-neutral-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-neutral-100 file:text-neutral-700 hover:file:bg-neutral-200" />
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            Import Excel (S1–S6)
                        </button>
                    </form>
                </div>
            </div>
        @elseif (! $canEditIjazah)
            <div class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2">
                Mode <strong>Hanya Lihat / Cetak / Download</strong>. Perubahan Nilai Ijazah hanya dapat dilakukan oleh Admin atau Waka Akademik.
            </div>
        @endif
    </div>

    @if ($mode === 'leger')
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
                <h2 class="font-bold text-base">Rekap Nilai Ijazah Keseluruhan Mata Pelajaran — Kelas {{ $selectedKelas->nama }}</h2>
                <p class="text-xs text-neutral-500">Tahun Pelajaran {{ $tahunPelajaran }} • Rumus NI = (60% NR {{ $nrModeLabel }}) + (40% AS)</p>
            </div>
            <x-table-toolbar :paginator="$matrixRows" :action="route($routePrefix.'.nilai-ijazah')" placeholder="Cari nama atau NIS siswa..." :default-per-page="25" />
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/70">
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
                            <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-emerald-50/70 dark:bg-emerald-950/30">Rata-rata NI</th>
                            <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Rank</th>
                            @if (\Illuminate\Support\Facades\Route::has("{$routePrefix}.nilai-ijazah.cetak-skl"))
                                <th class="no-print px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">SKL</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($matrixRows as $row)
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
                                <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $row['sum'] ?? '-' }}</td>
                                <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black text-emerald-600">{{ $row['avg'] ?? '-' }}</td>
                                <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $row['rank'] ?? '-' }}</td>
                                @if (\Illuminate\Support\Facades\Route::has("{$routePrefix}.nilai-ijazah.cetak-skl"))
                                    <td class="no-print px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center">
                                        <a
                                            href="{{ route("{$routePrefix}.nilai-ijazah.cetak-skl", ['kelas_id' => $selectedKelas->id, 'tahun_pelajaran' => $tahunPelajaran, 'siswa_id' => $row['siswa_id']]) }}"
                                            target="_blank"
                                            class="px-2 py-1 rounded bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-bold text-[11px] hover:bg-indigo-100"
                                        >
                                            SKL
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ (\Illuminate\Support\Facades\Route::has("{$routePrefix}.nilai-ijazah.cetak-skl") ? 7 : 6) + $mapels->count() }}" class="px-4 py-8 text-center text-neutral-500">Belum ada data siswa di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($matrixRows instanceof \Illuminate\Pagination\LengthAwarePaginator && $matrixRows->hasPages())
                <div class="no-print px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
                    {{ $matrixRows->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
                <h2 class="font-bold text-base">Daftar Nilai Ijazah (NI = 60% NR + 40% AS) — Kelas {{ $selectedKelas->nama }}</h2>
                <p class="text-xs text-neutral-500">
                    Dasar NR TP {{ $tahunPelajaran }}: <strong>{{ $nrModeLabel }}</strong>
                    @if ($nrMode === '1-5')
                        <span class="text-amber-600 dark:text-amber-400">• Kolom S6 tidak dihitung ke NR (data tetap tersimpan)</span>
                    @endif
                    • AS = rata-rata (UT + UP) jika ada ujian praktik, atau UT saja jika tanpa ujian praktik.
                </p>
            </div>

            <form method="POST" action="{{ $canEditIjazah ? route("{$routePrefix}.nilai-ijazah.save") : '#' }}">
                @if ($canEditIjazah)
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                    <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                    <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                            <tr>
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">No</th>
                                <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[160px]">Nama Siswa</th>
                                @for ($s = 1; $s <= 6; $s++)
                                    @php $isIgnoredSem = ($s === 6 && $nrMode === '1-5'); @endphp
                                    <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center {{ $isIgnoredSem ? 'bg-neutral-200/70 dark:bg-neutral-800 text-neutral-400' : '' }}">
                                        S{{ $s }}
                                        @if ($isIgnoredSem)
                                            <span class="block text-[9px] font-normal">(tidak dihitung)</span>
                                        @endif
                                    </th>
                                @endfor
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-sky-50 dark:bg-sky-950/30">NR {{ $nrModeLabel }} (60%)</th>
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Ada UP?</th>
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">UT (Tulis)</th>
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">UP (Praktik)</th>
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-indigo-50 dark:bg-indigo-950/30">AS (40%)</th>
                                <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center bg-emerald-50 dark:bg-emerald-950/30">NI (Ijazah)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $r)
                                @php $sid = $r['siswa_id']; @endphp
                                <tr>
                                    <td class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-800 text-center">{{ $r['no'] }}</td>
                                    <td class="px-3 py-1.5 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $r['name'] }}</td>
                                    @for ($s = 1; $s <= 6; $s++)
                                        @php $isIgnoredSem = ($s === 6 && $nrMode === '1-5'); @endphp
                                        <td class="p-1 border border-neutral-200 dark:border-neutral-800 text-center {{ $isIgnoredSem ? 'bg-neutral-100/80 dark:bg-neutral-800/50 text-neutral-400 opacity-75' : '' }}">
                                            @if ($canEditIjazah)
                                                <input type="number" step="0.01" min="0" max="100" name="entries[{{ $sid }}][nr_sem_{{ $s }}]" value="{{ $r["nr_sem_{$s}"] }}" class="w-14 px-1 py-1 text-center rounded border border-neutral-200 dark:border-neutral-700 bg-transparent">
                                            @else
                                                {{ $r["nr_sem_{$s}"] ?? '-' }}
                                            @endif
                                        </td>
                                    @endfor
                                    <td class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-800 text-center font-bold text-sky-700 dark:text-sky-300">{{ $r['nr_rata'] ?? '-' }}</td>
                                    <td class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-800 text-center">
                                        @if ($canEditIjazah)
                                            <input type="checkbox" name="entries[{{ $sid }}][has_praktik]" value="1" @checked($r['has_praktik'])>
                                        @else
                                            {{ $r['has_praktik'] ? 'Ya' : 'Tidak' }}
                                        @endif
                                    </td>
                                    <td class="p-1 border border-neutral-200 dark:border-neutral-800 text-center">
                                        @if ($canEditIjazah)
                                            <input type="hidden" name="entries[{{ $sid }}][ut_source]" value="{{ $r['ut_source'] }}">
                                            <input type="number" step="0.01" min="0" max="100" name="entries[{{ $sid }}][ut_score]" value="{{ $r['ut_score'] }}" class="w-16 px-1 py-1 text-center rounded border border-neutral-200 dark:border-neutral-700 bg-transparent">
                                        @else
                                            {{ $r['ut_score'] ?? '-' }}
                                        @endif
                                    </td>
                                    <td class="p-1 border border-neutral-200 dark:border-neutral-800 text-center">
                                        @if ($canEditIjazah)
                                            <input type="number" step="0.01" min="0" max="100" name="entries[{{ $sid }}][up_score]" value="{{ $r['up_score'] }}" class="w-16 px-1 py-1 text-center rounded border border-neutral-200 dark:border-neutral-700 bg-transparent">
                                        @else
                                            {{ $r['has_praktik'] ? ($r['up_score'] ?? '-') : '-' }}
                                        @endif
                                    </td>
                                    <td class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-800 text-center font-bold text-indigo-700 dark:text-indigo-300">{{ $r['as_score'] ?? '-' }}</td>
                                    <td class="px-2 py-1.5 border border-neutral-200 dark:border-neutral-800 text-center font-black text-emerald-700 dark:text-emerald-300">{{ $r['nilai_ijazah'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($canEditIjazah)
                    <div class="no-print p-4 border-t border-neutral-100 dark:border-neutral-800 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer">
                            Simpan &amp; Hitung Nilai Ijazah
                        </button>
                    </div>
                @endif
            </form>
        </div>
    @endif
    </div>
@endsection
