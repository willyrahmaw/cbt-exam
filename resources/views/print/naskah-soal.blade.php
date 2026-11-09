<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Naskah Soal - {{ $ujian->judul }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        /* CSS Multi-Column untuk 2 Kolom (Layar & Cetak) */
        .print-two-columns {
            column-count: 2 !important;
            -webkit-column-count: 2 !important;
            -moz-column-count: 2 !important;
            column-gap: 2.5rem !important;
            -webkit-column-gap: 2.5rem !important;
            column-rule: 1px solid #d4d4d8 !important;
            -webkit-column-rule: 1px solid #d4d4d8 !important;
        }

        .print-one-column {
            column-count: 1 !important;
            -webkit-column-count: 1 !important;
            -moz-column-count: 1 !important;
        }

        .soal-item {
            break-inside: avoid !important;
            -webkit-column-break-inside: avoid !important;
            page-break-inside: avoid !important;
            display: inline-block !important;
            width: 100% !important;
            box-sizing: border-box !important;
            vertical-align: top;
        }

        .math-content {
            overflow-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        .katex-display {
            overflow-x: auto;
            overflow-y: hidden;
            max-width: 100%;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            @page {
                size: A4 portrait;
                margin: 1.2cm 1.5cm;
            }
            .print-paper {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }
            .print-two-columns {
                column-count: 2 !important;
                -webkit-column-count: 2 !important;
                column-gap: 2rem !important;
                column-rule: 1px solid #d4d4d8 !important;
            }
            .print-one-column {
                column-count: 1 !important;
                -webkit-column-count: 1 !important;
            }
            .soal-item {
                break-inside: avoid !important;
                -webkit-column-break-inside: avoid !important;
                page-break-inside: avoid !important;
                display: inline-block !important;
                width: 100% !important;
                margin-bottom: 1.25rem !important;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-3 sm:p-6"
      x-data="{
          layout: '{{ $layout }}',
          showKunci: {{ $showKunci ? 'true' : 'false' }},
          showPoin: {{ $showPoin ? 'true' : 'false' }},
          showKop: {{ $showKop ? 'true' : 'false' }},
          fontSize: '{{ $fontSize }}'
      }">

    <!-- Toolbar Non-Print Interaktif -->
    <div class="no-print sticky top-3 z-50 max-w-5xl mx-auto mb-6 bg-white/95 backdrop-blur-md p-4 rounded-2xl border border-neutral-300 shadow-lg">
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4">
            
            <!-- Info & Navigasi Kembali -->
            <div class="flex items-center gap-3 w-full lg:w-auto">
                <a href="{{ $returnUrl }}" class="p-2 rounded-xl border border-neutral-300 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900 transition-colors cursor-pointer" title="Kembali">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <div>
                    <h1 class="text-sm font-bold text-neutral-900 line-clamp-1">Naskah Soal: {{ $ujian->judul }}</h1>
                    <p class="text-xs text-neutral-500">{{ $ujian->mataPelajaran->nama ?? 'Semua Mapel' }} • {{ $ujian->soals->count() }} Butir Soal</p>
                </div>
            </div>

            <!-- Kontrol Pengaturan Cetak -->
            <div class="flex flex-wrap items-center gap-2 sm:gap-3 w-full lg:w-auto justify-end">
                
                <!-- Pilihan Layout: 1 Kolom vs 2 Kolom -->
                <div class="inline-flex rounded-xl p-1 bg-neutral-100 border border-neutral-300 text-xs font-semibold">
                    <button type="button"
                            id="btnLayout1"
                            onclick="setPrintLayout('1')"
                            @click="layout = '1'; setPrintLayout('1')"
                            :class="layout === '1' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900'"
                            class="px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $layout === '1' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <span>1 Kolom (Kebawah)</span>
                    </button>
                    <button type="button"
                            id="btnLayout2"
                            onclick="setPrintLayout('2')"
                            @click="layout = '2'; setPrintLayout('2')"
                            :class="layout === '2' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900'"
                            class="px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $layout === '2' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v16M15 4v16M4 4h16M4 20h16"/></svg>
                        <span>2 Kolom (Buku)</span>
                    </button>
                </div>

                <!-- Toggle Kunci Jawaban (Hanya untuk Guru & Admin) -->
                @if(empty($isSiswa))
                <button type="button"
                        id="btnToggleKunci"
                        onclick="toggleKunci()"
                        @click="showKunci = !showKunci; toggleKunci(showKunci)"
                        :class="showKunci ? 'bg-success-50 text-success-800 border-success-300 ring-1 ring-success-400' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50'"
                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-all flex items-center gap-1.5 cursor-pointer shadow-xs {{ $showKunci ? 'bg-success-50 text-success-800 border-success-300 ring-1 ring-success-400' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span id="labelToggleKunci" x-text="showKunci ? 'Kunci: Tampil' : 'Kunci: Sembunyi'">{{ $showKunci ? 'Kunci: Tampil' : 'Kunci: Sembunyi' }}</span>
                </button>
                @endif

                <!-- Toggle Bobot Poin -->
                <button type="button"
                        id="btnTogglePoin"
                        onclick="togglePoin()"
                        @click="showPoin = !showPoin; togglePoin(showPoin)"
                        :class="showPoin ? 'bg-neutral-800 text-white border-neutral-800' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50'"
                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-all flex items-center gap-1 cursor-pointer shadow-xs {{ $showPoin ? 'bg-neutral-800 text-white border-neutral-800' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
                    <span id="labelTogglePoin" x-text="showPoin ? 'Poin: On' : 'Poin: Off'">{{ $showPoin ? 'Poin: On' : 'Poin: Off' }}</span>
                </button>

                <!-- Ukuran Font -->
                <div class="inline-flex rounded-xl p-1 bg-neutral-100 border border-neutral-300 text-xs font-semibold">
                    <button type="button"
                            id="btnFontSm"
                            onclick="setFontSize('sm')"
                            @click="fontSize = 'sm'; setFontSize('sm')"
                            :class="fontSize === 'sm' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600'"
                            class="px-2 py-1 rounded-lg cursor-pointer {{ $fontSize === 'sm' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600' }}">A-</button>
                    <button type="button"
                            id="btnFontMd"
                            onclick="setFontSize('md')"
                            @click="fontSize = 'md'; setFontSize('md')"
                            :class="fontSize === 'md' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600'"
                            class="px-2 py-1 rounded-lg cursor-pointer {{ $fontSize === 'md' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600' }}">A</button>
                    <button type="button"
                            id="btnFontLg"
                            onclick="setFontSize('lg')"
                            @click="fontSize = 'lg'; setFontSize('lg')"
                            :class="fontSize === 'lg' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600'"
                            class="px-2 py-1 rounded-lg cursor-pointer {{ $fontSize === 'lg' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600' }}">A+</button>
                </div>

                <!-- Tombol Cetak Dokumen -->
                <button type="button"
                        onclick="window.print()"
                        class="px-4 py-1.5 rounded-xl bg-primary text-white font-bold text-xs hover:bg-primary-700 cursor-pointer shadow-md flex items-center gap-1.5 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak (Ctrl+P)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Lembar Kertas A4 Naskah Soal -->
    <div class="print-paper max-w-5xl mx-auto bg-white p-6 sm:p-10 border border-neutral-200 shadow-md print:shadow-none print:border-none print:p-0 transition-all">
        
        <!-- KOP NASKAH SOAL -->
        <div id="kopDokumen" x-show="showKop" class="border-b-4 border-double border-neutral-900 pb-3 mb-5 {{ $showKop ? '' : 'hidden' }}">
            <div class="text-center">
                <h2 class="text-base sm:text-lg font-black uppercase tracking-wider text-neutral-900">{{ $schoolName }}</h2>
                <h3 class="text-sm sm:text-base font-bold uppercase tracking-wide text-neutral-800 mt-0.5">{{ $ujian->judul }}</h3>
                <p class="text-xs text-neutral-600 mt-0.5">Tahun Ajaran {{ $academicYear }} — Semester {{ $semester }}</p>
                @if($schoolAddress)
                    <p class="text-[11px] text-neutral-500">{{ $schoolAddress }}</p>
                @endif
            </div>

            <!-- Tabel Identitas Ujian -->
            <div class="mt-3 pt-2 border-t border-neutral-300 grid grid-cols-2 gap-x-6 gap-y-1 text-xs">
                <div class="space-y-1">
                    <div class="flex">
                        <span class="w-28 font-bold text-neutral-700">Mata Pelajaran</span>
                        <span class="w-3">:</span>
                        <span class="font-semibold text-neutral-900">{{ $ujian->mataPelajaran->nama ?? '-' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-28 font-bold text-neutral-700">Kelas / Target</span>
                        <span class="w-3">:</span>
                        <span class="font-semibold text-neutral-900">{{ $ujian->kelas->pluck('nama')->implode(', ') ?: 'Semua Kelas' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-28 font-bold text-neutral-700">Guru Pengampu</span>
                        <span class="w-3">:</span>
                        <span class="text-neutral-900">{{ $ujian->guru->name ?? '-' }}</span>
                    </div>
                </div>
                <div class="space-y-1">
                    <div class="flex">
                        <span class="w-28 font-bold text-neutral-700">Hari / Tanggal</span>
                        <span class="w-3">:</span>
                        <span class="text-neutral-900">{{ $ujian->waktu_mulai ? $ujian->waktu_mulai->translatedFormat('l, d F Y') : '-' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-28 font-bold text-neutral-700">Alokasi Waktu</span>
                        <span class="w-3">:</span>
                        <span class="text-neutral-900">{{ $ujian->durasi_menit }} Menit</span>
                    </div>
                    <div class="flex">
                        <span class="w-28 font-bold text-neutral-700">Jumlah Soal</span>
                        <span class="w-3">:</span>
                        <span class="font-semibold text-neutral-900">{{ $ujian->soals->count() }} Butir Soal</span>
                    </div>
                </div>
            </div>

            <!-- Petunjuk Umum Singkat -->
            <div class="mt-3 p-2 bg-neutral-50 border border-neutral-200 rounded text-[11px] text-neutral-700 print:bg-transparent">
                <span class="font-bold">PETUNJUK UMUM:</span>
                <ol class="list-decimal list-inside mt-0.5 space-y-0.5">
                    <li>Periksa dan bacalah soal-soal dengan teliti sebelum menjawab.</li>
                    <li>Laporkan kepada pengawas jika terdapat tulisan yang kurang jelas atau halaman yang rusak.</li>
                    <li>Dahulukan menjawab soal-soal yang Anda anggap mudah.</li>
                </ol>
            </div>
        </div>

        <!-- Banner Master Kunci Guru (Hanya Muncul Jika showKunci Aktif & Bukan Siswa) -->
        @if(empty($isSiswa))
        <div id="bannerKunci"
             x-show="showKunci"
             style="{{ $showKunci ? 'display: flex;' : 'display: none;' }}"
             class="mb-4 p-2.5 bg-warning-50 border-2 border-warning-400 rounded-lg text-xs font-bold text-warning-900 items-center justify-between print:border-black print:text-black print:bg-neutral-100">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-warning-600 print:text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>NASKAH MASTER SOAL & KUNCI JAWABAN (DOKUMEN GURU / PENGUJI)</span>
            </div>
            <span class="text-[11px] font-normal uppercase tracking-wider">Rahasia Dokumen</span>
        </div>
        @endif

        <!-- KONTEN DAFTAR BUTIR SOAL -->
        <div id="soalWrapper"
             class="content-soal-wrapper {{ $layout === '2' ? 'print-two-columns' : 'print-one-column' }} {{ $fontSize === 'sm' ? 'text-xs leading-normal' : ($fontSize === 'lg' ? 'text-base leading-loose' : 'text-sm leading-relaxed') }}"
             :class="{
                 'print-two-columns': layout === '2',
                 'print-one-column': layout === '1',
                 'text-xs leading-normal': fontSize === 'sm',
                 'text-sm leading-relaxed': fontSize === 'md',
                 'text-base leading-loose': fontSize === 'lg'
             }">

            @forelse($ujian->soals as $index => $soal)
                @php
                    $poinSoal = $soal->pivot->poin_override ?? $soal->poin;
                @endphp
                <div class="soal-item pb-4 mb-4 border-b border-neutral-200 print:border-neutral-300">
                    
                    <!-- Header Nomor & Bobot Soal -->
                    <div class="flex items-baseline justify-between gap-2 mb-1.5">
                        <div class="flex items-baseline gap-1.5">
                            <span class="font-bold text-neutral-900">{{ $loop->iteration }}.</span>
                            @if($soal->isPilihanGandaKompleks())
                                <span class="text-[11px] italic font-semibold text-neutral-600">(Pilihan Ganda Kompleks)</span>
                            @elseif($soal->isBenarSalah())
                                <span class="text-[11px] italic font-semibold text-neutral-600">(Benar / Salah)</span>
                            @elseif($soal->isIsianSingkat())
                                <span class="text-[11px] italic font-semibold text-neutral-600">(Isian Singkat)</span>
                            @elseif($soal->isEssay())
                                <span class="text-[11px] italic font-semibold text-neutral-600">(Uraian / Essay)</span>
                            @endif
                        </div>
                        <div class="el-poin shrink-0" x-show="showPoin" style="{{ $showPoin ? 'display: block;' : 'display: none;' }}">
                            <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-neutral-100 text-neutral-700 border border-neutral-300 print:border-neutral-400">
                                {{ $poinSoal }} Poin
                            </span>
                        </div>
                    </div>

                    <!-- Gambar Soal Jika Ada -->
                    @if($soal->media_path)
                        <div class="my-2">
                            <img src="{{ asset('storage/' . $soal->media_path) }}"
                                 alt="Media Soal {{ $loop->iteration }}"
                                 class="max-h-48 max-w-full rounded border border-neutral-200 object-contain print:border-none">
                        </div>
                    @endif

                    <!-- Teks Pertanyaan (Mendukung KaTeX LaTeX) -->
                    <div class="font-normal text-neutral-900 math-content break-words mb-2.5">
                        {!! nl2br(e($soal->pertanyaan)) !!}
                    </div>

                    <!-- Pilihan Jawaban Sesuai Tipe Soal -->
                    
                    {{-- 1. PILIHAN GANDA BIASA --}}
                    @if($soal->isPilihanGanda())
                        <div class="space-y-1.5 ml-4">
                            @foreach($soal->opsi as $opsi)
                                <div class="flex items-start gap-2">
                                    <span class="font-bold text-neutral-800 w-4 shrink-0">{{ $opsi->label }}.</span>
                                    <div class="flex-1 math-content">
                                        @if($opsi->media_path)
                                            <div class="mb-1">
                                                <img src="{{ asset('storage/' . $opsi->media_path) }}" alt="Opsi {{ $opsi->label }}" class="max-h-32 object-contain rounded border border-neutral-200">
                                            </div>
                                        @endif
                                        <span>{!! nl2br(e($opsi->teks)) !!}</span>
                                        @if(empty($isSiswa) && $opsi->is_benar)
                                            <span class="el-kunci ml-2 font-bold text-success-700 text-xs bg-success-50 border border-success-300 px-1.5 py-0.5 rounded print:text-black print:border-black print:bg-neutral-100"
                                                  x-show="showKunci"
                                                  style="{{ $showKunci ? 'display: inline-block;' : 'display: none;' }}">
                                                [✓ KUNCI]
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    {{-- 2. PILIHAN GANDA KOMPLEKS --}}
                    @elseif($soal->isPilihanGandaKompleks())
                        <div class="space-y-1.5 ml-4">
                            @foreach($soal->opsi as $opsi)
                                <div class="flex items-start gap-2">
                                    <span class="font-mono text-neutral-600 font-bold shrink-0">[  ] {{ $opsi->label }}.</span>
                                    <div class="flex-1 math-content">
                                        @if($opsi->media_path)
                                            <div class="mb-1">
                                                <img src="{{ asset('storage/' . $opsi->media_path) }}" alt="Opsi {{ $opsi->label }}" class="max-h-32 object-contain rounded border border-neutral-200">
                                            </div>
                                        @endif
                                        <span>{!! nl2br(e($opsi->teks)) !!}</span>
                                        @if(empty($isSiswa) && $opsi->is_benar)
                                            <span class="el-kunci ml-2 font-bold text-success-700 text-xs bg-success-50 border border-success-300 px-1.5 py-0.5 rounded print:text-black print:border-black print:bg-neutral-100"
                                                  x-show="showKunci"
                                                  style="{{ $showKunci ? 'display: inline-block;' : 'display: none;' }}">
                                                [✓ KUNCI]
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    {{-- 3. BENAR / SALAH --}}
                    @elseif($soal->isBenarSalah())
                        <div class="space-y-1.5 ml-4">
                            @foreach($soal->opsi as $opsi)
                                <div class="flex items-start gap-2">
                                    <span class="font-bold text-neutral-800 shrink-0">(&nbsp;&nbsp;) {{ $opsi->teks }}</span>
                                    @if(empty($isSiswa) && $opsi->is_benar)
                                        <span class="el-kunci ml-2 font-bold text-success-700 text-xs bg-success-50 border border-success-300 px-1.5 py-0.5 rounded print:text-black print:border-black print:bg-neutral-100"
                                              x-show="showKunci"
                                              style="{{ $showKunci ? 'display: inline-block;' : 'display: none;' }}">
                                            [✓ KUNCI]
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                    {{-- 4. ISIAN SINGKAT --}}
                    @elseif($soal->isIsianSingkat())
                        <div class="mt-2 ml-4">
                            @if(!empty($isSiswa))
                                <div class="text-neutral-600 text-xs font-mono">
                                    Jawaban: ..........................................................................................................
                                </div>
                            @else
                                <div class="el-non-kunci text-neutral-600 text-xs font-mono"
                                     x-show="!showKunci"
                                     style="{{ $showKunci ? 'display: none;' : 'display: block;' }}">
                                    Jawaban: ..........................................................................................................
                                </div>
                                <div class="el-kunci p-2 bg-success-50 border border-success-300 rounded text-xs font-semibold text-neutral-900 print:bg-neutral-100 print:border-neutral-400"
                                     x-show="showKunci"
                                     style="{{ $showKunci ? 'display: block;' : 'display: none;' }}">
                                    <span class="text-success-800 font-bold print:text-black">[KUNCI JAWABAN]:</span>
                                    <span class="font-mono text-neutral-800 ml-1">{{ $soal->kunci_jawaban_singkat ?? '-' }}</span>
                                </div>
                            @endif
                        </div>

                    {{-- 5. ESSAY / URAIAN --}}
                    @elseif($soal->isEssay())
                        <div class="mt-2 ml-4">
                            @if(!empty($isSiswa))
                                <div class="border border-dashed border-neutral-300 rounded p-3 h-24 text-neutral-400 text-xs italic print:border-neutral-400">
                                    Lembar jawaban uraian...
                                </div>
                            @else
                                <div class="el-non-kunci border border-dashed border-neutral-300 rounded p-3 h-24 text-neutral-400 text-xs italic print:border-neutral-400"
                                     x-show="!showKunci"
                                     style="{{ $showKunci ? 'display: none;' : 'display: block;' }}">
                                    Lembar jawaban uraian...
                                </div>
                                <div class="el-kunci p-2.5 bg-neutral-50 border border-neutral-300 rounded text-xs text-neutral-800 print:bg-neutral-100 print:border-neutral-400"
                                     x-show="showKunci"
                                     style="{{ $showKunci ? 'display: block;' : 'display: none;' }}">
                                    <span class="font-bold text-neutral-900">[RUBRIK / KUNCI JAWABAN]:</span>
                                    <div class="mt-1 math-content">
                                        {!! nl2br(e($soal->pembahasan ?? 'Tidak ada rubrik / pembahasan khusus.')) !!}
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                </div>
            @empty
                <div class="py-12 text-center text-neutral-500 italic">
                    Belum ada butir soal yang ditambahkan pada ujian ini.
                </div>
            @endforelse

        </div>

        <!-- Footer Dokumen Lembar Soal -->
        <div class="mt-8 pt-3 border-t border-neutral-300 flex items-center justify-between text-[11px] text-neutral-500">
            <span>Naskah Soal CBT • {{ $ujian->judul }}</span>
            <span>Halaman Akhir Naskah Soal</span>
        </div>

    </div>

    <!-- Script Pembantu: Logika Vanilla JS & Render KaTeX -->
    <script>
        function setPrintLayout(val) {
            const wrapper = document.getElementById('soalWrapper');
            const btn1 = document.getElementById('btnLayout1');
            const btn2 = document.getElementById('btnLayout2');

            if (!wrapper) return;

            if (val === '2') {
                wrapper.classList.remove('print-one-column');
                wrapper.classList.add('print-two-columns');
                if (btn2) {
                    btn2.classList.add('bg-white', 'text-primary', 'shadow-xs');
                    btn2.classList.remove('text-neutral-600');
                }
                if (btn1) {
                    btn1.classList.remove('bg-white', 'text-primary', 'shadow-xs');
                    btn1.classList.add('text-neutral-600');
                }
            } else {
                wrapper.classList.remove('print-two-columns');
                wrapper.classList.add('print-one-column');
                if (btn1) {
                    btn1.classList.add('bg-white', 'text-primary', 'shadow-xs');
                    btn1.classList.remove('text-neutral-600');
                }
                if (btn2) {
                    btn2.classList.remove('bg-white', 'text-primary', 'shadow-xs');
                    btn2.classList.add('text-neutral-600');
                }
            }

            if (window.renderKatex) {
                window.renderKatex();
            }
        }

        function toggleKunci(forceVal = null) {
            const banner = document.getElementById('bannerKunci');
            const kunciEls = document.querySelectorAll('.el-kunci');
            const nonKunciEls = document.querySelectorAll('.el-non-kunci');
            const btn = document.getElementById('btnToggleKunci');
            const label = document.getElementById('labelToggleKunci');

            const isCurrentlyShown = banner && (banner.style.display !== 'none');
            const shouldShow = (forceVal !== null) ? Boolean(forceVal) : !isCurrentlyShown;

            if (banner) banner.style.display = shouldShow ? 'flex' : 'none';

            kunciEls.forEach(el => {
                el.style.display = shouldShow ? (el.tagName === 'SPAN' ? 'inline-block' : 'block') : 'none';
            });
            nonKunciEls.forEach(el => {
                el.style.display = shouldShow ? 'none' : 'block';
            });

            if (btn) {
                if (shouldShow) {
                    btn.classList.add('bg-success-50', 'text-success-800', 'border-success-300', 'ring-1', 'ring-success-400');
                    btn.classList.remove('bg-white', 'text-neutral-700', 'border-neutral-300');
                } else {
                    btn.classList.remove('bg-success-50', 'text-success-800', 'border-success-300', 'ring-1', 'ring-success-400');
                    btn.classList.add('bg-white', 'text-neutral-700', 'border-neutral-300');
                }
            }

            if (label) {
                label.textContent = shouldShow ? 'Kunci: Tampil' : 'Kunci: Sembunyi';
            }
        }

        function togglePoin(forceVal = null) {
            const poinEls = document.querySelectorAll('.el-poin');
            const btn = document.getElementById('btnTogglePoin');
            const label = document.getElementById('labelTogglePoin');

            const isCurrentlyShown = poinEls[0] && (poinEls[0].style.display !== 'none');
            const shouldShow = (forceVal !== null) ? Boolean(forceVal) : !isCurrentlyShown;

            poinEls.forEach(el => {
                el.style.display = shouldShow ? 'block' : 'none';
            });

            if (btn) {
                if (shouldShow) {
                    btn.classList.add('bg-neutral-800', 'text-white', 'border-neutral-800');
                    btn.classList.remove('bg-white', 'text-neutral-700', 'border-neutral-300');
                } else {
                    btn.classList.remove('bg-neutral-800', 'text-white', 'border-neutral-800');
                    btn.classList.add('bg-white', 'text-neutral-700', 'border-neutral-300');
                }
            }

            if (label) {
                label.textContent = shouldShow ? 'Poin: On' : 'Poin: Off';
            }
        }

        function setFontSize(size) {
            const wrapper = document.getElementById('soalWrapper');
            const btnSm = document.getElementById('btnFontSm');
            const btnMd = document.getElementById('btnFontMd');
            const btnLg = document.getElementById('btnFontLg');

            if (!wrapper) return;

            wrapper.classList.remove('text-xs', 'leading-normal', 'text-sm', 'leading-relaxed', 'text-base', 'leading-loose');
            [btnSm, btnMd, btnLg].forEach(b => {
                if (b) {
                    b.classList.remove('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    b.classList.add('text-neutral-600');
                }
            });

            if (size === 'sm') {
                wrapper.classList.add('text-xs', 'leading-normal');
                if (btnSm) {
                    btnSm.classList.add('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    btnSm.classList.remove('text-neutral-600');
                }
            } else if (size === 'lg') {
                wrapper.classList.add('text-base', 'leading-loose');
                if (btnLg) {
                    btnLg.classList.add('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    btnLg.classList.remove('text-neutral-600');
                }
            } else {
                wrapper.classList.add('text-sm', 'leading-relaxed');
                if (btnMd) {
                    btnMd.classList.add('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    btnMd.classList.remove('text-neutral-600');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (window.renderKatex) {
                window.renderKatex();
            }
        });
    </script>
    @livewireScripts
</body>
</html>
