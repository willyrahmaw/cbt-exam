<div class="space-y-6 max-w-5xl">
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
                <div class="flex items-center gap-2">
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
                    @if ($nomor_induk)
                        &bull; {{ $role === 'siswa' ? 'NISN: ' : 'NIP: ' }} <span class="font-mono font-medium text-neutral-700 dark:text-neutral-300">{{ $nomor_induk }}</span>
                    @endif
                    @if ($kelas_nama)
                        &bull; Kelas: <span class="font-semibold text-neutral-800 dark:text-neutral-200">{{ $kelas_nama }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('dashboard') }}"
                class="px-4 py-2 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs sm:text-sm font-semibold rounded-xl transition"
            >
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Formulir Data Diri (7 Cols) -->
        <div class="lg:col-span-7 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Informasi Akun & Data Pribadi
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Perbarui nama lengkap, alamat email resmi, dan kontak aktif Anda.</p>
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
                        <!-- Preview Box 3x4 -->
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

                        <!-- Upload Input Controls -->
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

                <!-- Nomor Induk (Read Only) -->
                <div>
                    <label for="nomor_induk" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        {{ $role === 'siswa' ? 'Nomor Induk Siswa Nasional (NISN)' : 'Nomor Induk Pegawai (NIP)' }}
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

        <!-- Kolom Kanan: Ubah Kata Sandi (5 Cols) -->
        <div class="lg:col-span-5 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Ganti Kata Sandi
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">Pastikan menggunakan kombinasi kata sandi yang aman dan tidak mudah ditebak.</p>
            </div>

            <form wire:submit.prevent="updatePassword" class="space-y-4">
                <!-- Password Lama -->
                <div>
                    <label for="current_password" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Kata Sandi Saat Ini <span class="text-danger">*</span>
                    </label>
                    <input
                        type="password"
                        id="current_password"
                        wire:model="current_password"
                        autocomplete="current-password"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('current_password') border-danger-500 focus:border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-accent-700 @enderror focus:outline-none transition"
                        placeholder="Ketik kata sandi saat ini"
                    />
                    @error('current_password') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Password Baru -->
                <div>
                    <label for="password" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Kata Sandi Baru <span class="text-danger">*</span>
                    </label>
                    <input
                        type="password"
                        id="password"
                        wire:model="password"
                        autocomplete="new-password"
                        class="w-full px-3.5 py-2.5 rounded-xl border bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm @error('password') border-danger-500 focus:border-danger-500 @else border-neutral-300 dark:border-neutral-700 focus:border-accent-700 @enderror focus:outline-none transition"
                        placeholder="Minimal 8 karakter"
                    />
                    @error('password') <p class="mt-1 text-xs text-danger-600 dark:text-danger-400 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Konfirmasi Password Baru -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Ulangi Kata Sandi Baru <span class="text-danger">*</span>
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        wire:model="password_confirmation"
                        autocomplete="new-password"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white focus:border-accent-700 focus:outline-none text-sm transition"
                        placeholder="Ketik ulang kata sandi baru"
                    />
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
