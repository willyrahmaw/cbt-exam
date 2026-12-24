@extends('layouts.portal')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 flex-1">
            <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
                <div class="text-xs text-neutral-500">Rata-rata Capaian</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ $summary['avg_score'] ?? '-' }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
                <div class="text-xs text-neutral-500">Integritas Karakter</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['avg_integritas'] ?? '-' }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
                <div class="text-xs text-neutral-500">Kelas Terpantau</div>
                <div class="text-2xl font-black mt-1">{{ $summary['total_kelas'] }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
                <div class="text-xs text-neutral-500">Ujian Selesai</div>
                <div class="text-2xl font-black mt-1">{{ $summary['total_attempts'] }}</div>
            </div>
        </div>
        <a href="{{ route('portal.pengawas-pembina.export-csv') }}" class="px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shrink-0">
            Export Excel (.xlsx)
        </a>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-base">Executive Summary Lintas Binaan</h2>
                <p class="text-xs text-neutral-500">Ringkasan capaian nilai CBT, integritas karakter, dan jumlah pelanggaran per kelas.</p>
            </div>
            <button type="button" onclick="window.print()" class="no-print px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
                Cetak
            </button>
        </div>
        <x-table-toolbar :paginator="$classRows" placeholder="Cari kelas atau wali kelas..." :default-per-page="15" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Wali Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Siswa</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Ujian Selesai</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Rata-rata CBT</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Pelanggaran</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Integritas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classRows as $row)
                        <tr>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $row['nama'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800">{{ $row['wali_kelas'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['siswas_count'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['attempts_count'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold text-blue-600">{{ $row['avg_score'] ?? '-' }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center">{{ $row['total_violations'] }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold text-emerald-600">{{ $row['avg_integritas'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-neutral-500">Belum ada data kelas binaan.</td>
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
