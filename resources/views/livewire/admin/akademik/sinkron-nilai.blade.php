<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Sinkron Paket Nilai Antar Server</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Transfer nilai dalam format <strong>.json</strong> antara <strong>Server Dinas Pendidikan</strong> dan <strong>Hosting Mandiri</strong> tanpa bergantung ID database.
            </p>
        </div>

        <div class="inline-flex p-1 rounded-xl bg-neutral-100 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 shrink-0 text-xs font-semibold">
            <button
                type="button"
                wire:click="$set('activeTab', 'buku_nilai')"
                class="px-3.5 py-2 rounded-lg transition cursor-pointer {{ $activeTab === 'buku_nilai' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-xs' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200' }}"
            >
                Buku Nilai
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'rekap')"
                class="px-3.5 py-2 rounded-lg transition cursor-pointer {{ $activeTab === 'rekap' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-xs' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200' }}"
            >
                Rekap Ujian CBT
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'soal')"
                class="px-3.5 py-2 rounded-lg transition cursor-pointer {{ $activeTab === 'soal' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white shadow-xs' : 'text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200' }}"
            >
                Bank Soal (.zip)
            </button>
        </div>
    </div>

    <!-- Panel API Sync Otomatis (Tanpa Download/Upload File) -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-neutral-50/70 dark:bg-neutral-800/40">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-sky-100 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                        <span>Sinkron Otomatis via API (1 Klik)</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">JWT HS256</span>
                    </h2>
                    <p class="text-[11px] text-neutral-500 dark:text-neutral-400">Tarik nilai langsung dari Server Dinas tanpa download/upload file <code>.json</code>. Read-only, JWT 15 menit &amp; Audit Log.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($remoteUrl !== '' && $remoteToken !== '')
                    <button
                        type="button"
                        wire:click="fetchRemoteRekap"
                        wire:loading.attr="disabled"
                        wire:target="fetchRemoteRekap"
                        class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50"
                    >
                        Tarik Rekap Ujian
                    </button>
                    <button
                        type="button"
                        wire:click="fetchRemoteGradebooks"
                        wire:loading.attr="disabled"
                        wire:target="fetchRemoteGradebooks"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50"
                    >
                        Tarik Buku Nilai
                    </button>
                    <button
                        type="button"
                        wire:click="fetchRemotePemilos"
                        wire:loading.attr="disabled"
                        wire:target="fetchRemotePemilos"
                        wire:confirm="Tarik seluruh event Pemilos dari Server Asal sebagai event baru (anonim LUBERJURDIL)?"
                        class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50"
                    >
                        Tarik Pemilos
                    </button>
                @endif
                <button
                    type="button"
                    wire:click="$toggle('showApiPanel')"
                    class="px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-xs font-semibold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 cursor-pointer"
                >
                    {{ $showApiPanel ? 'Tutup Pengaturan' : 'Atur API' }}
                </button>
            </div>
        </div>

        @if ($showApiPanel)
            <div class="p-5 border-t border-neutral-200 dark:border-neutral-800 grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
                <!-- Kiri: Server Ini sebagai Sumber (mis. Server Dinas) -->
                <div class="space-y-3">
                    <div>
                        <h3 class="font-bold text-neutral-900 dark:text-white">A. Server Ini sebagai Sumber (Pengirim)</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Aktifkan token di <strong>Server Dinas</strong>, lalu salin tokennya ke Server Hosting Mandiri.</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">API Key / Client Secret (untuk tukar JWT)</label>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                wire:model="localApiToken"
                                placeholder="Belum aktif (kosong = HTTP 403)"
                                class="flex-1 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs font-mono"
                            >
                            <button
                                type="button"
                                wire:click="generateLocalApiToken"
                                class="px-3 py-2 rounded-lg bg-neutral-900 dark:bg-neutral-700 text-white font-semibold hover:bg-neutral-800 cursor-pointer shrink-0"
                            >
                                Generate
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">IP Allowlist (Opsional, pisahkan koma)</label>
                        <input
                            type="text"
                            wire:model="localAllowedIps"
                            placeholder="Kosongkan untuk semua IP, atau mis: 103.10.20.30"
                            class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs font-mono"
                        >
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="saveLocalApiToken" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold cursor-pointer">
                            Simpan Token
                        </button>
                        @if ($localApiToken !== '')
                            <button type="button" wire:click="disableLocalApiToken" class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 font-semibold cursor-pointer">
                                Nonaktifkan
                            </button>
                            <span class="text-[11px] font-semibold text-emerald-600">Status: Aktif</span>
                        @else
                            <span class="text-[11px] font-semibold text-neutral-400">Status: Nonaktif</span>
                        @endif
                    </div>
                </div>

                <!-- Kanan: Tarik dari Server Asal (mis. di Hosting Mandiri) -->
                <div class="space-y-3">
                    <div>
                        <h3 class="font-bold text-neutral-900 dark:text-white">B. Koneksi ke Server Asal (Penerima)</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Isi di <strong>Hosting Mandiri</strong> untuk menarik data langsung dari Server Dinas.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5">
                        <div>
                            <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">URL Server Asal</label>
                            <input
                                type="url"
                                wire:model="remoteUrl"
                                placeholder="https://cbt-dinas.contoh.go.id"
                                class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Token API Server Asal</label>
                            <input
                                type="password"
                                wire:model="remoteToken"
                                placeholder="Tempel Token API dari Server Dinas"
                                class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs font-mono"
                            >
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="saveRemoteConnection" class="px-3 py-1.5 rounded-lg bg-neutral-900 dark:bg-neutral-700 text-white font-semibold hover:bg-neutral-800 cursor-pointer">
                            Simpan Koneksi
                        </button>
                        <button type="button" wire:click="testRemoteConnection" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg border border-sky-300 bg-sky-50 text-sky-800 hover:bg-sky-100 font-semibold cursor-pointer">
                            Cek Koneksi
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if ($activeTab === 'buku_nilai')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Panel Export Paket JSON -->
        <div class="lg:col-span-5 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col">
            <div class="h-1 bg-sky-500"></div>
            <div class="p-5 space-y-4 flex-1 flex flex-col">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">1. Export Paket Nilai (.json)</h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                        Jalankan di server asal (mis. Server Dinas Pendidikan), lalu unggah hasilnya di server tujuan.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Tahun Pelajaran</label>
                        <select wire:model.live="exportTahunPelajaran" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                            <option value="">Semua Tahun</option>
                            @foreach ($tahunOptions as $thn)
                                <option value="{{ $thn }}">{{ $thn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Semester</label>
                        <select wire:model.live="exportSemester" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                            <option value="">Semua Semester</option>
                            <option value="1(Ganjil)">1 (Ganjil)</option>
                            <option value="2(Genap)">2 (Genap)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Kelas (Opsional)</label>
                        <select wire:model.live="exportKelasId" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Mapel (Opsional)</label>
                        <select wire:model.live="exportMapelId" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                            <option value="">Semua Mapel</option>
                            @foreach ($mapels as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 text-xs text-sky-900 dark:text-sky-200">
                    Ditemukan <strong>{{ $exportCount }}</strong> buku nilai yang siap diekspor sesuai filter saat ini.
                </div>

                <div class="mt-auto pt-2">
                    <a
                        href="{{ route('admin.akademik.sinkron-nilai.export', array_filter([
                            'semester' => $exportSemester,
                            'tahun_pelajaran' => $exportTahunPelajaran,
                            'kelas_id' => $exportKelasId,
                            'mata_pelajaran_id' => $exportMapelId,
                        ])) }}"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition shadow-xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span>Download Paket Nilai (.json)</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Panel Import Paket JSON -->
        <div class="lg:col-span-7 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="h-1 bg-emerald-500"></div>
            <div class="p-5 space-y-4 text-xs">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">2. Import &amp; Sinkron Paket Nilai (.json)</h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                        Proteksi <em>field-level</em> aktif secara default: <strong>Ulangan Harian &amp; Praktik guru tidak akan tertimpa</strong>. Buku nilai yang terkunci otomatis dilewati.
                    </p>
                </div>

                <!-- Proteksi Kolom -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                    <label class="flex items-start gap-2 p-3 rounded-xl border cursor-pointer transition {{ $includeSasTes ? 'border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                        <input type="checkbox" wire:model.live="includeSasTes" class="mt-0.5 rounded border-neutral-300 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <span class="font-bold text-neutral-900 dark:text-white block">SAS Tes</span>
                            <span class="text-[11px] text-neutral-600 dark:text-neutral-400">Default aktif (Ttls &amp; R/P).</span>
                        </div>
                    </label>
                    <label class="flex items-start gap-2 p-3 rounded-xl border cursor-pointer transition {{ $includeSasNonTes ? 'border-amber-400 bg-amber-50/70 dark:bg-amber-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                        <input type="checkbox" wire:model.live="includeSasNonTes" class="mt-0.5 rounded border-neutral-300 text-amber-600 focus:ring-amber-500">
                        <div>
                            <span class="font-bold text-neutral-900 dark:text-white">SAS Non-Tes</span>
                            @if (! $includeSasNonTes)
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">Dilindungi</span>
                            @endif
                            <span class="block text-[11px] text-neutral-600 dark:text-neutral-400 mt-0.5">Nilai praktik guru.</span>
                        </div>
                    </label>
                    <label class="flex items-start gap-2 p-3 rounded-xl border cursor-pointer transition {{ $includeSumatif ? 'border-amber-400 bg-amber-50/70 dark:bg-amber-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                        <input type="checkbox" wire:model.live="includeSumatif" class="mt-0.5 rounded border-neutral-300 text-amber-600 focus:ring-amber-500">
                        <div>
                            <span class="font-bold text-neutral-900 dark:text-white">Sumatif 1&ndash;8</span>
                            @if (! $includeSumatif)
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">Dilindungi</span>
                            @endif
                            <span class="block text-[11px] text-neutral-600 dark:text-neutral-400 mt-0.5">Ulangan harian &amp; tugas.</span>
                        </div>
                    </label>
                </div>

                <!-- Conflict Mode & Reason -->
                <div class="flex flex-wrap items-center gap-4">
                    <span class="font-semibold text-neutral-600 dark:text-neutral-400">Mode Konflik:</span>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" wire:model.live="conflictMode" value="fill_empty" class="text-emerald-600 focus:ring-emerald-500">
                        <span>Hanya isi yang kosong (Aman)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" wire:model.live="conflictMode" value="overwrite" class="text-amber-600 focus:ring-amber-500">
                        <span>Timpa kolom terpilih</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Upload File Paket (.json)</label>
                        <input
                            type="file"
                            wire:model="packageFile"
                            accept=".json,application/json"
                            class="block w-full text-xs text-neutral-600 dark:text-neutral-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-neutral-900 file:text-white dark:file:bg-neutral-700 border border-neutral-300 dark:border-neutral-700 rounded-lg bg-white dark:bg-neutral-800 cursor-pointer"
                        >
                        @error('packageFile')
                            <p class="text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Catatan Audit (Opsional)</label>
                        <input
                            type="text"
                            wire:model="reason"
                            placeholder="Mis. Sinkron SAS dari Server Dinas"
                            class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs"
                        >
                    </div>
                </div>

                <div wire:loading wire:target="packageFile,includeSasTes,includeSasNonTes,includeSumatif,conflictMode" class="text-sky-600 font-semibold">
                    Memvalidasi &amp; menyiapkan preview paket...
                </div>

                @if ($preview)
                    <div class="space-y-3 pt-3 border-t border-neutral-200 dark:border-neutral-800">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                            <span>Asal Sekolah: <strong class="text-neutral-800 dark:text-neutral-200">{{ $preview['source_school'] }}</strong></span>
                            <span>Diekspor: <strong class="text-neutral-800 dark:text-neutral-200">{{ $preview['exported_at'] }}</strong></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="p-2.5 rounded-xl bg-neutral-50 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700">
                                <p class="text-[11px] text-neutral-500">Buku Nilai</p>
                                <p class="text-base font-bold text-neutral-900 dark:text-white">{{ $preview['total_gradebooks'] }}</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                                <p class="text-[11px] text-emerald-700 dark:text-emerald-300">Akan Diupdate</p>
                                <p class="text-base font-bold text-emerald-700 dark:text-emerald-300">{{ $preview['will_update_students'] }} siswa</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                                <p class="text-[11px] text-amber-700 dark:text-amber-300">Terkunci (Skip)</p>
                                <p class="text-base font-bold text-amber-700 dark:text-amber-300">{{ $preview['locked_gradebooks'] }} mapel</p>
                            </div>
                            <div class="p-2.5 rounded-xl {{ $preview['unmatched_gradebooks'] > 0 || $preview['unmatched_students'] > 0 ? 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800' : 'bg-neutral-50 dark:bg-neutral-800 border-neutral-200 dark:border-neutral-700' }} border">
                                <p class="text-[11px] text-neutral-500">Tidak Cocok</p>
                                <p class="text-base font-bold text-neutral-900 dark:text-white">{{ $preview['unmatched_gradebooks'] }} / {{ $preview['unmatched_students'] }}</p>
                            </div>
                        </div>

                        @foreach ($preview['warnings'] as $warning)
                            <div class="px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 font-medium">
                                {{ $warning }}
                            </div>
                        @endforeach

                        @if (! empty($preview['gradebook_summaries']))
                            <div class="rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-x-auto max-h-64 overflow-y-auto">
                                <table class="w-full text-left border-collapse text-[11px]">
                                    <thead class="bg-neutral-100 dark:bg-neutral-800 sticky top-0 text-neutral-600 dark:text-neutral-300">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">Kelas</th>
                                            <th class="px-3 py-2 font-semibold">Mata Pelajaran</th>
                                            <th class="px-3 py-2 font-semibold">Status</th>
                                            <th class="px-3 py-2 font-semibold text-right">Update</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                        @foreach ($preview['gradebook_summaries'] as $sum)
                                            <tr>
                                                <td class="px-3 py-2 font-semibold whitespace-nowrap">{{ $sum['kelas_nama'] }}</td>
                                                <td class="px-3 py-2">{{ $sum['mapel_nama'] }} <span class="text-neutral-400">({{ $sum['semester'] }} &bull; {{ $sum['tahun_pelajaran'] }})</span></td>
                                                <td class="px-3 py-2 whitespace-nowrap">
                                                    @php
                                                        $badgeClass = match ($sum['status']) {
                                                            'matched' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
                                                            'new' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                                            'locked' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                                            default => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                                        };
                                                    @endphp
                                                    <span class="px-2 py-0.5 rounded font-semibold {{ $badgeClass }}">{{ $sum['status_label'] }}</span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                                    <strong>{{ $sum['will_update_entries'] }}</strong> / {{ $sum['total_entries'] }} siswa
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="flex justify-end pt-1">
                            <button
                                type="button"
                                wire:click="applyPackage"
                                wire:loading.attr="disabled"
                                wire:target="applyPackage"
                                @disabled(! ($preview['schema_ok'] ?? false) || ($preview['will_update_students'] ?? 0) === 0)
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span wire:loading.remove wire:target="applyPackage">Terapkan Sinkron Paket ({{ $preview['will_update_students'] }} Siswa)</span>
                                <span wire:loading wire:target="applyPackage">Menyinkronkan...</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @elseif ($activeTab === 'rekap')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Export Paket Rekap Ujian CBT -->
        <div class="lg:col-span-5 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col">
            <div class="h-1 bg-sky-500"></div>
            <div class="p-5 space-y-4 flex-1 flex flex-col">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">1. Export Paket Rekap Ujian (.json)</h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                        Langsung mengekspor hasil ujian CBT tanpa perlu menarik ke Buku Nilai terlebih dahulu.
                    </p>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Ujian Tertentu (Opsional)</label>
                        <x-searchable-select wire:model.live="rekapExportUjianId" placeholder="Semua Ujian">
                            <option value="">Semua Ujian</option>
                            @foreach ($ujians as $uj)
                                <option value="{{ $uj->id }}">{{ $uj->judul }} ({{ $uj->mataPelajaran->nama ?? '-' }})</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Mapel (Opsional)</label>
                            <select wire:model.live="rekapExportMapelId" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                                <option value="">Semua Mapel</option>
                                @foreach ($mapels as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Kelas (Opsional)</label>
                            <select wire:model.live="rekapExportKelasId" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                                <option value="">Semua Kelas</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 text-xs text-sky-900 dark:text-sky-200">
                    Ditemukan <strong>{{ $rekapExportCount }}</strong> ujian selesai yang siap diekspor.
                </div>

                <div class="mt-auto pt-2">
                    <a
                        href="{{ route('admin.rekap.export-package', array_filter([
                            'ujian_id' => $rekapExportUjianId,
                            'mapel_id' => $rekapExportMapelId,
                            'kelas_id' => $rekapExportKelasId,
                        ])) }}"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition shadow-xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span>Download Paket Rekap Ujian (.json)</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Import Paket Rekap Ujian CBT -->
        <div class="lg:col-span-7 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="h-1 bg-emerald-500"></div>
            <div class="p-5 space-y-4 text-xs">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">2. Import Paket Rekap Ujian (.json)</h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                        Hasil impor otomatis muncul di <strong>Statistik &amp; Rekap</strong>, <strong>Monitoring</strong>, <strong>Guru Mapel terkait</strong> (untuk ujian terpusat/SAS), dan dropdown <strong>Tarik Nilai CBT</strong> di Buku Nilai.
                        <strong>Ulangan Harian &amp; Praktik</strong> tidak tersentuh.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <span class="font-semibold text-neutral-600 dark:text-neutral-400">Mode Konflik Nilai:</span>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" wire:model.live="rekapConflictMode" value="skip_existing" class="text-emerald-600 focus:ring-emerald-500">
                        <span>Lewati yang sudah ada (Aman)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" wire:model.live="rekapConflictMode" value="overwrite" class="text-amber-600 focus:ring-amber-500">
                        <span>Perbarui skor jika berbeda</span>
                    </label>
                </div>

                <div>
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Upload File Paket Rekap (.json)</label>
                    <input
                        type="file"
                        wire:model="rekapFile"
                        accept=".json,application/json"
                        class="block w-full text-xs text-neutral-600 dark:text-neutral-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-neutral-900 file:text-white dark:file:bg-neutral-700 border border-neutral-300 dark:border-neutral-700 rounded-lg bg-white dark:bg-neutral-800 cursor-pointer"
                    >
                    @error('rekapFile')
                        <p class="text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div wire:loading wire:target="rekapFile,rekapConflictMode" class="text-sky-600 font-semibold">
                    Memvalidasi &amp; menyiapkan preview paket rekap ujian...
                </div>

                @if ($rekapPreview)
                    <div class="space-y-3 pt-3 border-t border-neutral-200 dark:border-neutral-800">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                            <span>Asal Sekolah: <strong class="text-neutral-800 dark:text-neutral-200">{{ $rekapPreview['source_school'] }}</strong></span>
                            <span>Diekspor: <strong class="text-neutral-800 dark:text-neutral-200">{{ $rekapPreview['exported_at'] }}</strong></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="p-2.5 rounded-xl bg-neutral-50 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700">
                                <p class="text-[11px] text-neutral-500">Total Ujian</p>
                                <p class="text-base font-bold text-neutral-900 dark:text-white">{{ $rekapPreview['total_ujians'] }}</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                                <p class="text-[11px] text-emerald-700 dark:text-emerald-300">Akan Diimpor</p>
                                <p class="text-base font-bold text-emerald-700 dark:text-emerald-300">{{ $rekapPreview['will_import_attempts'] }} nilai</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                                <p class="text-[11px] text-amber-700 dark:text-amber-300">Dilewati</p>
                                <p class="text-base font-bold text-amber-700 dark:text-amber-300">{{ $rekapPreview['skipped_attempts'] }} nilai</p>
                            </div>
                            <div class="p-2.5 rounded-xl {{ $rekapPreview['unmatched_ujians'] > 0 || $rekapPreview['unmatched_attempts'] > 0 ? 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800' : 'bg-neutral-50 dark:bg-neutral-800 border-neutral-200 dark:border-neutral-700' }} border">
                                <p class="text-[11px] text-neutral-500">Tidak Cocok</p>
                                <p class="text-base font-bold text-neutral-900 dark:text-white">{{ $rekapPreview['unmatched_ujians'] }} / {{ $rekapPreview['unmatched_attempts'] }}</p>
                            </div>
                        </div>

                        @if (! empty($rekapPreview['ujian_summaries']))
                            <div class="rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-x-auto max-h-64 overflow-y-auto">
                                <table class="w-full text-left border-collapse text-[11px]">
                                    <thead class="bg-neutral-100 dark:bg-neutral-800 sticky top-0 text-neutral-600 dark:text-neutral-300">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">Judul Ujian</th>
                                            <th class="px-3 py-2 font-semibold">Mapel</th>
                                            <th class="px-3 py-2 font-semibold">Status</th>
                                            <th class="px-3 py-2 font-semibold text-right">Masuk</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                        @foreach ($rekapPreview['ujian_summaries'] as $sum)
                                            <tr>
                                                <td class="px-3 py-2 font-semibold">{{ $sum['judul'] }}</td>
                                                <td class="px-3 py-2">{{ $sum['mapel_nama'] }} <span class="text-neutral-400">({{ strtoupper($sum['kategori_evaluasi']) }})</span></td>
                                                <td class="px-3 py-2 whitespace-nowrap">
                                                    @php
                                                        $badgeClass = match ($sum['status']) {
                                                            'matched' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
                                                            'new' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                                            default => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                                        };
                                                    @endphp
                                                    <span class="px-2 py-0.5 rounded font-semibold {{ $badgeClass }}">{{ $sum['status_label'] }}</span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                                    <strong>{{ $sum['will_import'] }}</strong> / {{ $sum['total_attempts'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="flex justify-end pt-1">
                            <button
                                type="button"
                                wire:click="applyRekapPackage"
                                wire:loading.attr="disabled"
                                wire:target="applyRekapPackage"
                                @disabled(! ($rekapPreview['schema_ok'] ?? false) || ($rekapPreview['will_import_attempts'] ?? 0) === 0)
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span wire:loading.remove wire:target="applyRekapPackage">Terapkan Impor Rekap ({{ $rekapPreview['will_import_attempts'] }} Nilai)</span>
                                <span wire:loading wire:target="applyRekapPackage">Mengimpor...</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Export Paket Bank Soal (.zip) -->
        <div class="lg:col-span-5 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col">
            <div class="h-1 bg-indigo-500"></div>
            <div class="p-5 space-y-4 flex-1 flex flex-col text-xs">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">1. Export Paket Bank Soal (.zip)</h2>
                    <p class="text-neutral-500 dark:text-neutral-400 mt-0.5">Mengemas seluruh soal, opsi, kunci jawaban, pembahasan, dan <strong>file gambar/audio</strong> dalam 1 arsip <code>.zip</code>.</p>
                </div>
                <div>
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Filter Mata Pelajaran (Opsional)</label>
                    <select wire:model.live="soalExportMapelId" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-xs">
                        <option value="">Semua Mata Pelajaran</option>
                        @foreach ($mapels as $m)
                            <option value="{{ $m->id }}">{{ $m->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="p-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800 text-indigo-900 dark:text-indigo-200">
                    Ditemukan <strong>{{ $soalExportCount }}</strong> butir soal yang siap diekspor.
                </div>
                <div class="mt-auto pt-2">
                    <button
                        type="button"
                        wire:click="exportSoalZip"
                        wire:loading.attr="disabled"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition cursor-pointer shadow-xs disabled:opacity-50"
                    >
                        <span>Download Paket Bank Soal (.zip)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Import Paket Bank Soal (.zip) -->
        <div class="lg:col-span-7 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="h-1 bg-emerald-500"></div>
            <form wire:submit.prevent="importSoalZip" class="p-5 space-y-4 text-xs">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">2. Import Paket Bank Soal (.zip)</h2>
                    <p class="text-neutral-500 dark:text-neutral-400 mt-0.5">Mencocokkan mapel berdasarkan <strong>KODE / NAMA</strong> dan otomatis memulihkan media gambar/audio ke server tujuan.</p>
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="soalSkipDuplicates" class="rounded border-neutral-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="font-medium text-neutral-800 dark:text-neutral-200">Lewati soal duplikat (pertanyaan &amp; tipe sama pada mapel sama)</span>
                </label>
                <div>
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Upload File Paket (.zip)</label>
                    <input
                        type="file"
                        wire:model="soalZipFile"
                        accept=".zip,application/zip"
                        class="block w-full text-xs border border-neutral-300 dark:border-neutral-700 rounded-lg p-2 bg-white dark:bg-neutral-800 cursor-pointer"
                    >
                    @error('soalZipFile')
                        <p class="text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex justify-end pt-2 border-t border-neutral-100 dark:border-neutral-800">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="importSoalZip,soalZipFile"
                        class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="importSoalZip">Import Bank Soal (.zip)</span>
                        <span wire:loading wire:target="importSoalZip">Mengimpor...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
