<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir - {{ $ujian->judul }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11pt; background: #fff !important; color: #000 !important; }
            @page { size: A4 portrait; margin: 1.5cm; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-4 sm:p-8">
    <!-- Toolbar Non-Print -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between gap-4 bg-white p-4 rounded-xl border border-neutral-300 shadow-sm">
        <div class="flex items-center gap-3">
            <span class="text-sm font-bold text-neutral-800">Daftar Hadir Peserta Ujian CBT</span>
            <!-- Filter Kelas -->
            @if ($ujian->kelas->count() > 1)
                <select onchange="window.location.href = '?kelas_id=' + this.value" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold">
                    <option value="">Semua Kelas Target</option>
                    @foreach ($ujian->kelas as $k)
                        <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>Kelas {{ $k->nama }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-primary text-white font-bold text-sm hover:bg-primary-700 cursor-pointer shadow-xs flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Daftar Hadir (Ctrl+P)</span>
            </button>
            <button onclick="window.close()" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 text-sm font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- Lembar Dokumen Resmi A4 -->
    <div class="max-w-4xl mx-auto bg-white p-8 sm:p-12 border border-neutral-200 shadow-md print:shadow-none print:border-none print:p-0">
        <!-- KOP DOKUMEN -->
        <div class="border-b-4 border-double border-neutral-900 pb-3 text-center">
            <h2 class="text-lg font-black uppercase tracking-wider">DAFTAR HADIR PESERTA UJIAN</h2>
            <h3 class="text-sm font-bold uppercase tracking-wide mt-0.5">COMPUTER BASED TEST (CBT) SISTEM</h3>
        </div>

        <!-- Rincian Ujian -->
        <div class="mt-4 grid grid-cols-2 gap-4 text-xs">
            <div>
                <p><strong>Mata Pelajaran:</strong> {{ $ujian->mataPelajaran->nama ?? '-' }}</p>
                <p><strong>Ujian:</strong> {{ $ujian->judul }}</p>
                <p><strong>Guru Pengampu:</strong> {{ $ujian->guru->name ?? '-' }}</p>
            </div>
            <div class="text-right">
                <p><strong>Tanggal:</strong> {{ $ujian->waktu_mulai->translatedFormat('d F Y') }}</p>
                <p><strong>Waktu:</strong> {{ $ujian->waktu_mulai->format('H:i') }} - {{ $ujian->waktu_selesai->format('H:i') }} WIB</p>
                <p><strong>Kelas:</strong> {{ $selectedKelasId ? ($ujian->kelas->firstWhere('id', $selectedKelasId)->nama ?? '-') : $ujian->kelas->pluck('nama')->join(', ') }}</p>
            </div>
        </div>

        <!-- Tabel Daftar Hadir dengan Kolom Tanda Tangan Zig-Zag -->
        <table class="w-full mt-4 border border-neutral-400 text-xs border-collapse">
            <thead class="bg-neutral-100 font-bold border-b border-neutral-400 text-center">
                <tr>
                    <th class="py-2 px-2 border-r border-neutral-400 w-8">No</th>
                    <th class="py-2 px-3 border-r border-neutral-400 w-28">NISN / No Induk</th>
                    <th class="py-2 px-3 border-r border-neutral-400 text-left">Nama Lengkap Peserta</th>
                    <th class="py-2 px-3 border-r border-neutral-400 w-20">Kelas</th>
                    <th class="py-2 px-3 border-r border-neutral-400 w-24">Status CBT</th>
                    <th class="py-2 px-3 w-40 text-left">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $index => $student)
                    @php
                        $att = $student->attempts->first();
                        $statusText = $att ? ucfirst($att->status) : 'Belum Mulai';
                    @endphp
                    <tr class="border-b border-neutral-300">
                        <td class="py-2.5 px-2 border-r border-neutral-300 text-center font-bold">{{ $index + 1 }}</td>
                        <td class="py-2.5 px-3 border-r border-neutral-300 font-mono text-center">{{ $student->nomor_induk ?? '-' }}</td>
                        <td class="py-2.5 px-3 border-r border-neutral-300 font-semibold">{{ $student->name }}</td>
                        <td class="py-2.5 px-3 border-r border-neutral-300 text-center">{{ $student->kelas->nama ?? '-' }}</td>
                        <td class="py-2.5 px-3 border-r border-neutral-300 text-center">
                            @if ($att && $att->status === 'selesai')
                                <span class="font-bold text-emerald-700">Hadir</span>
                            @elseif ($att && $att->status === 'berlangsung')
                                <span class="font-bold text-sky-700">Mengerjakan</span>
                            @elseif ($att && $att->status === 'dilanggar')
                                <span class="font-bold text-rose-700">Dilanggar</span>
                            @else
                                <span class="text-neutral-400">-</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3">
                            @if ($index % 2 === 0)
                                <div class="text-left font-mono text-[10px] text-neutral-400">{{ $index + 1 }}. ......................</div>
                            @else
                                <div class="text-right font-mono text-[10px] text-neutral-400">{{ $index + 1 }}. ......................</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-neutral-400 italic">Tidak ada siswa pada target kelas yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Tanda Tangan Pengawas -->
        <div class="mt-8 grid grid-cols-2 gap-8 text-center text-xs">
            <div>
                <p class="font-bold">Proktor Ujian</p>
                <div class="h-16"></div>
                <p class="font-bold underline text-sm">{{ $ujian->guru->name ?? '....................................' }}</p>
                <p class="text-neutral-600 font-mono">NIP. {{ $ujian->guru->nomor_induk ?? '........................' }}</p>
            </div>
            <div>
                <p class="font-bold">Pengawas Ruang</p>
                <div class="h-16"></div>
                <p class="font-bold underline text-sm">....................................................</p>
                <p class="text-neutral-600 font-mono">NIP. ....................................</p>
            </div>
        </div>
    </div>
</body>
</html>
