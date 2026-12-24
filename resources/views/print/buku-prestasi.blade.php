<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi Siswa Berprestasi — {{ $schoolName }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 14mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Times New Roman', Times, Georgia, serif;
            font-size: 12px;
            color: #000000;
            background: #e5e7eb;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 30;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #111827;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .toolbar form { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .toolbar select, .toolbar input, .toolbar button, .toolbar a {
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #374151;
            background: #1f2937;
            color: #f9fafb;
            text-decoration: none;
            cursor: pointer;
        }
        .toolbar input { cursor: text; font-weight: 500; }
        .toolbar input::placeholder { color: #9ca3af; }
        .toolbar .btn-primary { background: #1d4ed8; border-color: #1d4ed8; }
        .toolbar .btn-success { background: #047857; border-color: #047857; }

        .sheet {
            max-width: 1120px;
            margin: 22px auto 36px;
            background: #ffffff;
            padding: 28px 36px;
            box-shadow: 0 6px 24px rgba(0,0,0,0.12);
        }

        /* Kop Surat Resmi */
        .kop {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px solid #000000;
            position: relative;
        }
        .kop::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -5px;
            border-bottom: 1px solid #000000;
        }
        .kop-logo {
            width: 72px;
            height: 72px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .kop-spacer { width: 72px; flex-shrink: 0; }
        .kop-text {
            flex: 1;
            text-align: center;
            line-height: 1.25;
        }
        .kop-gov {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .kop-school {
            font-size: 19px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0;
            letter-spacing: 0.4px;
        }
        .kop-detail {
            font-size: 10.5px;
            line-height: 1.35;
        }

        /* Judul Dokumen */
        .doc-title {
            text-align: center;
            margin: 18px 0 14px;
        }
        .doc-title h1 {
            margin: 0;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }
        .doc-title p {
            margin: 4px 0 0;
            font-size: 11px;
        }

        /* Tabel Ringkasan Statistik Resmi */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 11px;
        }
        .summary-table th, .summary-table td {
            border: 1px solid #000000;
            padding: 5px 8px;
            text-align: center;
        }
        .summary-table th {
            background: #f3f4f6;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
        }
        .summary-table td {
            font-size: 13px;
            font-weight: bold;
        }

        /* Tabel Utama Rekap Prestasi */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        .data-table th, .data-table td {
            border: 1px solid #000000;
            padding: 6px 7px;
            vertical-align: middle;
        }
        .data-table thead th {
            background: #f3f4f6;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 10px;
            line-height: 1.25;
        }
        .data-table tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .text-center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .photo-thumb {
            width: 38px;
            height: 50px;
            object-fit: cover;
            border: 1px solid #9ca3af;
            display: block;
            margin: 0 auto;
        }
        .empty-cell {
            text-align: center;
            padding: 28px 16px;
            font-style: italic;
        }

        /* Blok Tanda Tangan Resmi */
        .signature-row {
            margin-top: 26px;
            display: flex;
            justify-content: space-between;
            padding: 0 28px;
            font-size: 11.5px;
            line-height: 1.4;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sig-box {
            width: 260px;
            text-align: left;
        }
        .sig-space { height: 62px; }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }

        @media print {
            body { background: #ffffff; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0;
                padding: 0;
                box-shadow: none;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ $backUrl }}">&larr; Kembali ke Data Prestasi</a>
        <form method="GET" action="{{ $filterUrl }}">
            <select name="tahun_pelajaran">
                <option value="">Semua TP</option>
                @foreach ($yearOptions as $y)
                    <option value="{{ $y }}" @selected($filters['tahun_pelajaran'] === $y)>TP {{ $y }}</option>
                @endforeach
            </select>
            <select name="semester">
                <option value="">Semua Semester</option>
                <option value="Ganjil" @selected($filters['semester'] === 'Ganjil')>Ganjil</option>
                <option value="Genap" @selected($filters['semester'] === 'Genap')>Genap</option>
            </select>
            <select name="kategori">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriOptions as $kat)
                    <option value="{{ $kat }}" @selected($filters['kategori'] === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
            <select name="tingkat">
                <option value="">Semua Tingkat</option>
                @foreach ($tingkatOptions as $tg)
                    <option value="{{ $tg }}" @selected($filters['tingkat'] === $tg)>{{ $tg }}</option>
                @endforeach
            </select>
            <input type="text" name="tempat" value="{{ $tempatSurat }}" placeholder="Tempat (cth: Wonosari)" style="width:140px;">
            <input type="text" name="tanggal" value="{{ $tanggalSurat }}" placeholder="Tanggal Cetak" style="width:130px;">
            <input type="text" name="koordinator_nama" value="{{ $koordinatorNama }}" placeholder="Nama Koordinator / BK" style="width:155px;">
            <input type="text" name="koordinator_nip" value="{{ $koordinatorNip }}" placeholder="NIP Koordinator" style="width:130px;">
            <button type="submit" class="btn-primary">Terapkan</button>
            <button type="button" class="btn-success" onclick="window.print()">Cetak / Simpan PDF</button>
        </form>
    </div>

    <div class="sheet">
        <!-- Kop Surat Resmi -->
        <div class="kop">
            @if ($schoolLogo)
                <img class="kop-logo" src="{{ asset('storage/'.$schoolLogo) }}" alt="Logo Sekolah">
            @else
                <div class="kop-spacer"></div>
            @endif
            <div class="kop-text">
                @if ($kabupaten)
                    <div class="kop-gov">Pemerintah Kabupaten {{ $kabupaten }} &bull; Dinas Pendidikan</div>
                @endif
                <div class="kop-school">{{ $schoolName }}</div>
                <div class="kop-detail">
                    @if ($schoolAddress) {{ $schoolAddress }}<br> @endif
                    {{ collect([
                        $schoolPhone ? 'Telp. '.$schoolPhone : null,
                        $schoolWebsite ? 'Laman: '.$schoolWebsite : null,
                        $schoolSocial ? 'Instagram: '.$schoolSocial : null,
                    ])->filter()->implode('  |  ') }}
                </div>
            </div>
            <div class="kop-spacer"></div>
        </div>

        <!-- Judul Dokumen -->
        <div class="doc-title">
            <h1>Laporan Rekapitulasi Data Siswa Berprestasi</h1>
            <p>
                Tahun Pelajaran: <strong>{{ $filters['tahun_pelajaran'] ?: 'Semua' }}</strong>
                &nbsp;|&nbsp; Semester: <strong>{{ $filters['semester'] ?: 'Semua' }}</strong>
                &nbsp;|&nbsp; Kategori: <strong>{{ $filters['kategori'] ?: 'Semua' }}</strong>
                &nbsp;|&nbsp; Tingkat: <strong>{{ $filters['tingkat'] ?: 'Semua' }}</strong>
            </p>
        </div>

        <!-- Tabel Ringkasan -->
        <table class="summary-table">
            <thead>
                <tr>
                    <th>Total Prestasi</th>
                    <th>Juara 1 / Emas</th>
                    <th>Juara 2 / Perak</th>
                    <th>Juara 3 / Perunggu</th>
                    <th>Nasional / Int.</th>
                    <th>Provinsi</th>
                    <th>Kabupaten</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $stats['total'] }}</td>
                    <td>{{ $stats['juara_1'] }}</td>
                    <td>{{ $stats['juara_2'] }}</td>
                    <td>{{ $stats['juara_3'] }}</td>
                    <td>{{ $stats['nasional'] }}</td>
                    <td>{{ $stats['provinsi'] }}</td>
                    <td>{{ $stats['kabupaten'] }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Data Resmi -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th style="width:52px;">Foto</th>
                    <th style="width:185px;">Nama Siswa / NIS</th>
                    <th style="width:72px;">Kelas</th>
                    <th style="width:88px;">Kategori</th>
                    <th style="width:82px;">Tingkat</th>
                    <th>Nama / Cabang Lomba</th>
                    <th style="width:92px;">Peringkat</th>
                    <th style="width:175px;">Penyelenggara</th>
                    <th style="width:94px;">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">
                            @if ($item->foto_path)
                                <img class="photo-thumb" src="{{ asset('storage/'.$item->foto_path) }}" alt="{{ $item->siswa?->name }}">
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <strong>{{ $item->siswa?->name ?? '-' }}</strong><br>
                            <span style="font-size:10px;">NIS: {{ $item->siswa?->nis ?: ($item->siswa?->nomor_induk ?: '-') }}</span>
                        </td>
                        <td class="text-center nowrap">{{ $item->kelas?->nama ?? '-' }}</td>
                        <td class="text-center nowrap">{{ $item->kategori_lomba }}</td>
                        <td class="text-center nowrap">{{ $item->tingkat }}</td>
                        <td>{{ $item->nama_lomba }}</td>
                        <td class="text-center"><strong>{{ $item->peringkat }}</strong></td>
                        <td>{{ $item->nama_penyelenggara }}</td>
                        <td class="text-center nowrap">{{ $item->tanggal_lomba?->translatedFormat('d/m/Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="empty-cell">Tidak ada data siswa berprestasi sesuai filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pengesahan / Tanda Tangan -->
        <div class="signature-row">
            <div class="sig-box">
                <div>&nbsp;</div>
                <div>Koordinator Kesiswaan / Guru BK,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{!! $koordinatorNama !== '' ? e($koordinatorNama) : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' !!}</div>
                <div>NIP. {{ $koordinatorNip !== '' ? $koordinatorNip : '............................' }}</div>
            </div>
            <div class="sig-box">
                <div>{{ $tempatSurat !== '' ? $tempatSurat.', ' : '' }}{{ $tanggalSurat }}</div>
                <div>Mengetahui,<br>Kepala Sekolah</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $headmasterName }}</div>
                <div>NIP. {{ $headmasterNip ?: '-' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
