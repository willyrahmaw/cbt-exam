<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lembar Restitusi - {{ $record->siswa?->name ?? 'Siswa' }}</title>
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
            font-size: 11pt;
            line-height: 1.45;
        }
        .section-bar {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: 700;
            padding: 5px 10px;
            font-size: 10.5pt;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .q-label {
            background-color: #ebf3f5;
            border: 1px solid #94a3b8;
            border-bottom: none;
            padding: 5px 10px;
            font-weight: 700;
            font-size: 10.5pt;
        }
        .q-box {
            border: 1px solid #94a3b8;
            padding: 8px 10px;
            min-height: 64px;
            font-size: 11pt;
            white-space: pre-line;
        }
        @media print {
            @page {
                size: 210mm 297mm;
                margin: 12mm 16mm;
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
            .section-bar, .q-label {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>
<body class="py-6 px-3 sm:px-6">
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-neutral-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="text-xs text-neutral-600">
            <strong>Lembar Dialog &amp; Refleksi Restitusi (A4)</strong> &bull; {{ $record->siswa?->name ?? '-' }} ({{ $record->kelas?->nama ?? '-' }})
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url()->previous() }}" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">&larr; Kembali</a>
            <button type="button" onclick="window.print()" class="px-3.5 py-1.5 rounded-lg bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-semibold cursor-pointer">Cetak (A4)</button>
        </div>
    </div>

    <article class="sheet mx-auto bg-white border border-neutral-300 shadow-lg px-12 py-10">
        @include('print._kop-surat')

        <div class="text-center mt-5 mb-5">
            <h1 class="text-[13pt] font-bold uppercase underline tracking-wide">LEMBAR DIALOG &amp; REFLEKSI RESTITUSI (INDIVIDU)</h1>
            <p class="text-[10pt] italic text-neutral-700 mt-0.5">Pendekatan Disiplin Positif &ndash; Kurikulum Merdeka</p>
        </div>

        <table class="w-full text-[10.5pt] mb-5 border-collapse">
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2.5 py-1.5" style="width: 190px;">Nama Siswa</td>
                <td class="border border-neutral-400 px-2.5 py-1.5 font-bold">{{ $record->siswa?->name ?? '-' }} <span class="font-normal">(NIS: {{ $record->siswa?->nomor_induk ?: '-' }})</span></td>
            </tr>
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2.5 py-1.5">Kelas / Tanggal Sesi</td>
                <td class="border border-neutral-400 px-2.5 py-1.5">{{ $record->kelas?->nama ?? '-' }} / {{ $record->tanggal?->translatedFormat('l, d F Y') ?? '-' }}</td>
            </tr>
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2.5 py-1.5">Guru Pendamping / BK</td>
                <td class="border border-neutral-400 px-2.5 py-1.5">{{ $record->pencatat?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="border border-neutral-400 bg-[#ebf3f5] font-bold px-2.5 py-1.5">Kategori / Tingkat &amp; Status</td>
                <td class="border border-neutral-400 px-2.5 py-1.5">{{ $record->kategori_masalah ?: 'Kedisiplinan' }} ({{ \App\Models\CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS[$record->tingkat_kasus] ?? 'Ringan' }}) &bull; {{ \App\Models\CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$record->status_restitusi] ?? 'Dalam Pemantauan' }}</td>
            </tr>
        </table>

        <div class="section-bar mb-2">A. Kronologi &amp; Dialog Restitusi</div>

        <div class="mb-2.5">
            <div class="q-label">1. Apa yang terjadi? (Ceritakan fakta kejadian secara objektif)</div>
            <div class="q-box">{{ trim($record->judul.($record->keterangan ? "\n".$record->keterangan : '')) }}</div>
        </div>

        <div class="mb-2.5">
            <div class="q-label">2. Validasi Tindakan: Apa alasan atau kebutuhan siswa yang ingin dipenuhi?</div>
            <div class="q-box">{{ $record->alasan_validasi ?: '' }}</div>
        </div>

        <div class="mb-4">
            <div class="q-label">3. Menanyakan Keyakinan: Keyakinan kelas / sekolah mana yang belum dijalankan?</div>
            <div class="q-box">{{ $record->keyakinan_kelas ?: '' }}</div>
        </div>

        <div class="section-bar mb-2">B. Rencana Perbaikan (Komitmen Siswa)</div>

        <div class="mb-2.5">
            <div class="q-label">1. &ldquo;Apa yang bisa kamu lakukan sekarang untuk memperbaiki keadaan ini?&rdquo;</div>
            <div class="q-box">{{ $record->solusi_komitmen ?: '' }}</div>
        </div>

        <div class="mb-5">
            <div class="q-label">2. &ldquo;Bagaimana langkahmu agar hal ini tidak terulang lagi di kemudian hari?&rdquo;</div>
            <div class="q-box">{{ $record->langkah_pencegahan ?: '' }}</div>
        </div>

        <div class="section-bar mb-3">C. Pengesahan Komitmen</div>

        <div class="grid grid-cols-2 gap-10 text-center text-[10.5pt] mt-4">
            <div>
                <div>Siswa yang Berkomitmen,</div>
                <div class="h-18"></div>
                <div class="font-bold underline">{{ $record->siswa?->name ?? '( .............................. )' }}</div>
                <div class="text-[9.5pt]">NIS. {{ $record->siswa?->nomor_induk ?: '-' }}</div>
            </div>
            <div>
                <div>Guru Pendamping / Wali Kelas / BK,</div>
                <div class="h-18"></div>
                <div class="font-bold underline">{{ $record->pencatat?->name ?? '( .............................. )' }}</div>
                <div class="text-[9.5pt]">NIP. {{ $record->pencatat?->nomor_induk ?: '-' }}</div>
            </div>
        </div>
    </article>
</body>
</html>
