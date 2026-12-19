@if ($isWordDocxModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-neutral-900/60 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl shadow-xl max-w-3xl w-full p-6 max-h-[92vh] flex flex-col" @click.away="$wire.closeWordDocxModal()">
            <div class="flex items-center justify-between pb-3 border-b border-neutral-200 dark:border-neutral-800 shrink-0">
                <div>
                    <h3 class="text-lg font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-xs font-extrabold">.DOCX</span>
                        <span>Import Soal dari Dokumen Word (.docx)</span>
                    </h3>
                    <p class="text-xs text-neutral-500 mt-0.5">Mendukung format Tabel Word dan List bernomor (termasuk gambar tertanam di soal/opsi).</p>
                </div>
                <button type="button" wire:click="closeWordDocxModal" class="text-neutral-400 hover:text-neutral-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="mt-4 space-y-4 overflow-y-auto pr-1 flex-1">
                <!-- Banner Info / Template -->
                <div class="p-3 bg-blue-50/70 dark:bg-blue-950/30 rounded-lg border border-blue-200 dark:border-blue-900 space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="text-xs text-blue-900 dark:text-blue-200">
                            <p class="font-semibold">Unduh Template Word (.docx) Resmi per Tipe Soal atau Lengkap:</p>
                            <p class="text-[11px] opacity-85">Gambar yang disisipkan (Insert Picture) ikut terekstrak otomatis ke WebP.</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a
                                href="{{ route('guru.soal.word-template', ['format' => 'tabel']) }}"
                                class="inline-flex items-center px-2.5 py-1.5 bg-white hover:bg-blue-50 text-blue-700 border border-blue-300 text-xs font-semibold rounded-md transition"
                                title="Alternatif template bentuk Tabel Word (semua tipe)"
                            >
                                Versi Tabel
                            </a>
                            <a
                                href="{{ route('guru.soal.word-template') }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                <span>Semua Tipe (.docx)</span>
                            </a>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-blue-200/70 dark:border-blue-800/70 text-[11px]">
                        <span class="font-semibold text-blue-900 dark:text-blue-200 mr-1">Template per Tipe (12 Jenis + Wacana):</span>
                        @foreach (\App\Models\Soal::typeLabels() as $typeKey => $typeLabel)
                            <a href="{{ route('guru.soal.word-template', ['tipe' => $typeKey]) }}" class="px-2 py-1 rounded bg-white hover:bg-blue-100 text-blue-800 border border-blue-200 font-semibold transition">{{ $typeLabel }}</a>
                        @endforeach
                        <a href="{{ route('guru.soal.word-template', ['tipe' => \App\Services\WordTemplateExportService::WACANA_TYPE]) }}" class="px-2 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white border border-indigo-600 font-semibold transition">Wacana Terpadu</a>
                    </div>
                </div>

                <!-- Target Mapel / Paket / Poin -->
                @isset($paket)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2 p-2.5 bg-neutral-50 dark:bg-neutral-800 rounded-md border border-neutral-200 dark:border-neutral-700 text-xs">
                            <span class="text-neutral-500 block">Paket & Mapel Tujuan (Terkunci):</span>
                            <strong class="text-neutral-900 dark:text-white">{{ $paket->nama }} &mdash; {{ $paket->mataPelajaran->nama ?? 'Umum' }}</strong>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Poin Default</label>
                            <input type="text" inputmode="decimal" placeholder="1.0 / 2.5" wire:model.live.debounce.400ms="wordDefaultPoin" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                            @error('wordDefaultPoin') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select wire:model="wordTargetMapelId" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                                <option value="">-- Pilih Mapel --</option>
                                @foreach ($mapels as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                                @endforeach
                            </select>
                            @error('wordTargetMapelId') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Paket Bank Soal (Opsional)</label>
                            <select wire:model="wordTargetKategoriId" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                                <option value="">-- Tanpa Paket / Umum --</option>
                                @foreach ($kategoris as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Poin Default</label>
                            <input type="text" inputmode="decimal" placeholder="1.0 / 2.5" wire:model.live.debounce.400ms="wordDefaultPoin" class="w-full px-3 py-2 text-xs border border-neutral-300 dark:border-neutral-700 rounded-md bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white">
                            @error('wordDefaultPoin') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endisset

                <!-- Input File .docx -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Unggah Berkas Microsoft Word (.docx) <span class="text-danger">*</span></label>
                    <input
                        type="file"
                        wire:model="wordDocxFile"
                        accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                        class="w-full text-xs text-neutral-700 dark:text-neutral-300 border border-neutral-300 dark:border-neutral-700 rounded-md p-2 focus:outline-none focus:border-primary"
                    />
                    <div wire:loading wire:target="wordDocxFile" class="text-xs text-blue-600 mt-1.5 font-medium">
                        Membaca isi dokumen .docx &amp; mengekstrak gambar...
                    </div>
                    @error('wordDocxFile')
                        <p class="text-xs text-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if (!empty($wordImportErrors))
                    <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-xs text-danger-800 space-y-1">
                        <p class="font-bold">Catatan / Kesalahan:</p>
                        @foreach ($wordImportErrors as $err)
                            <p>&bull; {{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <!-- Preview Hasil Parse .docx -->
                @if (!empty($wordParsedItems))
                    <div class="border border-neutral-200 dark:border-neutral-700 rounded-lg overflow-hidden">
                        <div class="px-3.5 py-2 bg-neutral-100 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700 flex items-center justify-between text-xs">
                            <span class="font-bold text-neutral-800 dark:text-neutral-200">
                                Pratinjau Terdeteksi: {{ count($wordParsedItems) }} Butir Soal
                            </span>
                            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold text-[11px]">
                                Mode: {{ $wordPreviewMode === 'table' ? 'Tabel Word' : 'Paragraf / List' }}
                            </span>
                        </div>
                        <div class="max-h-60 overflow-y-auto divide-y divide-neutral-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @foreach ($wordParsedItems as $item)
                                <div class="p-3 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-neutral-900 dark:text-white">#{{ $item['nomor'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 font-medium text-[10px]">
                                                {{ strtoupper(str_replace('_', ' ', $item['tipe'])) }}
                                            </span>
                                            <span class="text-[11px] text-neutral-500">{{ $item['poin'] }} poin</span>
                                            @if (!empty($item['wacana_judul']))
                                                <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold text-[10px]">Wacana: {{ \Illuminate\Support\Str::limit($item['wacana_judul'], 24) }}</span>
                                            @endif
                                            @if (!empty($item['has_media']))
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold text-[10px]">+Gambar Soal</span>
                                            @endif
                                        </div>
                                        @if (!empty($item['warnings']))
                                            <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                                                {{ implode('; ', $item['warnings']) }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-neutral-800 dark:text-neutral-200 line-clamp-2">{{ $item['pertanyaan'] ?: '(Pertanyaan berbasis gambar)' }}</p>
                                    @if (!empty($item['opsis']))
                                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                                            @foreach ($item['opsis'] as $op)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded border text-[11px] {{ $op['is_benar'] ? 'bg-success-50 border-success-300 text-success-800 font-bold' : 'bg-neutral-50 border-neutral-200 text-neutral-600' }}">
                                                    <span>{{ $op['label'] }}. {{ \Illuminate\Support\Str::limit($op['teks'], 32) }}</span>
                                                    @if (!empty($op['has_media']))
                                                        <span class="text-[9px] px-1 rounded bg-emerald-100 text-emerald-800">IMG</span>
                                                    @endif
                                                    @if ($op['is_benar']) <span>&#10003;</span> @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-5 flex items-center justify-end space-x-3 pt-3 border-t border-neutral-200 dark:border-neutral-800 shrink-0">
                <button
                    type="button"
                    wire:click="closeWordDocxModal"
                    class="px-4 py-2 border border-neutral-300 dark:border-neutral-700 rounded-md text-xs font-medium text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="processWordDocxImport"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-xs font-semibold transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="processWordDocxImport">Simpan {{ count($wordParsedItems) > 0 ? count($wordParsedItems).' Soal' : 'dari .docx' }}</span>
                    <span wire:loading wire:target="processWordDocxImport">Menyimpan &amp; Mengoptimasi Gambar...</span>
                </button>
            </div>
        </div>
    </div>
@endif
