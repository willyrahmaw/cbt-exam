<div class="space-y-6 max-w-5xl">
    <!-- Header Halaman Pengaturan CBT -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 rounded-2xl bg-primary text-white flex items-center justify-center font-black text-xl shadow-sm shrink-0">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-neutral-900 dark:text-white">Pengaturan Sistem CBT</h1>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Konfigurasi identitas sekolah, aturan pengerjaan ujian, dan toleransi anti-cheat.</p>
            </div>
        </div>
    </div>

    <form wire:submit.prevent="saveSettings" class="space-y-6" x-data="{ activeTab: 'identitas' }">
        <!-- Tab Navigasi Pengaturan -->
        <div class="bg-white dark:bg-neutral-900 p-1.5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs flex flex-wrap gap-1.5">
            <button
                type="button"
                @click="activeTab = 'identitas'"
                :class="activeTab === 'identitas' ? 'bg-primary text-white shadow-xs' : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                class="flex-1 min-w-[150px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span>Identitas &amp; Kop</span>
            </button>
            <button
                type="button"
                @click="activeTab = 'ujian'"
                :class="activeTab === 'ujian' ? 'bg-primary text-white shadow-xs' : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                class="flex-1 min-w-[150px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span>Ujian, Device &amp; Nilai</span>
            </button>
            <button
                type="button"
                @click="activeTab = 'surat'"
                :class="activeTab === 'surat' ? 'bg-primary text-white shadow-xs' : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                class="flex-1 min-w-[150px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Nomor Surat</span>
            </button>
            <button
                type="button"
                @click="activeTab = 'akun'"
                :class="activeTab === 'akun' ? 'bg-primary text-white shadow-xs' : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                class="flex-1 min-w-[150px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
                <span>Akun &amp; Password</span>
            </button>
        </div>

        <!-- 1. IDENTITAS SEKOLAH & TAHUN AJARAN -->
        <div x-show="activeTab === 'identitas'" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-neutral-100 dark:border-neutral-800 pb-4">
                <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Identitas Institusi & Tahun Ajaran
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Informasi ini akan tercetak pada laporan hasil ujian dan kop dokumen resmi sekolah.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Upload Logo Sekolah / Instansi -->
                <div class="sm:col-span-2 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/50 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-800 dark:text-neutral-200">
                                Logo Sekolah / Instansi Resmi
                            </label>
                            <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-0.5">
                                Ditampilkan otomatis pada Kop Surat Dokumen Ujian (Berita Acara, Daftar Hadir, Naskah Soal), Kartu Peserta Ujian, dan Sidebar Portal.
                            </p>
                        </div>
                        @if ($current_school_logo)
                            <button
                                type="button"
                                wire:click="deleteSchoolLogo"
                                class="px-3 py-1.5 rounded-lg border border-danger-200 dark:border-danger-800 bg-danger-50 dark:bg-danger-950/40 text-xs text-danger-700 dark:text-danger-400 hover:bg-danger-100 font-semibold flex items-center gap-1.5 cursor-pointer transition shrink-0"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus Logo</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="relative shrink-0">
                            @if ($school_logo)
                                <img src="{{ $school_logo->temporaryUrl() }}" alt="Preview Logo Sekolah" class="w-20 h-20 object-contain rounded-xl border-2 border-primary bg-white p-1.5 shadow-xs">
                            @elseif ($current_school_logo)
                                <img src="{{ asset('storage/' . $current_school_logo) }}" alt="Logo Sekolah" class="w-20 h-20 object-contain rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white p-1.5 shadow-xs">
                            @else
                                <div class="w-20 h-20 rounded-xl bg-white dark:bg-neutral-900 border border-dashed border-neutral-300 dark:border-neutral-700 flex flex-col items-center justify-center text-neutral-400">
                                    <svg class="w-7 h-7 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                                    </svg>
                                    <span class="text-[9px] font-bold uppercase">Logo</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex-1 space-y-1.5">
                            <input
                                type="file"
                                id="school_logo"
                                wire:model="school_logo"
                                accept="image/jpeg,image/png,image/webp"
                                class="w-full text-xs text-neutral-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white hover:file:bg-primary-700 file:cursor-pointer cursor-pointer transition"
                            />
                            <div wire:loading wire:target="school_logo" class="text-xs text-primary font-semibold flex items-center gap-1.5">
                                <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>Mengunggah pratinjau logo...</span>
                            </div>
                            @error('school_logo') <p class="text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                            <p class="text-[11px] text-neutral-400 dark:text-neutral-500">
                                Format yang didukung: <strong>PNG (transparan disarankan), JPG, atau WebP</strong>. Ukuran maksimal 2 MB. Klik tombol <strong>Simpan Pengaturan</strong> di bawah setelah memilih logo.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Upload Logo Dinas Pendidikan (Kiri Kop Surat) -->
                <div class="sm:col-span-2 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <label class="block text-xs font-bold text-neutral-800 dark:text-neutral-200">
                                Logo Dinas Pendidikan / Kabupaten (Sebelah Kiri Kop)
                            </label>
                            <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-0.5">
                                Ditampilkan pada sisi kiri Kop Surat SKL dan dokumen resmi, sementara Logo Sekolah tampil di sisi kanan.
                            </p>
                        </div>
                        @if ($current_dinas_logo)
                            <button
                                type="button"
                                wire:click="deleteDinasLogo"
                                class="px-3 py-1.5 rounded-lg border border-danger-200 dark:border-danger-800 bg-danger-50 dark:bg-danger-950/40 text-xs text-danger-700 dark:text-danger-400 hover:bg-danger-100 font-semibold flex items-center gap-1.5 cursor-pointer transition shrink-0"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus Logo Dinas</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="relative shrink-0">
                            @if ($dinas_logo)
                                <img src="{{ $dinas_logo->temporaryUrl() }}" alt="Preview Logo Dinas" class="w-20 h-20 object-contain rounded-xl border-2 border-primary bg-white p-1.5 shadow-xs">
                            @elseif ($current_dinas_logo)
                                <img src="{{ asset('storage/' . $current_dinas_logo) }}" alt="Logo Dinas Pendidikan" class="w-20 h-20 object-contain rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white p-1.5 shadow-xs">
                            @else
                                <div class="w-20 h-20 rounded-xl bg-white dark:bg-neutral-900 border border-dashed border-neutral-300 dark:border-neutral-700 flex flex-col items-center justify-center text-neutral-400">
                                    <span class="text-[9px] font-bold uppercase text-center px-1">Logo Dinas</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex-1 space-y-1.5">
                            <input
                                type="file"
                                id="dinas_logo"
                                wire:model="dinas_logo"
                                accept="image/jpeg,image/png,image/webp"
                                class="w-full text-xs text-neutral-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white hover:file:bg-primary-700 file:cursor-pointer cursor-pointer transition"
                            />
                            @error('dinas_logo') <p class="text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label for="school_header_pemerintah" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Kop Baris 1 (Pemerintah Daerah / Yayasan)
                    </label>
                    <input
                        type="text"
                        id="school_header_pemerintah"
                        wire:model="school_header_pemerintah"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: PEMERINTAH KABUPATEN GUNUNGKIDUL"
                    />
                    @error('school_header_pemerintah') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="school_header_dinas" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Kop Baris 2 (Dinas / Instansi Naungan)
                    </label>
                    <input
                        type="text"
                        id="school_header_dinas"
                        wire:model="school_header_dinas"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: DINAS PENDIDIKAN"
                    />
                    @error('school_header_dinas') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="school_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Nama Sekolah / Lembaga <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        id="school_name"
                        wire:model="school_name"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('school_name') border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-primary @enderror focus:outline-none transition"
                        placeholder="Contoh: SMA Negeri 1 Unggulan"
                    />
                    @error('school_name') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="school_npsn" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            NPSN
                        </label>
                        <input
                            type="text"
                            id="school_npsn"
                            wire:model="school_npsn"
                            class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                            placeholder="Contoh: 20402028"
                        />
                    </div>
                    <div>
                        <label for="school_kabupaten" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Kabupaten / Kota
                        </label>
                        <input
                            type="text"
                            id="school_kabupaten"
                            wire:model="school_kabupaten"
                            class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                            placeholder="Contoh: Gunungkidul"
                        />
                    </div>
                    <div>
                        <label for="school_tempat_ttd" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Tempat Tanda Tangan (Kota / Ibu Kota Kab.)
                        </label>
                        <input
                            type="text"
                            id="school_tempat_ttd"
                            wire:model="school_tempat_ttd"
                            class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                            placeholder="Contoh: Wonosari (kosongkan untuk pakai Kab./Kota)"
                        />
                    </div>
                    <div>
                        <label for="school_propinsi" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Provinsi
                        </label>
                        <input
                            type="text"
                            id="school_propinsi"
                            wire:model="school_propinsi"
                            class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                            placeholder="Contoh: Daerah Istimewa Yogyakarta"
                        />
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="school_aksara_jawa" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Aksara Jawa Nama Sekolah <span class="text-neutral-400 font-normal">(Opsional, tampil di bawah nama sekolah pada Kop Surat)</span>
                    </label>
                    <input
                        type="text"
                        id="school_aksara_jawa"
                        wire:model="school_aksara_jawa"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('school_aksara_jawa') border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-primary @enderror focus:outline-none transition"
                        placeholder="Contoh: ꦌꦱ꧀꧈ꦌꦩ꧀꧈ꦥꦺ꧈ꦟꦼꦒꦼꦂꦆ꧒꧈ꦮꦺꦴꦤꦺꦴꦱꦂꦆ"
                    />
                    @error('school_aksara_jawa') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="school_phone" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Telepon Sekolah
                    </label>
                    <input
                        type="text"
                        id="school_phone"
                        wire:model="school_phone"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: 0274391037"
                    />
                    @error('school_phone') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="school_fax" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Faksimile Sekolah
                    </label>
                    <input
                        type="text"
                        id="school_fax"
                        wire:model="school_fax"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: 0274391037"
                    />
                    @error('school_fax') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="school_email" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Email Sekolah (Tampil di Kop: Posel)
                    </label>
                    <input
                        type="email"
                        id="school_email"
                        wire:model="school_email"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('school_email') border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-primary @enderror focus:outline-none transition"
                        placeholder="Contoh: info@sekolah.sch.id"
                    />
                    @error('school_email') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="school_website" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Website Sekolah (Tampil di Kop: Laman)
                    </label>
                    <input
                        type="text"
                        id="school_website"
                        wire:model="school_website"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: www.sekolah.sch.id"
                    />
                    @error('school_website') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="school_social" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Instagram / Media Sosial Sekolah (Footer Flyer)
                    </label>
                    <input
                        type="text"
                        id="school_social"
                        wire:model="school_social"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: @smp2wonosari"
                    />
                    <p class="mt-1 text-[11px] text-neutral-500">Otomatis dipakai pada footer semua template Flyer &amp; Twibbon Prestasi bersama Telepon &amp; Website sekolah.</p>
                    @error('school_social') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="footer_text" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Teks Footer Web Global <span class="text-neutral-400 font-normal">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        id="footer_text"
                        wire:model="footer_text"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: © {TAHUN} Nama Sekolah • Portal Digital"
                    />
                    <p class="mt-1 text-[11px] text-neutral-500">Gunakan <code>{TAHUN}</code> agar tahun otomatis mengikuti tahun berjalan ({{ date('Y') }}).</p>
                    @error('footer_text') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="footer_badge" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Keterangan Kanan Footer <span class="text-neutral-400 font-normal">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        id="footer_badge"
                        wire:model="footer_badge"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm border-neutral-300 dark:border-neutral-700 focus:border-primary focus:outline-none transition"
                        placeholder="Contoh: Pilihan Rahasia (LUBERJURDIL)"
                    />
                    @error('footer_badge') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 p-4 rounded-xl border border-primary-200/80 dark:border-primary-900/60 bg-primary-50/40 dark:bg-primary-950/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-primary-700 dark:text-primary-300">
                            Tahun Pelajaran &amp; Semester Aktif (Read-Only)
                        </span>
                        <div class="text-sm font-bold text-neutral-900 dark:text-white">
                            {{ $academic_year }} &bull; Semester {{ $semester }}
                        </div>
                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                            Dikelola terpusat agar seluruh portal, buku nilai, dan kop surat selalu sinkron.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.tahun-pelajaran') }}"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold transition shrink-0 shadow-xs"
                    >
                        <span>Kelola di Tahun Pelajaran (TP)</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <div>
                    <label for="headmaster_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Nama Kepala Sekolah
                    </label>
                    <input
                        type="text"
                        id="headmaster_name"
                        wire:model="headmaster_name"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm transition"
                        placeholder="Nama dan gelar Kepala Sekolah"
                    />
                </div>

                <div>
                    <label for="headmaster_nip" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        NIP Kepala Sekolah
                    </label>
                    <input
                        type="text"
                        id="headmaster_nip"
                        wire:model="headmaster_nip"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm transition"
                        placeholder="Contoh: 197001011997021001"
                    />
                </div>

                <div>
                    <label for="school_address" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Alamat Lengkap Sekolah
                    </label>
                    <input
                        type="text"
                        id="school_address"
                        wire:model="school_address"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm transition"
                        placeholder="Alamat jalan, kota, dan kode pos"
                    />
                </div>

                <div class="sm:col-span-2 bg-neutral-50 dark:bg-neutral-800/70 p-4 rounded-xl border border-neutral-200 dark:border-neutral-700/80">
                    <label for="timezone" class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-1.5 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-accent-700 dark:text-accent-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Zona Waktu Sekolah (WIB / WITA / WIT) <span class="text-danger">*</span>
                    </label>
                    <x-searchable-select
                        id="timezone"
                        wire:model="timezone"
                        placeholder="Pilih Zona Waktu"
                    >
                        <option value="Asia/Jakarta">WIB (Waktu Indonesia Barat - UTC+7: Jawa, Sumatera, Kalimantan Barat & Tengah)</option>
                        <option value="Asia/Makassar">WITA (Waktu Indonesia Tengah - UTC+8: Bali, NTB, NTT, Sulawesi, Kalimantan Selatan, Timur & Utara)</option>
                        <option value="Asia/Jayapura">WIT (Waktu Indonesia Timur - UTC+9: Maluku, Maluku Utara, Papua & Sekitarnya)</option>
                    </x-searchable-select>
                    <p class="mt-1.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                        Seluruh jadwal pelaksanaan ujian, countdown timer server, dan pencatatan audit aktivitas siswa akan mengikuti zona waktu ini.
                    </p>
                    @error('timezone') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- 2. KEBIJAKAN UJIAN & ANTI-CHEAT -->
        <div x-show="activeTab === 'ujian'" style="display: none;" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-neutral-100 dark:border-neutral-800 pb-4">
                <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    Kebijakan Pengawasan & Anti-Cheat Browser
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Aturan proteksi otomatis saat peserta ujian sedang mengerjakan soal.</p>
            </div>

            <div class="space-y-4">
                <!-- Toggle Anti Cheat Global -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 hover:border-neutral-300 dark:hover:border-neutral-700 transition">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Aktifkan Proteksi Anti-Cheat Server</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Mendeteksi tab hidden, perpindahan aplikasi, dan menutup ujian saat terjadi pelanggaran.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="enable_anti_cheat" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <!-- Toggle Fullscreen Otomatis -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 hover:border-neutral-300 dark:hover:border-neutral-700 transition">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Wajib Layar Penuh (Fullscreen Lockdown)</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Memaksa browser siswa masuk mode fullscreen otomatis sejak awal memulai pengerjaan.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="auto_fullscreen" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <!-- Toggle Blokir Shortcut -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 hover:border-neutral-300 dark:hover:border-neutral-700 transition">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Blokir Tombol Pintas & Klik Kanan</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Menonaktifkan F12 (Inspect), Ctrl+U, Ctrl+C, Ctrl+V, PrintScreen, dan Context Menu.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="block_shortcuts" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <!-- Toggle Binding 1 Perangkat (Device Lock) -->
                <div class="flex items-center justify-between p-4 rounded-xl border border-amber-200/80 dark:border-amber-900/60 bg-amber-50/40 dark:bg-amber-950/20 hover:border-amber-300 dark:hover:border-amber-800 transition">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Binding 1 Perangkat Siswa (Device Lock)</span>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Jika aktif, siswa hanya boleh login &amp; ujian di 1 perangkat. Bila HP mati mendadak, Admin/Guru/Pengawas dapat menekan tombol <strong>Pindah Device</strong> di Monitoring tanpa menghapus jawaban.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_device_binding" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <!-- Pengaturan Tampilan Nilai ke Siswa -->
                <div class="p-4 rounded-xl border border-primary-200/80 dark:border-primary-900/60 bg-primary-50/40 dark:bg-primary-950/20 space-y-3">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Visibilitas Nilai di Akun Siswa</span>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                            Secara default mengikuti pengaturan <strong>Tampilkan Nilai</strong> pada masing-masing ujian. Jika salah satu atau keduanya dimatikan di sini, nilai terkait otomatis disembunyikan dari seluruh halaman &amp; export siswa.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label class="flex items-start gap-3 p-3 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 cursor-pointer hover:border-primary/60 transition">
                            <input type="checkbox" wire:model="show_score_after_exam" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4">
                            <span>
                                <span class="text-xs font-bold text-neutral-900 dark:text-white block">Tampilkan Nilai Kognitif</span>
                                <span class="text-[11px] text-neutral-500 dark:text-neutral-400 block mt-0.5">Skor objektif, skor essay, nilai akhir, status lulus/remidi &amp; statistik (mengikuti setting ujian).</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 p-3 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 cursor-pointer hover:border-primary/60 transition">
                            <input type="checkbox" wire:model="show_student_character_score" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4">
                            <span>
                                <span class="text-xs font-bold text-neutral-900 dark:text-white block">Tampilkan Nilai Karakter</span>
                                <span class="text-[11px] text-neutral-500 dark:text-neutral-400 block mt-0.5">Mengizinkan nilai/predikat karakter tampil ke siswa apabila fitur karakter ditampilkan.</span>
                            </span>
                        </label>
                    </div>
                    <div class="pt-3 border-t border-primary-200/60 dark:border-primary-900/50 space-y-2">
                        <span class="text-xs font-bold text-neutral-900 dark:text-white block">Visibilitas Nilai di Portal Orang Tua</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-start gap-3 p-3 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 cursor-pointer hover:border-primary/60 transition">
                                <input type="checkbox" wire:model="show_parent_cognitive_score" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4">
                                <span>
                                    <span class="text-xs font-bold text-neutral-900 dark:text-white block">Tampilkan Nilai Kognitif (Ortu)</span>
                                    <span class="text-[11px] text-neutral-500 dark:text-neutral-400 block mt-0.5">Menu &amp; angka Nilai Ujian CBT serta Nilai Rapor di portal orang tua.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-3 p-3 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 cursor-pointer hover:border-primary/60 transition">
                                <input type="checkbox" wire:model="show_parent_character_score" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4">
                                <span>
                                    <span class="text-xs font-bold text-neutral-900 dark:text-white block">Tampilkan Rapor Karakter (Ortu)</span>
                                    <span class="text-[11px] text-neutral-500 dark:text-neutral-400 block mt-0.5">Menu &amp; predikat Rapor Karakter di portal orang tua.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-3 p-3 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 cursor-pointer hover:border-primary/60 transition">
                                <input type="checkbox" wire:model="show_parent_rank" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4">
                                <span>
                                    <span class="text-xs font-bold text-neutral-900 dark:text-white block">Tampilkan Peringkat Kelas (Ortu)</span>
                                    <span class="text-[11px] text-neutral-500 dark:text-neutral-400 block mt-0.5">Menampilkan peringkat kelas anak di kartu Prestasi &amp; Apresiasi portal orang tua.</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Batas Pelanggaran & Token Lifetime -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label for="max_violation_count" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Toleransi Maksimal Pelanggaran Sebelum Attempt Ditutup
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="number"
                                id="max_violation_count"
                                wire:model="max_violation_count"
                                min="1"
                                max="10"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm transition"
                            />
                            <span class="text-xs text-neutral-500 dark:text-neutral-400 font-medium shrink-0">Kali</span>
                        </div>
                        <p class="mt-1 text-[11px] text-neutral-400 dark:text-neutral-500">Jika melebihi batas, status ujian otomatis menjadi 'dilanggar'.</p>
                    </div>

                    <div>
                        <label for="token_lifetime_minutes" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Masa Berlaku Default Token Ujian
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="number"
                                id="token_lifetime_minutes"
                                wire:model="token_lifetime_minutes"
                                min="15"
                                max="1440"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm transition"
                            />
                            <span class="text-xs text-neutral-500 dark:text-neutral-400 font-medium shrink-0">Menit</span>
                        </div>
                        <p class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">Referensi default saja — token ujian tetap aktif sepanjang <strong>waktu mulai s.d. waktu selesai</strong> ujian (termasuk ujian 3 jam), kecuali digenerate ulang manual oleh Admin/Guru/Pengawas.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. PENGATURAN NOMOR SURAT (SKL & SURAT BK) -->
        <div x-show="activeTab === 'surat'" style="display: none;" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-neutral-100 dark:border-neutral-800 pb-4">
                <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    Penomoran Surat Otomatis (SKL &amp; Surat BK)
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                    Atur <strong>ON/OFF</strong> nomor otomatis untuk setiap jenis surat. Format nomor seri bebas disesuaikan (termasuk angka Romawi). Saat mode <strong>ON</strong>, nomor tetap bisa diedit manual sebelum dicetak.
                </p>
            </div>

            <!-- Panduan Placeholder -->
            <div class="p-4 rounded-xl border border-primary-200/80 dark:border-primary-900/60 bg-primary-50/40 dark:bg-primary-950/20 space-y-2.5">
                <div class="text-xs font-bold text-primary-900 dark:text-primary-200">
                    Kode Placeholder yang Bisa Dipakai pada Format Nomor Seri
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                    @foreach ($nomorPlaceholders as $token => $desc)
                        <div class="px-2.5 py-2 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
                            <code class="text-[11px] font-bold text-primary dark:text-primary-400">{{ $token }}</code>
                            <div class="text-[10px] text-neutral-500 dark:text-neutral-400 leading-snug mt-0.5">{{ $desc }}</div>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">
                    Contoh bebas: <code class="font-mono text-neutral-800 dark:text-neutral-200">421.3/{SEQ3}/SKL/{BULAN_ROMAWI}/{TAHUN}</code> atau <code class="font-mono text-neutral-800 dark:text-neutral-200">005/{SEQ}/BK-SMP/{BULAN}/{TAHUN}</code>
                </p>
            </div>

            <!-- SKL -->
            <div class="p-5 rounded-xl border border-neutral-200 dark:border-neutral-800 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Surat Keterangan Kelulusan (SKL)</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                            Jika <strong>OFF</strong>, nomor surat SKL diisi manual seperti biasa. Jika <strong>ON</strong>, kolom nomor otomatis terisi sesuai format di bawah (tetap bisa diubah).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" wire:model.live="skl_nomor_auto_enabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 {{ $skl_nomor_auto_enabled ? '' : 'opacity-60' }}">
                    <div class="sm:col-span-2">
                        <label for="skl_nomor_template" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Format Nomor Seri SKL
                        </label>
                        <input
                            type="text"
                            id="skl_nomor_template"
                            wire:model.live.debounce.300ms="skl_nomor_template"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition"
                            placeholder="421.3/{SEQ3}/SKL/{BULAN_ROMAWI}/{TAHUN}"
                        />
                        @error('skl_nomor_template') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="skl_nomor_next_seq" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Nomor Urut Berikutnya
                        </label>
                        <input
                            type="number"
                            id="skl_nomor_next_seq"
                            wire:model.live.debounce.300ms="skl_nomor_next_seq"
                            min="1"
                            max="999999"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition"
                        />
                        @error('skl_nomor_next_seq') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700/80 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Preview Nomor SKL:</span>
                    <span class="font-mono font-bold text-neutral-900 dark:text-white">{{ $sklNomorPreview ?: '-' }}</span>
                </div>
            </div>

            <!-- Surat BK -->
            <div class="p-5 rounded-xl border border-neutral-200 dark:border-neutral-800 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">Surat BK (Panggilan Ortu, Home Visit, SP, Pernyataan)</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                            Jika <strong>OFF</strong>, nomor surat BK diisi manual. Jika <strong>ON</strong>, nomor terisi otomatis saat membuat draf baru dan nomor urut bertambah otomatis saat surat baru disimpan.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" wire:model.live="bk_nomor_auto_enabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 {{ $bk_nomor_auto_enabled ? '' : 'opacity-60' }}">
                    <div class="sm:col-span-2">
                        <label for="bk_nomor_template" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Format Nomor Seri Surat BK
                        </label>
                        <input
                            type="text"
                            id="bk_nomor_template"
                            wire:model.live.debounce.300ms="bk_nomor_template"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition"
                            placeholder="421.3/{SEQ3}/BK/{BULAN_ROMAWI}/{TAHUN}"
                        />
                        @error('bk_nomor_template') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="bk_nomor_next_seq" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Nomor Urut Berikutnya
                        </label>
                        <input
                            type="number"
                            id="bk_nomor_next_seq"
                            wire:model.live.debounce.300ms="bk_nomor_next_seq"
                            min="1"
                            max="999999"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition"
                        />
                        @error('bk_nomor_next_seq') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700/80 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Preview Nomor Surat BK:</span>
                    <span class="font-mono font-bold text-neutral-900 dark:text-white">{{ $bkNomorPreview ?: '-' }}</span>
                </div>
            </div>

            <!-- BAST Pemilos -->
            <div class="p-5 rounded-xl border border-neutral-200 dark:border-neutral-800 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">BAST Hasil E-Voting OSIS (Pemilos)</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                            Jika <strong>ON</strong>, nomor BAST di <code>/evoting/panitia/bast</code> terisi otomatis sesuai format (tetap bisa diedit manual).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" wire:model.live="pemilos_bast_nomor_auto_enabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 {{ $pemilos_bast_nomor_auto_enabled ? '' : 'opacity-60' }}">
                    <div class="sm:col-span-2">
                        <label for="pemilos_bast_nomor_template" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">Format Nomor BAST Pemilos</label>
                        <input type="text" id="pemilos_bast_nomor_template" wire:model.live.debounce.300ms="pemilos_bast_nomor_template" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition" />
                    </div>
                    <div>
                        <label for="pemilos_bast_nomor_next_seq" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">Nomor Urut Berikutnya</label>
                        <input type="number" id="pemilos_bast_nomor_next_seq" wire:model.live.debounce.300ms="pemilos_bast_nomor_next_seq" min="1" max="999999" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700/80 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Preview Nomor BAST Pemilos:</span>
                    <span class="font-mono font-bold text-neutral-900 dark:text-white">{{ $pemilosBastNomorPreview ?: '-' }}</span>
                </div>
            </div>

            <!-- SK Penetapan Pemenang Pemilos -->
            <div class="p-5 rounded-xl border border-neutral-200 dark:border-neutral-800 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="text-sm font-bold text-neutral-900 dark:text-white block">SK Penetapan Pemenang (Pemilos)</span>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                            Jika <strong>ON</strong>, nomor SK di <code>/evoting/panitia/sk-penetapan</code> terisi otomatis sesuai format (tetap bisa diedit manual).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" wire:model.live="pemilos_sk_nomor_auto_enabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 dark:bg-neutral-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 {{ $pemilos_sk_nomor_auto_enabled ? '' : 'opacity-60' }}">
                    <div class="sm:col-span-2">
                        <label for="pemilos_sk_nomor_template" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">Format Nomor SK Pemilos</label>
                        <input type="text" id="pemilos_sk_nomor_template" wire:model.live.debounce.300ms="pemilos_sk_nomor_template" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition" />
                    </div>
                    <div>
                        <label for="pemilos_sk_nomor_next_seq" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">Nomor Urut Berikutnya</label>
                        <input type="number" id="pemilos_sk_nomor_next_seq" wire:model.live.debounce.300ms="pemilos_sk_nomor_next_seq" min="1" max="999999" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-primary focus:outline-none text-sm font-mono transition" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-lg bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700/80 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Preview Nomor SK Pemilos:</span>
                    <span class="font-mono font-bold text-neutral-900 dark:text-white">{{ $pemilosSkNomorPreview ?: '-' }}</span>
                </div>
            </div>
        </div>

        <!-- 4. AUTENTIKASI & PASSWORD DEFAULT PENGGUNA -->
        <div x-show="activeTab === 'akun'" style="display: none;" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-neutral-100 dark:border-neutral-800 pb-4">
                <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                    Autentikasi & Password Default Pengguna
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Konfigurasi kata sandi default untuk fitur reset password satu klik dan pembuatan akun baru.</p>
            </div>

            <div class="max-w-md">
                <label for="default_password" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                    Password Default Reset Akun <span class="text-danger">*</span>
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="default_password"
                        wire:model="default_password"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('default_password') border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-primary @enderror focus:outline-none transition font-mono tracking-wider"
                        placeholder="Contoh: password123 atau cbt12345"
                    />
                </div>
                <p class="mt-2 text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                    Ketika Admin menekan tombol <strong>Reset Password (1-Klik)</strong> pada tabel Manajemen Pengguna, kata sandi akun siswa/guru akan langsung direset menjadi password default di atas tanpa perlu mengetik ulang password secara manual.
                </p>
                @error('default_password') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
            </div>

            <label class="mt-4 flex items-start gap-2.5 p-3.5 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 cursor-pointer max-w-xl">
                <input
                    type="checkbox"
                    wire:model="force_change_default_password"
                    class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500"
                />
                <span class="text-xs text-amber-950 dark:text-amber-200 leading-relaxed">
                    <strong>Wajibkan Ganti Kata Sandi Default</strong><br>
                    Jika aktif, pengguna yang masih memakai kata sandi default (<code>password</code>, <code>password123</code>, password default di atas, atau NISN) akan diarahkan otomatis ke halaman <strong>Ganti Kata Sandi</strong> sebelum mengakses dashboard.
                </span>
            </label>
        </div>

        <!-- Tombol Aksi Simpan Pengaturan (Bawah) -->
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                <svg class="w-4 h-4 text-success-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Perubahan konfigurasi akan langsung diterapkan ke seluruh sistem CBT.</span>
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full sm:w-auto px-6 py-2.5 bg-primary hover:bg-primary-700 active:bg-primary-800 text-white text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer shadow-sm flex items-center justify-center gap-2"
            >
                <span wire:loading.remove wire:target="saveSettings" class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan Pengaturan</span>
                </span>
                <span wire:loading.flex wire:target="saveSettings" class="items-center gap-2">
                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-100" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Menyimpan Pengaturan...</span>
                </span>
            </button>
        </div>
    </form>
</div>
