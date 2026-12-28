<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAST Hasil E-Voting OSIS (Pemilos) — {{ $event?->judul ?? $schoolName }}</title>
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
<body class="bg-neutral-100 text-black p-4 sm:p-6">
    <!-- Toolbar Pengaturan Cetak -->
    <div class="no-print max-w-4xl mx-auto mb-5 bg-white border border-neutral-300 rounded-xl p-4 font-sans space-y-3 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-sm font-bold text-neutral-900">Berita Acara Serah Terima (BAST) Hasil E-Voting OSIS / Pemilos</h1>
                <p class="text-xs text-neutral-500">Dokumen resmi serah terima hasil pemungutan suara dari Panitia Pemilos kepada Kepala Sekolah.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('evoting.panitia.hasil', $event ? ['event' => $event->id] : []) }}" class="px-3 py-2 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">
                    Kembali
                </a>
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                    Cetak / PDF (A4)
                </button>
            </div>
        </div>

        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 pt-2 border-t border-neutral-200 text-xs">
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Event Pemilihan</label>
                <select name="event" class="w-full px-2 py-1.5 rounded border border-neutral-300 bg-white">
                    @foreach ($events as $ev)
                        <option value="{{ $ev->id }}" @selected($event?->id === $ev->id)>{{ $ev->judul }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Nomor BAST</label>
                <input type="text" name="nomor_bast" value="{{ $nomorBast }}" class="w-full px-2 py-1.5 rounded border border-neutral-300 font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Tanggal</label>
                <input type="text" name="tanggal_bast" value="{{ $tanggalBast }}" class="w-full px-2 py-1.5 rounded border border-neutral-300">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Ketua Panitia (Pihak I)</label>
                <input type="text" name="pihak_pertama" value="{{ $pihakPertamaNama }}" class="w-full px-2 py-1.5 rounded border border-neutral-300">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">NIP Panitia</label>
                <div class="flex gap-1">
                    <input type="text" name="pihak_pertama_nip" value="{{ $pihakPertamaNip }}" class="w-full px-2 py-1.5 rounded border border-neutral-300">
                    <button type="submit" class="px-2.5 py-1.5 rounded bg-neutral-900 text-white font-semibold cursor-pointer">OK</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Lembar A4 Resmi -->
    <div class="sheet max-w-[210mm] mx-auto bg-white border border-neutral-300 shadow-sm p-8 sm:p-10 text-[10pt] leading-snug space-y-4">
        <!-- Kop Surat Otomatis -->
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
            <h2 class="text-[12pt] font-bold uppercase underline">BERITA ACARA SERAH TERIMA HASIL E-VOTING (PEMILOS)</h2>
            <div class="text-[10pt] font-semibold">
                {{ $event?->judul ?? 'Pemilihan OSIS / Pemilos' }}
                @if ($event) &bull; Tahun Pelajaran {{ $event->tahun_pelajaran }} @endif
            </div>
            <div class="text-[9.5pt]">Nomor: {{ $nomorBast }}</div>
        </div>

        <p class="text-justify">
            Pada hari ini, tanggal <strong>{{ $tanggalBast }}</strong>, bertempat di <strong>{{ $tempatTtd ?: $schoolName }}</strong>, kami yang bertanda tangan di bawah ini:
        </p>

        <table class="w-full text-[9.5pt]">
            <tr>
                <td class="w-6 align-top font-bold">1.</td>
                <td class="w-28 align-top">Nama / NIP</td>
                <td class="w-3 align-top">:</td>
                <td><strong>{{ $pihakPertamaNama }}</strong> (NIP {{ $pihakPertamaNip }}) &mdash; {{ $pihakPertamaJabatan }} (selanjutnya disebut <strong>PIHAK PERTAMA</strong>)</td>
            </tr>
            <tr>
                <td class="align-top font-bold pt-1">2.</td>
                <td class="align-top pt-1">Nama / NIP</td>
                <td class="align-top pt-1">:</td>
                <td class="pt-1"><strong>{{ $headmasterName }}</strong> (NIP {{ $headmasterNip }}) &mdash; Kepala {{ $schoolName }} (selanjutnya disebut <strong>PIHAK KEDUA</strong>)</td>
            </tr>
        </table>

        <p class="text-justify">
            PIHAK PERTAMA menyerahkan kepada PIHAK KEDUA hasil resmi pemungutan dan penghitungan suara elektronik (<strong>E-Voting / Pemilos</strong>) dengan rincian sebagai berikut:
        </p>

        <table class="w-full text-[9.5pt]">
            <tr>
                <td class="w-56 py-0.5">Jumlah Pemilih Terdaftar (DPT)</td>
                <td class="w-4">:</td>
                <td><strong>{{ $totalDpt }}</strong> orang</td>
            </tr>
            <tr>
                <td class="py-0.5">Jumlah Pemilih Menggunakan Hak Suara</td>
                <td>:</td>
                <td><strong>{{ $totalVoted }}</strong> orang ({{ number_format($participationPercent, 2, ',', '.') }}%)</td>
            </tr>
            <tr>
                <td class="py-0.5">Jumlah Pemilih Tidak Menggunakan Hak Suara</td>
                <td>:</td>
                <td><strong>{{ $totalPending }}</strong> orang</td>
            </tr>
            <tr>
                <td class="py-0.5">Total Suara Masuk Kotak</td>
                <td>:</td>
                <td><strong>{{ $totalVotes }}</strong> suara</td>
            </tr>
        </table>

        <div>
            <div class="font-bold text-[10pt] mb-1">Rekapitulasi Perolehan Suara Pasangan Calon</div>
            <table class="w-full border-collapse border border-black text-[9.5pt]">
                <thead>
                    <tr class="bg-neutral-100">
                        <th class="border border-black px-2 py-1.5 w-16 text-center">No. Urut</th>
                        <th class="border border-black px-3 py-1.5 text-left">Nama Pasangan Calon</th>
                        <th class="border border-black px-2 py-1.5 w-28 text-center">Jumlah Suara</th>
                        <th class="border border-black px-2 py-1.5 w-24 text-center">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kandidats as $k)
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center font-bold">{{ $k['no_urut'] }}</td>
                            <td class="border border-black px-3 py-1.5 font-semibold">{{ $k['nama'] }}</td>
                            <td class="border border-black px-2 py-1.5 text-center font-bold">{{ $k['votes'] }}</td>
                            <td class="border border-black px-2 py-1.5 text-center">{{ number_format($k['percent'], 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="border border-black px-3 py-3 text-center text-neutral-500">Belum ada data paslon.</td>
                        </tr>
                    @endforelse
                    @if ($event?->allow_abstain || $abstainVotes > 0)
                        <tr>
                            <td class="border border-black px-2 py-1.5 text-center font-bold">&mdash;</td>
                            <td class="border border-black px-3 py-1.5 font-semibold">Kotak Kosong / Abstain</td>
                            <td class="border border-black px-2 py-1.5 text-center font-bold">{{ $abstainVotes }}</td>
                            <td class="border border-black px-2 py-1.5 text-center">
                                {{ $totalVotes > 0 ? number_format(($abstainVotes / $totalVotes) * 100, 2, ',', '.') : '0,00' }}%
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if (! empty($isTie))
            <p class="text-justify">
                Berdasarkan rekapitulasi di atas, terdapat <strong>perolehan suara terbanyak yang sama (SERI / IMBANG)</strong> yaitu:
                @foreach ($tiedWinners as $tw)
                    <strong>Paslon No. {{ $tw['no_urut'] }} ({{ $tw['nama'] }})</strong> ({{ $tw['votes'] }} suara / {{ number_format($tw['percent'], 2, ',', '.') }}%)@if (! $loop->last), @endif
                @endforeach.
                Sesuai ketentuan pelaksanaan, panitia bersama sekolah perlu menetapkan tindak lanjut berupa <strong>pemungutan suara putaran kedua (run-off)</strong> atau mekanisme penentuan resmi lainnya sebelum penerbitan SK penetapan pemenang.
            </p>
        @elseif ($winner)
            <p class="text-justify">
                Berdasarkan rekapitulasi di atas, pasangan calon dengan perolehan suara terbanyak adalah <strong>Paslon No. {{ $winner['no_urut'] }} ({{ $winner['nama'] }})</strong> dengan perolehan <strong>{{ $winner['votes'] }} suara ({{ number_format($winner['percent'], 2, ',', '.') }}%)</strong>.
            </p>
        @endif

        <p class="text-justify">
            Demikian Berita Acara Serah Terima Hasil E-Voting (Pemilos) ini dibuat dengan sebenar-benarnya untuk dapat digunakan sebagaimana mestinya.
        </p>

        <div class="grid grid-cols-2 gap-8 pt-6 text-[10pt]">
            <div class="pl-4">
                <div>PIHAK PERTAMA</div>
                <div>{{ $pihakPertamaJabatan }}</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ $pihakPertamaNama }}</div>
                <div>NIP {{ $pihakPertamaNip }}</div>
            </div>
            <div class="pl-8">
                <div>{{ $tempatTtd ? $tempatTtd.', ' : '' }}{{ $tanggalBast }}</div>
                <div>PIHAK KEDUA &mdash; Kepala Sekolah</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ $headmasterName }}</div>
                <div>NIP {{ $headmasterNip }}</div>
            </div>
        </div>
    </div>
</body>
</html>
