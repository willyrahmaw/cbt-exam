<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara - {{ $ujian->judul }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12pt; background: #fff !important; color: #000 !important; }
            @page { size: A4 portrait; margin: 1.5cm; }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-4 sm:p-8">
    <!-- Toolbar Non-Print -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between gap-4 bg-white p-4 rounded-xl border border-neutral-300 shadow-sm">
        <div class="flex items-center gap-2">
            <span class="text-sm font-bold text-neutral-800">Dokumen Berita Acara Pelaksanaan Ujian CBT</span>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-primary text-white font-bold text-sm hover:bg-primary-700 cursor-pointer shadow-xs flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Dokumen (Ctrl+P)</span>
            </button>
            <button onclick="window.close()" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 text-sm font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- Lembar Dokumen Resmi A4 -->
    <div class="max-w-4xl mx-auto bg-white p-8 sm:p-12 border border-neutral-200 shadow-md print:shadow-none print:border-none print:p-0">
        <!-- KOP DOKUMEN -->
        <div class="border-b-4 border-double border-neutral-900 pb-4 text-center">
            <h2 class="text-lg sm:text-xl font-black uppercase tracking-wider">BERITA ACARA PELAKSANAAN UJIAN</h2>
            <h3 class="text-base sm:text-lg font-bold uppercase tracking-wide mt-0.5">COMPUTER BASED TEST (CBT) SISTEM</h3>
            <p class="text-xs text-neutral-600 mt-1">Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}</p>
        </div>

        <div class="mt-6 text-sm leading-relaxed space-y-4">
            <p>Pada hari ini <strong>{{ $ujian->waktu_mulai->translatedFormat('l') }}</strong>, tanggal <strong>{{ $ujian->waktu_mulai->translatedFormat('d F Y') }}</strong>, telah diselenggarakan Ujian Berbasis Komputer (CBT) dengan rincian kegiatan sebagai berikut:</p>

            <!-- Tabel Identitas Ujian -->
            <table class="w-full text-sm border-collapse">
                <tbody>
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 font-bold w-48">Mata Pelajaran</td>
                        <td class="py-1.5 w-4">:</td>
                        <td class="py-1.5 font-semibold text-neutral-900">{{ $ujian->mataPelajaran->nama ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 font-bold">Judul / Paket Ujian</td>
                        <td class="py-1.5">:</td>
                        <td class="py-1.5">{{ $ujian->judul }}</td>
                    </tr>
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 font-bold">Guru Pengampu / Pembuat</td>
                        <td class="py-1.5">:</td>
                        <td class="py-1.5">{{ $ujian->guru->name ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 font-bold">Target Kelas / Rombel</td>
                        <td class="py-1.5">:</td>
                        <td class="py-1.5">{{ $ujian->kelas->pluck('nama')->join(', ') ?: '-' }}</td>
                    </tr>
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 font-bold">Alokasi Waktu / Sesi</td>
                        <td class="py-1.5">:</td>
                        <td class="py-1.5">{{ $ujian->waktu_mulai->format('H:i') }} - {{ $ujian->waktu_selesai->format('H:i') }} WIB ({{ $ujian->durasi_menit }} Menit)</td>
                    </tr>
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 font-bold">Token Resmi Terakhir</td>
                        <td class="py-1.5">:</td>
                        <td class="py-1.5 font-mono font-bold">{{ $ujian->token ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Rekapitulasi Kehadiran Peserta -->
            <div class="pt-2">
                <h4 class="font-bold text-sm uppercase tracking-wide mb-2">I. Rekapitulasi Peserta Ujian</h4>
                <table class="w-full border border-neutral-400 text-center text-xs">
                    <thead class="bg-neutral-100 font-bold border-b border-neutral-400">
                        <tr>
                            <th class="py-2 px-3 border-r border-neutral-400">Jumlah Siswa Terdaftar</th>
                            <th class="py-2 px-3 border-r border-neutral-400">Jumlah Siswa Hadir</th>
                            <th class="py-2 px-3 border-r border-neutral-400">Jumlah Siswa Tidak Hadir</th>
                            <th class="py-2 px-3">Tingkat Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="font-semibold text-sm">
                            <td class="py-2.5 border-r border-neutral-400">{{ $totalSiswaTerdaftar }} Orang</td>
                            <td class="py-2.5 border-r border-neutral-400 text-emerald-700 font-bold">{{ $jumlahHadir }} Orang</td>
                            <td class="py-2.5 border-r border-neutral-400 text-rose-700 font-bold">{{ $jumlahTidakHadir }} Orang</td>
                            <td class="py-2.5 font-mono font-bold">{{ $totalSiswaTerdaftar > 0 ? round(($jumlahHadir / $totalSiswaTerdaftar) * 100, 1) : 0 }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Catatan Kejadian / Pelanggaran Khusus Anti-Cheat -->
            <div class="pt-2">
                <h4 class="font-bold text-sm uppercase tracking-wide mb-2">II. Catatan Khusus & Integritas Anti-Cheat</h4>
                <div class="p-3 border border-neutral-300 rounded-lg text-xs space-y-1.5">
                    @if ($pelanggaranAttempts->count() > 0)
                        <p class="font-semibold text-rose-700">Tercatat {{ $pelanggaranAttempts->count() }} siswa mengalami pelanggaran tata tertib anti-cheat browser:</p>
                        <ul class="list-disc list-inside space-y-1 text-neutral-700 pl-2">
                            @foreach ($pelanggaranAttempts as $att)
                                <li><strong>{{ $att->user->name }}</strong> ({{ $att->user->kelas->nama ?? '-' }}) — {{ $att->violation_count }}x pelanggaran (Status: {{ strtoupper($att->status) }})</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-neutral-600 italic">Pelaksanaan ujian berlangsung tertib, aman, lancar, dan tidak terdeteksi anomali pelanggaran anti-cheat selama sesi berlangsung.</p>
                    @endif
                </div>
            </div>

            <p class="pt-2">Demikian Berita Acara ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.</p>

            <!-- Tanda Tangan Pengawas -->
            <div class="pt-8 grid grid-cols-2 gap-8 text-center text-xs">
                <div>
                    <p class="text-neutral-500">Mengetahui,</p>
                    <p class="font-bold">Guru Pengampu / Proktor</p>
                    <div class="h-20"></div>
                    <p class="font-bold underline text-sm">{{ $ujian->guru->name ?? '....................................' }}</p>
                    <p class="text-neutral-600 font-mono">NIP. {{ $ujian->guru->nomor_induk ?? '........................' }}</p>
                </div>
                <div>
                    <p class="text-neutral-500">Tempat Pelaksanaan,</p>
                    <p class="font-bold">Pengawas Ruang Ujian</p>
                    <div class="h-20"></div>
                    <p class="font-bold underline text-sm">....................................................</p>
                    <p class="text-neutral-600 font-mono">NIP. ....................................</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
