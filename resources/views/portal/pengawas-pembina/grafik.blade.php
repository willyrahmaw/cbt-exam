@extends('layouts.portal')

@section('content')
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-base">Grafik &amp; Analitik Capaian Per Kelas</h2>
                <p class="text-xs text-neutral-500">Perbandingan capaian nilai CBT dan skor integritas karakter sekolah binaan.</p>
            </div>
            <a href="{{ route('portal.pengawas-pembina.export-csv') }}" class="no-print px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                Export Excel (.xlsx)
            </a>
        </div>
        <div class="p-5 space-y-4">
            @forelse ($classRows as $row)
                <div class="p-3.5 rounded-xl bg-neutral-50 dark:bg-neutral-800/50 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-sm">{{ $row['nama'] }}</span>
                            <span class="text-neutral-500 ml-2">Wali Kelas: {{ $row['wali_kelas'] }}</span>
                        </div>
                        <div class="flex items-center gap-3 font-bold">
                            <span class="text-blue-600">CBT: {{ $row['avg_score'] ?? 0 }}</span>
                            <span class="text-emerald-600">Integritas: {{ $row['avg_integritas'] ?? '-' }}</span>
                            <span class="text-amber-600">Pelanggaran: {{ $row['total_violations'] }}</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <div class="text-[11px] text-neutral-500 mb-1">Capaian Nilai CBT</div>
                            <div class="w-full h-2.5 rounded-full bg-neutral-200 dark:bg-neutral-700 overflow-hidden">
                                <div class="h-full bg-blue-600 rounded-full" style="width: {{ min(100, (float) ($row['avg_score'] ?? 0)) }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] text-neutral-500 mb-1">Integritas Karakter</div>
                            <div class="w-full h-2.5 rounded-full bg-neutral-200 dark:bg-neutral-700 overflow-hidden">
                                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, (float) ($row['avg_integritas'] ?? 0)) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-xs text-neutral-500">Belum ada data analitik kelas.</div>
            @endforelse
        </div>
    </div>
@endsection
