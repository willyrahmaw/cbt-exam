<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transkrip Nilai - {{ $siswa->name }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 16px;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            color: #0f172a;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .header h2 {
            font-size: 13px;
            margin: 0 0 4px 0;
            color: #1d4ed8;
            font-weight: 600;
        }
        .header p {
            font-size: 9px;
            color: #64748b;
            margin: 0;
        }
        .info-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 3px 0;
            font-size: 11px;
            vertical-align: top;
        }
        .info-label {
            width: 120px;
            font-weight: bold;
            color: #475569;
        }
        .info-separator {
            width: 15px;
            color: #475569;
        }
        .info-value {
            color: #0f172a;
            font-weight: 600;
        }
        .stats-grid {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .stats-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 8px 12px;
            text-align: center;
            width: 25%;
        }
        .stats-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .stats-value {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 8px 6px;
            border: 1px solid #0f172a;
            text-align: left;
        }
        .data-table th.center, .data-table td.center {
            text-align: center;
        }
        .data-table th.right, .data-table td.right {
            text-align: right;
        }
        .data-table td {
            padding: 7px 6px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }
        .badge-success {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-danger {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .badge-warning {
            background-color: #fef3c7;
            color: #b45309;
        }
        .footer-sign {
            width: 100%;
            margin-top: 20px;
        }
        .footer-sign td {
            vertical-align: top;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>SISTEM COMPUTER BASED TEST (CBT)</h1>
        <h2>TRANSKRIP RIWAYAT HASIL UJIAN SISWA</h2>
        <p>Laporan Resmi Rekapitulasi Penilaian Hasil Evaluasi Belajar</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Nama Siswa</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $siswa->name }}</td>
            <td class="info-label">Kelas</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $siswa->kelas->nama ?? 'Tanpa Kelas' }}</td>
        </tr>
        <tr>
            <td class="info-label">NISN / Nomor Induk</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $siswa->nomor_induk ?? '-' }}</td>
            <td class="info-label">Tanggal Cetak</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ date('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    <table class="stats-grid">
        <tr>
            <td class="stats-box">
                <div class="stats-label">Total Ujian Selesai</div>
                <div class="stats-value">{{ $stats['total_selesai'] }}</div>
            </td>
            <td class="stats-box">
                <div class="stats-label">Rata-Rata Nilai</div>
                <div class="stats-value" style="color: #1d4ed8;">{{ number_format($stats['avg_score'], 1) }}</div>
            </td>
            <td class="stats-box">
                <div class="stats-label">Nilai Tertinggi</div>
                <div class="stats-value" style="color: #15803d;">{{ number_format($stats['max_score'], 1) }}</div>
            </td>
            <td class="stats-box">
                <div class="stats-label">Tingkat Tuntas KKM</div>
                <div class="stats-value">{{ $stats['tuntas_percent'] }}%</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="center" style="width: 25px;">No</th>
                <th>Mata Pelajaran</th>
                <th>Judul Ujian</th>
                <th class="center" style="width: 75px;">Tanggal</th>
                <th class="center" style="width: 35px;">KKM</th>
                <th class="center" style="width: 45px;">Objektif</th>
                <th class="center" style="width: 45px;">Essay</th>
                <th class="center" style="width: 50px;">Nilai Akhir</th>
                <th class="center" style="width: 75px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($attempts as $index => $att)
                @php
                    $ujian = $att->ujian;
                    $kkm = (float) ($ujian->kkm ?? 75);
                    $nilai = (float) $att->score_total;
                    $isLulus = $nilai >= $kkm;
                @endphp
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $ujian->mataPelajaran->nama ?? '-' }}</strong>
                    </td>
                    <td>{{ $ujian->judul ?? '-' }}</td>
                    <td class="center">{{ $att->finished_at ? $att->finished_at->format('d/m/Y') : '-' }}</td>
                    <td class="center">{{ $kkm }}</td>
                    <td class="center">{{ number_format($att->score_auto, 1) }}</td>
                    <td class="center">{{ number_format($att->score_essay, 1) }}</td>
                    <td class="center" style="font-size: 11px; font-weight: bold;">
                        {{ number_format($nilai, 1) }}
                    </td>
                    <td class="center">
                        @if ($att->status === 'dilanggar')
                            <span class="badge badge-danger">DILANGGAR</span>
                        @elseif ($att->needs_grading)
                            <span class="badge badge-warning">Menunggu</span>
                        @elseif ($isLulus)
                            <span class="badge badge-success">Lulus</span>
                        @else
                            <span class="badge badge-danger">Remidi</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="center" style="padding: 20px; color: #94a3b8;">
                        Belum ada data riwayat ujian yang telah diselesaikan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-sign">
        <tr>
            <td style="width: 60%;">
                <p style="margin: 0; color: #64748b; font-size: 9px;">
                    Catatan:<br>
                    - Transkrip ini dicetak otomatis melalui Aplikasi CBT (Computer Based Test).<br>
                    - Nilai yang tertera merupakan akumulasi penilaian otomatis dan penilaian essay manual guru.
                </p>
            </td>
            <td style="width: 40%; text-align: center;">
                <p style="margin: 0 0 50px 0;">
                    Mengetahui,<br>
                    <strong>Pengawas / Guru CBT</strong>
                </p>
                <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                    (......................................................)
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
