<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Pemilos — {{ $event->judul }}</title>
    @vite(['resources/css/app.css'])
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 16mm;
            }
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
                padding: 0 !important;
            }
            .sheet {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-black p-4 sm:p-6">
    <div class="no-print max-w-3xl mx-auto mb-5 bg-white border border-slate-300 rounded-xl p-4 font-sans flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-sm font-bold">Berita Acara &amp; Rekap Hasil Pemilos</h1>
            <p class="text-xs text-slate-500">{{ $event->judul }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('evoting.panitia') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                Cetak Berita Acara (A4)
            </button>
        </div>
    </div>

    <div class="sheet max-w-[210mm] mx-auto bg-white border border-slate-300 shadow-sm p-8 sm:p-10 text-[10.5pt] leading-snug space-y-5">
        <!-- Kop Surat Resmi -->
        <div class="flex items-center justify-between gap-4 pb-2.5 border-b-4 border-double border-black">
            <div class="w-16 h-16 flex items-center justify-center shrink-0">
                @if ($dinasLogo)
                    <img src="{{ asset('storage/' . $dinasLogo) }}" alt="Logo Dinas" class="w-16 h-16 object-contain">
                @endif
            </div>
            <div class="text-center flex-1 leading-tight">
                @if ($schoolHeaderPemerintah)
                    <div class="text-[10pt] font-bold uppercase">{{ $schoolHeaderPemerintah }}</div>
                @endif
                @if ($schoolHeaderDinas)
                    <div class="text-[10pt] font-bold uppercase">{{ $schoolHeaderDinas }}</div>
                @endif
                <div class="text-[13pt] font-black uppercase">{{ $schoolName }}</div>
                @if ($schoolAksaraJawa)
                    <div class="text-[10.5pt]">{{ $schoolAksaraJawa }}</div>
                @endif
                @if ($schoolAddress)
                    <div class="text-[8.5pt]">{{ $schoolAddress }}</div>
                @endif
                @php
                    $kontak = array_filter([
                        $schoolPhone ? 'Telp: '.$schoolPhone : null,
                        $schoolFax ? 'Faks: '.$schoolFax : null,
                        $schoolEmail ? 'Email: '.$schoolEmail : null,
                        $schoolWebsite ? 'Laman: '.$schoolWebsite : null,
                    ]);
                @endphp
                @if ($kontak !== [])
                    <div class="text-[8pt]">{{ implode(' • ', $kontak) }}</div>
                @endif
            </div>
            <div class="w-16 h-16 flex items-center justify-center shrink-0">
                @if ($schoolLogo)
                    <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo Sekolah" class="w-16 h-16 object-contain">
                @endif
            </div>
        </div>

        <div class="text-center space-y-0.5">
            <h2 class="text-[12pt] font-bold uppercase underline">BERITA ACARA PEMUNGUTAN &amp; PENGHITUNGAN SUARA</h2>
            <div class="text-[10.5pt] font-semibold">{{ $event->judul }} &bull; Tahun Pelajaran {{ $event->tahun_pelajaran }}</div>
        </div>

        <p class="text-justify">
            Pada hari ini, <strong>{{ now()->translatedFormat('l, d F Y') }}</strong>, telah dilaksanakan pemungutan dan penghitungan suara elektronik (E-Voting OSIS / Pemilos) pada <strong>{{ $schoolName }}</strong> dengan hasil rekapitulasi resmi sebagai berikut:
        </p>

        <table class="w-full text-[10pt]">
            <tr>
                <td class="w-56 py-0.5">Jumlah Pemilih Terdaftar (DPT)</td>
                <td class="w-4">:</td>
                <td><strong>{{ $totalDpt }}</strong> orang</td>
            </tr>
            <tr>
                <td class="py-0.5">Pemilih Menggunakan Hak Suara</td>
                <td>:</td>
                <td><strong>{{ $totalVoted }}</strong> orang ({{ number_format($participationPercent, 2, ',', '.') }}%)</td>
            </tr>
            <tr>
                <td class="py-0.5">Pemilih Tidak Menggunakan Hak Suara</td>
                <td>:</td>
                <td><strong>{{ $totalPending }}</strong> orang</td>
            </tr>
            <tr>
                <td class="py-0.5">Total Suara Sah Masuk Kotak</td>
                <td>:</td>
                <td><strong>{{ $totalVotes }}</strong> suara</td>
            </tr>
        </table>

        <div>
            <div class="font-bold text-[10pt] mb-1.5">A. Hasil Perolehan Suara Pasangan Calon</div>
            <table class="w-full border-collapse border border-black text-[10pt]">
                <thead>
                    <tr class="bg-slate-100">
                        <th class="border border-black px-2 py-1.5 w-16 text-center">No. Urut</th>
                        <th class="border border-black px-3 py-1.5 text-left">Nama Pasangan Calon</th>
                        <th class="border border-black px-2 py-1.5 w-28 text-center">Jumlah Suara</th>
                        <th class="border border-black px-2 py-1.5 w-24 text-center">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kandidats as $k)
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center font-bold">{{ $k['no_urut'] }}</td>
                            <td class="border border-black px-3 py-1.5 font-semibold">{{ $k['nama'] }}</td>
                            <td class="border border-black px-2 py-1.5 text-center font-bold">{{ $k['votes'] }}</td>
                            <td class="border border-black px-2 py-1.5 text-center">{{ number_format($k['percent'], 2, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>
            <div class="font-bold text-[10pt] mb-1.5">B. Rekap Partisipasi per Kelas / Kelompok</div>
            <table class="w-full border-collapse border border-black text-[9.5pt]">
                <thead>
                    <tr class="bg-slate-100">
                        <th class="border border-black px-2 py-1 text-left">Kelas / Kelompok</th>
                        <th class="border border-black px-2 py-1 w-20 text-center">DPT</th>
                        <th class="border border-black px-2 py-1 w-24 text-center">Memilih</th>
                        <th class="border border-black px-2 py-1 w-24 text-center">Belum</th>
                        <th class="border border-black px-2 py-1 w-20 text-center">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kelasBreakdown as $row)
                        <tr>
                            <td class="border border-black px-2 py-1">{{ $row['label'] }}</td>
                            <td class="border border-black px-2 py-1 text-center">{{ $row['total'] }}</td>
                            <td class="border border-black px-2 py-1 text-center">{{ $row['voted'] }}</td>
                            <td class="border border-black px-2 py-1 text-center">{{ $row['pending'] }}</td>
                            <td class="border border-black px-2 py-1 text-center">{{ number_format($row['percent'], 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="text-justify">
            Demikian Berita Acara ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.
        </p>

        <div class="grid grid-cols-2 gap-8 pt-6 text-[10pt]">
            <div class="text-left pl-4">
                <div>Mengetahui,</div>
                <div>Kepala Sekolah</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ $headmasterName }}</div>
                <div>NIP {{ $headmasterNip }}</div>
            </div>
            <div class="text-left pl-10">
                <div>{{ $tempatTtd ? $tempatTtd.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                <div>Waka Kesiswaan / Panitia</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ $ketuaPanitiaName }}</div>
                <div>NIP {{ $ketuaPanitiaNip }}</div>
            </div>
        </div>
    </div>
</body>
</html>
