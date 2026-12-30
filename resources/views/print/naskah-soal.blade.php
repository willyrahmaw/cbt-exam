<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Naskah Soal - {{ $ujian->judul }} - {{ $schoolName ?? 'CBT' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        /* Tipografi Resmi Naskah Ujian: Times New Roman */
        .font-tnr, .print-paper {
            font-family: "Times New Roman", Times, "Nimbus Roman No9 L", serif !important;
        }

        /* Ukuran Font Dokumen Ujian Proporsional */
        .text-size-sm {
            font-size: 10pt !important;
            line-height: 1.35 !important;
        }
        .text-size-md {
            font-size: 11pt !important;
            line-height: 1.42 !important;
        }
        .text-size-lg {
            font-size: 12pt !important;
            line-height: 1.5 !important;
        }

        /* CSS Multi-Column untuk 2 Kolom (Layar & Cetak) */
        .print-two-columns {
            column-count: 2 !important;
            -webkit-column-count: 2 !important;
            -moz-column-count: 2 !important;
            column-gap: 2.2rem !important;
            -webkit-column-gap: 2.2rem !important;
            column-rule: 1px solid #4b5563 !important;
            -webkit-column-rule: 1px solid #4b5563 !important;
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
            display: block !important;
            width: 100% !important;
            box-sizing: border-box !important;
            margin-bottom: 1.25rem;
        }

        .math-content {
            overflow-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        .katex-display {
            overflow-x: hidden;
            overflow-y: visible;
            max-width: 100%;
            padding: 0.2rem 0;
        }

        /* Kontrol Visibilitas Kunci Jawaban (Deterministik Layar & Cetak) */
        body:not(.show-kunci-on) .el-kunci,
        body:not(.show-kunci-on) #bannerKunci {
            display: none !important;
        }
        body.show-kunci-on .el-non-kunci {
            display: none !important;
        }
        body.show-kunci-on span.el-kunci {
            display: inline-block !important;
        }
        body.show-kunci-on div.el-kunci {
            display: block !important;
        }
        body.show-kunci-on #bannerKunci {
            display: flex !important;
        }
        body:not(.show-lampiran-kunci-on) #lampiranKunci {
            display: none !important;
        }
        body.show-lampiran-kunci-on #lampiranKunci {
            display: block !important;
            page-break-before: always !important;
            break-before: page !important;
        }

        /* Standarisasi Cetak Kertas Resmi A4 */
        @media print {
            .no-print {
                display: none !important;
            }
            body, .print-paper {
                background: #ffffff !important;
                color: #000000 !important;
                font-family: "Times New Roman", Times, "Nimbus Roman No9 L", serif !important;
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
                column-gap: 1.8rem !important;
                column-rule: 1px solid #000000 !important;
            }
            .print-one-column {
                column-count: 1 !important;
                -webkit-column-count: 1 !important;
            }
            .soal-item {
                break-inside: avoid !important;
                -webkit-column-break-inside: avoid !important;
                page-break-inside: avoid !important;
                display: block !important;
                width: 100% !important;
                margin-bottom: 1rem !important;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-3 sm:p-6 {{ $showKunci ? 'show-kunci-on' : '' }}"
      :class="{ 'show-kunci-on': showKunci, 'show-lampiran-kunci-on': showLampiranKunci }"
      x-data="{
          layout: '{{ $layout }}',
          showKunci: {{ $showKunci ? 'true' : 'false' }},
          showLampiranKunci: false,
          showPoin: {{ $showPoin ? 'true' : 'false' }},
          showKop: {{ $showKop ? 'true' : 'false' }},
          fontSize: '{{ $fontSize }}'
      }">

    <!-- Toolbar Non-Print Interaktif (Font Sans Modern untuk Kontrol UI) -->
    <div class="no-print sticky top-3 z-50 max-w-5xl mx-auto mb-6 bg-white/95 backdrop-blur-md p-4 rounded-2xl border border-neutral-300 shadow-lg">
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4">
            
            <!-- Info & Navigasi Kembali -->
            <div class="flex items-center gap-3 w-full lg:w-auto">
                <a href="{{ $returnUrl }}" class="p-2 rounded-xl border border-neutral-300 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900 transition-colors cursor-pointer" title="Kembali">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <div>
                    <h1 class="text-sm font-bold text-neutral-900 line-clamp-1">Naskah Soal: {{ $ujian->judul }}</h1>
                    <p class="text-xs text-neutral-500">{{ $schoolName ?? 'CBT System' }} • {{ $ujian->mataPelajaran->nama ?? 'Semua Mapel' }} • {{ $ujian->soals->count() }} Butir Soal • Format: Times New Roman</p>
                </div>
            </div>

            <!-- Kontrol Pengaturan Cetak -->
            <div class="flex flex-wrap items-center gap-2 sm:gap-3 w-full lg:w-auto justify-end">
                
                <!-- Pilihan Layout: 1 Kolom vs 2 Kolom -->
                <div class="inline-flex rounded-xl p-1 bg-neutral-100 border border-neutral-300 text-xs font-semibold">
                    <button type="button"
                            id="btnLayout1"
                            @click="layout = '1'; setPrintLayout('1')"
                            :class="layout === '1' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900'"
                            class="px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $layout === '1' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <span>1 Kolom (Kebawah)</span>
                    </button>
                    <button type="button"
                            id="btnLayout2"
                            @click="layout = '2'; setPrintLayout('2')"
                            :class="layout === '2' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900'"
                            class="px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $layout === '2' ? 'bg-white text-primary shadow-xs' : 'text-neutral-600 hover:text-neutral-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v16M15 4v16M4 4h16M4 20h16"/></svg>
                        <span>2 Kolom (Buku)</span>
                    </button>
                </div>

                <!-- Toggle Kop Naskah -->
                <button type="button"
                        id="btnToggleKop"
                        @click="showKop = !showKop"
                        :class="showKop ? 'bg-primary-50 text-primary border-primary/40 ring-1 ring-primary/30' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50'"
                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-all flex items-center gap-1 cursor-pointer shadow-xs {{ $showKop ? 'bg-primary-50 text-primary border-primary/40 ring-1 ring-primary/30' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
                    <span x-text="showKop ? 'Kop: On' : 'Kop: Off'">{{ $showKop ? 'Kop: On' : 'Kop: Off' }}</span>
                </button>

                <!-- Toggle Kunci Jawaban (Guru & Admin) -->
                <button type="button"
                        id="btnToggleKunci"
                        @click="showKunci = !showKunci; toggleKunci(showKunci)"
                        :class="showKunci ? 'bg-success-50 text-success-800 border-success-300 ring-1 ring-success-400' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50'"
                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-all flex items-center gap-1.5 cursor-pointer shadow-xs {{ $showKunci ? 'bg-success-50 text-success-800 border-success-300 ring-1 ring-success-400' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span id="labelToggleKunci" x-text="showKunci ? 'Kunci: Tampil' : 'Kunci: Sembunyi'">{{ $showKunci ? 'Kunci: Tampil' : 'Kunci: Sembunyi' }}</span>
                </button>

                <!-- Toggle Lampiran Kunci Ringkas (1 Halaman Terpisah) -->
                <button type="button"
                        id="btnToggleLampiranKunci"
                        @click="showLampiranKunci = !showLampiranKunci; document.body.classList.toggle('show-lampiran-kunci-on', showLampiranKunci);"
                        :class="showLampiranKunci ? 'bg-indigo-50 text-indigo-800 border-indigo-300 ring-1 ring-indigo-400' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50'"
                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-all flex items-center gap-1.5 cursor-pointer shadow-xs bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span x-text="showLampiranKunci ? 'Lampiran Kunci: On' : 'Lampiran Kunci: Off'">Lampiran Kunci: Off</span>
                </button>

                <!-- Toggle Bobot Poin -->
                <button type="button"
                        id="btnTogglePoin"
                        @click="showPoin = !showPoin; togglePoin(showPoin)"
                        :class="showPoin ? 'bg-neutral-800 text-white border-neutral-800' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50'"
                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-all flex items-center gap-1 cursor-pointer shadow-xs {{ $showPoin ? 'bg-neutral-800 text-white border-neutral-800' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
                    <span id="labelTogglePoin" x-text="showPoin ? 'Poin: On' : 'Poin: Off'">{{ $showPoin ? 'Poin: On' : 'Poin: Off' }}</span>
                </button>

                <!-- Ukuran Font Times New Roman -->
                <div class="inline-flex rounded-xl p-1 bg-neutral-100 border border-neutral-300 text-xs font-semibold">
                    <button type="button"
                            id="btnFontSm"
                            @click="fontSize = 'sm'; setFontSize('sm')"
                            :class="fontSize === 'sm' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600'"
                            class="px-2.5 py-1 rounded-lg cursor-pointer {{ $fontSize === 'sm' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600' }}">A- (10pt)</button>
                    <button type="button"
                            id="btnFontMd"
                            @click="fontSize = 'md'; setFontSize('md')"
                            :class="fontSize === 'md' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600'"
                            class="px-2.5 py-1 rounded-lg cursor-pointer {{ $fontSize === 'md' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600' }}">A (11pt)</button>
                    <button type="button"
                            id="btnFontLg"
                            @click="fontSize = 'lg'; setFontSize('lg')"
                            :class="fontSize === 'lg' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600'"
                            class="px-2.5 py-1 rounded-lg cursor-pointer {{ $fontSize === 'lg' ? 'bg-white text-primary shadow-xs font-bold' : 'text-neutral-600' }}">A+ (12pt)</button>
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

    <!-- Lembar Kertas A4 Naskah Soal Resmi (Font Times New Roman) -->
    <div class="print-paper font-tnr max-w-5xl mx-auto bg-white p-8 sm:p-12 border border-neutral-300 shadow-md print:shadow-none print:border-none print:p-0 transition-all text-neutral-900">
        
        <!-- KOP NASKAH SOAL RESMI -->
        <div id="kopDokumen" x-show="showKop" class="border-b-4 border-double border-neutral-900 pb-3 mb-5 {{ $showKop ? '' : 'hidden' }}">
            <!-- Baris Atribut Dokumen Resmi -->
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest border-b border-neutral-400 pb-1 mb-2.5">
                <span>KODE: {{ $ujian->mataPelajaran->kode ?? 'CBT' }}-{{ $ujian->id }}</span>
                <span class="px-2 py-0.5 border border-neutral-900">DOKUMEN SEKOLAH — SANGAT RAHASIA</span>
            </div>

            <!-- Kop Instansi Sekolah -->
            @include('print._kop-surat', ['subtitle' => 'PANITIA PENYELENGGARA UJIAN BERBASIS KOMPUTER (CBT)'])

            <!-- Judul Naskah Ujian -->
            <div class="text-center my-3">
                <h3 class="text-base sm:text-lg font-bold uppercase underline tracking-wide text-neutral-900">{{ $ujian->judul }}</h3>
                <p class="text-xs sm:text-sm text-neutral-800 font-bold uppercase mt-0.5">TAHUN AJARAN {{ $academicYear }} — SEMESTER {{ strtoupper($semester) }}</p>
            </div>

            <!-- Tabel Identitas Ujian Resmi & Kolom Identitas Peserta -->
            <div class="mt-3 border border-neutral-900 p-3 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-1.5 text-xs sm:text-sm">
                <div class="space-y-1">
                    <div class="flex">
                        <span class="w-32 font-bold text-neutral-800">Mata Pelajaran</span>
                        <span class="w-3 font-bold">:</span>
                        <span class="font-bold text-neutral-900">{{ $ujian->mataPelajaran->nama ?? '-' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-neutral-800">Kelas / Tingkat</span>
                        <span class="w-3 font-bold">:</span>
                        <span class="text-neutral-900">{{ $ujian->kelas->pluck('nama')->implode(', ') ?: 'Semua Kelas' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-neutral-800">Guru Pengampu</span>
                        <span class="w-3 font-bold">:</span>
                        <span class="text-neutral-900">{{ $ujian->guru->name ?? '-' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-neutral-800">Hari / Tanggal</span>
                        <span class="w-3 font-bold">:</span>
                        <span class="text-neutral-900">{{ $ujian->waktu_mulai ? $ujian->waktu_mulai->translatedFormat('l, d F Y') : '-' }}</span>
                    </div>
                </div>
                <div class="space-y-1">
                    <div class="flex">
                        <span class="w-32 font-bold text-neutral-800">Alokasi Waktu</span>
                        <span class="w-3 font-bold">:</span>
                        <span class="font-bold text-neutral-900">{{ $ujian->durasi_menit }} Menit ({{ $ujian->soals->count() }} Butir Soal)</span>
                    </div>
                    <div class="flex items-end">
                        <span class="w-32 font-bold text-neutral-800 shrink-0">Nama Peserta</span>
                        <span class="w-3 font-bold shrink-0">:</span>
                        <span class="flex-1 border-b border-dotted border-neutral-800 h-4"></span>
                    </div>
                    <div class="flex items-end">
                        <span class="w-32 font-bold text-neutral-800 shrink-0">Nomor Peserta</span>
                        <span class="w-3 font-bold shrink-0">:</span>
                        <span class="flex-1 border-b border-dotted border-neutral-800 h-4"></span>
                    </div>
                    <div class="flex items-end">
                        <span class="w-32 font-bold text-neutral-800 shrink-0">Kelas / Ruang</span>
                        <span class="w-3 font-bold shrink-0">:</span>
                        <span class="flex-1 border-b border-dotted border-neutral-800 h-4"></span>
                    </div>
                </div>
            </div>

            <!-- PETUNJUK PENGERJAAN & ATURAN CARA MENJAWAB SOAL RESMI -->
            <div class="mt-4 border border-neutral-900 text-xs leading-relaxed text-neutral-900">
                <div class="bg-neutral-100 border-b border-neutral-900 px-3 py-1 font-bold text-center tracking-wider uppercase text-[11px] sm:text-xs">
                    PETUNJUK PENGERJAAN & ATURAN CARA MENJAWAB
                </div>
                
                <div class="p-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Kolom A: Petunjuk Umum -->
                    <div>
                        <div class="font-bold underline mb-1">A. PETUNJUK UMUM:</div>
                        <ol class="list-decimal list-outside ml-4 space-y-1 text-neutral-800">
                            <li>Periksa dan bacalah naskah soal dengan teliti sebelum Anda menjawabnya.</li>
                            <li>Tuliskan nomor peserta dan identitas lengkap Anda pada lembar jawaban.</li>
                            <li>Laporkan kepada pengawas apabila terdapat tulisan yang tidak jelas atau halaman yang rusak.</li>
                            <li>Dahulukan menjawab butir-butir soal yang Anda anggap mudah.</li>
                            <li>Periksalah kembali seluruh pekerjaan Anda sebelum diserahkan kepada pengawas ujian.</li>
                        </ol>
                    </div>

                    <!-- Kolom B: Aturan Cara Menjawab Per Tipe Soal -->
                    <div>
                        <div class="font-bold underline mb-1">B. TATA CARA MENJAWAB SOAL:</div>
                        <ul class="list-disc list-outside ml-4 space-y-1 text-neutral-800">
                            <li><strong>Pilihan Ganda (PG):</strong> Berilah tanda silang <strong>(X)</strong> pada salah satu huruf opsi (A, B, C, D, atau E) yang merupakan jawaban paling tepat.</li>
                            <li><strong>Pilihan Ganda Kompleks:</strong> Berilah tanda centang <strong>(&#10003;)</strong> pada kotak di depan setiap pernyataan yang benar (jawaban benar lebih dari satu).</li>
                            <li><strong>Benar / Salah:</strong> Berilah tanda centang <strong>(&#10003;)</strong> pada opsi Benar atau Salah sesuai kesesuaian pernyataan.</li>
                            <li><strong>Penjodohan:</strong> Pasangkan setiap pernyataan di <strong>Kolom Kiri</strong> (angka) dengan jawaban tepat di <strong>Kolom Kanan</strong> (huruf).</li>
                            <li><strong>Isian Singkat:</strong> Tuliskan jawaban singkat, tepat, dan jelas pada baris titik-titik yang telah disediakan.</li>
                            <li><strong>Uraian / Essay:</strong> Tuliskan langkah pengerjaan, rumus, perhitungan matematis, serta penjelasan secara runtut dan sistematis.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Banner Master Kunci Guru (Muncul Jika showKunci Aktif) -->
        <div id="bannerKunci"
             x-show="showKunci"
             :style="showKunci ? 'display: flex;' : 'display: none;'"
             class="mb-4 p-2.5 bg-warning-50 border-2 border-warning-400 rounded-lg text-xs font-bold text-warning-900 items-center justify-between print:border-black print:text-black print:bg-neutral-100 {{ $showKunci ? 'flex' : 'hidden' }}">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-warning-600 print:text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>NASKAH MASTER SOAL & KUNCI JAWABAN (DOKUMEN GURU / PENGUJI)</span>
            </div>
            <span class="text-[11px] font-normal uppercase tracking-wider">Rahasia Dokumen</span>
        </div>

        <!-- KONTEN DAFTAR BUTIR SOAL RESMI -->
        <div id="soalWrapper"
             class="content-soal-wrapper {{ $layout === '2' ? 'print-two-columns' : 'print-one-column' }} font-tnr {{ $fontSize === 'sm' ? 'text-size-sm' : ($fontSize === 'lg' ? 'text-size-lg' : 'text-size-md') }}"
             :class="{
                 'print-two-columns': layout === '2',
                 'print-one-column': layout === '1',
                 'text-size-sm': fontSize === 'sm',
                 'text-size-md': fontSize === 'md',
                 'text-size-lg': fontSize === 'lg'
             }">

            @php $lastPrintedWacanaId = null; @endphp
            @forelse($ujian->soals as $index => $soal)
                @php
                    $poinSoal = $soal->pivot->poin_override ?? $soal->poin;
                @endphp
                @if($soal->wacana && $soal->wacana->id !== $lastPrintedWacanaId)
                    @php $lastPrintedWacanaId = $soal->wacana->id; @endphp
                    <div class="soal-item p-3.5 mb-3 border-2 border-neutral-800 bg-neutral-50 print:bg-white">
                        <div class="text-xs font-bold uppercase tracking-wider text-neutral-800 border-b border-neutral-400 pb-1 mb-2">
                            WACANA TERPADU: {{ $soal->wacana->judul }}
                        </div>
                        @if($soal->wacana->media_path)
                            <div class="my-2 flex justify-center">
                                <img src="{{ asset('storage/' . $soal->wacana->media_path) }}" alt="Gambar Wacana" class="max-h-52 max-w-full object-contain">
                            </div>
                        @endif
                        <div class="text-xs sm:text-sm math-content text-justify leading-relaxed">
                            {!! nl2br(e($soal->wacana->konten)) !!}
                        </div>
                    </div>
                @endif
                <div class="soal-item pb-3 mb-4 border-b border-neutral-300 print:border-neutral-400">
                    
                    <!-- Header Nomor & Bobot Soal -->
                    <div class="flex items-baseline justify-between gap-2 mb-1.5">
                        <div class="flex items-baseline gap-1.5">
                            <span class="font-bold text-neutral-900 text-base">{{ $loop->iteration }}.</span>
                            @if($soal->isPilihanGandaKompleks())
                                <span class="text-xs italic font-semibold text-neutral-700">(Pilihan Ganda Kompleks)</span>
                            @elseif($soal->isBenarSalah())
                                <span class="text-xs italic font-semibold text-neutral-700">(Benar / Salah)</span>
                            @elseif($soal->isPenjodohan())
                                <span class="text-xs italic font-semibold text-neutral-700">(Penjodohan)</span>
                            @elseif($soal->isIsianSingkat())
                                <span class="text-xs italic font-semibold text-neutral-700">(Isian Singkat)</span>
                            @elseif($soal->isEssay())
                                <span class="text-xs italic font-semibold text-neutral-700">(Uraian / Essay)</span>
                            @elseif($soal->tipe !== 'pilihan_ganda')
                                <span class="text-xs italic font-semibold text-neutral-700">({{ \App\Models\Soal::typeLabel($soal->tipe) }})</span>
                            @endif
                        </div>
                        <div class="el-poin shrink-0 {{ $showPoin ? '' : 'hidden' }}" x-show="showPoin" :style="showPoin ? 'display: block;' : 'display: none;'">
                            <span class="text-xs font-bold px-1.5 py-0.5 rounded bg-neutral-100 text-neutral-800 border border-neutral-300 print:border-neutral-800">
                                [Skor: {{ $poinSoal }}]
                            </span>
                        </div>
                    </div>

                    <!-- Gambar Soal: Tanpa Border dan Di-Center Sesuai Permintaan -->
                    @if($soal->media_path)
                        <div class="my-3 flex justify-center text-center">
                            <img src="{{ asset('storage/' . $soal->media_path) }}"
                                 alt="Gambar Soal {{ $loop->iteration }}"
                                 class="max-h-60 max-w-full object-contain mx-auto border-none">
                        </div>
                    @endif

                    <!-- Teks Pertanyaan (Mendukung KaTeX LaTeX & Times New Roman) -->
                    <div class="font-normal text-neutral-900 math-content break-words mb-2.5 text-justify">
                        {!! nl2br(e($soal->pertanyaan)) !!}
                    </div>

                    <!-- Pilihan Jawaban Sesuai Tipe Soal -->
                    
                    {{-- 1. PILIHAN GANDA BIASA --}}
                    @if($soal->isPilihanGanda())
                        <div class="space-y-1.5 ml-4">
                            @foreach($soal->opsi as $opsi)
                                <div class="flex items-start gap-2">
                                    <span class="font-bold text-neutral-900 w-4 shrink-0">{{ $opsi->label }}.</span>
                                    <div class="flex-1 math-content">
                                        @if($opsi->media_path)
                                            @if(\App\Support\MediaHelper::isAudio($opsi->media_path))
                                                <div class="my-1 inline-block text-xs font-semibold text-neutral-700 border border-neutral-400 rounded px-2 py-0.5">
                                                    [Lampiran Audio Opsi {{ $opsi->label }}]
                                                </div>
                                            @else
                                                <!-- Gambar Opsi: Tanpa Border dan Di-Center -->
                                                <div class="my-2 flex justify-center text-center">
                                                    <img src="{{ asset('storage/' . $opsi->media_path) }}"
                                                         alt="Opsi {{ $opsi->label }}"
                                                         class="max-h-36 max-w-full object-contain mx-auto border-none">
                                                </div>
                                            @endif
                                        @endif
                                        <span>{!! nl2br(e($opsi->teks)) !!}</span>
                                        @if($opsi->is_benar)
                                            <span class="el-kunci ml-2 font-bold text-success-700 text-xs bg-success-50 border border-success-300 px-1.5 py-0.5 rounded print:text-black print:border-black print:bg-neutral-100 {{ $showKunci ? 'inline-block' : 'hidden' }}"
                                                  x-show="showKunci"
                                                  :style="showKunci ? 'display: inline-block;' : 'display: none;'">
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
                                    <span class="font-bold text-neutral-900 shrink-0">[ &nbsp; ] {{ $opsi->label }}.</span>
                                    <div class="flex-1 math-content">
                                        @if($opsi->media_path)
                                            @if(\App\Support\MediaHelper::isAudio($opsi->media_path))
                                                <div class="my-1 inline-block text-xs font-semibold text-neutral-700 border border-neutral-400 rounded px-2 py-0.5">
                                                    [Lampiran Audio Opsi {{ $opsi->label }}]
                                                </div>
                                            @else
                                                <!-- Gambar Opsi: Tanpa Border dan Di-Center -->
                                                <div class="my-2 flex justify-center text-center">
                                                    <img src="{{ asset('storage/' . $opsi->media_path) }}"
                                                         alt="Opsi {{ $opsi->label }}"
                                                         class="max-h-36 max-w-full object-contain mx-auto border-none">
                                                </div>
                                            @endif
                                        @endif
                                        <span>{!! nl2br(e($opsi->teks)) !!}</span>
                                        @if($opsi->is_benar)
                                            <span class="el-kunci ml-2 font-bold text-success-700 text-xs bg-success-50 border border-success-300 px-1.5 py-0.5 rounded print:text-black print:border-black print:bg-neutral-100 {{ $showKunci ? 'inline-block' : 'hidden' }}"
                                                  x-show="showKunci"
                                                  :style="showKunci ? 'display: inline-block;' : 'display: none;'">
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
                                    <span class="font-bold text-neutral-900 shrink-0">(&nbsp;&nbsp;&nbsp;&nbsp;) {{ $opsi->teks }}</span>
                                    @if($opsi->is_benar)
                                        <span class="el-kunci ml-2 font-bold text-success-700 text-xs bg-success-50 border border-success-300 px-1.5 py-0.5 rounded print:text-black print:border-black print:bg-neutral-100 {{ $showKunci ? 'inline-block' : 'hidden' }}"
                                              x-show="showKunci"
                                              :style="showKunci ? 'display: inline-block;' : 'display: none;'">
                                            [✓ KUNCI]
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                    {{-- 3B. PENJODOHAN --}}
                    @elseif($soal->isPenjodohan())
                        @php
                            $matchLefts = $soal->opsi->where('is_benar', true)->values();
                            $matchRights = $soal->opsi
                                ->filter(fn ($o) => trim((string) $o->pair_teks) !== '')
                                ->sortBy(fn ($o) => md5($ujian->id.'_'.$soal->id.'_'.$o->id))
                                ->values();
                            $rightCodes = [];
                            foreach ($matchRights as $rIdx => $rOp) {
                                $rightCodes[$rOp->id] = chr(65 + $rIdx);
                            }
                        @endphp
                        <div class="mt-2 ml-4 space-y-2">
                            <table class="w-full text-xs border border-neutral-400 print:border-black border-collapse">
                                <thead>
                                    <tr class="bg-neutral-100 print:bg-neutral-200 font-bold text-neutral-900">
                                        <th class="border border-neutral-400 print:border-black px-2.5 py-1.5 text-left w-1/2">Kolom Kiri (Premis)</th>
                                        <th class="border border-neutral-400 print:border-black px-2.5 py-1.5 text-left w-1/2">Kolom Kanan (Pilihan Pasangan)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $maxRows = max($matchLefts->count(), $matchRights->count()); @endphp
                                    @for($r = 0; $r < $maxRows; $r++)
                                        @php
                                            $leftRow = $matchLefts->get($r);
                                            $rightRow = $matchRights->get($r);
                                        @endphp
                                        <tr>
                                            <td class="border border-neutral-400 print:border-black px-2.5 py-1.5 align-top math-content">
                                                @if($leftRow)
                                                    <span class="font-bold mr-1">{{ $r + 1 }}.</span>
                                                    <span>{!! nl2br(e($leftRow->teks)) !!}</span>
                                                    <span class="text-neutral-500 ml-1">(.......)</span>
                                                @endif
                                            </td>
                                            <td class="border border-neutral-400 print:border-black px-2.5 py-1.5 align-top math-content">
                                                @if($rightRow)
                                                    <span class="font-bold mr-1">{{ $rightCodes[$rightRow->id] ?? chr(65 + $r) }}.</span>
                                                    <span>{!! nl2br(e($rightRow->pair_teks)) !!}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>

                            <div class="el-kunci p-2 bg-success-50 border border-success-300 rounded text-xs font-semibold text-neutral-900 print:bg-neutral-100 print:border-neutral-400 {{ $showKunci ? 'block' : 'hidden' }}"
                                 x-show="showKunci"
                                 :style="showKunci ? 'display: block;' : 'display: none;'">
                                <span class="text-success-800 font-bold print:text-black">[KUNCI PENJODOHAN]:</span>
                                <span class="ml-1">
                                    {{ $matchLefts->map(fn ($l, $i) => ($i + 1) . ' → ' . ($rightCodes[$l->id] ?? '?') . ' (' . $l->pair_teks . ')')->implode(' | ') }}
                                </span>
                            </div>
                        </div>

                    {{-- 4. ISIAN SINGKAT --}}
                    @elseif($soal->isIsianSingkat())
                        <div class="mt-2 ml-4">
                            <div class="el-non-kunci text-neutral-700 text-xs {{ $showKunci ? 'hidden' : 'flex' }} items-end gap-2"
                                 x-show="!showKunci"
                                 :style="showKunci ? 'display: none;' : 'display: flex;'">
                                <span class="font-bold shrink-0">Jawaban:</span>
                                <span class="flex-1 border-b border-dotted border-neutral-800 h-4"></span>
                            </div>
                            <div class="el-kunci p-2 bg-success-50 border border-success-300 rounded text-xs font-semibold text-neutral-900 print:bg-neutral-100 print:border-neutral-400 {{ $showKunci ? 'block' : 'hidden' }}"
                                 x-show="showKunci"
                                 :style="showKunci ? 'display: block;' : 'display: none;'">
                                <span class="text-success-800 font-bold print:text-black">[KUNCI JAWABAN]:</span>
                                <span class="font-mono text-neutral-800 ml-1">{{ $soal->kunci_jawaban_singkat ?? '-' }}</span>
                            </div>
                        </div>

                    {{-- 4B. MATRIK BENAR / SALAH --}}
                    @elseif($soal->isMatrikBenarSalah())
                        <div class="mt-2 ml-4">
                            <table class="w-full text-xs border border-neutral-400 print:border-black border-collapse">
                                <thead>
                                    <tr class="bg-neutral-100 print:bg-neutral-200 font-bold">
                                        <th class="border border-neutral-400 print:border-black px-2 py-1 text-left">Pernyataan</th>
                                        <th class="border border-neutral-400 print:border-black px-2 py-1 text-center w-16">Benar</th>
                                        <th class="border border-neutral-400 print:border-black px-2 py-1 text-center w-16">Salah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($soal->opsi as $op)
                                        <tr>
                                            <td class="border border-neutral-400 print:border-black px-2 py-1 math-content">{{ $loop->iteration }}. {!! nl2br(e($op->teks)) !!}</td>
                                            <td class="border border-neutral-400 print:border-black px-2 py-1 text-center font-bold">
                                                @if($op->is_benar)
                                                    <span class="el-kunci {{ $showKunci ? 'inline-block' : 'hidden' }}" x-show="showKunci" :style="showKunci ? 'display: inline-block;' : 'display: none;'">✓</span>
                                                @endif
                                            </td>
                                            <td class="border border-neutral-400 print:border-black px-2 py-1 text-center font-bold">
                                                @if(!$op->is_benar)
                                                    <span class="el-kunci {{ $showKunci ? 'inline-block' : 'hidden' }}" x-show="showKunci" :style="showKunci ? 'display: inline-block;' : 'display: none;'">✓</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    {{-- 4C. PG KATEGORI & KLASIFIKASI --}}
                    @elseif($soal->isPgKategori() || $soal->isKlasifikasi())
                        @php $cats = array_values((array) ($soal->param_config['categories'] ?? [])); @endphp
                        <div class="mt-2 ml-4 space-y-1.5 text-xs">
                            <div class="font-semibold text-neutral-700">Kategori: {{ implode(' / ', $cats) }}</div>
                            @foreach($soal->opsi as $op)
                                <div class="flex items-start justify-between gap-2 border-b border-dotted border-neutral-300 pb-1">
                                    <span class="math-content">{{ $loop->iteration }}. {!! nl2br(e($op->teks)) !!}</span>
                                    <span class="el-kunci font-bold text-success-700 print:text-black shrink-0 {{ $showKunci ? 'inline-block' : 'hidden' }}" x-show="showKunci" :style="showKunci ? 'display: inline-block;' : 'display: none;'">
                                        [{{ $op->pair_teks }}]
                                    </span>
                                </div>
                            @endforeach
                        </div>

                    {{-- 4D. MENGURUTKAN --}}
                    @elseif($soal->isMengurutkan())
                        @php
                            $shuffledItems = $soal->opsi->sortBy(fn ($o) => md5($ujian->id.'_order_'.$soal->id.'_'.$o->id))->values();
                        @endphp
                        <div class="mt-2 ml-4 space-y-1 text-xs">
                            @foreach($shuffledItems as $op)
                                <div class="flex items-start gap-2">
                                    <span class="font-bold">(....)</span>
                                    <span class="math-content">{!! nl2br(e($op->teks)) !!}</span>
                                </div>
                            @endforeach
                            <div class="el-kunci mt-1.5 p-2 bg-success-50 border border-success-300 rounded font-semibold print:bg-neutral-100 print:border-neutral-400 {{ $showKunci ? 'block' : 'hidden' }}" x-show="showKunci" :style="showKunci ? 'display: block;' : 'display: none;'">
                                <span class="font-bold">[KUNCI URUTAN]:</span>
                                {{ $soal->opsi->sortBy('urutan')->pluck('teks')->implode(' → ') }}
                            </div>
                        </div>

                    {{-- 4E. MENJODOHKAN BANYAK PASANGAN --}}
                    @elseif($soal->isPenjodohanBanyak())
                        @php
                            $mLefts = $soal->opsi->where('is_benar', true)->values();
                            $mRights = $soal->opsi->where('is_benar', false)->values();
                        @endphp
                        <div class="mt-2 ml-4 space-y-1.5 text-xs">
                            @foreach($mLefts as $op)
                                <div class="flex items-start gap-2">
                                    <span class="font-bold">{{ $op->label }}.</span>
                                    <span class="math-content">{{ $op->teks }}</span>
                                    <span class="el-kunci font-bold text-success-700 {{ $showKunci ? 'inline-block' : 'hidden' }}" x-show="showKunci" :style="showKunci ? 'display: inline-block;' : 'display: none;'">
                                        [→ {{ implode(', ', (array) json_decode((string) $op->pair_teks, true)) }}]
                                    </span>
                                </div>
                            @endforeach
                            <div class="pt-1 text-neutral-700">
                                <strong>Pilihan:</strong> {{ $mRights->map(fn ($r) => $r->label.'. '.$r->teks)->implode(' | ') }}
                            </div>
                        </div>

                    {{-- 4F. ISIAN ANGKA TOLERANSI --}}
                    @elseif($soal->isIsianAngka())
                        @php $tol = $soal->param_config['tolerance'] ?? 0.01; @endphp
                        <div class="mt-2 ml-4">
                            <div class="el-non-kunci text-neutral-700 text-xs {{ $showKunci ? 'hidden' : 'flex' }} items-end gap-2"
                                 x-show="!showKunci"
                                 :style="showKunci ? 'display: none;' : 'display: flex;'">
                                <span class="font-bold shrink-0">Jawaban (Angka):</span>
                                <span class="flex-1 border-b border-dotted border-neutral-800 h-4"></span>
                            </div>
                            <div class="el-kunci p-2 bg-success-50 border border-success-300 rounded text-xs font-semibold text-neutral-900 print:bg-neutral-100 print:border-neutral-400 {{ $showKunci ? 'block' : 'hidden' }}"
                                 x-show="showKunci"
                                 :style="showKunci ? 'display: block;' : 'display: none;'">
                                <span class="text-success-800 font-bold print:text-black">[KUNCI ANGKA]:</span>
                                <span class="font-mono text-neutral-800 ml-1">{{ $soal->kunci_jawaban_singkat ?? '-' }} (± {{ $tol }})</span>
                            </div>
                        </div>

                    {{-- 5. ESSAY / URAIAN --}}
                    @elseif($soal->isEssay())
                        <div class="mt-2 ml-4">
                            <div class="el-non-kunci border border-neutral-300 print:border-neutral-600 rounded p-3 h-28 text-neutral-400 text-xs italic {{ $showKunci ? 'hidden' : 'block' }}"
                                 x-show="!showKunci"
                                 :style="showKunci ? 'display: none;' : 'display: block;'">
                                Lembar jawaban uraian / langkah pengerjaan...
                            </div>
                            <div class="el-kunci p-2.5 bg-neutral-50 border border-neutral-300 rounded text-xs text-neutral-800 print:bg-neutral-100 print:border-neutral-400 {{ $showKunci ? 'block' : 'hidden' }}"
                                 x-show="showKunci"
                                 :style="showKunci ? 'display: block;' : 'display: none;'">
                                <span class="font-bold text-neutral-900">[RUBRIK / KUNCI JAWABAN]:</span>
                                <div class="mt-1 math-content">
                                    {!! nl2br(e($soal->pembahasan ?? 'Tidak ada rubrik / pembahasan khusus.')) !!}
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            @empty
                <div class="py-12 text-center text-neutral-500 italic">
                    Belum ada butir soal yang ditambahkan pada ujian ini.
                </div>
            @endforelse

        </div>

        <!-- Footer Dokumen Lembar Soal Resmi -->
        <div class="mt-8 pt-3 border-t-2 border-neutral-800 flex items-center justify-between text-xs text-neutral-600 font-medium">
            <span>Naskah Soal Asesmen CBT • {{ $ujian->judul }}</span>
            <span class="font-bold tracking-wider">*** SELAMAT MENGERJAKAN — UTAMAKAN KEJUJURAN ***</span>
            <span>Halaman Terakhir</span>
        </div>

        <!-- Lampiran Kunci Jawaban Ringkas (1 Halaman Terpisah untuk MGMP / Koreksi) -->
        <div id="lampiranKunci" class="mt-10 pt-6 border-t-2 border-dashed border-neutral-400 print:mt-0 print:pt-0 print:border-t-0">
            <div class="text-center border-b-2 border-neutral-900 pb-2 mb-4">
                <p class="text-[10px] font-bold uppercase tracking-widest text-neutral-600">LAMPIRAN ARSIP GURU / MGMP — BUKAN UNTUK PESERTA</p>
                <h2 class="text-base font-bold uppercase text-neutral-900 mt-0.5">Kunci Jawaban Ringkas</h2>
                <p class="text-xs text-neutral-700">{{ $ujian->judul }} • {{ $ujian->mataPelajaran->nama ?? '-' }} • {{ $ujian->soals->count() }} Butir Soal</p>
            </div>

            @php
                $totalPoinLampiran = 0.0;
                $lampiranItems = [];
                foreach ($ujian->soals as $idx => $s) {
                    $poinVal = (float) ($s->pivot->poin_override ?? $s->poin ?? 1);
                    $totalPoinLampiran += $poinVal;

                    if ($s->isPilihanGanda() || $s->isPilihanGandaKompleks()) {
                        $kunciRingkas = $s->opsi->where('is_benar', true)->pluck('label')->implode(', ') ?: '-';
                    } elseif ($s->isBenarSalah()) {
                        $kunciRingkas = $s->opsi->where('is_benar', true)->pluck('teks')->implode(' / ') ?: '-';
                    } elseif ($s->isMatrikBenarSalah()) {
                        $kunciRingkas = $s->opsi->values()->map(fn ($o, $i) => ($i + 1).':'.($o->is_benar ? 'B' : 'S'))->implode(' ');
                    } elseif ($s->isIsianSingkat()) {
                        $kunciRingkas = trim((string) ($s->kunci_jawaban_singkat ?? '-'));
                    } elseif ($s->isIsianAngka()) {
                        $tol = $s->param_config['tolerance'] ?? 0.01;
                        $kunciRingkas = trim((string) ($s->kunci_jawaban_singkat ?? '-')).' (±'.$tol.')';
                    } elseif ($s->isMengurutkan()) {
                        $kunciRingkas = $s->opsi->sortBy('urutan')->pluck('label')->implode('→') ?: 'Urutan';
                    } elseif ($s->isPgKategori() || $s->isKlasifikasi()) {
                        $kunciRingkas = $s->opsi->values()->map(fn ($o, $i) => ($i + 1).':'.$o->pair_teks)->implode('; ');
                    } elseif ($s->isPenjodohan() || $s->isPenjodohanBanyak()) {
                        $kunciRingkas = 'Lihat naskah';
                    } elseif ($s->isEssay()) {
                        $kunciRingkas = 'Rubrik / Uraian';
                    } else {
                        $kunciRingkas = '-';
                    }

                    $lampiranItems[] = [
                        'no' => $idx + 1,
                        'tipe' => strtoupper(str_replace('_', ' ', (string) $s->tipe)),
                        'kunci' => $kunciRingkas,
                        'poin' => rtrim(rtrim(number_format($poinVal, 2, '.', ''), '0'), '.'),
                    ];
                }
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-0 text-[10pt]">
                @foreach (array_chunk($lampiranItems, max(1, (int) ceil(count($lampiranItems) / 3))) as $chunk)
                    <table class="w-full border-collapse border border-neutral-800 mb-3 self-start">
                        <thead>
                            <tr class="bg-neutral-100 font-bold text-[9pt]">
                                <th class="border border-neutral-800 px-1.5 py-1 w-8 text-center">No</th>
                                <th class="border border-neutral-800 px-2 py-1 text-left">Kunci</th>
                                <th class="border border-neutral-800 px-1.5 py-1 w-12 text-center">Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chunk as $item)
                                <tr>
                                    <td class="border border-neutral-800 px-1.5 py-0.5 text-center font-bold">{{ $item['no'] }}</td>
                                    <td class="border border-neutral-800 px-2 py-0.5 break-words" title="{{ $item['tipe'] }}">{{ $item['kunci'] }}</td>
                                    <td class="border border-neutral-800 px-1.5 py-0.5 text-center font-mono">{{ $item['poin'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            </div>

            <div class="mt-2 pt-2 border-t border-neutral-400 flex items-center justify-between text-xs font-bold">
                <span>Jumlah Soal: {{ count($lampiranItems) }} butir</span>
                <span>Total Bobot Poin: {{ rtrim(rtrim(number_format($totalPoinLampiran, 2, '.', ''), '0'), '.') }}</span>
            </div>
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
            const btn = document.getElementById('btnToggleKunci');
            const label = document.getElementById('labelToggleKunci');

            const isCurrentlyShown = document.body.classList.contains('show-kunci-on');
            const shouldShow = (forceVal !== null) ? Boolean(forceVal) : !isCurrentlyShown;

            document.body.classList.toggle('show-kunci-on', shouldShow);

            const banner = document.getElementById('bannerKunci');
            if (banner) {
                banner.classList.remove('hidden');
            }
            document.querySelectorAll('.el-kunci').forEach(el => {
                el.classList.remove('hidden');
                el.style.removeProperty('display');
            });
            document.querySelectorAll('.el-non-kunci').forEach(el => {
                el.classList.remove('hidden');
                el.style.removeProperty('display');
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

            wrapper.classList.remove('text-size-sm', 'text-size-md', 'text-size-lg');
            [btnSm, btnMd, btnLg].forEach(b => {
                if (b) {
                    b.classList.remove('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    b.classList.add('text-neutral-600');
                }
            });

            if (size === 'sm') {
                wrapper.classList.add('text-size-sm');
                if (btnSm) {
                    btnSm.classList.add('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    btnSm.classList.remove('text-neutral-600');
                }
            } else if (size === 'lg') {
                wrapper.classList.add('text-size-lg');
                if (btnLg) {
                    btnLg.classList.add('bg-white', 'text-primary', 'shadow-xs', 'font-bold');
                    btnLg.classList.remove('text-neutral-600');
                }
            } else {
                wrapper.classList.add('text-size-md');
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
