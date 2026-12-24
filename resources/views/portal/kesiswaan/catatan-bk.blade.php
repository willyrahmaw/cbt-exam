@extends($layout ?? 'layouts.portal')

@section('content')
    @include('portal.academic._admin-print-landscape')

    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari siswa / catatan..."
                class="w-56 px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
            />
            <select name="kelas_id" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected((string) $k->id === $filterKelasId)>{{ $k->nama }}</option>
                @endforeach
            </select>
            <select name="kategori" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriOptions as $key => $label)
                    <option value="{{ $key }}" @selected($key === $filterKategori)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                <option value="">Semua Status</option>
                @foreach ($statusOptions as $key => $label)
                    <option value="{{ $key }}" @selected($key === $filterStatus)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="dari" value="{{ $filterDari ?? '' }}" title="Dari Tanggal" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
            <input type="date" name="sampai" value="{{ $filterSampai ?? '' }}" title="Sampai Tanggal" class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Filter</button>
        </form>

        <button
            type="button"
            onclick="window.print()"
            class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold cursor-pointer"
        >
            Cetak F4
        </button>
    </div>

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-4 border-b border-neutral-100 dark:border-neutral-800">
            <h2 class="text-base font-bold text-neutral-900 dark:text-white">Rekap Catatan Konseling Guru BK</h2>
            <p class="text-xs text-neutral-500">Menampilkan catatan layanan konseling yang diizinkan tampil di portal Kesiswaan.</p>
        </div>
        <x-table-toolbar :paginator="$records" placeholder="Cari siswa, NIS, permasalahan, tindak lanjut..." :default-per-page="25" />

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800 text-xs uppercase text-neutral-600 dark:text-neutral-300">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Siswa &amp; Kelas</th>
                        <th class="px-4 py-3">Guru BK</th>
                        <th class="px-4 py-3">Layanan / Kategori</th>
                        <th class="px-4 py-3">Permasalahan &amp; Tindak Lanjut</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($records as $item)
                        <tr class="align-top">
                            <td class="px-4 py-3 whitespace-nowrap text-xs">{{ $item->tanggal?->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $item->siswa?->name ?? '-' }}</div>
                                <div class="text-xs text-neutral-500">{{ $item->kelas?->nama ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $item->guruBk?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                <div>{{ $jenisOptions[$item->jenis_layanan] ?? $item->jenis_layanan }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                                    {{ $kategoriOptions[$item->kategori] ?? $item->kategori }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs max-w-md space-y-1">
                                <p>{{ $item->permasalahan }}</p>
                                @if ($item->tindak_lanjut)
                                    <p class="text-emerald-700 dark:text-emerald-300"><strong>Tindak lanjut:</strong> {{ $item->tindak_lanjut }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                {{ $statusOptions[$item->status] ?? $item->status }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-neutral-500">
                                Belum ada catatan konseling BK yang tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="no-print px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
            {{ $records->links() }}
        </div>
    </div>
@endsection
