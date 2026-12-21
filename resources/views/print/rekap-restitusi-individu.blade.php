<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Restitusi Individu - {{ $siswa->name }}</title>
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
            width: 210mm;
            min-height: 297mm;
            box-sizing: border-box;
            font-size: 10pt;
            line-height: 1.4;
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
            font-size: 9pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #374151;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.data-table thead th {
            background-color: #ebf3f5;
            font-weight: 700;
            text-align: center;
        }
        @media print {
            @page {
                size: 210mm 297mm;
                margin: 12mm 14mm;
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
            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="py-6 px-3 sm:px-6">
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-neutral-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="text-xs text-neutral-600">
            <strong>Cetak Rekap Restitusi (Per Individu &ndash; A4)</strong> &bull; {{ $siswa->name }} ({{ $siswa->kelas?->nama ?? '-' }})
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url()->previous() }}" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">&larr; Kembali</a>
            <button type="button" onclick="window.print()" class="px-3.5 py-1.5 rounded-lg bg-[#1e3a5f] hover:bg-[#162d4b] text-white text-xs font-semibold cursor-pointer">Cetak (A4)</button>
        </div>
    </div>

    <article class="sheet mx-auto bg-white border border-neutral-300 shadow-lg px-10 py-8">
        @include('print._kop-surat')

        <div class="text-center mt-4 mb-4">
            <h1 class="text-[12.5pt] font-bold uppercase underline tracking-wide">REKAPITULASI CATATAN PERILAKU &amp; RESTITUSI PESERTA DIDIK</h1>
            <p class="text-[9.5pt] italic text-neutral-700">Pendekatan Disiplin Positif &ndash; Kurikulum Merdeka (Rekap Per Individu)</p>
        </div>

        <table class="w-full text-[9.5pt] mb-4 border-collapse">
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1" style="width: 150px;">Nama Siswa</td>
                <td class="border border-neutral-400 px-2 py-1 font-bold" style="width: 42%;">{{ $siswa->name }}</td>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1" style="width: 130px;">Kelas</td>
                <td class="border border-neutral-400 px-2 py-1">{{ $siswa->kelas?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1">NIS / NISN</td>
                <td class="border border-neutral-400 px-2 py-1">{{ $siswa->nomor_induk ?: '-' }}</td>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2 py-1">Periode Rekap</td>
                <td class="border border-neutral-400 px-2 py-1">{{ $periodeLabel }}</td>
            </tr>
        </table>

        <!-- Ringkasan Statistik -->
        <table class="data-table mb-4">
            <thead>
                <tr>
                    <th>Total Catatan</th>
                    <th>Selesai / Terpantau Baik</th>
                    <th>Dalam Pemantauan</th>
                    <th>Perlu Tindak Lanjut</th>
                    <th>Kolaborasi Orang Tua</th>
                </tr>
            </thead>
            <tbody>
                <tr class="text-center font-bold">
                    <td>{{ $stats['total'] }} Kasus</td>
                    <td>{{ $stats['selesai'] }} Kasus</td>
                    <td>{{ $stats['dalam_pemantauan'] }} Kasus</td>
                    <td>{{ $stats['perlu_tindak_lanjut'] }} Kasus</td>
                    <td>{{ $stats['kolaborasi'] }} Sesi</td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Rekap Harian Individu -->
        <div class="section-bar mb-1">A. Riwayat Catatan Perilaku &amp; Restitusi</div>
        <table class="data-table mb-4">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 82px;">Hari / Tanggal</th>
                    <th>Deskripsi Kejadian (Fakta Objektif)</th>
                    <th>Keyakinan Kelas / Sekolah</th>
                    <th>Solusi / Komitmen Perbaikan</th>
                    <th style="width: 85px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $row->tanggal?->translatedFormat('l, d/m/Y') }}</td>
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
                                <div class="text-[8.5pt]">{{ $row->keterangan }}</div>
                            @endif
                            @if ($row->evaluasi_pimpinan)
                                <div class="text-[8pt] mt-0.5 italic"><strong>Evaluasi KS:</strong> {{ $row->evaluasi_pimpinan }}</div>
                            @endif
                        </td>
                        <td>{{ $row->keyakinan_kelas ?: '-' }}</td>
                        <td>{{ $row->solusi_komitmen ?: '-' }}</td>
                        <td class="text-center font-semibold">{{ \App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$row->status_restitusi] ?? 'Dalam Pemantauan' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 italic text-neutral-500">Belum ada catatan perilaku &amp; restitusi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <!-- Tabel Kolaborasi Ortu Individu -->
        <div class="section-bar mb-1">B. Catatan Kolaborasi Orang Tua / Wali</div>
        <table class="data-table mb-6">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 72px;">Tanggal</th>
                    <th style="width: 90px;">Komunikasi</th>
                    <th>Poin Diskusi &amp; Kesepakatan Bersama di Rumah</th>
                    <th style="width: 95px;">Guru</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kolaborasiList as $kIdx => $k)
                    <tr>
                        <td class="text-center">{{ $kIdx + 1 }}</td>
                        <td class="text-center">{{ $k->tanggal?->format('d/m/Y') }}</td>
                        <td class="text-center">{{ \App\Models\KolaborasiOrtu::BENTUK_OPTIONS[$k->bentuk_komunikasi] ?? $k->bentuk_komunikasi }}</td>
                        <td>
                            <div>{{ $k->poin_diskusi }}</div>
                            @if ($k->kesepakatan)
                                <div class="mt-0.5"><strong>Kesepakatan:</strong> {{ $k->kesepakatan }}</div>
                            @endif
                        </td>
                        <td>{{ $k->pencatat?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-3 italic text-neutral-500">Belum ada catatan kolaborasi orang tua pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="grid grid-cols-2 gap-10 text-center text-[9.5pt] mt-6 break-inside-avoid">
            <div>
                <div>Mengetahui,</div>
                <div>Orang Tua / Wali Siswa</div>
                <div class="h-16"></div>
                <div class="font-bold">( .............................. )</div>
            </div>
            <div>
                <div>{{ now()->translatedFormat('d F Y') }}</div>
                <div>Wali Kelas / Guru BK</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ $printedBy->name ?? 'Guru Pendamping' }}</div>
                <div>NIP. {{ $printedBy->nomor_induk ?: '-' }}</div>
            </div>
        </div>
    </article>
</body>
</html>
