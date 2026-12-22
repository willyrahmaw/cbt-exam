<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Kriteria Rapor Karakter</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Atur bobot pengurangan skor dan ambang predikat penilaian karakter siswa berdasarkan perilaku saat ujian CBT.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('admin.akademik.rapor-karakter') }}"
                class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 text-xs font-semibold transition"
            >
                Lihat Rapor Karakter ({{ $totalReports }})
            </a>
            <button
                type="button"
                wire:click="resetDefaults"
                wire:confirm="Kembalikan seluruh kriteria ke nilai default awal?"
                class="px-3.5 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition cursor-pointer"
            >
                Reset Default
            </button>
            <button
                type="button"
                wire:click="save"
                class="px-4 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold transition shadow-xs cursor-pointer"
            >
                Simpan Kriteria
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- 1. Kejujuran -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">1. Aspek Kejujuran</h2>
                <p class="text-xs text-neutral-500">Skor awal <strong>100</strong>, dikurangi berdasarkan pelanggaran fokus layar dan sesi ganda.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Pindah Tab / Jendela (poin / kejadian)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_tab_hidden"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_tab_hidden') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Sesi Ganda (poin / kejadian)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_double_session"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_double_session') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Klik Kanan / Copy-Paste / Pintasan Terlarang (poin / kejadian, 0 = catatan saja)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_shortcut_audit"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_shortcut_audit') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- 2. Kedisiplinan -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">2. Aspek Kedisiplinan</h2>
                <p class="text-xs text-neutral-500">Skor awal <strong>100</strong>, dikurangi saat keluar mode layar penuh atau dihentikan karena pelanggaran.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Keluar Fullscreen / Split Screen (poin / kejadian)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_discipline"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_discipline') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Status Ujian "Dilanggar" (poin)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_status_dilanggar"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_status_dilanggar') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- 3. Tanggung Jawab -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">3. Aspek Tanggung Jawab</h2>
                <p class="text-xs text-neutral-500">Skor awal <strong>100</strong>, dikurangi berdasarkan ketuntasan pengerjaan soal.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Faktor Soal Tidak Dijawab (maks. poin)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_unanswered_factor"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_unanswered_factor') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Tambahan Waktu Habis &amp; Belum Lengkap (poin)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_timeout_incomplete"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_timeout_incomplete') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Batas Submit Terlalu Cepat (detik, 0 = nonaktif)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="3600"
                        wire:model="fast_submit_threshold_seconds"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('fast_submit_threshold_seconds') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Penalti Submit Terlalu Cepat (poin)
                    </label>
                    <input
                        type="number"
                        min="0"
                        max="100"
                        wire:model="penalty_fast_submit"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                    />
                    @error('penalty_fast_submit') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- 4. Ambang Batas Predikat Integritas -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">4. Ambang Predikat Integritas</h2>
                <p class="text-xs text-neutral-500">
                    Nilai <strong>Integritas</strong> = rata-rata (Kejujuran + Kedisiplinan + Tanggung Jawab) ÷ 3.
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-emerald-700 mb-1">Sangat Baik (≥)</label>
                    <input
                        type="number"
                        min="1"
                        max="100"
                        wire:model="threshold_sangat_baik"
                        class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50/40 text-sm font-bold text-emerald-900"
                    />
                    @error('threshold_sangat_baik') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-sky-700 mb-1">Baik (≥)</label>
                    <input
                        type="number"
                        min="1"
                        max="99"
                        wire:model="threshold_baik"
                        class="w-full px-3 py-2 rounded-xl border border-sky-300 bg-sky-50/40 text-sm font-bold text-sky-900"
                    />
                    @error('threshold_baik') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-amber-700 mb-1">Cukup (≥)</label>
                    <input
                        type="number"
                        min="0"
                        max="98"
                        wire:model="threshold_cukup"
                        class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-amber-50/40 text-sm font-bold text-amber-900"
                    />
                    @error('threshold_cukup') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="text-[11px] text-neutral-500">
                Nilai di bawah batas <strong>Cukup</strong> otomatis diberi predikat <strong class="text-rose-600">Perlu Pembinaan</strong>.
            </p>
        </div>
    </div>

    <!-- 5. Template Kalimat Deskripsi Otomatis -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">5. Template Kalimat Deskripsi Otomatis</h2>
                <p class="text-xs text-neutral-500">
                    Placeholder tersedia:
                    <code class="px-1 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800">{total_pelanggaran}</code>
                    <code class="px-1 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800">{rincian}</code>
                    <code class="px-1 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800">{terjawab}</code>
                    <code class="px-1 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800">{total_soal}</code>
                    <code class="px-1 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800">{durasi_detik}</code>
                    <code class="px-1 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800">{predikat}</code>
                </p>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kalimat Tanpa Pelanggaran</label>
                <textarea rows="2" wire:model.live.debounce.300ms="template_clean" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"></textarea>
                @error('template_clean') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kalimat Dengan Pelanggaran</label>
                <textarea rows="2" wire:model.live.debounce.300ms="template_violation" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"></textarea>
                @error('template_violation') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kalimat Ketuntasan Soal</label>
                <input type="text" wire:model.live.debounce.300ms="template_completion" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs" />
                @error('template_completion') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kalimat Penutup Predikat</label>
                <input type="text" wire:model.live.debounce.300ms="template_closing" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs" />
                @error('template_closing') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kalimat Submit Terlalu Cepat (Kurang Bersungguh-sungguh)</label>
                <input type="text" wire:model.live.debounce.300ms="template_fast_submit" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs" />
                @error('template_fast_submit') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kalimat Aktivitas Pintasan (Klik Kanan / Copy-Paste / DevTools) — Placeholder: <code class="px-1 rounded bg-neutral-100">{rincian_pintasan}</code></label>
                <input type="text" wire:model.live.debounce.300ms="template_shortcut_audit" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs" />
                @error('template_shortcut_audit') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
        @php
            $previewSample = [
                '{total_pelanggaran}' => '2',
                '{rincian}' => ' (1x berpindah tab/jendela, 1x keluar layar penuh)',
                '{terjawab}' => '38',
                '{total_soal}' => '40',
                '{predikat}' => 'Baik',
            ];
            $previewClean = trim(implode(' ', array_filter([
                strtr(trim($template_clean), $previewSample),
                strtr(trim($template_completion), $previewSample),
                strtr(trim($template_closing), ['{predikat}' => 'Sangat Baik'] + $previewSample),
            ])));
            $previewViol = trim(implode(' ', array_filter([
                strtr(trim($template_violation), $previewSample),
                strtr(trim($template_completion), $previewSample),
                strtr(trim($template_closing), $previewSample),
            ])));
        @endphp
        <div class="rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700 p-3.5 space-y-2 text-xs">
            <p class="font-bold text-neutral-700 dark:text-neutral-200">Pratinjau Output Kalimat:</p>
            <p class="text-neutral-600 dark:text-neutral-300"><strong class="text-emerald-700">Tanpa pelanggaran:</strong> {{ $previewClean ?: '-' }}</p>
            <p class="text-neutral-600 dark:text-neutral-300"><strong class="text-amber-700">Dengan pelanggaran:</strong> {{ $previewViol ?: '-' }}</p>
        </div>
    </div>

    <!-- Aksi Hitung Ulang Rapor Karakter Lama -->
    <div class="rounded-2xl bg-neutral-50 dark:bg-neutral-900/60 border border-neutral-200 dark:border-neutral-800 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Terapkan ke Data Rapor yang Sudah Ada</h3>
            <p class="text-xs text-neutral-500 mt-0.5">
                Menyimpan saja hanya berlaku untuk ujian baru. Klik tombol di samping untuk menyimpan sekaligus menghitung ulang <strong>{{ $totalReports }}</strong> rapor karakter yang sudah tersimpan.
            </p>
        </div>
        <button
            type="button"
            wire:click="recalculateAll"
            wire:confirm="Simpan kriteria terbaru dan hitung ulang seluruh {{ $totalReports }} data Rapor Karakter?"
            wire:loading.attr="disabled"
            class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs cursor-pointer shrink-0 disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="recalculateAll">Simpan &amp; Hitung Ulang Semua</span>
            <span wire:loading wire:target="recalculateAll">Menghitung ulang...</span>
        </button>
    </div>
</div>
