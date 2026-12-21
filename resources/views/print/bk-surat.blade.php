<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $jenisOptions[$form['jenis_surat']] ?? 'Surat BK' }} - {{ $catatanBk->siswa?->name ?? 'Siswa' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            background-color: #f3f4f6;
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
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .bk-a4-sheet {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                min-height: auto !important;
            }
        }
    </style>
</head>
<body class="py-6 px-3 sm:px-6" x-data="{ jenis: @js($form['jenis_surat']) }">
    <!-- TOOLBAR (TIDAK IKUT TERCETAK) -->
    <div class="no-print max-w-[210mm] mx-auto mb-5 bg-white border border-neutral-200 rounded-xl shadow-sm p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-base font-bold text-neutral-900">Surat Otomatis BK (A4 Portrait)</h1>
                <p class="text-xs text-neutral-500">
                    Siswa: <strong>{{ $catatanBk->siswa?->name ?? '-' }}</strong> ({{ $catatanBk->kelas?->nama ?? '-' }})
                    @if ($activeSurat)
                        &bull; <span class="text-emerald-700 font-semibold">Tersimpan #{{ $activeSurat->id }}</span>
                    @else
                        &bull; <span class="text-amber-700 font-semibold">Draf Baru</span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('guru.bk') }}" class="px-3 py-2 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">
                    &larr; Kembali ke BK
                </a>
                @if ($savedSurats->isNotEmpty())
                    <a href="{{ route('guru.bk.surat', ['catatanBk' => $catatanBk->id, 'new' => 1]) }}" class="px-3 py-2 rounded-lg border border-indigo-300 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        + Buat Surat Baru
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-neutral-800 hover:bg-neutral-900 text-white text-xs font-semibold cursor-pointer">
                    Cetak (A4)
                </button>
            </div>
        </div>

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
            <div class="pt-2 border-t border-neutral-100 flex flex-wrap items-center gap-1.5 text-[11px]">
                <span class="font-semibold text-neutral-500 mr-1">Arsip Tersimpan:</span>
                @foreach ($savedSurats as $sItem)
                    <a
                        href="{{ route('guru.bk.surat', ['catatanBk' => $catatanBk->id, 'surat_id' => $sItem->id]) }}"
                        class="px-2 py-1 rounded border {{ $activeSurat?->id === $sItem->id ? 'bg-blue-600 text-white border-blue-600 font-bold' : 'bg-neutral-50 text-neutral-700 border-neutral-200 hover:bg-neutral-100' }}"
                    >
                        #{{ $sItem->id }} {{ $jenisOptions[$sItem->jenis_surat] ?? $sItem->jenis_surat }} ({{ $sItem->tanggal_surat?->format('d/m/Y') }})
                    </a>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('guru.bk.surat.store', $catatanBk->id) }}" class="pt-3 border-t border-neutral-200 space-y-3 text-xs">
            @csrf
            <input type="hidden" name="surat_id" value="{{ $form['surat_id'] }}">

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-neutral-600 mb-0.5">Jenis Surat</label>
                    <select name="jenis_surat" x-model="jenis" class="w-full px-2.5 py-1.5 rounded border border-neutral-300 bg-white">
                        @foreach ($jenisOptions as $key => $label)
                            <option value="{{ $key }}" @selected($form['jenis_surat'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Nomor Surat (Opsional)</label>
                    <input type="text" name="nomor_surat" value="{{ $form['nomor_surat'] }}" placeholder="Isi nomor surat..." class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
                <div x-show="jenis === 'peringatan'">
                    <label class="block font-semibold text-neutral-600 mb-0.5">Tingkat SP</label>
                    <select name="level_sp" class="w-full px-2.5 py-1.5 rounded border border-neutral-300 bg-white">
                        @foreach ($spOptions as $spKey => $spLabel)
                            <option value="{{ $spKey }}" @selected($form['level_sp'] === $spKey)>{{ $spLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Tempat Surat</label>
                    <input type="text" name="tempat_surat" value="{{ $form['tempat_surat'] }}" placeholder="Kota/Kabupaten" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Tanggal Surat</label>
                    <input type="date" name="tanggal_surat" value="{{ $form['tanggal_surat'] }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Hari / Tanggal Pertemuan</label>
                    <input type="text" name="hari_tanggal_temu" value="{{ $form['hari_tanggal_temu'] }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Waktu</label>
                    <input type="text" name="waktu_temu" value="{{ $form['waktu_temu'] }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Tempat Pertemuan / Kunjungan</label>
                    <input type="text" name="tempat_temu" value="{{ $form['tempat_temu'] }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 mb-0.5">Menghadap / Petugas BK</label>
                    <input type="text" name="menghadap" value="{{ $form['menghadap'] }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-neutral-600 mb-0.5">Isi / Alasan Ringkas</label>
                <textarea name="isi_alasan" rows="2" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">{{ $form['isi_alasan'] }}</textarea>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                <button type="submit" name="action" value="save" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold cursor-pointer">
                    Simpan ke Arsip
                </button>
                <button type="submit" name="action" value="save_and_print" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">
                    Simpan &amp; Cetak (A4)
                </button>
            </div>
        </form>
    </div>

    <!-- DOKUMEN SURAT A4 PORTRAIT -->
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
    @endphp

    <article class="bk-a4-sheet max-w-[210mm] min-h-[297mm] mx-auto bg-white border border-neutral-300 shadow-sm px-14 py-10">
        @include('print._kop-surat')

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
    </article>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', () => setTimeout(() => window.print(), 250));
        </script>
    @endif
</body>
</html>
