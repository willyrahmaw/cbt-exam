@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')
    <div class="space-y-6">
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 sm:p-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route("{$routePrefix}.rapor-karakter") }}" class="flex flex-wrap items-end gap-3">
            <div class="w-48">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <x-searchable-select name="kelas_id" placeholder="Pilih Kelas" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelas->id === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>
        <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">Cetak</button>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="font-bold text-base">Rapor Karakter Ujian Murid — Kelas {{ $selectedKelas->nama }}</h2>
            <p class="text-xs text-neutral-500">Kejujuran, Kedisiplinan, Tanggung Jawab, dan Integritas berdasarkan perilaku saat ujian.</p>
        </div>
        <x-table-toolbar :paginator="$reports" :action="route($routePrefix.'.rapor-karakter')" placeholder="Cari siswa, NIS, ujian, predikat..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-[11px] font-semibold uppercase tracking-wide text-neutral-600 dark:text-neutral-300">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 whitespace-nowrap">NIS / NISN</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[150px]">Siswa</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[140px]">Ujian</th>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center whitespace-nowrap">Kejujuran</th>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center whitespace-nowrap">Kedisiplinan</th>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center whitespace-nowrap">Tanggung Jawab</th>
                        <th class="px-2.5 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center whitespace-nowrap">Integritas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center whitespace-nowrap">Predikat</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 min-w-[240px]">Catatan Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $rep)
                        <tr>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-mono text-xs whitespace-nowrap">
                                {{ ($rep->user?->nis ?? '') !== '' ? $rep->user->nis : '-' }}
                                <span class="text-neutral-400">/</span>
                                {{ ($rep->user?->nomor_induk ?? '') !== '' ? $rep->user->nomor_induk : '-' }}
                            </td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold text-neutral-900 dark:text-neutral-100">{{ $rep->user?->name ?? '-' }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-neutral-700 dark:text-neutral-300">{{ $rep->ujian?->judul ?? '-' }}</td>
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold tabular-nums">{{ $rep->kejujuran }}</td>
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold tabular-nums">{{ $rep->kedisiplinan }}</td>
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold tabular-nums">{{ $rep->tanggung_jawab }}</td>
                            <td class="px-2.5 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black tabular-nums text-emerald-600">{{ $rep->integritas }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold whitespace-nowrap">{{ $rep->predikat }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-neutral-600 dark:text-neutral-300 leading-relaxed">{{ $rep->catatan_manual ?: $rep->catatan_deskripsi }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-neutral-500">Belum ada rapor karakter untuk kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reports->hasPages())
            <div class="no-print px-5 py-3 border-t border-neutral-100 dark:border-neutral-800">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
    </div>
@endsection
