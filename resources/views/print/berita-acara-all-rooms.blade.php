<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Semua Ruang - {{ $ujian->judul }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .room-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                page-break-after: always;
            }
            .room-sheet:last-child { page-break-after: auto; }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans antialiased">
    <div class="no-print sticky top-0 z-20 bg-white border-b border-neutral-200 px-6 py-3 flex items-center justify-between shadow-xs">
        <div class="text-sm">
            <strong>Cetak Massal Berita Acara:</strong> {{ $ujian->judul }} ({{ $roomBundles->count() }} Ruang)
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ request()->fullUrlWithQuery(['all_rooms' => null]) }}" class="px-3.5 py-2 rounded-lg border border-neutral-300 text-xs font-semibold hover:bg-neutral-50">
                &larr; Mode 1 Ruang
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                Cetak / Simpan PDF ({{ $roomBundles->count() }} Halaman)
            </button>
        </div>
    </div>

    <div class="max-w-4xl mx-auto py-6 space-y-8 print:py-0 print:space-y-0">
        @foreach ($roomBundles as $bundle)
            @php
                $ruang = $bundle['ruang'];
                $pengawas = $bundle['pengawas'];
            @endphp
            <section class="room-sheet bg-white border border-neutral-200 shadow-sm p-8 print:p-0 text-xs">
                @include('print._kop-surat', [
                    'schoolName' => $schoolName,
                    'schoolAddress' => $schoolAddress,
                    'schoolLogo' => $schoolLogo,
                    'title' => 'BERITA ACARA PELAKSANAAN UJIAN',
                    'subtitle' => "Tahun Pelajaran {$academicYear} • Semester {$semester}",
                ])

                <table class="w-full border border-neutral-900 mt-4 mb-4">
                    <tr class="border-b border-neutral-900">
                        <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900 w-48">Mata Pelajaran</td>
                        <td class="py-1.5 px-3 font-semibold">{{ $ujian->mataPelajaran?->nama ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-neutral-900">
                        <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Nama / Judul Ujian</td>
                        <td class="py-1.5 px-3">{{ $ujian->judul }}</td>
                    </tr>
                    <tr class="border-b border-neutral-900">
                        <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Ruang / Sesi Ujian</td>
                        <td class="py-1.5 px-3 font-bold">{{ $ruang->ruangUjian?->nama ?? '-' }} ({{ $ruang->sesi }})</td>
                    </tr>
                    <tr class="border-b border-neutral-900">
                        <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Tanggal / Durasi</td>
                        <td class="py-1.5 px-3">{{ $ujian->waktu_mulai?->translatedFormat('l, d F Y') ?? '-' }} &bull; {{ $ujian->durasi_menit }} menit</td>
                    </tr>
                    <tr>
                        <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Pengawas Ruang</td>
                        <td class="py-1.5 px-3 font-semibold">{{ $pengawas?->name ?? '-' }}</td>
                    </tr>
                </table>

                <table class="w-full border border-neutral-900 mb-4 text-center">
                    <thead class="bg-neutral-100 border-b border-neutral-900 font-bold">
                        <tr>
                            <th class="py-2 px-3 border-r border-neutral-900">Jumlah Peserta Seharusnya</th>
                            <th class="py-2 px-3 border-r border-neutral-900">Jumlah Hadir</th>
                            <th class="py-2 px-3">Jumlah Tidak Hadir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="text-base font-black">
                            <td class="py-3 px-3 border-r border-neutral-900">{{ $bundle['total'] }}</td>
                            <td class="py-3 px-3 border-r border-neutral-900">{{ $bundle['hadir'] }}</td>
                            <td class="py-3 px-3">{{ $bundle['tidak_hadir'] }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="p-3 border border-neutral-900 space-y-2 mb-6">
                    <p class="font-bold underline">Catatan Tambahan Pengawas Ruang (Kendala Teknis / Kejadian Lapangan):</p>
                    <p class="border-b border-dotted border-neutral-600 h-5"></p>
                    <p class="border-b border-dotted border-neutral-600 h-5"></p>
                    <p class="border-b border-dotted border-neutral-600 h-5"></p>
                </div>

                <div class="grid grid-cols-2 gap-8 mt-8 text-center">
                    <div>
                        <p>Mengetahui,</p>
                        <p class="font-bold">Kepala Sekolah,</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ $headmasterName }}</p>
                    </div>
                    <div>
                        <p>{{ $ujian->waktu_mulai?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</p>
                        <p class="font-bold">Pengawas Ruang Ujian,</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ $pengawas?->name ?? '....................................' }}</p>
                        @if (! empty($pengawas?->nomor_induk))
                            <p class="text-[11px] font-mono">NIP. {{ $pengawas->nomor_induk }}</p>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</body>
</html>
