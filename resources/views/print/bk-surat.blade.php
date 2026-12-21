<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $jenisOptions[$form['jenis_surat']] ?? 'Surat BK' }} - {{ $catatanBk->siswa?->name ?? 'Siswa' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background-color: #e5e7eb;
            color: #111827;
        }
        .no-print {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .bk-a4-sheet {
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 11pt;
            line-height: 1.45;
            color: #000000;
            width: 210mm;
            min-height: 297mm;
            box-sizing: border-box;
        }
        .bk-indent {
            text-indent: 1.15cm;
            text-align: justify;
        }
        .bk-detail-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        @media print {
            @page {
                size: 210mm 297mm;
                margin: 12mm 18mm 12mm 18mm;
            }
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .bk-split-wrapper {
                display: block !important;
                min-height: auto !important;
            }
            .no-print {
                display: none !important;
            }
            .bk-preview-stage {
                display: block !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #ffffff !important;
            }
            .bk-a4-sheet {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
            }
        }
    </style>
</head>
<body>
    @php
        $studentName = $catatanBk->siswa?->name ?? '....................';
        $studentNis = $catatanBk->siswa?->nomor_induk ?: '-';
        $className = $catatanBk->kelas?->nama ?? '-';
        $formattedDate = \Carbon\Carbon::parse($form['tanggal_surat'])->translatedFormat('d F Y');
        $dateLine = ($form['tempat_surat'] !== '' ? $form['tempat_surat'].', ' : '').$formattedDate;
        $guruName = $catatanBk->guruBk?->name ?? auth()->user()?->name ?? 'Guru BK';
        $guruNip = $catatanBk->guruBk?->nomor_induk ?: (auth()->user()?->nomor_induk ?: '-');

        $isSmk = str_contains(strtoupper($schoolName), 'SMK');
        $tembusanList = match ($form['jenis_surat']) {
            'panggilan_ortu' => [
                "Kepala {$schoolName}",
                'Wakil Kepala Sekolah Bidang Kesiswaan',
                "Wali Kelas {$className}",
                'Arsip Bimbingan dan Konseling (BK)',
            ],
            'peringatan', 'pernyataan' => array_values(array_filter([
                "Kepala {$schoolName}",
                'Wakil Kepala Sekolah Bidang Kesiswaan',
                $isSmk ? 'Ketua Program Keahlian / Jurusan' : null,
                "Wali Kelas {$className}",
                'Arsip Bimbingan dan Konseling (BK)',
            ])),
            default => [
                "Kepala {$schoolName}",
                'Koordinator BK',
                'Arsip Bimbingan dan Konseling (BK)',
            ],
        };

        $perihal = match ($form['jenis_surat']) {
            'home_visit' => 'Pemberitahuan Kunjungan Rumah (Home Visit)',
            'peringatan' => 'Surat Pemberitahuan & Peringatan ('.$form['level_sp'].')',
            'pernyataan' => 'Surat Pernyataan Komitmen Peserta Didik',
            default => 'Panggilan Orang Tua / Wali Siswa',
        };

        $previewConfig = [
            'schoolName' => $schoolName,
            'isSmk' => $isSmk,
            'studentName' => $studentName,
            'studentNis' => $studentNis,
            'className' => $className,
            'guruName' => $guruName,
            'guruNip' => $guruNip,
            'spOptions' => $spOptions,
            'jenisOptions' => $jenisOptions,
            'initialJenis' => $form['jenis_surat'],
        ];
    @endphp

    <div class="bk-split-wrapper min-h-screen flex flex-col lg:flex-row">
        <!-- PANEL KIRI: FORM EDITOR (TIDAK IKUT TERCETAK) -->
        <aside class="no-print w-full lg:w-[390px] xl:w-[420px] shrink-0 bg-white border-b lg:border-b-0 lg:border-r border-neutral-300 lg:h-screen lg:sticky lg:top-0 flex flex-col">
            <!-- Header Sidebar -->
            <div class="px-4 py-3.5 border-b border-neutral-200 bg-neutral-50/80 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h1 class="text-sm font-bold text-neutral-900 leading-tight">Editor Surat BK (A4)</h1>
                        <p class="text-xs text-neutral-600 mt-0.5 truncate">
                            <strong>{{ $studentName }}</strong> &middot; {{ $className }}
                        </p>
                    </div>
                    @if ($activeSurat)
                        <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Arsip #{{ $activeSurat->id }}
                        </span>
                    @else
                        <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                            Draf Baru
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('guru.bk') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-neutral-300 bg-white text-xs font-semibold text-neutral-700 hover:bg-neutral-100 transition">
                        &larr; Kembali ke BK
                    </a>
                    @if ($savedSurats->isNotEmpty())
                        <a href="{{ route('guru.bk.surat', ['catatanBk' => $catatanBk->id, 'new' => 1]) }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                            + Buat Surat Baru
                        </a>
                    @endif
                    <button type="button" onclick="window.print()" class="ml-auto inline-flex items-center px-3 py-1.5 rounded-lg bg-neutral-800 hover:bg-neutral-900 text-white text-xs font-semibold cursor-pointer transition">
                        Cetak (A4)
                    </button>
                </div>
            </div>

            <!-- Konten Scrollable -->
            <div class="flex-1 overflow-y-auto p-4 space-y-4">
                @if (session('success'))
                    <div class="px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <div>&bull; {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                @if ($savedSurats->isNotEmpty())
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Arsip Tersimpan ({{ $savedSurats->count() }})</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($savedSurats as $sItem)
                                <a
                                    href="{{ route('guru.bk.surat', ['catatanBk' => $catatanBk->id, 'surat_id' => $sItem->id]) }}"
                                    class="px-2 py-1 rounded-md border text-[11px] leading-tight transition {{ $activeSurat?->id === $sItem->id ? 'bg-blue-600 text-white border-blue-600 font-semibold shadow-sm' : 'bg-neutral-50 text-neutral-700 border-neutral-200 hover:bg-neutral-100' }}"
                                >
                                    #{{ $sItem->id }} {{ $jenisOptions[$sItem->jenis_surat] ?? $sItem->jenis_surat }}
                                    <span class="opacity-80">({{ $sItem->tanggal_surat?->format('d/m/Y') }})</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form id="bk-surat-form" method="POST" action="{{ route('guru.bk.surat.store', $catatanBk->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="surat_id" value="{{ $form['surat_id'] }}">

                    <div>
                        <label for="field-jenis-surat" class="block font-semibold text-neutral-700 mb-1">Jenis Surat</label>
                        <select id="field-jenis-surat" name="jenis_surat" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                            @foreach ($jenisOptions as $key => $label)
                                <option value="{{ $key }}" @selected($form['jenis_surat'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="group-level-sp" class="{{ $form['jenis_surat'] === 'peringatan' ? '' : 'hidden' }}">
                        <label for="field-level-sp" class="block font-semibold text-neutral-700 mb-1">Tingkat SP</label>
                        <select id="field-level-sp" name="level_sp" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                            @foreach ($spOptions as $spKey => $spLabel)
                                <option value="{{ $spKey }}" @selected($form['level_sp'] === $spKey)>{{ $spLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="field-nomor-surat" class="block font-semibold text-neutral-700 mb-1">Nomor Surat <span class="font-normal text-neutral-400">(Opsional)</span></label>
                        <input id="field-nomor-surat" type="text" name="nomor_surat" value="{{ $form['nomor_surat'] }}" placeholder="Isi nomor surat..." class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="field-tempat-surat" class="block font-semibold text-neutral-700 mb-1">Tempat Surat</label>
                            <input id="field-tempat-surat" type="text" name="tempat_surat" value="{{ $form['tempat_surat'] }}" placeholder="Kota/Kabupaten" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="field-tanggal-surat" class="block font-semibold text-neutral-700 mb-1">Tanggal Surat</label>
                            <input id="field-tanggal-surat" type="date" name="tanggal_surat" value="{{ $form['tanggal_surat'] }}" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                        </div>
                    </div>

                    <div id="group-jadwal-temu" class="space-y-3 pt-2 border-t border-neutral-100 {{ $form['jenis_surat'] === 'pernyataan' ? 'hidden' : '' }}">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Jadwal Pertemuan / Kunjungan</div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="field-hari-tanggal-temu" class="block font-semibold text-neutral-700 mb-1">Hari / Tanggal</label>
                                <input id="field-hari-tanggal-temu" type="text" name="hari_tanggal_temu" value="{{ $form['hari_tanggal_temu'] }}" placeholder="Senin, 12 Mei 2026" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                            </div>
                            <div>
                                <label for="field-waktu-temu" class="block font-semibold text-neutral-700 mb-1">Waktu</label>
                                <input id="field-waktu-temu" type="text" name="waktu_temu" value="{{ $form['waktu_temu'] }}" placeholder="08.30 WIB" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                            </div>
                        </div>

                        <div>
                            <label for="field-tempat-temu" class="block font-semibold text-neutral-700 mb-1">Tempat Pertemuan / Kunjungan</label>
                            <input id="field-tempat-temu" type="text" name="tempat_temu" value="{{ $form['tempat_temu'] }}" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                        </div>

                        <div>
                            <label for="field-menghadap" class="block font-semibold text-neutral-700 mb-1">Menghadap / Petugas BK</label>
                            <input id="field-menghadap" type="text" name="menghadap" value="{{ $form['menghadap'] }}" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                        </div>
                    </div>

                    <div class="pt-2 border-t border-neutral-100">
                        <label for="field-isi-alasan" class="block font-semibold text-neutral-700 mb-1">Isi / Alasan Ringkas</label>
                        <textarea id="field-isi-alasan" name="isi_alasan" rows="4" class="w-full px-2.5 py-2 rounded-lg border border-neutral-300 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 resize-y">{{ $form['isi_alasan'] }}</textarea>
                        <p class="mt-1 text-[11px] text-neutral-400">Pratinjau surat di sebelah kanan diperbarui otomatis saat mengetik.</p>
                    </div>

                    <!-- Footer Actions -->
                    <div class="pt-3 border-t border-neutral-200 grid grid-cols-2 gap-2">
                        <button type="submit" name="action" value="save" class="px-3 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer transition">
                            Simpan ke Arsip
                        </button>
                        <button type="submit" name="action" value="save_and_print" class="px-3 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition">
                            Simpan &amp; Cetak (A4)
                        </button>
                    </div>
                </form>
            </div>
        </aside>

        <!-- PANEL KANAN: PRATINJAU A4 LIVE -->
        <main class="bk-preview-stage flex-1 overflow-auto p-4 sm:p-8 flex justify-center items-start">
            <article class="bk-a4-sheet shrink-0 bg-white border border-neutral-300 shadow-lg px-14 py-10">
                @include('print._kop-surat')

                <div id="bk-letter-body">
                    @if ($form['jenis_surat'] === 'pernyataan')
                        <div class="text-center mt-8 mb-6">
                            <h2 class="text-[13pt] font-bold uppercase underline tracking-wide">SURAT PERNYATAAN KOMITMEN PESERTA DIDIK</h2>
                            @if ($form['nomor_surat'] !== '')
                                <div class="text-[11pt] mt-1">Nomor: {{ $form['nomor_surat'] }}</div>
                            @endif
                        </div>

                        <p class="mb-2.5 text-justify">Yang bertanda tangan di bawah ini, saya peserta didik {{ $schoolName }}:</p>
                        <table class="bk-detail-table w-full mb-5" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                            <tr><td style="width: 155px;">Nama Lengkap</td><td style="width: 16px;">:</td><td class="font-bold">{{ $studentName }}</td></tr>
                            <tr><td>NIS / NISN</td><td>:</td><td>{{ $studentNis }}</td></tr>
                            <tr><td>Kelas</td><td>:</td><td>{{ $className }}</td></tr>
                            <tr><td>Satuan Pendidikan</td><td>:</td><td>{{ $schoolName }}</td></tr>
                        </table>

                        <p class="bk-indent mb-2.5">
                            Dengan penuh kesadaran, kejujuran, dan tanpa paksaan dari pihak manapun, saya menyatakan bahwa saya telah menerima layanan bimbingan dan arahan dari Guru Bimbingan dan Konseling (BK) sehubungan dengan permasalahan berikut:
                        </p>
                        <p class="mb-4 text-justify italic whitespace-pre-line" style="margin-left: 1.15cm; padding-left: 10px; border-left: 2px solid #000000;">{{ $form['isi_alasan'] ?: '-' }}</p>

                        <p class="bk-indent mb-2">
                            Sehubungan dengan hal tersebut, saya berjanji dan berkomitmen dengan sungguh-sungguh untuk:
                        </p>
                        <ol class="list-decimal mb-4 space-y-1.5 text-justify" style="margin-left: 1.85cm;">
                            <li>Mematuhi seluruh tata tertib, norma, dan peraturan yang berlaku di {{ $schoolName }}.</li>
                            <li>Menjaga sikap disiplin, sopan santun, serta meningkatkan kehadiran dan kesungguhan dalam mengikuti kegiatan belajar mengajar.</li>
                            <li>Bersedia menerima tindak lanjut pembinaan sesuai ketentuan sekolah apabila di kemudian hari mengulangi pelanggaran atau mengabaikan komitmen ini.</li>
                        </ol>

                        <p class="bk-indent mb-10">
                            Demikian surat pernyataan ini saya buat dengan sebenar-benarnya dan penuh rasa tanggung jawab untuk dapat dipergunakan sebagaimana mestinya.
                        </p>

                        <div class="flex justify-end mb-2">
                            <div class="text-center" style="width: 240px;">{{ $dateLine }}</div>
                        </div>
                        <div class="grid grid-cols-3 gap-6 text-center text-[10.5pt] mt-2">
                            <div>
                                <div>Mengetahui,</div>
                                <div>Orang Tua / Wali</div>
                                <div class="h-20"></div>
                                <div class="font-bold">( .............................. )</div>
                            </div>
                            <div>
                                <div>Mengetahui,</div>
                                <div>Guru BK / Konselor</div>
                                <div class="h-20"></div>
                                <div class="font-bold underline">{{ $guruName }}</div>
                                <div class="text-[10pt]">NIP. {{ $guruNip }}</div>
                            </div>
                            <div>
                                <div>Yang Membuat Pernyataan,</div>
                                <div>Peserta Didik</div>
                                <div class="h-20"></div>
                                <div class="font-bold underline">{{ $studentName }}</div>
                                <div class="text-[10pt]">NIS. {{ $studentNis }}</div>
                            </div>
                        </div>

                        <div class="mt-6 pt-1 text-[9.5pt] leading-snug text-neutral-800">
                            <div class="underline">Tembusan:</div>
                            @if (count($tembusanList) === 1)
                                <div>{{ $tembusanList[0] }}</div>
                            @else
                                @foreach ($tembusanList as $tIdx => $tItem)
                                    <div>{{ $tIdx + 1 }}. {{ $tItem }}</div>
                                @endforeach
                            @endif
                        </div>
                    @else
                        <!-- Header Surat Dinas Resmi -->
                        <div class="flex justify-between items-start gap-6 mt-4 mb-5 text-[11pt]">
                            <table class="bk-detail-table">
                                <tr><td style="width: 88px;">Nomor</td><td style="width: 14px;">:</td><td>{{ $form['nomor_surat'] !== '' ? $form['nomor_surat'] : '........................................' }}</td></tr>
                                <tr><td>Sifat</td><td>:</td><td>Penting</td></tr>
                                <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
                                <tr><td>Hal</td><td>:</td><td class="font-bold underline">{{ $perihal }}</td></tr>
                            </table>
                            <div class="text-right shrink-0">{{ $dateLine }}</div>
                        </div>

                        <!-- Tujuan Surat -->
                        <div class="mb-4 text-[11pt]" style="line-height: 1.4;">
                            <div>Kepada</div>
                            <div>Yth. Bapak / Ibu Orang Tua / Wali dari</div>
                            <div class="font-bold">{{ $studentName }}</div>
                            <div>Kelas {{ $className }} (NIS: {{ $studentNis }})</div>
                            <div>di Tempat</div>
                        </div>

                        <p class="mb-2.5">Dengan hormat,</p>

                        @if ($form['jenis_surat'] === 'home_visit')
                            <p class="bk-indent mb-3">
                                Dalam rangka menjalin komunikasi serta kerja sama antara pihak sekolah dan orang tua/wali dalam pembinaan dan pendampingan peserta didik atas nama <strong>{{ $studentName }}</strong> (NIS: {{ $studentNis }}, Kelas <strong>{{ $className }}</strong>), bersama ini kami memberitahukan bahwa Layanan Bimbingan dan Konseling (BK) {{ $schoolName }} bermaksud melaksanakan kegiatan <strong>Kunjungan Rumah (<em>Home Visit</em>)</strong> yang direncanakan pada:
                            </p>
                            <table class="bk-detail-table w-full mb-3" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                                <tr><td style="width: 155px;">Hari / Tanggal</td><td style="width: 16px;">:</td><td class="font-bold">{{ $form['hari_tanggal_temu'] ?: '-' }}</td></tr>
                                <tr><td>Waktu</td><td>:</td><td>{{ $form['waktu_temu'] ?: '-' }}</td></tr>
                                <tr><td>Tempat</td><td>:</td><td>{{ $form['tempat_temu'] ?: 'Kediaman Orang Tua / Wali Siswa' }}</td></tr>
                                <tr><td>Petugas BK</td><td>:</td><td>{{ $form['menghadap'] ?: $guruName }}</td></tr>
                                <tr><td>Keperluan</td><td>:</td><td class="whitespace-pre-line">{{ $form['isi_alasan'] ?: '-' }}</td></tr>
                            </table>
                            <p class="bk-indent mb-3">
                                Kami mohon kesediaan Bapak/Ibu untuk meluangkan waktu guna menerima kunjungan tersebut demi kelancaran pendampingan dan perkembangan belajar ananda di sekolah.
                            </p>
                            <p class="bk-indent mb-5">
                                Demikian pemberitahuan ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami mengucapkan terima kasih.
                            </p>
                        @elseif ($form['jenis_surat'] === 'peringatan')
                            <p class="bk-indent mb-3">
                                Berdasarkan hasil pemantauan, pencatatan, serta pembinaan pada Layanan Bimbingan dan Konseling (BK) {{ $schoolName }}, bersama ini kami menyampaikan <strong>{{ $spOptions[$form['level_sp']] ?? $form['level_sp'] }}</strong> kepada peserta didik atas nama <strong>{{ $studentName }}</strong> (NIS: {{ $studentNis }}, Kelas <strong>{{ $className }}</strong>) sehubungan dengan hal-hal sebagai berikut:
                            </p>
                            <p class="mb-3 text-justify whitespace-pre-line" style="margin-left: 1.15cm; padding-left: 10px; border-left: 2px solid #000000;">{{ $form['isi_alasan'] ?: '-' }}</p>
                            <p class="bk-indent mb-2.5">
                                Sehubungan dengan hal tersebut, kami mengharapkan dukungan dan pengawasan Bapak/Ibu di rumah. Untuk koordinasi serta penyusunan langkah pembinaan bersama, Bapak/Ibu dimohon kehadirannya di sekolah pada:
                            </p>
                            <table class="bk-detail-table w-full mb-3" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                                <tr><td style="width: 155px;">Hari / Tanggal</td><td style="width: 16px;">:</td><td class="font-bold">{{ $form['hari_tanggal_temu'] ?: '-' }}</td></tr>
                                <tr><td>Waktu</td><td>:</td><td>{{ $form['waktu_temu'] ?: '-' }}</td></tr>
                                <tr><td>Tempat</td><td>:</td><td>{{ $form['tempat_temu'] ?: 'Ruang Bimbingan dan Konseling (BK)' }}</td></tr>
                                <tr><td>Menghadap</td><td>:</td><td>{{ $form['menghadap'] ?: $guruName }}</td></tr>
                            </table>
                            <p class="bk-indent mb-5">
                                Demikian surat pemberitahuan dan peringatan ini kami sampaikan agar menjadi perhatian bersama. Atas kerja sama Bapak/Ibu, kami mengucapkan terima kasih.
                            </p>
                        @else
                            <p class="bk-indent mb-3">
                                Dalam rangka pembinaan dan peningkatan perkembangan belajar peserta didik atas nama <strong>{{ $studentName }}</strong> (NIS: {{ $studentNis }}, Kelas <strong>{{ $className }}</strong>), kami mengharapkan kehadiran Bapak/Ibu Orang Tua/Wali untuk berkonsultasi bersama Layanan Bimbingan dan Konseling (BK) {{ $schoolName }} pada:
                            </p>
                            <table class="bk-detail-table w-full mb-3" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                                <tr><td style="width: 155px;">Hari / Tanggal</td><td style="width: 16px;">:</td><td class="font-bold">{{ $form['hari_tanggal_temu'] ?: '-' }}</td></tr>
                                <tr><td>Waktu</td><td>:</td><td>{{ $form['waktu_temu'] ?: '-' }}</td></tr>
                                <tr><td>Tempat</td><td>:</td><td>{{ $form['tempat_temu'] ?: 'Ruang Bimbingan dan Konseling (BK)' }}</td></tr>
                                <tr><td>Menghadap</td><td>:</td><td>{{ $form['menghadap'] ?: $guruName }}</td></tr>
                                <tr><td>Keperluan</td><td>:</td><td class="whitespace-pre-line">{{ $form['isi_alasan'] ?: '-' }}</td></tr>
                            </table>
                            <p class="bk-indent mb-5">
                                Mengingat pentingnya pertemuan tersebut demi kepentingan dan kemajuan belajar putra/putri Bapak/Ibu, kami sangat mengharapkan kehadiran Bapak/Ibu tepat pada waktunya. Atas perhatian dan kerja sama Bapak/Ibu, kami mengucapkan terima kasih.
                            </p>
                        @endif

                        <!-- Tanda Tangan Tunggal: Hanya Guru BK / Konselor -->
                        <div class="flex justify-end mt-6">
                            <div class="text-center" style="width: 265px;">
                                <div>Hormat kami,</div>
                                <div>Guru Bimbingan dan Konseling (BK)</div>
                                <div class="h-16"></div>
                                <div class="font-bold underline">{{ $guruName }}</div>
                                <div class="text-[10pt]">NIP. {{ $guruNip }}</div>
                            </div>
                        </div>

                        <div class="mt-4 pt-1 text-[9.5pt] leading-snug text-neutral-800">
                            <div class="underline">Tembusan:</div>
                            @if (count($tembusanList) === 1)
                                <div>{{ $tembusanList[0] }}</div>
                            @else
                                @foreach ($tembusanList as $tIdx => $tItem)
                                    <div>{{ $tIdx + 1 }}. {{ $tItem }}</div>
                                @endforeach
                            @endif
                        </div>
                    @endif
                </div>
            </article>
        </main>
    </div>

    <script>
        (function () {
            const cfg = @json($previewConfig);
            const form = document.getElementById('bk-surat-form');
            const bodyContainer = document.getElementById('bk-letter-body');
            if (!form || !bodyContainer) return;

            const fields = {
                jenis: document.getElementById('field-jenis-surat'),
                levelSp: document.getElementById('field-level-sp'),
                nomorSurat: document.getElementById('field-nomor-surat'),
                tempatSurat: document.getElementById('field-tempat-surat'),
                tanggalSurat: document.getElementById('field-tanggal-surat'),
                hariTanggalTemu: document.getElementById('field-hari-tanggal-temu'),
                waktuTemu: document.getElementById('field-waktu-temu'),
                tempatTemu: document.getElementById('field-tempat-temu'),
                menghadap: document.getElementById('field-menghadap'),
                isiAlasan: document.getElementById('field-isi-alasan'),
            };
            const groupLevelSp = document.getElementById('group-level-sp');
            const groupJadwalTemu = document.getElementById('group-jadwal-temu');

            const bulanIndo = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            const signLabel = 'Mengeta' + 'hui,';

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function formatTanggalIndo(isoDate) {
                if (!isoDate) return '-';
                const parts = isoDate.split('-');
                if (parts.length !== 3) return isoDate;
                const y = parseInt(parts[0], 10);
                const m = parseInt(parts[1], 10) - 1;
                const d = parseInt(parts[2], 10);
                if (isNaN(y) || isNaN(m) || isNaN(d) || !bulanIndo[m]) return isoDate;
                return `${String(d).padStart(2, '0')} ${bulanIndo[m]} ${y}`;
            }

            function getTembusan(jenis) {
                if (jenis === 'panggilan_ortu') {
                    return [
                        `Kepala ${cfg.schoolName}`,
                        'Wakil Kepala Sekolah Bidang Kesiswaan',
                        `Wali Kelas ${cfg.className}`,
                        'Arsip Bimbingan dan Konseling (BK)',
                    ];
                }
                if (jenis === 'peringatan' || jenis === 'pernyataan') {
                    const list = [
                        `Kepala ${cfg.schoolName}`,
                        'Wakil Kepala Sekolah Bidang Kesiswaan',
                    ];
                    if (cfg.isSmk) {
                        list.push('Ketua Program Keahlian / Jurusan');
                    }
                    list.push(`Wali Kelas ${cfg.className}`);
                    list.push('Arsip Bimbingan dan Konseling (BK)');
                    return list;
                }
                return [
                    `Kepala ${cfg.schoolName}`,
                    'Koordinator BK',
                    'Arsip Bimbingan dan Konseling (BK)',
                ];
            }

            function renderTembusan(jenis, marginClass) {
                const list = getTembusan(jenis);
                const items = list.length === 1
                    ? `<div>${esc(list[0])}</div>`
                    : list.map((item, idx) => `<div>${idx + 1}. ${esc(item)}</div>`).join('');
                return `<div class="${marginClass} pt-1 text-[9.5pt] leading-snug text-neutral-800"><div class="underline">Tembusan:</div>${items}</div>`;
            }

            function renderPreview() {
                const jenis = fields.jenis?.value || 'panggilan_ortu';
                const levelSp = fields.levelSp?.value || 'SP 1';
                const nomorSurat = (fields.nomorSurat?.value || '').trim();
                const tempatSurat = (fields.tempatSurat?.value || '').trim();
                const tanggalSurat = fields.tanggalSurat?.value || '';
                const hariTanggalTemu = (fields.hariTanggalTemu?.value || '').trim();
                const waktuTemu = (fields.waktuTemu?.value || '').trim();
                const tempatTemu = (fields.tempatTemu?.value || '').trim();
                const menghadap = (fields.menghadap?.value || '').trim();
                const isiAlasan = (fields.isiAlasan?.value || '').trim();

                if (groupLevelSp) {
                    groupLevelSp.classList.toggle('hidden', jenis !== 'peringatan');
                }
                if (groupJadwalTemu) {
                    groupJadwalTemu.classList.toggle('hidden', jenis === 'pernyataan');
                }

                const formattedDate = formatTanggalIndo(tanggalSurat);
                const dateLine = (tempatSurat ? tempatSurat + ', ' : '') + formattedDate;
                const spLabel = cfg.spOptions[levelSp] || levelSp;

                const titleSuffix = cfg.jenisOptions[jenis] || 'Surat BK';
                document.title = `${titleSuffix} - ${cfg.studentName}`;

                if (jenis === 'pernyataan') {
                    const nomorBlock = nomorSurat
                        ? `<div class="text-[11pt] mt-1">Nomor: ${esc(nomorSurat)}</div>`
                        : '';
                    bodyContainer.innerHTML = `
                        <div class="text-center mt-8 mb-6">
                            <h2 class="text-[13pt] font-bold uppercase underline tracking-wide">SURAT PERNYATAAN KOMITMEN PESERTA DIDIK</h2>
                            ${nomorBlock}
                        </div>
                        <p class="mb-2.5 text-justify">Yang bertanda tangan di bawah ini, saya peserta didik ${esc(cfg.schoolName)}:</p>
                        <table class="bk-detail-table w-full mb-5" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                            <tr><td style="width: 155px;">Nama Lengkap</td><td style="width: 16px;">:</td><td class="font-bold">${esc(cfg.studentName)}</td></tr>
                            <tr><td>NIS / NISN</td><td>:</td><td>${esc(cfg.studentNis)}</td></tr>
                            <tr><td>Kelas</td><td>:</td><td>${esc(cfg.className)}</td></tr>
                            <tr><td>Satuan Pendidikan</td><td>:</td><td>${esc(cfg.schoolName)}</td></tr>
                        </table>
                        <p class="bk-indent mb-2.5">
                            Dengan penuh kesadaran, kejujuran, dan tanpa paksaan dari pihak manapun, saya menyatakan bahwa saya telah menerima layanan bimbingan dan arahan dari Guru Bimbingan dan Konseling (BK) sehubungan dengan permasalahan berikut:
                        </p>
                        <p class="mb-4 text-justify italic whitespace-pre-line" style="margin-left: 1.15cm; padding-left: 10px; border-left: 2px solid #000000;">${esc(isiAlasan || '-')}</p>
                        <p class="bk-indent mb-2">
                            Sehubungan dengan hal tersebut, saya berjanji dan berkomitmen dengan sungguh-sungguh untuk:
                        </p>
                        <ol class="list-decimal mb-4 space-y-1.5 text-justify" style="margin-left: 1.85cm;">
                            <li>Mematuhi seluruh tata tertib, norma, dan peraturan yang berlaku di ${esc(cfg.schoolName)}.</li>
                            <li>Menjaga sikap disiplin, sopan santun, serta meningkatkan kehadiran dan kesungguhan dalam mengikuti kegiatan belajar mengajar.</li>
                            <li>Bersedia menerima tindak lanjut pembinaan sesuai ketentuan sekolah apabila di kemudian hari mengulangi pelanggaran atau mengabaikan komitmen ini.</li>
                        </ol>
                        <p class="bk-indent mb-10">
                            Demikian surat pernyataan ini saya buat dengan sebenar-benarnya dan penuh rasa tanggung jawab untuk dapat dipergunakan sebagaimana mestinya.
                        </p>
                        <div class="flex justify-end mb-2">
                            <div class="text-center" style="width: 240px;">${esc(dateLine)}</div>
                        </div>
                        <div class="grid grid-cols-3 gap-6 text-center text-[10.5pt] mt-2">
                            <div>
                                <div>${esc(signLabel)}</div>
                                <div>Orang Tua / Wali</div>
                                <div class="h-20"></div>
                                <div class="font-bold">( .............................. )</div>
                            </div>
                            <div>
                                <div>${esc(signLabel)}</div>
                                <div>Guru BK / Konselor</div>
                                <div class="h-20"></div>
                                <div class="font-bold underline">${esc(cfg.guruName)}</div>
                                <div class="text-[10pt]">NIP. ${esc(cfg.guruNip)}</div>
                            </div>
                            <div>
                                <div>Yang Membuat Pernyataan,</div>
                                <div>Peserta Didik</div>
                                <div class="h-20"></div>
                                <div class="font-bold underline">${esc(cfg.studentName)}</div>
                                <div class="text-[10pt]">NIS. ${esc(cfg.studentNis)}</div>
                            </div>
                        </div>
                        ${renderTembusan(jenis, 'mt-6')}
                    `;
                    return;
                }

                const perihal = jenis === 'home_visit'
                    ? 'Pemberitahuan Kunjungan Rumah (Home Visit)'
                    : jenis === 'peringatan'
                        ? `Surat Pemberitahuan & Peringatan (${levelSp})`
                        : 'Panggilan Orang Tua / Wali Siswa';

                let isiHtml = '';
                if (jenis === 'home_visit') {
                    isiHtml = `
                        <p class="bk-indent mb-3">
                            Dalam rangka menjalin komunikasi serta kerja sama antara pihak sekolah dan orang tua/wali dalam pembinaan dan pendampingan peserta didik atas nama <strong>${esc(cfg.studentName)}</strong> (NIS: ${esc(cfg.studentNis)}, Kelas <strong>${esc(cfg.className)}</strong>), bersama ini kami memberitahukan bahwa Layanan Bimbingan dan Konseling (BK) ${esc(cfg.schoolName)} bermaksud melaksanakan kegiatan <strong>Kunjungan Rumah (<em>Home Visit</em>)</strong> yang direncanakan pada:
                        </p>
                        <table class="bk-detail-table w-full mb-3" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                            <tr><td style="width: 155px;">Hari / Tanggal</td><td style="width: 16px;">:</td><td class="font-bold">${esc(hariTanggalTemu || '-')}</td></tr>
                            <tr><td>Waktu</td><td>:</td><td>${esc(waktuTemu || '-')}</td></tr>
                            <tr><td>Tempat</td><td>:</td><td>${esc(tempatTemu || 'Kediaman Orang Tua / Wali Siswa')}</td></tr>
                            <tr><td>Petugas BK</td><td>:</td><td>${esc(menghadap || cfg.guruName)}</td></tr>
                            <tr><td>Keperluan</td><td>:</td><td class="whitespace-pre-line">${esc(isiAlasan || '-')}</td></tr>
                        </table>
                        <p class="bk-indent mb-3">
                            Kami mohon kesediaan Bapak/Ibu untuk meluangkan waktu guna menerima kunjungan tersebut demi kelancaran pendampingan dan perkembangan belajar ananda di sekolah.
                        </p>
                        <p class="bk-indent mb-5">
                            Demikian pemberitahuan ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami mengucapkan terima kasih.
                        </p>
                    `;
                } else if (jenis === 'peringatan') {
                    isiHtml = `
                        <p class="bk-indent mb-3">
                            Berdasarkan hasil pemantauan, pencatatan, serta pembinaan pada Layanan Bimbingan dan Konseling (BK) ${esc(cfg.schoolName)}, bersama ini kami menyampaikan <strong>${esc(spLabel)}</strong> kepada peserta didik atas nama <strong>${esc(cfg.studentName)}</strong> (NIS: ${esc(cfg.studentNis)}, Kelas <strong>${esc(cfg.className)}</strong>) sehubungan dengan hal-hal sebagai berikut:
                        </p>
                        <p class="mb-3 text-justify whitespace-pre-line" style="margin-left: 1.15cm; padding-left: 10px; border-left: 2px solid #000000;">${esc(isiAlasan || '-')}</p>
                        <p class="bk-indent mb-2.5">
                            Sehubungan dengan hal tersebut, kami mengharapkan dukungan dan pengawasan Bapak/Ibu di rumah. Untuk koordinasi serta penyusunan langkah pembinaan bersama, Bapak/Ibu dimohon kehadirannya di sekolah pada:
                        </p>
                        <table class="bk-detail-table w-full mb-3" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                            <tr><td style="width: 155px;">Hari / Tanggal</td><td style="width: 16px;">:</td><td class="font-bold">${esc(hariTanggalTemu || '-')}</td></tr>
                            <tr><td>Waktu</td><td>:</td><td>${esc(waktuTemu || '-')}</td></tr>
                            <tr><td>Tempat</td><td>:</td><td>${esc(tempatTemu || 'Ruang Bimbingan dan Konseling (BK)')}</td></tr>
                            <tr><td>Menghadap</td><td>:</td><td>${esc(menghadap || cfg.guruName)}</td></tr>
                        </table>
                        <p class="bk-indent mb-5">
                            Demikian surat pemberitahuan dan peringatan ini kami sampaikan agar menjadi perhatian bersama. Atas kerja sama Bapak/Ibu, kami mengucapkan terima kasih.
                        </p>
                    `;
                } else {
                    isiHtml = `
                        <p class="bk-indent mb-3">
                            Dalam rangka pembinaan dan peningkatan perkembangan belajar peserta didik atas nama <strong>${esc(cfg.studentName)}</strong> (NIS: ${esc(cfg.studentNis)}, Kelas <strong>${esc(cfg.className)}</strong>), kami mengharapkan kehadiran Bapak/Ibu Orang Tua/Wali untuk berkonsultasi bersama Layanan Bimbingan dan Konseling (BK) ${esc(cfg.schoolName)} pada:
                        </p>
                        <table class="bk-detail-table w-full mb-3" style="margin-left: 1.15cm; width: calc(100% - 1.15cm);">
                            <tr><td style="width: 155px;">Hari / Tanggal</td><td style="width: 16px;">:</td><td class="font-bold">${esc(hariTanggalTemu || '-')}</td></tr>
                            <tr><td>Waktu</td><td>:</td><td>${esc(waktuTemu || '-')}</td></tr>
                            <tr><td>Tempat</td><td>:</td><td>${esc(tempatTemu || 'Ruang Bimbingan dan Konseling (BK)')}</td></tr>
                            <tr><td>Menghadap</td><td>:</td><td>${esc(menghadap || cfg.guruName)}</td></tr>
                            <tr><td>Keperluan</td><td>:</td><td class="whitespace-pre-line">${esc(isiAlasan || '-')}</td></tr>
                        </table>
                        <p class="bk-indent mb-5">
                            Mengingat pentingnya pertemuan tersebut demi kepentingan dan kemajuan belajar putra/putri Bapak/Ibu, kami sangat mengharapkan kehadiran Bapak/Ibu tepat pada waktunya. Atas perhatian dan kerja sama Bapak/Ibu, kami mengucapkan terima kasih.
                        </p>
                    `;
                }

                bodyContainer.innerHTML = `
                    <div class="flex justify-between items-start gap-6 mt-4 mb-5 text-[11pt]">
                        <table class="bk-detail-table">
                            <tr><td style="width: 88px;">Nomor</td><td style="width: 14px;">:</td><td>${esc(nomorSurat || '........................................')}</td></tr>
                            <tr><td>Sifat</td><td>:</td><td>Penting</td></tr>
                            <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
                            <tr><td>Hal</td><td>:</td><td class="font-bold underline">${esc(perihal)}</td></tr>
                        </table>
                        <div class="text-right shrink-0">${esc(dateLine)}</div>
                    </div>
                    <div class="mb-4 text-[11pt]" style="line-height: 1.4;">
                        <div>Kepada</div>
                        <div>Yth. Bapak / Ibu Orang Tua / Wali dari</div>
                        <div class="font-bold">${esc(cfg.studentName)}</div>
                        <div>Kelas ${esc(cfg.className)} (NIS: ${esc(cfg.studentNis)})</div>
                        <div>di Tempat</div>
                    </div>
                    <p class="mb-2.5">Dengan hormat,</p>
                    ${isiHtml}
                    <div class="flex justify-end mt-6">
                        <div class="text-center" style="width: 265px;">
                            <div>Hormat kami,</div>
                            <div>Guru Bimbingan dan Konseling (BK)</div>
                            <div class="h-16"></div>
                            <div class="font-bold underline">${esc(cfg.guruName)}</div>
                            <div class="text-[10pt]">NIP. ${esc(cfg.guruNip)}</div>
                        </div>
                    </div>
                    ${renderTembusan(jenis, 'mt-4')}
                `;
            }

            Object.values(fields).forEach((el) => {
                if (!el) return;
                el.addEventListener('input', renderPreview);
                el.addEventListener('change', renderPreview);
            });
        })();
    </script>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', () => setTimeout(() => window.print(), 250));
        </script>
    @endif
</body>
</html>
