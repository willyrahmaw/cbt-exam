<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Peserta Ujian - {{ $schoolName ?? 'CBT' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        @media print {
            .no-print { display: none !important; }
            html, body {
                font-size: 10pt;
                background: #fff !important;
                color: #000 !important;
                padding: 0 !important;
                margin: 0 !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            @page { size: A4 portrait; margin: 0.8cm; }
            .kartu-item { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-neutral-100 text-neutral-900 font-sans p-4 sm:p-6">
    <!-- Toolbar Non-Print -->
    <div class="no-print max-w-5xl mx-auto mb-6 flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl border border-neutral-300 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <div>
                <span class="text-sm font-bold text-neutral-800">Cetak Kartu Peserta Ujian</span>
                <span class="text-xs text-neutral-500 font-semibold block">{{ $schoolName ?? 'CBT System' }}</span>
            </div>
            <!-- Filter Kelas -->
            <x-searchable-select
                onchange="updateQueryParams({ kelas_id: this.value })"
                placeholder="Pilih Kelas"
                searchPlaceholder="Cari kelas..."
                containerClass="relative w-56"
                buttonClass="w-full px-3 py-1.5 rounded-lg border border-neutral-300 text-xs font-semibold bg-white text-neutral-900 flex items-center justify-between text-left shadow-xs transition cursor-pointer"
            >
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>Kelas {{ $k->nama }} ({{ $k->users_count ?? $k->users()->where('role', 'siswa')->count() }} Siswa)</option>
                @endforeach
            </x-searchable-select>

            <!-- Opsi Tampilkan No Induk -->
            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-700 cursor-pointer select-none ml-2">
                <input
                    type="checkbox"
                    id="toggleNoInduk"
                    {{ $showNomorInduk ? 'checked' : '' }}
                    onchange="toggleNoIndukRow(this.checked)"
                    class="w-4 h-4 rounded text-primary focus:ring-primary border-neutral-300"
                />
                <span>Tampilkan No. Induk</span>
            </label>

            <!-- Opsi Tampilkan Password -->
            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-700 cursor-pointer select-none">
                <input
                    type="checkbox"
                    id="togglePassword"
                    {{ $showPassword ? 'checked' : '' }}
                    onchange="togglePasswordDisplay(this.checked)"
                    class="w-4 h-4 rounded text-primary focus:ring-primary border-neutral-300"
                />
                <span>Tampilkan Password</span>
            </label>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-primary text-white font-bold text-sm hover:bg-primary-700 cursor-pointer shadow-xs flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Kartu (Ctrl+P)</span>
            </button>
            @if (!empty($returnUrl))
                <a href="{{ $returnUrl }}" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 text-sm font-semibold flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali</span>
                </a>
            @endif
            <button onclick="smartClose()" class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 text-sm font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- Container Grid Kartu A4 (2 Kolom) -->
    <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-4 print:grid-cols-2 print:gap-3">
        @forelse ($students as $student)
            <div class="kartu-item bg-white border-2 border-neutral-800 rounded-xl p-3.5 shadow-sm print:shadow-none flex flex-col justify-between min-h-[6.8cm] relative overflow-hidden">
                <!-- Header Kartu -->
                <div class="border-b-2 border-neutral-800 pb-1.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        @if (!empty($schoolLogo))
                            <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo Sekolah" class="w-8 h-8 object-contain shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-lg bg-neutral-900 text-white flex items-center justify-center font-black text-xs shrink-0">
                                CBT
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h4 class="text-xs font-black uppercase tracking-wider leading-none truncate">KARTU PESERTA UJIAN</h4>
                            <span class="text-[9.5px] font-bold text-neutral-800 uppercase tracking-tight block truncate max-w-[210px] mt-0.5" title="{{ $schoolName ?? 'CBT System' }}">
                                {{ $schoolName ?? 'Computer Based Test' }}
                            </span>
                        </div>
                    </div>
                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-neutral-100 border border-neutral-300 shrink-0">
                        {{ $student->kelas->nama ?? '-' }}
                    </span>
                </div>

                <!-- Konten Identitas Siswa + QR Code -->
                <div class="flex items-center gap-2.5 py-1.5">
                    <!-- Foto / Avatar Siswa -->
                    <div class="shrink-0 flex flex-col items-center">
                        @if ($student->foto)
                            <img src="{{ asset('storage/' . $student->foto) }}" alt="Foto" class="w-14 h-[72px] object-cover rounded-lg border border-neutral-400">
                        @else
                            <div class="w-14 h-[72px] bg-neutral-100 border border-neutral-300 rounded-lg flex flex-col items-center justify-center text-neutral-500 font-bold text-base">
                                {{ strtoupper(substr($student->name, 0, 2)) }}
                                <span class="text-[7.5px] font-normal text-neutral-400 mt-0.5">FOTO</span>
                            </div>
                        @endif
                    </div>

                    <!-- Detail Teks -->
                    <div class="flex-1 min-w-0 text-[10.5px] space-y-0.5 leading-snug">
                        <div class="flex items-baseline">
                            <span class="w-[66px] shrink-0 font-bold text-neutral-600">No. Peserta</span>
                            <span class="w-2 shrink-0">:</span>
                            <span class="font-mono font-black text-neutral-900 truncate">{{ $student->nomor_peserta ?? '-' }}</span>
                        </div>
                        <div class="flex items-baseline no-induk-row {{ $showNomorInduk ? '' : 'hidden' }}">
                            <span class="w-[66px] shrink-0 font-bold text-neutral-600">No. Induk</span>
                            <span class="w-2 shrink-0">:</span>
                            <span class="font-mono font-bold text-neutral-900 truncate">{{ $student->nomor_induk ?? '-' }}</span>
                        </div>
                        <div class="flex items-start">
                            <span class="w-[66px] shrink-0 font-bold text-neutral-600">Nama</span>
                            <span class="w-2 shrink-0">:</span>
                            <span class="font-black text-neutral-900 break-words leading-tight flex-1 min-w-0">{{ $student->name }}</span>
                        </div>
                        <div class="flex items-start">
                            <span class="w-[66px] shrink-0 font-bold text-neutral-600">Username</span>
                            <span class="w-2 shrink-0">:</span>
                            <span class="font-mono font-bold text-primary break-all leading-tight flex-1 min-w-0">{{ $student->nomor_induk ?: $student->email }}</span>
                        </div>
                        <div class="flex items-baseline">
                            <span class="w-[66px] shrink-0 font-bold text-neutral-600">Password</span>
                            <span class="w-2 shrink-0">:</span>
                            <span class="password-plain font-mono text-neutral-900 font-bold break-all {{ $showPassword ? '' : 'hidden' }}">
                                {{ $student->getPrintablePassword() }}
                            </span>
                            <span class="password-masked font-mono text-neutral-400 font-bold {{ $showPassword ? 'hidden' : '' }}">
                                ••••••••
                            </span>
                        </div>
                    </div>

                    <!-- QR Code Login -->
                    @if (! empty($qrCodes[$student->id] ?? null))
                        <div class="shrink-0 flex flex-col items-center">
                            <img
                                src="{{ $qrCodes[$student->id] }}"
                                alt="QR Login {{ $student->name }}"
                                class="w-[70px] h-[70px] border border-neutral-300 rounded-lg bg-white p-0.5"
                            >
                            <span class="text-[7px] font-black text-neutral-600 uppercase tracking-wider mt-0.5">Scan Login</span>
                        </div>
                    @endif
                </div>

                <!-- Footer Ketentuan & Tanda Tangan -->
                <div class="border-t border-neutral-300 pt-1.5 flex items-end justify-between gap-2 text-[8.5px]">
                    <div class="text-neutral-500 leading-tight flex-1 min-w-0">
                        <p>* Simpan kartu ini selama ujian berlangsung.</p>
                        <p>* Scan QR di kanan untuk isi username &amp; password otomatis.</p>
                    </div>
                    <div class="text-center font-semibold max-w-[155px] shrink-0">
                        <span class="text-[8px] text-neutral-600 uppercase font-bold block truncate leading-tight">{{ $schoolName ?? 'Panitia CBT' }}</span>
                        <div class="h-3.5"></div>
                        <span class="font-bold underline text-[9px]">Tanda Tangan Panitia</span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 p-8 text-center bg-white rounded-xl border border-neutral-300">
                <p class="text-neutral-500">Tidak ada siswa yang terdaftar di kelas ini.</p>
            </div>
        @endforelse
    </div>

    <script>
    function updateQueryParams(params) {
        var url = new URL(window.location.href);
        for (var key in params) {
            url.searchParams.set(key, params[key]);
        }
        window.location.href = url.toString();
    }

    function toggleNoIndukRow(show) {
        document.querySelectorAll('.no-induk-row').forEach(function(el) {
            if (show) {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });

        // Sinkronkan ke URL query param tanpa reload jika didukung browser
        var url = new URL(window.location.href);
        url.searchParams.set('show_nomor_induk', show ? '1' : '0');
        window.history.replaceState({}, '', url.toString());
    }

    function togglePasswordDisplay(show) {
        document.querySelectorAll('.password-plain').forEach(function(el) {
            if (show) {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });
        document.querySelectorAll('.password-masked').forEach(function(el) {
            if (show) {
                el.classList.add('hidden');
            } else {
                el.classList.remove('hidden');
            }
        });

        var url = new URL(window.location.href);
        url.searchParams.set('show_password', show ? '1' : '0');
        window.history.replaceState({}, '', url.toString());
    }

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
