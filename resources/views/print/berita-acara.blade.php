<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara - {{ $ujian->judul }} - {{ $schoolName ?? 'CBT' }}</title>
    @vite(['resources/css/app.css'])
    <style>
        .font-tnr, .print-paper {
            font-family: "Times New Roman", Times, "Nimbus Roman No9 L", serif !important;
        }
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11pt; background: #fff !important; color: #000 !important; padding: 0 !important; margin: 0 !important; }
            @page { size: A4 portrait; margin: 1.5cm; }
            .print-paper { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: 100% !important; }
            table, th, td { border-color: #000 !important; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-4 sm:p-8">
    <!-- Toolbar Non-Print (Sans-Serif Modern) -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl border border-neutral-300 shadow-sm">
        <div class="flex items-center gap-3">
            @if (!empty($returnUrl))
                <a href="{{ $returnUrl }}" class="p-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 transition cursor-pointer" title="Kembali">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
            @endif
            <div>
                <span class="text-sm font-bold text-neutral-900 block">Berita Acara Pelaksanaan Ujian CBT</span>
                <span class="text-xs text-neutral-500 font-semibold block">{{ $schoolName ?? 'CBT System' }} &bull; {{ $ujian->judul }}</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (! empty($ujianRuangs) && $ujianRuangs->isNotEmpty())
                <x-searchable-select
                    onchange="const u = new URL(window.location.href); if (this.value) { u.searchParams.set('ruang_id', this.value); } else { u.searchParams.delete('ruang_id'); } window.location.href = u.toString();"
                    placeholder="-- Semua Ruang --"
                    searchPlaceholder="Cari ruang..."
                    containerClass="relative w-52"
                    buttonClass="w-full px-3 py-2 rounded-lg border border-neutral-300 text-xs font-semibold bg-white text-neutral-900 flex items-center justify-between text-left cursor-pointer"
                >
                    <option value="">-- Semua Ruang --</option>
                    @foreach ($ujianRuangs as $ur)
                        <option value="{{ $ur->id }}" @selected($selectedRuang?->id === $ur->id)>{{ $ur->ruangUjian?->nama }} ({{ $ur->sesi }})</option>
                    @endforeach
                </x-searchable-select>
                <a href="{{ request()->fullUrlWithQuery(['all_rooms' => 1, 'ruang_id' => null]) }}" class="px-3 py-2 rounded-lg bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold whitespace-nowrap transition">
                    Cetak Semua Ruang ({{ $ujianRuangs->count() }})
                </a>
            @endif
            @if ($pengawasList->isNotEmpty())
                <x-searchable-select
                    onchange="const u = new URL(window.location.href); if (this.value) { u.searchParams.set('pengawas_id', this.value); } else { u.searchParams.delete('pengawas_id'); } window.location.href = u.toString();"
                    placeholder="-- Pilih Pengawas Ruang --"
                    searchPlaceholder="Cari pengawas..."
                    containerClass="relative w-56"
                    buttonClass="w-full px-3 py-2 rounded-lg border border-neutral-300 text-xs font-semibold bg-white text-neutral-900 flex items-center justify-between text-left cursor-pointer"
                >
                    <option value="">-- Pilih Pengawas Ruang --</option>
                    @foreach ($pengawasList as $p)
                        <option value="{{ $p->id }}" @selected($selectedPengawas?->id === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </x-searchable-select>
            @endif
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-primary text-white font-bold text-sm hover:bg-primary-700 cursor-pointer shadow-xs flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Dokumen (Ctrl+P)</span>
            </button>
            <button onclick="smartClose()" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 text-sm font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- Lembar Dokumen Resmi A4 (Times New Roman) -->
    <div class="print-paper font-tnr max-w-4xl mx-auto bg-white p-8 sm:p-12 border border-neutral-300 shadow-md text-neutral-900 leading-relaxed">
        <!-- KOP SURAT INSTANSI RESMI -->
        <!-- KOP SURAT INSTANSI RESMI -->
        @include('print._kop-surat', ['subtitle' => 'PANITIA PENYELENGGARA UJIAN BERBASIS KOMPUTER (CBT)'])

        <!-- JUDUL DOKUMEN RESMI -->
        <div class="text-center my-5">
            <h2 class="text-base sm:text-lg font-bold uppercase underline tracking-wide text-neutral-900">
                BERITA ACARA PELAKSANAAN UJIAN
            </h2>
            <p class="text-xs sm:text-sm font-bold uppercase tracking-wider text-neutral-800 mt-0.5">
                TAHUN PELAJARAN {{ $academicYear ?? (date('Y') . '/' . (date('Y') + 1)) }} — SEMESTER {{ strtoupper($semester ?? 'GANJIL') }}
            </p>
        </div>

        <!-- NARASI PEMBUKA FORMAL -->
        <div class="text-sm space-y-4 text-justify">
            <p>
                Pada hari ini <strong>{{ $ujian->waktu_mulai->translatedFormat('l') }}</strong>,
                tanggal <strong>{{ $ujian->waktu_mulai->translatedFormat('d') }}</strong>
                bulan <strong>{{ $ujian->waktu_mulai->translatedFormat('F') }}</strong>
                tahun <strong>{{ $ujian->waktu_mulai->translatedFormat('Y') }}</strong>,
                bertempat di <strong>{{ $schoolName ?? 'SMA Negeri 1 CBT Unggulan' }}</strong>,
                telah diselenggarakan <strong>Ujian Berbasis Komputer (Computer Based Test)</strong>
                Tahun Pelajaran <strong>{{ $academicYear ?? (date('Y') . '/' . (date('Y') + 1)) }}</strong>
                dengan rincian pelaksanaan sebagai berikut:
            </p>

            <!-- BAGIAN I: IDENTITAS & SPESIFIKASI UJIAN -->
            <div>
                <h3 class="font-bold text-sm uppercase tracking-wide mb-2">I. Identitas & Spesifikasi Pelaksanaan Ujian</h3>
                <table class="w-full text-xs sm:text-sm border border-neutral-900 border-collapse">
                    <tbody>
                        <tr class="border-b border-neutral-900">
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900 w-56">Satuan Pendidikan</td>
                            <td class="py-1.5 px-3 font-bold text-neutral-900">{{ $schoolName ?? 'SMA Negeri 1 CBT Unggulan' }}</td>
                        </tr>
                        <tr class="border-b border-neutral-900">
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Mata Pelajaran</td>
                            <td class="py-1.5 px-3 font-bold text-neutral-900">
                                {{ $ujian->mataPelajaran->nama ?? '-' }}
                                @if(!empty($ujian->mataPelajaran?->kode))
                                    ({{ $ujian->mataPelajaran->kode }})
                                @endif
                            </td>
                        </tr>
                        <tr class="border-b border-neutral-900">
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Nama Paket / Judul Ujian</td>
                            <td class="py-1.5 px-3">{{ $ujian->judul }}</td>
                        </tr>
                        <tr class="border-b border-neutral-900">
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Kelas / Rombongan Belajar</td>
                            <td class="py-1.5 px-3">{{ $ujian->kelas->pluck('nama')->join(', ') ?: '-' }}</td>
                        </tr>
                        @if (! empty($selectedRuang))
                            <tr class="border-b border-neutral-900">
                                <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Ruang / Sesi Ujian</td>
                                <td class="py-1.5 px-3 font-bold">{{ $selectedRuang->ruangUjian?->nama }} ({{ $selectedRuang->sesi }})</td>
                            </tr>
                        @endif
                        <tr class="border-b border-neutral-900">
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Guru Pengampu / Pembuat Soal</td>
                            <td class="py-1.5 px-3">{{ $ujian->guru->name ?? '-' }}</td>
                        </tr>
                        <tr class="border-b border-neutral-900">
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Waktu & Durasi Pelaksanaan</td>
                            <td class="py-1.5 px-3">
                                Pukul {{ $ujian->waktu_mulai->format('H:i') }} s.d. {{ $ujian->waktu_selesai->format('H:i') }} WIB ({{ $ujian->durasi_menit }} Menit)
                            </td>
                        </tr>
                        <tr>
                            <td class="py-1.5 px-3 font-bold bg-neutral-50 border-r border-neutral-900">Token Ujian Terakhir</td>
                            <td class="py-1.5 px-3 font-mono font-bold tracking-wider">{{ $ujian->token ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- BAGIAN II: REKAPITULASI KEHADIRAN PESERTA -->
            <div class="pt-1">
                <h3 class="font-bold text-sm uppercase tracking-wide mb-2">II. Rekapitulasi Kehadiran Peserta Ujian</h3>
                <table class="w-full border border-neutral-900 text-center text-xs sm:text-sm border-collapse">
                    <thead class="bg-neutral-100 font-bold border-b border-neutral-900">
                        <tr>
                            <th class="py-2 px-3 border-r border-neutral-900 w-1/4">Peserta Terdaftar</th>
                            <th class="py-2 px-3 border-r border-neutral-900 w-1/4">Peserta Hadir (Mengikuti)</th>
                            <th class="py-2 px-3 border-r border-neutral-900 w-1/4">Peserta Tidak Hadir</th>
                            <th class="py-2 px-3 w-1/4">Persentase Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="font-bold text-sm">
                            <td class="py-2.5 px-3 border-r border-neutral-900">{{ $totalSiswaTerdaftar }} Orang</td>
                            <td class="py-2.5 px-3 border-r border-neutral-900">{{ $jumlahHadir }} Orang</td>
                            <td class="py-2.5 px-3 border-r border-neutral-900">{{ $jumlahTidakHadir }} Orang</td>
                            <td class="py-2.5 px-3 font-mono">{{ $totalSiswaTerdaftar > 0 ? round(($jumlahHadir / $totalSiswaTerdaftar) * 100, 1) : 0 }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- BAGIAN III: CATATAN KHUSUS & INTEGRITAS ANTI-CHEAT -->
            <div class="pt-1">
                <h3 class="font-bold text-sm uppercase tracking-wide mb-2">III. Catatan Kejadian & Integritas Pelaksanaan (Anti-Cheat)</h3>

                @if ($pelanggaranAttempts->count() > 0)
                    <p class="text-xs mb-2">
                        Berdasarkan log pengawasan sistem CBT, tercatat <strong>{{ $pelanggaranAttempts->count() }} peserta</strong> terdeteksi melakukan pelanggaran tata tertib selama ujian berlangsung:
                    </p>
                    <table class="w-full border border-neutral-900 text-xs border-collapse mb-3">
                        <thead class="bg-neutral-100 font-bold border-b border-neutral-900 text-center">
                            <tr>
                                <th class="py-1.5 px-2 border-r border-neutral-900 w-10">No</th>
                                <th class="py-1.5 px-2.5 border-r border-neutral-900 w-32">No. Peserta / NISN</th>
                                <th class="py-1.5 px-3 border-r border-neutral-900 text-left">Nama Lengkap Peserta</th>
                                <th class="py-1.5 px-2.5 border-r border-neutral-900 w-24">Kelas</th>
                                <th class="py-1.5 px-2.5 border-r border-neutral-900 w-28">Frekuensi</th>
                                <th class="py-1.5 px-2.5 w-28">Status Akhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pelanggaranAttempts->values() as $idx => $att)
                                <tr class="border-b border-neutral-900">
                                    <td class="py-1.5 px-2 border-r border-neutral-900 text-center font-bold">{{ $idx + 1 }}</td>
                                    <td class="py-1.5 px-2.5 border-r border-neutral-900 font-mono text-center">
                                        {{ $att->user->nomor_peserta ?: ($att->user->nomor_induk ?? '-') }}
                                    </td>
                                    <td class="py-1.5 px-3 border-r border-neutral-900 font-bold">{{ $att->user->name }}</td>
                                    <td class="py-1.5 px-2.5 border-r border-neutral-900 text-center">{{ $att->user->kelas->nama ?? '-' }}</td>
                                    <td class="py-1.5 px-2.5 border-r border-neutral-900 text-center font-bold">{{ $att->violation_count }}x Pelanggaran</td>
                                    <td class="py-1.5 px-2.5 text-center font-bold uppercase">{{ $att->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="p-3 border border-neutral-900 text-xs">
                        <p class="font-bold">Status Sistem Anti-Cheat: TERTIB & AMAN</p>
                        <p class="mt-0.5">Pelaksanaan ujian berlangsung tertib, aman, lancar, dan tidak ditemukan indikasi kecurangan atau pelanggaran sistem selama sesi ujian berlangsung.</p>
                    </div>
                @endif

                <!-- Ruang Catatan Manual Pengawas Lapangan -->
                <div class="mt-2.5 p-3 border border-neutral-900 text-xs space-y-2">
                    <p class="font-bold underline">Catatan Tambahan Pengawas Ruang (Kendala Teknis / Kejadian Lapangan):</p>
                    <p class="text-neutral-500 border-b border-dotted border-neutral-600 h-4"></p>
                    <p class="text-neutral-500 border-b border-dotted border-neutral-600 h-4"></p>
                </div>
            </div>

            <p class="pt-1">
                Demikian Berita Acara Pelaksanaan Ujian ini dibuat dengan sesungguhnya dan penuh tanggung jawab untuk dapat dipergunakan sebagaimana mestinya.
            </p>

            <!-- BAGIAN IV: PENGESAHAN & TANDA TANGAN 3 PIHAK -->
            <div class="pt-4">
                <div class="grid grid-cols-2 gap-8 text-center text-xs sm:text-sm">
                    <div>
                        <p>Guru Pengampu / Proktor Ujian,</p>
                        <p class="font-bold">{{ $schoolName ?? 'SMA Negeri 1 CBT Unggulan' }}</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ $ujian->guru->name ?? '....................................................' }}</p>
                        <p>NIP. {{ $ujian->guru->nomor_induk ?? '........................................' }}</p>
                    </div>
                    <div>
                        <p>{{ $ujian->waktu_mulai->translatedFormat('d F Y') }}</p>
                        <p class="font-bold">Pengawas Ruang Ujian,</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ $selectedPengawas?->name ?? '( .................................................... )' }}</p>
                        <p>NIP. {{ $selectedPengawas?->nomor_induk ?: '........................................' }}</p>
                    </div>
                </div>

                <!-- Mengetahui Kepala Sekolah -->
                <div class="mt-6 text-center text-xs sm:text-sm">
                    <p>Mengetahui,</p>
                    <p class="font-bold">Kepala {{ $schoolName ?? 'SMA Negeri 1 CBT Unggulan' }}</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">{{ $headmasterName ?? 'Dr. H. Ahmad Dahlan, M.Pd.' }}</p>
                    <p>NIP. {{ \App\Models\CbtSetting::get('headmaster_nip') ?: '........................................' }}</p>
                </div>
            </div>
        </div>
    </div>

    <script>
    function smartClose() {
        window.close();
        setTimeout(function() {
            var fallbackUrl = "{{ $returnUrl ?? url('/') }}";
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = fallbackUrl;
            }
        }, 150);
    }
    </script>
</body>
</html>
