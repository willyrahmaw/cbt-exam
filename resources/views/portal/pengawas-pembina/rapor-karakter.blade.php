@extends('layouts.portal')

@section('content')
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('portal.pengawas-pembina.rapor-karakter') }}" class="flex flex-wrap items-end gap-3">
            <div class="w-48">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Filter Kelas</label>
                <x-searchable-select name="kelas_id" placeholder="Semua Kelas" buttonClass="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm flex items-center justify-between text-left cursor-pointer">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelasId === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">
            Cetak
        </button>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="font-bold text-base">Rapor Karakter Ujian Murid (Lintas Binaan)</h2>
            <p class="text-xs text-neutral-500">Kejujuran, Kedisiplinan, Tanggung Jawab, dan Integritas berdasarkan perilaku saat ujian berlangsung.</p>
        </div>
        <x-table-toolbar :paginator="$reports" placeholder="Cari siswa, NIS, kelas, ujian, predikat..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left border-collapse">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                    <tr>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">NIS</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Siswa</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Kelas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Ujian</th>
                        <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Kejujuran</th>
                        <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Kedisiplinan</th>
                        <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Tanggung Jawab</th>
                        <th class="px-2 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Integritas</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700 text-center">Predikat</th>
                        <th class="px-3 py-2.5 border border-neutral-200 dark:border-neutral-700">Catatan Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $rep)
                        <tr>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-mono text-xs">{{ $rep->user?->nis ?: ($rep->user?->nomor_induk ?? '-') }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 font-semibold">{{ $rep->user?->name ?? '-' }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800">{{ $rep->user?->kelas?->nama ?? '-' }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800">{{ $rep->ujian?->judul ?? '-' }}</td>
                            <td class="px-2 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $rep->kejujuran }}</td>
                            <td class="px-2 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $rep->kedisiplinan }}</td>
                            <td class="px-2 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $rep->tanggung_jawab }}</td>
                            <td class="px-2 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-black text-emerald-600">{{ $rep->integritas }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-center font-bold">{{ $rep->predikat }}</td>
                            <td class="px-3 py-2 border border-neutral-200 dark:border-neutral-800 text-xs">{{ $rep->catatan_manual ?: $rep->catatan_deskripsi }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-neutral-500">Belum ada data rapor karakter ujian.</td>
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
@endsection
