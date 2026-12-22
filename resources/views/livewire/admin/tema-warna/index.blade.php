<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Pengaturan Tema Warna</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                Pilih palet warna utama yang berlaku untuk seluruh portal (Admin, Guru, Pengawas, Siswa, Wali Kelas, &amp; halaman Login).
            </p>
        </div>
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            class="px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-bold transition shadow-xs cursor-pointer disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="save">Terapkan Tema Warna</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>

    <!-- Pilihan Tema Warna -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach ($themes as $key => $theme)
            @php
                $isSelected = $activeTheme === $key;
                $isSaved = $savedTheme === $key;
            @endphp
            <button
                type="button"
                wire:click="selectTheme('{{ $key }}')"
                class="text-left rounded-2xl bg-white dark:bg-neutral-900 border-2 p-5 transition cursor-pointer shadow-xs hover:shadow-md flex flex-col gap-4 {{ $isSelected ? 'ring-2 ring-offset-2' : 'border-neutral-200 dark:border-neutral-800' }}"
                style="{{ $isSelected ? 'border-color: '.$theme['primary']['600'].'; --tw-ring-color: '.$theme['primary']['300'].';' : '' }}"
            >
                <div class="flex items-start justify-between gap-3 w-full">
                    <div>
                        <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                            <span>{{ $theme['name'] }}</span>
                            @if ($isSaved)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Aktif
                                </span>
                            @endif
                        </h2>
                        <p class="text-xs text-neutral-500 mt-0.5">{{ $theme['subtitle'] }}</p>
                    </div>
                    <span
                        class="w-7 h-7 rounded-full border-2 shrink-0 flex items-center justify-center"
                        style="border-color: {{ $isSelected ? $theme['primary']['600'] : '#cbd5e1' }}; background-color: {{ $isSelected ? $theme['primary']['600'] : 'transparent' }};"
                    >
                        @if ($isSelected)
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        @endif
                    </span>
                </div>

                <!-- Swatch Warna -->
                <div class="flex items-center gap-1.5 w-full">
                    @foreach (['100', '300', '500', '600', '700', '900'] as $shade)
                        <div class="h-8 flex-1 rounded-lg" style="background-color: {{ $theme['primary'][$shade] }};"></div>
                    @endforeach
                </div>

                <!-- Mini UI Preview -->
                <div class="rounded-xl p-3 border border-neutral-100 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/50 space-y-2 w-full">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: {{ $theme['primary']['100'] }}; color: {{ $theme['primary']['800'] }};">
                            Badge Status
                        </span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold text-white" style="background-color: {{ $theme['accent']['600'] }};">
                            Aksen
                        </span>
                    </div>
                    <div class="h-7 rounded-lg text-[11px] font-bold text-white flex items-center justify-center" style="background-color: {{ $theme['primary']['700'] }};">
                        Tombol Utama
                    </div>
                </div>
            </button>
        @endforeach
    </div>

    <!-- Info Box -->
    <div class="rounded-2xl bg-neutral-50 dark:bg-neutral-900/60 border border-neutral-200 dark:border-neutral-800 p-4 text-xs text-neutral-600 dark:text-neutral-300">
        <strong>Catatan:</strong> Perubahan tema warna tersimpan langsung di database dan berlaku otomatis untuk seluruh pengguna (tanpa perlu rebuild CSS). Setelah klik <strong>Terapkan Tema Warna</strong>, silakan refresh browser (<code>Ctrl + F5</code>) bila warna di tab lain belum berubah.
    </div>
</div>
