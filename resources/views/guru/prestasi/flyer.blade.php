@extends($layout ?? 'layouts.guru')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Abril+Fatface&family=Alex+Brush&family=Anton&family=Archivo+Black&family=Barlow+Condensed:wght@600;700;800&family=Bebas+Neue&family=Black+Ops+One&family=Bungee&family=Chakra+Petch:wght@600;700&family=Cinzel:wght@600;700;900&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,700&family=DM+Sans:wght@500;700&family=Dancing+Script:wght@600;700&family=EB+Garamond:wght@600;700&family=Fraunces:wght@600;700;900&family=Great+Vibes&family=Inter:wght@500;700;900&family=Libre+Baskerville:wght@700&family=Lobster&display=swap" />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,600;0,700;1,700&family=Merriweather:wght@700;900&family=Montserrat:wght@500;600;700;800;900&family=Nunito:wght@600;700;800;900&family=Oswald:wght@500;600;700&family=Outfit:wght@500;700;800&family=Pacifico&family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Poppins:wght@500;600;700;800;900&family=Quicksand:wght@600;700&family=Raleway:wght@500;600;700;800&family=Righteous&family=Rubik:wght@600;700;800&family=Russo+One&family=Sacramento&family=Sora:wght@600;700;800&family=Teko:wght@500;600;700&family=Work+Sans:wght@600;700;800&display=swap" />
<div
    class="space-y-6"
    x-data="cbtFlyerGenerator(@js($initialData), @js($presets ?? []), @js($presetStoreUrl ?? ''), @js($presetDestroyBaseUrl ?? ''), @js((bool) ($canManagePresets ?? false)), @js($batchItems ?? []), @js($batchZipUrl ?? ''))"
    x-init="init()"
