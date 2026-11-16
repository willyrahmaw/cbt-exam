<div
    class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 bg-neutral-100 relative overflow-hidden"
>
    <!-- Background Doodle Edukasi dengan Opacity 40% (Transparan) -->
    <div
        class="absolute inset-0 bg-repeat bg-center opacity-40 pointer-events-none"
        style="background-image: url('{{ asset('images/doodle-bg.jpg') }}'); background-size: 520px auto;"
    ></div>

    <!-- Container Login 2 Sisi -->
    <div class="w-full max-w-5xl bg-white rounded-2xl shadow-2xl border border-neutral-200/80 overflow-hidden flex flex-col lg:flex-row min-h-[600px] relative z-10 transition">
        
        <!-- Sisi Kiri: Gambar Edukasi & CBT (Disembunyikan di Mobile) -->
        <div class="hidden lg:block lg:w-1/2 relative overflow-hidden bg-neutral-900 min-h-[600px]">
            <!-- Gambar Full Cover CBT & Education (Siswa di lab komputer ujian & toga) -->
            <img
                src="{{ asset('images/login-cover-compressed.jpg') }}"
                alt="CBT & Digital School Education"
                class="absolute inset-0 w-full h-full object-cover object-center"
            >
            
            <!-- Subtle Overlay Gradasi & Info Kaki -->
            <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/90 via-neutral-950/20 to-transparent flex flex-col justify-between p-8 text-white">
                <div class="flex items-center space-x-2">
                    <span class="px-3 py-1 rounded-full bg-neutral-900/85 backdrop-blur-sm border border-white/20 text-xs font-semibold text-accent-300">
                        CBT System &bull; Asesmen Sekolah
                    </span>
                </div>

                <div class="space-y-1">
                    <p class="text-xs text-neutral-300 font-medium">Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}</p>
                    <p class="text-[11px] text-neutral-400">Pastikan koneksi internet stabil & patuhi tata tertib ujian.</p>
                </div>
            </div>
        </div>

        <!-- Sisi Kanan: Form Login -->
        <div class="w-full lg:w-1/2 p-8 sm:p-12 flex flex-col justify-center bg-white">
            <div class="w-full max-w-md mx-auto">
                <div class="mb-8">
                    <div class="flex items-center space-x-2 mb-2 lg:hidden">
                        <div class="w-3 h-6 bg-primary rounded-xs"></div>
                        <span class="font-bold text-lg text-neutral-900">CBT System</span>
                    </div>
                    <h2 class="text-2xl font-black text-neutral-900 tracking-tight">Masuk ke Akun</h2>
                    <p class="text-sm text-neutral-500 mt-1">Masukkan kredensial Anda untuk mengakses portal ujian.</p>
                </div>

                <!-- Alert Feedback jika ada session message -->
                @if (session()->has('error'))
                    <div class="mb-5 p-3.5 bg-danger-50 border border-danger-200 text-danger-700 text-sm rounded-lg flex items-start space-x-2">
                        <svg class="w-5 h-5 shrink-0 text-danger-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form wire:submit.prevent="authenticate" class="space-y-5">
                    <!-- Input Email / Nomor Induk -->
                    <div>
                        <label for="login" class="block text-sm font-medium text-neutral-700 mb-1.5">
                            Email atau Nomor Induk (NISN/NIP) / No. Peserta
                        </label>
                        <input
                            type="text"
                            id="login"
                            wire:model="login"
                            placeholder="Email, NISN, atau No. Peserta (cth: SAT967-001)"
                            autocomplete="username"
                            class="w-full px-3.5 py-2.5 rounded-md border text-sm transition focus:outline-none focus:ring-1 @error('login') border-danger-500 focus:ring-danger-500 @else border-neutral-300 focus:border-primary focus:ring-primary @enderror bg-white text-neutral-900 placeholder-neutral-400"
                        />
                        @error('login')
                            <p class="mt-1 text-xs text-danger-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Input Kata Sandi -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-neutral-700 mb-1.5">
                            Kata Sandi
                        </label>
                        <input
                            type="password"
                            id="password"
                            wire:model="password"
                            placeholder="Masukkan kata sandi Anda"
                            autocomplete="current-password"
                            class="w-full px-3.5 py-2.5 rounded-md border text-sm transition focus:outline-none focus:ring-1 @error('password') border-danger-500 focus:ring-danger-500 @else border-neutral-300 focus:border-primary focus:ring-primary @enderror bg-white text-neutral-900 placeholder-neutral-400"
                        />
                        @error('password')
                            <p class="mt-1 text-xs text-danger-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between text-sm">
                        <label class="flex items-center space-x-2 cursor-pointer text-neutral-600 select-none">
                            <input
                                type="checkbox"
                                wire:model="remember"
                                class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4"
                            />
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Tombol Masuk -->
                    <div>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full h-11 px-4 bg-primary hover:bg-primary-700 active:bg-primary-800 text-white font-semibold rounded-lg text-sm transition cursor-pointer flex items-center justify-center relative disabled:opacity-80 disabled:cursor-wait shadow-sm overflow-hidden select-none"
                        >
                            <span wire:loading.remove wire:target="authenticate" class="inline-flex items-center justify-center gap-2">
                                <span>Masuk ke Sistem</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </span>
                            <span wire:loading.flex wire:target="authenticate" class="items-center justify-center gap-2.5">
                                <svg class="animate-spin h-4 w-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-100" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Memverifikasi Akun...</span>
                            </span>
                        </button>
                    </div>

                    <!-- Informasi Bantuan Role -->
                    <div class="mt-8 pt-6 border-t border-neutral-200">
                        <p class="text-xs text-center text-neutral-500">
                            Mengalami kendala saat login? Hubungi Administrator CBT sekolah untuk reset kata sandi atau aktivasi akun.
                        </p>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
