<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piagam Penghargaan
        {{ $rankingMode === 'paralel' ? 'Paralel Tingkat ' . $selectedTingkat : 'Peringkat Kelas ' . $selectedKelas->nama }}
        — {{ $schoolName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800;900&family=EB+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Javanese:wght@400;600;700&family=Playfair+Display:wght@700;800&display=swap">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: radial-gradient(circle at top, #cbd5e1 0%, #94a3b8 100%);
            color: #111827;
            font-family: 'Times New Roman', 'EB Garamond', serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Frame Theme Tokens */
        .theme-biru-pilar {
            --border-dark: #02579b;
            --border-main: #0264c4;
            --accent: #0264c4;
            --accent-deep: #004c99;
        }

        .theme-navy-ukir {
            --border-dark: #070e59;
            --border-main: #0b147a;
            --accent: #0b147a;
            --accent-deep: #070e59;
        }

        .theme-biru-tua-ukir {
            --border-dark: #052f5c;
            --border-main: #08437f;
            --accent: #08437f;
            --accent-deep: #052f5c;
        }

        .theme-maroon-filigree {
            --border-dark: #5c061b;
            --border-main: #7a0924;
            --accent: #7a0924;
            --accent-deep: #5c061b;
        }

        .theme-hitam-ukir {
            --border-dark: #000000;
            --border-main: #111827;
            --accent: #111827;
            --accent-deep: #000000;
        }

        /* App Shell: Left Sidebar + Right Preview */
        .page-shell {
            display: flex;
            align-items: flex-start;
            min-height: 100vh;
        }

        /* Sidebar Toolbar (no-print) */
        .toolbar {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            width: 330px;
            flex-shrink: 0;
            height: 100vh;
            overflow-y: auto;
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(8px);
            border-right: 1px solid #cbd5e1;
            padding: 16px;
            box-shadow: 4px 0 18px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .toolbar-top {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .toolbar-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
        }

        .toolbar-sub {
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
            line-height: 1.4;
        }

        .toolbar-actions {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .toolbar-actions .btn {
            width: 100%;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-outline {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }

        .btn-primary {
            background: linear-gradient(135deg, #075985, #0369a1);
            color: #ffffff;
        }

        .btn-gold {
            background: linear-gradient(135deg, #9a6c14, #d4a135 55%, #b3801f);
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(154, 108, 20, 0.35);
        }

        .toolbar-form {
            display: grid;
            grid-template-columns: 1fr;
            gap: 9px;
        }

        .field label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 3px;
        }

        .field input[type="text"],
        .field select {
            width: 100%;
            padding: 7px 9px;
            font-size: 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
        }

        .field-wide {
            grid-column: span 1;
        }

        .checkbox-row {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            color: #334155;
        }

        .checkbox-row label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-weight: 600;
            cursor: pointer;
        }

        /* A4 Portrait Sheet Stage */
        .sheets-wrap {
            flex: 1;
            min-width: 0;
            padding: 24px 20px 48px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 28px;
        }

        @media (max-width: 980px) {
            .page-shell {
                flex-direction: column;
            }

            .toolbar {
                width: 100%;
                height: auto;
                position: static;
                border-right: none;
                border-bottom: 1px solid #cbd5e1;
            }

            .toolbar-form {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }

        /* PNG Ornate Frame — Real A4 Portrait 96 DPI (794px x 1123px = 210mm x 297mm) */
        .cert-page {
            width: 794px;
            height: 1123px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            padding: 0;
            box-shadow:
                0 22px 55px rgba(15, 23, 42, 0.34),
                0 6px 14px rgba(15, 23, 42, 0.18);
            page-break-after: always;
            break-after: page;
        }

        .cert-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .png-frame-img {
            position: absolute;
            top: 23px;
            left: 23px;
            width: 748px;
            height: 1077px;
            object-fit: fill;
            pointer-events: none;
            z-index: 4;
        }

        .paper-inner {
            position: relative;
            z-index: 3;
            width: 100%;
            height: 100%;
            background: #ffffff;
            padding: 86px 82px 99px 70px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* Measured pixel-exact safe inner padding per uploaded PNG frame */
        .theme-biru-pilar .paper-inner {
            padding: 116px 114px 116px 114px;
        }

        .theme-maroon-filigree .paper-inner {
            padding: 98px 102px 98px 102px;
        }

        .theme-navy-ukir .paper-inner,
        .theme-biru-tua-ukir .paper-inner {
            padding: 86px 80px 99px 68px;
        }

        .theme-hitam-ukir .paper-inner {
            padding: 88px 82px 99px 70px;
        }

        .watermark {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 96mm;
            height: 96mm;
            opacity: 0.055;
            object-fit: contain;
            pointer-events: none;
            z-index: 1;
            filter: grayscale(30%);
        }

        .inner-content {
            position: relative;
            z-index: 3;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        /* Official Kop Surat */
        .kop-wrap {
            display: grid;
            grid-template-columns: 52px 1fr 52px;
            gap: 4px;
            align-items: center;
            padding-bottom: 6px;
        }

        .kop-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
            margin: 0 auto;
            filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.15));
        }

        .kop-text {
            text-align: center;
            line-height: 1.2;
            color: #111827;
        }

        .kop-pemkab {
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin: 0;
        }

        .kop-dinas {
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin: 1px 0;
        }

        .kop-school {
            font-size: 12.2pt;
            font-weight: 900;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #111827;
            margin: 2px 0 1px;
            white-space: nowrap;
        }

        .kop-aksara {
            font-family: 'Noto Sans Javanese', 'Javanese Text', sans-serif;
            font-size: 10pt;
            margin: 1px 0 3px;
            color: #1f2937;
        }

        .kop-address {
            font-family: 'Inter', 'Arial', sans-serif;
            font-size: 7.4pt;
            color: #374151;
            margin: 1px 0 0;
            line-height: 1.3;
        }

        .kop-rule {
            border-top: 3px solid #111827;
            border-bottom: 1px solid #111827;
            height: 5px;
            margin-top: 4px;
            margin-bottom: 10mm;
        }

        /* 3D Embossed Title */
        .title-block {
            text-align: center;
            margin-bottom: 10mm;
        }

        .cert-title {
            font-family: 'Cinzel', 'Playfair Display', 'Times New Roman', serif;
            font-size: 24pt;
            font-weight: 900;
            letter-spacing: 0.08em;
            margin: 0;
            color: #111827;
            line-height: 1.1;
        }

        .cert-nomor {
            font-family: 'Times New Roman', serif;
            font-size: 11.5pt;
            font-weight: 700;
            color: #1f2937;
            letter-spacing: 0.04em;
            margin: 5px 0 0;
        }

        /* Body Text & Identity Table */
        .body-block {
            font-size: 12.2pt;
            line-height: 1.65;
            color: #111827;
            padding: 0 3mm;
        }

        .body-lead {
            margin: 0 0 6mm;
            text-align: left;
        }

        .id-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 7mm;
            font-size: 12.2pt;
        }

        .id-table td {
            padding: 2.2mm 1mm;
            vertical-align: top;
            line-height: 1.4;
        }

        .id-label {
            width: 39mm;
            font-weight: 500;
            color: #1f2937;
        }

        .id-colon {
            width: 5mm;
            text-align: center;
        }

        .id-value {
            font-weight: 700;
            color: #0f172a;
        }

        .id-name {
            font-size: 13.5pt;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #111827;
        }

        .rank-highlight {
            font-weight: 700;
            color: #0f172a;
        }

        .body-closing {
            margin: 0;
            text-align: left;
            line-height: 1.65;
        }

        /* Bottom Signatures + 3D Foil Seal Medal */
        .footer-wrap {
            margin-top: 16mm;
            padding-top: 2mm;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10mm;
            align-items: end;
            padding-left: 3mm;
            padding-right: 3mm;
        }

        .footer-single {
            grid-template-columns: 1fr;
        }

        .sig-block {
            font-size: 11.5pt;
            color: #111827;
            line-height: 1.35;
        }

        .sig-right {
            justify-self: end;
            min-width: 58mm;
            margin-right: 0;
            text-align: left;
        }

        .sig-left {
            padding-left: 6mm;
            text-align: left;
        }

        .sig-space {
            height: 21mm;
        }

        .sig-name {
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            margin: 0;
        }

        .sig-nip {
            font-size: 10.5pt;
            margin: 2px 0 0;
            color: #1f2937;
        }

        .empty-state {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 40px 28px;
            max-width: 600px;
            text-align: center;
            color: #475569;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .page-shell {
                display: block;
            }

            .no-print {
                display: none !important;
            }

            .sheets-wrap {
                display: block !important;
                padding: 0;
                gap: 0;
                perspective: none;
            }

            .cert-page {
                box-shadow: none;
                margin: 0;
                transform: none !important;
            }
        }
    </style>
</head>

<body class="theme-{{ $theme }}">
    <div class="page-shell">
        <aside class="toolbar no-print">
            <div class="toolbar-top">
                <div>
                    <div class="toolbar-title">
                        @if ($rankingMode === 'paralel')
                            Cetak Piagam Ranking Paralel — Tingkat {{ $selectedTingkat }}
                        @else
                            Cetak Piagam Penghargaan Ranking Kelas — {{ $selectedKelas->nama }}
                        @endif
                        ({{ $winners->count() }} penerima)
                    </div>
                    <div class="toolbar-sub">
                        Format A4 Portrait resmi + Kop Surat • Dasar: {{ $metricLabel }} • Semester {{ $semester }} • TP
                        {{ $tahunPelajaran }}
                    </div>
                </div>
                <div class="toolbar-actions">
                    <a href="{{ $backUrl }}" class="btn btn-outline">&larr; Kembali ke Leger</a>
                    @if ($rankingMode === 'paralel' && $exportParalelUrl)
                        <a href="{{ $exportParalelUrl }}" class="btn btn-outline"
                            style="color: #065f46; border-color: #a7f3d0; background: #ecfdf5;">
                            Export Excel Paralel
                        </a>
                    @endif
                    <button type="button" onclick="window.print()" class="btn btn-gold">
                        Cetak Semua ({{ $winners->count() }})
                    </button>
                </div>
            </div>

            <form method="GET" action="{{ $filterUrl }}" class="toolbar-form">
                @if ($canParalel)
                    <div class="field">
                        <label>Mode Peringkat</label>
                        <select name="mode" onchange="this.form.submit()">
                            <option value="kelas" @selected($rankingMode === 'kelas')>Per Kelas</option>
                            <option value="paralel" @selected($rankingMode === 'paralel')>Paralel Per Jenjang</option>
                        </select>
                    </div>
                @endif
                @if ($rankingMode === 'paralel')
                    <div class="field">
                        <label>Jenjang / Tingkat</label>
                        <select name="tingkat">
                            @foreach ($tingkatOptions as $t)
                                <option value="{{ $t }}" @selected($selectedTingkat === (string) $t)>Tingkat {{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div class="field">
                        <label>Kelas</label>
                        <select name="kelas_id">
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id }}" @selected($selectedKelas->id === $k->id)>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="field">
                    <label>Semester</label>
                    <select name="semester">
                        <option value="1(Ganjil)" @selected(str_contains($semester, '1') || str_contains(mb_strtolower($semester), 'ganjil'))>1 (Ganjil)</option>
                        <option value="2(Genap)" @selected(str_contains($semester, '2') || str_contains(mb_strtolower($semester), 'genap'))>2 (Genap)</option>
                    </select>
                </div>
                <div class="field">
                    <label>Tahun Pelajaran</label>
                    <select name="tahun_pelajaran">
                        @foreach ($tahunOptions as $yr)
                            <option value="{{ $yr }}" @selected($tahunPelajaran === $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Dasar Nilai</label>
                    <select name="metric">
                        <option value="nilai_rapor" @selected($metric === 'nilai_rapor')>Nilai Rapor</option>
                        <option value="na_sas" @selected($metric === 'na_sas')>Nilai Murni (ASAS/ASAT)</option>
                        <option value="nr_as" @selected($metric === 'nr_as')>NR / AS</option>
                    </select>
                </div>
                <div class="field">
                    <label>Batas Peringkat</label>
                    <select name="limit">
                        <option value="3" @selected($limit === 3)>3 Besar (Top 3)</option>
                        <option value="5" @selected($limit === 5)>5 Besar (Top 5)</option>
                        <option value="10" @selected($limit === 10)>10 Besar (Top 10)</option>
                    </select>
                </div>
                <div class="field" id="siswa-combo" style="position: relative;">
                    <label>Atau 1 Siswa</label>
                    <input type="hidden" name="siswa_id" id="siswa-combo-value" value="{{ $singleSiswaId }}">
                    <button
                        type="button"
                        id="siswa-combo-btn"
                        style="width: 100%; padding: 7px 9px; font-size: 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a; display: flex; align-items: center; justify-content: space-between; gap: 6px; text-align: left; cursor: pointer;"
                    >
                        <span id="siswa-combo-label" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            @php
                                $selectedOpt = $singleSiswaId > 0 ? $rankedOptions->firstWhere('siswa_id', $singleSiswaId) : null;
                            @endphp
                            @if ($selectedOpt)
                                #{{ $selectedOpt['rank'] }} {{ $selectedOpt['name'] }}{{ $rankingMode === 'paralel' ? ' ('.($selectedOpt['kelas_nama'] ?? '').')' : '' }}
                            @else
                                -- Semua Sesuai Batas --
                            @endif
                        </span>
                        <span style="font-size: 10px; color: #64748b; flex-shrink: 0;">&#9662;</span>
                    </button>
                    <div
                        id="siswa-combo-panel"
                        style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 4px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16); z-index: 60; overflow: hidden;"
                    >
                        <div style="padding: 7px; border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
                            <input
                                type="text"
                                id="siswa-combo-search"
                                placeholder="Cari nama / kelas / #rank..."
                                autocomplete="off"
                                style="width: 100%; padding: 6px 8px; font-size: 12px; border-radius: 7px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; outline: none;"
                            >
                        </div>
                        <div id="siswa-combo-list" style="max-height: 220px; overflow-y: auto; padding: 4px;">
                            <button
                                type="button"
                                class="siswa-combo-item"
                                data-value="0"
                                data-label="-- Semua Sesuai Batas --"
                                style="width: 100%; text-align: left; padding: 7px 9px; font-size: 12px; border: none; border-radius: 6px; background: {{ $singleSiswaId === 0 ? '#e0f2fe' : 'transparent' }}; color: {{ $singleSiswaId === 0 ? '#0369a1' : '#334155' }}; font-weight: {{ $singleSiswaId === 0 ? '700' : '500' }}; cursor: pointer;"
                            >
                                -- Semua Sesuai Batas --
                            </button>
                            @foreach ($rankedOptions as $opt)
                                @php
                                    $optLabel = '#'.$opt['rank'].' '.$opt['name'].($rankingMode === 'paralel' ? ' ('.($opt['kelas_nama'] ?? '').')' : '');
                                    $isSelected = $singleSiswaId === (int) $opt['siswa_id'];
                                @endphp
                                <button
                                    type="button"
                                    class="siswa-combo-item"
                                    data-value="{{ $opt['siswa_id'] }}"
                                    data-label="{{ $optLabel }}"
                                    style="width: 100%; text-align: left; padding: 7px 9px; font-size: 12px; border: none; border-radius: 6px; background: {{ $isSelected ? '#e0f2fe' : 'transparent' }}; color: {{ $isSelected ? '#0369a1' : '#1e293b' }}; font-weight: {{ $isSelected ? '700' : '500' }}; cursor: pointer;"
                                >
                                    {{ $optLabel }}
                                </button>
                            @endforeach
                            <div id="siswa-combo-empty" style="display: none; padding: 10px 9px; font-size: 11px; color: #64748b; text-align: center;">
                                Tidak ada siswa yang cocok
                            </div>
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label>Pilihan Bingkai</label>
                    <select name="theme" onchange="this.form.submit()">
                        @foreach ($frameOptions as $frameKey => $frameMeta)
                            <option value="{{ $frameKey }}" @selected($theme === $frameKey)>{{ $frameMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <div style="margin-top: 8px; padding: 8px 9px; border-radius: 9px; background: #f8fafc; border: 1px dashed #cbd5e1;">
                        <label for="custom-frame-upload" style="margin-bottom: 4px; color: #334155;">Bingkai Custom (Sementara / Lokal)</label>
                        <input
                            type="file"
                            id="custom-frame-upload"
                            accept="image/png,image/webp,image/jpeg"
                            style="width: 100%; font-size: 11px; color: #475569;"
                        >
                        <div style="font-size: 10px; color: #64748b; margin-top: 3px;">
                            Hanya dipakai di layar ini &amp; tidak disimpan di server.
                        </div>
                        <div id="custom-frame-controls" style="display: none; margin-top: 7px; space-y: 5px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; font-size: 10px; color: #334155; font-weight: 700; margin-bottom: 2px;">
                                <span>Margin Teks: <span id="custom-frame-margin-val">28</span> mm</span>
                                <button type="button" id="custom-frame-reset" style="background: none; border: none; color: #be123c; font-weight: 700; font-size: 10px; cursor: pointer; padding: 0;">Reset Bingkai</button>
                            </div>
                            <input type="range" id="custom-frame-margin" min="16" max="42" value="28" style="width: 100%; accent-color: #0369a1;">
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label>Nomor Piagam (Manual)</label>
                    <input type="text" name="nomor_piagam" value="{{ $nomorPiagam }}"
                        placeholder="cth: 421.3/145/SMP/2026">
                </div>
                <div class="field">
                    <label>Tempat</label>
                    <input type="text" name="tempat" value="{{ $tempatSurat }}" placeholder="Nama kota/kab.">
                </div>
                <div class="field">
                    <label>Tanggal</label>
                    <input type="text" name="tanggal" value="{{ $tanggalSurat }}" placeholder="23 Desember 2026">
                </div>
                <div class="field field-wide">
                    <label>Keterangan Kegiatan (Penutup)</label>
                    <input type="text" name="kegiatan" value="{{ $kegiatanText }}">
                </div>
                <div class="field"
                    style="padding: 8px 10px; border-radius: 10px; background: #f1f5f9; border: 1px solid #e2e8f0;">
                    <label style="margin-bottom: 5px;">Penandatangan (Otomatis dari Sistem)</label>
                    <div style="font-size: 11px; color: #334155; line-height: 1.45;">
                        <div><strong>Kepala Sekolah:</strong> {{ $ksNama }}</div>
                        <div style="color: #64748b;{{ $rankingMode === 'kelas' ? ' margin-bottom: 5px;' : '' }}">NIP:
                            {{ $ksNip }}</div>
                        @if ($rankingMode === 'kelas')
                            <div><strong>Wali Kelas:</strong> {{ $waliNama }}</div>
                            <div style="color: #64748b;">NIP: {{ $waliNip }}</div>
                        @endif
                    </div>
                </div>
                <div class="field">
                    <button type="submit" class="btn btn-primary"
                        style="width: 100%; justify-content: center;">Terapkan</button>
                </div>
                <div class="checkbox-row">
                    <input type="hidden" name="show_avg" value="0">
                    <label><input type="checkbox" name="show_avg" value="1" @checked($showAvg)> Tampilkan rata-rata
                        nilai</label>
                    <input type="hidden" name="show_nomor" value="0">
                    <label><input type="checkbox" name="show_nomor" value="1" @checked($showNomor)> Tampilkan nomor
                        piagam</label>
                    @if ($rankingMode === 'kelas')
                        <input type="hidden" name="show_wali" value="0">
                        <label><input type="checkbox" name="show_wali" value="1" @checked($showWali)> Tampilkan tanda tangan
                            Wali Kelas</label>
                    @endif
                </div>
            </form>
        </aside>

        <div class="sheets-wrap">
            @forelse ($winners as $idx => $student)
                @php
                    $rank = (int) $student['rank'];
                    $rankClass = match ($rank) {
                        1 => 'rank-1',
                        2 => 'rank-2',
                        3 => 'rank-3',
                        default => '',
                    };

                    $sealPalette = match (true) {
                        $theme === 'monochrome' => [
                            'c1' => '#f3f4f6',
                            'c2' => '#9ca3af',
                            'c3' => '#374151',
                            'c4' => '#111827',
                            'r1' => '#4b5563',
                            'r2' => '#111827',
                            'txt' => '#111827',
                        ],
                        $rank === 1 => [
                            'c1' => '#fff6cc',
                            'c2' => '#f0c44d',
                            'c3' => '#b37a10',
                            'c4' => '#6b4504',
                            'r1' => '#b91c1c',
                            'r2' => '#7f1d1d',
                            'txt' => '#5c3800',
                        ],
                        $rank === 2 => [
                            'c1' => '#ffffff',
                            'c2' => '#d1d5db',
                            'c3' => '#6b7280',
                            'c4' => '#374151',
                            'r1' => '#1d4ed8',
                            'r2' => '#1e3a8a',
                            'txt' => '#1f2937',
                        ],
                        $rank === 3 => [
                            'c1' => '#ffe8d4',
                            'c2' => '#d79660',
                            'c3' => '#8c4b1a',
                            'c4' => '#4c2408',
                            'r1' => '#0f2547',
                            'r2' => '#071326',
                            'txt' => '#4a2104',
                        ],
                        default => [
                            'c1' => '#fff5d1',
                            'c2' => '#dfb44d',
                            'c3' => '#9d721c',
                            'c4' => '#5e4107',
                            'r1' => $theme === 'classic-blue' ? '#0284c7' : ($theme === 'emerald-gold' ? '#065f46' : '#1e3a6e'),
                            'r2' => $theme === 'classic-blue' ? '#0c4a6e' : ($theme === 'emerald-gold' ? '#022c22' : '#0b1c38'),
                            'txt' => '#0f2547',
                        ],
                    };

                    $gid = 'seal-' . $idx . '-' . $rank;

                    $nisVal = (!empty($student['nis']) && $student['nis'] !== '-') ? $student['nis'] : '';
                    $indukVal = (!empty($student['nomor_induk']) && $student['nomor_induk'] !== '-') ? $student['nomor_induk'] : '';
                    $nisDisplay = trim($nisVal . ($nisVal !== '' && $indukVal !== '' && $nisVal !== $indukVal ? ' / ' . $indukVal : ($nisVal === '' ? $indukVal : '')));
                    if ($nisDisplay === '') {
                        $nisDisplay = '-';
                    }

                    $leftLogoPath = $dinasLogo ?: $schoolLogo;
                    $rightLogoPath = ($dinasLogo && $schoolLogo) ? $schoolLogo : null;
                    $telpFaxLine = implode(', ', array_filter([
                        $schoolPhone !== '' ? 'Telepon: ' . $schoolPhone : '',
                        $schoolFax !== '' ? 'Faksimile: ' . $schoolFax : '',
                    ]));
                    $poselLamanLine = implode(', ', array_filter([
                        $schoolEmail !== '' ? 'Posel: ' . $schoolEmail : '',
                        $schoolWebsite !== '' ? 'Laman: ' . $schoolWebsite : '',
                    ]));
                    $contactLine2 = implode(' • ', array_filter([$telpFaxLine, $poselLamanLine]));

                    // 24-point scalloped starburst path for 3D embossed seal
                    $starPoints = [];
                    $cx = 60;
                    $cy = 54;
                    for ($p = 0; $p < 48; $p++) {
                        $angle = deg2rad($p * 7.5 - 90);
                        $radius = ($p % 2 === 0) ? 45 : 39.5;
                        $starPoints[] = round($cx + cos($angle) * $radius, 2) . ',' . round($cy + sin($angle) * $radius, 2);
                    }
                    $starPath = implode(' ', $starPoints);
                @endphp
                <section class="cert-page">
                    <img src="{{ asset($selectedFrame['file']) }}" alt="Bingkai {{ $selectedFrame['label'] }}" class="png-frame-img">

                    <div class="paper-inner">
                        @if ($schoolLogo)
                            <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Watermark" class="watermark">
                        @endif

                        <div class="inner-content">
                            <!-- Official Kop Surat -->
                            <header>
                                    <div class="kop-wrap">
                                        <div>
                                            @if ($leftLogoPath)
                                                <img src="{{ asset('storage/' . $leftLogoPath) }}" alt="Logo Dinas"
                                                    class="kop-logo">
                                            @endif
                                        </div>
                                        <div class="kop-text">
                                            @if (!empty($schoolHeaderPemerintah))
                                                <p class="kop-pemkab">{{ strtoupper($schoolHeaderPemerintah) }}</p>
                                            @endif
                                            @if (!empty($schoolHeaderDinas))
                                                <p class="kop-dinas">{{ strtoupper($schoolHeaderDinas) }}</p>
                                            @endif
                                            <h2 class="kop-school">{{ strtoupper($schoolName) }}</h2>
                                            @if ($schoolAksaraJawa !== '')
                                                <p class="kop-aksara">{{ $schoolAksaraJawa }}</p>
                                            @endif
                                            @if ($schoolAddress !== '')
                                                <p class="kop-address">{{ $schoolAddress }}</p>
                                            @endif
                                            @if ($contactLine2 !== '')
                                                <p class="kop-address">{{ $contactLine2 }}</p>
                                            @endif
                                        </div>
                                        <div>
                                            @if (!empty($dinasLogo) && !empty($schoolLogo))
                                                <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo Sekolah"
                                                    class="kop-logo">
                                            @endif
                                        </div>
                                    </div>
                                    <div class="kop-rule"></div>
                                </header>

                                <!-- Title -->
                                <div class="title-block">
                                    <h1 class="cert-title">PIAGAM PENGHARGAAN</h1>
                                    @if ($showNomor && $nomorPiagam !== '')
                                        <p class="cert-nomor">NOMOR: {{ $nomorPiagam }}</p>
                                    @elseif ($showNomor)
                                        <p class="cert-nomor">NOMOR: ................................................</p>
                                    @endif
                                </div>

                                <!-- Body -->
                                <main class="body-block">
                                    <p class="body-lead">
                                        Kepala {{ $schoolName }} memberikan penghargaan kepada:
                                    </p>

                                    <table class="id-table">
                                        <tr>
                                            <td class="id-label">Nama</td>
                                            <td class="id-colon">:</td>
                                            <td class="id-value id-name">{{ $student['name'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="id-label">NIS / NISN</td>
                                            <td class="id-colon">:</td>
                                            <td class="id-value">{{ $nisDisplay }}</td>
                                        </tr>
                                        <tr>
                                            <td class="id-label">Kelas</td>
                                            <td class="id-colon">:</td>
                                            <td class="id-value">{{ $student['kelas_nama'] ?? $selectedKelas->nama }}</td>
                                        </tr>
                                        @if ($showAvg && $student['avg'] !== null)
                                            <tr>
                                                <td class="id-label">Rata-rata Nilai</td>
                                                <td class="id-colon">:</td>
                                                <td class="id-value">{{ number_format((float) $student['avg'], 2, ',', '.') }}
                                                </td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <td class="id-label">Prestasi</td>
                                            <td class="id-colon">:</td>
                                            <td class="id-value">Peringkat ke-{{ $rank }}</td>
                                        </tr>
                                    </table>

                                    <p class="body-closing">
                                        Dalam rangka {{ $kegiatanText }} Tahun Ajaran {{ $tahunPelajaran }}.
                                    </p>
                                </main>

                                <!-- Footer: 3D Seal + Headmaster (and optional Wali Kelas) -->
                                <footer class="footer-wrap {{ $showWali ? '' : 'footer-single' }}">
                                    @if ($showWali)
                                        <div class="sig-block sig-left">
                                            <p style="margin: 0;">Mengetahui,</p>
                                            <p style="margin: 0;">Wali Kelas {{ $selectedKelas->nama }}</p>
                                            <div class="sig-space"></div>
                                            <p class="sig-name">{{ $waliNama }}</p>
                                            <p class="sig-nip">NIP. {{ $waliNip }}</p>
                                        </div>
                                    @endif

                                    <div class="sig-block sig-right">
                                        <p style="margin: 0 0 2px;">
                                            {{ $tempatSurat !== '' ? $tempatSurat . ', ' : '' }}{{ $tanggalSurat }}</p>
                                        <p style="margin: 0;">Kepala Sekolah,</p>
                                        <div class="sig-space"></div>
                                        <p class="sig-name">{{ $ksNama }}</p>
                                        <p class="sig-nip">NIP. {{ $ksNip }}</p>
                                    </div>
                                </footer>
                            </div>
                        </div>
                </section>
            @empty
                <div class="empty-state">
                    <h3 style="margin-top: 0; color: #0f172a;">Belum Ada Data Peringkat</h3>
                    <p style="font-size: 13px; margin-bottom: 0;">
                        Belum ditemukan nilai {{ strtolower($metricLabel) }} untuk Kelas
                        <strong>{{ $selectedKelas->nama }}</strong>
                        Semester {{ $semester }} Tahun Pelajaran {{ $tahunPelajaran }}.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
    <script>
        (function () {
            const combo = document.getElementById('siswa-combo');
            const btn = document.getElementById('siswa-combo-btn');
            const panel = document.getElementById('siswa-combo-panel');
            const search = document.getElementById('siswa-combo-search');
            const hidden = document.getElementById('siswa-combo-value');
            const label = document.getElementById('siswa-combo-label');
            const empty = document.getElementById('siswa-combo-empty');
            if (!combo || !btn || !panel || !search || !hidden || !label) return;

            const items = Array.from(panel.querySelectorAll('.siswa-combo-item'));

            const closePanel = () => {
                panel.style.display = 'none';
            };

            const openPanel = () => {
                panel.style.display = 'block';
                search.focus();
                search.select();
            };

            btn.addEventListener('click', () => {
                if (panel.style.display === 'block') {
                    closePanel();
                } else {
                    openPanel();
                }
            });

            search.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                let visible = 0;
                items.forEach((item) => {
                    const isDefault = item.dataset.value === '0';
                    const text = (item.dataset.label || '').toLowerCase();
                    const show = q === '' || isDefault || text.includes(q);
                    item.style.display = show ? 'block' : 'none';
                    if (show && !isDefault) visible++;
                });
                if (empty) {
                    empty.style.display = (q !== '' && visible === 0) ? 'block' : 'none';
                }
            });

            items.forEach((item) => {
                item.addEventListener('mouseenter', () => {
                    if (item.dataset.value !== hidden.value) {
                        item.style.background = '#f1f5f9';
                    }
                });
                item.addEventListener('mouseleave', () => {
                    item.style.background = item.dataset.value === hidden.value ? '#e0f2fe' : 'transparent';
                });
                item.addEventListener('click', () => {
                    hidden.value = item.dataset.value || '0';
                    label.textContent = item.dataset.label || '-- Semua Sesuai Batas --';
                    items.forEach((it) => {
                        const active = it.dataset.value === hidden.value;
                        it.style.background = active ? '#e0f2fe' : 'transparent';
                        it.style.color = active ? '#0369a1' : '#1e293b';
                        it.style.fontWeight = active ? '700' : '500';
                    });
                    closePanel();
                });
            });

            document.addEventListener('click', (e) => {
                if (!combo.contains(e.target)) {
                    closePanel();
                }
            });
        })();

        (function () {
            const fileInput = document.getElementById('custom-frame-upload');
            const controls = document.getElementById('custom-frame-controls');
            const resetBtn = document.getElementById('custom-frame-reset');
            const marginRange = document.getElementById('custom-frame-margin');
            const marginVal = document.getElementById('custom-frame-margin-val');
            if (!fileInput) return;

            const frameImgs = Array.from(document.querySelectorAll('.png-frame-img'));
            const paperInners = Array.from(document.querySelectorAll('.paper-inner'));
            const defaultSrcs = frameImgs.map((img) => img.getAttribute('src'));

            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = function (ev) {
                    const dataUrl = ev.target && ev.target.result;
                    if (!dataUrl) return;
                    frameImgs.forEach((img) => img.setAttribute('src', String(dataUrl)));
                    if (controls) controls.style.display = 'block';
                };
                reader.readAsDataURL(file);
            });

            if (marginRange) {
                marginRange.addEventListener('input', function () {
                    const mm = this.value;
                    if (marginVal) marginVal.textContent = mm;
                    paperInners.forEach((el) => {
                        el.style.padding = `${mm}mm ${mm}mm ${mm}mm`;
                    });
                });
            }

            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    frameImgs.forEach((img, idx) => img.setAttribute('src', defaultSrcs[idx] || ''));
                    paperInners.forEach((el) => {
                        el.style.padding = '';
                    });
                    fileInput.value = '';
                    if (controls) controls.style.display = 'none';
                    if (marginRange) marginRange.value = '28';
                    if (marginVal) marginVal.textContent = '28';
                });
            }
        })();
    </script>
</body>

</html>