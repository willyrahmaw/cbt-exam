<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan Kelulusan (SKL) - {{ $kelas->nama }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
        }
        @media print {
            @page {
                size: 215mm 330mm;
                margin: 0.9cm 1.4cm;
            }
            .no-print {
                display: none !important;
            }
            html, body {
                background: #fff !important;
                color: #000 !important;
                margin: 0 !important;
                padding: 0 !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            .skl-page {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                height: 304mm !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                font-size: 10.5pt !important;
                line-height: 1.42 !important;
                break-inside: avoid;
                page-break-inside: avoid;
                page-break-after: always;
                break-after: page;
            }
            .skl-page:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 text-black p-4 sm:p-6">
    <!-- Toolbar Pengaturan Cetak SKL -->
    <div class="no-print max-w-4xl mx-auto mb-6 bg-white border border-neutral-300 rounded-xl p-4 shadow-sm font-sans space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-sm font-bold text-neutral-900">Cetak Surat Keterangan Kelulusan (SKL)</h1>
                    @if (!empty($archivedRecord))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Arsip #{{ $archivedRecord->id }} (Snapshot)
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ !empty($isAutoNumberMode) ? 'bg-blue-100 text-blue-800 border border-blue-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                            {{ !empty($isAutoNumberMode) ? 'Nomor Otomatis: ON' : 'Nomor Manual (OFF)' }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-neutral-500 mt-0.5">
                    Kelas {{ $kelas->nama }} &bull; {{ count($sklItems) }} Siswa (1 halaman F4 per siswa)
                    @if (empty($archivedRecord) && !empty($lastArchiveNomor))
                        &bull; Nomor terakhir di arsip: <span class="font-mono font-semibold text-neutral-700">{{ $lastArchiveNomor }}</span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (!empty($archiveIndexUrl))
                    <a href="{{ $archiveIndexUrl }}" class="px-3 py-2 rounded-lg border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        Arsip SKL
                    </a>
                @endif
                <a href="{{ $backUrl }}" class="px-3 py-2 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">
                    Kembali
                </a>
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                    Cetak SKL (F4)
                </button>
            </div>
        </div>

        @if (session('success'))
            <div class="px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                {{ session('warning') }}
            </div>
        @endif
        @if (session('error'))
            <div class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if (empty($archivedRecord) && !empty($duplicateArchive))
            <div class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-xs">
                <strong>Peringatan Duplikat:</strong> Nomor surat <span class="font-mono font-bold">{{ $nomorSurat }}</span> sudah pernah dipakai pada arsip SKL #{{ $duplicateArchive->id }} ({{ $duplicateArchive->siswa?->name ?? 'Siswa' }}).
            </div>
        @endif

        @if (empty($archivedRecord))
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 pt-2 border-t border-neutral-200 text-xs">
                <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                @if (request()->query('siswa_id'))
                    <input type="hidden" name="siswa_id" value="{{ request()->query('siswa_id') }}">
                @endif
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Nomor Surat</label>
                    <input type="text" name="nomor_surat" value="{{ $nomorSurat }}" placeholder="Isi nomor surat..." class="w-full px-2 py-1.5 rounded border border-neutral-300 font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Tempat</label>
                    <input type="text" name="tempat_surat" value="{{ $tempatSurat }}" class="w-full px-2 py-1.5 rounded border border-neutral-300">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Tanggal Lulus</label>
                    <div class="flex gap-1">
                        <input type="text" name="tanggal_lulus" value="{{ $tanggalLulus }}" class="w-full px-2 py-1.5 rounded border border-neutral-300">
                        <button type="submit" class="px-2.5 py-1.5 rounded bg-neutral-800 text-white font-semibold cursor-pointer">OK</button>
                    </div>
                </div>
                <div class="flex items-end gap-1.5">
                    @if (!empty($saveArchiveUrl))
                        <button
                            type="submit"
                            form="skl-archive-form"
                            name="action"
                            value="save"
                            class="flex-1 px-2.5 py-1.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer"
                        >
                            Simpan Arsip
                        </button>
                        <button
                            type="submit"
                            form="skl-archive-form"
                            name="action"
                            value="save_and_print"
                            class="flex-1 px-2.5 py-1.5 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer"
                        >
                            Arsip &amp; Cetak
                        </button>
                    @endif
                </div>
            </form>

            @if (!empty($saveArchiveUrl))
                <form id="skl-archive-form" method="POST" action="{{ $saveArchiveUrl }}" class="hidden">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                    <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                    @if (!empty($siswaId))
                        <input type="hidden" name="siswa_id" value="{{ $siswaId }}">
                    @endif
                    <input type="hidden" name="nomor_surat" id="archive-nomor-surat" value="{{ $nomorSurat }}">
                    <input type="hidden" name="tempat_surat" id="archive-tempat-surat" value="{{ $tempatSurat }}">
                    <input type="hidden" name="tanggal_lulus" id="archive-tanggal-lulus" value="{{ $tanggalLulus }}">
                </form>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const archiveForm = document.getElementById('skl-archive-form');
                        if (!archiveForm) return;
                        archiveForm.addEventListener('submit', () => {
                            const nomorEl = document.querySelector('input[name="nomor_surat"]:not(#archive-nomor-surat)');
                            const tempatEl = document.querySelector('input[name="tempat_surat"]:not(#archive-tempat-surat)');
                            const tanggalEl = document.querySelector('input[name="tanggal_lulus"]:not(#archive-tanggal-lulus)');
                            if (nomorEl) document.getElementById('archive-nomor-surat').value = nomorEl.value;
                            if (tempatEl) document.getElementById('archive-tempat-surat').value = tempatEl.value;
                            if (tanggalEl) document.getElementById('archive-tanggal-lulus').value = tanggalEl.value;
                        });
                    });
                </script>
            @endif
        @else
            <div class="pt-2 border-t border-neutral-200 text-xs text-neutral-600 flex flex-wrap gap-x-4 gap-y-1">
                <span><strong>Nomor:</strong> <span class="font-mono">{{ $archivedRecord->nomor_surat ?: '-' }}</span></span>
                <span><strong>Dicetak:</strong> {{ $archivedRecord->printed_at?->translatedFormat('d M Y H:i') ?? '-' }}</span>
                <span><strong>Tanggal Lulus:</strong> {{ $tanggalLulus }}</span>
            </div>
        @endif
    </div>

    @foreach ($sklItems as $item)
        @php
            $student = $item['student'];
            $subjects = $item['subjects'];
            $avg = $item['average'];
        @endphp
        <article class="skl-page max-w-[215mm] min-h-[304mm] flex flex-col justify-between mx-auto bg-white border border-neutral-300 shadow-sm p-8 sm:p-10 mb-8 text-[10.5pt] leading-snug">
            <div>
                <!-- Kop Surat Resmi (Logo Dinas di Kiri, Logo Sekolah di Kanan) -->
                <div class="flex items-center justify-between gap-4 pb-2.5 border-b-4 border-double border-black">
                    <div class="w-20 h-20 flex items-center justify-center shrink-0">
                        @if (!empty($dinasLogo))
                            <img src="{{ asset('storage/' . $dinasLogo) }}" alt="Logo Dinas Pendidikan" class="w-20 h-20 object-contain">
                        @endif
                    </div>
                    <div class="text-center flex-1 leading-tight">
                        @php
                            $sklHeaderPemerintah = \App\Models\CbtSetting::get('school_header_pemerintah', '') ?: ('PEMERINTAH KABUPATEN ' . strtoupper($kabupaten));
                            $sklHeaderDinas = \App\Models\CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN');
                        @endphp
                        <div class="text-[10.5pt] font-bold uppercase">{{ $sklHeaderPemerintah }}</div>
                        @if (!empty($sklHeaderDinas))
                            <div class="text-[10.5pt] font-bold uppercase">{{ $sklHeaderDinas }}</div>
                        @endif
                        <div class="text-[13.5pt] font-black uppercase tracking-wide">{{ $schoolName }}</div>
                        @if (!empty($schoolAksaraJawa))
                            <div class="text-[11pt] mt-0.5 leading-snug" style="font-family: 'Noto Sans Javanese', 'Javanese Text', sans-serif;">{{ $schoolAksaraJawa }}</div>
                        @endif
                        <div class="text-[9pt] mt-0.5">{{ $schoolAddress }}</div>
                        @php
                            $telpFax = array_filter([
                                !empty($schoolPhone) ? 'Telepon: ' . $schoolPhone : null,
                                !empty($schoolFax) ? 'Faksimile: ' . $schoolFax : null,
                            ]);
                            $poselLaman = array_filter([
                                !empty($schoolEmail) ? 'Posel: ' . $schoolEmail : null,
                                !empty($schoolWebsite) ? 'Laman: ' . $schoolWebsite : null,
                            ]);
                        @endphp
                        @if ($telpFax !== [])
                            <div class="text-[8.5pt]">{{ implode(', ', $telpFax) }}</div>
                        @endif
                        @if ($poselLaman !== [])
                            <div class="text-[8.5pt]">{{ implode(', ', $poselLaman) }}</div>
                        @endif
                    </div>
                    <div class="w-20 h-20 flex items-center justify-center shrink-0">
                        @if (!empty($schoolLogo))
                            <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo Sekolah" class="w-20 h-20 object-contain">
                        @endif
                    </div>
                </div>

                <!-- Judul & Nomor Surat -->
                <div class="text-center mt-4 mb-3.5">
                    <h2 class="text-[12.5pt] font-black uppercase tracking-wide underline">SURAT KETERANGAN KELULUSAN</h2>
                    <div class="text-[10.5pt] font-bold mt-0.5">Nomor : {{ $nomorSurat }}</div>
                </div>

                <!-- Pembuka & Data Sekolah -->
                <p class="mb-1.5">Yang bertanda tangan di bawah ini, Kepala Sekolah</p>
                <table class="w-full text-[10.5pt] mb-3 ml-4">
                    <tr>
                        <td class="w-60 py-0.5">Nama Sekolah</td>
                        <td class="w-4">:</td>
                        <td class="font-semibold">{{ $schoolName }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Nomor Pokok Sekolah Nasional (NPSN)</td>
                        <td>:</td>
                        <td>{{ $npsn }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Kabupaten</td>
                        <td>:</td>
                        <td>{{ $kabupaten }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Propinsi</td>
                        <td>:</td>
                        <td>{{ $propinsi }}</td>
                    </tr>
                </table>

                <!-- Data Peserta Didik -->
                <p class="mb-1.5">menerangkan bahwa:</p>
                <table class="w-full text-[10.5pt] mb-3 ml-4">
                    <tr>
                        <td class="w-60 py-0.5">N a m a</td>
                        <td class="w-4">:</td>
                        <td class="font-bold uppercase">{{ $student->name }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Kelas</td>
                        <td>:</td>
                        <td>{{ $kelas->nama }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Nomor Induk Siswa (NIS)</td>
                        <td>:</td>
                        <td>{{ $student->nis ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Nomor Induk Siswa Nasional (NISN)</td>
                        <td>:</td>
                        <td>{{ $student->nomor_induk ?? '-' }}</td>
                    </tr>
                </table>

                <!-- Pernyataan Lulus -->
                <p class="text-justify mb-2.5">
                    berdasarkan hasil rapat pleno dewan guru, yang bersangkutan telah memenuhi kriteria kelulusan yang disyaratkan dan dinyatakan
                </p>

                <div class="flex justify-center my-3.5">
                    <div class="border-2 border-black px-8 py-1.5 text-[15pt] font-black tracking-widest uppercase">
                        LULUS
                    </div>
                </div>

                <p class="mb-3">
                    dari {{ $schoolName }} tanggal {{ $tanggalLulus }}, dengan nilai berikut ini.
                </p>

                <!-- Tabel Nilai Ijazah -->
                <table class="w-full border-collapse border border-black text-[10pt]">
                    <thead>
                        <tr class="bg-neutral-100">
                            <th class="border border-black px-2 py-1.5 w-12 text-center font-bold">No</th>
                            <th class="border border-black px-3 py-1.5 text-center font-bold">Mata Pelajaran</th>
                            <th class="border border-black px-3 py-1.5 w-36 text-center font-bold">Nilai Ijazah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subjects as $idx => $sub)
                            <tr>
                                <td class="border border-black px-2 py-1 text-center">{{ $idx + 1 }}</td>
                                <td class="border border-black px-3 py-1">{{ $sub['nama'] }}</td>
                                <td class="border border-black px-3 py-1 text-center font-medium">
                                    {{ $sub['nilai'] !== null ? number_format($sub['nilai'], 2, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="font-bold bg-neutral-50">
                            <td colspan="2" class="border border-black px-3 py-1.5 text-center">Rata-rata</td>
                            <td class="border border-black px-3 py-1.5 text-center font-black">
                                {{ $avg !== null ? number_format($avg, 2, ',', '.') : '-' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Penutup & Tanda Tangan -->
            <div class="pt-4">
                <p class="text-[10pt] mb-1.5">
                    Surat Keterangan ini bersifat sementara sampai dikeluarkannya ijazah
                </p>
                <p class="text-[10pt] text-justify mb-5">
                    Demikian Surat Keterangan ini diberikan agar dapat digunakan sebagaimana mestinya apabila dikemudian hari terdapat kekeliruan maka akan dilakukan perbaikan.
                </p>

                <div class="flex justify-end">
                    <div class="w-64 text-[10.5pt] leading-snug">
                        <div>{{ $tempatSurat }}, {{ $tanggalLulus }}</div>
                        <div>Kepala,</div>
                        <div class="h-16"></div>
                        <div class="font-bold underline">{{ $headmasterName }}</div>
                        <div>NIP {{ $nipKepala }}</div>
                    </div>
                </div>
            </div>
        </article>
    @endforeach
    @if (!empty($autoPrint))
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 250);
            });
        </script>
    @endif
</body>
</html>
