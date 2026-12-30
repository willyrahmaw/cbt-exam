<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Semua Ruang - {{ $ujian->judul }}</title>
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
            <strong>Cetak Massal Daftar Hadir:</strong> {{ $ujian->judul }} ({{ $roomBundles->count() }} Ruang)
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ request()->fullUrlWithQuery(['all_rooms' => null]) }}" class="px-3.5 py-2 rounded-lg border border-neutral-300 text-xs font-semibold hover:bg-neutral-50">
                &larr; Mode 1 Ruang
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                Cetak / Simpan PDF ({{ $roomBundles->count() }} Ruang)
            </button>
        </div>
    </div>

    <div class="max-w-4xl mx-auto py-6 space-y-8 print:py-0 print:space-y-0">
        @foreach ($roomBundles as $bundle)
            @php
                $ruang = $bundle['ruang'];
                $pengawas = $bundle['pengawas'];
                $students = $bundle['students'];
            @endphp
            <section class="room-sheet bg-white border border-neutral-200 shadow-sm p-8 print:p-0 text-xs">
                @include('print._kop-surat', [
                    'schoolName' => $schoolName,
                    'schoolAddress' => $schoolAddress,
                    'schoolLogo' => $schoolLogo,
                    'title' => 'DAFTAR HADIR PESERTA UJIAN',
                    'subtitle' => "Tahun Pelajaran {$academicYear} • Semester {$semester}",
                ])

                <div class="grid grid-cols-2 gap-x-6 gap-y-1 mt-4 mb-3">
                    <div class="flex"><span class="w-32 font-bold">Mata Pelajaran</span><span class="w-3">:</span><span>{{ $ujian->mataPelajaran?->nama ?? '-' }}</span></div>
                    <div class="flex"><span class="w-32 font-bold">Ruang / Sesi</span><span class="w-3">:</span><span class="font-bold">{{ $ruang->ruangUjian?->nama ?? '-' }} ({{ $ruang->sesi }})</span></div>
                    <div class="flex"><span class="w-32 font-bold">Judul Ujian</span><span class="w-3">:</span><span>{{ $ujian->judul }}</span></div>
                    <div class="flex"><span class="w-32 font-bold">Tanggal</span><span class="w-3">:</span><span>{{ $ujian->waktu_mulai?->translatedFormat('d F Y') ?? '-' }}</span></div>
                </div>

                <table class="w-full border-collapse border border-neutral-900 text-[11px]">
                    <thead class="bg-neutral-100">
                        <tr>
                            <th class="border border-neutral-900 py-1.5 px-2 w-10 text-center">No</th>
                            <th class="border border-neutral-900 py-1.5 px-2 w-28 text-center">NIS / NISN</th>
                            <th class="border border-neutral-900 py-1.5 px-2 text-left">Nama Peserta</th>
                            <th class="border border-neutral-900 py-1.5 px-2 w-20 text-center">Kelas</th>
                            <th class="border border-neutral-900 py-1.5 px-2 w-36 text-center" colspan="2">Tanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $i => $st)
                            <tr>
                                <td class="border border-neutral-900 py-1.5 px-2 text-center">{{ $i + 1 }}</td>
                                <td class="border border-neutral-900 py-1.5 px-2 text-center font-mono">
                                    {{ $st->nis ?: '-' }} / {{ $st->nomor_induk ?: '-' }}
                                </td>
                                <td class="border border-neutral-900 py-1.5 px-2 font-semibold">{{ $st->name }}</td>
                                <td class="border border-neutral-900 py-1.5 px-2 text-center">{{ $st->kelas?->nama ?? '-' }}</td>
                                <td class="border border-neutral-900 py-1.5 px-2 w-18 text-[10px]">{{ ($i + 1) % 2 === 1 ? ($i + 1).'.' : '' }}</td>
                                <td class="border border-neutral-900 py-1.5 px-2 w-18 text-[10px]">{{ ($i + 1) % 2 === 0 ? ($i + 1).'.' : '' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="border border-neutral-900 py-4 text-center text-neutral-500">Belum ada peserta terplotting di ruang ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="grid grid-cols-2 gap-8 mt-6 text-center">
                    <div>
                        <p class="font-bold">Mengetahui,</p>
                        <p class="font-bold">Kepala Sekolah,</p>
                        <div class="h-14"></div>
                        <p class="font-bold underline">{{ $headmasterName }}</p>
                    </div>
                    <div>
                        <p>{{ $ujian->waktu_mulai?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</p>
                        <p class="font-bold">Pengawas Ruang Ujian,</p>
                        <div class="h-14"></div>
                        <p class="font-bold underline">{{ $pengawas?->name ?? '....................................' }}</p>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</body>
</html>