>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-neutral-500 mb-1">
                <a href="{{ $backUrl }}" class="hover:text-primary font-semibold">&larr; Kembali ke Data Anak Berprestasi</a>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Generator Flyer &amp; Twibbon Kejuaraan</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Pilih desain, sesuaikan teks &amp; posisi foto, lalu unduh langsung sebagai <strong>JPG / PNG resolusi tinggi</strong>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                @click="download('png')"
                class="px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-neutral-50 text-xs font-bold cursor-pointer"
            >
                Download PNG
            </button>
            <button
                type="button"
                @click="download('jpeg')"
                class="px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold shadow-xs cursor-pointer"
            >
                Download JPG
            </button>
        </div>
    </div>

    <template x-if="batchItems.length > 0">
        <div class="rounded-2xl bg-indigo-50/90 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 p-4 space-y-3 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="text-xs font-extrabold text-indigo-900 dark:text-indigo-200 uppercase tracking-wide">
                        Mode Download Massal (Batch ZIP) &mdash; <span x-text="batchItems.length"></span> Siswa
                    </div>
                    <p class="text-[11px] text-indigo-700 dark:text-indigo-300 mt-0.5">
                        Atur template, preset desain, font, warna, atau posisi teks di bawah, lalu klik <strong>Generate &amp; Download ZIP</strong>.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select x-model="batchFormat" :disabled="batchRunning" class="px-2.5 py-2 rounded-xl border border-indigo-200 dark:border-indigo-700 bg-white dark:bg-neutral-900 text-xs font-bold">
                        <option value="jpeg">Format JPG</option>
                        <option value="png">Format PNG</option>
                    </select>
                    <button
                        type="button"
                        @click="downloadBatchZip()"
                        :disabled="batchRunning"
                        class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer disabled:opacity-60"
                    >
                        <span x-show="!batchRunning">Generate &amp; Download ZIP (<span x-text="batchItems.length"></span>)</span>
                        <span x-show="batchRunning" x-text="batchStatus"></span>
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                <template x-for="(item, idx) in batchItems" :key="item.id">
                    <button
                        type="button"
                        @click="previewBatchItem(item)"
                        :disabled="batchRunning"
                        class="px-2.5 py-1 rounded-lg border border-indigo-200 dark:border-indigo-700 bg-white/90 dark:bg-neutral-900 text-[11px] font-semibold text-neutral-800 dark:text-neutral-200 hover:border-indigo-500 hover:text-indigo-700 cursor-pointer"
                        :title="item.peringkat + ' - ' + item.nama_lomba"
                    >
                        <span class="text-indigo-600 font-bold" x-text="(idx + 1) + '.'"></span>
                        <span x-text="item.nama"></span>
                    </button>
                </template>
            </div>
            <div x-show="batchRunning" class="w-full h-2 rounded-full bg-indigo-200/70 overflow-hidden">
                <div class="h-full bg-indigo-600 transition-all duration-200" :style="`width: ${batchProgress}%`"></div>
            </div>
            <div x-show="batchError" x-text="batchError" class="text-[11px] font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-1.5"></div>
        </div>
    </template>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Panel Kontrol (Kiri) -->
        <div class="xl:col-span-5 space-y-3">
            <!-- Kontrol Collapse Semua -->
            <div class="flex items-center justify-between px-1 text-[11px]">
                <span class="font-semibold text-neutral-500">Panel Pengaturan (klik judul card untuk lipat)</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="setAllCards(true)" class="font-semibold text-primary hover:underline cursor-pointer">Buka Semua</button>
                    <span class="text-neutral-300 dark:text-neutral-700">|</span>
                    <button type="button" @click="setAllCards(false)" class="font-semibold text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200 hover:underline cursor-pointer">Tutup Semua</button>
                </div>
            </div>

            <!-- 0. Preset Desain Sekolah (1-Klik Pakai Lagi) -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-indigo-200 dark:border-indigo-800/60 shadow-xs overflow-hidden">
                <button
                    type="button"
                    @click="openCards.presets = !openCards.presets"
                    class="w-full flex items-center justify-between px-4 py-3 text-left cursor-pointer hover:bg-indigo-50/40 dark:hover:bg-neutral-800/50 transition"
                >
                    <span class="text-xs font-bold text-indigo-700 dark:text-indigo-300">Preset Desain Sekolah (<span x-text="presets.length"></span>)</span>
                    <svg class="w-4 h-4 text-neutral-500 transition-transform duration-200" :class="openCards.presets ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="openCards.presets" class="px-4 pb-4 pt-2 space-y-2.5 border-t border-indigo-100 dark:border-neutral-800 text-xs">
                    <div x-show="presetMessage" x-text="presetMessage" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold"></div>
                    <template x-if="canManagePresets">
                        <div class="flex gap-2">
                            <input
                                type="text"
                                x-model="newPresetName"
                                placeholder="Nama preset (cth: Standar OSN)"
                                class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"
                            />
                            <button
                                type="button"
                                @click="savePreset()"
                                :disabled="presetSaving"
                                class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer shrink-0 disabled:opacity-60"
                            >
                                <span x-text="presetSaving ? 'Menyimpan...' : 'Simpan'"></span>
                            </button>
                        </div>
                    </template>
                    <div x-show="presets.length === 0" class="text-[11px] text-neutral-500">
                        Belum ada preset tersimpan. Atur desain, font, warna &amp; posisi lalu klik <strong>Simpan</strong>.
                    </div>
                    <div x-show="presets.length > 0" class="space-y-1.5 max-h-40 overflow-y-auto">
                        <template x-for="pr in presets" :key="pr.key">
                            <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/50">
                                <button
                                    type="button"
                                    @click="applyPreset(pr)"
                                    class="flex-1 text-left font-semibold text-neutral-800 dark:text-neutral-200 hover:text-indigo-600 cursor-pointer truncate"
                                    x-text="pr.name"
                                ></button>
                                <button
                                    type="button"
                                    @click="applyPreset(pr)"
                                    class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-700 hover:bg-indigo-200 text-[10px] font-bold cursor-pointer shrink-0"
                                >
                                    Pakai
                                </button>
                                <template x-if="canManagePresets">
                                    <button
                                        type="button"
                                        @click="deletePreset(pr.key)"
                                        class="px-2 py-0.5 rounded text-rose-600 hover:bg-rose-50 text-[10px] font-bold cursor-pointer shrink-0"
                                    >
                                        Hapus
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- 1. Template & Rasio -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xs overflow-hidden">
                <button
                    type="button"
                    @click="openCards.design = !openCards.design"
                    class="w-full flex items-center justify-between px-4 py-3 text-left cursor-pointer hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition"
                >
                    <span class="text-xs font-bold text-neutral-800 dark:text-neutral-200">1–3. Template, Warna &amp; Ukuran</span>
                    <svg class="w-4 h-4 text-neutral-500 transition-transform duration-200" :class="openCards.design ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="openCards.design" class="px-4 pb-4 pt-1 space-y-4 border-t border-neutral-100 dark:border-neutral-800">
                    <div>
                        <label class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-2">1. Pilih Template Desain</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <template x-for="tpl in templates" :key="tpl.key">
                            <button
                                type="button"
                                @click="template = tpl.key; render()"
                                :class="template === tpl.key ? 'border-primary bg-primary-50/70 text-primary ring-2 ring-primary/20' : 'border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50'"
                                class="px-2.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer text-center"
                            >
                                <span class="block" x-text="tpl.label"></span>
                                <span class="block text-[10px] font-normal opacity-75" x-text="tpl.desc"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Upload Frame Twibbon Custom -->
                <div x-show="template === 'custom'" style="display: none;" class="p-3 rounded-xl border border-dashed border-primary/50 bg-primary-50/40 space-y-3">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-primary">Upload Frame Twibbon PNG Transparan</label>
                        <input type="file" accept="image/png" @change="onFrameUpload($event)" class="block w-full text-[11px]" />
                        <p class="text-[10px] text-neutral-500">Gunakan PNG transparan buatan Canva/Photoshop (area foto dibiarkan berlubang/transparan).</p>
                    </div>

                    <div class="pt-2 border-t border-primary/20 space-y-2.5 text-[11px]">
                        <div class="flex items-center justify-between gap-2">
                            <label class="flex items-center gap-2 font-bold text-neutral-800 dark:text-neutral-200 cursor-pointer">
                                <input type="checkbox" x-model="customTextEnabled" @change="render()" class="rounded border-neutral-300 text-primary focus:ring-primary" />
                                <span>Tampilkan Teks (Atur per Teks)</span>
                            </label>
                            <button type="button" @click="resetAllTextPositions()" class="text-[10px] font-bold text-primary hover:underline cursor-pointer shrink-0">Reset Semua</button>
                        </div>

                        <div x-show="customTextEnabled" class="space-y-2.5">
                            <!-- Pilih layer teks -->
                            <div class="grid grid-cols-3 gap-1">
                                <button
                                    type="button"
                                    @click="selectedTextLayer = 'nama'; dragMode = 'text'"
                                    :class="selectedTextLayer === 'nama' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                                    class="px-2 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                                >
                                    Nama
                                </button>
                                <button
                                    type="button"
                                    @click="selectedTextLayer = 'detail'; dragMode = 'text'"
                                    :class="selectedTextLayer === 'detail' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                                    class="px-2 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                                >
                                    Juara &amp; Lomba
                                </button>
                                <button
                                    type="button"
                                    @click="selectedTextLayer = 'meta'; dragMode = 'text'"
                                    :class="selectedTextLayer === 'meta' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                                    class="px-2 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                                >
                                    Kelas &amp; Sekolah
                                </button>
                            </div>

                            <!-- Kontrol layer aktif -->
                            <div class="p-2.5 rounded-lg bg-white/80 dark:bg-neutral-900/60 border border-primary/20 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="flex items-center gap-1.5 font-semibold text-neutral-800 dark:text-neutral-200 cursor-pointer">
                                        <input type="checkbox" x-model="customLayers[selectedTextLayer].show" @change="render()" class="rounded border-neutral-300 text-primary" />
                                        <span>Tampilkan "<span x-text="layerLabel(selectedTextLayer)"></span>"</span>
                                    </label>
                                    <label class="flex items-center gap-1.5 text-neutral-700 dark:text-neutral-300 cursor-pointer">
                                        <input type="checkbox" x-model="customLayers[selectedTextLayer].bg" @change="render()" class="rounded border-neutral-300 text-primary" />
                                        <span>Latar Gelap</span>
                                    </label>
                                </div>

                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="block text-neutral-500 mb-0.5">Posisi X (<span x-text="Math.round(customLayers[selectedTextLayer].posX)"></span>%)</label>
                                        <input type="range" min="5" max="95" step="1" x-model.number="customLayers[selectedTextLayer].posX" @input="render()" class="w-full" />
                                    </div>
                                    <div>
                                        <label class="block text-neutral-500 mb-0.5">Posisi Y (<span x-text="Math.round(customLayers[selectedTextLayer].posY)"></span>%)</label>
                                        <input type="range" min="5" max="95" step="1" x-model.number="customLayers[selectedTextLayer].posY" @input="render()" class="w-full" />
                                    </div>
                                    <div>
                                        <label class="block text-neutral-500 mb-0.5">Font (<span x-text="customLayers[selectedTextLayer].size"></span>px)</label>
                                        <input type="range" min="14" max="96" step="1" x-model.number="customLayers[selectedTextLayer].size" @input="render()" class="w-full" />
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1">
                                        <input type="color" x-model="customLayers[selectedTextLayer].color" @input="render()" class="w-6 h-6 rounded cursor-pointer border border-neutral-300" />
                                        <button type="button" @click="customLayers[selectedTextLayer].color = '#ffffff'; render()" class="px-1.5 py-0.5 rounded border border-neutral-300 bg-white text-neutral-900 text-[10px] cursor-pointer">Putih</button>
                                        <button type="button" @click="customLayers[selectedTextLayer].color = '#0f172a'; render()" class="px-1.5 py-0.5 rounded border border-neutral-300 bg-neutral-900 text-white text-[10px] cursor-pointer">Hitam</button>
                                        <button type="button" @click="customLayers[selectedTextLayer].color = '#fde68a'; render()" class="px-1.5 py-0.5 rounded border border-amber-300 bg-amber-100 text-amber-900 text-[10px] cursor-pointer">Emas</button>
                                    </div>
                                    <div class="inline-flex rounded-lg border border-neutral-300 overflow-hidden bg-white dark:bg-neutral-800">
                                        <button type="button" @click="customLayers[selectedTextLayer].align = 'left'; render()" :class="customLayers[selectedTextLayer].align === 'left' ? 'bg-primary text-white' : 'text-neutral-600'" class="px-2 py-0.5 text-[10px] font-bold cursor-pointer">Kiri</button>
                                        <button type="button" @click="customLayers[selectedTextLayer].align = 'center'; render()" :class="customLayers[selectedTextLayer].align === 'center' ? 'bg-primary text-white' : 'text-neutral-600'" class="px-2 py-0.5 text-[10px] font-bold cursor-pointer">Tengah</button>
                                        <button type="button" @click="customLayers[selectedTextLayer].align = 'right'; render()" :class="customLayers[selectedTextLayer].align === 'right' ? 'bg-primary text-white' : 'text-neutral-600'" class="px-2 py-0.5 text-[10px] font-bold cursor-pointer">Kanan</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Warna Aksen -->
                <div x-show="!['custom', 'cyber', 'royal_gold', 'energy_arena', 'minimalis', 'seni', 'sporty'].includes(template)">
                    <label class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-2">2. Warna Aksen</label>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="p in palettes" :key="p.key">
                            <button
                                type="button"
                                @click="palette = p.key; render()"
                                :class="palette === p.key ? 'ring-2 ring-offset-2 ring-neutral-900 dark:ring-white' : 'opacity-80 hover:opacity-100'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full border border-neutral-200 text-[11px] font-bold cursor-pointer bg-white text-neutral-800"
                            >
                                <span class="w-3 h-3 rounded-full" :style="'background:' + p.primary"></span>
                                <span x-text="p.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Rasio Kanvas -->
                <div>
                    <label class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-2">3. Ukuran / Rasio</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="ratio = 'portrait'; render()"
                            :class="ratio === 'portrait' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer"
                        >
                            Portrait 4:5 (1080×1350)
                        </button>
                        <button
                            type="button"
                            @click="ratio = 'square'; render()"
                            :class="ratio === 'square' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer"
                        >
                            Square 1:1 (1080×1080)
                        </button>
                    </div>
                </div>

                <!-- Mode Polaroid: 1 Siswa vs Podium Juara 1, 2, 3 -->
                <div x-show="template === 'polaroid'" class="pt-2 border-t border-neutral-200 dark:border-neutral-700 space-y-2">
                    <label class="block text-xs font-bold text-neutral-800 dark:text-neutral-200">Mode Polaroid</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="polaroidMode = 'single'; render()"
                            :class="polaroidMode === 'single' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer"
                        >
                            1 Siswa
                        </button>
                        <button
                            type="button"
                            @click="polaroidMode = 'podium'; render()"
                            :class="polaroidMode === 'podium' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer"
                        >
                            Juara 1, 2, 3 (Podium)
                        </button>
                    </div>
                </div>
                </div>
            </div>

            <!-- Editor Juara 1, 2, 3 (muncul di mode Polaroid Podium) -->
            <div x-show="template === 'polaroid' && polaroidMode === 'podium'" style="display: none;" class="rounded-2xl bg-white dark:bg-neutral-900 border border-amber-300 dark:border-amber-700/60 shadow-xs text-xs overflow-hidden">
                <button
                    type="button"
                    @click="openCards.podium = !openCards.podium"
                    class="w-full flex items-center justify-between px-4 py-3 text-left cursor-pointer hover:bg-amber-50/50 dark:hover:bg-neutral-800/50 transition"
                >
                    <span class="font-bold text-neutral-800 dark:text-neutral-200">Data Podium Juara 1, 2, 3</span>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-semibold text-amber-600 dark:text-amber-400">Emas • Perak • Perunggu</span>
                        <svg class="w-4 h-4 text-neutral-500 transition-transform duration-200" :class="openCards.podium ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>
                <div x-show="openCards.podium" class="px-4 pb-4 pt-2 space-y-2.5 border-t border-amber-100 dark:border-neutral-800">
                    <template x-for="rank in [1, 2, 3]" :key="'pod-' + rank">
                        <div class="p-2.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/50 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[11px]" :class="rank === 1 ? 'text-amber-600' : (rank === 2 ? 'text-slate-600 dark:text-slate-300' : 'text-orange-700 dark:text-orange-400')" x-text="'Juara ' + rank + (rank === 1 ? ' (Emas)' : (rank === 2 ? ' (Perak)' : ' (Perunggu)'))"></span>
                                <label class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">
                                    <span>Upload Foto</span>
                                    <input type="file" accept="image/*" class="hidden" @change="onPodiumPhotoUpload(rank, $event)" />
                                </label>
                            </div>
                            <input type="text" x-model="podium[rank].nama" @input="render()" :placeholder="'Nama Juara ' + rank" class="w-full px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 font-semibold text-[11px]" />
                            <input type="text" x-model="podium[rank].sub" @input="render()" :placeholder="'Kelas / Lomba Juara ' + rank" class="w-full px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-[11px]" />
                        </div>
                    </template>
                </div>
            </div>

            <!-- 2. Foto Siswa & Posisi -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xs overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition">
                    <button type="button" @click="openCards.photo = !openCards.photo" class="flex-1 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-neutral-800 dark:text-neutral-200">4. Foto Siswa (Opsional)</span>
                        <svg class="w-4 h-4 text-neutral-500 transition-transform duration-200 mr-2" :class="openCards.photo ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <button type="button" @click="resetPhotoPosition()" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer shrink-0">Reset</button>
                </div>
                <div x-show="openCards.photo" class="px-4 pb-4 pt-2 space-y-3 border-t border-neutral-100 dark:border-neutral-800">
                <input type="file" accept="image/*" @change="onPhotoUpload($event)" class="block w-full text-xs text-neutral-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary hover:file:bg-primary-100" />
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1 text-[11px]">
                    <div>
                        <label class="block text-neutral-500 mb-0.5">Zoom (<span x-text="Math.round(photoScale * 100)"></span>%)</label>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="adjustZoom(-0.1)" class="w-6 h-6 rounded border border-neutral-300 dark:border-neutral-700 font-bold hover:bg-neutral-100 cursor-pointer shrink-0">−</button>
                            <input type="range" min="0.4" max="3" step="0.05" x-model.number="photoScale" @input="render()" class="w-full" />
                            <button type="button" @click="adjustZoom(0.1)" class="w-6 h-6 rounded border border-neutral-300 dark:border-neutral-700 font-bold hover:bg-neutral-100 cursor-pointer shrink-0">+</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-neutral-500 mb-0.5">Geser X (<span x-text="photoX"></span>)</label>
                        <input type="range" min="-500" max="500" step="2" x-model.number="photoX" @input="render()" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-neutral-500 mb-0.5">Geser Y (<span x-text="photoY"></span>)</label>
                        <input type="range" min="-500" max="500" step="2" x-model.number="photoY" @input="render()" class="w-full" />
                    </div>
                </div>
                <p class="text-[10px] text-neutral-500">Tips: Anda juga bisa <strong>seret (drag)</strong> langsung di pratinjau untuk menggeser foto dan <strong>scroll mouse</strong> untuk zoom in/out.</p>
                </div>
            </div>

            <!-- 3. Teks Flyer -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xs text-xs overflow-hidden">
                <button
                    type="button"
                    @click="openCards.text = !openCards.text"
                    class="w-full flex items-center justify-between px-4 py-3 text-left cursor-pointer hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition"
                >
                    <span class="font-bold text-neutral-800 dark:text-neutral-200">5. Teks Flyer, Kejuaraan &amp; Font</span>
                    <svg class="w-4 h-4 text-neutral-500 transition-transform duration-200" :class="openCards.text ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="openCards.text" class="px-4 pb-4 pt-2 space-y-3 border-t border-neutral-100 dark:border-neutral-800">

                <!-- Pilihan Google Fonts (Bisa Semua atau Per Teks) -->
                <div class="p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/70 border border-neutral-200 dark:border-neutral-700 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-[11px] font-bold text-neutral-700 dark:text-neutral-200">Pilih Font (Per Elemen / Semua)</label>
                        <button
                            type="button"
                            @click="resetAllFonts()"
                            class="text-[10px] font-semibold text-primary hover:underline cursor-pointer"
                        >
                            Reset Font
                        </button>
                    </div>

                    <!-- Pilih target teks yang mau diganti fontnya -->
                    <div class="flex flex-wrap gap-1">
                        <button
                            type="button"
                            @click="fontTarget = 'all'"
                            :class="fontTarget === 'all' ? 'bg-neutral-900 text-white border-neutral-900 dark:bg-white dark:text-neutral-900' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                            class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer"
                        >
                            Semua
                        </button>
                        <template x-if="template !== 'custom'">
                            <span class="contents">
                                <button type="button" @click="fontTarget = 'headline'" :class="fontTarget === 'headline' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Judul</button>
                                <button type="button" @click="fontTarget = 'nama'" :class="fontTarget === 'nama' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Nama</button>
                                <button type="button" @click="fontTarget = 'kelas'" :class="fontTarget === 'kelas' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Kelas</button>
                                <button type="button" @click="fontTarget = 'peringkat'" :class="fontTarget === 'peringkat' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Juara</button>
                                <button type="button" @click="fontTarget = 'lomba'" :class="fontTarget === 'lomba' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Lomba</button>
                                <button type="button" @click="fontTarget = 'penyelenggara'" :class="fontTarget === 'penyelenggara' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Penyelenggara</button>
                                <button type="button" x-show="template === 'polaroid'" @click="fontTarget = 'info'" :class="fontTarget === 'info' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Ucapan</button>
                                <button type="button" @click="fontTarget = 'footer'" :class="fontTarget === 'footer' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Footer</button>
                            </span>
                        </template>
                        <template x-if="template === 'custom'">
                            <span class="contents">
                                <button type="button" @click="fontTarget = 'nama'" :class="fontTarget === 'nama' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Nama</button>
                                <button type="button" @click="fontTarget = 'detail'" :class="fontTarget === 'detail' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Juara &amp; Lomba</button>
                                <button type="button" @click="fontTarget = 'meta'" :class="fontTarget === 'meta' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-900 text-neutral-600 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'" class="px-2 py-1 rounded-md border text-[10px] font-bold cursor-pointer">Kelas &amp; Sekolah</button>
                            </span>
                        </template>
                    </div>

                    <select
                        :value="currentTargetFont"
                        @change="selectFont($event.target.value)"
                        class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-600 bg-white dark:bg-neutral-900 text-xs font-semibold"
                    >
                        <template x-for="f in fonts" :key="f.key">
                            <option :value="f.key" x-text="f.label + ' — ' + f.category"></option>
                        </template>
                    </select>
                    <div class="flex flex-wrap gap-1.5 pt-0.5 max-h-40 overflow-y-auto">
                        <template x-for="f in fonts" :key="'chip-' + f.key">
                            <button
                                type="button"
                                @click="selectFont(f.key)"
                                :class="currentTargetFont === f.key ? 'bg-primary text-white border-primary shadow-xs' : 'bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-200 border-neutral-300 dark:border-neutral-700 hover:border-primary/60'"
                                :style="f.key !== 'default' ? 'font-family:' + f.family : ''"
                                class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition cursor-pointer"
                                x-text="f.label"
                            ></button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Judul Atas</label>
                        <input type="text" x-model="form.headline" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Nama Siswa</label>
                        <input type="text" x-model="form.nama" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-semibold" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Kelas</label>
                        <input type="text" x-model="form.kelas" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Peringkat / Juara</label>
                        <input type="text" x-model="form.peringkat" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-semibold" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Nama / Cabang Lomba</label>
                        <input type="text" x-model="form.nama_lomba" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Kategori</label>
                        <input type="text" x-model="form.kategori" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Tingkat</label>
                        <input type="text" x-model="form.tingkat" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Penyelenggara</label>
                        <input type="text" x-model="form.penyelenggara" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Nama Sekolah</label>
                        <input type="text" x-model="form.school_name" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Tahun Pelajaran</label>
                        <input type="text" x-model="form.tahun_pelajaran" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div x-show="template === 'polaroid'" class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Ucapan Apresiasi (Bawah Polaroid)</label>
                        <textarea rows="2" x-model="form.ucapan" @input="render()" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>
                    <div x-show="template !== 'custom'">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Telepon Footer</label>
                        <input type="text" x-model="form.school_phone" @input="render()" placeholder="(0274) 391037" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div x-show="template !== 'custom'">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Instagram / Sosmed</label>
                        <input type="text" x-model="form.school_social" @input="render()" placeholder="@smp2wonosari" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                    <div x-show="template !== 'custom'" class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-neutral-500 mb-0.5">Website Footer</label>
                        <input type="text" x-model="form.school_website" @input="render()" placeholder="www.sekolah.sch.id" class="w-full px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800" />
                    </div>
                </div>
                </div>
            </div>

            <!-- 4. Posisi & Ukuran Teks (Semua Template Preset) -->
            <div x-show="template !== 'custom'" class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xs text-[11px] overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition">
                    <button type="button" @click="openCards.style = !openCards.style" class="flex-1 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-neutral-800 dark:text-neutral-200">6. Geser, Ukuran &amp; Warna Teks</span>
                        <svg class="w-4 h-4 text-neutral-500 transition-transform duration-200 mr-2" :class="openCards.style ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <button type="button" @click="resetPresetTextOffsets()" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer shrink-0">Reset</button>
                </div>
                <div x-show="openCards.style" class="px-4 pb-4 pt-2 space-y-3 border-t border-neutral-100 dark:border-neutral-800">
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-1">
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'headline'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'headline' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Judul
                    </button>
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'nama'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'nama' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Nama
                    </button>
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'kelas'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'kelas' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Kelas
                    </button>
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'peringkat'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'peringkat' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Juara
                    </button>
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'lomba'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'lomba' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Lomba
                    </button>
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'penyelenggara'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'penyelenggara' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                        title="Penyelenggara"
                    >
                        Panitia
                    </button>
                    <button
                        type="button"
                        x-show="template === 'polaroid'"
                        @click="selectedPresetLayer = 'info'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'info' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Ucapan
                    </button>
                    <button
                        type="button"
                        @click="selectedPresetLayer = 'footer'; dragMode = 'text'"
                        :class="selectedPresetLayer === 'footer' ? 'bg-primary text-white border-primary' : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-300 dark:border-neutral-700'"
                        class="px-1.5 py-1.5 rounded-lg border text-[10px] font-bold cursor-pointer truncate"
                    >
                        Footer
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-neutral-500 mb-0.5">Geser X (<span x-text="Math.round(textOffsets[selectedPresetLayer].x)"></span>)</label>
                        <input type="range" min="-420" max="420" step="2" x-model.number="textOffsets[selectedPresetLayer].x" @input="render()" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-neutral-500 mb-0.5">Geser Y (<span x-text="Math.round(textOffsets[selectedPresetLayer].y)"></span>)</label>
                        <input type="range" min="-600" max="600" step="2" x-model.number="textOffsets[selectedPresetLayer].y" @input="render()" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-neutral-500 mb-0.5">Ukuran (<span x-text="getPresetPt(selectedPresetLayer)"></span> pt)</label>
                        <input
                            type="range"
                            min="10"
                            max="96"
                            step="1"
                            :value="getPresetPt(selectedPresetLayer)"
                            @input="setPresetPt(selectedPresetLayer, $event.target.value)"
                            class="w-full"
                        />
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-neutral-200 dark:border-neutral-700">
                    <div class="flex items-center gap-1.5">
                        <span class="text-neutral-500">Warna:</span>
                        <input
                            type="color"
                            :value="layerColors[selectedPresetLayer] || '#ffffff'"
                            @input="layerColors[selectedPresetLayer] = $event.target.value; render()"
                            class="w-7 h-7 rounded cursor-pointer border border-neutral-300 dark:border-neutral-600"
                        />
                        <button type="button" @click="layerColors[selectedPresetLayer] = '#ffffff'; render()" class="px-1.5 py-0.5 rounded border border-neutral-300 bg-white text-neutral-900 text-[10px] cursor-pointer">Putih</button>
                        <button type="button" @click="layerColors[selectedPresetLayer] = '#0f172a'; render()" class="px-1.5 py-0.5 rounded border border-neutral-300 bg-neutral-900 text-white text-[10px] cursor-pointer">Hitam</button>
                        <button type="button" @click="layerColors[selectedPresetLayer] = '#fde047'; render()" class="px-1.5 py-0.5 rounded border border-amber-300 bg-amber-100 text-amber-900 text-[10px] cursor-pointer">Emas</button>
                        <button type="button" @click="layerColors[selectedPresetLayer] = '#38bdf8'; render()" class="px-1.5 py-0.5 rounded border border-sky-300 bg-sky-100 text-sky-900 text-[10px] cursor-pointer">Biru</button>
                    </div>
                    <button
                        type="button"
                        x-show="layerColors[selectedPresetLayer]"
                        @click="layerColors[selectedPresetLayer] = ''; render()"
                        class="text-[10px] font-semibold text-primary hover:underline cursor-pointer"
                    >
                        Reset Warna
                    </button>
                </div>
                <p class="text-[10px] text-neutral-500">Tips: Anda juga bisa langsung <strong>klik &amp; seret teks</strong> (Judul, Juara, Nama, atau Info Lomba) di atas kanvas.</p>
                </div>
            </div>
        </div>

        <!-- Pratinjau Canvas (Kanan) -->
        <div class="xl:col-span-7 flex flex-col items-center">
            <div class="w-full max-w-[540px] rounded-2xl bg-neutral-200/70 dark:bg-neutral-800/70 p-4 border border-neutral-300 dark:border-neutral-700 shadow-inner flex flex-col items-center gap-3">
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 shadow-xs text-xs">
                    <button
                        type="button"
                        @click="dragMode = 'photo'"
                        :class="dragMode === 'photo' ? 'bg-primary text-white shadow-xs' : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                        class="px-3 py-1.5 rounded-lg font-bold transition cursor-pointer"
                    >
                        Geser Foto
                    </button>
                    <button
                        type="button"
                        @click="dragMode = 'text'"
                        :class="dragMode === 'text' ? 'bg-primary text-white shadow-xs' : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                        class="px-3 py-1.5 rounded-lg font-bold transition cursor-pointer"
                    >
                        Geser Teks (<span x-text="template === 'custom' ? layerLabel(selectedTextLayer) : presetLayerLabel(selectedPresetLayer)"></span>)
                    </button>
                </div>
                <canvas
                    x-ref="canvas"
                    @mousedown="startDrag($event)"
                    @mousemove.window="onDrag($event)"
                    @mouseup.window="endDrag()"
                    @touchstart.prevent="startDrag($event)"
                    @touchmove.window="onDrag($event)"
                    @touchend.window="endDrag()"
                    @wheel.prevent="onWheelZoom($event)"
                    :class="isDragging ? 'cursor-grabbing' : (dragMode === 'text' ? 'cursor-move' : (studentImg ? 'cursor-grab' : 'cursor-default'))"
                    class="w-full h-auto rounded-xl shadow-2xl bg-white select-none touch-none"
                ></canvas>
                <p class="text-[11px] text-neutral-500 text-center">
                    Klik &amp; seret langsung <strong>masing-masing teks</strong> atau <strong>foto</strong> • Scroll untuk zoom • (<span x-text="ratio === 'portrait' ? '1080 × 1350 px' : '1080 × 1080 px'"></span>)
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function cbtFlyerGenerator(initial, initialPresets = [], presetStoreUrl = '', presetDestroyBaseUrl = '', canManagePresets = false, initialBatchItems = [], batchZipUrl = '') {
    return {
        template: initial.default_template || 'emas',
        palette: initial.default_palette || 'tosca',
        presets: Array.isArray(initialPresets) ? initialPresets : [],
        batchItems: Array.isArray(initialBatchItems) ? initialBatchItems : [],
        batchZipUrl: batchZipUrl || '',
        batchFormat: 'jpeg',
        batchRunning: false,
        batchProgress: 0,
        batchStatus: '',
        batchError: '',
        canManagePresets: !!canManagePresets,
        newPresetName: '',
        presetSaving: false,
        presetMessage: '',
        openCards: {
            presets: true,
            design: true,
            podium: true,
            photo: true,
            text: true,
            style: true,
        },
        selectedFont: 'default',
        fontTarget: 'all',
        layerFonts: {
            headline: 'default',
            nama: 'default',
            kelas: 'default',
            peringkat: 'default',
            lomba: 'default',
            penyelenggara: 'default',
            info: 'default',
            footer: 'default',
        },
        layerColors: {
            headline: '',
            nama: '',
            kelas: '',
            peringkat: '',
            lomba: '',
            penyelenggara: '',
            info: '',
            footer: '',
        },
        fonts: [
            { key: 'default', label: 'Default Template', category: 'Bawaan Desain', family: null },
            // Modern & Clean Sans
            { key: 'poppins', label: 'Poppins', category: 'Modern Sans', family: '"Poppins", sans-serif' },
            { key: 'montserrat', label: 'Montserrat', category: 'Modern Sans', family: '"Montserrat", sans-serif' },
            { key: 'jakarta', label: 'Plus Jakarta Sans', category: 'Modern Sans', family: '"Plus Jakarta Sans", sans-serif' },
            { key: 'inter', label: 'Inter', category: 'Modern Sans', family: '"Inter", sans-serif' },
            { key: 'outfit', label: 'Outfit', category: 'Modern Sans', family: '"Outfit", sans-serif' },
            { key: 'dm_sans', label: 'DM Sans', category: 'Modern Sans', family: '"DM Sans", sans-serif' },
            { key: 'sora', label: 'Sora', category: 'Modern Futuristik', family: '"Sora", sans-serif' },
            { key: 'raleway', label: 'Raleway', category: 'Clean Elegan', family: '"Raleway", sans-serif' },
            { key: 'rubik', label: 'Rubik', category: 'Modern Bulat', family: '"Rubik", sans-serif' },
            { key: 'work_sans', label: 'Work Sans', category: 'Clean Sans', family: '"Work Sans", sans-serif' },
            { key: 'nunito', label: 'Nunito', category: 'Ramah / Sekolah', family: '"Nunito", sans-serif' },
            { key: 'quicksand', label: 'Quicksand', category: 'Lembut / Minimalis', family: '"Quicksand", sans-serif' },
            // Bold, Sporty & Poster Display
            { key: 'bebas', label: 'Bebas Neue', category: 'Sport / Poster', family: '"Bebas Neue", sans-serif' },
            { key: 'oswald', label: 'Oswald', category: 'Bold / Sporty', family: '"Oswald", sans-serif' },
            { key: 'anton', label: 'Anton', category: 'Impact Tebal', family: '"Anton", sans-serif' },
            { key: 'archivo', label: 'Archivo Black', category: 'Impact Tebal', family: '"Archivo Black", sans-serif' },
            { key: 'teko', label: 'Teko', category: 'Sport Condensed', family: '"Teko", sans-serif' },
            { key: 'barlow', label: 'Barlow Condensed', category: 'Sport Modern', family: '"Barlow Condensed", sans-serif' },
            { key: 'russo', label: 'Russo One', category: 'Esports / Arena', family: '"Russo One", sans-serif' },
            { key: 'chakra', label: 'Chakra Petch', category: 'Cyber / Tech', family: '"Chakra Petch", sans-serif' },
            { key: 'black_ops', label: 'Black Ops One', category: 'Stensil / Tegas', family: '"Black Ops One", sans-serif' },
            { key: 'bungee', label: 'Bungee', category: 'Poster Tebal', family: '"Bungee", sans-serif' },
            { key: 'righteous', label: 'Righteous', category: 'Display Modern', family: '"Righteous", sans-serif' },
            // Luxury, Editorial & Keraton Serif
            { key: 'playfair', label: 'Playfair Display', category: 'Luxury Serif', family: '"Playfair Display", serif' },
            { key: 'cinzel', label: 'Cinzel', category: 'Klasik / Keraton', family: '"Cinzel", serif' },
            { key: 'cormorant', label: 'Cormorant Garamond', category: 'Editorial Serif', family: '"Cormorant Garamond", serif' },
            { key: 'fraunces', label: 'Fraunces', category: 'Editorial Modern', family: '"Fraunces", serif' },
            { key: 'abril', label: 'Abril Fatface', category: 'Majalah / Display', family: '"Abril Fatface", serif' },
            { key: 'lora', label: 'Lora', category: 'Classic Serif', family: '"Lora", serif' },
            { key: 'merriweather', label: 'Merriweather', category: 'Resmi / Sertifikat', family: '"Merriweather", serif' },
            { key: 'baskerville', label: 'Libre Baskerville', category: 'Akademik Resmi', family: '"Libre Baskerville", serif' },
            { key: 'eb_garamond', label: 'EB Garamond', category: 'Klasik Halus', family: '"EB Garamond", serif' },
            // Artistik, Script & Kaligrafi
            { key: 'great_vibes', label: 'Great Vibes', category: 'Script / Elegan', family: '"Great Vibes", cursive' },
            { key: 'dancing', label: 'Dancing Script', category: 'Script / Dinamis', family: '"Dancing Script", cursive' },
            { key: 'alex_brush', label: 'Alex Brush', category: 'Kaligrafi Halus', family: '"Alex Brush", cursive' },
            { key: 'sacramento', label: 'Sacramento', category: 'Script Tipis', family: '"Sacramento", cursive' },
            { key: 'pacifico', label: 'Pacifico', category: 'Script / Santai', family: '"Pacifico", cursive' },
            { key: 'lobster', label: 'Lobster', category: 'Retro / Artistik', family: '"Lobster", cursive' },
        ],
        ratio: 'portrait',
        polaroidMode: 'single',
        podiumImgs: { 1: null, 2: null, 3: null },
        podium: {
            1: { nama: initial.nama || 'Nama Juara 1', sub: [initial.kelas, initial.nama_lomba].filter(Boolean).join(' • ') },
            2: { nama: 'Nama Juara 2', sub: initial.nama_lomba || 'Cabang Lomba' },
            3: { nama: 'Nama Juara 3', sub: initial.nama_lomba || 'Cabang Lomba' },
        },
        photoScale: 1,
        photoX: 0,
        photoY: 0,
        dragMode: 'photo',
        activeDragTarget: null,
        selectedTextLayer: 'nama',
        selectedPresetLayer: 'nama',
        customTextEnabled: true,
        customTextBoxes: {},
        presetTextBoxes: {},
        presetBasePt: {
            headline: 48,
            nama: 36,
            kelas: 20,
            peringkat: 24,
            lomba: 26,
            penyelenggara: 18,
            info: 22,
            footer: 18,
        },
        textOffsets: {
            headline: { x: 0, y: 0, scale: 1 },
            nama: { x: 0, y: 0, scale: 1 },
            kelas: { x: 0, y: 0, scale: 1 },
            peringkat: { x: 0, y: 0, scale: 1 },
            lomba: { x: 0, y: 0, scale: 1 },
            penyelenggara: { x: 0, y: 0, scale: 1 },
            info: { x: 0, y: 0, scale: 1 },
            footer: { x: 0, y: 0, scale: 1 },
        },
        isDragging: false,
        dragStartX: 0,
        dragStartY: 0,
        dragOriginX: 0,
        dragOriginY: 0,
        customLayers: {
            nama: { show: true, posX: 50, posY: 82, size: 46, color: '#ffffff', align: 'center', bg: true, weight: 'bold', font: 'default' },
            detail: { show: true, posX: 50, posY: 89, size: 28, color: '#fde68a', align: 'center', bg: true, weight: '600', font: 'default' },
            meta: { show: true, posX: 50, posY: 94, size: 24, color: '#e5e7eb', align: 'center', bg: true, weight: '500', font: 'default' },
        },
        studentImg: null,
        logoImg: null,
        customFrameImg: null,
        bgPolaroidImg: null,
        bgNeonImg: null,
        bgRoyalGoldImg: null,
        bgEnergyArenaImg: null,
        bgMinimalImg: null,
        bgSeniImg: null,
        bgSportImg: null,
        form: {
            headline: initial.headline || 'SELAMAT & SUKSES',
            nama: initial.nama || 'Nama Siswa',
            kelas: initial.kelas || '',
            peringkat: initial.peringkat || 'JUARA 1',
            nama_lomba: initial.nama_lomba || '',
            kategori: initial.kategori || 'OSN',
            tingkat: initial.tingkat || 'Kabupaten',
            penyelenggara: initial.penyelenggara || '',
            tahun_pelajaran: initial.tahun_pelajaran || '',
            school_name: initial.school_name || '',
            ucapan: 'Selamat dan sukses atas pencapaian gemilang yang telah diraih. Semoga terus berprestasi dan menginspirasi',
            school_phone: initial.school_phone || '',
            school_social: initial.school_social || '',
            school_website: initial.school_website || '',
        },
        templates: [
            { key: 'polaroid', label: 'Polaroid Juara', desc: 'Kertas Kusut HD' },
            { key: 'royal_gold', label: 'Royal Gold', desc: 'Gala Emas HD' },
            { key: 'energy_arena', label: 'Energy Arena', desc: 'Grand Final HD' },
            { key: 'cyber', label: 'Cyber Champion', desc: 'Neon Cyan HD' },
            { key: 'emas', label: 'Emas Elegan', desc: 'Akademik / OSN' },
            { key: 'sporty', label: 'Sport / O2SN', desc: 'Atletik HD' },
            { key: 'seni', label: 'Seni Jogja', desc: 'Batik & Gunungan' },
            { key: 'minimalis', label: 'Editorial Sage', desc: 'Minimalis Luxe' },
            { key: 'custom', label: 'Frame PNG', desc: 'Twibbon Custom' },
        ],
        palettes: [
            { key: 'tosca', label: 'Tosca', primary: '#0088cc', dark: '#0b4a6e', accent: '#f5b82e' },
            { key: 'biru', label: 'Biru', primary: '#1d4ed8', dark: '#0f1f4b', accent: '#fbbf24' },
            { key: 'hijau', label: 'Hijau', primary: '#059669', dark: '#064e3b', accent: '#facc15' },
            { key: 'merah', label: 'Merah', primary: '#dc2626', dark: '#5c0e14', accent: '#fcd34d' },
            { key: 'emas', label: 'Emas', primary: '#b45309', dark: '#1e1b18', accent: '#f5c542' },
            { key: 'abu', label: 'Abu', primary: '#475569', dark: '#1e293b', accent: '#38bdf8' },
        ],
        get activePalette() {
            return this.palettes.find(p => p.key === this.palette) || this.palettes[0];
        },
        init() {
            if (initial.school_logo_url) {
                this.loadImage(initial.school_logo_url).then(img => { this.logoImg = img; this.render(); }).catch(() => {});
            }
            if (initial.photo_url) {
                this.loadImage(initial.photo_url).then(img => { this.studentImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_polaroid_url) {
                this.loadImage(initial.bg_polaroid_url).then(img => { this.bgPolaroidImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_neon_url) {
                this.loadImage(initial.bg_neon_url).then(img => { this.bgNeonImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_royal_gold_url) {
                this.loadImage(initial.bg_royal_gold_url).then(img => { this.bgRoyalGoldImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_energy_arena_url) {
                this.loadImage(initial.bg_energy_arena_url).then(img => { this.bgEnergyArenaImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_minimal_url) {
                this.loadImage(initial.bg_minimal_url).then(img => { this.bgMinimalImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_seni_url) {
                this.loadImage(initial.bg_seni_url).then(img => { this.bgSeniImg = img; this.render(); }).catch(() => {});
            }
            if (initial.bg_sport_url) {
                this.loadImage(initial.bg_sport_url).then(img => { this.bgSportImg = img; this.render(); }).catch(() => {});
            }
            this.$nextTick(() => this.render());
        },
        loadImage(src) {
            return new Promise((resolve, reject) => {
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => resolve(img);
                img.onerror = reject;
                img.src = src;
            });
        },
        onPhotoUpload(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = ev => {
                this.loadImage(ev.target.result).then(img => {
                    this.studentImg = img;
                    this.resetPhotoPosition();
                });
            };
            reader.readAsDataURL(file);
        },
        onPodiumPhotoUpload(rank, e) {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = ev => {
                this.loadImage(ev.target.result).then(img => {
                    this.podiumImgs[rank] = img;
                    this.render();
                });
            };
            reader.readAsDataURL(file);
        },
        onFrameUpload(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = ev => {
                this.loadImage(ev.target.result).then(img => {
                    this.customFrameImg = img;
                    this.render();
                });
            };
            reader.readAsDataURL(file);
        },
        resetPhotoPosition() {
            this.photoScale = 1;
            this.photoX = 0;
            this.photoY = 0;
            this.render();
        },
        layerLabel(key) {
            return { nama: 'Nama', detail: 'Juara & Lomba', meta: 'Kelas & Sekolah' }[key] || key;
        },
        setAllCards(open) {
            this.openCards = { presets: open, design: open, podium: open, photo: open, text: open, style: open };
        },
        buildPresetConfig() {
            return {
                template: this.template,
                palette: this.palette,
                ratio: this.ratio,
                polaroidMode: this.polaroidMode,
                selectedFont: this.selectedFont,
                layerFonts: { ...this.layerFonts },
                layerColors: { ...this.layerColors },
                textOffsets: JSON.parse(JSON.stringify(this.textOffsets)),
                customLayers: JSON.parse(JSON.stringify(this.customLayers)),
                customTextEnabled: this.customTextEnabled,
            };
        },
        applyPreset(preset) {
            const cfg = preset?.config || {};
            if (cfg.template) this.template = cfg.template;
            if (cfg.palette) this.palette = cfg.palette;
            if (cfg.ratio) this.ratio = cfg.ratio;
            if (cfg.polaroidMode) this.polaroidMode = cfg.polaroidMode;
            if (cfg.selectedFont) this.selectedFont = cfg.selectedFont;
            if (cfg.layerFonts) this.layerFonts = { ...this.layerFonts, ...cfg.layerFonts };
            if (cfg.layerColors) this.layerColors = { ...this.layerColors, ...cfg.layerColors };
            if (cfg.textOffsets) {
                Object.keys(cfg.textOffsets).forEach((k) => {
                    if (this.textOffsets[k]) {
                        this.textOffsets[k] = { ...this.textOffsets[k], ...cfg.textOffsets[k] };
                    }
                });
            }
            if (cfg.customLayers) {
                Object.keys(cfg.customLayers).forEach((k) => {
                    if (this.customLayers[k]) {
                        this.customLayers[k] = { ...this.customLayers[k], ...cfg.customLayers[k] };
                    }
                });
            }
            if (typeof cfg.customTextEnabled === 'boolean') this.customTextEnabled = cfg.customTextEnabled;

            const fontLoads = [];
            Object.values(this.layerFonts).forEach((fk) => {
                const fam = this.resolveFontFamily(fk);
                if (fam && document.fonts && document.fonts.load) {
                    const nameOnly = fam.split(',')[0].trim();
                    fontLoads.push(document.fonts.load(`700 42px ${nameOnly}`));
                }
            });
            this.presetMessage = `Preset "${preset.name}" diterapkan.`;
            setTimeout(() => { if (this.presetMessage.includes(preset.name)) this.presetMessage = ''; }, 3000);
            if (fontLoads.length > 0) {
                Promise.allSettled(fontLoads).then(() => this.render());
            } else {
                this.render();
            }
        },
        async savePreset() {
            const name = (this.newPresetName || '').trim();
            if (!name || !presetStoreUrl) return;
            this.presetSaving = true;
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch(presetStoreUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ name, config: this.buildPresetConfig() }),
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.presets = data.presets || [];
                    this.newPresetName = '';
                    this.presetMessage = data.message || 'Preset tersimpan.';
                    setTimeout(() => { this.presetMessage = ''; }, 3000);
                }
            } finally {
                this.presetSaving = false;
            }
        },
        async deletePreset(key) {
            if (!key || !presetDestroyBaseUrl) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const res = await fetch(`${presetDestroyBaseUrl}/${encodeURIComponent(key)}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                this.presets = data.presets || [];
                this.presetMessage = data.message || 'Preset dihapus.';
                setTimeout(() => { this.presetMessage = ''; }, 3000);
            }
        },
        presetLayerLabel(key) {
            return { headline: 'Judul', nama: 'Nama', kelas: 'Kelas', peringkat: 'Juara', lomba: 'Lomba', penyelenggara: 'Penyelenggara', info: 'Ucapan', footer: 'Footer' }[key] || key;
        },
        getPresetPt(key) {
            const base = this.presetBasePt[key] || 24;
            const sc = this.textOffsets[key]?.scale || 1;
            return Math.round(base * sc);
        },
        setPresetPt(key, pt) {
            const base = this.presetBasePt[key] || 24;
            const num = Number(pt) || base;
            if (this.textOffsets[key]) {
                this.textOffsets[key].scale = Math.max(0.35, Math.min(2.6, num / base));
                this.render();
            }
        },
        resetPresetTextOffsets() {
            this.textOffsets = {
                headline: { x: 0, y: 0, scale: 1 },
                nama: { x: 0, y: 0, scale: 1 },
                kelas: { x: 0, y: 0, scale: 1 },
                peringkat: { x: 0, y: 0, scale: 1 },
                lomba: { x: 0, y: 0, scale: 1 },
                penyelenggara: { x: 0, y: 0, scale: 1 },
                info: { x: 0, y: 0, scale: 1 },
                footer: { x: 0, y: 0, scale: 1 },
            };
            this.layerColors = { headline: '', nama: '', kelas: '', peringkat: '', lomba: '', penyelenggara: '', info: '', footer: '' };
            this.render();
        },
        applyTextOffset(ctx, key, ax, ay, estW, estH, fn) {
            const off = this.textOffsets[key] || { x: 0, y: 0, scale: 1 };
            const cx = ax + (off.x || 0);
            const cy = ay + (off.y || 0);
            const sc = off.scale || 1;
            const w = estW * sc;
            const h = estH * sc;
            this.presetTextBoxes[key] = { x: cx - w / 2, y: cy - h / 2, w, h };
            const prevFontOverride = ctx.__cbtFontOverride;
            ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts[key]) || this.activeFontFamily;
            const colorOverride = this.layerColors[key];
            ctx.save();
            ctx.translate(cx, cy);
            ctx.scale(sc, sc);
            ctx.translate(-ax, -ay);
            if (colorOverride) {
                const origFillText = ctx.fillText.bind(ctx);
                ctx.fillText = (...args) => {
                    const prev = ctx.fillStyle;
                    ctx.fillStyle = colorOverride;
                    origFillText(...args);
                    ctx.fillStyle = prev;
                };
                try {
                    fn();
                } finally {
                    delete ctx.fillText;
                }
            } else {
                fn();
            }
            ctx.restore();
            ctx.__cbtFontOverride = prevFontOverride;
        },
        resetAllTextPositions() {
            this.customLayers.nama = { ...this.customLayers.nama, posX: 50, posY: 82, size: 46, align: 'center' };
            this.customLayers.detail = { ...this.customLayers.detail, posX: 50, posY: 89, size: 28, align: 'center' };
            this.customLayers.meta = { ...this.customLayers.meta, posX: 50, posY: 94, size: 24, align: 'center' };
            this.render();
        },
        adjustZoom(delta) {
            const next = Math.round((this.photoScale + delta) * 100) / 100;
            this.photoScale = Math.min(3, Math.max(0.4, next));
            this.render();
        },
        getPointerPos(e) {
            if (e.touches && e.touches.length > 0) {
                return { x: e.touches[0].clientX, y: e.touches[0].clientY };
            }
            return { x: e.clientX, y: e.clientY };
        },
        hitTestCustomLayer(clientX, clientY) {
            if (this.template !== 'custom' || !this.customTextEnabled) return null;
            const canvas = this.$refs.canvas;
            if (!canvas) return null;
            const rect = canvas.getBoundingClientRect();
            const cx = ((clientX - rect.left) / Math.max(1, rect.width)) * canvas.width;
            const cy = ((clientY - rect.top) / Math.max(1, rect.height)) * canvas.height;
            const margin = 18;
            const order = ['meta', 'detail', 'nama'];
            for (const key of order) {
                const b = this.customTextBoxes[key];
                if (!b || !this.customLayers[key]?.show) continue;
                if (cx >= b.x - margin && cx <= b.x + b.w + margin && cy >= b.y - margin && cy <= b.y + b.h + margin) {
                    return key;
                }
            }
            return null;
        },
        hitTestPresetLayer(clientX, clientY) {
            if (this.template === 'custom') return null;
            const canvas = this.$refs.canvas;
            if (!canvas) return null;
            const rect = canvas.getBoundingClientRect();
            const cx = ((clientX - rect.left) / Math.max(1, rect.width)) * canvas.width;
            const cy = ((clientY - rect.top) / Math.max(1, rect.height)) * canvas.height;
            const margin = 14;
            const order = ['footer', 'penyelenggara', 'lomba', 'kelas', 'peringkat', 'nama', 'info', 'headline'];
            for (const key of order) {
                const b = this.presetTextBoxes[key];
                if (!b) continue;
                if (cx >= b.x - margin && cx <= b.x + b.w + margin && cy >= b.y - margin && cy <= b.y + b.h + margin) {
                    return key;
                }
            }
            return null;
        },
        startDrag(e) {
            const pt = this.getPointerPos(e);
            let target = null;
            if (this.template === 'custom' && this.customTextEnabled) {
                const hitKey = this.hitTestCustomLayer(pt.x, pt.y);
                if (hitKey) {
                    target = hitKey;
                    this.selectedTextLayer = hitKey;
                } else if (this.dragMode === 'text' && this.customLayers[this.selectedTextLayer]?.show) {
                    target = this.selectedTextLayer;
                }
            } else if (this.template !== 'custom') {
                const hitPreset = this.hitTestPresetLayer(pt.x, pt.y);
                if (hitPreset) {
                    target = 'preset:' + hitPreset;
                    this.selectedPresetLayer = hitPreset;
                } else if (this.dragMode === 'text') {
                    target = 'preset:' + this.selectedPresetLayer;
                }
            }
            if (!target && this.studentImg) {
                target = 'photo';
            }
            if (!target) return;

            this.activeDragTarget = target;
            this.isDragging = true;
            this.dragStartX = pt.x;
            this.dragStartY = pt.y;
            if (target.startsWith('preset:')) {
                const key = target.slice(7);
                this.dragOriginX = this.textOffsets[key].x;
                this.dragOriginY = this.textOffsets[key].y;
            } else if (target !== 'photo') {
                this.dragOriginX = this.customLayers[target].posX;
                this.dragOriginY = this.customLayers[target].posY;
            } else {
                this.dragOriginX = this.photoX;
                this.dragOriginY = this.photoY;
            }
        },
        onDrag(e) {
            if (!this.isDragging || !this.activeDragTarget) return;
            const canvas = this.$refs.canvas;
            if (!canvas) return;
            const rect = canvas.getBoundingClientRect();
            const pt = this.getPointerPos(e);
            if (this.activeDragTarget.startsWith('preset:')) {
                const key = this.activeDragTarget.slice(7);
                const off = this.textOffsets[key];
                if (!off) return;
                const scaleFactor = canvas.width / Math.max(1, rect.width);
                off.x = Math.max(-420, Math.min(420, Math.round(this.dragOriginX + (pt.x - this.dragStartX) * scaleFactor)));
                off.y = Math.max(-600, Math.min(600, Math.round(this.dragOriginY + (pt.y - this.dragStartY) * scaleFactor)));
                this.render();
                return;
            }
            if (this.activeDragTarget !== 'photo') {
                const layer = this.customLayers[this.activeDragTarget];
                if (!layer) return;
                const dxPct = ((pt.x - this.dragStartX) / Math.max(1, rect.width)) * 100;
                const dyPct = ((pt.y - this.dragStartY) / Math.max(1, rect.height)) * 100;
                layer.posX = Math.max(5, Math.min(95, Math.round((this.dragOriginX + dxPct) * 2) / 2));
                layer.posY = Math.max(5, Math.min(95, Math.round((this.dragOriginY + dyPct) * 2) / 2));
                this.render();
                return;
            }
            if (!this.studentImg) return;
            const scaleFactor = canvas.width / Math.max(1, rect.width);
            const nextX = Math.round(this.dragOriginX + (pt.x - this.dragStartX) * scaleFactor);
            const nextY = Math.round(this.dragOriginY + (pt.y - this.dragStartY) * scaleFactor);
            this.photoX = Math.max(-500, Math.min(500, nextX));
            this.photoY = Math.max(-500, Math.min(500, nextY));
            this.render();
        },
        endDrag() {
            this.isDragging = false;
            this.activeDragTarget = null;
        },
        onWheelZoom(e) {
            if (!this.studentImg) return;
            const step = e.deltaY < 0 ? 0.08 : -0.08;
            this.adjustZoom(step);
        },
        drawCoverImage(ctx, img, x, y, w, h) {
            const imgRatio = img.width / img.height;
            const boxRatio = w / h;
            let drawW, drawH;
            if (imgRatio > boxRatio) {
                drawH = h * this.photoScale;
                drawW = drawH * imgRatio;
            } else {
                drawW = w * this.photoScale;
                drawH = drawW / imgRatio;
            }
            const dx = x + (w - drawW) / 2 + this.photoX;
            const dy = y + (h - drawH) / 2 + this.photoY;
            ctx.drawImage(img, dx, dy, drawW, drawH);
        },
        roundRectPath(ctx, x, y, w, h, r) {
            ctx.beginPath();
            ctx.moveTo(x + r, y);
            ctx.arcTo(x + w, y, x + w, y + h, r);
            ctx.arcTo(x + w, y + h, x, y + h, r);
            ctx.arcTo(x, y + h, x, y, r);
            ctx.arcTo(x, y, x + w, y, r);
            ctx.closePath();
        },
        wrapText(ctx, text, x, y, maxWidth, lineHeight) {
            const paragraphs = String(text || '').split(/\n/);
            let currY = y;
            paragraphs.forEach((para, pIdx) => {
                const words = para.split(' ');
                let line = '';
                for (let n = 0; n < words.length; n++) {
                    const test = line + words[n] + ' ';
                    if (ctx.measureText(test).width > maxWidth && n > 0) {
                        ctx.fillText(line.trim(), x, currY);
                        line = words[n] + ' ';
                        currY += lineHeight;
                    } else {
                        line = test;
                    }
                }
                ctx.fillText(line.trim(), x, currY);
                if (pIdx < paragraphs.length - 1) {
                    currY += lineHeight;
                }
            });
            return currY;
        },
        resolveFontFamily(key) {
            if (!key || key === 'default') return null;
            const f = this.fonts.find(item => item.key === key);
            return f && f.family ? f.family : null;
        },
        get activeFontFamily() {
            return this.resolveFontFamily(this.selectedFont);
        },
        get currentTargetFont() {
            if (this.fontTarget === 'all') return this.selectedFont;
            if (this.template === 'custom') {
                return this.customLayers[this.fontTarget]?.font || 'default';
            }
            return this.layerFonts[this.fontTarget] || 'default';
        },
        resetAllFonts() {
            this.selectedFont = 'default';
            this.layerFonts = { headline: 'default', nama: 'default', kelas: 'default', peringkat: 'default', lomba: 'default', penyelenggara: 'default', info: 'default', footer: 'default' };
            ['nama', 'detail', 'meta'].forEach((k) => {
                if (this.customLayers[k]) this.customLayers[k].font = 'default';
            });
            this.render();
        },
        selectFont(key) {
            if (this.fontTarget === 'all') {
                this.selectedFont = key;
                this.layerFonts = { headline: key, nama: key, kelas: key, peringkat: key, lomba: key, penyelenggara: key, info: key, footer: key };
                ['nama', 'detail', 'meta'].forEach((k) => {
                    if (this.customLayers[k]) this.customLayers[k].font = key;
                });
            } else if (this.template === 'custom' && this.customLayers[this.fontTarget]) {
                this.customLayers[this.fontTarget].font = key;
            } else if (this.layerFonts[this.fontTarget] !== undefined) {
                this.layerFonts[this.fontTarget] = key;
            }
            const fam = this.resolveFontFamily(key);
            if (!fam || !document.fonts || !document.fonts.load) {
                this.render();
                return;
            }
            const nameOnly = fam.split(',')[0].trim();
            Promise.allSettled([
                document.fonts.load(`400 32px ${nameOnly}`),
                document.fonts.load(`700 48px ${nameOnly}`),
                document.fonts.load(`900 58px ${nameOnly}`),
            ]).then(() => this.render());
        },
        ensureFontPatch(ctx) {
            if (!ctx.__cbtFontPatched) {
                const protoDesc = Object.getOwnPropertyDescriptor(CanvasRenderingContext2D.prototype, 'font');
                if (protoDesc && protoDesc.get && protoDesc.set) {
                    Object.defineProperty(ctx, 'font', {
                        configurable: true,
                        get() {
                            return protoDesc.get.call(this);
                        },
                        set(value) {
                            const override = this.__cbtFontOverride;
                            if (override && typeof value === 'string') {
                                const replaced = value.replace(/(\d+(?:\.\d+)?px)\s+.*$/i, `$1 ${override}`);
                                return protoDesc.set.call(this, replaced);
                            }
                            return protoDesc.set.call(this, value);
                        },
                    });
                }
                ctx.__cbtFontPatched = true;
            }
            ctx.__cbtFontOverride = this.activeFontFamily;
        },
        render() {
            const canvas = this.$refs.canvas;
            if (!canvas) return;
            const W = 1080;
            const H = this.ratio === 'portrait' ? 1350 : 1080;
            canvas.width = W;
            canvas.height = H;
            const ctx = canvas.getContext('2d');
            this.ensureFontPatch(ctx);
            const p = this.activePalette;
            const isPortrait = H > W;

            ctx.clearRect(0, 0, W, H);
            this.presetTextBoxes = {};

            if (this.template === 'polaroid') {
                this.renderPolaroidTemplate(ctx, W, H, p, isPortrait);
                this.drawFooterBar(ctx, W, H, true, p.dark);
                return;
            }

            if (this.template === 'cyber') {
                this.renderCyberTemplate(ctx, W, H, isPortrait);
                this.drawFooterBar(ctx, W, H, false, '#0e7490');
                return;
            }

            if (this.template === 'royal_gold') {
                this.renderRoyalGoldTemplate(ctx, W, H, isPortrait);
                this.drawFooterBar(ctx, W, H, false, '#a16207');
                return;
            }

            if (this.template === 'energy_arena') {
                this.renderEnergyArenaTemplate(ctx, W, H, isPortrait);
                this.drawFooterBar(ctx, W, H, false, '#0369a1');
                return;
            }

            if (this.template === 'minimalis') {
                this.renderMinimalistEditorialTemplate(ctx, W, H, isPortrait);
                this.drawFooterBar(ctx, W, H, true, '#0f172a');
                return;
            }

            if (this.template === 'seni') {
                this.renderSeniModernTemplate(ctx, W, H, isPortrait);
                this.drawFooterBar(ctx, W, H, false, '#92400e');
                return;
            }

            if (this.template === 'sporty') {
                this.renderSportTemplate(ctx, W, H, isPortrait);
                this.drawFooterBar(ctx, W, H, false, '#b91c1c');
                return;
            }

            if (this.template === 'custom') {
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, W, H);
                if (this.studentImg) {
                    this.drawCoverImage(ctx, this.studentImg, 0, 0, W, H);
                } else {
                    ctx.fillStyle = '#e5e7eb';
                    ctx.fillRect(0, 0, W, H);
                    ctx.fillStyle = '#6b7280';
                    ctx.font = 'bold 34px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText('Upload Foto Siswa', W / 2, H / 2);
                }
                if (this.customFrameImg) {
                    ctx.drawImage(this.customFrameImg, 0, 0, W, H);
                }

                // Teks inti fleksibel PER TEKS (masing-masing punya posisi X/Y, ukuran, warna, align & bg)
                this.customTextBoxes = {};
                if (this.customTextEnabled) {
                    const layerTexts = {
                        nama: this.form.nama || '',
                        detail: [this.form.peringkat, this.form.nama_lomba].filter(Boolean).join(' • '),
                        meta: [this.form.kelas, this.form.school_name].filter(Boolean).join(' • '),
                    };

                    ['nama', 'detail', 'meta'].forEach((key) => {
                        const layer = this.customLayers[key];
                        const text = layerTexts[key];
                        if (!layer || !layer.show || !text) return;

                        ctx.__cbtFontOverride = this.resolveFontFamily(layer.font) || this.activeFontFamily;
                        const tx = (W * layer.posX) / 100;
                        const ty = (H * layer.posY) / 100;
                        const align = layer.align || 'center';
                        ctx.font = `${layer.weight} ${layer.size}px sans-serif`;
                        const textW = ctx.measureText(text).width;
                        const padX = Math.round(layer.size * 0.55);
                        const padY = Math.round(layer.size * 0.34);
                        const boxW = Math.min(W - 24, textW + padX * 2);
                        const boxH = layer.size + padY * 2;
                        const boxX = align === 'left'
                            ? tx - padX
                            : (align === 'right' ? tx - boxW + padX : tx - boxW / 2);
                        const boxY = ty - boxH / 2;

                        this.customTextBoxes[key] = { x: boxX, y: boxY, w: boxW, h: boxH };

                        if (layer.bg) {
                            ctx.save();
                            ctx.fillStyle = 'rgba(0, 0, 0, 0.56)';
                            this.roundRectPath(ctx, boxX, boxY, boxW, boxH, Math.round(layer.size * 0.38));
                            ctx.fill();
                            ctx.restore();
                        }

                        ctx.save();
                        ctx.font = `${layer.weight} ${layer.size}px sans-serif`;
                        ctx.fillStyle = layer.color;
                        ctx.textAlign = align;
                        ctx.textBaseline = 'middle';
                        ctx.shadowColor = layer.bg ? 'rgba(0,0,0,0.45)' : 'rgba(0,0,0,0.3)';
                        ctx.shadowBlur = 7;
                        ctx.fillText(text, tx, ty);
                        ctx.restore();
                    });
                }
                return;
            }

            // Background per template
            if (this.template === 'minimalis') {
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(0, 0, W, H);
                ctx.fillStyle = p.primary;
                ctx.fillRect(0, 0, W, 18);
                ctx.fillRect(0, H - 18, W, 18);
                ctx.fillStyle = p.primary + '12';
                ctx.beginPath();
                ctx.arc(W - 80, 120, 260, 0, Math.PI * 2);
                ctx.fill();
                ctx.beginPath();
                ctx.arc(90, H - 100, 240, 0, Math.PI * 2);
                ctx.fill();
            } else if (this.template === 'sporty') {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, p.dark);
                bg.addColorStop(1, '#090d16');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
                ctx.save();
                ctx.fillStyle = p.primary;
                ctx.beginPath();
                ctx.moveTo(0, H * 0.22);
                ctx.lineTo(W, H * 0.06);
                ctx.lineTo(W, H * 0.28);
                ctx.lineTo(0, H * 0.44);
                ctx.closePath();
                ctx.fill();
                ctx.fillStyle = p.accent;
                ctx.beginPath();
                ctx.moveTo(0, H * 0.44);
                ctx.lineTo(W, H * 0.28);
                ctx.lineTo(W, H * 0.305);
                ctx.lineTo(0, H * 0.465);
                ctx.closePath();
                ctx.fill();
                ctx.restore();
            } else if (this.template === 'seni') {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, p.primary);
                bg.addColorStop(0.55, p.dark);
                bg.addColorStop(1, '#1e1033');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
                ctx.fillStyle = 'rgba(255,255,255,0.08)';
                ctx.beginPath(); ctx.arc(140, 220, 220, 0, Math.PI * 2); ctx.fill();
                ctx.beginPath(); ctx.arc(W - 120, H - 240, 280, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = p.accent + '35';
                ctx.beginPath(); ctx.arc(W - 180, 180, 140, 0, Math.PI * 2); ctx.fill();
            } else {
                // Emas Elegan — Art-Deco Emerald & Champagne Gold Academic Honors
                const bg = ctx.createRadialGradient(W / 2, H * 0.24, 40, W / 2, H * 0.5, H * 0.78);
                bg.addColorStop(0, '#0f5c49');
                bg.addColorStop(0.42, '#07352b');
                bg.addColorStop(0.8, '#031d17');
                bg.addColorStop(1, '#010f0c');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);

                // Cahaya emas hangat lembut dari atas
                const glow = ctx.createRadialGradient(W / 2, 120, 10, W / 2, 120, 420);
                glow.addColorStop(0, 'rgba(250, 204, 21, 0.20)');
                glow.addColorStop(0.5, 'rgba(234, 179, 8, 0.06)');
                glow.addColorStop(1, 'rgba(0,0,0,0)');
                ctx.fillStyle = glow;
                ctx.fillRect(0, 0, W, 560);

                // Bokeh debu emas tipis di tepi
                const dust = [
                    [92, 180, 3], [140, 290, 2], [72, 460, 4], [116, 780, 2.5], [88, 980, 3.5],
                    [W - 96, 210, 3.5], [W - 148, 340, 2], [W - 76, 540, 3], [W - 118, 820, 4], [W - 86, 1020, 2.5],
                ];
                dust.forEach(([dx, dy, dr]) => {
                    ctx.fillStyle = 'rgba(253, 224, 71, 0.45)';
                    ctx.beginPath();
                    ctx.arc(dx, dy, dr, 0, Math.PI * 2);
                    ctx.fill();
                });

                // Bingkai Art-Deco ganda gradasi emas metalik
                const goldLine = ctx.createLinearGradient(0, 0, W, H);
                goldLine.addColorStop(0, '#fef08a');
                goldLine.addColorStop(0.3, '#ca8a04');
                goldLine.addColorStop(0.55, '#fef9c3');
                goldLine.addColorStop(0.8, '#a16207');
                goldLine.addColorStop(1, '#fde047');

                ctx.strokeStyle = goldLine;
                ctx.lineWidth = 4.5;
                ctx.strokeRect(32, 32, W - 64, H - 64);
                ctx.strokeStyle = 'rgba(253, 224, 71, 0.42)';
                ctx.lineWidth = 1.5;
                ctx.strokeRect(48, 48, W - 96, H - 96);

                // Ornamen sudut Art-Deco stepped brackets
                const drawCorner = (x, y, sx, sy) => {
                    ctx.save();
                    ctx.translate(x, y);
                    ctx.scale(sx, sy);
                    ctx.strokeStyle = '#fde047';
                    ctx.lineWidth = 3;
                    ctx.beginPath();
                    ctx.moveTo(0, 74);
                    ctx.lineTo(0, 0);
                    ctx.lineTo(74, 0);
                    ctx.moveTo(14, 54);
                    ctx.lineTo(14, 14);
                    ctx.lineTo(54, 14);
                    ctx.stroke();
                    ctx.fillStyle = '#fef08a';
                    ctx.beginPath();
                    ctx.moveTo(28, 28);
                    ctx.lineTo(35, 21);
                    ctx.lineTo(42, 28);
                    ctx.lineTo(35, 35);
                    ctx.closePath();
                    ctx.fill();
                    ctx.restore();
                };
                drawCorner(24, 24, 1, 1);
                drawCorner(W - 24, 24, -1, 1);
                drawCorner(24, H - 24, 1, -1);
                drawCorner(W - 24, H - 24, -1, -1);
            }

            const isLight = this.template === 'minimalis';
            const textMain = isLight ? '#0f172a' : '#ffffff';
            const textSub = isLight ? '#475569' : '#e2e8f0';

            // Header: Logo & Nama Sekolah
            let topY = 74;
            if (this.logoImg) {
                const logoSize = 86;
                ctx.drawImage(this.logoImg, (W - logoSize) / 2, topY, logoSize, logoSize);
                topY += logoSize + 18;
            } else {
                topY += 20;
            }

            ctx.textAlign = 'center';
            ctx.fillStyle = isLight ? p.primary : p.accent;
            ctx.font = 'bold 26px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 24);
            topY += 68;

            // Headline
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 6, 760, 72, () => {
                ctx.fillStyle = textMain;
                ctx.font = '900 58px sans-serif';
                ctx.fillText((this.form.headline || '').toUpperCase(), W / 2, topY + 26);
            });
            topY += 62;

            // Badge Peringkat
            const badgeText = (this.form.peringkat || 'PRESTASI').toUpperCase();
            ctx.font = '900 32px sans-serif';
            const badgeW = Math.min(W - 140, Math.max(300, ctx.measureText(badgeText).width + 76));
            const badgeH = 58;
            const badgeX = (W - badgeW) / 2;
            this.applyTextOffset(ctx, 'peringkat', W / 2, topY + badgeH / 2, badgeW, badgeH, () => {
                ctx.fillStyle = p.accent;
                this.roundRectPath(ctx, badgeX, topY, badgeW, badgeH, 29);
                ctx.fill();
                ctx.fillStyle = '#0f172a';
                ctx.fillText(badgeText, W / 2, topY + 40);
            });
            topY += badgeH + (isPortrait ? 38 : 26);

            // Frame Foto Portrait 3:4
            const frameH = isPortrait ? 560 : 390;
            const frameW = isPortrait ? 420 : 310;
            const frameX = (W - frameW) / 2;
            const frameY = topY;

            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.35)';
            ctx.shadowBlur = 32;
            ctx.shadowOffsetY = 14;
            this.roundRectPath(ctx, frameX, frameY, frameW, frameH, 32);
            ctx.fillStyle = '#ffffff';
            ctx.fill();
            ctx.restore();

            ctx.save();
            this.roundRectPath(ctx, frameX + 8, frameY + 8, frameW - 16, frameH - 16, 26);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, frameX + 8, frameY + 8, frameW - 16, frameH - 16);
            } else {
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(frameX + 8, frameY + 8, frameW - 16, frameH - 16);
                ctx.fillStyle = '#64748b';
                ctx.font = 'bold 28px sans-serif';
                ctx.fillText('Foto Siswa', W / 2, frameY + frameH / 2 - 8);
                ctx.font = '22px sans-serif';
                ctx.fillText('(Opsional 3:4)', W / 2, frameY + frameH / 2 + 26);
            }
            ctx.restore();

            // Border bingkai foto
            this.roundRectPath(ctx, frameX + 4, frameY + 4, frameW - 8, frameH - 8, 29);
            ctx.strokeStyle = isLight ? p.primary : p.accent;
            ctx.lineWidth = 8;
            ctx.stroke();

            // Info Siswa & Kejuaraan di bawah foto (masing-masing independen!)
            let infoY = frameY + frameH + (isPortrait ? 58 : 44);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 68, () => {
                ctx.fillStyle = textMain;
                ctx.font = '900 48px sans-serif';
                infoY = this.wrapText(ctx, this.form.nama, W / 2, infoY, W - 140, 56);
            });

            const kelasBaseY = infoY + 40;
            this.applyTextOffset(ctx, 'kelas', W / 2, kelasBaseY - 8, 520, 44, () => {
                ctx.fillStyle = isLight ? p.primary : p.accent;
                ctx.font = 'bold 28px sans-serif';
                ctx.fillText(`${this.form.kelas}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, kelasBaseY);
            });

            const lombaBaseY = kelasBaseY + 50;
            let afterLombaY = lombaBaseY;
            this.applyTextOffset(ctx, 'lomba', W / 2, lombaBaseY - 8, 720, 54, () => {
                ctx.fillStyle = textMain;
                ctx.font = 'bold 34px sans-serif';
                afterLombaY = this.wrapText(ctx, this.form.nama_lomba, W / 2, lombaBaseY, W - 160, 42);
            });

            const panBaseY = afterLombaY + 42;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, panBaseY + 12, 740, 76, () => {
                ctx.fillStyle = textSub;
                ctx.font = '600 25px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, panBaseY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = textSub;
                    ctx.font = '500 22px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, panBaseY + 36, W - 160, 28);
                }
            });
            this.drawFooterBar(ctx, W, H, isLight, p.primary);
        },
        renderSportTemplate(ctx, W, H, isPortrait) {
            if (this.bgSportImg) {
                this.drawFullBgCover(ctx, this.bgSportImg, W, H);
            } else {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, '#0f2544');
                bg.addColorStop(1, '#09162b');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            }

            // Header logo & nama sekolah
            let topY = isPortrait ? 64 : 46;
            if (this.logoImg) {
                const ls = 80;
                ctx.drawImage(this.logoImg, (W - ls) / 2, topY, ls, ls);
                topY += ls + 16;
            } else {
                topY += 16;
            }
            ctx.textAlign = 'center';
            ctx.fillStyle = '#fde68a';
            ctx.font = '800 24px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 20);
            topY += 64;

            // Headline miring atletik
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 8, 780, 76, () => {
                ctx.save();
                ctx.translate(W / 2, topY + 24);
                ctx.transform(1, 0, -0.14, 1, 0, 0);
                const headline = (this.form.headline || 'SELAMAT & SUKSES').toUpperCase();
                let hSize = 64;
                ctx.font = `900 ${hSize}px "Arial Black", Impact, sans-serif`;
                while (hSize > 42 && ctx.measureText(headline).width > W - 150) {
                    hSize -= 3;
                    ctx.font = `900 ${hSize}px "Arial Black", Impact, sans-serif`;
                }
                ctx.shadowColor = 'rgba(0,0,0,0.45)';
                ctx.shadowBlur = 16;
                ctx.lineWidth = 8;
                ctx.strokeStyle = '#991b1b';
                ctx.strokeText(headline, 0, 0);
                ctx.shadowColor = 'transparent';
                ctx.fillStyle = '#ffffff';
                ctx.fillText(headline, 0, 0);
                ctx.restore();
            });
            topY += 64;

            // Frame foto atlet dengan bingkai merah-emas-putih
            const frameH = isPortrait ? 548 : 386;
            const frameW = isPortrait ? 416 : 310;
            const fx = (W - frameW) / 2;
            const fy = topY;

            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.42)';
            ctx.shadowBlur = 32;
            this.roundRectPath(ctx, fx - 7, fy - 7, frameW + 14, frameH + 14, 28);
            const sportBorder = ctx.createLinearGradient(fx, fy, fx + frameW, fy + frameH);
            sportBorder.addColorStop(0, '#f59e0b');
            sportBorder.addColorStop(0.28, '#fef08a');
            sportBorder.addColorStop(0.5, '#dc2626');
            sportBorder.addColorStop(0.75, '#ffffff');
            sportBorder.addColorStop(1, '#d97706');
            ctx.fillStyle = sportBorder;
            ctx.fill();
            ctx.restore();

            ctx.save();
            this.roundRectPath(ctx, fx + 4, fy + 4, frameW - 8, frameH - 8, 22);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, fx + 4, fy + 4, frameW - 8, frameH - 8);
            } else {
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(fx + 4, fy + 4, frameW - 8, frameH - 8);
                ctx.fillStyle = '#cbd5e1';
                ctx.font = 'bold 28px sans-serif';
                ctx.fillText('Upload Foto Atlet', W / 2, fy + frameH / 2);
            }
            ctx.restore();

            // Badge Peringkat miring merah-emas atletik
            const rankText = (this.form.peringkat || 'JUARA').toUpperCase();
            ctx.font = '900 32px "Arial Black", sans-serif';
            const bw = Math.min(W - 180, Math.max(290, ctx.measureText(rankText).width + 90));
            const bh = 62;
            const by = fy + frameH - 28;
            this.applyTextOffset(ctx, 'peringkat', W / 2, by + bh / 2, bw, bh, () => {
                ctx.save();
                ctx.translate(W / 2, by + bh / 2);
                ctx.transform(1, 0, -0.16, 1, 0, 0);
                ctx.shadowColor = 'rgba(0,0,0,0.45)';
                ctx.shadowBlur = 18;
                const pillGrad = ctx.createLinearGradient(-bw / 2, 0, bw / 2, 0);
                pillGrad.addColorStop(0, '#991b1b');
                pillGrad.addColorStop(0.5, '#dc2626');
                pillGrad.addColorStop(1, '#b91c1c');
                ctx.fillStyle = pillGrad;
                this.roundRectPath(ctx, -bw / 2, -bh / 2, bw, bh, 12);
                ctx.fill();
                ctx.shadowColor = 'transparent';
                ctx.strokeStyle = '#fde047';
                ctx.lineWidth = 3.5;
                ctx.stroke();
                ctx.fillStyle = '#ffffff';
                ctx.fillText(rankText, 0, 11);
                ctx.restore();
            });

            // Info siswa & kejuaraan (6 layer independen)
            let infoY = by + bh + (isPortrait ? 54 : 40);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 66, () => {
                ctx.fillStyle = '#ffffff';
                ctx.font = '900 46px "Arial Black", sans-serif';
                infoY = this.wrapText(ctx, (this.form.nama || '').toUpperCase(), W / 2, infoY, W - 160, 54);
            });

            const spKelasY = infoY + 38;
            this.applyTextOffset(ctx, 'kelas', W / 2, spKelasY - 8, 520, 44, () => {
                ctx.fillStyle = '#fde047';
                ctx.font = '800 26px sans-serif';
                ctx.fillText(`${this.form.kelas}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, spKelasY);
            });

            const spLombaY = spKelasY + 46;
            let spAfterLomba = spLombaY;
            this.applyTextOffset(ctx, 'lomba', W / 2, spLombaY - 8, 720, 52, () => {
                ctx.fillStyle = '#ffffff';
                ctx.font = '800 32px sans-serif';
                spAfterLomba = this.wrapText(ctx, this.form.nama_lomba, W / 2, spLombaY, W - 180, 40);
            });

            const spPanY = spAfterLomba + 40;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, spPanY + 12, 740, 74, () => {
                ctx.fillStyle = '#e2e8f0';
                ctx.font = '600 23px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, spPanY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = '#cbd5e1';
                    ctx.font = '500 21px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, spPanY + 32, W - 180, 27);
                }
            });
        },
        drawFullBgCover(ctx, img, W, H) {
            const imgRatio = img.width / img.height;
            const canvasRatio = W / H;
            let dw, dh;
            if (imgRatio > canvasRatio) {
                dh = H;
                dw = H * imgRatio;
            } else {
                dw = W;
                dh = W / imgRatio;
            }
            ctx.drawImage(img, (W - dw) / 2, (H - dh) / 2, dw, dh);
        },
        renderCyberTemplate(ctx, W, H, isPortrait) {
            if (this.bgNeonImg) {
                this.drawFullBgCover(ctx, this.bgNeonImg, W, H);
            } else {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, '#0f172a');
                bg.addColorStop(1, '#0b3b4e');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            }

            // Header logo & nama sekolah
            let topY = isPortrait ? 64 : 46;
            if (this.logoImg) {
                const ls = 82;
                ctx.drawImage(this.logoImg, (W - ls) / 2, topY, ls, ls);
                topY += ls + 18;
            } else {
                topY += 16;
            }
            ctx.textAlign = 'center';
            ctx.fillStyle = '#fde68a';
            ctx.font = '700 24px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 20);
            topY += 62;

            // Headline glowing cyan-white
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 6, 780, 74, () => {
                ctx.save();
                const headline = (this.form.headline || 'SELAMAT & SUKSES').toUpperCase();
                let hSize = 62;
                ctx.font = `900 ${hSize}px "Arial Black", sans-serif`;
                while (hSize > 42 && ctx.measureText(headline).width > W - 120) {
                    hSize -= 3;
                    ctx.font = `900 ${hSize}px "Arial Black", sans-serif`;
                }
                ctx.shadowColor = 'rgba(34, 211, 238, 0.7)';
                ctx.shadowBlur = 24;
                ctx.fillStyle = '#ffffff';
                ctx.fillText(headline, W / 2, topY + 26);
                ctx.restore();
            });
            topY += 62;

            // Frame foto portrait modern dengan ring neon cyan + emas
            const frameH = isPortrait ? 570 : 400;
            const frameW = isPortrait ? 430 : 320;
            const fx = (W - frameW) / 2;
            const fy = topY;

            // Outer glow
            ctx.save();
            ctx.shadowColor = 'rgba(34, 211, 238, 0.55)';
            ctx.shadowBlur = 38;
            this.roundRectPath(ctx, fx - 4, fy - 4, frameW + 8, frameH + 8, 36);
            const ringGrad = ctx.createLinearGradient(fx, fy, fx + frameW, fy + frameH);
            ringGrad.addColorStop(0, '#22d3ee');
            ringGrad.addColorStop(0.5, '#fde047');
            ringGrad.addColorStop(1, '#22d3ee');
            ctx.fillStyle = ringGrad;
            ctx.fill();
            ctx.restore();

            ctx.save();
            this.roundRectPath(ctx, fx + 4, fy + 4, frameW - 8, frameH - 8, 30);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, fx + 4, fy + 4, frameW - 8, frameH - 8);
            } else {
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(fx + 4, fy + 4, frameW - 8, frameH - 8);
                ctx.fillStyle = '#94a3b8';
                ctx.font = 'bold 28px sans-serif';
                ctx.fillText('Upload Foto Siswa', W / 2, fy + frameH / 2);
            }
            ctx.restore();

            // Badge Peringkat menempel di bagian bawah bingkai foto
            const rankText = (this.form.peringkat || 'JUARA').toUpperCase();
            ctx.font = '900 32px "Arial Black", sans-serif';
            const bw = Math.min(W - 180, Math.max(290, ctx.measureText(rankText).width + 80));
            const bh = 62;
            const bx = (W - bw) / 2;
            const by = fy + frameH - 28;
            this.applyTextOffset(ctx, 'peringkat', W / 2, by + bh / 2, bw, bh, () => {
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.45)';
                ctx.shadowBlur = 18;
                const badgeGrad = ctx.createLinearGradient(bx, by, bx + bw, by);
                badgeGrad.addColorStop(0, '#f59e0b');
                badgeGrad.addColorStop(0.5, '#fde047');
                badgeGrad.addColorStop(1, '#f59e0b');
                ctx.fillStyle = badgeGrad;
                this.roundRectPath(ctx, bx, by, bw, bh, 31);
                ctx.fill();
                ctx.restore();
                ctx.fillStyle = '#0f172a';
                ctx.fillText(rankText, W / 2, by + 42);
            });

            // Info siswa & kejuaraan
            let infoY = by + bh + (isPortrait ? 58 : 42);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 68, () => {
                ctx.fillStyle = '#ffffff';
                ctx.font = '900 48px "Arial Black", sans-serif';
                infoY = this.wrapText(ctx, (this.form.nama || '').toUpperCase(), W / 2, infoY, W - 140, 56);
            });

            const cyKelasY = infoY + 42;
            this.applyTextOffset(ctx, 'kelas', W / 2, cyKelasY - 8, 520, 44, () => {
                ctx.fillStyle = '#67e8f9';
                ctx.font = '700 28px sans-serif';
                ctx.fillText(`${this.form.kelas}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, cyKelasY);
            });

            const cyLombaY = cyKelasY + 50;
            let cyAfterLomba = cyLombaY;
            this.applyTextOffset(ctx, 'lomba', W / 2, cyLombaY - 8, 720, 54, () => {
                ctx.fillStyle = '#fde68a';
                ctx.font = '700 34px sans-serif';
                cyAfterLomba = this.wrapText(ctx, this.form.nama_lomba, W / 2, cyLombaY, W - 160, 42);
            });

            const cyPanY = cyAfterLomba + 42;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, cyPanY + 12, 740, 76, () => {
                ctx.fillStyle = '#e2e8f0';
                ctx.font = '600 24px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, cyPanY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = '#94a3b8';
                    ctx.font = '500 22px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, cyPanY + 34, W - 160, 28);
                }
            });
        },
        renderRoyalGoldTemplate(ctx, W, H, isPortrait) {
            if (this.bgRoyalGoldImg) {
                this.drawFullBgCover(ctx, this.bgRoyalGoldImg, W, H);
            } else {
                const bg = ctx.createLinearGradient(0, 0, 0, H);
                bg.addColorStop(0, '#090d16');
                bg.addColorStop(0.5, '#111827');
                bg.addColorStop(1, '#090d16');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            }

            // Header logo & nama sekolah
            let topY = isPortrait ? 68 : 48;
            if (this.logoImg) {
                const ls = 84;
                ctx.drawImage(this.logoImg, (W - ls) / 2, topY, ls, ls);
                topY += ls + 18;
            } else {
                topY += 16;
            }
            ctx.textAlign = 'center';
            ctx.fillStyle = '#fcd34d';
            ctx.font = '700 24px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 20);
            topY += 62;

            // Headline metallic gold
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 10, 780, 74, () => {
                const headline = (this.form.headline || 'SELAMAT & SUKSES').toUpperCase();
                let hSize = 62;
                ctx.font = `900 ${hSize}px Georgia, "Times New Roman", serif`;
                while (hSize > 42 && ctx.measureText(headline).width > W - 150) {
                    hSize -= 3;
                    ctx.font = `900 ${hSize}px Georgia, "Times New Roman", serif`;
                }
                const titleGrad = ctx.createLinearGradient(W * 0.2, topY - 10, W * 0.8, topY + 42);
                titleGrad.addColorStop(0, '#fef08a');
                titleGrad.addColorStop(0.35, '#eab308');
                titleGrad.addColorStop(0.65, '#fef9c3');
                titleGrad.addColorStop(1, '#b45309');
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.6)';
                ctx.shadowBlur = 18;
                ctx.fillStyle = titleGrad;
                ctx.fillText(headline, W / 2, topY + 30);
                ctx.restore();
            });
            topY += 58;

            // Ornamen garis emas tipis di bawah headline
            ctx.strokeStyle = 'rgba(250, 204, 21, 0.7)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(W / 2 - 190, topY);
            ctx.lineTo(W / 2 - 24, topY);
            ctx.moveTo(W / 2 + 24, topY);
            ctx.lineTo(W / 2 + 190, topY);
            ctx.stroke();
            ctx.fillStyle = '#fde047';
            ctx.beginPath();
            ctx.arc(W / 2, topY, 6, 0, Math.PI * 2);
            ctx.fill();
            topY += isPortrait ? 34 : 24;

            // Frame foto portrait mewah dengan double gold border
            const frameH = isPortrait ? 556 : 390;
            const frameW = isPortrait ? 420 : 310;
            const fx = (W - frameW) / 2;
            const fy = topY;

            // Outer hairline frame
            ctx.save();
            this.roundRectPath(ctx, fx - 14, fy - 14, frameW + 28, frameH + 28, 40);
            ctx.strokeStyle = 'rgba(253, 224, 71, 0.45)';
            ctx.lineWidth = 2;
            ctx.stroke();

            // Main metallic gold frame
            ctx.shadowColor = 'rgba(234, 179, 8, 0.35)';
            ctx.shadowBlur = 38;
            this.roundRectPath(ctx, fx - 5, fy - 5, frameW + 10, frameH + 10, 34);
            const goldFrame = ctx.createLinearGradient(fx, fy, fx + frameW, fy + frameH);
            goldFrame.addColorStop(0, '#fef08a');
            goldFrame.addColorStop(0.3, '#ca8a04');
            goldFrame.addColorStop(0.55, '#fef9c3');
            goldFrame.addColorStop(0.8, '#a16207');
            goldFrame.addColorStop(1, '#fde047');
            ctx.fillStyle = goldFrame;
            ctx.fill();
            ctx.restore();

            ctx.save();
            this.roundRectPath(ctx, fx + 4, fy + 4, frameW - 8, frameH - 8, 28);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, fx + 4, fy + 4, frameW - 8, frameH - 8);
            } else {
                ctx.fillStyle = '#1f2937';
                ctx.fillRect(fx + 4, fy + 4, frameW - 8, frameH - 8);
                ctx.fillStyle = '#d1d5db';
                ctx.font = 'bold 28px sans-serif';
                ctx.fillText('Upload Foto Siswa', W / 2, fy + frameH / 2);
            }
            ctx.restore();

            // Badge Peringkat emas menempel bawah frame
            const rankText = (this.form.peringkat || 'JUARA').toUpperCase();
            ctx.font = '900 30px Georgia, "Times New Roman", serif';
            const bw = Math.min(W - 180, Math.max(300, ctx.measureText(rankText).width + 86));
            const bh = 62;
            const bx = (W - bw) / 2;
            const by = fy + frameH - 26;
            this.applyTextOffset(ctx, 'peringkat', W / 2, by + bh / 2, bw, bh, () => {
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.5)';
                ctx.shadowBlur = 20;
                const badgeGrad = ctx.createLinearGradient(bx, by, bx + bw, by);
                badgeGrad.addColorStop(0, '#b45309');
                badgeGrad.addColorStop(0.25, '#fde047');
                badgeGrad.addColorStop(0.5, '#fef9c3');
                badgeGrad.addColorStop(0.75, '#eab308');
                badgeGrad.addColorStop(1, '#92400e');
                ctx.fillStyle = badgeGrad;
                this.roundRectPath(ctx, bx, by, bw, bh, 31);
                ctx.fill();
                ctx.restore();
                ctx.fillStyle = '#0f172a';
                ctx.fillText(rankText, W / 2, by + 42);
            });

            // Info siswa & kejuaraan
            let infoY = by + bh + (isPortrait ? 58 : 42);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 66, () => {
                ctx.fillStyle = '#ffffff';
                ctx.font = '900 46px Georgia, "Times New Roman", serif';
                infoY = this.wrapText(ctx, (this.form.nama || '').toUpperCase(), W / 2, infoY, W - 150, 54);
            });

            const rgKelasY = infoY + 40;
            this.applyTextOffset(ctx, 'kelas', W / 2, rgKelasY - 8, 520, 44, () => {
                ctx.fillStyle = '#fde68a';
                ctx.font = '700 26px sans-serif';
                ctx.fillText(`${this.form.kelas}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, rgKelasY);
            });

            const rgLombaY = rgKelasY + 50;
            let rgAfterLomba = rgLombaY;
            this.applyTextOffset(ctx, 'lomba', W / 2, rgLombaY - 8, 720, 54, () => {
                ctx.fillStyle = '#fef3c7';
                ctx.font = '700 32px sans-serif';
                rgAfterLomba = this.wrapText(ctx, this.form.nama_lomba, W / 2, rgLombaY, W - 170, 40);
            });

            const rgPanY = rgAfterLomba + 40;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, rgPanY + 12, 740, 76, () => {
                ctx.fillStyle = '#e5e7eb';
                ctx.font = '600 23px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, rgPanY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = '#cbd5e1';
                    ctx.font = '500 21px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, rgPanY + 34, W - 170, 27);
                }
            });
        },
        renderEnergyArenaTemplate(ctx, W, H, isPortrait) {
            if (this.bgEnergyArenaImg) {
                this.drawFullBgCover(ctx, this.bgEnergyArenaImg, W, H);
            } else {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, '#071426');
                bg.addColorStop(1, '#0c2748');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            }

            // Header logo & nama sekolah
            let topY = isPortrait ? 64 : 46;
            if (this.logoImg) {
                const ls = 80;
                ctx.drawImage(this.logoImg, (W - ls) / 2, topY, ls, ls);
                topY += ls + 16;
            } else {
                topY += 16;
            }
            ctx.textAlign = 'center';
            ctx.fillStyle = '#38bdf8';
            ctx.font = '800 24px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 20);
            topY += 64;

            // Headline miring sporty dengan glow oranye/biru
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 8, 780, 76, () => {
                ctx.save();
                ctx.translate(W / 2, topY + 24);
                ctx.transform(1, 0, -0.14, 1, 0, 0);
                const headline = (this.form.headline || 'SELAMAT & SUKSES').toUpperCase();
                let hSize = 66;
                ctx.font = `900 ${hSize}px "Arial Black", Impact, sans-serif`;
                while (hSize > 44 && ctx.measureText(headline).width > W - 150) {
                    hSize -= 3;
                    ctx.font = `900 ${hSize}px "Arial Black", Impact, sans-serif`;
                }
                ctx.shadowColor = 'rgba(249, 115, 22, 0.65)';
                ctx.shadowBlur = 24;
                ctx.fillStyle = '#ffffff';
                ctx.fillText(headline, 0, 0);
                ctx.restore();
            });
            topY += 64;

            // Frame foto dinamis dengan gradien oranye + sky blue
            const frameH = isPortrait ? 560 : 395;
            const frameW = isPortrait ? 426 : 316;
            const fx = (W - frameW) / 2;
            const fy = topY;

            ctx.save();
            ctx.shadowColor = 'rgba(251, 146, 60, 0.35)';
            ctx.shadowBlur = 42;
            this.roundRectPath(ctx, fx - 6, fy - 6, frameW + 12, frameH + 12, 30);
            const energyGrad = ctx.createLinearGradient(fx, fy, fx + frameW, fy);
            energyGrad.addColorStop(0, '#f59e0b');
            energyGrad.addColorStop(0.32, '#fef08a');
            energyGrad.addColorStop(0.5, '#e2e8f0');
            energyGrad.addColorStop(0.68, '#7dd3fc');
            energyGrad.addColorStop(1, '#0284c7');
            ctx.fillStyle = energyGrad;
            ctx.fill();
            ctx.restore();

            ctx.save();
            this.roundRectPath(ctx, fx + 4, fy + 4, frameW - 8, frameH - 8, 24);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, fx + 4, fy + 4, frameW - 8, frameH - 8);
            } else {
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(fx + 4, fy + 4, frameW - 8, frameH - 8);
                ctx.fillStyle = '#94a3b8';
                ctx.font = 'bold 28px sans-serif';
                ctx.fillText('Upload Foto Siswa', W / 2, fy + frameH / 2);
            }
            ctx.restore();

            // Badge Peringkat miring elektrik oranye
            const rankText = (this.form.peringkat || 'JUARA').toUpperCase();
            ctx.font = '900 33px "Arial Black", sans-serif';
            const bw = Math.min(W - 180, Math.max(300, ctx.measureText(rankText).width + 92));
            const bh = 64;
            const by = fy + frameH - 28;
            this.applyTextOffset(ctx, 'peringkat', W / 2, by + bh / 2, bw, bh, () => {
                ctx.save();
                ctx.translate(W / 2, by + bh / 2);
                ctx.transform(1, 0, -0.18, 1, 0, 0);
                ctx.shadowColor = 'rgba(249, 115, 22, 0.55)';
                ctx.shadowBlur = 22;
                const pillGrad = ctx.createLinearGradient(-bw / 2, 0, bw / 2, 0);
                pillGrad.addColorStop(0, '#ea580c');
                pillGrad.addColorStop(0.5, '#fb923c');
                pillGrad.addColorStop(1, '#f59e0b');
                ctx.fillStyle = pillGrad;
                this.roundRectPath(ctx, -bw / 2, -bh / 2, bw, bh, 14);
                ctx.fill();
                ctx.shadowColor = 'transparent';
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 3;
                ctx.stroke();
                ctx.fillStyle = '#ffffff';
                ctx.fillText(rankText, 0, 12);
                ctx.restore();
            });

            // Info siswa & kejuaraan
            let infoY = by + bh + (isPortrait ? 58 : 42);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 68, () => {
                ctx.save();
                ctx.fillStyle = '#ffffff';
                ctx.font = '900 48px "Arial Black", sans-serif';
                infoY = this.wrapText(ctx, (this.form.nama || '').toUpperCase(), W / 2, infoY, W - 150, 56);
                ctx.restore();
            });

            const eaKelasY = infoY + 42;
            this.applyTextOffset(ctx, 'kelas', W / 2, eaKelasY - 8, 520, 44, () => {
                ctx.fillStyle = '#38bdf8';
                ctx.font = '800 28px sans-serif';
                ctx.fillText(`${this.form.kelas}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, eaKelasY);
            });

            const eaLombaY = eaKelasY + 50;
            let eaAfterLomba = eaLombaY;
            this.applyTextOffset(ctx, 'lomba', W / 2, eaLombaY - 8, 720, 54, () => {
                ctx.fillStyle = '#fdba74';
                ctx.font = '800 34px sans-serif';
                eaAfterLomba = this.wrapText(ctx, this.form.nama_lomba, W / 2, eaLombaY, W - 170, 42);
            });

            const eaPanY = eaAfterLomba + 42;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, eaPanY + 12, 740, 76, () => {
                ctx.fillStyle = '#e2e8f0';
                ctx.font = '600 24px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, eaPanY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = '#94a3b8';
                    ctx.font = '500 22px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, eaPanY + 34, W - 170, 28);
                }
            });
        },
        renderMinimalistEditorialTemplate(ctx, W, H, isPortrait) {
            // Nordic Sage & Warm Ivory Split Architectural Editorial
            const bg = ctx.createLinearGradient(0, 0, W, H);
            bg.addColorStop(0, '#fbfaf7');
            bg.addColorStop(0.55, '#f2f1ec');
            bg.addColorStop(1, '#e6e8e1');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, W, H);

            // Panel arsitektural sage-emerald lembut di sudut kanan atas & kiri bawah
            ctx.save();
            ctx.fillStyle = '#d3ddd6';
            ctx.beginPath();
            ctx.moveTo(W * 0.52, 0);
            ctx.lineTo(W, 0);
            ctx.lineTo(W, H * 0.36);
            ctx.quadraticCurveTo(W * 0.68, H * 0.28, W * 0.52, 0);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#21423a';
            ctx.beginPath();
            ctx.moveTo(0, H * 0.68);
            ctx.quadraticCurveTo(W * 0.16, H * 0.84, W * 0.42, H);
            ctx.lineTo(0, H);
            ctx.closePath();
            ctx.fill();

            // Lingkaran arsitektural tipis transparan di belakang frame
            ctx.strokeStyle = 'rgba(33, 66, 58, 0.14)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(W / 2, isPortrait ? 520 : 395, isPortrait ? 315 : 235, 0, Math.PI * 2);
            ctx.stroke();

            // Garis diagonal aksen emas champagne tipis
            ctx.strokeStyle = 'rgba(176, 138, 68, 0.45)';
            ctx.lineWidth = 2.5;
            ctx.beginPath();
            ctx.moveTo(W * 0.58, 0);
            ctx.lineTo(W, H * 0.29);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(0, H * 0.72);
            ctx.lineTo(W * 0.36, H);
            ctx.stroke();
            ctx.restore();

            // Garis bingkai tipis champagne-gold
            ctx.save();
            ctx.strokeStyle = 'rgba(176, 138, 68, 0.42)';
            ctx.lineWidth = 2;
            ctx.strokeRect(32, 32, W - 64, H - 64);
            ctx.restore();

            // Header logo & nama sekolah
            let topY = isPortrait ? 66 : 48;
            if (this.logoImg) {
                const ls = 78;
                ctx.drawImage(this.logoImg, (W - ls) / 2, topY, ls, ls);
                topY += ls + 18;
            } else {
                topY += 16;
            }
            ctx.textAlign = 'center';
            ctx.fillStyle = '#8c6b2d';
            ctx.font = '700 22px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 18);
            topY += 58;

            // Headline serif majalah editorial
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 8, 760, 72, () => {
                const headline = (this.form.headline || 'SELAMAT & SUKSES').toUpperCase();
                let hSize = 58;
                ctx.font = `700 ${hSize}px Georgia, "Times New Roman", serif`;
                while (hSize > 38 && ctx.measureText(headline).width > W - 160) {
                    hSize -= 3;
                    ctx.font = `700 ${hSize}px Georgia, "Times New Roman", serif`;
                }
                ctx.fillStyle = '#0f172a';
                ctx.fillText(headline, W / 2, topY + 26);
            });
            topY += 52;

            // Ornamen garis champagne-gold tipis
            ctx.strokeStyle = '#b08a44';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(W / 2 - 140, topY);
            ctx.lineTo(W / 2 - 18, topY);
            ctx.moveTo(W / 2 + 18, topY);
            ctx.lineTo(W / 2 + 140, topY);
            ctx.stroke();
            ctx.fillStyle = '#b08a44';
            ctx.beginPath();
            ctx.arc(W / 2, topY, 4.5, 0, Math.PI * 2);
            ctx.fill();
            topY += isPortrait ? 34 : 24;

            // Frame foto model Arch (lengkung arsitektural) dengan rim champagne-gold
            const frameH = isPortrait ? 570 : 400;
            const frameW = isPortrait ? 430 : 316;
            const fx = (W - frameW) / 2;
            const fy = topY;
            const archR = frameW / 2;

            const archPath = (x, y, w, h, topR, botR) => {
                ctx.beginPath();
                ctx.moveTo(x, y + topR);
                ctx.arc(x + w / 2, y + topR, w / 2, Math.PI, 0, false);
                ctx.lineTo(x + w, y + h - botR);
                ctx.quadraticCurveTo(x + w, y + h, x + w - botR, y + h);
                ctx.lineTo(x + botR, y + h);
                ctx.quadraticCurveTo(x, y + h, x, y + h - botR);
                ctx.closePath();
            };

            // Outer gold hairline offset arch
            ctx.save();
            ctx.strokeStyle = 'rgba(176, 138, 68, 0.55)';
            ctx.lineWidth = 2.5;
            archPath(fx - 12, fy - 12, frameW + 24, frameH + 24, archR + 12, 26);
            ctx.stroke();
            ctx.restore();

            // Soft studio shadow + white matte backing
            ctx.save();
            ctx.shadowColor = 'rgba(15, 23, 42, 0.16)';
            ctx.shadowBlur = 36;
            ctx.shadowOffsetY = 18;
            archPath(fx, fy, frameW, frameH, archR, 20);
            ctx.fillStyle = '#ffffff';
            ctx.fill();
            ctx.restore();

            // Clip foto di dalam arch
            ctx.save();
            archPath(fx + 8, fy + 8, frameW - 16, frameH - 16, archR - 8, 14);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, fx + 8, fy + 8, frameW - 16, frameH - 16);
            } else {
                ctx.fillStyle = '#e7e5e0';
                ctx.fillRect(fx + 8, fy + 8, frameW - 16, frameH - 16);
                ctx.fillStyle = '#78716c';
                ctx.font = '600 26px sans-serif';
                ctx.fillText('Upload Foto Siswa', W / 2, fy + frameH / 2);
            }
            ctx.restore();

            // Badge peringkat obsidian-navy + tepi emas
            const rankText = (this.form.peringkat || 'JUARA').toUpperCase();
            ctx.font = '700 28px Georgia, "Times New Roman", serif';
            const bw = Math.min(W - 180, Math.max(280, ctx.measureText(rankText).width + 82));
            const bh = 58;
            const bx = (W - bw) / 2;
            const by = fy + frameH - 26;
            this.applyTextOffset(ctx, 'peringkat', W / 2, by + bh / 2, bw, bh, () => {
                ctx.save();
                ctx.shadowColor = 'rgba(15, 23, 42, 0.28)';
                ctx.shadowBlur = 18;
                ctx.fillStyle = '#0f172a';
                this.roundRectPath(ctx, bx, by, bw, bh, 29);
                ctx.fill();
                ctx.shadowColor = 'transparent';
                ctx.strokeStyle = '#d4b26f';
                ctx.lineWidth = 2.5;
                ctx.stroke();
                ctx.restore();
                ctx.fillStyle = '#f5e4bc';
                ctx.fillText(rankText, W / 2, by + 39);
            });

            // Info siswa & kejuaraan
            let infoY = by + bh + (isPortrait ? 58 : 42);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 66, () => {
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 46px Georgia, "Times New Roman", serif';
                infoY = this.wrapText(ctx, this.form.nama || '', W / 2, infoY, W - 160, 54);
            });

            const mnKelasY = infoY + 38;
            this.applyTextOffset(ctx, 'kelas', W / 2, mnKelasY - 8, 520, 44, () => {
                ctx.fillStyle = '#8c6b2d';
                ctx.font = '700 24px sans-serif';
                ctx.fillText(`${(this.form.kelas || '').toUpperCase()}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, mnKelasY);
            });

            const mnLombaY = mnKelasY + 48;
            let mnAfterLomba = mnLombaY;
            this.applyTextOffset(ctx, 'lomba', W / 2, mnLombaY - 8, 720, 54, () => {
                ctx.fillStyle = '#1e293b';
                ctx.font = '700 32px sans-serif';
                mnAfterLomba = this.wrapText(ctx, this.form.nama_lomba, W / 2, mnLombaY, W - 170, 40);
            });

            const mnPanY = mnAfterLomba + 40;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, mnPanY + 12, 740, 76, () => {
                ctx.fillStyle = '#475569';
                ctx.font = '600 22px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, mnPanY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = '#64748b';
                    ctx.font = '500 21px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, mnPanY + 34, W - 170, 27);
                }
            });
        },
        renderSeniModernTemplate(ctx, W, H, isPortrait) {
            if (this.bgSeniImg) {
                this.drawFullBgCover(ctx, this.bgSeniImg, W, H);
            } else {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, '#2e1065');
                bg.addColorStop(0.5, '#1e1b4b');
                bg.addColorStop(1, '#3b0764');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            }

            // Header logo & nama sekolah
            let topY = isPortrait ? 68 : 48;
            if (this.logoImg) {
                const ls = 80;
                ctx.drawImage(this.logoImg, (W - ls) / 2, topY, ls, ls);
                topY += ls + 18;
            } else {
                topY += 16;
            }
            ctx.textAlign = 'center';
            ctx.fillStyle = '#fde68a';
            ctx.font = '700 23px sans-serif';
            ctx.fillText((this.form.school_name || '').toUpperCase(), W / 2, topY + 20);
            topY += 60;

            // Headline serif klasik Yogyakarta dengan gradasi emas sogan
            this.applyTextOffset(ctx, 'headline', W / 2, topY + 8, 760, 72, () => {
                const headline = (this.form.headline || 'SELAMAT & SUKSES').toUpperCase();
                let hSize = 58;
                ctx.font = `700 ${hSize}px Georgia, "Times New Roman", serif`;
                while (hSize > 38 && ctx.measureText(headline).width > W - 180) {
                    hSize -= 3;
                    ctx.font = `700 ${hSize}px Georgia, "Times New Roman", serif`;
                }
                const titleGrad = ctx.createLinearGradient(W * 0.2, topY - 8, W * 0.8, topY + 42);
                titleGrad.addColorStop(0, '#fef3c7');
                titleGrad.addColorStop(0.45, '#e5b85c');
                titleGrad.addColorStop(1, '#fff7ed');
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.55)';
                ctx.shadowBlur = 18;
                ctx.fillStyle = titleGrad;
                ctx.fillText(headline, W / 2, topY + 26);
                ctx.restore();
            });
            topY += 56;

            // Frame foto portrait dengan bingkai emas batik sogan double-hairline
            const frameH = isPortrait ? 556 : 390;
            const frameW = isPortrait ? 420 : 310;
            const fx = (W - frameW) / 2;
            const fy = topY;

            ctx.save();
            this.roundRectPath(ctx, fx - 14, fy - 14, frameW + 28, frameH + 28, 38);
            ctx.strokeStyle = 'rgba(217, 174, 91, 0.52)';
            ctx.lineWidth = 2;
            ctx.stroke();

            ctx.shadowColor = 'rgba(180, 130, 50, 0.32)';
            ctx.shadowBlur = 34;
            this.roundRectPath(ctx, fx - 5, fy - 5, frameW + 10, frameH + 10, 32);
            const artGrad = ctx.createLinearGradient(fx, fy, fx + frameW, fy + frameH);
            artGrad.addColorStop(0, '#f5d487');
            artGrad.addColorStop(0.35, '#a8762c');
            artGrad.addColorStop(0.7, '#fde68a');
            artGrad.addColorStop(1, '#7c531b');
            ctx.fillStyle = artGrad;
            ctx.fill();
            ctx.restore();

            ctx.save();
            this.roundRectPath(ctx, fx + 4, fy + 4, frameW - 8, frameH - 8, 26);
            ctx.clip();
            if (this.studentImg) {
                this.drawCoverImage(ctx, this.studentImg, fx + 4, fy + 4, frameW - 8, frameH - 8);
            } else {
                ctx.fillStyle = '#1f2330';
                ctx.fillRect(fx + 4, fy + 4, frameW - 8, frameH - 8);
                ctx.fillStyle = '#d6c3a5';
                ctx.font = 'bold 26px sans-serif';
                ctx.fillText('Upload Foto Siswa', W / 2, fy + frameH / 2);
            }
            ctx.restore();

            // Badge Peringkat sogan emas keraton
            const rankText = (this.form.peringkat || 'JUARA').toUpperCase();
            ctx.font = '700 29px Georgia, "Times New Roman", serif';
            const bw = Math.min(W - 180, Math.max(290, ctx.measureText(rankText).width + 86));
            const bh = 60;
            const bx = (W - bw) / 2;
            const by = fy + frameH - 26;
            this.applyTextOffset(ctx, 'peringkat', W / 2, by + bh / 2, bw, bh, () => {
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.48)';
                ctx.shadowBlur = 18;
                const badgeGrad = ctx.createLinearGradient(bx, by, bx + bw, by);
                badgeGrad.addColorStop(0, '#7c531b');
                badgeGrad.addColorStop(0.28, '#e5b85c');
                badgeGrad.addColorStop(0.55, '#fef3c7');
                badgeGrad.addColorStop(0.8, '#c9973b');
                badgeGrad.addColorStop(1, '#6b4415');
                ctx.fillStyle = badgeGrad;
                this.roundRectPath(ctx, bx, by, bw, bh, 30);
                ctx.fill();
                ctx.shadowColor = 'transparent';
                ctx.strokeStyle = 'rgba(255,247,237,0.75)';
                ctx.lineWidth = 2;
                ctx.stroke();
                ctx.restore();
                ctx.fillStyle = '#1c1917';
                ctx.fillText(rankText, W / 2, by + 40);
            });

            // Info siswa & kejuaraan
            let infoY = by + bh + (isPortrait ? 56 : 42);
            this.applyTextOffset(ctx, 'nama', W / 2, infoY - 12, 720, 66, () => {
                ctx.fillStyle = '#fffbeb';
                ctx.font = '700 46px Georgia, "Times New Roman", serif';
                infoY = this.wrapText(ctx, this.form.nama || '', W / 2, infoY, W - 180, 54);
            });

            const sjKelasY = infoY + 38;
            this.applyTextOffset(ctx, 'kelas', W / 2, sjKelasY - 8, 520, 44, () => {
                ctx.fillStyle = '#e5b85c';
                ctx.font = '700 25px sans-serif';
                ctx.fillText(`${this.form.kelas}${this.form.tahun_pelajaran ? '  •  TP ' + this.form.tahun_pelajaran : ''}`, W / 2, sjKelasY);
            });

            const sjLombaY = sjKelasY + 48;
            let sjAfterLomba = sjLombaY;
            this.applyTextOffset(ctx, 'lomba', W / 2, sjLombaY - 8, 720, 54, () => {
                ctx.fillStyle = '#fef3c7';
                ctx.font = '700 32px sans-serif';
                sjAfterLomba = this.wrapText(ctx, this.form.nama_lomba, W / 2, sjLombaY, W - 200, 40);
            });

            const sjPanY = sjAfterLomba + 40;
            this.applyTextOffset(ctx, 'penyelenggara', W / 2, sjPanY + 12, 740, 76, () => {
                ctx.fillStyle = '#d6c3a5';
                ctx.font = '600 23px sans-serif';
                ctx.fillText(`${this.form.kategori}  •  Tingkat ${this.form.tingkat}`, W / 2, sjPanY);
                if (this.form.penyelenggara) {
                    ctx.fillStyle = '#cbd5e1';
                    ctx.font = '500 21px sans-serif';
                    this.wrapText(ctx, this.form.penyelenggara, W / 2, sjPanY + 34, W - 200, 27);
                }
            });
        },
        detectMedalTier(peringkatText) {
            const m = String(peringkatText || '').match(/\d+/);
            if (m) {
                if (m[0] === '2') return 'silver';
                if (m[0] === '3') return 'bronze';
            }
            return 'gold';
        },
        drawMedal3D(ctx, cx, cy, scale, tier, bigText) {
            const themes = {
                gold: {
                    rib1: ['#7f1d1d', '#e11d48', '#fb7185', '#be123c', '#4c0519'],
                    rib2: ['#881337', '#f43f5e', '#fda4af', '#be123c', '#4c0519'],
                    side: ['#92400e', '#451a03', '#78350f'],
                    rim: ['#fef9c3', '#f59e0b', '#fffbeb', '#b45309', '#713f12'],
                    bevel: ['#78350f', '#facc15', '#fef9c3'],
                    face: ['#fffdf0', '#fef08a', '#eab308', '#a16207', '#713f12'],
                    stroke: 'rgba(113, 63, 18, 0.72)',
                    emboss: 'rgba(254,249,195,0.75)',
                    ink: '#1c1917',
                },
                silver: {
                    rib1: ['#1e3a8a', '#2563eb', '#60a5fa', '#1d4ed8', '#172554'],
                    rib2: ['#1e40af', '#3b82f6', '#93c5fd', '#1d4ed8', '#172554'],
                    side: ['#475569', '#0f172a', '#334155'],
                    rim: ['#ffffff', '#94a3b8', '#f8fafc', '#64748b', '#334155'],
                    bevel: ['#475569', '#cbd5e1', '#f8fafc'],
                    face: ['#ffffff', '#f1f5f9', '#cbd5e1', '#64748b', '#475569'],
                    stroke: 'rgba(51, 65, 85, 0.7)',
                    emboss: 'rgba(255,255,255,0.85)',
                    ink: '#0f172a',
                },
                bronze: {
                    rib1: ['#064e3b', '#059669', '#34d399', '#047857', '#022c22'],
                    rib2: ['#065f46', '#10b981', '#6ee7b7', '#047857', '#022c22'],
                    side: ['#7c2d12', '#431407', '#5c210e'],
                    rim: ['#fed7aa', '#c2410c', '#ffedd5', '#9a3412', '#431407'],
                    bevel: ['#7c2d12', '#ea580c', '#fed7aa'],
                    face: ['#fff7ed', '#fdba74', '#c2410c', '#7c2d12', '#431407'],
                    stroke: 'rgba(67, 20, 7, 0.72)',
                    emboss: 'rgba(255,237,213,0.72)',
                    ink: '#1c1917',
                },
            };
            const t = themes[tier] || themes.gold;
            ctx.save();
            ctx.translate(cx, cy);
            ctx.scale(scale, scale);

            // Pita kiri & kanan satin 3D
            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.42)';
            ctx.shadowBlur = 18;
            ctx.shadowOffsetY = 8;
            const ribL = ctx.createLinearGradient(-104, 100, -10, 190);
            ribL.addColorStop(0, t.rib1[0]); ribL.addColorStop(0.35, t.rib1[1]); ribL.addColorStop(0.55, t.rib1[2]); ribL.addColorStop(0.75, t.rib1[3]); ribL.addColorStop(1, t.rib1[4]);
            ctx.fillStyle = ribL;
            ctx.beginPath(); ctx.moveTo(-26, 68); ctx.lineTo(-108, 200); ctx.lineTo(-56, 186); ctx.lineTo(-30, 226); ctx.lineTo(14, 88); ctx.closePath(); ctx.fill();
            const ribR = ctx.createLinearGradient(10, 100, 108, 190);
            ribR.addColorStop(0, t.rib2[0]); ribR.addColorStop(0.3, t.rib2[1]); ribR.addColorStop(0.55, t.rib2[2]); ribR.addColorStop(0.78, t.rib2[3]); ribR.addColorStop(1, t.rib2[4]);
            ctx.fillStyle = ribR;
            ctx.beginPath(); ctx.moveTo(26, 68); ctx.lineTo(108, 200); ctx.lineTo(56, 186); ctx.lineTo(30, 226); ctx.lineTo(-14, 88); ctx.closePath(); ctx.fill();
            ctx.restore();

            const teeth = 24;
            const drawScallop = (oy, rOuter, rInner) => {
                ctx.beginPath();
                for (let i = 0; i < teeth * 2; i++) {
                    const rad = i % 2 === 0 ? rOuter : rInner;
                    const ang = (i * Math.PI) / teeth;
                    const px = Math.cos(ang) * rad;
                    const py = Math.sin(ang) * rad + oy;
                    if (i === 0) ctx.moveTo(px, py);
                    else ctx.lineTo(px, py);
                }
                ctx.closePath();
            };

            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.48)';
            ctx.shadowBlur = 24;
            ctx.shadowOffsetY = 12;
            const sideGrad = ctx.createLinearGradient(-120, -100, 120, 125);
            sideGrad.addColorStop(0, t.side[0]); sideGrad.addColorStop(0.5, t.side[1]); sideGrad.addColorStop(1, t.side[2]);
            ctx.fillStyle = sideGrad;
            drawScallop(8, 121, 109);
            ctx.fill();
            ctx.restore();

            const rimGrad = ctx.createLinearGradient(-120, -120, 120, 120);
            rimGrad.addColorStop(0, t.rim[0]); rimGrad.addColorStop(0.22, t.rim[1]); rimGrad.addColorStop(0.5, t.rim[2]); rimGrad.addColorStop(0.75, t.rim[3]); rimGrad.addColorStop(1, t.rim[4]);
            ctx.fillStyle = rimGrad;
            drawScallop(0, 121, 109);
            ctx.fill();

            const innerBevel = ctx.createLinearGradient(-96, -96, 96, 96);
            innerBevel.addColorStop(0, t.bevel[0]); innerBevel.addColorStop(0.5, t.bevel[1]); innerBevel.addColorStop(1, t.bevel[2]);
            ctx.fillStyle = innerBevel;
            ctx.beginPath(); ctx.arc(0, 0, 101, 0, Math.PI * 2); ctx.fill();

            const faceGrad = ctx.createRadialGradient(-34, -40, 12, 0, 0, 100);
            faceGrad.addColorStop(0, t.face[0]); faceGrad.addColorStop(0.28, t.face[1]); faceGrad.addColorStop(0.62, t.face[2]); faceGrad.addColorStop(0.9, t.face[3]); faceGrad.addColorStop(1, t.face[4]);
            ctx.fillStyle = faceGrad;
            ctx.beginPath(); ctx.arc(0, 0, 93, 0, Math.PI * 2); ctx.fill();

            // Specular diagonal gloss
            ctx.save();
            ctx.beginPath(); ctx.arc(0, 0, 93, 0, Math.PI * 2); ctx.clip();
            const gloss = ctx.createLinearGradient(-85, -85, 85, 85);
            gloss.addColorStop(0, 'rgba(255,255,255,0.48)');
            gloss.addColorStop(0.32, 'rgba(255,255,255,0.12)');
            gloss.addColorStop(0.42, 'rgba(255,255,255,0)');
            gloss.addColorStop(1, 'rgba(0,0,0,0.16)');
            ctx.fillStyle = gloss;
            ctx.beginPath(); ctx.moveTo(-110, -110); ctx.lineTo(15, -110); ctx.lineTo(-110, 40); ctx.closePath(); ctx.fill();
            ctx.restore();

            ctx.strokeStyle = t.stroke;
            ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.arc(0, 0, 84, 0, Math.PI * 2); ctx.stroke();

            // Teks melengkung "JUARA"
            const arcWord = 'JUARA';
            ctx.save();
            ctx.font = '900 24px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            const arcRadius = 60;
            const startAngle = -Math.PI / 2 - 0.68;
            const stepAngle = 0.34;
            for (let i = 0; i < arcWord.length; i++) {
                const ang = startAngle + i * stepAngle;
                ctx.save();
                ctx.translate(Math.cos(ang) * arcRadius, Math.sin(ang) * arcRadius);
                ctx.rotate(ang + Math.PI / 2);
                ctx.fillStyle = t.emboss;
                ctx.fillText(arcWord[i], 0, 1.5);
                ctx.fillStyle = t.ink;
                ctx.fillText(arcWord[i], 0, 0);
                ctx.restore();
            }
            ctx.restore();

            // Angka juara emboss 3D
            ctx.textAlign = 'center';
            ctx.font = '900 94px "Arial Black", sans-serif';
            ctx.fillStyle = t.emboss;
            ctx.fillText(bigText, 0, 54);
            ctx.fillStyle = t.ink;
            ctx.fillText(bigText, 0, 51);
            ctx.restore();
        },
        drawPolaroidCard(ctx, opts) {
            const { cx, cy, angle, cardW, cardH, photoPad, photoH, img, title, kelasText, sub1, sub2, sub3, useUserPan, enableOffsets } = opts;
            const photoW = cardW - photoPad * 2;
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(angle);

            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.46)';
            ctx.shadowBlur = 32;
            ctx.shadowOffsetY = 16;
            ctx.fillStyle = '#fafafa';
            ctx.fillRect(-cardW / 2, -cardH / 2, cardW, cardH);
            ctx.restore();

            ctx.save();
            ctx.beginPath();
            ctx.rect(-photoW / 2, -cardH / 2 + photoPad, photoW, photoH);
            ctx.clip();
            if (img) {
                if (useUserPan) {
                    this.drawCoverImage(ctx, img, -photoW / 2, -cardH / 2 + photoPad, photoW, photoH);
                } else {
                    const imgRatio = img.width / img.height;
                    const boxRatio = photoW / photoH;
                    let dw, dh;
                    if (imgRatio > boxRatio) { dh = photoH; dw = dh * imgRatio; }
                    else { dw = photoW; dh = dw / imgRatio; }
                    ctx.drawImage(img, -dw / 2, -cardH / 2 + photoPad + (photoH - dh) / 2, dw, dh);
                }
            } else {
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(-photoW / 2, -cardH / 2 + photoPad, photoW, photoH);
                ctx.fillStyle = '#64748b';
                ctx.textAlign = 'center';
                ctx.font = `bold ${Math.round(cardW * 0.055)}px sans-serif`;
                ctx.fillText('Foto Siswa', 0, -cardH / 2 + photoPad + photoH / 2);
            }
            ctx.restore();

            ctx.strokeStyle = 'rgba(0,0,0,0.06)';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(-photoW / 2, -cardH / 2 + photoPad, photoW, photoH);

            const textStartY = -cardH / 2 + photoPad + photoH + Math.round(cardH * 0.072);
            const offNama = enableOffsets ? (this.textOffsets.nama || { x: 0, y: 0, scale: 1 }) : { x: 0, y: 0, scale: 1 };
            const offSub = enableOffsets ? (this.textOffsets.peringkat || { x: 0, y: 0, scale: 1 }) : { x: 0, y: 0, scale: 1 };
            const toCanvasPt = (lx, ly) => ({
                x: cx + lx * Math.cos(angle) - ly * Math.sin(angle),
                y: cy + lx * Math.sin(angle) + ly * Math.cos(angle),
            });

            // Nama + Kelas tepat di bawah nama (bisa geser, zoom, warna & ganti font sendiri)
            const prevFont = ctx.__cbtFontOverride;
            const namaColorOverride = this.layerColors.nama;
            ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts.nama) || this.activeFontFamily;
            ctx.textAlign = 'center';
            ctx.fillStyle = namaColorOverride || '#09090b';
            ctx.save();
            ctx.translate(offNama.x, textStartY + offNama.y);
            ctx.scale(offNama.scale || 1, offNama.scale || 1);
            ctx.save();
            ctx.transform(1, 0, -0.14, 1, 0, 0);
            const namaUpper = (title || '').toUpperCase();
            let namaSize = Math.round(cardW * 0.065);
            ctx.font = `900 ${namaSize}px "Arial Black", sans-serif`;
            while (namaSize > 16 && ctx.measureText(namaUpper).width > cardW - 36) {
                namaSize -= 2;
                ctx.font = `900 ${namaSize}px "Arial Black", sans-serif`;
            }
            ctx.fillText(namaUpper, 0, 0);
            ctx.restore();
            ctx.restore();
            if (kelasText) {
                const offKelas = enableOffsets ? (this.textOffsets.kelas || { x: 0, y: 0, scale: 1 }) : { x: 0, y: 0, scale: 1 };
                ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts.kelas) || this.activeFontFamily;
                const kBaseY = textStartY + Math.round(cardH * 0.036);
                ctx.save();
                ctx.translate(offKelas.x, kBaseY + offKelas.y);
                ctx.scale(offKelas.scale || 1, offKelas.scale || 1);
                ctx.fillStyle = this.layerColors.kelas || '#334155';
                ctx.font = `700 ${Math.max(13, Math.round(cardW * 0.036))}px sans-serif`;
                ctx.fillText(kelasText, 0, 0);
                ctx.restore();
                if (enableOffsets) {
                    const pKelas = toCanvasPt(offKelas.x, kBaseY - 4 + offKelas.y);
                    const kw = (cardW * 0.55) * (offKelas.scale || 1);
                    const kh = 32 * (offKelas.scale || 1);
                    this.presetTextBoxes.kelas = { x: pKelas.x - kw / 2, y: pKelas.y - kh / 2, w: kw, h: kh };
                }
            }
            if (enableOffsets) {
                const pNama = toCanvasPt(offNama.x, textStartY - 8 + offNama.y);
                const nw = (cardW - 40) * (offNama.scale || 1);
                const nh = 46 * (offNama.scale || 1);
                this.presetTextBoxes.nama = { x: pNama.x - nw / 2, y: pNama.y - nh / 2, w: nw, h: nh };
            }

            // 3. Peringkat / Juara (layer independen)
            let nextBaseY = textStartY + Math.round(cardH * (kelasText ? 0.074 : 0.046));
            if (sub1) {
                const offRank = enableOffsets ? (this.textOffsets.peringkat || { x: 0, y: 0, scale: 1 }) : { x: 0, y: 0, scale: 1 };
                ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts.peringkat) || this.activeFontFamily;
                ctx.save();
                ctx.translate(offRank.x, nextBaseY + offRank.y);
                ctx.scale(offRank.scale || 1, offRank.scale || 1);
                ctx.fillStyle = this.layerColors.peringkat || '#b45309';
                ctx.font = `800 ${Math.max(12, Math.round(cardW * 0.036))}px sans-serif`;
                const endY = this.wrapText(ctx, sub1, 0, 0, cardW - 56, Math.round(cardH * 0.032));
                ctx.restore();
                if (enableOffsets) {
                    const pRank = toCanvasPt(offRank.x, nextBaseY - 4 + offRank.y);
                    const rw = (cardW - 56) * (offRank.scale || 1);
                    const rh = Math.max(30, (endY + 26)) * (offRank.scale || 1);
                    this.presetTextBoxes.peringkat = { x: pRank.x - rw / 2, y: pRank.y - rh / 2, w: rw, h: rh };
                }
                nextBaseY += endY + Math.round(cardH * 0.032);
            }

            // 4. Nama / Cabang Lomba (layer independen)
            if (sub2) {
                const offLomba = enableOffsets ? (this.textOffsets.lomba || { x: 0, y: 0, scale: 1 }) : { x: 0, y: 0, scale: 1 };
                ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts.lomba) || this.activeFontFamily;
                ctx.save();
                ctx.translate(offLomba.x, nextBaseY + offLomba.y);
                ctx.scale(offLomba.scale || 1, offLomba.scale || 1);
                ctx.fillStyle = this.layerColors.lomba || '#0f172a';
                ctx.font = `700 ${Math.max(11, Math.round(cardW * 0.032))}px sans-serif`;
                const endY = this.wrapText(ctx, sub2, 0, 0, cardW - 56, Math.round(cardH * 0.029));
                ctx.restore();
                if (enableOffsets) {
                    const pLomba = toCanvasPt(offLomba.x, nextBaseY + endY / 2 - 2 + offLomba.y);
                    const lw = (cardW - 52) * (offLomba.scale || 1);
                    const lh = Math.max(30, (endY + 26)) * (offLomba.scale || 1);
                    this.presetTextBoxes.lomba = { x: pLomba.x - lw / 2, y: pLomba.y - lh / 2, w: lw, h: lh };
                }
                nextBaseY += endY + Math.round(cardH * 0.028);
            }

            // 5. Penyelenggara (layer independen)
            if (sub3) {
                const offPan = enableOffsets ? (this.textOffsets.penyelenggara || { x: 0, y: 0, scale: 1 }) : { x: 0, y: 0, scale: 1 };
                ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts.penyelenggara) || this.activeFontFamily;
                const formattedSub3 = String(sub3).replace(/\s+(PIALA\b)/i, '\n$1');
                ctx.save();
                ctx.translate(offPan.x, nextBaseY + offPan.y);
                ctx.scale(offPan.scale || 1, offPan.scale || 1);
                ctx.fillStyle = this.layerColors.penyelenggara || '#64748b';
                ctx.font = `500 ${Math.max(11, Math.round(cardW * 0.029))}px sans-serif`;
                const endY = this.wrapText(ctx, formattedSub3, 0, 0, cardW - 56, Math.round(cardH * 0.026));
                ctx.restore();
                if (enableOffsets) {
                    const pPan = toCanvasPt(offPan.x, nextBaseY + endY / 2 + offPan.y);
                    const pw = (cardW - 48) * (offPan.scale || 1);
                    const ph = Math.max(32, (endY + 28)) * (offPan.scale || 1);
                    this.presetTextBoxes.penyelenggara = { x: pPan.x - pw / 2, y: pPan.y - ph / 2, w: pw, h: ph };
                }
            }
            ctx.__cbtFontOverride = prevFont;
            ctx.restore();
        },
        renderPolaroidTemplate(ctx, W, H, p, isPortrait) {
            if (this.bgPolaroidImg) {
                this.drawFullBgCover(ctx, this.bgPolaroidImg, W, H);
            } else {
                const bgGrad = ctx.createRadialGradient(W * 0.45, H * 0.42, 60, W * 0.5, H * 0.5, H * 0.72);
                bgGrad.addColorStop(0, p.primary);
                bgGrad.addColorStop(0.65, p.dark);
                bgGrad.addColorStop(1, '#081b33');
                ctx.fillStyle = bgGrad;
                ctx.fillRect(0, 0, W, H);
            }

            // 2. Sobekan kertas putih atas hanya sebagai fallback jika aset HD belum siap
            if (!this.bgPolaroidImg) {
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.22)';
                ctx.shadowBlur = 12;
                ctx.shadowOffsetY = 6;
                ctx.fillStyle = '#f8fafc';
                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.lineTo(W, 0);
                ctx.lineTo(W, 136);
                const topEdgePts = 68;
                for (let i = topEdgePts; i >= 0; i--) {
                    const tx = (W / topEdgePts) * i;
                    const jag = Math.sin(i * 1.7) * 12 + Math.cos(i * 3.9) * 8 + (i % 5 === 0 ? 11 : -4);
                    ctx.lineTo(tx, 148 + jag);
                }
                ctx.closePath();
                ctx.fill();
                ctx.restore();

                const botY = H - 118;
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.22)';
                ctx.shadowBlur = 12;
                ctx.shadowOffsetY = -5;
                ctx.fillStyle = '#f8fafc';
                ctx.beginPath();
                ctx.moveTo(0, H);
                ctx.lineTo(W, H);
                ctx.lineTo(W, botY);
                for (let i = topEdgePts; i >= 0; i--) {
                    const tx = (W / topEdgePts) * i;
                    const jag = Math.cos(i * 1.9) * 12 + Math.sin(i * 4.5) * 7 + (i % 4 === 0 ? -10 : 6);
                    ctx.lineTo(tx, botY - 8 + jag);
                }
                ctx.closePath();
                ctx.fill();
                ctx.restore();
            }

            // 4. Dekorasi titik-titik & bintang 8 sudut putih
            const drawDots = (ox, oy, cols, rows) => {
                ctx.fillStyle = 'rgba(255,255,255,0.85)';
                for (let r = 0; r < rows; r++) {
                    for (let c = 0; c < cols; c++) {
                        ctx.beginPath();
                        ctx.arc(ox + c * 22, oy + r * 22, 3.3, 0, Math.PI * 2);
                        ctx.fill();
                    }
                }
            };
            const drawStar = (cx, cy, rad) => {
                ctx.save();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 4.5;
                ctx.lineCap = 'round';
                for (let a = 0; a < 4; a++) {
                    const ang = (a * Math.PI) / 4;
                    ctx.beginPath();
                    ctx.moveTo(cx + Math.cos(ang) * rad, cy + Math.sin(ang) * rad);
                    ctx.lineTo(cx - Math.cos(ang) * rad, cy - Math.sin(ang) * rad);
                    ctx.stroke();
                }
                ctx.restore();
            };
            drawDots(W - 140, 265, 5, 5);
            drawDots(36, H - 410, 5, 5);
            drawStar(W - 155, 330, 22);
            drawStar(192, H - 355, 20);

            // 5. Pita emas blur di sisi kiri & kanan
            ctx.save();
            ctx.filter = 'blur(5px)';
            ctx.strokeStyle = '#eab308';
            ctx.lineWidth = 36;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(-25, 290);
            ctx.bezierCurveTo(185, 325, 130, 490, 25, 620);
            ctx.stroke();
            ctx.strokeStyle = '#fef08a';
            ctx.lineWidth = 13;
            ctx.beginPath();
            ctx.moveTo(-12, 305);
            ctx.bezierCurveTo(168, 335, 118, 485, 28, 600);
            ctx.stroke();

            ctx.strokeStyle = '#eab308';
            ctx.lineWidth = 38;
            ctx.beginPath();
            ctx.moveTo(W + 30, H - 380);
            ctx.bezierCurveTo(W - 220, H - 445, W - 210, H - 245, W - 55, H - 145);
            ctx.stroke();
            ctx.strokeStyle = '#fef08a';
            ctx.lineWidth = 14;
            ctx.beginPath();
            ctx.moveTo(W + 18, H - 365);
            ctx.bezierCurveTo(W - 205, H - 430, W - 195, H - 238, W - 52, H - 142);
            ctx.stroke();
            ctx.restore();

            // 6. Headline tebal miring "SELAMAT SUKSES" dengan outline putih tebal (auto-fit)
            const polHeadY = isPortrait ? 132 : 110;
            this.applyTextOffset(ctx, 'headline', W / 2, polHeadY - 22, 820, 96, () => {
                ctx.save();
                ctx.translate(W / 2, polHeadY);
                ctx.transform(1, 0, -0.15, 1, 0, 0);
                ctx.textAlign = 'center';
                const headline = (this.form.headline || 'SELAMAT SUKSES').toUpperCase();
                let headlineSize = 90;
                ctx.font = `900 ${headlineSize}px "Arial Black", Impact, sans-serif`;
                while (headlineSize > 52 && ctx.measureText(headline).width > W - 120) {
                    headlineSize -= 4;
                    ctx.font = `900 ${headlineSize}px "Arial Black", Impact, sans-serif`;
                }
                ctx.lineJoin = 'round';
                ctx.miterLimit = 2;
                ctx.shadowColor = 'rgba(0,0,0,0.16)';
                ctx.shadowBlur = 14;
                ctx.shadowOffsetY = 6;
                ctx.lineWidth = Math.round(headlineSize * 0.24);
                ctx.strokeStyle = '#ffffff';
                ctx.strokeText(headline, 0, 0);
                ctx.shadowColor = 'transparent';
                ctx.fillStyle = '#09090b';
                ctx.fillText(headline, 0, 0);
                ctx.restore();
            });

            // 7. Mode PODIUM (Juara 1, 2, 3 sekaligus) vs Mode 1 SISWA
            if (this.polaroidMode === 'podium') {
                const sideW = isPortrait ? 316 : 276;
                const sideH = isPortrait ? 430 : 340;
                const sidePad = 16;
                const sidePhotoH = isPortrait ? 286 : 216;
                const sideY = isPortrait ? 730 : 580;

                // Juara 2 (Kiri - Perak)
                this.drawPolaroidCard(ctx, {
                    cx: isPortrait ? 215 : 225,
                    cy: sideY,
                    angle: -0.09,
                    cardW: sideW,
                    cardH: sideH,
                    photoPad: sidePad,
                    photoH: sidePhotoH,
                    img: this.podiumImgs[2],
                    title: this.podium[2].nama,
                    sub1: this.podium[2].sub,
                    useUserPan: false,
                });
                this.drawMedal3D(ctx, isPortrait ? 132 : 148, sideY - sideH / 2 + 26, 0.56, 'silver', '2');

                // Juara 3 (Kanan - Perunggu)
                this.drawPolaroidCard(ctx, {
                    cx: isPortrait ? W - 215 : W - 225,
                    cy: sideY + 14,
                    angle: 0.09,
                    cardW: sideW,
                    cardH: sideH,
                    photoPad: sidePad,
                    photoH: sidePhotoH,
                    img: this.podiumImgs[3],
                    title: this.podium[3].nama,
                    sub1: this.podium[3].sub,
                    useUserPan: false,
                });
                this.drawMedal3D(ctx, isPortrait ? W - 132 : W - 148, sideY - sideH / 2 + 40, 0.56, 'bronze', '3');

                // Juara 1 (Tengah Depan - Emas, paling besar)
                const mainW = isPortrait ? 410 : 344;
                const mainH = isPortrait ? 556 : 426;
                const mainY = isPortrait ? 580 : 464;
                this.drawPolaroidCard(ctx, {
                    cx: W / 2,
                    cy: mainY,
                    angle: 0.015,
                    cardW: mainW,
                    cardH: mainH,
                    photoPad: 20,
                    photoH: isPortrait ? 378 : 276,
                    img: this.podiumImgs[1] || this.studentImg,
                    title: this.podium[1].nama,
                    sub1: this.podium[1].sub,
                    useUserPan: !this.podiumImgs[1] && !!this.studentImg,
                    enableOffsets: true,
                });
                this.drawMedal3D(ctx, W / 2 + mainW / 2 - 14, mainY - mainH / 2 + 26, 0.68, 'gold', '1');
            } else {
                // Mode 1 Siswa (Polaroid Besar + urutan baku 5 baris)
                const subRank = (this.form.peringkat || '').toUpperCase();
                const subLomba = (this.form.nama_lomba || '').toUpperCase();
                const subPenyelenggara = `${this.form.penyelenggara || this.form.kategori}${this.form.tingkat ? ' (' + this.form.tingkat + ')' : ''}`;
                this.drawPolaroidCard(ctx, {
                    cx: W / 2,
                    cy: isPortrait ? 656 : 514,
                    angle: 0.048,
                    cardW: isPortrait ? 556 : 460,
                    cardH: isPortrait ? 752 : 560,
                    photoPad: 28,
                    photoH: isPortrait ? 470 : 332,
                    img: this.studentImg,
                    title: this.form.nama,
                    kelasText: this.form.kelas || '',
                    sub1: subRank,
                    sub2: subLomba,
                    sub3: subPenyelenggara,
                    useUserPan: true,
                    enableOffsets: true,
                });

                const rankMatch = (this.form.peringkat || '').match(/\d+/);
                const medalBig = rankMatch ? rankMatch[0] : (this.form.peringkat || '★').slice(0, 4).toUpperCase();
                const medalTier = this.detectMedalTier(this.form.peringkat);
                this.drawMedal3D(ctx, isPortrait ? W / 2 + 318 : W / 2 + 275, isPortrait ? 452 : 362, 0.9, medalTier, medalBig);
            }

            // 9. Piala Emas 3D Glossy (menempel tepi kiri bawah polaroid di mode 1 siswa)
            if (this.polaroidMode === 'single') {
                const trX = isPortrait ? 200 : 208;
                const trY = isPortrait ? 830 : 664;
                ctx.save();
                ctx.translate(trX, trY);
                ctx.scale(0.92, 0.92);
                ctx.rotate(-0.22);

                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.46)';
                ctx.shadowBlur = 24;
                ctx.shadowOffsetY = 12;

                const handleGrad = ctx.createLinearGradient(-100, -55, 100, 25);
                handleGrad.addColorStop(0, '#a16207');
                handleGrad.addColorStop(0.3, '#fef08a');
                handleGrad.addColorStop(0.5, '#eab308');
                handleGrad.addColorStop(0.7, '#fef9c3');
                handleGrad.addColorStop(1, '#78350f');
                ctx.strokeStyle = handleGrad;
                ctx.lineWidth = 17;
                ctx.lineCap = 'round';
                ctx.beginPath(); ctx.arc(-62, -20, 38, Math.PI * 0.48, Math.PI * 1.46); ctx.stroke();
                ctx.beginPath(); ctx.arc(62, -20, 38, Math.PI * 1.54, Math.PI * 0.52); ctx.stroke();

                ctx.strokeStyle = 'rgba(255,255,255,0.55)';
                ctx.lineWidth = 4;
                ctx.beginPath(); ctx.arc(-62, -20, 42, Math.PI * 0.6, Math.PI * 1.38); ctx.stroke();
                ctx.beginPath(); ctx.arc(62, -20, 42, Math.PI * 1.62, Math.PI * 0.4); ctx.stroke();

                const cupGrad = ctx.createLinearGradient(-66, 0, 66, 0);
                cupGrad.addColorStop(0, '#713f12');
                cupGrad.addColorStop(0.18, '#d97706');
                cupGrad.addColorStop(0.36, '#fffbeb');
                cupGrad.addColorStop(0.52, '#facc15');
                cupGrad.addColorStop(0.76, '#ca8a04');
                cupGrad.addColorStop(0.92, '#78350f');
                cupGrad.addColorStop(1, '#451a03');

                ctx.fillStyle = cupGrad;
                ctx.beginPath();
                ctx.moveTo(-66, -74);
                ctx.lineTo(66, -74);
                ctx.bezierCurveTo(64, 24, 34, 46, 0, 50);
                ctx.bezierCurveTo(-34, 46, -64, 24, -66, -74);
                ctx.closePath();
                ctx.fill();

                ctx.fillStyle = '#fde047';
                ctx.beginPath();
                ctx.ellipse(0, -74, 66, 12, 0, 0, Math.PI * 2);
                ctx.fill();
                const bowlIn = ctx.createLinearGradient(-56, -80, 56, -68);
                bowlIn.addColorStop(0, '#451a03');
                bowlIn.addColorStop(0.5, '#92400e');
                bowlIn.addColorStop(1, '#451a03');
                ctx.fillStyle = bowlIn;
                ctx.beginPath();
                ctx.ellipse(0, -74, 56, 7.5, 0, 0, Math.PI * 2);
                ctx.fill();

                ctx.save();
                ctx.fillStyle = 'rgba(255,255,255,0.42)';
                ctx.beginPath();
                ctx.moveTo(-26, -62);
                ctx.quadraticCurveTo(-22, -4, -10, 32);
                ctx.quadraticCurveTo(-2, 34, -2, 30);
                ctx.quadraticCurveTo(-12, -4, -14, -62);
                ctx.closePath();
                ctx.fill();
                ctx.restore();

                ctx.fillStyle = cupGrad;
                ctx.beginPath();
                ctx.roundRect ? ctx.roundRect(-16, 46, 32, 30, 4) : ctx.rect(-16, 46, 32, 30);
                ctx.fill();
                ctx.fillStyle = '#fef08a';
                ctx.beginPath();
                ctx.ellipse(0, 54, 23, 6, 0, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = cupGrad;
                ctx.beginPath();
                ctx.ellipse(0, 82, 48, 12, 0, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillRect(-48, 72, 96, 12);

                const baseGrad = ctx.createLinearGradient(-56, 88, 56, 146);
                baseGrad.addColorStop(0, '#334155');
                baseGrad.addColorStop(0.28, '#0f172a');
                baseGrad.addColorStop(0.7, '#020617');
                baseGrad.addColorStop(1, '#1e293b');
                ctx.fillStyle = baseGrad;
                this.roundRectPath(ctx, -56, 88, 112, 58, 6);
                ctx.fill();
                ctx.fillStyle = 'rgba(255,255,255,0.22)';
                ctx.fillRect(-52, 90, 104, 3);
                const plateGrad = ctx.createLinearGradient(-46, 0, 46, 0);
                plateGrad.addColorStop(0, '#92400e');
                plateGrad.addColorStop(0.35, '#fef08a');
                plateGrad.addColorStop(0.65, '#f59e0b');
                plateGrad.addColorStop(1, '#78350f');
                ctx.fillStyle = plateGrad;
                this.roundRectPath(ctx, -38, 106, 76, 24, 4);
                ctx.fill();
                ctx.restore();
                ctx.restore();
            }

            // 10. Kalimat Ucapan Apresiasi
            const ucapY = isPortrait ? H - 208 : H - 182;
            this.applyTextOffset(ctx, 'info', W / 2, ucapY + 12, W - 160, 100, () => {
                ctx.fillStyle = '#ffffff';
                ctx.textAlign = 'center';
                ctx.font = '500 30px sans-serif';
                this.wrapText(
                    ctx,
                    this.form.ucapan || 'Selamat dan sukses atas pencapaian gemilang yang telah diraih. Semoga terus berprestasi dan menginspirasi',
                    W / 2,
                    ucapY,
                    W - 140,
                    40
                );
            });

            // 11. Footer digambar terpusat lewat drawFooterBar() di render()
        },
        drawFooterBar(ctx, W, H, isLight, defaultIconBg) {
            const contacts = [];
            if (this.form.school_phone) contacts.push({ type: 'phone', icon: '☎', text: this.form.school_phone });
            if (this.form.school_social) contacts.push({ type: 'instagram', icon: '', text: this.form.school_social });
            if (this.form.school_website) contacts.push({ type: 'website', icon: '⊕', text: this.form.school_website });
            if (contacts.length === 0 && this.form.school_name) contacts.push({ type: 'star', icon: '★', text: this.form.school_name });
            if (contacts.length === 0) return;

            const footY = this.template === 'polaroid' ? H - 38 : H - 54;
            const slotW = W / Math.max(1, contacts.length);
            const footerTextColor = this.layerColors.footer || (isLight ? '#0f172a' : '#f8fafc');
            const footerIconBg = this.layerColors.footer || defaultIconBg || '#0f172a';
            const prevFooterFont = ctx.__cbtFontOverride;
            const offFooter = this.textOffsets.footer || { x: 0, y: 0, scale: 1 };
            const fcx = W / 2 + (offFooter.x || 0);
            const fcy = footY + (offFooter.y || 0);
            const fsc = offFooter.scale || 1;
            const fw = (W - 80) * fsc;
            const fh = 58 * fsc;
            this.presetTextBoxes.footer = { x: fcx - fw / 2, y: fcy - fh / 2, w: fw, h: fh };

            ctx.__cbtFontOverride = this.resolveFontFamily(this.layerFonts.footer) || this.activeFontFamily;
            ctx.save();
            ctx.translate(fcx, fcy);
            ctx.scale(fsc, fsc);
            ctx.translate(-W / 2, -footY);

            if (!isLight) {
                const footGrad = ctx.createLinearGradient(0, H - 102, 0, H);
                footGrad.addColorStop(0, 'rgba(0,0,0,0)');
                footGrad.addColorStop(1, 'rgba(0,0,0,0.48)');
                ctx.fillStyle = footGrad;
                ctx.fillRect(0, H - 102, W, 102);
            }

            ctx.textBaseline = 'middle';
            const safePad = 56;
            const usableW = W - safePad * 2;
            const iconR = 17;
            const iconTextGap = 10;
            const minItemGap = 32;

            // Auto-fit ukuran font agar seluruh item muat rapi dengan margin kiri & kanan seimbang
            let fSize = 22;
            const measureItems = (sz) => {
                ctx.font = `600 ${sz}px sans-serif`;
                return contacts.map((c) => {
                    const textW = ctx.measureText(c.text).width;
                    return { ...c, textW, itemW: iconR * 2 + iconTextGap + textW };
                });
            };
            let measured = measureItems(fSize);
            let sumW = measured.reduce((acc, it) => acc + it.itemW, 0);
            while (fSize > 15 && sumW + minItemGap * Math.max(0, measured.length - 1) > usableW) {
                fSize -= 1;
                measured = measureItems(fSize);
                sumW = measured.reduce((acc, it) => acc + it.itemW, 0);
            }

            const gapCount = Math.max(0, measured.length - 1);
            const itemGap = gapCount > 0 ? Math.max(minItemGap, (usableW - sumW) / gapCount) : 0;
            let cursorX = gapCount > 0 ? safePad : (W - sumW) / 2;

            measured.forEach((c) => {
                const iconCx = cursorX + iconR;

                // Lingkaran ikon
                ctx.fillStyle = footerIconBg;
                ctx.beginPath();
                ctx.arc(iconCx, footY, iconR, 0, Math.PI * 2);
                ctx.fill();

                if (c.type === 'instagram') {
                    ctx.save();
                    ctx.strokeStyle = '#ffffff';
                    ctx.fillStyle = '#ffffff';
                    ctx.lineWidth = 2;
                    this.roundRectPath(ctx, iconCx - 8, footY - 8, 16, 16, 4.5);
                    ctx.stroke();
                    ctx.beginPath();
                    ctx.arc(iconCx, footY, 3.8, 0, Math.PI * 2);
                    ctx.stroke();
                    ctx.beginPath();
                    ctx.arc(iconCx + 4.4, footY - 4.4, 1.2, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                } else if (c.type === 'website') {
                    ctx.save();
                    ctx.strokeStyle = '#ffffff';
                    ctx.lineWidth = 1.8;
                    ctx.beginPath();
                    ctx.arc(iconCx, footY, 8.2, 0, Math.PI * 2);
                    ctx.stroke();
                    ctx.beginPath();
                    ctx.ellipse(iconCx, footY, 3.8, 8.2, 0, 0, Math.PI * 2);
                    ctx.stroke();
                    ctx.beginPath();
                    ctx.moveTo(iconCx - 8.2, footY);
                    ctx.lineTo(iconCx + 8.2, footY);
                    ctx.stroke();
                    ctx.restore();
                } else {
                    ctx.fillStyle = '#ffffff';
                    ctx.textAlign = 'center';
                    ctx.font = 'bold 17px sans-serif';
                    ctx.fillText(c.icon, iconCx, footY + 1);
                }

                // Teks kontak
                ctx.fillStyle = footerTextColor;
                ctx.textAlign = 'left';
                ctx.font = `600 ${fSize}px sans-serif`;
                ctx.fillText(c.text, cursorX + iconR * 2 + iconTextGap, footY + 0.5);

                cursorX += c.itemW + itemGap;
            });
            ctx.textBaseline = 'alphabetic';
            ctx.restore();
            ctx.__cbtFontOverride = prevFooterFont;
        },
        async previewBatchItem(item) {
            if (!item) return;
            this.form.nama = item.nama || '';
            this.form.kelas = item.kelas || '';
            this.form.peringkat = item.peringkat || '';
            this.form.nama_lomba = item.nama_lomba || '';
            this.form.kategori = item.kategori || '';
            this.form.tingkat = item.tingkat || '';
            this.form.penyelenggara = item.penyelenggara || '';
            this.form.tahun_pelajaran = item.tahun_pelajaran || this.form.tahun_pelajaran;
            if (item.photo_url) {
                try {
                    this.studentImg = await this.loadImage(item.photo_url);
                } catch {
                    this.studentImg = null;
                }
            } else {
                this.studentImg = null;
            }
            this.render();
        },
        async downloadBatchZip() {
            if (!this.batchItems.length || !this.batchZipUrl || this.batchRunning) return;
            const canvas = this.$refs.canvas;
            if (!canvas) return;

            this.batchRunning = true;
            this.batchError = '';
            this.batchProgress = 0;

            const backupForm = { ...this.form };
            const backupImg = this.studentImg;
            const mime = this.batchFormat === 'png' ? 'image/png' : 'image/jpeg';
            const ext = this.batchFormat === 'png' ? 'png' : 'jpg';
            const renderedItems = [];

            try {
                for (let i = 0; i < this.batchItems.length; i++) {
                    const item = this.batchItems[i];
                    this.batchStatus = `Render ${i + 1}/${this.batchItems.length}...`;
                    this.batchProgress = Math.round(((i + 1) / this.batchItems.length) * 75);

                    this.form.nama = item.nama || '';
                    this.form.kelas = item.kelas || '';
                    this.form.peringkat = item.peringkat || '';
                    this.form.nama_lomba = item.nama_lomba || '';
                    this.form.kategori = item.kategori || '';
                    this.form.tingkat = item.tingkat || '';
                    this.form.penyelenggara = item.penyelenggara || '';
                    this.form.tahun_pelajaran = item.tahun_pelajaran || backupForm.tahun_pelajaran;

                    if (item.photo_url) {
                        try {
                            this.studentImg = await this.loadImage(item.photo_url);
                        } catch {
                            this.studentImg = null;
                        }
                    } else {
                        this.studentImg = null;
                    }

                    this.render();
                    await new Promise((r) => setTimeout(r, 30));

                    const safeName = `${String(i + 1).padStart(2, '0')}_${(item.nama || 'siswa')}_${(item.peringkat || 'prestasi')}`
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '_')
                        .replace(/^_+|_+$/g, '');

                    renderedItems.push({
                        filename: `${safeName}.${ext}`,
                        data_url: canvas.toDataURL(mime, 0.92),
                    });
                }

                this.batchStatus = 'Mengemas ZIP...';
                this.batchProgress = 90;

                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const resp = await fetch(this.batchZipUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/zip, application/json',
                    },
                    body: JSON.stringify({
                        format: this.batchFormat,
                        items: renderedItems,
                    }),
                });

                if (!resp.ok) {
                    let errMsg = 'Gagal mengemas arsip ZIP.';
                    try {
                        const data = await resp.json();
                        errMsg = data.message || errMsg;
                    } catch {}
                    throw new Error(errMsg);
                }

                const blob = await resp.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `Flyer_Prestasi_Batch_${this.batchItems.length}.zip`;
                link.click();
                setTimeout(() => URL.revokeObjectURL(url), 1500);
                this.batchProgress = 100;
            } catch (err) {
                this.batchError = err?.message || 'Terjadi kesalahan saat generate ZIP.';
            } finally {
                this.form = backupForm;
                this.studentImg = backupImg;
                this.render();
                this.batchRunning = false;
                this.batchStatus = '';
            }
        },
        download(format) {
            const canvas = this.$refs.canvas;
            if (!canvas) return;
            const mime = format === 'png' ? 'image/png' : 'image/jpeg';
            const ext = format === 'png' ? 'png' : 'jpg';
            const safeName = (this.form.nama || 'prestasi').toLowerCase().replace(/[^a-z0-9]+/g, '_');
            const link = document.createElement('a');
            link.download = `flyer_${safeName}_${this.ratio}.${ext}`;
            link.href = canvas.toDataURL(mime, 0.95);
            link.click();
        },
    };
}
</script>
@endsection
