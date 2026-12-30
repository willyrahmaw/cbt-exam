<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir - {{ $ujian->judul }} - {{ $schoolName ?? 'CBT' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        .font-tnr, .print-paper {
            font-family: "Times New Roman", Times, "Nimbus Roman No9 L", serif !important;
        }
        @media print {
            .no-print { display: none !important; }
            body { font-size: 10.5pt; background: #fff !important; color: #000 !important; padding: 0 !important; margin: 0 !important; }
            @page { size: A4 portrait; margin: 1.5cm; }
            .print-paper { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: 100% !important; }
            table, th, td { border-color: #000 !important; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-4 sm:p-8">
    <!-- Toolbar Non-Print (Sans-Serif Modern) -->
    <div class="no-print max-w-5xl mx-auto mb-6 flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl border border-neutral-300 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            @if (!empty($returnUrl))
                <a href="{{ $returnUrl }}" class="p-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 transition cursor-pointer" title="Kembali">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
            @endif
            <div>
                <span class="text-sm font-bold text-neutral-900 block">Daftar Hadir Peserta Ujian CBT</span>
                <span class="text-xs text-neutral-500 font-semibold block">{{ $schoolName ?? 'CBT System' }} &bull; {{ $ujian->judul }}</span>
            </div>

            <!-- Filter Kelas -->
            @if ($ujian->kelas->count() > 1)
                <x-searchable-select
                    onchange="window.location.href = '?kelas_id=' + this.value"
                    placeholder="Semua Kelas Sasaran"
                    searchPlaceholder="Cari kelas..."
                    containerClass="relative w-60"
                    buttonClass="w-full px-3 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold bg-white text-neutral-900 flex items-center justify-between text-left shadow-xs transition cursor-pointer"
                >
                    <option value="">Semua Kelas Sasaran ({{ $ujian->kelas->count() }} Kelas)</option>
                    @foreach ($ujian->kelas as $k)
                        <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>Kelas {{ $k->nama }}</option>
                    @endforeach
                </x-searchable-select>
            @endif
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
                <span>Cetak Daftar Hadir (Ctrl+P)</span>
            </button>
            <button onclick="smartClose()" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 text-sm font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- Lembar Dokumen Resmi A4 (Times New Roman) -->
    <div class="print-paper font-tnr max-w-5xl mx-auto bg-white p-8 sm:p-12 border border-neutral-300 shadow-md text-neutral-900 leading-relaxed">
        <!-- KOP SURAT INSTANSI RESMI -->
        @include('print._kop-surat', ['subtitle' => 'PANITIA PENYELENGGARA UJIAN BERBASIS KOMPUTER (CBT)'])

        <!-- JUDUL DOKUMEN RESMI -->
        <div class="text-center my-4">
            <h2 class="text-base sm:text-lg font-bold uppercase underline tracking-wide text-neutral-900">
                DAFTAR HADIR PESERTA UJIAN
            </h2>
            <p class="text-xs sm:text-sm font-bold uppercase tracking-wider text-neutral-800 mt-0.5">
                TAHUN PELAJARAN {{ $academicYear ?? (date('Y') . '/' . (date('Y') + 1)) }} — SEMESTER {{ strtoupper($semester ?? 'GANJIL') }}
            </p>
        </div>

        <!-- TABEL IDENTITAS UJIAN 2 KOLOM -->
        <div class="mb-4 pb-3 border-b border-neutral-900 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-1 text-xs sm:text-sm">
            <div class="space-y-1">
                <div class="flex">
                    <span class="w-36 font-bold">Satuan Pendidikan</span>
                    <span class="w-3 font-bold">:</span>
                    <span class="font-bold">{{ $schoolName ?? 'SMA Negeri 1 CBT Unggulan' }}</span>
                </div>
                <div class="flex">
                    <span class="w-36 font-bold">Mata Pelajaran</span>
                    <span class="w-3 font-bold">:</span>
                    <span class="font-bold">{{ $ujian->mataPelajaran->nama ?? '-' }}</span>
                </div>
                <div class="flex">
                    <span class="w-36 font-bold">Paket / Judul Ujian</span>
                    <span class="w-3 font-bold">:</span>
                    <span>{{ $ujian->judul }}</span>
                </div>
                <div class="flex">
                    <span class="w-36 font-bold">Kelas / Rombel</span>
                    <span class="w-3 font-bold">:</span>
                    <span class="font-bold">
                        @if ($selectedKelasId)
                            {{ $ujian->kelas->firstWhere('id', $selectedKelasId)?->nama ?? '-' }}
                        @else
                            {{ $ujian->kelas->pluck('nama')->join(', ') ?: '-' }}
                        @endif
                    </span>
                </div>
                @if (! empty($selectedRuang))
                    <div class="flex">
                        <span class="w-36 font-bold">Ruang / Sesi</span>
                        <span class="w-3 font-bold">:</span>
                        <span class="font-bold">{{ $selectedRuang->ruangUjian?->nama }} ({{ $selectedRuang->sesi }})</span>
                    </div>
                @endif
            </div>
            <div class="space-y-1">
                <div class="flex">
                    <span class="w-36 font-bold">Hari / Tanggal</span>
                    <span class="w-3 font-bold">:</span>
                    <span>{{ $ujian->waktu_mulai->translatedFormat('l, d F Y') }}</span>
                </div>
                <div class="flex">
                    <span class="w-36 font-bold">Waktu / Sesi</span>
                    <span class="w-3 font-bold">:</span>
                    <span>{{ $ujian->waktu_mulai->format('H:i') }} s.d. {{ $ujian->waktu_selesai->format('H:i') }} WIB ({{ $ujian->durasi_menit }} Menit)</span>
                </div>
                <div class="flex">
                    <span class="w-36 font-bold">Guru Pengampu</span>
                    <span class="w-3 font-bold">:</span>
                    <span>{{ $ujian->guru->name ?? '-' }}</span>
                </div>
                <div class="flex">
                    <span class="w-36 font-bold">Jumlah Peserta</span>
                    <span class="w-3 font-bold">:</span>
                    <span class="font-bold">{{ $students->count() }} Siswa</span>
                </div>
            </div>
        </div>

        @php
            $countHadir = 0;
        @endphp

        <!-- TABEL PRESENSI RESMI DENGAN TANDA TANGAN ZIG-ZAG -->
        <table class="w-full border border-neutral-900 text-xs border-collapse">
            <thead class="bg-neutral-100 font-bold border-b border-neutral-900 text-center uppercase">
                <tr>
                    <th class="py-2 px-1.5 border-r border-neutral-900 w-9">No</th>
                    <th class="py-2 px-2.5 border-r border-neutral-900 w-28">No. Peserta</th>
                    <th class="py-2 px-2.5 border-r border-neutral-900 w-28">NISN / No. Induk</th>
                    <th class="py-2 px-3 border-r border-neutral-900 text-left">Nama Lengkap Peserta</th>
                    <th class="py-2 px-2 border-r border-neutral-900 w-20">Kelas</th>
                    <th class="py-2 px-2 border-r border-neutral-900 w-28">Waktu & Status</th>
                    <th class="py-2 px-3 w-48 text-center">Tanda Tangan Peserta</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $index => $student)
                    @php
                        $att = $student->attempts->first();
                        if ($att && in_array($att->status, ['berlangsung', 'selesai', 'waktu_habis', 'dilanggar'])) {
                            $countHadir++;
                        }
                        $jamMasuk = $att && $att->started_at ? $att->started_at->format('H:i') : null;
                    @endphp
                    <tr class="border-b border-neutral-900">
                        <td class="py-2.5 px-1.5 border-r border-neutral-900 text-center font-bold">{{ $index + 1 }}</td>
                        <td class="py-2.5 px-2.5 border-r border-neutral-900 font-mono font-bold text-center">
                            {{ $student->nomor_peserta ?? '-' }}
                        </td>
                        <td class="py-2.5 px-2.5 border-r border-neutral-900 font-mono text-center">
                            {{ $student->nomor_induk ?? '-' }}
                        </td>
                        <td class="py-2.5 px-3 border-r border-neutral-900 font-bold">
                            {{ $student->name }}
                        </td>
                        <td class="py-2.5 px-2 border-r border-neutral-900 text-center">
                            {{ $student->kelas->nama ?? '-' }}
                        </td>
                        <td class="py-2.5 px-2 border-r border-neutral-900 text-center">
                            @if ($att && $att->status === 'selesai')
                                <span class="font-bold">Hadir{{ $jamMasuk ? " ($jamMasuk)" : '' }}</span>
                            @elseif ($att && $att->status === 'berlangsung')
                                <span class="font-bold">Mengerjakan{{ $jamMasuk ? " ($jamMasuk)" : '' }}</span>
                            @elseif ($att && $att->status === 'waktu_habis')
                                <span class="font-bold">Selesai{{ $jamMasuk ? " ($jamMasuk)" : '' }}</span>
                            @elseif ($att && $att->status === 'dilanggar')
                                <span class="font-bold underline">Dilanggar</span>
                            @else
                                <span class="text-neutral-500">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            @if ($index % 2 === 0)
                                <div class="text-left text-[11px] font-bold">{{ $index + 1 }}. ...........................</div>
                            @else
                                <div class="text-right text-[11px] font-bold">{{ $index + 1 }}. ...........................</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-neutral-500 italic">Tidak ada data peserta pada kelas sasaran yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- REKAPITULASI SINGKAT DI BAWAH TABEL -->
        @php
            $totalTerdaftar = $students->count();
            $totalAbsen = max(0, $totalTerdaftar - $countHadir);
        @endphp
        <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border border-neutral-900 p-3 text-xs">
            <div class="font-bold uppercase tracking-wide">Rekapitulasi Kehadiran:</div>
            <div class="flex flex-wrap items-center gap-6">
                <span>Jumlah Terdaftar: <strong>{{ $totalTerdaftar }} Orang</strong></span>
                <span>Jumlah Hadir: <strong>{{ $countHadir }} Orang</strong></span>
                <span>Jumlah Tidak Hadir: <strong>{{ $totalAbsen }} Orang</strong></span>
            </div>
        </div>

        <!-- PENGESAHAN & TANDA TANGAN -->
        <div class="mt-8">
            <div class="grid grid-cols-2 gap-8 text-center text-xs sm:text-sm">
                <div>
                    <p>Proktor / Guru Pengampu,</p>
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
    @livewireScripts
</body>
</html>
