@extends('layouts.portal')

@section('content')
<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Pusat Administrasi Sekretaris Akademik</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Cetak kartu login, daftar hadir (F4), berita acara seluruh jenis penilaian (ASAS, ASAT, Tryout, dll.), hingga rekap nilai rapor semester 1&ndash;6 &amp; Nilai Ijazah / SKL.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('sekretaris.kartu-peserta') }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                Cetak Kartu Login Global
            </a>
            <a href="{{ route('sekretaris.nilai-ijazah') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                Nilai Ijazah &amp; SKL
            </a>
        </div>
    </div>

    <!-- Pintasan Rekap Nilai -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('sekretaris.rekap-murni') }}" class="p-3.5 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-blue-400 transition">
            <div class="text-[11px] font-bold uppercase text-blue-700 dark:text-blue-400">Rekap Nilai Murni</div>
            <div class="text-xs text-neutral-500 mt-0.5">Semua kelas &amp; jenis penilaian &rarr;</div>
        </a>
        <a href="{{ route('sekretaris.leger-rapor') }}" class="p-3.5 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-indigo-400 transition">
            <div class="text-[11px] font-bold uppercase text-indigo-700 dark:text-indigo-400">Leger Rapor Global</div>
            <div class="text-xs text-neutral-500 mt-0.5">Cetak F4 Landscape &amp; .xlsx &rarr;</div>
        </a>
        <a href="{{ route('sekretaris.rekap-semester') }}" class="p-3.5 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-amber-400 transition">
            <div class="text-[11px] font-bold uppercase text-amber-700 dark:text-amber-400">Rapor Semester 1&ndash;6</div>
            <div class="text-xs text-neutral-500 mt-0.5">Rekap lengkap lintas semester &rarr;</div>
        </a>
        <a href="{{ route('sekretaris.nilai-ijazah') }}" class="p-3.5 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-emerald-400 transition">
            <div class="text-[11px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Nilai Ijazah &amp; SKL</div>
            <div class="text-xs text-neutral-500 mt-0.5">Edit, tarik nilai &amp; cetak SKL &rarr;</div>
        </a>
    </div>

    <!-- Filter Daftar Ujian -->
    <form method="GET" class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs items-end">
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Cari Ujian / Mapel / Guru</label>
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Judul ujian / mapel / guru..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Jenis Penilaian</label>
            <x-searchable-select name="jenis" placeholder="Semua Jenis" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Jenis</option>
                @foreach ($jenisOptions as $j)
                    <option value="{{ $j }}" @selected($filters['jenis'] === $j)>{{ $j }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-neutral-500 mb-1">Kelas</label>
            <x-searchable-select name="kelas_id" placeholder="Semua Kelas" button-class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-between text-left cursor-pointer">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" @selected($filters['kelas_id'] === (string) $k->id)>{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#1e3a5f] hover:bg-[#162d4b] text-white font-semibold cursor-pointer">
            Terapkan Filter
        </button>
    </form>

    <!-- Tabel Semua Ujian -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Administrasi Seluruh Ujian ({{ $ujians->total() }})</h2>
        </div>
        <x-table-toolbar :paginator="$ujians" placeholder="Cari judul ujian, mapel, guru..." :default-per-page="25" />
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#1e3a5f] text-white text-[10.5px] uppercase">
                    <tr>
                        <th class="px-4 py-3">Judul Ujian &amp; Mapel</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Jadwal</th>
                        <th class="px-4 py-3 text-right">Cetak Administrasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($ujians as $u)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-4 py-3">
                                <div class="font-bold text-neutral-900 dark:text-white">{{ $u->judul }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $u->mataPelajaran?->nama ?? '-' }} &bull; {{ $u->guru?->name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @php
                                    $katVal = $u->kategori_evaluasi instanceof \BackedEnum ? $u->kategori_evaluasi->value : ($u->kategori_evaluasi ?: 'Reguler');
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ strtoupper(str_replace('_', ' ', (string) $katVal)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-neutral-600 dark:text-neutral-300">
                                {{ $u->kelas->pluck('nama')->implode(', ') ?: '-' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-600 dark:text-neutral-300">
                                {{ $u->waktu_mulai?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('sekretaris.ujian.cetak-daftar-hadir', $u->id) }}" target="_blank" class="inline-block px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold">
                                    Daftar Hadir
                                </a>
                                <a href="{{ route('sekretaris.ujian.cetak-berita-acara', $u->id) }}" target="_blank" class="inline-block px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold">
                                    Berita Acara
                                </a>
                                <a href="{{ route('sekretaris.ujian.cetak-soal', $u->id) }}" target="_blank" class="inline-block px-2.5 py-1 rounded-lg border border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-100 font-semibold">
                                    Naskah Soal
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-neutral-500">
                                Tidak ada ujian yang cocok dengan filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-neutral-100 dark:border-neutral-800">
            {{ $ujians->links() }}
        </div>
    </div>
</div>
@endsection
