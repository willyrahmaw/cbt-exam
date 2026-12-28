<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SK Penetapan Pemenang — {{ $event?->judul ?? $schoolName }}</title>
    @vite(['resources/css/app.css'])
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 16mm;
            }
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
                padding: 0 !important;
            }
            .sheet {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 text-black p-4 sm:p-6">
    <!-- Toolbar Pengaturan Cetak -->
    <div class="no-print max-w-4xl mx-auto mb-5 bg-white border border-neutral-300 rounded-xl p-4 font-sans space-y-3 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-sm font-bold text-neutral-900">Surat Keputusan (SK) Penetapan Pemenang / Calon Terpilih</h1>
                <p class="text-xs text-neutral-500">Pilih event, sesuaikan nomor SK dan periode, lalu klik Cetak / PDF (A4).</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('evoting.panitia.hasil', $event ? ['event' => $event->id] : []) }}" class="px-3 py-2 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">
                    Kembali
                </a>
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                    Cetak / PDF (A4)
                </button>
            </div>
        </div>

        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 pt-2 border-t border-neutral-200 text-xs">
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Event Pemilihan</label>
                <select name="event" class="w-full px-2 py-1.5 rounded border border-neutral-300 bg-white">
                    @foreach ($events as $ev)
                        <option value="{{ $ev->id }}" @selected($event?->id === $ev->id)>{{ $ev->judul }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Nomor SK</label>
                <input type="text" name="nomor_sk" value="{{ $nomorSk }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300 font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Periode</label>
                <input type="text" name="periode" value="{{ $periode }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Tanggal Ditetapkan</label>
                <div class="flex gap-1">
                    <input type="text" name="tanggal_sk" value="{{ $tanggalSk }}" class="w-full px-2.5 py-1.5 rounded border border-neutral-300">
                    <button type="submit" class="px-2.5 py-1.5 rounded bg-neutral-900 text-white font-semibold cursor-pointer">OK</button>
                </div>
            </div>
        </form>
        @if (! empty($isTie))
            <div class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-xs">
                <strong>Peringatan Suara Seri (Imbang):</strong> Terdapat {{ $tiedWinners->count() }} paslon dengan suara terbanyak yang sama. Penetapan pemenang belum dapat disahkan sebelum dilakukan putaran kedua (<em>run-off</em>) atau keputusan resmi panitia/sekolah.
            </div>
        @endif
    </div>

    <!-- Lembar A4 Resmi -->
    <div class="sheet max-w-[210mm] mx-auto bg-white border border-neutral-300 shadow-sm p-8 sm:p-10 text-[10pt] leading-snug space-y-4">
        <!-- Kop Surat Otomatis -->
        <div class="flex items-center justify-between gap-4 pb-2.5 border-b-4 border-double border-black">
            <div class="w-16 h-16 flex items-center justify-center shrink-0">
                @if ($dinasLogo)
                    <img src="{{ asset('storage/' . $dinasLogo) }}" alt="Logo Dinas" class="w-16 h-16 object-contain">
                @endif
            </div>
            <div class="text-center flex-1 leading-tight">
                @if ($schoolHeaderPemerintah)
                    <div class="text-[10pt] font-bold uppercase">{{ $schoolHeaderPemerintah }}</div>
                @endif
                @if ($schoolHeaderDinas)
                    <div class="text-[10pt] font-bold uppercase">{{ $schoolHeaderDinas }}</div>
                @endif
                <div class="text-[13pt] font-black uppercase">{{ $schoolName }}</div>
                @if ($schoolAksaraJawa)
                    <div class="text-[10.5pt]">{{ $schoolAksaraJawa }}</div>
                @endif
                @if ($schoolAddress)
                    <div class="text-[8.5pt]">{{ $schoolAddress }}</div>
                @endif
                @php
                    $kontak = array_filter([
                        $schoolPhone ? 'Telp: '.$schoolPhone : null,
                        $schoolFax ? 'Faks: '.$schoolFax : null,
                        $schoolEmail ? 'Email: '.$schoolEmail : null,
                        $schoolWebsite ? 'Laman: '.$schoolWebsite : null,
                    ]);
                @endphp
                @if ($kontak !== [])
                    <div class="text-[8pt]">{{ implode(' • ', $kontak) }}</div>
                @endif
            </div>
            <div class="w-16 h-16 flex items-center justify-center shrink-0">
                @if ($schoolLogo)
                    <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo Sekolah" class="w-16 h-16 object-contain">
                @endif
            </div>
        </div>

        <!-- Judul SK -->
        <div class="text-center space-y-0.5 pt-1">
            <div class="text-[11pt] font-bold uppercase">KEPUTUSAN KEPALA {{ $schoolName }}</div>
            <div class="text-[10pt]">Nomor: {{ $nomorSk }}</div>
            <div class="text-[10pt] font-bold uppercase pt-2">TENTANG</div>
            <div class="text-[10.5pt] font-bold uppercase">
                PENETAPAN PASANGAN CALON TERPILIH
                <br>{{ $event?->judul ?? 'PEMILIHAN OSIS (PEMILOS)' }} PERIODE {{ $periode }}
            </div>
        </div>

        <div class="text-center text-[10pt] font-bold uppercase pt-1">KEPALA {{ $schoolName }},</div>

        <table class="w-full text-[9.5pt] align-top">
            <tr>
                <td class="w-28 align-top font-semibold py-1">Menimbang</td>
                <td class="w-4 align-top py-1">:</td>
                <td class="text-justify py-1">
                    a. bahwa dalam rangka menjamin kesinambungan kepengurusan organisasi kesiswaan di {{ $schoolName }}, telah dilaksanakan pemungutan suara secara demokratis melalui sistem E-Voting (Pemilos);<br>
                    b. bahwa berdasarkan hasil rekapitulasi suara sah, perlu ditetapkan pasangan calon terpilih melalui Keputusan Kepala Sekolah.
                </td>
            </tr>
            <tr>
                <td class="align-top font-semibold py-1">Mengingat</td>
                <td class="align-top py-1">:</td>
                <td class="text-justify py-1">
                    1. Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional;<br>
                    2. Peraturan Menteri Pendidikan Nasional Nomor 39 Tahun 2008 tentang Pembinaan Kesiswaan;<br>
                    3. Program Kerja Kesiswaan {{ $schoolName }} Tahun Pelajaran {{ $periode }}.
                </td>
            </tr>
            <tr>
                <td class="align-top font-semibold py-1">Memperhatikan</td>
                <td class="align-top py-1">:</td>
                <td class="text-justify py-1">
                    Berita Acara Pemungutan &amp; Penghitungan Suara serta Berita Acara Serah Terima (BAST) Hasil {{ $event?->judul ?? 'Pemilos' }}.
                </td>
            </tr>
        </table>

        <div class="text-center text-[10pt] font-bold uppercase pt-1">MEMUTUSKAN:</div>

        <table class="w-full text-[9.5pt] align-top">
            <tr>
                <td class="w-28 align-top font-semibold py-1">Menetapkan</td>
                <td class="w-4 align-top py-1">:</td>
                <td class="py-1"></td>
            </tr>
            <tr>
                <td class="align-top font-semibold py-1">KESATU</td>
                <td class="align-top py-1">:</td>
                <td class="text-justify py-1">
                    @if (! empty($isTie))
                        <strong>Penetapan pemenang ditangguhkan sementara</strong> karena terdapat perolehan suara terbanyak yang sama (<strong>SERI / IMBANG</strong>) pada {{ $event?->judul ?? 'Pemilos' }} Periode {{ $periode }}:
                        <div class="mt-2 ml-2 space-y-0.5">
                            @foreach ($tiedWinners as $tw)
                                <div>&bull; <strong>Paslon No. {{ $tw['no_urut'] }}:</strong> {{ $tw['display_name'] }} &mdash; {{ $tw['votes'] }} suara ({{ number_format($tw['percent'], 2, ',', '.') }}%)</div>
                            @endforeach
                        </div>
                        <div class="mt-1.5">Penetapan resmi dilakukan setelah pelaksanaan pemungutan suara putaran kedua (<em>run-off</em>) atau keputusan rapat pleno panitia/sekolah.</div>
                    @elseif ($winner)
                        Menetapkan <strong>Pasangan Calon Nomor Urut {{ $winner['no_urut'] }}</strong> sebagai <strong>Pasangan Calon Terpilih</strong> pada {{ $event?->judul ?? 'Pemilos' }} Periode {{ $periode }} dengan perolehan suara sah sebanyak <strong>{{ $winner['votes'] }} suara ({{ number_format($winner['percent'], 2, ',', '.') }}%)</strong> dari total {{ $totalVotes }} suara masuk:
                        <div class="mt-2 ml-2 space-y-0.5">
                            <div>&bull; <strong>Ketua Terpilih:</strong> {{ $winner['nama_ketua'] }} @if ($winner['kelas_ketua']) ({{ $winner['kelas_ketua'] }}) @endif</div>
                            @if ($winner['nama_wakil'])
                                <div>&bull; <strong>Wakil Ketua Terpilih:</strong> {{ $winner['nama_wakil'] }} @if ($winner['kelas_wakil']) ({{ $winner['kelas_wakil'] }}) @endif</div>
                            @endif
                        </div>
                    @else
                        Belum terdapat perolehan suara yang masuk pada pemilihan ini sehingga pasangan calon terpilih belum dapat ditetapkan.
                    @endif
                </td>
            </tr>
            <tr>
                <td class="align-top font-semibold py-1">KEDUA</td>
                <td class="align-top py-1">:</td>
                <td class="text-justify py-1">
                    Pasangan calon terpilih bertugas menyusun kelengkapan struktur kepengurusan dan melaksanakan program kerja periode {{ $periode }} di bawah bimbingan Pembina OSIS / Waka Kesiswaan sesuai ketentuan sekolah.
                </td>
            </tr>
            <tr>
                <td class="align-top font-semibold py-1">KETIGA</td>
                <td class="align-top py-1">:</td>
                <td class="text-justify py-1">
                    Keputusan ini mulai berlaku sejak tanggal ditetapkan, dengan ketentuan apabila di kemudian hari terdapat kekeliruan akan diperbaiki sebagaimana mestinya.
                </td>
            </tr>
        </table>

        <!-- Tanda Tangan Kepala Sekolah -->
        <div class="flex justify-end pt-6">
            <div class="w-64 text-[10pt] leading-snug">
                <div>Ditetapkan di: {{ $tempatTtd ?: $schoolName }}</div>
                <div>Pada tanggal: {{ $tanggalSk }}</div>
                <div class="mt-2">Kepala Sekolah,</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ $headmasterName }}</div>
                <div>NIP {{ $headmasterNip }}</div>
            </div>
        </div>

        <div class="pt-4 text-[8.5pt]">
            <div class="font-bold underline">Tembusan:</div>
            <ol class="list-decimal list-inside space-y-0.5 mt-0.5">
                <li>Wakil Kepala Sekolah Bidang Kesiswaan</li>
                <li>Pembina OSIS {{ $schoolName }}</li>
                <li>Arsip</li>
            </ol>
        </div>
    </div>
</body>
</html>
