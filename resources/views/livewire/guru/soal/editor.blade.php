<div x-data="{
    activeTab: 'editor',
    activeCharCategory: 'math',
    lastFocusedEl: null,
    trackFocus(el) {
        this.lastFocusedEl = el;
    },
    insertChar(code) {
        let el = this.lastFocusedEl || document.getElementById('pertanyaan-input');
        if (!el) return;
        let start = el.selectionStart ?? el.value.length;
        let end = el.selectionEnd ?? el.value.length;
        let text = el.value || '';
        el.value = text.substring(0, start) + code + text.substring(end);
        el.focus();
        el.selectionStart = el.selectionEnd = start + code.length;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        if (el.id === 'pertanyaan-input') {
            $wire.set('pertanyaan', el.value);
        }
    },
    insertFormula(code) {
        this.insertChar(code);
    },
    handleImagePaste(event, targetField) {
        const items = event.clipboardData?.items;
        if (!items) return false;
        for (const item of items) {
            if (item.type && item.type.startsWith('image/')) {
                const file = item.getAsFile();
                if (file) {
                    event.preventDefault();
                    $wire.upload(targetField, file);
                    return true;
                }
            }
        }
        return false;
    },
    recordingTarget: null,
    recordingSeconds: 0,
    recordingError: '',
    mediaRecorder: null,
    mediaStream: null,
    recordingTimer: null,
    audioChunks: [],
    discardRecording: false,
    formatRecTime(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return m + ':' + s;
    },
    async startAudioRecording(targetField) {
        this.recordingError = '';
        if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
            this.cancelAudioRecording();
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
            this.recordingError = 'Browser ini tidak mendukung perekaman audio (pastikan memakai HTTPS atau localhost).';
            return;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
            const mimeType = candidates.find(t => MediaRecorder.isTypeSupported(t)) || '';
            const recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);

            this.mediaStream = stream;
            this.mediaRecorder = recorder;
            this.recordingTarget = targetField;
            this.recordingSeconds = 0;
            this.audioChunks = [];
            this.discardRecording = false;

            recorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) this.audioChunks.push(e.data);
            };
            recorder.onstop = () => {
                if (this.recordingTimer) {
                    clearInterval(this.recordingTimer);
                    this.recordingTimer = null;
                }
                if (this.mediaStream) {
                    this.mediaStream.getTracks().forEach(t => t.stop());
                    this.mediaStream = null;
                }
                const target = this.recordingTarget;
                const shouldDiscard = this.discardRecording;
                const finalMime = recorder.mimeType || mimeType || 'audio/webm';
                const chunks = this.audioChunks;
                this.recordingTarget = null;
                this.recordingSeconds = 0;
                this.audioChunks = [];
                this.mediaRecorder = null;

                if (shouldDiscard || !chunks.length || !target) return;

                let ext = 'webm';
                if (finalMime.includes('ogg')) ext = 'ogg';
                else if (finalMime.includes('mp4') || finalMime.includes('m4a')) ext = 'm4a';
                else if (finalMime.includes('wav')) ext = 'wav';

                const blob = new Blob(chunks, { type: finalMime });
                const file = new File([blob], 'rekaman-' + Date.now() + '.' + ext, { type: finalMime });
                $wire.upload(target, file, () => {}, () => {
                    this.recordingError = 'Gagal mengunggah hasil rekaman audio. Silakan coba lagi.';
                });
            };

            recorder.start();
            this.recordingTimer = setInterval(() => {
                this.recordingSeconds++;
                if (this.recordingSeconds >= 300) {
                    this.stopAudioRecording();
                }
            }, 1000);
        } catch (err) {
            this.recordingError = 'Izin mikrofon ditolak atau mikrofon tidak ditemukan.';
        }
    },
    stopAudioRecording() {
        if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
            this.discardRecording = false;
            this.mediaRecorder.stop();
        }
    },
    cancelAudioRecording() {
        if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
            this.discardRecording = true;
            this.mediaRecorder.stop();
        } else {
            this.recordingTarget = null;
            this.recordingSeconds = 0;
        }
    }
}">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center space-x-2 text-xs text-neutral-500 mb-1">
                <a href="{{ route('guru.soal.index') }}" class="hover:text-primary">Bank Soal</a>
                <span>&bull;</span>
                <span>{{ $soalId ? 'Edit Soal #'.$soalId : 'Buat Soal Baru' }}</span>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900">
                {{ $soalId ? 'Edit Butir Soal' : 'Buat Butir Soal Baru' }}
            </h1>
        </div>
        <div class="flex items-center space-x-3">
            <a
                href="{{ route('guru.soal.index') }}"
                class="px-4 py-2 border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-sm font-medium rounded-md transition"
            >
                Kembali
            </a>
            <button
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                class="px-5 py-2 bg-primary hover:bg-primary-700 text-white text-sm font-medium rounded-md transition cursor-pointer flex items-center space-x-2 shadow-xs"
            >
                <span wire:loading.remove wire:target="save">Simpan Butir Soal</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- KOLOM KIRI: FORMULIR SOAL (7 Cols) -->
        <div class="lg:col-span-7 space-y-6">
            
            <!-- Metadata Soal -->
            <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 border-b border-neutral-100 pb-2">
                    Klasifikasi & Bobot
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="mata_pelajaran_id" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1">
                            Mata Pelajaran <span class="text-danger">*</span>
                        </label>
                        @if ($mapels->count() === 1)
                            @php $singleMapel = $mapels->first(); @endphp
                            <div class="flex items-center justify-between p-2.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800">
                                <span class="font-bold text-xs text-neutral-900 dark:text-white">
                                    {{ $singleMapel->nama }} ({{ $singleMapel->kode }})
                                </span>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-primary-100 dark:bg-primary-950 text-primary-800 dark:text-primary-300 border border-primary-200 dark:border-primary-800">Terkunci (Mata Pelajaran Anda)</span>
                            </div>
                            <input type="hidden" wire:model="mata_pelajaran_id" value="{{ $singleMapel->id }}">
                        @else
                            <x-searchable-select
                                id="mata_pelajaran_id"
                                wire:model.live="mata_pelajaran_id"
                                placeholder="-- Pilih Mapel --"
                            >
                                <option value="">-- Pilih Mapel --</option>
                                @foreach ($mapels as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                                @endforeach
                            </x-searchable-select>
                        @endif
                        @error('mata_pelajaran_id') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="poin" class="block text-sm font-medium text-neutral-700 mb-1">
                            Bobot Poin Soal <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            inputmode="decimal"
                            id="poin"
                            wire:model.live.debounce.400ms="poin"
                            class="w-full px-3 py-2 rounded-md border text-sm @error('poin') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                            placeholder="Contoh: 1.0, 2.5, atau 5.0"
                        />
                        @error('poin') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tipe" class="block text-sm font-medium text-neutral-700 mb-1">
                            Tipe Soal <span class="text-danger">*</span>
                        </label>
                        <x-searchable-select
                            id="tipe"
                            wire:model.live="tipe"
                            placeholder="Pilih Tipe Soal"
                        >
                            @foreach (\App\Models\Soal::typeLabels() as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>

                    <div>
                        <label for="kategori_soal_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Kategori / Topik Soal
                        </label>
                        <x-searchable-select
                            id="kategori_soal_id"
                            wire:model.live="kategori_soal_id"
                            placeholder="-- Tanpa Kategori / Umum --"
                        >
                            <option value="">-- Tanpa Kategori / Umum --</option>
                            @foreach ($kategoris as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                </div>

                <!-- Opsi Buat Kategori Baru -->
                <div>
                    <input
                        type="text"
                        wire:model="new_kategori"
                        placeholder="Atau ketik nama topik baru (misal: Hukum Newton, Stoikiometri)..."
                        class="w-full px-3 py-1.5 rounded-md border border-neutral-300 text-xs text-neutral-900 focus:outline-none focus:border-primary"
                    />
                </div>

                <!-- Wacana Terpadu Multisoal (Opsional) -->
                <div class="pt-3 border-t border-neutral-100 dark:border-neutral-800 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="wacana_id" class="block text-xs font-bold uppercase tracking-wider text-sky-900 dark:text-sky-200">
                            Wacana Terpadu Multisoal (Opsional)
                        </label>
                        <button
                            type="button"
                            wire:click="openWacanaModal"
                            class="px-2.5 py-1 rounded bg-sky-50 dark:bg-sky-950/60 hover:bg-sky-100 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 text-xs font-semibold cursor-pointer transition"
                        >
                            + Buat Wacana Baru
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                        <div class="{{ $wacana_id ? 'sm:col-span-9' : 'sm:col-span-12' }}">
                            <select
                                id="wacana_id"
                                wire:model.live="wacana_id"
                                class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-primary"
                            >
                                <option value="">-- Soal Mandiri (Tanpa Wacana Induk) --</option>
                                @foreach ($wacanas as $w)
                                    <option value="{{ $w->id }}">{{ $w->judul }} ({{ $w->soals()->count() }} soal)</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($wacana_id)
                            <div class="sm:col-span-3">
                                <input
                                    type="number"
                                    min="1"
                                    wire:model="wacana_urutan"
                                    title="Urutan soal di dalam wacana"
                                    placeholder="Urutan"
                                    class="w-full px-2.5 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                />
                            </div>
                        @endif
                    </div>
                    @if ($selectedWacana)
                        <p class="text-[11px] text-sky-800 dark:text-sky-300 bg-sky-50/70 dark:bg-sky-950/30 px-2.5 py-1.5 rounded border border-sky-200/80 dark:border-sky-800">
                            Terhubung ke wacana <strong>{{ $selectedWacana->judul }}</strong> (Urutan #{{ $wacana_urutan ?: 1 }}). Saat ujian, panel wacana akan ditampilkan terpadu dengan butir soal ini.
                        </p>
                    @endif
                </div>
            </div>

            <!-- Konfigurasi Soal Dinamis (Angka Berbeda per Siswa) -->
            <div class="bg-white dark:bg-neutral-900 border border-indigo-200 dark:border-indigo-900 rounded-lg p-5 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <input
                                type="checkbox"
                                id="is_dynamic_toggle"
                                wire:model.live="is_dynamic"
                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 rounded border-neutral-300 cursor-pointer"
                            />
                            <label for="is_dynamic_toggle" class="text-sm font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-200 cursor-pointer">
                                Soal Dinamis (Angka Berbeda per Siswa)
                            </label>
                        </div>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">
                            Gunakan variabel <code>@{{a}}</code> atau rumus <code>@{{a + b}}</code> di pertanyaan, opsi, dan kunci jawaban agar tiap siswa mendapat angka unik.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="loadDynamicExample"
                        class="px-2.5 py-1.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 text-xs font-semibold cursor-pointer transition"
                    >
                        Muat Contoh Soal
                    </button>
                </div>

                @error('dynamicConfig')
                    <div class="p-3 rounded-lg bg-danger-50 dark:bg-danger-950/50 border border-danger-300 dark:border-danger-800 text-xs text-danger-800 dark:text-danger-200 font-medium">
                        {{ $message }}
                    </div>
                @enderror

                @if ($is_dynamic)
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                                Daftar Variabel Parameter
                            </span>
                            <button
                                type="button"
                                wire:click="addDynamicVariable"
                                class="text-xs font-semibold text-indigo-700 dark:text-indigo-400 hover:underline cursor-pointer"
                            >
                                + Tambah Variabel
                            </button>
                        </div>

                        <div class="space-y-2">
                            @foreach ($dynamicVariables as $vIndex => $var)
                                <div wire:key="dyn-var-{{ $vIndex }}" class="grid grid-cols-12 gap-2 items-end p-2.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700">
                                    <div class="col-span-3 sm:col-span-2">
                                        <label class="block text-[10px] font-bold text-neutral-500 uppercase mb-1">Nama</label>
                                        <input
                                            type="text"
                                            wire:model.live.debounce.400ms="dynamicVariables.{{ $vIndex }}.name"
                                            placeholder="a"
                                            class="w-full px-2 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs font-mono font-bold bg-white dark:bg-neutral-900"
                                        />
                                    </div>
                                    <div class="col-span-4 sm:col-span-3">
                                        <label class="block text-[10px] font-bold text-neutral-500 uppercase mb-1">Tipe</label>
                                        <select
                                            wire:model.live="dynamicVariables.{{ $vIndex }}.type"
                                            class="w-full px-2 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                        >
                                            <option value="int">Bilangan Bulat</option>
                                            <option value="decimal">Desimal</option>
                                            <option value="choice">Daftar Pilihan</option>
                                        </select>
                                    </div>
                                    @if (($var['type'] ?? 'int') === 'choice')
                                        <div class="col-span-4 sm:col-span-6">
                                            <label class="block text-[10px] font-bold text-neutral-500 uppercase mb-1">Nilai (pisah koma)</label>
                                            <input
                                                type="text"
                                                wire:model.live.debounce.400ms="dynamicVariables.{{ $vIndex }}.options"
                                                placeholder="2, 4, 6, 8"
                                                class="w-full px-2 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                            />
                                        </div>
                                    @else
                                        <div class="col-span-2">
                                            <label class="block text-[10px] font-bold text-neutral-500 uppercase mb-1">Min</label>
                                            <input
                                                type="number"
                                                step="any"
                                                wire:model.live.debounce.400ms="dynamicVariables.{{ $vIndex }}.min"
                                                class="w-full px-2 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                            />
                                        </div>
                                        <div class="col-span-2">
                                            <label class="block text-[10px] font-bold text-neutral-500 uppercase mb-1">Max</label>
                                            <input
                                                type="number"
                                                step="any"
                                                wire:model.live.debounce.400ms="dynamicVariables.{{ $vIndex }}.max"
                                                class="w-full px-2 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                            />
                                        </div>
                                        <div class="col-span-2 sm:col-span-2">
                                            <label class="block text-[10px] font-bold text-neutral-500 uppercase mb-1">Step</label>
                                            <input
                                                type="number"
                                                step="any"
                                                wire:model.live.debounce.400ms="dynamicVariables.{{ $vIndex }}.step"
                                                class="w-full px-2 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                            />
                                        </div>
                                    @endif
                                    <div class="col-span-1 flex justify-end pb-1">
                                        @if (count($dynamicVariables) > 1)
                                            <button
                                                type="button"
                                                wire:click="removeDynamicVariable({{ $vIndex }})"
                                                class="text-neutral-400 hover:text-danger cursor-pointer"
                                                title="Hapus Variabel"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                                    Syarat Batasan (Opsional, pisah koma)
                                </label>
                                <input
                                    type="text"
                                    wire:model.live.debounce.400ms="dynamicConstraints"
                                    placeholder="Contoh: a != b, a + b > 5"
                                    class="w-full px-3 py-1.5 rounded-md border border-neutral-300 dark:border-neutral-700 text-xs font-mono bg-white dark:bg-neutral-900"
                                />
                            </div>
                            @if ($tipe === 'isian_singkat')
                                <div>
                                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                                        Toleransi Angka Desimal (±)
                                    </label>
                                    <input
                                        type="number"
                                        step="any"
                                        min="0"
                                        wire:model="dynamicTolerance"
                                        placeholder="0.01"
                                        class="w-full px-3 py-1.5 rounded-md border border-neutral-300 dark:border-neutral-700 text-xs font-mono bg-white dark:bg-neutral-900"
                                    />
                                </div>
                            @endif
                        </div>

                        @if (count($dynamicVariables) > 0)
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[11px] font-bold text-indigo-800 dark:text-indigo-300 mr-1">
                                    Sisipkan Variabel Cepat:
                                </span>
                                @foreach ($dynamicVariables as $var)
                                    @php
                                        $vName = trim((string) ($var['name'] ?? ''));
                                        $vToken = '{' . '{' . $vName . '}' . '}';
                                    @endphp
                                    @if ($vName !== '' && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $vName))
                                        <button
                                            type="button"
                                            @click="insertChar('{{ $vToken }}')"
                                            class="px-2 py-0.5 rounded bg-indigo-100 hover:bg-indigo-200 dark:bg-indigo-900/60 dark:hover:bg-indigo-800 text-indigo-900 dark:text-indigo-200 text-xs font-mono font-bold border border-indigo-300 dark:border-indigo-700 cursor-pointer transition"
                                            title="Sisipkan ke kolom yang sedang aktif"
                                        >
                                            {{ $vToken }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        <!-- Panduan Cara Penggunaan Soal Dinamis -->
                        <div x-data="{ showGuide: true }" class="rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50/70 dark:bg-indigo-950/30 overflow-hidden">
                            <button
                                type="button"
                                @click="showGuide = !showGuide"
                                class="w-full px-3.5 py-2.5 flex items-center justify-between text-left text-xs font-bold text-indigo-900 dark:text-indigo-200 hover:bg-indigo-100/60 dark:hover:bg-indigo-900/30 cursor-pointer transition"
                            >
                                <span>Panduan Cara Penggunaan Soal Dinamis</span>
                                <span class="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300" x-text="showGuide ? 'Sembunyikan ▲' : 'Tampilkan ▼'"></span>
                            </button>

                            <div x-show="showGuide" class="px-3.5 pb-3.5 pt-1 text-[11px] text-indigo-950 dark:text-indigo-100 space-y-2 border-t border-indigo-200/70 dark:border-indigo-800/70">
                                <ol class="list-decimal list-inside space-y-1.5 leading-relaxed">
                                    <li>
                                        <strong>Definisikan Variabel:</strong> Tentukan nama (mis. <code>a</code>, <code>b</code>), tipe (<em>Bilangan Bulat</em>, <em>Desimal</em>, atau <em>Daftar Pilihan</em> seperti <code>30, 45, 60</code>), batas <em>Min/Max</em>, serta syarat opsional seperti <code>a != b</code> atau <code>a &gt; b</code>.
                                    </li>
                                    <li>
                                        <strong>Tulis Template di Pertanyaan:</strong> Gunakan tanda kurung kurawal ganda <code>@{{ ... }}</code>. Contoh teks biasa: <code>Hitung hasil @{{a}} &times; @{{b}}</code>. Contoh rumus KaTeX pecahan: <code>$\frac{ @{{a}} }{ @{{b}} }$</code>.
                                    </li>
                                    <li>
                                        <strong>Opsi / Kunci Jawaban:</strong>
                                        <ul class="list-disc list-inside pl-4 mt-0.5 space-y-0.5">
                                            <li><strong>Pilihan Ganda:</strong> Isi teks opsi dengan rumus, mis. Kunci: <code>@{{a * b}}</code> dan pengecoh: <code>@{{a + b}}</code>, <code>@{{2 * (a + b)}}</code>. Sistem otomatis mencegah opsi bernilai kembar.</li>
                                            <li><strong>Isian Singkat:</strong> Isi rumus pada kolom <em>Kunci Jawaban Singkat</em> (mis. <code>@{{round(a / b, 2)}}</code>). Siswa dapat menjawab dengan koma <code>,</code> maupun titik <code>.</code> sesuai toleransi desimal.</li>
                                            <li><strong>Tips Pembagian / Akar Bulat:</strong> Acak angka hasilnya dulu (<code>x</code> dan <code>a</code>), lalu tampilkan soal persamaan <code>$@{{a}}x = @{{a * x}}$</code> dengan kunci <code>@{{x}}</code>.</li>
                                        </ul>
                                    </li>
                                    <li>
                                        <strong>Uji Sebelum Simpan:</strong> Klik tombol <strong>Acak Sampel</strong> di panel <em>Pratinjau KaTeX Real-Time</em> (kanan) untuk memastikan angka dan tampilan rumus sudah rapi.
                                    </li>
                                </ol>
                                <div class="pt-1 border-t border-indigo-200/60 dark:border-indigo-800/60 text-indigo-800 dark:text-indigo-300">
                                    <strong>Operator &amp; Fungsi:</strong>
                                    <code>+</code> <code>-</code> <code>*</code> <code>/</code> <code>%</code> <code>^</code>,
                                    <code>sqrt()</code>, <code>abs()</code>, <code>round(x, 2)</code>, <code>floor()</code>, <code>ceil()</code>, <code>gcd(a, b)</code>, <code>lcm(a, b)</code>, <code>sin_deg()</code>, <code>cos_deg()</code>, <code>tan_deg()</code>, <code>min()</code>, <code>max()</code>.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Konten Pertanyaan & Rumus LaTeX -->
            <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2 border-b border-neutral-100 pb-2">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900">
                        Pertanyaan Soal
                    </h3>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="toggleSmartPaste"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold border transition cursor-pointer {{ $isSmartPasteOpen ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100' }}"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span>Copas 1 Soal dari Word</span>
                        </button>
                        <span class="text-xs text-neutral-500">Mendukung formula KaTeX &amp; mhchem</span>
                    </div>
                </div>

                @if ($isSmartPasteOpen)
                    <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 rounded-lg space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                Smart Paste 1 Soal Lengkap (Pertanyaan + Opsi A&ndash;E + Kunci)
                            </span>
                            <button type="button" wire:click="toggleSmartPaste" class="text-xs text-neutral-500 hover:text-neutral-800 cursor-pointer">Tutup</button>
                        </div>
                        <textarea
                            wire:model="smartPasteText"
                            rows="6"
                            placeholder="Tempel 1 blok soal dari Word di sini, contoh:&#10;1. Hasil dari 2 + 3 x 4 adalah ...&#10;A. 20&#10;B. 14&#10;C. 24&#10;D. 10&#10;Kunci: B"
                            class="w-full px-3 py-2 rounded-md border border-emerald-300 text-xs font-mono bg-white text-neutral-900 focus:outline-none focus:ring-1 focus:ring-emerald-600"
                        ></textarea>
                        @error('smartPasteText') <p class="text-xs text-danger-600">{{ $message }}</p> @enderror
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] text-emerald-800 dark:text-emerald-300">Otomatis memisahkan Pertanyaan, Opsi A&ndash;E, dan menandai Kunci Jawaban.</span>
                            <button
                                type="button"
                                wire:click="applySmartPaste"
                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-md transition cursor-pointer"
                            >
                                Terapkan ke Form
                            </button>
                        </div>
                    </div>
                @endif

                <!-- Bilah Pintas Karakter Cepat Multi-Bahasa & Rumus Sains -->
                <div class="p-3 bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700 rounded-lg space-y-2">
                    <div class="flex items-center justify-between flex-wrap gap-2 border-b border-neutral-200 dark:border-neutral-700 pb-2">
                        <span class="text-[11px] font-bold text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">Sisipkan Karakter & Simbol Cepat:</span>
                        <!-- Tab Selector Kategori Karakter -->
                        <div class="inline-flex rounded-md shadow-2xs p-0.5 bg-neutral-200 dark:bg-neutral-700 text-xs">
                            <button
                                type="button"
                                @click="activeCharCategory = 'math'"
                                :class="activeCharCategory === 'math' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded transition cursor-pointer"
                            >
                                📐 Sains / KaTeX
                            </button>
                            @if (\App\Models\MataPelajaran::isModuleEnabled('DEU'))
                            <button
                                type="button"
                                @click="activeCharCategory = 'de'"
                                :class="activeCharCategory === 'de' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded transition cursor-pointer flex items-center gap-1"
                            >
                                <span>🇩🇪</span> Deutsch
                            </button>
                            @endif
                            @if (\App\Models\MataPelajaran::isModuleEnabled('FRA'))
                            <button
                                type="button"
                                @click="activeCharCategory = 'fr'"
                                :class="activeCharCategory === 'fr' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded transition cursor-pointer flex items-center gap-1"
                            >
                                <span>🇫🇷</span> Français
                            </button>
                            @endif
                            @if (\App\Models\MataPelajaran::isModuleEnabled('JAW'))
                            <button
                                type="button"
                                @click="activeCharCategory = 'jv'"
                                :class="activeCharCategory === 'jv' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded transition cursor-pointer flex items-center gap-1 font-semibold"
                            >
                                <span>ꦗ</span> Basa Jawa
                            </button>
                            @endif
                            @if (\App\Models\MataPelajaran::isModuleEnabled('ARB'))
                            <button
                                type="button"
                                @click="activeCharCategory = 'ar'"
                                :class="activeCharCategory === 'ar' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded transition cursor-pointer flex items-center gap-1"
                            >
                                <span>🕌</span> Arab / PAI
                            </button>
                            @endif
                            @if (\App\Models\MataPelajaran::isModuleEnabled('JPN'))
                            <button
                                type="button"
                                @click="activeCharCategory = 'ja'"
                                :class="activeCharCategory === 'ja' ? 'bg-white dark:bg-neutral-900 text-primary font-bold shadow-2xs' : 'text-neutral-600 dark:text-neutral-300 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded transition cursor-pointer flex items-center gap-1 font-semibold"
                            >
                                <span>🇯🇵</span> 日本語
                            </button>
                            @endif
                        </div>
                    </div>

                    <!-- Panel Sains / KaTeX -->
                    <div x-show="activeCharCategory === 'math'" class="flex flex-wrap gap-1.5 text-xs">
                        <button type="button" @click="insertChar(' $x^2$ ')" class="char-btn">$x^2$</button>
                        <button type="button" @click="insertChar(' $\\frac{a}{b}$ ')" class="char-btn">$\frac{a}{b}$</button>
                        <button type="button" @click="insertChar(' $\\sqrt{x}$ ')" class="char-btn">$\sqrt{x}$</button>
                        <button type="button" @click="insertChar(' $\\int_{a}^{b} f(x) \\, dx$ ')" class="char-btn">$\int$ Integral</button>
                        <button type="button" @click="insertChar(' $\\Delta t$ ')" class="char-btn">$\Delta$</button>
                        <button type="button" @click="insertChar(' $\\vec{F} = m \\cdot \\vec{a}$ ')" class="char-btn">Vektor $\vec{F}$</button>
                        <button type="button" @click="insertChar(' $\\pm$ ')" class="char-btn">&plusmn;</button>
                        <button type="button" @click="insertChar(' $\\le$ ')" class="char-btn">&le;</button>
                        <button type="button" @click="insertChar(' $\\ge$ ')" class="char-btn">&ge;</button>
                        <button type="button" @click="insertChar(' $\\alpha$ ')" class="char-btn">&alpha;</button>
                        <button type="button" @click="insertChar(' $\\beta$ ')" class="char-btn">&beta;</button>
                        <button type="button" @click="insertChar(' $\\pi$ ')" class="char-btn">&pi;</button>
                        <button type="button" @click="insertChar(' $\\infty$ ')" class="char-btn">&infin;</button>
                        <button type="button" @click="insertChar(' $\\ce{H2SO4}$ ')" class="char-btn text-accent font-medium bg-accent-50/50">$\ce{H2SO4}$</button>
                        <button type="button" @click="insertChar(' $\\ce{2H2 + O2 -> 2H2O}$ ')" class="char-btn text-accent font-medium bg-accent-50/50">$\ce{Reaksi}$</button>
                    </div>

                    <!-- Panel Bahasa Prancis (Français) -->
                    @if (\App\Models\MataPelajaran::isModuleEnabled('FRA'))
                    <div x-show="activeCharCategory === 'fr'" class="space-y-1.5 text-xs" style="display: none;">
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Vokal Aksen:</span>
                            <button type="button" @click="insertChar('é')" class="char-btn" title="e aksen akut">é</button>
                            <button type="button" @click="insertChar('è')" class="char-btn" title="e aksen grave">è</button>
                            <button type="button" @click="insertChar('ê')" class="char-btn" title="e sirkumfleks">ê</button>
                            <button type="button" @click="insertChar('ë')" class="char-btn" title="e trema">ë</button>
                            <button type="button" @click="insertChar('à')" class="char-btn" title="a aksen grave">à</button>
                            <button type="button" @click="insertChar('â')" class="char-btn" title="a sirkumfleks">â</button>
                            <button type="button" @click="insertChar('î')" class="char-btn" title="i sirkumfleks">î</button>
                            <button type="button" @click="insertChar('ï')" class="char-btn" title="i trema">ï</button>
                            <button type="button" @click="insertChar('ô')" class="char-btn" title="o sirkumfleks">ô</button>
                            <button type="button" @click="insertChar('ù')" class="char-btn" title="u aksen grave">ù</button>
                            <button type="button" @click="insertChar('û')" class="char-btn" title="u sirkumfleks">û</button>
                            <button type="button" @click="insertChar('ü')" class="char-btn" title="u trema">ü</button>
                            <button type="button" @click="insertChar('ÿ')" class="char-btn" title="y trema">ÿ</button>
                            <button type="button" @click="insertChar('ç')" class="char-btn" title="c cedille">ç</button>
                            <button type="button" @click="insertChar('œ')" class="char-btn" title="o-e bersambung">œ</button>
                            <button type="button" @click="insertChar('æ')" class="char-btn" title="a-e bersambung">æ</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Kapital & Tanda:</span>
                            <button type="button" @click="insertChar('É')" class="char-btn font-bold">É</button>
                            <button type="button" @click="insertChar('È')" class="char-btn font-bold">È</button>
                            <button type="button" @click="insertChar('Ê')" class="char-btn font-bold">Ê</button>
                            <button type="button" @click="insertChar('À')" class="char-btn font-bold">À</button>
                            <button type="button" @click="insertChar('Â')" class="char-btn font-bold">Â</button>
                            <button type="button" @click="insertChar('Ô')" class="char-btn font-bold">Ô</button>
                            <button type="button" @click="insertChar('Ù')" class="char-btn font-bold">Ù</button>
                            <button type="button" @click="insertChar('Ç')" class="char-btn font-bold">Ç</button>
                            <button type="button" @click="insertChar('Œ')" class="char-btn font-bold">Œ</button>
                            <button type="button" @click="insertChar('« ')" class="char-btn" title="Kutip buka Prancis">&laquo;</button>
                            <button type="button" @click="insertChar(' »')" class="char-btn" title="Kutip tutup Prancis">&raquo;</button>
                            <button type="button" @click="insertChar('€')" class="char-btn font-bold" title="Euro">&euro;</button>
                        </div>
                    </div>
                    @endif

                    <!-- Panel Bahasa Jerman (Deutsch) -->
                    @if (\App\Models\MataPelajaran::isModuleEnabled('DEU'))
                    <div x-show="activeCharCategory === 'de'" class="space-y-2 text-xs" style="display: none;">
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Umlaut & Eszett:</span>
                            <button type="button" @click="insertChar('ä')" class="char-btn font-semibold" title="a-umlaut">ä</button>
                            <button type="button" @click="insertChar('ö')" class="char-btn font-semibold" title="o-umlaut">ö</button>
                            <button type="button" @click="insertChar('ü')" class="char-btn font-semibold" title="u-umlaut">ü</button>
                            <button type="button" @click="insertChar('ß')" class="char-btn font-semibold" title="Eszett / Scharfes S">ß</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Kapital & Tanda Baca Jerman:</span>
                            <button type="button" @click="insertChar('Ä')" class="char-btn font-bold" title="A-Umlaut Kapital">Ä</button>
                            <button type="button" @click="insertChar('Ö')" class="char-btn font-bold" title="O-Umlaut Kapital">Ö</button>
                            <button type="button" @click="insertChar('Ü')" class="char-btn font-bold" title="U-Umlaut Kapital">Ü</button>
                            <button type="button" @click="insertChar('ẞ')" class="char-btn font-bold" title="Großes Eszett">ẞ</button>
                            <button type="button" @click="insertChar('„')" class="char-btn font-bold" title="Anführungszeichen unten">„</button>
                            <button type="button" @click="insertChar('“')" class="char-btn font-bold" title="Anführungszeichen oben">“</button>
                            <button type="button" @click="insertChar('»')" class="char-btn font-bold" title="Guillemet rechts">»</button>
                            <button type="button" @click="insertChar('«')" class="char-btn font-bold" title="Guillemet links">«</button>
                            <button type="button" @click="insertChar('€')" class="char-btn font-bold" title="Euro">&euro;</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Artikel & Partikel:</span>
                            <button type="button" @click="insertChar('der ')" class="char-btn text-xs">der</button>
                            <button type="button" @click="insertChar('die ')" class="char-btn text-xs">die</button>
                            <button type="button" @click="insertChar('das ')" class="char-btn text-xs">das</button>
                            <button type="button" @click="insertChar('ein ')" class="char-btn text-xs">ein</button>
                            <button type="button" @click="insertChar('eine ')" class="char-btn text-xs">eine</button>
                            <button type="button" @click="insertChar('nicht ')" class="char-btn text-xs">nicht</button>
                            <button type="button" @click="insertChar('kein ')" class="char-btn text-xs">kein</button>
                        </div>
                    </div>
                    @endif

                    <!-- Panel Basa Jawa & Aksara Jawa -->
                    @if (\App\Models\MataPelajaran::isModuleEnabled('JAW'))
                    <div x-show="activeCharCategory === 'jv'" class="space-y-2 text-xs" style="display: none;">
                        <!-- Aksara Carakan / Nglegena -->
                        <div>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase block mb-1">Aksara Nglegena (Carakan 20):</span>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" @click="insertChar('ꦲ')" class="char-btn char-btn-javanese" title="Ha">ꦲ</button>
                                <button type="button" @click="insertChar('ꦤ')" class="char-btn char-btn-javanese" title="Na">ꦤ</button>
                                <button type="button" @click="insertChar('ꦕ')" class="char-btn char-btn-javanese" title="Ca">ꦕ</button>
                                <button type="button" @click="insertChar('ꦫ')" class="char-btn char-btn-javanese" title="Ra">ꦫ</button>
                                <button type="button" @click="insertChar('ꦏ')" class="char-btn char-btn-javanese" title="Ka">ꦏ</button>
                                <button type="button" @click="insertChar('ꦢ')" class="char-btn char-btn-javanese" title="Da">ꦢ</button>
                                <button type="button" @click="insertChar('ꦠ')" class="char-btn char-btn-javanese" title="Ta">ꦠ</button>
                                <button type="button" @click="insertChar('ꦱ')" class="char-btn char-btn-javanese" title="Sa">ꦱ</button>
                                <button type="button" @click="insertChar('ꦮ')" class="char-btn char-btn-javanese" title="Wa">ꦮ</button>
                                <button type="button" @click="insertChar('ꦭ')" class="char-btn char-btn-javanese" title="La">ꦭ</button>
                                <button type="button" @click="insertChar('ꦥ')" class="char-btn char-btn-javanese" title="Pa">ꦥ</button>
                                <button type="button" @click="insertChar('ꦝ')" class="char-btn char-btn-javanese" title="Dha">ꦝ</button>
                                <button type="button" @click="insertChar('ꦪ')" class="char-btn char-btn-javanese" title="Ya">ꦪ</button>
                                <button type="button" @click="insertChar('ꦚ')" class="char-btn char-btn-javanese" title="Nya">ꦚ</button>
                                <button type="button" @click="insertChar('ꦩ')" class="char-btn char-btn-javanese" title="Ma">ꦩ</button>
                                <button type="button" @click="insertChar('ꦒ')" class="char-btn char-btn-javanese" title="Ga">ꦒ</button>
                                <button type="button" @click="insertChar('ꦧ')" class="char-btn char-btn-javanese" title="Ba">ꦧ</button>
                                <button type="button" @click="insertChar('ꦛ')" class="char-btn char-btn-javanese" title="Tha">ꦛ</button>
                                <button type="button" @click="insertChar('ꦔ')" class="char-btn char-btn-javanese" title="Nga">ꦔ</button>
                            </div>
                        </div>

                        <!-- Sandhangan Swara, Panyigeg & Wyanjana -->
                        <div>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase block mb-1">Sandhangan & Pasangan:</span>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" @click="insertChar('ꦶ')" class="char-btn char-btn-javanese" title="Wulu (Swara i)">◌ꦶ (i)</button>
                                <button type="button" @click="insertChar('ꦸ')" class="char-btn char-btn-javanese" title="Suku (Swara u)">◌ꦸ (u)</button>
                                <button type="button" @click="insertChar('ꦺ')" class="char-btn char-btn-javanese" title="Taling (Swara é)">ꦺ◌ (é)</button>
                                <button type="button" @click="insertChar('ꦼ')" class="char-btn char-btn-javanese" title="Pepet (Swara e)">◌ꦼ (e)</button>
                                <button type="button" @click="insertChar('ꦺꦴ')" class="char-btn char-btn-javanese" title="Taling Tarung (Swara o)">ꦺ◌ꦴ (o)</button>
                                <button type="button" @click="insertChar('ꦂ')" class="char-btn char-btn-javanese" title="Layar (Sigeg r)">◌ꦂ (r)</button>
                                <button type="button" @click="insertChar('ꦃ')" class="char-btn char-btn-javanese" title="Wignyan (Sigeg h)">◌ꦃ (h)</button>
                                <button type="button" @click="insertChar('ꦁ')" class="char-btn char-btn-javanese" title="Cecak (Sigeg ng)">◌ꦁ (ng)</button>
                                <button type="button" @click="insertChar('꧀')" class="char-btn char-btn-javanese bg-amber-50" title="Pangkon / Paten">◌꧀ (paten)</button>
                                <button type="button" @click="insertChar('ꦿ')" class="char-btn char-btn-javanese" title="Cakra (-ra)">◌ꦿ (kra)</button>
                                <button type="button" @click="insertChar('ꦽ')" class="char-btn char-btn-javanese" title="Keret (-re)">◌ꦽ (kre)</button>
                                <button type="button" @click="insertChar('ꦾ')" class="char-btn char-btn-javanese" title="Pengkal (-ya)">◌ꦾ (kya)</button>
                            </div>
                        </div>

                        <!-- Tanda Baca, Angka & Diakritik Latin Jawa -->
                        <div class="flex flex-wrap items-center gap-1 pt-1 border-t border-neutral-200 dark:border-neutral-700">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Tanda & Latin Jawa:</span>
                            <button type="button" @click="insertChar('꧈ ')" class="char-btn char-btn-javanese" title="Pada Lingsa (Koma)">꧈</button>
                            <button type="button" @click="insertChar('꧉ ')" class="char-btn char-btn-javanese" title="Pada Lungsi (Titik)">꧉</button>
                            <button type="button" @click="insertChar('꧋ ')" class="char-btn char-btn-javanese" title="Pada Adeg-adeg">꧋</button>
                            <button type="button" @click="insertChar('é')" class="char-btn font-bold" title="e taling jejeg/miring">é</button>
                            <button type="button" @click="insertChar('è')" class="char-btn font-bold" title="e taling bukaan">è</button>
                            <button type="button" @click="insertChar('ê')" class="char-btn font-bold" title="e pepet">ê</button>
                            <button type="button" @click="insertChar('å')" class="char-btn font-bold" title="a jejeg">å</button>
                            <button type="button" @click="insertChar('th')" class="char-btn">th</button>
                            <button type="button" @click="insertChar('dh')" class="char-btn">dh</button>
                            <button type="button" @click="insertChar('ng')" class="char-btn">ng</button>
                            <button type="button" @click="insertChar('ny')" class="char-btn">ny</button>
                        </div>
                    </div>
                    @endif

                    <!-- Panel Arab & PAI -->
                    @if (\App\Models\MataPelajaran::isModuleEnabled('ARB'))
                    <div x-show="activeCharCategory === 'ar'" class="flex flex-wrap items-center gap-1.5 text-sm" style="display: none;" dir="rtl">
                        <button type="button" @click="insertChar('ـَ')" class="char-btn font-bold" title="Fathah">ـَ</button>
                        <button type="button" @click="insertChar('ـِ')" class="char-btn font-bold" title="Kasrah">ـِ</button>
                        <button type="button" @click="insertChar('ـُ')" class="char-btn font-bold" title="Dhommah">ـُ</button>
                        <button type="button" @click="insertChar('ـً')" class="char-btn font-bold" title="Tanwin Fathah">ـً</button>
                        <button type="button" @click="insertChar('ـٍ')" class="char-btn font-bold" title="Tanwin Kasrah">ـٍ</button>
                        <button type="button" @click="insertChar('ـٌ')" class="char-btn font-bold" title="Tanwin Dhommah">ـٌ</button>
                        <button type="button" @click="insertChar('ـّ')" class="char-btn font-bold" title="Tasydid">ـّ</button>
                        <button type="button" @click="insertChar('ـْ')" class="char-btn font-bold" title="Sukun">ـْ</button>
                        <button type="button" @click="insertChar('« ')" class="char-btn">«</button>
                        <button type="button" @click="insertChar(' »')" class="char-btn">»</button>
                        <button type="button" @click="insertChar('ﷺ')" class="char-btn" title="Shalallahu Alaihi Wasallam">ﷺ</button>
                        <button type="button" @click="insertChar('ﷻ')" class="char-btn" title="Jalla Jalaluh">ﷻ</button>
                        <button type="button" @click="insertChar('﷽')" class="char-btn text-xs font-bold" title="Basmalah">﷽</button>
                    </div>
                    @endif

                    <!-- Panel Bahasa Jepang (日本語 - Hiragana, Katakana, Furigana & Tanda Baca) -->
                    @if (\App\Models\MataPelajaran::isModuleEnabled('JPN'))
                    <div x-show="activeCharCategory === 'ja'" class="space-y-2 text-xs" style="display: none;">
                        <!-- Sub-baris Furigana & Tanda Baca Jepang -->
                        <div class="flex flex-wrap items-center gap-1.5 pb-1 border-b border-neutral-100 dark:border-neutral-800">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Furigana / Format:</span>
                            <button type="button" @click="insertChar('<ruby>漢字<rt>かんじ</rt></ruby>')" class="char-btn text-xs font-bold text-primary px-2" title="Format Furigana (Ruby)">
                                &lt;ruby&gt;漢字&lt;rt&gt;かんじ&lt;/rt&gt;&lt;/ruby&gt;
                            </button>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase ml-2 mr-1">Tanda Baca:</span>
                            <button type="button" @click="insertChar('「')" class="char-btn font-bold" title="Kagikakko buka">「</button>
                            <button type="button" @click="insertChar('」')" class="char-btn font-bold" title="Kagikakko tutup">」</button>
                            <button type="button" @click="insertChar('『')" class="char-btn font-bold" title="Futatsu-kagikakko buka">『</button>
                            <button type="button" @click="insertChar('』')" class="char-btn font-bold" title="Futatsu-kagikakko tutup">』</button>
                            <button type="button" @click="insertChar('、')" class="char-btn font-bold" title="Touten (Koma)">、</button>
                            <button type="button" @click="insertChar('。')" class="char-btn font-bold" title="Kuten (Titik)">。</button>
                            <button type="button" @click="insertChar('ー')" class="char-btn font-bold" title="Chouonpu (Vokal panjang)">ー</button>
                            <button type="button" @click="insertChar('〜')" class="char-btn font-bold" title="Nami-dash">〜</button>
                            <button type="button" @click="insertChar('¥')" class="char-btn font-bold" title="Yen">¥</button>
                        </div>

                        <!-- Sub-baris Hiragana Dasar -->
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Hiragana:</span>
                            <button type="button" @click="insertChar('あ')" class="char-btn">あ</button>
                            <button type="button" @click="insertChar('い')" class="char-btn">い</button>
                            <button type="button" @click="insertChar('う')" class="char-btn">う</button>
                            <button type="button" @click="insertChar('え')" class="char-btn">え</button>
                            <button type="button" @click="insertChar('お')" class="char-btn">お</button>
                            <button type="button" @click="insertChar('か')" class="char-btn">か</button>
                            <button type="button" @click="insertChar('き')" class="char-btn">き</button>
                            <button type="button" @click="insertChar('く')" class="char-btn">く</button>
                            <button type="button" @click="insertChar('け')" class="char-btn">け</button>
                            <button type="button" @click="insertChar('こ')" class="char-btn">こ</button>
                            <button type="button" @click="insertChar('さ')" class="char-btn">さ</button>
                            <button type="button" @click="insertChar('し')" class="char-btn">し</button>
                            <button type="button" @click="insertChar('す')" class="char-btn">す</button>
                            <button type="button" @click="insertChar('せ')" class="char-btn">せ</button>
                            <button type="button" @click="insertChar('そ')" class="char-btn">そ</button>
                            <button type="button" @click="insertChar('た')" class="char-btn">た</button>
                            <button type="button" @click="insertChar('ち')" class="char-btn">ち</button>
                            <button type="button" @click="insertChar('つ')" class="char-btn">つ</button>
                            <button type="button" @click="insertChar('て')" class="char-btn">て</button>
                            <button type="button" @click="insertChar('と')" class="char-btn">と</button>
                            <button type="button" @click="insertChar('な')" class="char-btn">な</button>
                            <button type="button" @click="insertChar('に')" class="char-btn">に</button>
                            <button type="button" @click="insertChar('ぬ')" class="char-btn">ぬ</button>
                            <button type="button" @click="insertChar('ね')" class="char-btn">ね</button>
                            <button type="button" @click="insertChar('の')" class="char-btn">の</button>
                            <button type="button" @click="insertChar('は')" class="char-btn">は</button>
                            <button type="button" @click="insertChar('ひ')" class="char-btn">ひ</button>
                            <button type="button" @click="insertChar('ふ')" class="char-btn">ふ</button>
                            <button type="button" @click="insertChar('へ')" class="char-btn">へ</button>
                            <button type="button" @click="insertChar('ほ')" class="char-btn">ほ</button>
                            <button type="button" @click="insertChar('ま')" class="char-btn">ま</button>
                            <button type="button" @click="insertChar('み')" class="char-btn">み</button>
                            <button type="button" @click="insertChar('む')" class="char-btn">む</button>
                            <button type="button" @click="insertChar('め')" class="char-btn">め</button>
                            <button type="button" @click="insertChar('も')" class="char-btn">も</button>
                            <button type="button" @click="insertChar('や')" class="char-btn">や</button>
                            <button type="button" @click="insertChar('ゆ')" class="char-btn">ゆ</button>
                            <button type="button" @click="insertChar('よ')" class="char-btn">よ</button>
                            <button type="button" @click="insertChar('ら')" class="char-btn">ら</button>
                            <button type="button" @click="insertChar('り')" class="char-btn">り</button>
                            <button type="button" @click="insertChar('る')" class="char-btn">る</button>
                            <button type="button" @click="insertChar('れ')" class="char-btn">れ</button>
                            <button type="button" @click="insertChar('ろ')" class="char-btn">ろ</button>
                            <button type="button" @click="insertChar('わ')" class="char-btn">わ</button>
                            <button type="button" @click="insertChar('を')" class="char-btn">を</button>
                            <button type="button" @click="insertChar('ん')" class="char-btn">ん</button>
                            <button type="button" @click="insertChar('っ')" class="char-btn font-bold" title="Sokuon (tsu kecil)">っ</button>
                        </div>

                        <!-- Sub-baris Katakana & Partikel Populer -->
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-bold text-neutral-400 uppercase mr-1">Katakana:</span>
                            <button type="button" @click="insertChar('ア')" class="char-btn">ア</button>
                            <button type="button" @click="insertChar('イ')" class="char-btn">イ</button>
                            <button type="button" @click="insertChar('ウ')" class="char-btn">ウ</button>
                            <button type="button" @click="insertChar('エ')" class="char-btn">エ</button>
                            <button type="button" @click="insertChar('オ')" class="char-btn">オ</button>
                            <button type="button" @click="insertChar('カ')" class="char-btn">カ</button>
                            <button type="button" @click="insertChar('サ')" class="char-btn">サ</button>
                            <button type="button" @click="insertChar('タ')" class="char-btn">タ</button>
                            <button type="button" @click="insertChar('ナ')" class="char-btn">ナ</button>
                            <button type="button" @click="insertChar('ハ')" class="char-btn">ハ</button>
                            <button type="button" @click="insertChar('マ')" class="char-btn">マ</button>
                            <button type="button" @click="insertChar('ヤ')" class="char-btn">ヤ</button>
                            <button type="button" @click="insertChar('ラ')" class="char-btn">ラ</button>
                            <button type="button" @click="insertChar('ワ')" class="char-btn">ワ</button>
                            <button type="button" @click="insertChar('ン')" class="char-btn">ン</button>
                            <button type="button" @click="insertChar('ッ')" class="char-btn font-bold">ッ</button>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase ml-2 mr-1">Partikel/Kopula:</span>
                            <button type="button" @click="insertChar('は ')" class="char-btn text-xs">は</button>
                            <button type="button" @click="insertChar('が ')" class="char-btn text-xs">が</button>
                            <button type="button" @click="insertChar('を ')" class="char-btn text-xs">を</button>
                            <button type="button" @click="insertChar('に ')" class="char-btn text-xs">に</button>
                            <button type="button" @click="insertChar('で ')" class="char-btn text-xs">で</button>
                            <button type="button" @click="insertChar('と ')" class="char-btn text-xs">と</button>
                            <button type="button" @click="insertChar('も ')" class="char-btn text-xs">も</button>
                            <button type="button" @click="insertChar('です。')" class="char-btn text-xs font-semibold">です。</button>
                            <button type="button" @click="insertChar('ではありません。')" class="char-btn text-xs font-semibold">ではありません。</button>
                        </div>
                    </div>
                    @endif
                </div>

                <div>
                    <textarea
                        id="pertanyaan-input"
                        dir="auto"
                        @focus="trackFocus($el)"
                        @paste="handleImagePaste($event, 'mediaFile')"
                        wire:model.live.debounce.300ms="pertanyaan"
                        rows="5"
                        placeholder="Ketik teks pertanyaan soal di sini. Mendukung Bahasa Indonesia, Nihongo (日本語 / Furigana), Français, Aksara Jawa (ꦲꦤꦕꦫꦏ), Arab, Deutsch, rumus KaTeX $...$, dan Ctrl+V gambar..."
                        class="w-full px-3.5 py-2.5 rounded-md border text-sm font-sans leading-relaxed @error('pertanyaan') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                    ></textarea>
                    @error('pertanyaan') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>

                <!-- Unggah / Paste Gambar atau Audio Soal -->
                <div
                    class="pt-2 border-t border-neutral-100"
                    tabindex="0"
                    @paste="handleImagePaste($event, 'mediaFile')"
                >
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Lampiran Gambar / Audio Soal (Opsional)
                        </label>
                        <span class="text-[11px] text-neutral-400">Mendukung <kbd class="px-1 py-0.5 bg-neutral-100 border border-neutral-200 rounded text-[10px]">Ctrl+V</kbd> gambar atau upload MP3/WAV/M4A/OGG</span>
                    </div>

                    @if ($mediaFile && \App\Support\MediaHelper::isAudioFile($mediaFile))
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3 bg-sky-50 border border-sky-200 rounded-md">
                            <audio controls preload="metadata" class="w-full sm:max-w-sm h-10">
                                <source src="{{ $mediaFile->temporaryUrl() }}">
                                Browser Anda tidak mendukung pemutar audio.
                            </audio>
                            <div class="flex-1 text-xs min-w-0">
                                <p class="font-semibold text-sky-900 truncate">Audio baru: {{ $mediaFile->getClientOriginalName() }}</p>
                                <p class="text-sky-700 text-[11px]">{{ \App\Support\MediaHelper::ffmpegAvailable() ? 'Otomatis dikompres ke MP3 mono 64kbps saat disimpan.' : 'Disimpan dalam format asli (pasang ffmpeg untuk kompresi otomatis).' }}</p>
                                <button type="button" wire:click="$set('mediaFile', null)" class="text-danger hover:underline mt-1 cursor-pointer font-semibold">Batalkan</button>
                            </div>
                        </div>
                    @elseif ($mediaFile && method_exists($mediaFile, 'isPreviewable') && $mediaFile->isPreviewable())
                        <div class="flex items-center space-x-4 p-3 bg-neutral-50 border border-neutral-200 rounded-md">
                            <img src="{{ $mediaFile->temporaryUrl() }}" class="h-16 w-auto object-cover rounded border" alt="Preview Gambar Baru">
                            <div class="flex-1 text-xs">
                                <p class="font-medium text-neutral-800">Berkas gambar baru dipilih</p>
                                <button type="button" wire:click="$set('mediaFile', null)" class="text-danger hover:underline mt-1 cursor-pointer">Batalkan</button>
                            </div>
                        </div>
                    @elseif ($mediaFile)
                        <div class="flex items-center space-x-4 p-3 bg-neutral-50 border border-neutral-200 rounded-md">
                            <div class="flex-1 text-xs text-danger-600">
                                <p class="font-medium">Berkas bukan gambar atau audio yang valid.</p>
                                <button type="button" wire:click="$set('mediaFile', null)" class="text-danger hover:underline mt-1 cursor-pointer">Batalkan</button>
                            </div>
                        </div>
                    @elseif ($existingMediaPath && \App\Support\MediaHelper::isAudio($existingMediaPath))
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3 bg-sky-50 border border-sky-200 rounded-md">
                            <audio controls preload="metadata" class="w-full sm:max-w-sm h-10">
                                <source src="{{ Storage::url($existingMediaPath) }}" type="{{ \App\Support\MediaHelper::audioMimeType($existingMediaPath) }}">
                                Browser Anda tidak mendukung pemutar audio.
                            </audio>
                            <div class="flex-1 text-xs">
                                <p class="font-semibold text-sky-900">Audio soal aktif</p>
                                <button type="button" wire:click="removeMedia" class="text-danger hover:underline mt-1 cursor-pointer font-semibold">Hapus Audio</button>
                            </div>
                        </div>
                    @elseif ($existingMediaPath)
                        <div class="flex items-center space-x-4 p-3 bg-neutral-50 border border-neutral-200 rounded-md">
                            <img src="{{ Storage::url($existingMediaPath) }}" class="h-16 w-auto object-cover rounded border" alt="Gambar Soal Tersimpan">
                            <div class="flex-1 text-xs">
                                <p class="font-medium text-neutral-800">Gambar soal aktif</p>
                                <button type="button" wire:click="removeMedia" class="text-danger hover:underline mt-1 cursor-pointer">Hapus Gambar</button>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <input
                                type="file"
                                wire:model="mediaFile"
                                accept="image/*,audio/*,.mp3,.wav,.m4a,.ogg,.aac,.webm"
                                class="block flex-1 w-full text-xs text-neutral-500 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 border border-neutral-300 rounded p-1 cursor-pointer"
                            />
                            <template x-if="recordingTarget !== 'mediaFile'">
                                <button
                                    type="button"
                                    @click="startAudioRecording('mediaFile')"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer shrink-0"
                                >
                                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                    <span>Rekam Suara</span>
                                </button>
                            </template>
                            <template x-if="recordingTarget === 'mediaFile'">
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md border border-rose-300 bg-rose-50 text-xs shrink-0">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-pulse"></span>
                                    <span class="font-mono font-bold text-rose-800" x-text="formatRecTime(recordingSeconds)"></span>
                                    <button type="button" @click="stopAudioRecording()" class="px-2 py-0.5 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold cursor-pointer">Stop &amp; Pakai</button>
                                    <button type="button" @click="cancelAudioRecording()" class="text-neutral-600 hover:text-neutral-900 font-semibold cursor-pointer">Batal</button>
                                </div>
                            </template>
                        </div>
                        <p x-show="recordingError" x-text="recordingError" class="mt-1 text-xs text-danger-600"></p>
                    @endif
                    @error('mediaFile') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Bagian Opsi Jawaban Sesuai Tipe -->
            @if (in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah']))
                <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-neutral-100 pb-2">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900">
                                Pilihan Jawaban
                            </h3>
                            <p class="text-xs text-neutral-500 mt-0.5">
                                @if ($tipe === 'pilihan_ganda')
                                    Pilih satu radio button di sebelah kiri sebagai kunci jawaban benar.
                                @elseif ($tipe === 'pilihan_ganda_kompleks')
                                    Centang kotak di sebelah kiri untuk menandai semua opsi yang benar.
                                @else
                                    Pilih pernyataan mana yang merupakan kunci jawaban.
                                @endif
                            </p>
                        </div>
                        @if ($tipe !== 'benar_salah')
                            <button
                                type="button"
                                wire:click="addOption"
                                class="text-xs font-semibold text-primary hover:text-primary-800 flex items-center space-x-1 cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>Tambah Opsi</span>
                            </button>
                        @endif
                    </div>

                    @if ($tipe === 'benar_salah')
                        <!-- Opsi Khusus Benar / Salah (Dua Pilihan Ergonomis) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            @foreach ($opsis as $index => $op)
                                @php
                                    $isBenar = ($index === 0 || stripos($op['label'], 'benar') !== false);
                                @endphp
                                <div
                                    wire:click="setSingleCorrect({{ $index }})"
                                    class="p-4 rounded-xl border-2 cursor-pointer transition-all flex items-start gap-3 select-none {{ $op['is_benar'] ? ($isBenar ? 'border-success-600 bg-success-50 dark:bg-success-950/40 text-success-950 dark:text-success-100 ring-1 ring-success-500' : 'border-danger-600 bg-danger-50 dark:bg-danger-950/40 text-danger-950 dark:text-danger-100 ring-1 ring-danger-500') : 'border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 hover:border-neutral-300 dark:hover:border-neutral-700' }}"
                                >
                                    <div class="pt-0.5 shrink-0">
                                        <input
                                            type="radio"
                                            name="correct_option"
                                            wire:click.stop="setSingleCorrect({{ $index }})"
                                            {{ $op['is_benar'] ? 'checked' : '' }}
                                            class="h-4 w-4 text-primary focus:ring-primary border-neutral-300 cursor-pointer"
                                        />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-sm font-black {{ $isBenar ? 'text-success-700 dark:text-success-300' : 'text-danger-700 dark:text-danger-300' }}">
                                                {{ $isBenar ? 'Pilihan: BENAR' : 'Pilihan: SALAH' }}
                                            </span>
                                            @if ($op['is_benar'])
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $isBenar ? 'bg-success-600 text-white' : 'bg-danger-600 text-white' }}">
                                                    Kunci Jawaban
                                                </span>
                                            @endif
                                        </div>
                                        <input
                                            type="text"
                                            wire:model.live.debounce.300ms="opsis.{{ $index }}.teks"
                                            placeholder="Label keterangan..."
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs focus:outline-none focus:border-primary text-neutral-900 dark:text-white bg-white dark:bg-neutral-800"
                                        />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($opsis as $index => $op)
                                <div class="flex items-start space-x-3 p-3 rounded-lg border transition-all {{ $op['is_benar'] ? 'border-primary-300 bg-primary-50/40 dark:border-primary-700 dark:bg-primary-950/40' : 'border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900' }}">
                                    <!-- Checkbox / Radio Kunci Jawaban -->
                                    <div class="pt-2 shrink-0">
                                        @if ($tipe === 'pilihan_ganda')
                                            <input
                                                type="radio"
                                                name="correct_option"
                                                wire:click="setSingleCorrect({{ $index }})"
                                                {{ $op['is_benar'] ? 'checked' : '' }}
                                                class="h-4 w-4 text-primary focus:ring-primary border-neutral-300 cursor-pointer"
                                                title="Tandai sebagai kunci benar"
                                            />
                                        @else
                                            <input
                                                type="checkbox"
                                                wire:click="toggleComplexCorrect({{ $index }})"
                                                {{ $op['is_benar'] ? 'checked' : '' }}
                                                class="h-4 w-4 text-primary focus:ring-primary rounded border-neutral-300 cursor-pointer"
                                                title="Tandai sebagai kunci benar"
                                            />
                                        @endif
                                    </div>

                                    <!-- Label Opsi (A, B, C, ...) -->
                                    <div class="w-7 pt-2 font-bold text-sm text-neutral-800 dark:text-neutral-200 text-center shrink-0">
                                        {{ $op['label'] }}
                                    </div>

                                    <!-- Input Opsi Fleksibel (Auto-Expand Textarea & Lampiran Gambar) -->
                                    <div class="flex-1 min-w-0 space-y-2">
                                        <textarea
                                            x-data="{
                                                resize() {
                                                    $el.style.height = '0px';
                                                    $el.style.height = Math.max($el.scrollHeight, 38) + 'px';
                                                }
                                            }"
                                            x-init="resize()"
                                            x-effect="resize()"
                                            @input="resize()"
                                            @focus="trackFocus($el)"
                                            @paste="handleImagePaste($event, 'opsiMediaFiles.{{ $index }}')"
                                            dir="auto"
                                            wire:model.live.debounce.300ms="opsis.{{ $index }}.teks"
                                            rows="1"
                                            placeholder="Teks pilihan {{ $op['label'] }} (mendukung Français, Aksara Jawa, KaTeX $...$)..."
                                            class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm focus:outline-none focus:border-primary text-neutral-900 dark:text-white bg-white dark:bg-neutral-800 resize-none overflow-hidden leading-relaxed block break-words"
                                            style="min-height: 38px;"
                                        ></textarea>

                                        <!-- Lampiran Gambar / Audio Opsi (Opsional) -->
                                        <div tabindex="0" @paste="handleImagePaste($event, 'opsiMediaFiles.{{ $index }}')">
                                            @if (isset($opsiMediaFiles[$index]) && \App\Support\MediaHelper::isAudioFile($opsiMediaFiles[$index]))
                                                <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-2.5 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 rounded-lg">
                                                    <audio controls preload="metadata" class="w-full sm:max-w-xs h-9">
                                                        <source src="{{ $opsiMediaFiles[$index]->temporaryUrl() }}">
                                                        Browser Anda tidak mendukung pemutar audio.
                                                    </audio>
                                                    <div class="flex-1 min-w-0 text-xs">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-200 mb-1">
                                                            Audio Baru
                                                        </span>
                                                        <p class="text-sky-700 dark:text-sky-300 text-[11px] truncate">{{ $opsiMediaFiles[$index]->getClientOriginalName() }}</p>
                                                        <button type="button" wire:click="removeOptionMedia({{ $index }})" class="text-danger hover:underline mt-1 font-semibold text-xs cursor-pointer block">Hapus / Ganti</button>
                                                    </div>
                                                </div>
                                            @elseif (isset($opsiMediaFiles[$index]) && method_exists($opsiMediaFiles[$index], 'isPreviewable') && $opsiMediaFiles[$index]->isPreviewable())
                                                <div class="flex items-center gap-3 p-2 bg-neutral-50 dark:bg-neutral-800/70 border border-neutral-200 dark:border-neutral-700 rounded-lg">
                                                    <img src="{{ $opsiMediaFiles[$index]->temporaryUrl() }}" class="h-16 w-auto max-w-xs object-contain rounded border border-neutral-200 dark:border-neutral-700 bg-white p-1" alt="Preview Gambar Opsi {{ $op['label'] }}">
                                                    <div class="flex-1 min-w-0 text-xs">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-primary-100 text-primary-800 dark:bg-primary-900/60 dark:text-primary-200 mb-1">
                                                            Gambar Baru
                                                        </span>
                                                        <p class="text-neutral-600 dark:text-neutral-400 text-[11px] truncate">Akan disimpan sebagai WebP</p>
                                                        <button type="button" wire:click="removeOptionMedia({{ $index }})" class="text-danger hover:underline mt-1 font-semibold text-xs cursor-pointer block">Hapus / Ganti</button>
                                                    </div>
                                                </div>
                                            @elseif (!empty($op['media_path']) && \App\Support\MediaHelper::isAudio($op['media_path']))
                                                <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-2.5 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 rounded-lg">
                                                    <audio controls preload="metadata" class="w-full sm:max-w-xs h-9">
                                                        <source src="{{ Storage::url($op['media_path']) }}" type="{{ \App\Support\MediaHelper::audioMimeType($op['media_path']) }}">
                                                        Browser Anda tidak mendukung pemutar audio.
                                                    </audio>
                                                    <div class="flex-1 min-w-0 text-xs">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-200 mb-1">
                                                            Audio Aktif
                                                        </span>
                                                        <p class="text-neutral-500 text-[11px]">Tersimpan di sistem</p>
                                                        <button type="button" wire:click="removeOptionMedia({{ $index }})" class="text-danger hover:underline mt-1 font-semibold text-xs cursor-pointer block">Hapus Audio</button>
                                                    </div>
                                                </div>
                                            @elseif (!empty($op['media_path']))
                                                <div class="flex items-center gap-3 p-2 bg-neutral-50 dark:bg-neutral-800/70 border border-neutral-200 dark:border-neutral-700 rounded-lg">
                                                    <img src="{{ Storage::url($op['media_path']) }}" class="h-16 w-auto max-w-xs object-contain rounded border border-neutral-200 dark:border-neutral-700 bg-white p-1" alt="Gambar Opsi {{ $op['label'] }}">
                                                    <div class="flex-1 min-w-0 text-xs">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-neutral-200 text-neutral-800 dark:bg-neutral-700 dark:text-neutral-200 mb-1">
                                                            Gambar Aktif
                                                        </span>
                                                        <p class="text-neutral-500 text-[11px]">Tersimpan di sistem</p>
                                                        <button type="button" wire:click="removeOptionMedia({{ $index }})" class="text-danger hover:underline mt-1 font-semibold text-xs cursor-pointer block">Hapus Gambar</button>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-dashed border-neutral-300 dark:border-neutral-600 hover:border-primary text-xs font-medium text-neutral-600 dark:text-neutral-300 hover:text-primary bg-neutral-50/50 dark:bg-neutral-800/40 hover:bg-primary-50/30 cursor-pointer transition select-none">
                                                        <svg class="w-3.5 h-3.5 text-neutral-400 group-hover:text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                        </svg>
                                                        <span>+ Gambar / Audio Opsi {{ $op['label'] }}</span>
                                                        <input
                                                            type="file"
                                                            wire:model="opsiMediaFiles.{{ $index }}"
                                                            accept="image/*,audio/*,.mp3,.wav,.m4a,.ogg,.aac,.webm"
                                                            class="hidden"
                                                        />
                                                    </label>
                                                    <template x-if="recordingTarget !== 'opsiMediaFiles.{{ $index }}'">
                                                        <button
                                                            type="button"
                                                            @click="startAudioRecording('opsiMediaFiles.{{ $index }}')"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 text-rose-700 dark:text-rose-300 text-xs font-semibold cursor-pointer transition"
                                                        >
                                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                            <span>Rekam</span>
                                                        </button>
                                                    </template>
                                                    <template x-if="recordingTarget === 'opsiMediaFiles.{{ $index }}'">
                                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-rose-300 bg-rose-50 text-xs">
                                                            <span class="w-2 h-2 rounded-full bg-rose-600 animate-pulse"></span>
                                                            <span class="font-mono font-bold text-rose-800" x-text="formatRecTime(recordingSeconds)"></span>
                                                            <button type="button" @click="stopAudioRecording()" class="px-1.5 py-0.5 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold cursor-pointer text-[11px]">Stop</button>
                                                            <button type="button" @click="cancelAudioRecording()" class="text-neutral-600 hover:text-neutral-900 font-semibold cursor-pointer text-[11px]">Batal</button>
                                                        </div>
                                                    </template>
                                                    <div wire:loading wire:target="opsiMediaFiles.{{ $index }}" class="text-[11px] text-neutral-500 flex items-center gap-1">
                                                        <svg class="w-3 h-3 animate-spin text-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                                        <span>Mengunggah media...</span>
                                                    </div>
                                                </div>
                                            @endif
                                            @error("opsiMediaFiles.{$index}") <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    @if ($tipe !== 'benar_salah' && count($opsis) > 2)
                                        <button
                                            type="button"
                                            wire:click="removeOption({{ $index }})"
                                            class="pt-2 text-neutral-400 hover:text-danger cursor-pointer shrink-0"
                                            title="Hapus Opsi"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @elseif ($tipe === 'penjodohan')
                <!-- Editor Pasangan Penjodohan (Kolom Kiri <-> Kolom Kanan + Pengecoh) -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-5 shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-white">
                                Pasangan Soal Penjodohan (Kolom Kiri &harr; Kolom Kanan)
                            </h3>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                                Masukkan pasangan premis kiri dan jawaban benarnya di kanan. Sistem otomatis mengacak sisi kanan saat ujian berlangsung.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                wire:click="addMatchPair"
                                class="px-2.5 py-1.5 bg-primary-50 dark:bg-primary-950/60 hover:bg-primary-100 text-primary dark:text-primary-300 border border-primary-200 dark:border-primary-800 rounded text-xs font-semibold flex items-center gap-1 cursor-pointer transition"
                            >
                                <span>+ Tambah Pasangan</span>
                            </button>
                            <button
                                type="button"
                                wire:click="addMatchDistractor"
                                class="px-2.5 py-1.5 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 rounded text-xs font-semibold flex items-center gap-1 cursor-pointer transition"
                            >
                                <span>+ Pengecoh Kanan</span>
                            </button>
                        </div>
                    </div>

                    @php $activePairCount = collect($opsis)->where('is_benar', true)->count(); @endphp
                    <div class="space-y-3">
                        @foreach ($opsis as $index => $op)
                            @if (!empty($op['is_benar']))
                                <div wire:key="match-pair-{{ $index }}" class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-start p-3 rounded-lg border border-indigo-200/80 dark:border-indigo-800/60 bg-indigo-50/30 dark:bg-indigo-950/20">
                                    <div class="md:col-span-5 space-y-1">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300 block">
                                            Premis Kiri #{{ $op['label'] }}
                                        </span>
                                        <textarea
                                            dir="auto"
                                            wire:model.live.debounce.300ms="opsis.{{ $index }}.teks"
                                            rows="2"
                                            placeholder="Pernyataan / pertanyaan di kolom kiri..."
                                            class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm focus:outline-none focus:border-primary text-neutral-900 dark:text-white bg-white dark:bg-neutral-800"
                                        ></textarea>
                                    </div>
                                    <div class="hidden md:flex md:col-span-1 items-center justify-center pt-7 text-indigo-500 font-black">
                                        &harr;
                                    </div>
                                    <div class="md:col-span-5 space-y-1">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300 block">
                                            Pasangan Benar #{{ $op['label'] }}
                                        </span>
                                        <textarea
                                            dir="auto"
                                            wire:model.live.debounce.300ms="opsis.{{ $index }}.pair_teks"
                                            rows="2"
                                            placeholder="Jawaban pasangannya di kolom kanan..."
                                            class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm focus:outline-none focus:border-primary text-neutral-900 dark:text-white bg-white dark:bg-neutral-800"
                                        ></textarea>
                                    </div>
                                    <div class="md:col-span-1 flex justify-end md:justify-center md:pt-7">
                                        @if ($activePairCount > 2)
                                            <button
                                                type="button"
                                                wire:click="removeMatchItem({{ $index }})"
                                                class="p-1.5 text-neutral-400 hover:text-danger cursor-pointer"
                                                title="Hapus Pasangan"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div wire:key="match-distractor-{{ $index }}" class="flex items-start gap-3 p-3 rounded-lg border border-dashed border-amber-300 dark:border-amber-700 bg-amber-50/40 dark:bg-amber-950/20">
                                    <div class="flex-1 space-y-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-200/80 dark:bg-amber-900 text-amber-900 dark:text-amber-200">
                                            Pengecoh Kolom Kanan ({{ $op['label'] }})
                                        </span>
                                        <input
                                            type="text"
                                            dir="auto"
                                            wire:model.live.debounce.300ms="opsis.{{ $index }}.pair_teks"
                                            placeholder="Pilihan pengecoh di kolom kanan (tidak punya pasangan)..."
                                            class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm focus:outline-none focus:border-primary text-neutral-900 dark:text-white bg-white dark:bg-neutral-800"
                                        />
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="removeMatchItem({{ $index }})"
                                        class="pt-6 text-neutral-400 hover:text-danger cursor-pointer shrink-0"
                                        title="Hapus Pengecoh"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @elseif ($tipe === 'matrik_benar_salah')
                <!-- Editor Matrik Benar / Salah -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-white">
                                Matrik Benar / Salah (Multi-Pernyataan)
                            </h3>
                            <p class="text-xs text-neutral-500 mt-0.5">
                                Siswa wajib menentukan nilai Benar atau Salah pada seluruh baris pernyataan (Skor All-or-Nothing).
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="addMatrixRow"
                            class="px-2.5 py-1.5 bg-primary-50 dark:bg-primary-950/60 hover:bg-primary-100 text-primary dark:text-primary-300 border border-primary-200 dark:border-primary-800 rounded text-xs font-semibold cursor-pointer transition"
                        >
                            + Tambah Pernyataan
                        </button>
                    </div>

                    @error('soalConfig')
                        <div class="p-2.5 rounded bg-danger-50 border border-danger-200 text-xs text-danger-700 font-medium">{{ $message }}</div>
                    @enderror

                    <div class="space-y-2.5">
                        @foreach ($opsis as $index => $op)
                            <div wire:key="matrix-row-{{ $index }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5 p-3 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50/50 dark:bg-neutral-800/40">
                                <span class="w-6 h-6 rounded-md bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $index + 1 }}
                                </span>
                                <input
                                    type="text"
                                    dir="auto"
                                    wire:model.live.debounce.300ms="opsis.{{ $index }}.teks"
                                    placeholder="Tulis teks pernyataan baris #{{ $index + 1 }}..."
                                    class="flex-1 px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white"
                                />
                                <div class="inline-flex rounded-lg p-0.5 bg-neutral-200 dark:bg-neutral-700 shrink-0 text-xs font-bold">
                                    <button
                                        type="button"
                                        wire:click="setMatrixRowTruth({{ $index }}, true)"
                                        class="px-3 py-1.5 rounded-md cursor-pointer transition {{ !empty($op['is_benar']) ? 'bg-success-600 text-white shadow-2xs' : 'text-neutral-600 dark:text-neutral-300' }}"
                                    >
                                        Benar
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setMatrixRowTruth({{ $index }}, false)"
                                        class="px-3 py-1.5 rounded-md cursor-pointer transition {{ empty($op['is_benar']) ? 'bg-danger-600 text-white shadow-2xs' : 'text-neutral-600 dark:text-neutral-300' }}"
                                    >
                                        Salah
                                    </button>
                                </div>
                                @if (count($opsis) > 2)
                                    <button
                                        type="button"
                                        wire:click="removeMatrixRow({{ $index }})"
                                        class="p-1.5 text-neutral-400 hover:text-danger cursor-pointer shrink-0"
                                        title="Hapus Baris"
                                    >&times;</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($tipe === 'mengurutkan')
                <!-- Editor Mengurutkan (Sequencing) -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-white">
                                Mengurutkan Langkah / Kronologi (Urutan Benar)
                            </h3>
                            <p class="text-xs text-neutral-500 mt-0.5">
                                Susun item dari urutan ke-1 hingga terakhir sebagai kunci. Saat ujian, urutan diacak otomatis per siswa.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="addOrderItem"
                            class="px-2.5 py-1.5 bg-primary-50 dark:bg-primary-950/60 hover:bg-primary-100 text-primary dark:text-primary-300 border border-primary-200 dark:border-primary-800 rounded text-xs font-semibold cursor-pointer transition"
                        >
                            + Tambah Item Urutan
                        </button>
                    </div>

                    @error('soalConfig')
                        <div class="p-2.5 rounded bg-danger-50 border border-danger-200 text-xs text-danger-700 font-medium">{{ $message }}</div>
                    @enderror

                    <div class="space-y-2.5">
                        @foreach ($opsis as $index => $op)
                            <div wire:key="order-item-{{ $index }}" class="flex items-center gap-2 p-3 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50/60 dark:bg-neutral-800/40">
                                <span class="w-7 h-7 rounded-lg bg-primary text-white text-xs font-black flex items-center justify-center shrink-0">
                                    #{{ $index + 1 }}
                                </span>
                                <input
                                    type="text"
                                    dir="auto"
                                    wire:model.live.debounce.300ms="opsis.{{ $index }}.teks"
                                    placeholder="Item urutan ke-{{ $index + 1 }}..."
                                    class="flex-1 px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white"
                                />
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        wire:click="moveOrderItemUp({{ $index }})"
                                        @disabled($index === 0)
                                        class="px-2 py-1 rounded border border-neutral-300 dark:border-neutral-700 text-xs font-bold hover:bg-neutral-100 disabled:opacity-30 cursor-pointer"
                                        title="Geser ke Atas"
                                    >&uarr;</button>
                                    <button
                                        type="button"
                                        wire:click="moveOrderItemDown({{ $index }})"
                                        @disabled($index === count($opsis) - 1)
                                        class="px-2 py-1 rounded border border-neutral-300 dark:border-neutral-700 text-xs font-bold hover:bg-neutral-100 disabled:opacity-30 cursor-pointer"
                                        title="Geser ke Bawah"
                                    >&darr;</button>
                                    @if (count($opsis) > 2)
                                        <button
                                            type="button"
                                            wire:click="removeOrderItem({{ $index }})"
                                            class="px-2 py-1 text-neutral-400 hover:text-danger font-bold cursor-pointer"
                                            title="Hapus Item"
                                        >&times;</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif (in_array($tipe, ['pg_kategori', 'klasifikasi'], true))
                <!-- Editor Pilihan Ganda Kategori / Tarik & Letakkan Klasifikasi -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-white">
                                {{ $tipe === 'klasifikasi' ? 'Tarik & Letakkan Klasifikasi (Wadah & Kartu Item)' : 'Pilihan Ganda Kategori (Tabel Multi-Kategori)' }}
                            </h3>
                            <p class="text-xs text-neutral-500 mt-0.5">
                                {{ $tipe === 'klasifikasi' ? 'Tentukan nama wadah/kelompok kategori lalu isi daftar kartu item beserta kelompok benarnya.' : 'Tentukan 2–5 nama kolom kategori (misal: Sesuai / Tidak Sesuai), lalu isi pernyataan dan kunci kategorinya.' }}
                            </p>
                        </div>
                    </div>

                    @error('soalConfig')
                        <div class="p-2.5 rounded bg-danger-50 border border-danger-200 text-xs text-danger-700 font-medium">{{ $message }}</div>
                    @enderror

                    <!-- Pengaturan Kolom Kategori / Wadah -->
                    <div class="p-3 rounded-lg bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-200 dark:border-neutral-700 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                                {{ $tipe === 'klasifikasi' ? 'Daftar Wadah / Kelompok' : 'Daftar Kolom Kategori' }} ({{ count($categories) }}/5)
                            </span>
                            @if (count($categories) < 5)
                                <button
                                    type="button"
                                    wire:click="addCategoryColumn"
                                    class="text-xs font-semibold text-primary hover:underline cursor-pointer"
                                >
                                    + Tambah {{ $tipe === 'klasifikasi' ? 'Wadah' : 'Kolom' }}
                                </button>
                            @endif
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                            @foreach ($categories as $cIdx => $catName)
                                <div wire:key="cat-col-{{ $cIdx }}" class="flex items-center gap-1.5">
                                    <input
                                        type="text"
                                        wire:model.live.debounce.300ms="categories.{{ $cIdx }}"
                                        placeholder="Nama Kategori {{ $cIdx + 1 }}"
                                        class="flex-1 px-2.5 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs font-semibold bg-white dark:bg-neutral-900"
                                    />
                                    @if (count($categories) > 2)
                                        <button
                                            type="button"
                                            wire:click="removeCategoryColumn({{ $cIdx }})"
                                            class="text-neutral-400 hover:text-danger font-bold px-1 cursor-pointer"
                                        >&times;</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Daftar Pernyataan / Kartu Item -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                                {{ $tipe === 'klasifikasi' ? 'Daftar Kartu Item' : 'Daftar Pernyataan' }}
                            </span>
                            <button
                                type="button"
                                wire:click="addCategoryRow"
                                class="px-2.5 py-1 bg-primary-50 dark:bg-primary-950/60 hover:bg-primary-100 text-primary dark:text-primary-300 border border-primary-200 dark:border-primary-800 rounded text-xs font-semibold cursor-pointer"
                            >
                                + Tambah {{ $tipe === 'klasifikasi' ? 'Kartu' : 'Pernyataan' }}
                            </button>
                        </div>

                        @foreach ($opsis as $index => $op)
                            <div wire:key="cat-row-{{ $index }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5 p-3 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900">
                                <span class="w-6 h-6 rounded bg-neutral-100 dark:bg-neutral-800 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $index + 1 }}
                                </span>
                                <input
                                    type="text"
                                    dir="auto"
                                    wire:model.live.debounce.300ms="opsis.{{ $index }}.teks"
                                    placeholder="{{ $tipe === 'klasifikasi' ? 'Teks kartu item...' : 'Teks pernyataan...' }}"
                                    class="flex-1 px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800"
                                />
                                <select
                                    wire:model.live="opsis.{{ $index }}.pair_teks"
                                    class="sm:w-44 px-2.5 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-xs font-semibold bg-neutral-50 dark:bg-neutral-800"
                                >
                                    @foreach ($categories as $catOption)
                                        @if (trim($catOption) !== '')
                                            <option value="{{ trim($catOption) }}">Kunci: {{ trim($catOption) }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                @if (count($opsis) > 2)
                                    <button
                                        type="button"
                                        wire:click="removeCategoryRow({{ $index }})"
                                        class="text-neutral-400 hover:text-danger font-bold px-1.5 cursor-pointer"
                                    >&times;</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($tipe === 'penjodohan_banyak')
                <!-- Editor Menjodohkan Banyak Pasangan -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-5 shadow-xs space-y-5">
                    <div class="border-b border-neutral-100 dark:border-neutral-800 pb-3">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-white">
                            Menjodohkan Banyak Pasangan (Many-to-Many)
                        </h3>
                        <p class="text-xs text-neutral-500 mt-0.5">
                            Satu premis kiri dapat dipasangkan dengan satu atau lebih pilihan kanan (dan pilihan kanan boleh dipakai berulang atau menjadi pengecoh).
                        </p>
                    </div>

                    @error('soalConfig')
                        <div class="p-2.5 rounded bg-danger-50 border border-danger-200 text-xs text-danger-700 font-medium">{{ $message }}</div>
                    @enderror

                    <!-- Kolom Kanan (Pool Pilihan) -->
                    <div class="p-3.5 rounded-lg bg-emerald-50/40 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                1. Pool Pilihan Kolom Kanan
                            </span>
                            <button
                                type="button"
                                wire:click="addMultiRight"
                                class="px-2.5 py-1 bg-white dark:bg-neutral-900 border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 rounded text-xs font-semibold cursor-pointer"
                            >
                                + Tambah Pilihan Kanan
                            </button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($multiRights as $rIdx => $rItem)
                                <div wire:key="multi-right-{{ $rIdx }}" class="flex items-center gap-2">
                                    <span class="px-2 py-1 rounded bg-emerald-600 text-white text-[11px] font-bold shrink-0">
                                        {{ $rItem['label'] }}
                                    </span>
                                    <input
                                        type="text"
                                        wire:model.live.debounce.300ms="multiRights.{{ $rIdx }}.teks"
                                        placeholder="Teks pilihan {{ $rItem['label'] }}..."
                                        class="flex-1 px-2.5 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-xs bg-white dark:bg-neutral-900"
                                    />
                                    @if (count($multiRights) > 2)
                                        <button
                                            type="button"
                                            wire:click="removeMultiRight({{ $rIdx }})"
                                            class="text-neutral-400 hover:text-danger font-bold px-1 cursor-pointer"
                                        >&times;</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Premis Kolom Kiri + Multi Target Checkboxes -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-800 dark:text-indigo-300">
                                2. Premis Kolom Kiri &amp; Kunci Pasangannya (Bisa Pilih &gt; 1)
                            </span>
                            <button
                                type="button"
                                wire:click="addMultiLeft"
                                class="px-2.5 py-1 bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 rounded text-xs font-semibold cursor-pointer"
                            >
                                + Tambah Premis Kiri
                            </button>
                        </div>

                        @foreach ($multiLefts as $lIdx => $lItem)
                            <div wire:key="multi-left-{{ $lIdx }}" class="p-3 rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50/30 dark:bg-indigo-950/20 space-y-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-1 rounded bg-indigo-600 text-white text-[11px] font-bold shrink-0">
                                        {{ $lItem['label'] }}
                                    </span>
                                    <input
                                        type="text"
                                        wire:model.live.debounce.300ms="multiLefts.{{ $lIdx }}.teks"
                                        placeholder="Teks premis kiri {{ $lItem['label'] }}..."
                                        class="flex-1 px-3 py-1.5 rounded border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-900"
                                    />
                                    @if (count($multiLefts) > 2)
                                        <button
                                            type="button"
                                            wire:click="removeMultiLeft({{ $lIdx }})"
                                            class="text-neutral-400 hover:text-danger font-bold px-1.5 cursor-pointer"
                                        >&times;</button>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 pl-1">
                                    <span class="text-[11px] font-semibold text-neutral-500 mr-1">Pasangan Benar:</span>
                                    @foreach ($multiRights as $rOption)
                                        @php
                                            $isChecked = in_array($rOption['label'], (array) ($lItem['targets'] ?? []), true);
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="toggleMultiLeftTarget({{ $lIdx }}, '{{ $rOption['label'] }}')"
                                            class="px-2.5 py-1 rounded-md text-xs font-semibold border cursor-pointer transition {{ $isChecked ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700 hover:border-indigo-400' }}"
                                        >
                                            {{ $isChecked ? '✓ ' : '' }}{{ $rOption['label'] }}: {{ \Illuminate\Support\Str::limit($rOption['teks'] ?: '(kosong)', 24) }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($tipe === 'isian_angka')
                <!-- Kunci Jawaban Isian Angka Toleransi -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-white border-b border-neutral-100 dark:border-neutral-800 pb-2">
                        Kunci Isian Angka dengan Toleransi
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="kunci_jawaban_angka" class="block text-xs font-medium text-neutral-700 dark:text-neutral-300 mb-1">
                                Angka Kunci (Titik / Koma Desimal) <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="kunci_jawaban_angka"
                                wire:model.live.debounce.300ms="kunci_jawaban_singkat"
                                placeholder="Contoh: 3.14 atau 125 atau @{{a * b}}"
                                class="w-full px-3.5 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm font-mono bg-white dark:bg-neutral-800"
                            />
                            @error('kunci_jawaban_singkat') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="numericTolerance" class="block text-xs font-medium text-neutral-700 dark:text-neutral-300 mb-1">
                                Batas Toleransi Kesalahan (&plusmn;)
                            </label>
                            <input
                                type="number"
                                step="any"
                                min="0"
                                id="numericTolerance"
                                wire:model.live.debounce.300ms="numericTolerance"
                                placeholder="0.01"
                                class="w-full px-3.5 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm font-mono bg-white dark:bg-neutral-800"
                            />
                            <p class="mt-1 text-[11px] text-neutral-500">Misal kunci <code>3.14</code> &plusmn; <code>0.02</code> menerima <code>3.12</code> s.d. <code>3.16</code>.</p>
                        </div>
                    </div>
                </div>
            @elseif ($tipe === 'isian_singkat')
                <!-- Kunci Jawaban Isian Singkat -->
                <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 border-b border-neutral-100 pb-2">
                        Kunci Jawaban Isian Singkat
                    </h3>
                    <div>
                        <label for="kunci_jawaban_singkat" class="block text-xs font-medium text-neutral-700 mb-1">
                            Jawaban Tepat (Teks / Angka)
                        </label>
                        <input
                            type="text"
                            id="kunci_jawaban_singkat"
                            dir="auto"
                            @focus="trackFocus($el)"
                            wire:model="kunci_jawaban_singkat"
                            placeholder="Contoh: école, ꦲꦤꦕꦫꦏ, 18 g/mol"
                            class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm text-neutral-900 focus:outline-none focus:border-primary"
                        />
                        <p class="mt-1 text-xs text-neutral-500">Sistem otomatis mencocokkan jawaban siswa dengan kunci ini.</p>
                    </div>
                </div>
            @elseif ($tipe === 'essay')
                <!-- Petunjuk Koreksi Essay -->
                <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 border-b border-neutral-100 pb-2">
                        Pedoman Koreksi Essay Manual
                    </h3>
                    <div>
                        <label for="kunci_jawaban_singkat" class="block text-xs font-medium text-neutral-700 mb-1">
                            Rubrik / Kriteria Penilaian Maksimal {{ $poin }} Poin
                        </label>
                        <textarea
                            id="kunci_jawaban_singkat"
                            wire:model="kunci_jawaban_singkat"
                            rows="3"
                            placeholder="Tuliskan pedoman penilaian atau poin-poin yang wajib ada pada jawaban siswa..."
                            class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm text-neutral-900 focus:outline-none focus:border-primary"
                        ></textarea>
                    </div>
                </div>
            @endif

            <!-- Pembahasan Soal -->
            <div class="bg-white border border-neutral-200 rounded-lg p-5 shadow-xs space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 border-b border-neutral-100 pb-2">
                    Pembahasan / Solusi Soal (Opsional)
                </h3>
                <textarea
                    wire:model.live.debounce.300ms="pembahasan"
                    rows="3"
                    placeholder="Tuliskan langkah penyelesaian soal atau pembahasan (mendukung KaTeX $...$)..."
                    class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm text-neutral-900 focus:outline-none focus:border-primary"
                ></textarea>
            </div>
        </div>

        <!-- KOLOM KANAN: LIVE PREVIEW KATEX REAL-TIME (5 Cols) -->
        <div class="lg:col-span-5 sticky top-20 space-y-4">
            <div class="bg-white border border-neutral-200 rounded-lg shadow-sm overflow-hidden"
                 x-init="
                     $nextTick(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); });
                     $watch('$wire.pertanyaan', () => setTimeout(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); }, 100));
                     $watch('$wire.pembahasan', () => setTimeout(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); }, 100));
                     $watch('$wire.opsis', () => setTimeout(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); }, 100));
                     $watch('$wire.previewParams', () => setTimeout(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); }, 100));
                     $watch('$wire.is_dynamic', () => setTimeout(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); }, 100));
                 "
                 x-effect="setTimeout(() => { if (window.renderKatex) window.renderKatex($refs.previewCard); }, 50)">
                
                <div class="px-5 py-3.5 bg-neutral-900 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-accent-400"></div>
                        <span class="text-xs font-bold uppercase tracking-wide">Pratinjau KaTeX Real-Time</span>
                    </div>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-neutral-800 text-accent-300">
                        {{ $poin }} Poin
                    </span>
                </div>

                <div x-ref="previewCard" class="p-6 space-y-4 text-neutral-800">
                    @php
                        $dynPreviewService = app(\App\Services\DynamicQuestionService::class);
                        $hasPreviewParams = $is_dynamic && ! empty($previewParams);
                        $renderedPertanyaan = $hasPreviewParams ? $dynPreviewService->renderText($pertanyaan, $previewParams) : $pertanyaan;
                        $renderedKunci = $hasPreviewParams ? $dynPreviewService->renderText($kunci_jawaban_singkat, $previewParams) : $kunci_jawaban_singkat;
                        $renderedPembahasan = $hasPreviewParams ? $dynPreviewService->renderText($pembahasan, $previewParams) : $pembahasan;
                    @endphp

                    @if ($selectedWacana)
                        <div class="p-3.5 rounded-lg bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-sky-800 dark:text-sky-200">
                                    Wacana Terpadu &bull; {{ $selectedWacana->judul }}
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-sky-200/80 text-sky-900">Urutan #{{ $wacana_urutan ?: 1 }}</span>
                            </div>
                            <div class="text-xs text-neutral-700 dark:text-neutral-200 leading-relaxed max-h-36 overflow-y-auto">
                                {!! nl2br(e($selectedWacana->konten)) !!}
                            </div>
                        </div>
                    @endif

                    @if ($is_dynamic)
                        <div class="p-3 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-800 dark:text-indigo-200">
                                    Simulasi Angka Siswa
                                </span>
                                <button
                                    type="button"
                                    wire:click="refreshDynamicPreview"
                                    class="px-2 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold cursor-pointer transition"
                                >
                                    Acak Sampel
                                </button>
                            </div>
                            @if ($dynamicPreviewError)
                                <p class="text-xs text-danger-700 dark:text-danger-300 font-medium">{{ $dynamicPreviewError }}</p>
                            @elseif (! empty($previewParams))
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($previewParams as $pName => $pVal)
                                        <span class="px-2 py-0.5 rounded bg-white dark:bg-neutral-900 border border-indigo-200 dark:border-indigo-700 text-[11px] font-mono font-bold text-indigo-900 dark:text-indigo-200">
                                            {{ $pName }} = {{ $pVal }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Preview Pertanyaan -->
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">
                            Tampilan Pada Siswa:
                        </span>
                        <div dir="auto" class="text-sm font-medium leading-relaxed bg-neutral-50 p-4 rounded-lg border border-neutral-200 min-h-[80px]">
                            @if (!empty($renderedPertanyaan))
                                {!! nl2br(e($renderedPertanyaan)) !!}
                            @else
                                <span class="text-neutral-400 italic">Pertanyaan masih kosong...</span>
                            @endif
                        </div>
                    </div>

                    <!-- Preview Gambar / Audio jika ada -->
                    @if ($mediaFile && \App\Support\MediaHelper::isAudioFile($mediaFile))
                        <div class="p-3 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 rounded-xl">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300 mb-1.5">Audio Soal (Listening)</span>
                            <audio controls preload="metadata" class="w-full h-10">
                                <source src="{{ $mediaFile->temporaryUrl() }}">
                            </audio>
                        </div>
                    @elseif ($mediaFile && method_exists($mediaFile, 'isPreviewable') && $mediaFile->isPreviewable())
                        <div>
                            <img src="{{ $mediaFile->temporaryUrl() }}" class="max-h-48 w-auto rounded border" alt="Preview Gambar">
                        </div>
                    @elseif ($existingMediaPath && \App\Support\MediaHelper::isAudio($existingMediaPath))
                        <div class="p-3 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 rounded-xl">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300 mb-1.5">Audio Soal (Listening)</span>
                            <audio controls preload="metadata" class="w-full h-10">
                                <source src="{{ Storage::url($existingMediaPath) }}" type="{{ \App\Support\MediaHelper::audioMimeType($existingMediaPath) }}">
                            </audio>
                        </div>
                    @elseif ($existingMediaPath)
                        <div>
                            <img src="{{ Storage::url($existingMediaPath) }}" class="max-h-48 w-auto rounded border" alt="Gambar Soal">
                        </div>
                    @endif

                    <!-- Preview Opsi Sesuai Tipe -->
                    @if ($tipe === 'benar_salah')
                        <div class="space-y-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">
                                Preview Pilihan Benar / Salah:
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($opsis as $index => $op)
                                    @php
                                        $isBenar = ($index === 0 || stripos($op['label'], 'benar') !== false);
                                    @endphp
                                    <div class="flex items-center space-x-3 p-3 rounded-xl border text-sm font-semibold {{ $op['is_benar'] ? ($isBenar ? 'border-success-500 bg-success-50 dark:bg-success-950/40 text-success-900 dark:text-success-200' : 'border-danger-500 bg-danger-50 dark:bg-danger-950/40 text-danger-900 dark:text-danger-200') : 'border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300' }}">
                                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold shrink-0 {{ $isBenar ? ($op['is_benar'] ? 'bg-success-600 text-white' : 'bg-success-100 dark:bg-success-950/50 text-success-700') : ($op['is_benar'] ? 'bg-danger-600 text-white' : 'bg-danger-100 dark:bg-danger-950/50 text-danger-700') }}">
                                            @if ($isBenar)
                                                ✓
                                            @else
                                                ✕
                                            @endif
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <span class="block font-black text-xs uppercase">{{ $isBenar ? 'BENAR' : 'SALAH' }}</span>
                                            <span class="block text-xs font-normal opacity-80 truncate">{{ !empty($op['teks']) ? $op['teks'] : ($isBenar ? 'Pernyataan Benar' : 'Pernyataan Salah') }}</span>
                                        </div>
                                        @if ($op['is_benar'])
                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded uppercase shrink-0 {{ $isBenar ? 'bg-success-600 text-white' : 'bg-danger-600 text-white' }}">Kunci</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif (in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks']))
                        <div class="space-y-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">
                                Opsi Jawaban:
                            </span>
                            @foreach ($opsis as $index => $op)
                                @php
                                    $renderedOpTeks = ($hasPreviewParams && ! empty($op['teks'])) ? $dynPreviewService->renderText($op['teks'], $previewParams) : ($op['teks'] ?? '');
                                @endphp
                                <div class="flex items-start space-x-3 p-2.5 rounded-lg border text-sm {{ $op['is_benar'] ? 'border-primary-400 bg-primary-50/50 dark:border-primary-700 dark:bg-primary-950/40 font-medium' : 'border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900' }}">
                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shrink-0 mt-0.5 {{ $op['is_benar'] ? 'bg-primary text-white' : 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300' }}">
                                        {{ $op['label'] }}
                                    </span>
                                    <div dir="auto" class="flex-1 min-w-0 break-words leading-relaxed text-neutral-800 dark:text-neutral-200">
                                        @if (!empty($renderedOpTeks))
                                            {!! nl2br(e($renderedOpTeks)) !!}
                                        @elseif (empty($op['media_path']) && !isset($opsiMediaFiles[$index]))
                                            <span class="text-neutral-400 italic">(Opsi Kosong)</span>
                                        @endif

                                        @if (isset($opsiMediaFiles[$index]) && \App\Support\MediaHelper::isAudioFile($opsiMediaFiles[$index]))
                                            <div class="mt-2">
                                                <audio controls preload="metadata" class="w-full max-w-xs h-9">
                                                    <source src="{{ $opsiMediaFiles[$index]->temporaryUrl() }}">
                                                </audio>
                                            </div>
                                        @elseif (isset($opsiMediaFiles[$index]) && method_exists($opsiMediaFiles[$index], 'isPreviewable') && $opsiMediaFiles[$index]->isPreviewable())
                                            <div class="mt-2">
                                                <img src="{{ $opsiMediaFiles[$index]->temporaryUrl() }}" class="max-h-24 w-auto rounded border border-neutral-200 dark:border-neutral-700 bg-white p-1" alt="Preview Gambar Opsi">
                                            </div>
                                        @elseif (!empty($op['media_path']) && \App\Support\MediaHelper::isAudio($op['media_path']))
                                            <div class="mt-2">
                                                <audio controls preload="metadata" class="w-full max-w-xs h-9">
                                                    <source src="{{ Storage::url($op['media_path']) }}" type="{{ \App\Support\MediaHelper::audioMimeType($op['media_path']) }}">
                                                </audio>
                                            </div>
                                        @elseif (!empty($op['media_path']))
                                            <div class="mt-2">
                                                <img src="{{ Storage::url($op['media_path']) }}" class="max-h-24 w-auto rounded border border-neutral-200 dark:border-neutral-700 bg-white p-1" alt="Gambar Opsi">
                                            </div>
                                        @endif
                                    </div>
                                    @if ($op['is_benar'])
                                        <span class="text-[11px] font-semibold text-primary uppercase shrink-0 mt-0.5">Kunci Benar</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif ($tipe === 'penjodohan')
                        <div class="space-y-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">
                                Preview Kunci Pasangan Penjodohan:
                            </span>
                            @foreach ($opsis as $op)
                                @php
                                    $renderedLeft = ($hasPreviewParams && ! empty($op['teks'])) ? $dynPreviewService->renderText($op['teks'], $previewParams) : ($op['teks'] ?? '');
                                    $renderedRight = ($hasPreviewParams && ! empty($op['pair_teks'])) ? $dynPreviewService->renderText($op['pair_teks'], $previewParams) : ($op['pair_teks'] ?? '');
                                @endphp
                                @if (!empty($op['is_benar']))
                                    <div class="grid grid-cols-11 gap-2 items-center text-xs p-2 rounded border border-indigo-200 dark:border-indigo-800 bg-indigo-50/40 dark:bg-indigo-950/30">
                                        <div class="col-span-5 font-medium text-neutral-900 dark:text-neutral-100 break-words">
                                            <span class="font-bold text-indigo-700 dark:text-indigo-300 mr-1">{{ $op['label'] }}.</span>
                                            {{ $renderedLeft ?: '(Premis kosong)' }}
                                        </div>
                                        <div class="col-span-1 text-center font-bold text-indigo-500">&harr;</div>
                                        <div class="col-span-5 font-semibold text-emerald-800 dark:text-emerald-300 break-words">
                                            {{ $renderedRight ?: '(Pasangan kosong)' }}
                                        </div>
                                    </div>
                                @elseif (!empty($renderedRight))
                                    <div class="text-[11px] px-2.5 py-1.5 rounded border border-dashed border-amber-300 text-amber-800 dark:text-amber-300 bg-amber-50/40">
                                        <strong>Pengecoh ({{ $op['label'] }}):</strong> {{ $renderedRight }}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @elseif ($tipe === 'matrik_benar_salah')
                        <div class="space-y-1.5 pt-2 border-t border-neutral-100 dark:border-neutral-800 text-xs">
                            <span class="font-bold uppercase tracking-wider text-neutral-400 block mb-1">Preview Matrik Benar / Salah:</span>
                            @foreach ($opsis as $index => $op)
                                <div class="flex items-center justify-between gap-2 p-2 rounded border border-neutral-200 dark:border-neutral-700">
                                    <span class="flex-1">{{ $index + 1 }}. {{ $op['teks'] ?: '(Pernyataan kosong)' }}</span>
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] uppercase {{ !empty($op['is_benar']) ? 'bg-success-100 text-success-800' : 'bg-danger-100 text-danger-800' }}">
                                        {{ !empty($op['is_benar']) ? 'Benar' : 'Salah' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($tipe === 'mengurutkan')
                        <div class="space-y-1.5 pt-2 border-t border-neutral-100 dark:border-neutral-800 text-xs">
                            <span class="font-bold uppercase tracking-wider text-neutral-400 block mb-1">Preview Urutan Benar:</span>
                            @foreach ($opsis as $index => $op)
                                <div class="flex items-center gap-2 p-2 rounded border border-neutral-200 dark:border-neutral-700">
                                    <span class="w-5 h-5 rounded bg-primary text-white text-[10px] font-bold flex items-center justify-center shrink-0">{{ $index + 1 }}</span>
                                    <span>{{ $op['teks'] ?: '(Item kosong)' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @elseif (in_array($tipe, ['pg_kategori', 'klasifikasi'], true))
                        <div class="space-y-1.5 pt-2 border-t border-neutral-100 dark:border-neutral-800 text-xs">
                            <span class="font-bold uppercase tracking-wider text-neutral-400 block mb-1">
                                {{ $tipe === 'klasifikasi' ? 'Preview Kelompok Klasifikasi:' : 'Preview PG Kategori:' }}
                            </span>
                            @foreach ($opsis as $index => $op)
                                <div class="flex items-center justify-between gap-2 p-2 rounded border border-neutral-200 dark:border-neutral-700">
                                    <span>{{ $index + 1 }}. {{ $op['teks'] ?: '(Kosong)' }}</span>
                                    <span class="px-2 py-0.5 rounded bg-primary-100 text-primary-800 font-bold text-[10px]">
                                        {{ $op['pair_teks'] ?: '-' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($tipe === 'penjodohan_banyak')
                        <div class="space-y-1.5 pt-2 border-t border-neutral-100 dark:border-neutral-800 text-xs">
                            <span class="font-bold uppercase tracking-wider text-neutral-400 block mb-1">Preview Pasangan Banyak:</span>
                            @foreach ($multiLefts as $lItem)
                                <div class="p-2 rounded border border-indigo-200 bg-indigo-50/40 flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-medium">{{ $lItem['label'] }}. {{ $lItem['teks'] ?: '(Premis kosong)' }}</span>
                                    <span class="text-[11px] font-bold text-indigo-700">
                                        &rarr; {{ implode(', ', (array) ($lItem['targets'] ?? [])) ?: '-' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($tipe === 'isian_angka')
                        <div class="pt-2 border-t border-neutral-100 text-xs">
                            <span class="font-bold text-neutral-700">Kunci Isian Angka:</span>
                            <div class="mt-1 p-2 bg-neutral-100 rounded text-neutral-800 font-mono">
                                {{ $renderedKunci ?: '(Belum ditentukan)' }} &nbsp;(&plusmn; {{ $numericTolerance }})
                            </div>
                        </div>
                    @elseif ($tipe === 'isian_singkat')
                        <div class="pt-2 border-t border-neutral-100 text-xs">
                            <span class="font-bold text-neutral-700">Kunci Jawaban Singkat:</span>
                            <div class="mt-1 p-2 bg-neutral-100 rounded text-neutral-800 font-mono">
                                {{ $renderedKunci ?: '(Belum ditentukan)' }}
                            </div>
                        </div>
                    @elseif ($tipe === 'essay')
                        <div class="pt-2 border-t border-neutral-100 text-xs text-neutral-600">
                            <em>Soal bertipe Essay akan dinilai manual oleh Guru setelah pengerjaan selesai.</em>
                        </div>
                    @endif

                    <!-- Preview Pembahasan -->
                    @if (!empty($renderedPembahasan))
                        <div class="pt-3 border-t border-neutral-100 text-xs">
                            <span class="font-bold text-neutral-700 block mb-1">Solusi & Pembahasan:</span>
                            <div class="p-3 bg-neutral-50 rounded border border-neutral-200 text-neutral-700">
                                {!! nl2br(e($renderedPembahasan)) !!}
                            </div>
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3 bg-neutral-50 border-t border-neutral-200 text-right">
                    <button
                        type="button"
                        onclick="if(window.renderKatex) window.renderKatex();"
                        class="text-xs font-semibold text-primary hover:text-primary-800 cursor-pointer"
                    >
                        &circlearrowright; Refresh Render Rumus
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Modal Cepat Buat Wacana Terpadu Multisoal -->
    @if ($isWacanaModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-950/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-neutral-900 w-full max-w-2xl rounded-xl shadow-2xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                <div class="px-6 py-4 bg-neutral-900 text-white flex items-center justify-between">
                    <h3 class="font-bold text-base">Buat Wacana Terpadu Multisoal Baru</h3>
                    <button type="button" wire:click="closeWacanaModal" class="text-neutral-400 hover:text-white cursor-pointer">&times;</button>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Judul Wacana / Teks Stimulus <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model="newWacanaJudul"
                            placeholder="Contoh: Wacana Teks Laporan Hasil Observasi - Energi Terbarukan"
                            class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800"
                        />
                        @error('newWacanaJudul') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Isi Wacana / Paragraf Bacaan (Mendukung KaTeX $...$) <span class="text-danger">*</span></label>
                        <textarea
                            wire:model="newWacanaKonten"
                            rows="7"
                            placeholder="Tuliskan bacaan lengkap, kasus, grafik/tabel teks yang digunakan bersama oleh beberapa butir soal..."
                            class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 text-sm bg-white dark:bg-neutral-800"
                        ></textarea>
                        @error('newWacanaKonten') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Gambar / Infografis Pendukung Wacana (Opsional)</label>
                        <input
                            type="file"
                            wire:model="newWacanaMediaFile"
                            accept="image/*"
                            class="block w-full text-xs text-neutral-500 border border-neutral-300 rounded p-1.5"
                        />
                        @error('newWacanaMediaFile') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="px-6 py-3.5 bg-neutral-50 dark:bg-neutral-800/60 border-t border-neutral-200 dark:border-neutral-800 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeWacanaModal" class="px-4 py-2 rounded border border-neutral-300 text-xs font-medium cursor-pointer">Batal</button>
                    <button type="button" wire:click="saveQuickWacana" class="px-4 py-2 rounded bg-primary hover:bg-primary-700 text-white text-xs font-semibold cursor-pointer">Simpan &amp; Gunakan Wacana</button>
                </div>
            </div>
        </div>
    @endif
</div>
