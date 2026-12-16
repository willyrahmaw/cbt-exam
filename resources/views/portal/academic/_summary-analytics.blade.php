@php
    $sum = $analytics['summary'] ?? [];
    $longitudinal = $analytics['longitudinal'] ?? [];
    $mapelAverages = $analytics['mapelAverages'] ?? [];
    $classAverages = $analytics['classAverages'] ?? [];
    $incidents = $analytics['examIncidents'] ?? ['tertib' => 0, 'pelanggaran_ringan' => 0, 'terkunci' => 0, 'total' => 0, 'tertib_pct' => 0, 'ringan_pct' => 0, 'terkunci_pct' => 0];
    $qBank = $analytics['questionBank'] ?? ['total_soal' => 0, 'by_mapel' => [], 'by_type' => []];
    $recentLogs = $analytics['recentLogs'] ?? collect();
    $ksReflections = $analytics['ksReflections'] ?? collect();
    $supervisionNotes = $analytics['supervisionNotes'] ?? collect();
@endphp

<div class="space-y-6">
    {{-- 1. RINGKASAN CAPAIAN AKADEMIK --}}
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-bold text-base">Ringkasan Capaian Akademik</h2>
                <p class="text-xs text-neutral-500">Ikhtisar mutu pembelajaran, ketuntasan KKTP, dan integritas ujian sekolah.</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 text-xs font-bold">
                {{ $sum['total_kelas'] ?? 0 }} Kelas • {{ $sum['total_siswa'] ?? 0 }} Siswa
            </span>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/60">
                <div class="text-xs font-semibold text-neutral-500">Rata-rata Nilai CBT</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ $sum['avg_score'] ?? '-' }}</div>
                <div class="text-[11px] text-neutral-400 mt-1">{{ $sum['total_attempts'] ?? 0 }} ujian selesai</div>
            </div>
            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/60">
                <div class="text-xs font-semibold text-neutral-500">Rata-rata Nilai Rapor</div>
                <div class="text-2xl font-black text-indigo-600 mt-1">{{ $sum['avg_rapor'] ?? '-' }}</div>
                <div class="text-[11px] text-neutral-400 mt-1">Akumulasi seluruh mapel</div>
            </div>
            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/60">
                <div class="text-xs font-semibold text-neutral-500">Ketuntasan KKTP (&ge; 75)</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $sum['kktp_pass_rate'] !== null ? $sum['kktp_pass_rate'].'%' : '-' }}</div>
                <div class="text-[11px] text-neutral-400 mt-1">Rasio pencapaian kompetensi</div>
            </div>
            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200/70 dark:border-neutral-700/60">
                <div class="text-xs font-semibold text-neutral-500">Indeks Integritas Karakter</div>
                <div class="text-2xl font-black text-teal-600 mt-1">{{ $sum['avg_integritas'] ?? '-' }}</div>
                <div class="text-[11px] text-neutral-400 mt-1">Kejujuran: {{ $sum['avg_kejujuran'] ?? '-' }} • Disiplin: {{ $sum['avg_kedisiplinan'] ?? '-' }}</div>
            </div>
        </div>
    </div>

    {{-- 2. GRAFIK ANALISIS LONGITUDINAL MUTU ANTAR PERIODE ASAS --}}
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-bold text-base">Grafik Analisis Longitudinal Mutu Antar Periode ASAS</h2>
                <p class="text-xs text-neutral-500">Tren rata-rata nilai, persentase ketuntasan KKTP, dan indeks integritas antar semester.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-blue-600"></span> Rata Nilai</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Ketuntasan KKTP (%)</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500"></span> Indeks Integritas</span>
            </div>
        </div>

        @if (! empty($longitudinal))
            @php
                $svgW = 680;
                $svgH = 200;
                $padL = 36;
                $padR = 24;
                $padT = 18;
                $padB = 34;
                $plotW = $svgW - $padL - $padR;
                $plotH = $svgH - $padT - $padB;
                $cnt = count($longitudinal);
                $stepX = $cnt > 1 ? $plotW / ($cnt - 1) : 0;

                $ptsNilai = [];
                $ptsKktp = [];
                $ptsInt = [];
                foreach ($longitudinal as $i => $pt) {
                    $x = $cnt > 1 ? $padL + ($i * $stepX) : $padL + ($plotW / 2);
                    $yN = $padT + $plotH - (($pt['avg_nilai'] / 100) * $plotH);
                    $yK = $padT + $plotH - (($pt['kktp_rate'] / 100) * $plotH);
                    $yI = $padT + $plotH - (($pt['avg_integritas'] / 100) * $plotH);
                    $ptsNilai[] = round($x, 1).','.round($yN, 1);
                    $ptsKktp[] = round($x, 1).','.round($yK, 1);
                    $ptsInt[] = round($x, 1).','.round($yI, 1);
                }
            @endphp
            <div class="overflow-x-auto">
                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full min-w-[520px] h-52">
                    @foreach ([0, 25, 50, 75, 100] as $tick)
                        @php $ty = $padT + $plotH - (($tick / 100) * $plotH); @endphp
                        <line x1="{{ $padL }}" y1="{{ $ty }}" x2="{{ $svgW - $padR }}" y2="{{ $ty }}" stroke="currentColor" class="text-neutral-200 dark:text-neutral-800" stroke-dasharray="3 3" />
                        <text x="{{ $padL - 6 }}" y="{{ $ty + 3 }}" text-anchor="end" class="fill-neutral-400 text-[9px]">{{ $tick }}</text>
                    @endforeach

                    @if ($cnt > 1)
                        <polyline fill="none" stroke="#2563eb" stroke-width="2.5" points="{{ implode(' ', $ptsNilai) }}" />
                        <polyline fill="none" stroke="#10b981" stroke-width="2.5" points="{{ implode(' ', $ptsKktp) }}" />
                        <polyline fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="5 3" points="{{ implode(' ', $ptsInt) }}" />
                    @endif

                    @foreach ($longitudinal as $i => $pt)
                        @php
                            $x = $cnt > 1 ? $padL + ($i * $stepX) : $padL + ($plotW / 2);
                            $yN = $padT + $plotH - (($pt['avg_nilai'] / 100) * $plotH);
                            $yK = $padT + $plotH - (($pt['kktp_rate'] / 100) * $plotH);
                            $yI = $padT + $plotH - (($pt['avg_integritas'] / 100) * $plotH);
                        @endphp
                        <circle cx="{{ $x }}" cy="{{ $yN }}" r="4" fill="#2563eb" />
                        <circle cx="{{ $x }}" cy="{{ $yK }}" r="4" fill="#10b981" />
                        <circle cx="{{ $x }}" cy="{{ $yI }}" r="4" fill="#f59e0b" />
                        <text x="{{ $x }}" y="{{ $svgH - 10 }}" text-anchor="middle" class="fill-neutral-600 dark:fill-neutral-300 text-[9.5px] font-semibold">{{ $pt['label'] }}</text>
                    @endforeach
                </svg>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 mt-3">
                @foreach ($longitudinal as $pt)
                    <div class="p-2.5 rounded-xl bg-neutral-50 dark:bg-neutral-800/60 text-[11px]">
                        <div class="font-bold text-neutral-800 dark:text-neutral-100">{{ $pt['label'] }}</div>
                        <div class="text-blue-600 font-semibold">Nilai: {{ $pt['avg_nilai'] }}</div>
                        <div class="text-emerald-600 font-semibold">KKTP: {{ $pt['kktp_rate'] }}%</div>
                        <div class="text-amber-600 font-semibold">Integritas: {{ $pt['avg_integritas'] }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-8 text-center text-xs text-neutral-500">Belum ada data nilai lintas periode semester.</div>
        @endif
    </div>

    {{-- 3 & 4. GRAFIK RATA NILAI PER MAPEL & PER KELAS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5">
            <h2 class="font-bold text-base mb-1">Grafik Rata Nilai Per Mapel</h2>
            <p class="text-xs text-neutral-500 mb-4">Perbandingan rata-rata capaian nilai seluruh mata pelajaran.</p>
            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                @forelse ($mapelAverages as $m)
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold truncate pr-2">{{ $m['nama'] }}</span>
                            <span class="font-bold text-blue-600 shrink-0">{{ $m['avg_nilai'] }}</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                            <div class="h-full bg-blue-600 rounded-full" style="width: {{ min(100, (float) $m['avg_nilai']) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-neutral-500">Belum ada data mata pelajaran.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5">
            <h2 class="font-bold text-base mb-1">Grafik Rata Nilai Per Kelas</h2>
            <p class="text-xs text-neutral-500 mb-4">Perbandingan capaian nilai ujian dan integritas antar kelas.</p>
            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                @forelse ($classAverages as $c)
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold">{{ $c['nama'] }}</span>
                            <span class="font-bold text-indigo-600">{{ $c['avg_score'] ?? 0 }} <span class="text-neutral-400 font-normal">• Int: {{ $c['avg_integritas'] ?? '-' }}</span></span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, (float) ($c['avg_score'] ?? 0)) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-neutral-500">Belum ada data kelas.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 5 & 6. GRAFIK INTEGRITAS & KEJADIAN UJIAN + GRAFIK BANK SOAL --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5">
            <h2 class="font-bold text-base mb-1">Grafik Integritas &amp; Kejadian Ujian</h2>
            <p class="text-xs text-neutral-500 mb-4">Distribusi status peserta ujian: Tertib, Pelanggaran Ringan, dan Terkunci.</p>

            @php
                $r = 42;
                $circ = 2 * pi() * $r;
                $lenTertib = ($incidents['tertib_pct'] / 100) * $circ;
                $lenRingan = ($incidents['ringan_pct'] / 100) * $circ;
                $lenKunci = ($incidents['terkunci_pct'] / 100) * $circ;
            @endphp
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative w-32 h-32 shrink-0">
                    <svg viewBox="0 0 110 110" class="w-32 h-32 -rotate-90">
                        <circle cx="55" cy="55" r="{{ $r }}" fill="none" stroke="currentColor" stroke-width="14" class="text-neutral-100 dark:text-neutral-800" />
                        @if ($incidents['total'] > 0)
                            <circle cx="55" cy="55" r="{{ $r }}" fill="none" stroke="#10b981" stroke-width="14" stroke-dasharray="{{ $lenTertib }} {{ $circ }}" stroke-dashoffset="0" />
                            <circle cx="55" cy="55" r="{{ $r }}" fill="none" stroke="#f59e0b" stroke-width="14" stroke-dasharray="{{ $lenRingan }} {{ $circ }}" stroke-dashoffset="-{{ $lenTertib }}" />
                            <circle cx="55" cy="55" r="{{ $r }}" fill="none" stroke="#ef4444" stroke-width="14" stroke-dasharray="{{ $lenKunci }} {{ $circ }}" stroke-dashoffset="-{{ $lenTertib + $lenRingan }}" />
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-lg font-black">{{ $incidents['total'] }}</span>
                        <span class="text-[10px] text-neutral-500">Peserta</span>
                    </div>
                </div>
                <div class="flex-1 w-full space-y-3 text-xs">
                    <div>
                        <div class="flex justify-between font-semibold mb-1">
                            <span class="text-emerald-600">Tertib (0 Pelanggaran)</span>
                            <span>{{ $incidents['tertib'] }} ({{ $incidents['tertib_pct'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                            <div class="h-full bg-emerald-500" style="width: {{ $incidents['tertib_pct'] }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between font-semibold mb-1">
                            <span class="text-amber-600">Pelanggaran Ringan</span>
                            <span>{{ $incidents['pelanggaran_ringan'] }} ({{ $incidents['ringan_pct'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                            <div class="h-full bg-amber-500" style="width: {{ $incidents['ringan_pct'] }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between font-semibold mb-1">
                            <span class="text-rose-600">Terkunci (Pelanggaran Berat)</span>
                            <span>{{ $incidents['terkunci'] }} ({{ $incidents['terkunci_pct'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                            <div class="h-full bg-rose-500" style="width: {{ $incidents['terkunci_pct'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5">
            <div class="flex items-center justify-between mb-1">
                <h2 class="font-bold text-base">Grafik Bank Soal</h2>
                <span class="text-xs font-bold text-purple-600">Total: {{ $qBank['total_soal'] }} Soal</span>
            </div>
            <p class="text-xs text-neutral-500 mb-3">Sebaran butir soal per mata pelajaran dan tipe soal.</p>

            @if (! empty($qBank['by_type']))
                <div class="flex flex-wrap gap-1.5 mb-3">
                    @foreach ($qBank['by_type'] as $type => $count)
                        <span class="px-2 py-0.5 rounded-md bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 text-[11px] font-bold uppercase">
                            {{ str_replace('_', ' ', $type) }}: {{ $count }}
                        </span>
                    @endforeach
                </div>
            @endif

            @php
                $maxSoal = max(1, collect($qBank['by_mapel'])->max('total') ?? 1);
            @endphp
            <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                @forelse ($qBank['by_mapel'] as $bm)
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold truncate pr-2">{{ $bm['nama'] }}</span>
                            <span class="font-bold text-purple-600">{{ $bm['total'] }}</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                            <div class="h-full bg-purple-600 rounded-full" style="width: {{ round(($bm['total'] / $maxSoal) * 100, 1) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-neutral-500">Belum ada soal di bank soal.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 7, 8, 9. AKTIVITAS TERAKHIR, REFLEKSI MUTU KS, CATATAN PEMBINAAN PENGAWAS --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- 7. 5 Aktivitas Penting Terakhir (Log) --}}
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">
                5 Aktivitas Penting Terakhir (Log)
            </div>
            <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse ($recentLogs as $log)
                    <div class="p-3.5 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-neutral-800 dark:text-neutral-100 truncate">{{ $log->attempt?->user?->name ?? 'Siswa' }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 text-[10px] font-bold uppercase shrink-0">{{ $log->event_type }}</span>
                        </div>
                        <div class="text-neutral-500 truncate">{{ $log->attempt?->ujian?->judul ?? '-' }}</div>
                        <div class="text-[11px] text-neutral-400">{{ $log->description ?: '-' }} • {{ $log->created_at?->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-neutral-500">Belum ada aktivitas ujian tercatat.</div>
                @endforelse
            </div>
        </div>

        {{-- 8. Refleksi Mutu KS --}}
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">
                Refleksi Mutu Kepala Sekolah
            </div>
            <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse ($ksReflections as $ref)
                    <div class="p-3.5 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold truncate">{{ $ref->judul }}</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase shrink-0">{{ $ref->status }}</span>
                        </div>
                        <p class="text-neutral-700 dark:text-neutral-300">{{ $ref->respon_kepala_sekolah }}</p>
                        <div class="text-[11px] text-neutral-400">{{ $ref->kepalaSekolah?->name ?? 'Kepala Sekolah' }} • {{ $ref->responded_at?->format('d M Y') }}</div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-neutral-500">Belum ada refleksi mutu dari Kepala Sekolah.</div>
                @endforelse
            </div>
        </div>

        {{-- 9. Catatan Pembinaan dan Supervisi Pengawas --}}
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">
                Catatan Pembinaan &amp; Supervisi Pengawas
            </div>
            <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse ($supervisionNotes as $note)
                    <div class="p-3.5 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold truncate">{{ $note->judul }}</span>
                            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-bold uppercase shrink-0">{{ $note->kategori }}</span>
                        </div>
                        <p class="text-neutral-600 dark:text-neutral-300">{{ $note->catatan_pengawas }}</p>
                        <div class="text-[11px] text-neutral-400">Oleh: {{ $note->pengawas?->name ?? 'Pengawas Pembina' }} • Status: {{ ucfirst($note->status) }}</div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-neutral-500">Belum ada catatan supervisi dari Pengawas Pembina.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
