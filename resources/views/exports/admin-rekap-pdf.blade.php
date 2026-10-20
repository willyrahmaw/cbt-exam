<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Nilai Ujian Siswa</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 15mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 15px;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            color: #0f172a;
            font-weight: bold;
        }
        .header h2 {
            font-size: 12px;
            margin: 0 0 2px 0;
            color: #0f766e;
            font-weight: 600;
        }
        .header p {
            font-size: 9px;
            color: #64748b;
            margin: 0;
        }
        .meta-info {
            width: 100%;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 4px;
            border: 1px solid #0f172a;
            text-align: left;
        }
        .data-table th.center, .data-table td.center {
            text-align: center;
        }
        .data-table td {
            padding: 5px 4px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-success { background-color: #dcfce7; color: #15803d; }
        .badge-danger { background-color: #fee2e2; color: #b91c1c; }
        .badge-warning { background-color: #fef3c7; color: #b45309; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SISTEM COMPUTER BASED TEST (CBT)</h1>
        <h2>LAPORAN REKAPITULASI NILAI UJIAN SISWA</h2>
        <p>Dicetak pada: {{ date('d F Y, H:i') }} WIB &bull; Total Data: {{ $attempts->count() }} Pengerjaan</p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="center" style="width: 25px;">No</th>
                <th style="width: 130px;">Nama Siswa</th>
                <th class="center" style="width: 70px;">NISN</th>
                <th style="width: 75px;">Kelas</th>
                <th>Mata Pelajaran & Ujian</th>
                <th style="width: 110px;">Guru Pengampu</th>
                <th class="center" style="width: 65px;">Tanggal</th>
                <th class="center" style="width: 35px;">KKM</th>
                <th class="center" style="width: 45px;">Objektif</th>
                <th class="center" style="width: 40px;">Essay</th>
                <th class="center" style="width: 45px;">Total</th>
                <th class="center" style="width: 70px;">Status</th>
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
                    <td><strong>{{ $att->user->name ?? '-' }}</strong></td>
                    <td class="center font-mono">{{ $att->user->nomor_induk ?? '-' }}</td>
                    <td>{{ $att->user->kelas->nama ?? 'Tanpa Kelas' }}</td>
                    <td>
                        <strong>{{ $ujian->mataPelajaran->nama ?? '-' }}</strong> - {{ $ujian->judul ?? '-' }}
                    </td>
                    <td>{{ $ujian->guru->name ?? '-' }}</td>
                    <td class="center">{{ $att->finished_at ? $att->finished_at->format('d/m/Y H:i') : '-' }}</td>
                    <td class="center">{{ $kkm }}</td>
                    <td class="center">{{ number_format($att->score_auto, 1) }}</td>
                    <td class="center">{{ number_format($att->score_essay, 1) }}</td>
                    <td class="center" style="font-weight: bold; font-size: 10px;">
                        {{ number_format($nilai, 1) }}
                    </td>
                    <td class="center">
                        @if ($att->needs_grading)
                            <span class="badge badge-warning">Koreksi Essay</span>
                        @elseif ($isLulus)
                            <span class="badge badge-success">Lulus</span>
                        @else
                            <span class="badge badge-danger">Remidi</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="center" style="padding: 20px; color: #94a3b8;">
                        Tidak ada data rekapitulasi nilai yang sesuai.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
