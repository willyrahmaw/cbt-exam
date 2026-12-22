<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Tampilan Login</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Atur identitas sekolah di atas form login, logo, gambar sampul, serta latar belakang (gambar atau teks looping penuh halaman).
            </p>
        </div>
        <div class="flex items-center gap-2.5">
            <a
                href="{{ route('login') }}"
                target="_blank"
                class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 text-xs font-semibold transition"
            >
                Buka Halaman Login &nearr;
            </a>
            <button
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                class="px-4 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold transition shadow-xs cursor-pointer disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="save">Simpan Tampilan</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Form Pengaturan (Kiri) -->
        <div class="xl:col-span-6 space-y-5">
            <!-- Identitas Sekolah di Atas Form Login -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-neutral-900 dark:text-white">Header Identitas Sekolah</h2>
                        <p class="text-xs text-neutral-500">Tampil tepat di atas formulir login. Kosongkan nama/alamat untuk mengikuti Pengaturan CBT.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 cursor-pointer shrink-0">
                        <input type="checkbox" wire:model.live="show_school_header" class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4" />
                        <span>Tampilkan</span>
                    </label>
                </div>

                <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/40 cursor-pointer">
                    <div>
                        <span class="block text-xs font-bold text-neutral-800 dark:text-neutral-100">Tampilkan Akun Demo &amp; Login Cepat</span>
                        <span class="block text-[11px] text-neutral-500">Matikan agar halaman login tampil ringkas &amp; siap pakai untuk produksi.</span>
                    </div>
                    <input type="checkbox" wire:model.live="show_demo_accounts" class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4 shrink-0" />
                </label>

                <div class="grid grid-cols-1 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama Sekolah (Opsional Override)</label>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="school_name"
                            placeholder="{{ $preview['school_name'] }}"
                            class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
                        />
                        @error('school_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Alamat Sekolah (Opsional Override)</label>
                        <textarea
                            rows="2"
                            wire:model.live.debounce.300ms="school_address"
                            placeholder="{{ $preview['school_address'] ?: 'Jl. Pendidikan No. 1...' }}"
                            class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
                        ></textarea>
                        @error('school_address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Visi Sekolah (Opsional)</label>
                        <textarea
                            rows="2"
                            wire:model.live.debounce.300ms="school_vision"
                            placeholder="Contoh: Terwujudnya lulusan yang unggul, berkarakter, dan berwawasan lingkungan."
                            class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
                        ></textarea>
                        @error('school_vision') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Upload Logo & Gambar Cover -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">Logo &amp; Panel Kiri Halaman Login</h2>

                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama CBT / Aplikasi</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="app_title"
                        placeholder="Contoh: Ekosistem CBT Espero"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
                    />
                    @error('app_title') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">Mode Tampilan Panel Kiri</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition {{ $cover_mode === 'cover' ? 'border-primary bg-primary-50/60 dark:bg-primary-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                            <input type="radio" wire:model.live="cover_mode" value="cover" class="text-primary focus:ring-primary" />
                            <span class="text-xs font-bold">Foto Sampul Penuh</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition {{ $cover_mode === 'logo' ? 'border-primary bg-primary-50/60 dark:bg-primary-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                            <input type="radio" wire:model.live="cover_mode" value="logo" class="text-primary focus:ring-primary" />
                            <span class="text-xs font-bold">Logo Tengah Elegan</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Logo Sekolah (Atas Form)</label>
                        <input type="file" wire:model="logoUpload" accept="image/*" class="w-full text-xs text-neutral-600 border border-neutral-300 dark:border-neutral-700 rounded-xl p-2 bg-white dark:bg-neutral-800" />
                        @error('logoUpload') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                        @if ($logoPath)
                            <button type="button" wire:click="resetImage('logo')" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Hapus logo khusus (pakai default)</button>
                        @endif
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Gambar Sampul Sisi Kiri</label>
                        <input type="file" wire:model="coverUpload" accept="image/*" class="w-full text-xs text-neutral-600 border border-neutral-300 dark:border-neutral-700 rounded-xl p-2 bg-white dark:bg-neutral-800" />
                        @error('coverUpload') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                        @if ($coverPath)
                            <button type="button" wire:click="resetImage('cover')" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Reset ke gambar bawaan</button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Background Halaman Login -->
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4 shadow-xs">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white">Background Halaman Login</h2>
                    <p class="text-xs text-neutral-500">Pilih latar berupa gambar atau teks yang di-loop memenuhi seluruh halaman.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $bg_mode === 'image' ? 'border-primary bg-primary-50/60 dark:bg-primary-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                        <input type="radio" wire:model.live="bg_mode" value="image" class="text-primary focus:ring-primary" />
                        <span class="text-xs font-bold">Gambar Background</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $bg_mode === 'text' ? 'border-primary bg-primary-50/60 dark:bg-primary-950/30' : 'border-neutral-200 dark:border-neutral-700' }}">
                        <input type="radio" wire:model.live="bg_mode" value="text" class="text-primary focus:ring-primary" />
                        <span class="text-xs font-bold">Teks Looping Penuh</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Warna Dasar Latar</label>
                        <div class="flex items-center gap-2">
                            <input type="color" wire:model.live="bg_color" class="h-9 w-12 rounded-lg border border-neutral-300 cursor-pointer" />
                            <input type="text" wire:model.live="bg_color" class="flex-1 px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs font-mono" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Transparansi Background ({{ $bg_opacity }}%)</label>
                        <input type="range" min="5" max="100" wire:model.live="bg_opacity" class="w-full accent-primary mt-2" />
                    </div>
                </div>

                @if ($bg_mode === 'image')
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Upload Gambar Background</label>
                        <input type="file" wire:model="bgImageUpload" accept="image/*" class="w-full text-xs text-neutral-600 border border-neutral-300 dark:border-neutral-700 rounded-xl p-2 bg-white dark:bg-neutral-800" />
                        @error('bgImageUpload') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                        @if ($bgImagePath)
                            <button type="button" wire:click="resetImage('bg')" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Reset ke doodle bawaan</button>
                        @endif
                    </div>
                @else
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Teks yang Di-loop</label>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="bg_text"
                                placeholder="Contoh: SMP NEGERI 2 WONOSARI"
                                class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-semibold"
                            />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Warna Teks</label>
                                <input type="color" wire:model.live="bg_text_color" class="h-9 w-full rounded-lg border border-neutral-300 cursor-pointer" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Ukuran ({{ $bg_text_size }}px)</label>
                                <input type="range" min="10" max="64" wire:model.live="bg_text_size" class="w-full accent-primary mt-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Sudut ({{ $bg_text_rotate }}&deg;)</label>
                                <input type="range" min="-45" max="45" wire:model.live="bg_text_rotate" class="w-full accent-primary mt-2" />
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Pratinjau Langsung (Kanan) -->
        <div class="xl:col-span-6 space-y-2 xl:sticky xl:top-24">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-500">Pratinjau Langsung Halaman Login</span>
                <span class="text-[11px] text-neutral-400">Simpan untuk menerapkan ke /login</span>
            </div>

            @php
                $previewBgSvg = \App\Services\LoginPageSettingsService::buildLoopingTextSvgUri(
                    $bg_text !== '' ? $bg_text : ($school_name !== '' ? $school_name : $preview['school_name']),
                    $bg_text_color,
                    $bg_text_size,
                    $bg_text_rotate
                );
                $previewBgImageUrl = $bgImageUpload
                    ? $bgImageUpload->temporaryUrl()
                    : $preview['bg_image_url'];
                $previewCoverUrl = $coverUpload
                    ? $coverUpload->temporaryUrl()
                    : $preview['cover_url'];
                $previewLogoUrl = $logoUpload
                    ? $logoUpload->temporaryUrl()
                    : $preview['logo_url'];
            @endphp

            <div
                class="relative rounded-2xl border border-neutral-300 dark:border-neutral-700 overflow-hidden shadow-lg min-h-[430px] p-6 flex items-center justify-center"
                style="background-color: {{ $bg_color }};"
            >
                @if ($bg_mode === 'text')
                    @php
                        $loopText = trim($bg_text !== '' ? $bg_text : ($school_name !== '' ? $school_name : $preview['school_name']));
                    @endphp
                    <div
                        class="absolute inset-0 overflow-hidden pointer-events-none select-none"
                        style="opacity: {{ $bg_opacity / 100 }};"
                    >
                        <div
                            class="absolute -inset-[60%] flex flex-wrap items-center justify-center content-center gap-x-2.5 gap-y-1"
                            style="transform: rotate({{ $bg_text_rotate }}deg);"
                        >
                            @for ($i = 0; $i < 220; $i++)
                                <span
                                    class="font-bold tracking-wide whitespace-nowrap leading-tight uppercase"
                                    style="color: {{ $bg_text_color }}; font-size: {{ max(9, (int) round($bg_text_size * 0.72)) }}px;"
                                >{{ $loopText }}</span>
                            @endfor
                        </div>
                    </div>
                @else
                    <div
                        class="absolute inset-0 {{ $bgImagePath || $bgImageUpload ? 'bg-cover bg-center' : 'bg-repeat bg-center' }} pointer-events-none"
                        style="background-image: url('{{ $previewBgImageUrl }}'); {{ $bgImagePath || $bgImageUpload ? '' : 'background-size: 360px auto;' }} opacity: {{ $bg_opacity / 100 }};"
                    ></div>
                @endif

                <div class="relative z-10 w-full max-w-xl rounded-2xl bg-white shadow-xl border border-neutral-200 overflow-hidden grid grid-cols-12">
                    @if ($cover_mode === 'logo')
                        <div class="hidden sm:flex col-span-5 relative min-h-[320px] flex-col items-center justify-center text-center p-5 text-white bg-gradient-to-br from-primary-700 via-primary-800 to-primary-950">
                            <img src="{{ $previewCoverUrl }}" alt="Logo" class="h-28 w-28 object-contain drop-shadow-lg mb-3" />
                            <p class="text-xs font-black tracking-tight leading-snug">
                                {{ $app_title !== '' ? $app_title : $preview['app_title'] }}
                            </p>
                            <p class="text-[10px] text-white/75 mt-1">
                                {{ $school_name !== '' ? $school_name : $preview['school_name'] }}
                            </p>
                            @if (trim($school_vision) !== '')
                                <p class="text-[9.5px] italic text-white/85 mt-2 leading-relaxed">
                                    &ldquo;{{ trim($school_vision) }}&rdquo;
                                </p>
                            @endif
                        </div>
                    @else
                        <div class="hidden sm:block col-span-5 relative bg-neutral-900 min-h-[320px]">
                            <img src="{{ $previewCoverUrl }}" alt="Cover" class="absolute inset-0 w-full h-full object-cover" />
                            <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/80 via-transparent to-transparent"></div>
                        </div>
                    @endif
                    <div class="col-span-12 sm:col-span-7 p-5 space-y-3 bg-white text-neutral-900">
                        @if ($show_school_header && $cover_mode !== 'logo')
                            <div class="flex flex-col items-center text-center pb-3 border-b border-neutral-100">
                                @if ($previewLogoUrl)
                                    <img src="{{ $previewLogoUrl }}" alt="Logo" class="h-11 w-11 object-contain mb-1.5" />
                                @endif
                                <p class="text-xs font-black uppercase tracking-tight text-neutral-900">
                                    {{ $school_name !== '' ? $school_name : $preview['school_name'] }}
                                </p>
                                <p class="text-[10px] text-neutral-500 leading-tight mt-0.5">
                                    {{ $school_address !== '' ? $school_address : ($preview['school_address'] ?: 'Alamat sekolah') }}
                                </p>
                            </div>
                        @endif
                        <div class="space-y-2">
                            <p class="text-sm font-black text-neutral-900">Masuk ke Akun</p>
                            <div class="h-8 rounded-md border border-neutral-200 bg-neutral-50"></div>
                            <div class="h-8 rounded-md border border-neutral-200 bg-neutral-50"></div>
                            <div class="h-9 rounded-lg bg-primary text-white text-xs font-semibold flex items-center justify-center">
                                Masuk ke Sistem
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
