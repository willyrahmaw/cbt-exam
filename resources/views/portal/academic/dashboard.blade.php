@extends('layouts.portal')

@section('content')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs font-semibold text-neutral-500">Total Siswa Aktif</div>
            <div class="text-2xl font-black mt-1">{{ $summary['total_siswa'] }}</div>
            <div class="text-xs text-neutral-400 mt-1">{{ $kelasList->count() }} kelas terpantau</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs font-semibold text-neutral-500">Rata-rata Nilai CBT</div>
            <div class="text-2xl font-black mt-1 text-blue-600">{{ $summary['avg_score'] ?? '-' }}</div>
            <div class="text-xs text-neutral-400 mt-1">{{ $summary['total_attempts'] }} ujian selesai</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs font-semibold text-neutral-500">Integritas Karakter</div>
            <div class="text-2xl font-black mt-1 text-emerald-600">{{ $summary['avg_integritas'] ?? '-' }}</div>
            <div class="text-xs text-neutral-400 mt-1">Kejujuran &amp; Kedisiplinan</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs font-semibold text-neutral-500">Ujian Aktif</div>
            <div class="text-2xl font-black mt-1 text-amber-600">{{ $summary['total_ujian_aktif'] }}</div>
            <div class="text-xs text-neutral-400 mt-1">{{ $summary['total_guru'] }} guru pengampu</div>
        </div>
    </div>

    @if ($isWaka && (! empty($warnings['low_score_classes']) || ! empty($warnings['high_violation_classes'])))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if (! empty($warnings['low_score_classes']))
                <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
                    <h3 class="font-bold text-sm text-rose-800 dark:text-rose-200">Early Warning: Rata-rata Nilai &lt; 65</h3>
                    <ul class="mt-2 space-y-1 text-xs text-rose-700 dark:text-rose-300">
                        @foreach ($warnings['low_score_classes'] as $w)
                            <li>• <strong>{{ $w['nama'] }}</strong> — Rata-rata {{ $w['avg_score'] }} ({{ $w['attempts_count'] }} percobaan)</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (! empty($warnings['high_violation_classes']))
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <h3 class="font-bold text-sm text-amber-800 dark:text-amber-200">Early Warning: Pelanggaran Ujian Tinggi</h3>
                    <ul class="mt-2 space-y-1 text-xs text-amber-700 dark:text-amber-300">
                        @foreach ($warnings['high_violation_classes'] as $w)
                            <li>• <strong>{{ $w['nama'] }}</strong> — {{ $w['total_violations'] }} pelanggaran tercatat</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    @if ($isWaka && ! empty($analytics))
        @include('portal.academic._summary-analytics', ['analytics' => $analytics])
    @endif

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between">
            <h2 class="font-bold text-base">Ringkasan Performa Per Kelas</h2>
        </div>
        <x-table-toolbar :paginator="$classRows" :action="route($routePrefix.'.dashboard')" placeholder="Cari kelas atau wali kelas..." :default-per-page="15" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Wali Kelas</th>
                        <th class="px-4 py-3 text-center">Siswa</th>
                        <th class="px-4 py-3 text-center">Ujian Selesai</th>
                        <th class="px-4 py-3 text-center">Rata-rata Nilai</th>
                        <th class="px-4 py-3 text-center">Pelanggaran</th>
                        <th class="px-4 py-3 text-center">Integritas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($classRows as $row)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-4 py-3 font-bold">{{ $row['nama'] }}</td>
                            <td class="px-4 py-3">{{ $row['wali_kelas'] }}</td>
                            <td class="px-4 py-3 text-center">{{ $row['siswas_count'] }}</td>
                            <td class="px-4 py-3 text-center">{{ $row['attempts_count'] }}</td>
                            <td class="px-4 py-3 text-center font-bold text-blue-600">{{ $row['avg_score'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $row['total_violations'] }}</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-600">{{ $row['avg_integritas'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-neutral-500">Tidak ada kelas yang sesuai dengan pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($classRows->hasPages())
            <div class="no-print px-5 py-3 border-t border-neutral-100 dark:border-neutral-800">
                {{ $classRows->links() }}
            </div>
        @endif
    </div>
@endsection
