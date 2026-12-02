@if ($isWordPasteModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-900/60 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl shadow-xl max-w-4xl w-full p-6 max-h-[92vh] flex flex-col" @click.away="$wire.closeWordPasteModal()">
            <div class="flex items-center justify-between pb-3 border-b border-neutral-200 dark:border-neutral-800 shrink-0">
                <div>
                    <h3 class="text-lg font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-xs font-extrabold">COPAS WORD</span>
                        <span>Tempel (Copy-Paste) Banyak Soal dari Word</span>
                    </h3>
                    <p class="text-xs text-neutral-500 mt-0.5">Blok soal Pilihan Ganda / PG Kompleks / Benar-Salah / Essay dari Word, tempel di sini tanpa perlu Excel.</p>
                </div>
                <button type="button" wire:click="closeWordPasteModal" class="text-neutral-400 hover:text-neutral-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="mt-4 space-y-4 overflow-y-auto pr-1 flex-1">
                <!-- Target Mapel / Paket / Poin -->
                @isset($paket)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2 p-2.5 bg-neutral-50 dark:bg-neutral-800 rounded-md border border-neutral-200 dark:border-neutral-700 text-xs">
                            <span class="text-neutral-500 block">Paket & Mapel Tujuan (Terkunci):</span>
                            <strong class="text-neutral-900 dark:text-white">{{ $paket->nama }} &mdash; {{ $paket->mataPelajaran->nama ?? 'Umum' }}</strong>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Poin Default</label>
                            <input type="text" inputmode="decimal" placeholder="1.0 / 2.5" wire:model.live.debounce.400ms="pasteDefaultPoin" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                            @error('pasteDefaultPoin') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select wire:model="pasteTargetMapelId" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                                <option value="">-- Pilih Mapel --</option>
                                @foreach ($mapels as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                                @endforeach
                            </select>
                            @error('pasteTargetMapelId') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Paket Bank Soal (Opsional)</label>
                            <select wire:model="pasteTargetKategoriId" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                                <option value="">-- Tanpa Paket / Umum --</option>
                                @foreach ($kategoris as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Poin Default</label>
                            <input type="text" inputmode="decimal" placeholder="1.0 / 2.5" wire:model.live.debounce.400ms="pasteDefaultPoin" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                            @error('pasteDefaultPoin') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endisset

                <!-- Panduan Format Ringkas -->
                <div class="p-3 bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="text-emerald-900 dark:text-emerald-200 space-y-0.5">
                        <p class="font-semibold">Format yang dikenali otomatis:</p>
                        <p class="text-[11px]">Awali soal dengan nomor <code class="px-1 bg-white/80 dark:bg-neutral-800 rounded">1.</code>, opsi dengan <code class="px-1 bg-white/80 dark:bg-neutral-800 rounded">A.</code> / <code class="px-1 bg-white/80 dark:bg-neutral-800 rounded">B.</code> / <code class="px-1 bg-white/80 dark:bg-neutral-800 rounded">C.</code>, dan kunci <code class="px-1 bg-white/80 dark:bg-neutral-800 rounded">Kunci: A</code> (atau beri tanda <code class="px-1 bg-white/80 dark:bg-neutral-800 rounded">*A.</code>). Jika ada gambar pada soal, gunakan <strong>Import Word (.docx)</strong> atau tambahkan gambar di Editor.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="fillPasteWordExample"
                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md font-semibold text-xs shrink-0 cursor-pointer transition"
                    >
                        Isi Contoh Format
                    </button>
                </div>

                <!-- Grid Kiri Input & Kanan Preview -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tempel (Ctrl+V) Teks Soal di Sini</label>
                        <textarea
                            wire:model.live.debounce.350ms="pasteWordText"
                            rows="12"
                            placeholder="1. Pertanyaan soal pertama...&#10;A. Pilihan satu&#10;B. Pilihan dua&#10;C. Pilihan tiga&#10;D. Pilihan empat&#10;Kunci: B&#10;&#10;2. Pertanyaan soal kedua..."
                            class="w-full px-3 py-2.5 text-xs font-mono leading-relaxed border border-neutral-300 dark:border-neutral-700 rounded-lg bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-primary"
                        ></textarea>
                        @error('pasteWordText') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                                Pratinjau Hasil Deteksi ({{ count($pasteParsedItems) }} Soal)
                            </span>
                            <button type="button" wire:click="previewPasteWord" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">
                                Segarkan Pratinjau
                            </button>
                        </div>

                        <div class="border border-neutral-200 dark:border-neutral-700 rounded-lg bg-neutral-50 dark:bg-neutral-800/50 flex-1 max-h-[275px] overflow-y-auto divide-y divide-neutral-200 dark:divide-neutral-700">
                            @forelse ($pasteParsedItems as $item)
                                <div class="p-3 text-xs space-y-1.5 bg-white dark:bg-neutral-900">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-neutral-900 dark:text-white">#{{ $item['nomor'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 font-semibold text-[10px]">
                                                {{ strtoupper(str_replace('_', ' ', $item['tipe'])) }}
                                            </span>
                                            <span class="text-[11px] text-neutral-500">{{ $item['poin'] }} poin</span>
                                        </div>
                                        @if (!empty($item['warnings']))
                                            <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">
                                                {{ implode('; ', $item['warnings']) }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-neutral-800 dark:text-neutral-200">{{ $item['pertanyaan'] }}</p>
                                    @if (!empty($item['opsis']))
                                        <div class="flex flex-wrap gap-1 pt-0.5">
                                            @foreach ($item['opsis'] as $op)
                                                <span class="px-1.5 py-0.5 rounded border text-[11px] {{ $op['is_benar'] ? 'bg-success-50 border-success-300 text-success-800 font-bold' : 'bg-neutral-50 border-neutral-200 text-neutral-600' }}">
                                                    {{ $op['label'] }}. {{ \Illuminate\Support\Str::limit($op['teks'], 28) }} @if($op['is_benar']) &#10003; @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @elseif (!empty($item['kunci_jawaban_singkat']))
                                        <p class="text-[11px] text-neutral-600">Kunci/Pedoman: <strong>{{ $item['kunci_jawaban_singkat'] }}</strong></p>
                                    @endif
                                </div>
                            @empty
                                <div class="p-8 text-center text-xs text-neutral-400">
                                    Tempelkan teks soal di sebelah kiri untuk melihat pratinjau otomatis.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                @if (!empty($pasteImportErrors))
                    <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-xs text-danger-800 space-y-1">
                        <p class="font-bold">Catatan / Kesalahan:</p>
                        @foreach ($pasteImportErrors as $err)
                            <p>&bull; {{ $err }}</p>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-5 flex items-center justify-end space-x-3 pt-3 border-t border-neutral-200 dark:border-neutral-800 shrink-0">
                <button
                    type="button"
                    wire:click="closeWordPasteModal"
                    class="px-4 py-2 border border-neutral-300 dark:border-neutral-700 rounded-md text-xs font-medium text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="processWordPasteImport"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-xs font-semibold transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="processWordPasteImport">Simpan {{ count($pasteParsedItems) > 0 ? count($pasteParsedItems).' Soal' : 'Hasil Copas' }}</span>
                    <span wire:loading wire:target="processWordPasteImport">Menyimpan Soal...</span>
                </button>
            </div>
        </div>
    </div>
@endif
