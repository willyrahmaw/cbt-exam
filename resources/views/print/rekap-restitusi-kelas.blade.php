<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Restitusi Kelas - {{ $kelasLabel }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            background-color: #e5e7eb;
            color: #000000;
        }
        .no-print {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .sheet {
            width: 330mm;
            min-height: 215mm;
            box-sizing: border-box;
            font-size: 9.5pt;
            line-height: 1.35;
        }
        .section-bar {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: 700;
            padding: 4px 10px;
            font-size: 9.5pt;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #374151;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.data-table thead th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: 700;
            text-align: center;
        }
        @media print {
            @page {
                size: 330mm 215mm;
                margin: 10mm 12mm;
            }
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                min-height: auto !important;
            }
            .section-bar, table.data-table thead th {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            thead {
                display: table-header-group;
            }
            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="py-6 px-3 sm:px-6">
    <div class="no-print max-w-[330mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-neutral-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="text-xs text-neutral-600">
            <strong>Cetak Rekap Restitusi (Per Kelas &ndash; F4 Landscape)</strong> &bull; {{ $kelasLabel }} &bull; {{ $periodeLabel }}
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url()->previous() }}" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">&larr; Kembali</a>
            <button type="button" onclick="window.print()" class="px-3.5 py-1.5 rounded-lg bg-[#1e3a5f] hover:bg-[#162d4b] text-white text-xs font-semibold cursor-pointer">Cetak (F4 Landscape)</button>
        </div>
    </div>

    <article class="sheet mx-auto bg-white border border-neutral-300 shadow-lg px-8 py-7">
        @include('print._kop-surat')

        <div class="text-center mt-3 mb-3">
            <h1 class="text-[12.5pt] font-bold uppercase underline tracking-wide">TABEL REKAPITULASI CATATAN PERILAKU &amp; RESTITUSI HARIAN</h1>
            <p class="text-[9.5pt] italic text-neutral-700">Berbasis Disiplin Positif &ndash; Kurikulum Merdeka</p>
        </div>

        <table class="w-full text-[9.2pt] mb-3 border-collapse">
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1" style="width: 130px;">Kelas</td>
                <td class="border border-neutral-400 px-2 py-1 font-bold" style="width: 30%;">{{ $kelasLabel }}</td>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1" style="width: 130px;">Periode</td>
                <td class="border border-neutral-400 px-2 py-1" style="width: 25%;">{{ $periodeLabel }}</td>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1" style="width: 120px;">Ringkasan</td>
                <td class="border border-neutral-400 px-2 py-1 font-semibold">
                    Total: {{ $stats['total'] }} | Selesai: {{ $stats['selesai'] }} | Pantau: {{ $stats['dalam_pemantauan'] }} | Tindak Lanjut: {{ $stats['perlu_tindak_lanjut'] }} | Ortu: {{ $stats['kolaborasi'] }}
                </td>
            </tr>
        </table>

        <!-- Tabel Rekap Harian Persis Sheet 3 Excel -->
        <table class="data-table mb-4">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 100px;">Hari / Tanggal</th>
                    <th style="width: 150px;">Nama Siswa</th>
                    <th>Deskripsi Kejadian (Fakta Objektif)</th>
                    <th style="width: 170px;">Keyakinan Kelas/Sekolah yang Belum Terpenuhi</th>
                    <th style="width: 190px;">Solusi / Komitmen Perbaikan (Hasil Restitusi)</th>
                    <th style="width: 95px;">Tindak Lanjut / Status</th>
                    <th style="width: 75px;">Paraf Siswa &amp; Guru</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $row->tanggal?->translatedFormat('l, d/m/Y') }}</td>
                        <td>
                            <div class="font-bold">{{ $row->siswa?->name ?? '-' }}</div>
                            @if (!$selectedKelas)
                                <div class="text-[8pt]">{{ $row->kelas?->nama ?? '-' }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="text-[8pt] font-semibold">
                                @if ($row->jenis === 'reward')
                                    [Apresiasi] {{ $row->kategori_masalah ?: 'Sikap & Karakter' }}
                                @else
                                    {{ $row->kategori_masalah ?: 'Kedisiplinan' }} &ndash; {{ \App\Models\CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS[$row->tingkat_kasus] ?? 'Ringan' }}
                                @endif
                            </div>
                            <div class="font-bold">{{ $row->judul }}</div>
                            @if ($row->keterangan)
                                <div class="text-[8.2pt]">{{ $row->keterangan }}</div>
                            @endif
                            @if ($row->evaluasi_pimpinan)
                                <div class="text-[8pt] mt-0.5 italic"><strong>Evaluasi KS:</strong> {{ $row->evaluasi_pimpinan }}</div>
                            @endif
                        </td>
                        <td>{{ $row->keyakinan_kelas ?: '-' }}</td>
                        <td>{{ $row->solusi_komitmen ?: '-' }}</td>
                        <td class="text-center font-semibold">{{ \App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$row->status_restitusi] ?? 'Dalam Pemantauan' }}</td>
                        <td></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-5 italic text-neutral-500">Belum ada catatan perilaku &amp; restitusi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if ($kolaborasiList->isNotEmpty())
            <div class="section-bar mb-1">Catatan Kolaborasi Orang Tua / Wali</div>
            <table class="data-table mb-4">
                <thead>
                    <tr>
                        <th style="width: 28px;">No</th>
                        <th style="width: 75px;">Tanggal</th>
                        <th style="width: 150px;">Nama Siswa</th>
                        <th style="width: 110px;">Bentuk Komunikasi</th>
                        <th>Poin Diskusi &amp; Kesepakatan Bersama di Rumah</th>
                        <th style="width: 100px;">Tanda Tangan Ortu/Wali</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kolaborasiList as $kIdx => $k)
                        <tr>
                            <td class="text-center">{{ $kIdx + 1 }}</td>
                            <td class="text-center">{{ $k->tanggal?->format('d/m/Y') }}</td>
                            <td class="font-bold">{{ $k->siswa?->name ?? '-' }}</td>
                            <td class="text-center">{{ \App\Models\KolaborasiOrtu::BENTUK_OPTIONS[$k->bentuk_komunikasi] ?? $k->bentuk_komunikasi }}</td>
                            <td>
                                <div>{{ $k->poin_diskusi }}</div>
                                @if ($k->kesepakatan)
                                    <div class="mt-0.5"><strong>Kesepakatan:</strong> {{ $k->kesepakatan }}</div>
                                @endif
                            </td>
                            <td></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="grid grid-cols-2 gap-12 text-center text-[9.5pt] mt-5 break-inside-avoid">
            <div>
                <div>Mengetahui,</div>
                <div>Kepala {{ $schoolName }}</div>
                <div class="h-14"></div>
                <div class="font-bold underline">{{ $headmasterName }}</div>
                <div>NIP. {{ $headmasterNip }}</div>
            </div>
            <div>
                <div>{{ now()->translatedFormat('d F Y') }}</div>
                <div>{{ $selectedKelas?->waliKelas ? 'Wali Kelas '.$selectedKelas->nama : 'Guru BK / Wali Kelas' }}</div>
                <div class="h-14"></div>
                <div class="font-bold underline">{{ $selectedKelas?->waliKelas?->name ?? ($printedBy->name ?? '-') }}</div>
                <div>NIP. {{ $selectedKelas?->waliKelas?->nomor_induk ?: ($printedBy->nomor_induk ?: '-') }}</div>
            </div>
        </div>
    </article>
</body>
</html>
