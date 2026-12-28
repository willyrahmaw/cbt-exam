<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Pemilih — {{ $event->judul }}</title>
    @vite(['resources/css/app.css'])
    <style>
        html, body {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
        .voter-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        @media (max-width: 640px) {
            .voter-grid {
                grid-template-columns: 1fr;
            }
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 9mm;
            }
            .no-print {
                display: none !important;
            }
            html, body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .sheet-wrap {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .voter-grid {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 4mm !important;
            }
            .voter-card {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
                box-shadow: none !important;
                border-color: #525252 !important;
                min-height: 60mm;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 p-4 sm:p-6 antialiased font-sans">
    <!-- Toolbar Cetak -->
    <div class="no-print max-w-4xl mx-auto mb-5 bg-white border border-neutral-300 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <div>
            <h1 class="text-sm font-black text-neutral-900">Cetak Kartu Pemilih E-Voting OSIS (Pemilos)</h1>
            <p class="text-xs text-neutral-500 mt-0.5">
                {{ $event->judul }}
                @if ($kelas) &bull; Kelas <strong>{{ $kelas->nama }}</strong> @endif
                @if (! empty($onlyPending)) &bull; <strong class="text-amber-700">Hanya Belum Memilih</strong> @endif
                &bull; <strong>{{ $dpts->count() }}</strong> Kartu (8 kartu / lembar A4, siap potong)
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (! empty($onlyPending))
                <a
                    href="{{ route('evoting.panitia.kartu', ['event' => $event->id, 'kelas_id' => $kelasId ?: null]) }}"
                    class="px-3 py-2 rounded-xl border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 transition"
                >
                    Tampilkan Semua
                </a>
            @else
                <a
                    href="{{ route('evoting.panitia.kartu', ['event' => $event->id, 'kelas_id' => $kelasId ?: null, 'only_pending' => 1]) }}"
                    class="px-3 py-2 rounded-xl border border-amber-300 bg-amber-50 text-xs font-bold text-amber-800 hover:bg-amber-100 transition"
                >
                    Hanya Belum Memilih
                </a>
            @endif
            <a
                href="{{ route('evoting.panitia.dpt', ['event' => $event->id]) }}"
                class="px-3.5 py-2 rounded-xl border border-neutral-300 text-xs font-bold text-neutral-700 hover:bg-neutral-50 transition"
            >
                &larr; Kembali ke DPT
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer shadow-xs transition"
            >
                Cetak Kartu (A4)
            </button>
        </div>
    </div>

    <!-- Grid Kartu Pemilih (2 Kolom A4) -->
    <div class="sheet-wrap max-w-4xl mx-auto">
        <div class="voter-grid">
            @forelse ($dpts as $idx => $dpt)
                @php
                    $nisDisplay = $dpt->user?->nis ?: ($dpt->user?->nomor_induk ?: '-');
                    $kelasDisplay = $dpt->user?->kelas?->nama ?? strtoupper((string) $dpt->user?->role);
                @endphp
                <article class="voter-card bg-white border border-dashed border-neutral-400 rounded-xl overflow-hidden flex flex-col justify-between shadow-xs">
                    <!-- Header Kartu (Light & Hemat Tinta) -->
                    <div class="px-3.5 py-2.5 bg-white border-b border-neutral-300 flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if ($schoolLogo)
                                <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo" class="w-9 h-9 object-contain shrink-0">
                            @else
                                <div class="w-9 h-9 rounded-lg border border-neutral-300 bg-neutral-100 text-neutral-800 font-black text-[10px] flex items-center justify-center shrink-0">
                                    OS
                                </div>
                            @endif
                            <div class="min-w-0 leading-tight">
                                <div class="text-[11px] font-black uppercase text-neutral-900">{{ $schoolName }}</div>
                                <div class="text-[9px] font-bold uppercase tracking-wider text-neutral-500 mt-0.5">Kartu Pemilih</div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-neutral-100 border border-neutral-300 text-[9px] font-mono font-bold text-neutral-700 shrink-0">
                            #{{ str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>

                    <!-- Identitas + QR Code + Token -->
                    <div class="p-3.5 flex items-center justify-between gap-3 flex-1">
                        <div class="min-w-0 flex-1 space-y-2">
                            <table class="w-full text-[11px] leading-snug">
                                <tr>
                                    <td class="text-neutral-500 py-0.5 w-12 align-top">Nama</td>
                                    <td class="w-2 align-top">:</td>
                                    <td class="font-bold text-neutral-900 align-top">{{ $dpt->user?->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-neutral-500 py-0.5">Kelas</td>
                                    <td>:</td>
                                    <td class="font-semibold text-neutral-800">{{ $kelasDisplay }}</td>
                                </tr>
                                <tr>
                                    <td class="text-neutral-500 py-0.5">NIS</td>
                                    <td>:</td>
                                    <td class="font-mono font-bold text-neutral-900">{{ $nisDisplay }}</td>
                                </tr>
                            </table>

                            <div class="rounded-lg bg-neutral-100 border border-neutral-300 px-2.5 py-1.5 inline-flex items-center gap-2.5">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-neutral-500">Token</span>
                                <span class="font-mono text-base font-black tracking-[0.2em] text-neutral-950 leading-none">
                                    {{ $dpt->token ?: '------' }}
                                </span>
                            </div>
                        </div>

                        @if (! empty($qrMap[$dpt->id]))
                            <div class="flex flex-col items-center shrink-0">
                                <img
                                    src="{{ $qrMap[$dpt->id] }}"
                                    alt="QR {{ $nisDisplay }}"
                                    class="w-[78px] h-[78px] rounded-lg bg-white p-1 border border-neutral-300"
                                >
                                <span class="text-[8px] font-semibold text-neutral-500 mt-1">Scan untuk memilih</span>
                            </div>
                        @endif
                    </div>

                    <!-- Footer Kartu -->
                    <div class="px-3.5 py-1.5 bg-neutral-50 border-t border-neutral-200 flex items-center justify-between gap-2 text-[8.5px] text-neutral-500">
                        <span class="truncate">Link: <strong class="text-neutral-700">{{ url('/evoting') }}</strong></span>
                        <span class="font-semibold text-neutral-600 shrink-0">Sekali pakai &bull; Rahasia</span>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white border border-neutral-200 rounded-2xl p-10 text-center text-xs text-neutral-500">
                    Belum ada pemilih di DPT untuk dicetak.
                </div>
            @endforelse
        </div>
    </div>
</body>
</html>
