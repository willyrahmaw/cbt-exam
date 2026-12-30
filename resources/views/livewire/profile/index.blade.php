<div
    class="space-y-6 max-w-5xl"
    x-data="{ tab: @js(request()->query('tab') === 'password' ? 'password' : 'profil') }"
>
    <!-- Header Halaman Profil -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            @if ($current_foto)
                <img src="{{ asset('storage/' . $current_foto) }}" alt="{{ $name }}" class="w-16 h-16 rounded-2xl object-cover border border-neutral-200 dark:border-neutral-700 shadow-sm shrink-0">
            @else
                <div class="w-16 h-16 rounded-2xl bg-neutral-900 dark:bg-neutral-800 text-white flex items-center justify-center font-black text-2xl shadow-sm shrink-0 border border-transparent dark:border-neutral-700">
                    {{ strtoupper(substr($name, 0, 1)) }}
                </div>
            @endif
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-bold text-neutral-900 dark:text-white">{{ $name }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider
                        @if ($role === 'admin') bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300 border border-primary-200 dark:border-primary-800
                        @elseif ($role === 'guru') bg-accent-50 dark:bg-accent-950/60 text-accent-800 dark:text-accent-300 border border-accent-200 dark:border-accent-800
                        @else bg-success-50 dark:bg-success-950/60 text-success-800 dark:text-success-300 border border-success-200 dark:border-success-800
                        @endif
                    ">
                        {{ $role }}
                    </span>
                </div>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">
                    {{ $email }}
                    @if ($role === 'siswa')
                        @if ($nis)
                            &bull; NIS: <span class="font-mono font-medium text-neutral-700 dark:text-neutral-300">{{ $nis }}</span>
                        @endif
                        @if ($nomor_induk)
                            &bull; NISN: <span class="font-mono font-medium text-neutral-700 dark:text-neutral-300">{{ $nomor_induk }}</span>
                        @endif
                    @elseif ($nomor_induk)
                        &bull; NIP: <span class="font-mono font-medium text-neutral-700 dark:text-neutral-300">{{ $nomor_induk }}</span>
                    @endif
                    @if ($kelas_nama)
                        &bull; Kelas: <span class="font-semibold text-neutral-800 dark:text-neutral-200">{{ $kelas_nama }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ route('dashboard') }}"
                class="px-4 py-2 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs sm:text-sm font-semibold rounded-xl transition"
            >
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Layout Sidebar Tab -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Sidebar Navigasi Tab (3 Cols) -->
        <aside class="lg:col-span-3 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-3 space-y-1.5 lg:sticky lg:top-6">
            <button
                type="button"
                @click="tab = 'profil'"
                :class="tab === 'profil'
                    ? 'bg-primary text-white shadow-xs'
                    : 'text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-left"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Profil Saya</span>
            </button>

            <button
                type="button"
                @click="tab = 'password'"
                :class="tab === 'password'
                    ? 'bg-primary text-white shadow-xs'
                    : 'text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800'"
                class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-left"
            >
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span>Ganti Kata Sandi</span>
                </span>
                @if (session('is_using_default_password', false))
                    <span
                        class="w-2 h-2 rounded-full bg-amber-400 shrink-0"
                        title="Anda masih menggunakan kata sandi default"
                    ></span>
                @endif
            </button>
        </aside>

        <!-- Konten Tab (9 Cols) -->
        <div class="lg:col-span-9">
            <!-- Tab 1: Profil Saya -->
            <div
                x-show="tab === 'profil'"
                x-cloak
                class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6"
            >
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Informasi Akun &amp; Data Pribadi
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Perbarui nama lengkap, alamat email resmi, foto profil, dan kontak aktif Anda.</p>
                </div>

                <form wire:submit.prevent="updateProfile" class="space-y-4">
                    <!-- Upload Foto Profil / Pas Foto Peserta Ujian -->
                    <div class="p-4 rounded-xl border border-neutral-200 dark:border-neutral-700/80 bg-neutral-50 dark:bg-neutral-800/40 space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                                Foto Profil / Pas Foto Peserta Ujian
                            </label>
                            @if ($current_foto)
                                <button
                                    type="button"
                                    wire:click="deleteFoto"
                                    wire:confirm="Apakah Anda yakin ingin menghapus foto profil ini?"
                                    class="text-xs text-danger-600 dark:text-danger-400 hover:underline font-semibold flex items-center gap-1 cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span>Hapus Foto</span>
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-4">
                            <div class="relative shrink-0">
                                @if ($foto)
                                    <img src="{{ $foto->temporaryUrl() }}" alt="Preview Foto" class="w-20 h-24 sm:w-24 sm:h-28 object-cover rounded-xl border-2 border-primary shadow-xs">
                                    <span class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 rounded-full bg-primary text-white text-[9px] font-bold">Baru</span>
                                @elseif ($current_foto)
                                    <img src="{{ asset('storage/' . $current_foto) }}" alt="Foto Profil" class="w-20 h-24 sm:w-24 sm:h-28 object-cover rounded-xl border-2 border-neutral-300 dark:border-neutral-700 shadow-xs">
                                @else
                                    <div class="w-20 h-24 sm:w-24 sm:h-28 rounded-xl bg-neutral-200 dark:bg-neutral-700 border-2 border-dashed border-neutral-300 dark:border-neutral-600 flex flex-col items-center justify-center text-neutral-400 dark:text-neutral-500">
                                        <svg class="w-7 h-7 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        <span class="text-[9px] font-bold uppercase tracking-wider">3x4 FOTO</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 w-full space-y-2">
                                <input
                                    type="file"
                                    id="foto-input"
                                    wire:model="foto"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="w-full text-xs text-neutral-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white hover:file:bg-primary-700 file:cursor-pointer cursor-pointer transition"
                                />

                                <div wire:loading wire:target="foto" class="text-xs text-primary font-semibold flex items-center gap-1.5">
                                    <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    <span>Mengunggah preview foto...</span>
                                </div>

                                @error('foto')
                                    <p class="text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p>
                                @enderror

                                <p class="text-[11px] text-neutral-500 dark:text-neutral-400 leading-relaxed">
                                    Format: <strong>JPG, JPEG, PNG, WebP</strong> (Maks. 2 MB). Disarankan menggunakan pas foto formal (rasio 3x4) karena akan dicetak pada <strong>Kartu Peserta Ujian</strong>.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Nama Lengkap -->
                    <div>
                        <label for="name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="name"
                            wire:model="name"
                            class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('name') border-danger-500 focus:border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-accent-700 @enderror focus:outline-none transition"
                            placeholder="Nama lengkap Anda..."
                        />
                        @error('name') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Alamat Email <span class="text-danger">*</span>
                        </label>
                        <input
                            type="email"
                            id="email"
                            wire:model="email"
                            class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('email') border-danger-500 focus:border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-accent-700 @enderror focus:outline-none transition"
                            placeholder="alamat@email.com"
                        />
                        @error('email') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <!-- Identitas Induk (Read Only) -->
                    @if ($role === 'siswa')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nis" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                                    Nomor Induk Siswa (NIS)
                                </label>
                                <input
                                    type="text"
                                    id="nis"
                                    value="{{ $nis ?: '(Tidak terdaftar)' }}"
                                    disabled
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800/60 text-neutral-500 dark:text-neutral-400 text-sm font-mono cursor-not-allowed"
                                />
                            </div>
                            <div>
                                <label for="nomor_induk" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                                    Nomor Induk Siswa Nasional (NISN)
                                </label>
                                <input
                                    type="text"
                                    id="nomor_induk"
                                    value="{{ $nomor_induk ?: '(Tidak terdaftar)' }}"
                                    disabled
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800/60 text-neutral-500 dark:text-neutral-400 text-sm font-mono cursor-not-allowed"
                                />
                            </div>
                        </div>
                        <p class="-mt-2 text-[11px] text-neutral-400 dark:text-neutral-500">NIS &amp; NISN dikelola oleh Administrator Sekolah.</p>
                    @else
                        <div>
                            <label for="nomor_induk" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                                Nomor Induk Pegawai (NIP)
                            </label>
                            <input
                                type="text"
                                id="nomor_induk"
                                value="{{ $nomor_induk ?: '(Tidak terdaftar)' }}"
                                disabled
                                class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800/60 text-neutral-500 dark:text-neutral-400 text-sm font-mono cursor-not-allowed"
                            />
                            <p class="mt-1 text-[11px] text-neutral-400 dark:text-neutral-500">Nomor induk dikelola oleh Administrator Sekolah.</p>
                        </div>
                    @endif

                    <!-- Nomor Telepon / WA -->
                    <div>
                        <label for="telepon" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Nomor Telepon / WhatsApp
                        </label>
                        <input
                            type="text"
                            id="telepon"
                            wire:model="telepon"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-accent-700 focus:outline-none text-sm transition"
                            placeholder="Contoh: 081234567890"
                        />
                        @error('telepon') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-2 text-right">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-accent-700 hover:bg-accent-800 text-white font-semibold text-xs sm:text-sm transition cursor-pointer shadow-sm flex items-center justify-center gap-2 ml-auto"
                        >
                            <span wire:loading.remove wire:target="updateProfile">Simpan Perubahan Profil</span>
                            <span wire:loading.flex wire:target="updateProfile" class="items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-100" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab 2: Ganti Kata Sandi -->
            <div
                x-show="tab === 'password'"
                x-cloak
                class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6"
            >
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Ganti Kata Sandi
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Pastikan menggunakan kombinasi kata sandi yang aman dan tidak mudah ditebak.</p>
                </div>

                @if (session('is_using_default_password', false))
                    <div class="px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200">
                        <strong>Peringatan:</strong> Anda saat ini masih menggunakan kata sandi default. Segera buat kata sandi baru minimal 8 karakter.
                    </div>
                @endif

                <form wire:submit.prevent="updatePassword" class="space-y-4 max-w-xl" x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Kata Sandi Saat Ini <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showCurrent ? 'text' : 'password'"
                                id="current_password"
                                wire:model="current_password"
                                autocomplete="current-password"
                                class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('current_password') border-danger-500 focus:border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-accent-700 @enderror focus:outline-none transition"
                                placeholder="Ketik kata sandi saat ini"
                            />
                            <button type="button" @click="showCurrent = !showCurrent" :aria-label="showCurrent ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" class="absolute inset-y-0 right-0 px-3 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 cursor-pointer">
                                <svg x-show="!showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                        @error('current_password') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Kata Sandi Baru <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showNew ? 'text' : 'password'"
                                id="password"
                                wire:model="password"
                                autocomplete="new-password"
                                class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('password') border-danger-500 focus:border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-accent-700 @enderror focus:outline-none transition"
                                placeholder="Minimal 8 karakter"
                            />
                            <button type="button" @click="showNew = !showNew" :aria-label="showNew ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" class="absolute inset-y-0 right-0 px-3 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 cursor-pointer">
                                <svg x-show="!showNew" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                        @error('password') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                            Ulangi Kata Sandi Baru <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showConfirm ? 'text' : 'password'"
                                id="password_confirmation"
                                wire:model="password_confirmation"
                                autocomplete="new-password"
                                class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-accent-700 focus:outline-none text-sm transition"
                                placeholder="Ketik ulang kata sandi baru"
                            />
                            <button type="button" @click="showConfirm = !showConfirm" :aria-label="showConfirm ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" class="absolute inset-y-0 right-0 px-3 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 cursor-pointer">
                                <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 text-right">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-neutral-900 hover:bg-neutral-800 dark:bg-neutral-800 dark:hover:bg-neutral-700 text-white font-semibold text-xs sm:text-sm transition cursor-pointer shadow-sm flex items-center justify-center gap-2 ml-auto border border-transparent dark:border-neutral-700"
                        >
                            <span wire:loading.remove wire:target="updatePassword">Perbarui Kata Sandi</span>
                            <span wire:loading.flex wire:target="updatePassword" class="items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-100" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Memproses...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
