<!-- Drawer Kustomisasi Tampilan Sidebar, Navbar & Tema -->
<div
    x-show="customizerOpen"
    @keydown.escape.window="customizerOpen = false"
    class="no-print fixed inset-0 z-[70] overflow-hidden"
    style="display: none;"
    aria-labelledby="ui-customizer-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        x-show="customizerOpen"
        x-transition:enter="transition-opacity ease-out duration-250"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="customizerOpen = false"
        class="fixed inset-0 bg-neutral-950/50 backdrop-blur-xs"
    ></div>

    <!-- Panel Slide Over Kanan -->
    <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
        <div
            x-show="customizerOpen"
            x-transition:enter="transform transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="w-screen max-w-sm bg-white/95 dark:bg-neutral-900/95 backdrop-blur-xl border-l border-neutral-200/80 dark:border-neutral-800 shadow-2xl flex flex-col rounded-l-3xl overflow-hidden"
        >
            <!-- Header Drawer -->
            <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-primary-50 dark:bg-primary-950/60 text-primary flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="ui-customizer-title" class="text-sm font-bold text-neutral-900 dark:text-white">
                            Kustomisasi Tampilan
                        </h2>
                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                            Atur gaya sidebar, navbar &amp; tema secara langsung
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="customizerOpen = false"
                    class="p-1.5 rounded-xl text-neutral-400 hover:text-neutral-800 dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
                    aria-label="Tutup Customizer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Konten Pengaturan -->
            <div class="flex-1 overflow-y-auto p-5 space-y-6 cbt-custom-scrollbar">
                <!-- 1. GAYA SIDEBAR -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                            Gaya Sidebar (Desktop)
                        </span>
                        <span
                            class="text-[10.5px] font-semibold px-2 py-0.5 rounded-full bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300"
                            x-text="sidebarMode === 'floating' ? 'Floating' : 'Tetap'"
                        ></span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <!-- Opsi Floating -->
                        <button
                            type="button"
                            @click="setSidebarMode('floating')"
                            :class="sidebarMode === 'floating'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 hover:border-neutral-300 dark:hover:border-neutral-700'"
                            class="p-3 rounded-2xl border-2 text-left transition cursor-pointer group"
                        >
                            <!-- Wireframe Preview Floating -->
                            <div class="h-16 rounded-xl bg-neutral-200/70 dark:bg-neutral-950 p-1.5 flex gap-1.5 mb-2.5">
                                <div class="w-5 h-full rounded-lg bg-white dark:bg-neutral-800 shadow-xs border border-neutral-200/80 dark:border-neutral-700 p-1 flex flex-col gap-1">
                                    <div class="w-full h-1.5 rounded-sm bg-primary"></div>
                                    <div class="w-3/4 h-1 rounded-sm bg-neutral-300 dark:bg-neutral-600"></div>
                                    <div class="w-full h-1 rounded-sm bg-neutral-300 dark:bg-neutral-600"></div>
                                </div>
                                <div class="flex-1 flex flex-col gap-1.5">
                                    <div class="h-2.5 rounded-md bg-white/90 dark:bg-neutral-800 border border-neutral-200/70 dark:border-neutral-700"></div>
                                    <div class="flex-1 rounded-md bg-white/70 dark:bg-neutral-800/60 border border-neutral-200/50 dark:border-neutral-800"></div>
                                </div>
                            </div>
                            <p class="text-xs font-bold text-neutral-900 dark:text-white">Floating</p>
                            <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 leading-tight mt-0.5">Mengambang &amp; membulat</p>
                        </button>

                        <!-- Opsi Tetap / Docked -->
                        <button
                            type="button"
                            @click="setSidebarMode('docked')"
                            :class="sidebarMode === 'docked'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 hover:border-neutral-300 dark:hover:border-neutral-700'"
                            class="p-3 rounded-2xl border-2 text-left transition cursor-pointer group"
                        >
                            <!-- Wireframe Preview Tetap -->
                            <div class="h-16 rounded-xl bg-neutral-200/70 dark:bg-neutral-950 overflow-hidden flex mb-2.5 border border-neutral-200/70 dark:border-neutral-800">
                                <div class="w-5 h-full bg-white dark:bg-neutral-800 border-r border-neutral-300/80 dark:border-neutral-700 p-1 flex flex-col gap-1">
                                    <div class="w-full h-1.5 rounded-sm bg-primary"></div>
                                    <div class="w-3/4 h-1 rounded-sm bg-neutral-300 dark:bg-neutral-600"></div>
                                    <div class="w-full h-1 rounded-sm bg-neutral-300 dark:bg-neutral-600"></div>
                                </div>
                                <div class="flex-1 p-1.5 flex flex-col gap-1.5">
                                    <div class="h-2.5 rounded-md bg-white/90 dark:bg-neutral-800 border border-neutral-200/70 dark:border-neutral-700"></div>
                                    <div class="flex-1 rounded-md bg-white/70 dark:bg-neutral-800/60 border border-neutral-200/50 dark:border-neutral-800"></div>
                                </div>
                            </div>
                            <p class="text-xs font-bold text-neutral-900 dark:text-white">Tetap (Docked)</p>
                            <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 leading-tight mt-0.5">Menempel penuh tepi layar</p>
                        </button>
                    </div>
                </div>

                <!-- 2. GAYA NAVBAR -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                            Gaya Navbar Atas
                        </span>
                        <span
                            class="text-[10.5px] font-semibold px-2 py-0.5 rounded-full bg-accent-50 dark:bg-accent-950/60 text-accent-700 dark:text-accent-300"
                            x-text="navbarMode === 'floating' ? 'Floating Glass' : 'Tetap Penuh'"
                        ></span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="setNavbarMode('floating')"
                            :class="navbarMode === 'floating'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 hover:border-neutral-300 dark:hover:border-neutral-700'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-left transition cursor-pointer"
                        >
                            <p class="text-xs font-bold text-neutral-900 dark:text-white">Floating Glass</p>
                            <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 mt-0.5">Bar mengambang + blur</p>
                        </button>

                        <button
                            type="button"
                            @click="setNavbarMode('docked')"
                            :class="navbarMode === 'docked'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 hover:border-neutral-300 dark:hover:border-neutral-700'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-left transition cursor-pointer"
                        >
                            <p class="text-xs font-bold text-neutral-900 dark:text-white">Tetap (Penuh)</p>
                            <p class="text-[10.5px] text-neutral-500 dark:text-neutral-400 mt-0.5">Rata penuh tepi atas</p>
                        </button>
                    </div>
                </div>

                <!-- 3. LEBAR SIDEBAR -->
                <div class="space-y-2.5 hidden lg:block">
                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">
                        Ukuran Sidebar Desktop
                    </span>

                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="if (sidebarCollapsed) toggleSidebar();"
                            :class="!sidebarCollapsed
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-xs font-bold transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                            </svg>
                            <span>Lebar Penuh</span>
                        </button>

                        <button
                            type="button"
                            @click="if (!sidebarCollapsed) toggleSidebar();"
                            :class="sidebarCollapsed
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-xs font-bold transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h5M4 12h5M4 18h5m7-12v12"/>
                            </svg>
                            <span>Ringkas (Ikon)</span>
                        </button>
                    </div>
                </div>

                <!-- 4. LATAR BELAKANG HALAMAN -->
                <div class="space-y-2.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">
                        Latar Belakang Kanvas
                    </span>

                    <div class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="setBgMode('education')"
                            :class="bgMode === 'education'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-2.5 py-2 rounded-xl border-2 text-xs font-bold transition cursor-pointer text-center"
                        >
                            Edukasi
                        </button>
                        <button
                            type="button"
                            @click="setBgMode('grid')"
                            :class="bgMode === 'grid'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-2.5 py-2 rounded-xl border-2 text-xs font-bold transition cursor-pointer text-center"
                        >
                            Grid Buku
                        </button>
                        <button
                            type="button"
                            @click="setBgMode('clean')"
                            :class="bgMode === 'clean'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-2.5 py-2 rounded-xl border-2 text-xs font-bold transition cursor-pointer text-center"
                        >
                            Polos
                        </button>
                    </div>
                </div>

                <!-- 5. BENTUK SUDUT (BORDER RADIUS) -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                            Sudut Kartu &amp; Panel
                        </span>
                        <span
                            class="text-[10.5px] font-semibold px-2 py-0.5 rounded-full bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300"
                            x-text="{ sharp: 'Tajam (0px)', subtle: 'Halus (8px)', smooth: 'Modern (16px)', pill: 'Bulat (24px)' }[radiusMode] || 'Tajam (0px)'"
                        ></span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="setRadiusMode('sharp')"
                            :class="radiusMode === 'sharp'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5"
                        >
                            <span class="w-7 h-7 rounded-none border-2 border-current bg-white dark:bg-neutral-900 shrink-0"></span>
                            <span class="min-w-0">
                                <span class="block text-xs font-bold leading-tight">Tajam</span>
                                <span class="block text-[10px] opacity-70">0px Kotak</span>
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="setRadiusMode('subtle')"
                            :class="radiusMode === 'subtle'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5"
                        >
                            <span class="w-7 h-7 rounded-lg border-2 border-current bg-white dark:bg-neutral-900 shrink-0"></span>
                            <span class="min-w-0">
                                <span class="block text-xs font-bold leading-tight">Minimalis</span>
                                <span class="block text-[10px] opacity-70">8px Halus</span>
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="setRadiusMode('smooth')"
                            :class="radiusMode === 'smooth'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5"
                        >
                            <span class="w-7 h-7 rounded-xl border-2 border-current bg-white dark:bg-neutral-900 shrink-0"></span>
                            <span class="min-w-0">
                                <span class="block text-xs font-bold leading-tight">Modern</span>
                                <span class="block text-[10px] opacity-70">16px Luwes</span>
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="setRadiusMode('pill')"
                            :class="radiusMode === 'pill'
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-left transition cursor-pointer flex items-center gap-2.5"
                        >
                            <span class="w-7 h-7 rounded-2xl border-2 border-current bg-white dark:bg-neutral-900 shrink-0"></span>
                            <span class="min-w-0">
                                <span class="block text-xs font-bold leading-tight">Ekstra Bulat</span>
                                <span class="block text-[10px] opacity-70">24px Empuk</span>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- 6. TEMA TAMPILAN -->
                <div
                    class="space-y-2.5"
                    x-data="{
                        isDarkMode: document.documentElement.classList.contains('dark'),
                        setTheme(dark) {
                            if (this.isDarkMode !== dark && window.toggleCbtTheme) {
                                this.isDarkMode = window.toggleCbtTheme();
                            }
                        }
                    }"
                    x-init="window.addEventListener('cbt-theme-changed', (e) => { isDarkMode = e.detail.isDark; })"
                >
                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">
                        Tema Warna
                    </span>

                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="setTheme(false)"
                            :class="!isDarkMode
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-xs font-bold transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Terang</span>
                        </button>

                        <button
                            type="button"
                            @click="setTheme(true)"
                            :class="isDarkMode
                                ? 'border-primary ring-2 ring-primary/20 bg-primary-50/40 dark:bg-primary-950/30 text-primary-800 dark:text-primary-200'
                                : 'border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 text-neutral-700 dark:text-neutral-300 hover:border-neutral-300'"
                            class="px-3 py-2.5 rounded-2xl border-2 text-xs font-bold transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                            </svg>
                            <span>Gelap</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer Drawer -->
            <div class="p-4 border-t border-neutral-100 dark:border-neutral-800 bg-neutral-50/80 dark:bg-neutral-900 flex items-center justify-between gap-3 shrink-0">
                <button
                    type="button"
                    @click="resetLayoutPreferences()"
                    class="flex-1 px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-white dark:hover:bg-neutral-800 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition cursor-pointer"
                >
                    Reset Default
                </button>
                <button
                    type="button"
                    @click="customizerOpen = false"
                    class="flex-1 px-3 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                >
                    Selesai
                </button>
            </div>
        </div>
    </div>
</div>
