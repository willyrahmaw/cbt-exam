@php
    $loginBgSvg = ($loginUi['bg_mode'] ?? 'image') === 'text'
        ? \App\Services\LoginPageSettingsService::buildLoopingTextSvgUri(
            (string) ($loginUi['bg_text'] ?? ''),
            (string) ($loginUi['bg_text_color'] ?? '#64748b'),
            (int) ($loginUi['bg_text_size'] ?? 22),
            (int) ($loginUi['bg_text_rotate'] ?? -20)
        )
        : null;
@endphp
<div
    class="min-h-screen flex flex-col items-center {{ !empty($loginUi['show_demo_accounts']) ? 'justify-start' : 'justify-center' }} p-4 sm:p-6 lg:p-8 relative overflow-x-hidden"
    style="background-color: {{ $loginUi['bg_color'] ?? '#f3f4f6' }};"
    x-data
>
    <!-- Background Halaman Login (Gambar atau Teks Looping Penuh Layar) -->
    @if (($loginUi['bg_mode'] ?? 'image') === 'text')
        @php
            $loginLoopText = trim((string) ($loginUi['bg_text'] ?? $loginUi['school_name'] ?? 'CBT SEKOLAH'));
            $loginLoopSize = (int) ($loginUi['bg_text_size'] ?? 22);
            $loginLoopColor = (string) ($loginUi['bg_text_color'] ?? '#64748b');
            $loginLoopRotate = (int) ($loginUi['bg_text_rotate'] ?? -20);
        @endphp
        <div
            class="fixed inset-0 overflow-hidden pointer-events-none select-none"
            style="opacity: {{ ((int) ($loginUi['bg_opacity'] ?? 40)) / 100 }};"
        >
            <div
                class="absolute -inset-[55%] flex flex-wrap items-center justify-center content-center gap-x-3 gap-y-1"
                style="transform: rotate({{ $loginLoopRotate }}deg);"
            >
                @for ($i = 0; $i < 500; $i++)
                    <span
                        class="font-bold tracking-wide whitespace-nowrap leading-tight uppercase"
                        style="color: {{ $loginLoopColor }}; font-size: {{ $loginLoopSize }}px;"
                    >{{ $loginLoopText }}</span>
                @endfor
            </div>
        </div>
    @else
        <div
            class="fixed inset-0 {{ !empty($loginUi['bg_image_is_custom']) ? 'bg-cover bg-center' : 'bg-repeat bg-center' }} pointer-events-none"
            style="background-image: url('{{ $loginUi['bg_image_url'] ?? '/images/doodle-bg.jpg' }}'); {{ !empty($loginUi['bg_image_is_custom']) ? '' : 'background-size: 520px auto;' }} opacity: {{ ((int) ($loginUi['bg_opacity'] ?? 40)) / 100 }};"
        ></div>
    @endif

    <div class="w-full max-w-5xl flex flex-col gap-8 relative z-10 py-4 sm:py-6">
        
        <!-- Container Login 2 Sisi -->
        <div class="w-full bg-white rounded-2xl shadow-2xl border border-neutral-200/80 overflow-hidden flex flex-col lg:flex-row min-h-[600px] transition">
            
            <!-- Sisi Kiri: Gambar Edukasi / Logo Sekolah Elegan (Disembunyikan di Mobile) -->
            @if (($loginUi['cover_mode'] ?? 'cover') === 'logo')
                <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden min-h-[600px] flex-col items-center justify-center text-center p-10 text-white bg-gradient-to-br from-primary-700 via-primary-800 to-primary-950">
                    <div class="relative z-10 flex flex-col items-center max-w-sm">
                        <div class="mb-6">
                            <img
                                src="{{ $loginUi['cover_url'] ?? asset('images/login-cover-compressed.jpg') }}"
                                alt="{{ $loginUi['school_name'] ?? 'Logo Sekolah' }}"
                                class="w-56 h-56 object-contain drop-shadow-2xl"
                            >
                        </div>
                        <h2 class="text-2xl font-black tracking-tight leading-snug">
                            {{ $loginUi['app_title'] ?? 'CBT System • Asesmen Sekolah' }}
                        </h2>
                        <p class="text-sm font-semibold text-white/90 mt-2">
                            {{ $loginUi['school_name'] ?? config('app.name') }}
                        </p>
                        @if (!empty($loginUi['school_address']))
                            <p class="text-xs text-white/75 mt-1 leading-relaxed">
                                {{ $loginUi['school_address'] }}
                            </p>
                        @endif
                        @if (!empty($loginUi['school_vision']))
                            <p class="mt-4 px-4 py-2.5 rounded-xl bg-white/10 border border-white/15 text-xs italic text-white/95 leading-relaxed">
                                &ldquo;{{ $loginUi['school_vision'] }}&rdquo;
                            </p>
                        @endif
                        <div class="mt-6 pt-5 border-t border-white/20 w-full space-y-1">
                            <p class="text-xs text-white/85 font-medium">Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}</p>
                            <p class="text-[11px] text-white/65">Pastikan koneksi internet stabil &amp; patuhi tata tertib ujian.</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="hidden lg:block lg:w-1/2 relative overflow-hidden bg-neutral-900 min-h-[600px]">
                    <!-- Gambar Full Cover CBT & Education (dapat diubah dari Admin -> Tampilan Login) -->
                    <img
                        src="{{ $loginUi['cover_url'] ?? asset('images/login-cover-compressed.jpg') }}"
                        alt="{{ $loginUi['school_name'] ?? 'CBT & Digital School Education' }}"
                        class="absolute inset-0 w-full h-full object-cover object-center"
                    >
                    
                    <!-- Subtle Overlay Gradasi & Info Kaki -->
                    <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/90 via-neutral-950/20 to-transparent flex flex-col justify-between p-8 text-white">
                        <div class="flex items-center space-x-2">
                            <span class="px-3 py-1 rounded-full bg-neutral-900/85 backdrop-blur-sm border border-white/20 text-xs font-semibold text-accent-300">
                                {{ $loginUi['app_title'] ?? 'CBT System • Asesmen Sekolah' }}
                            </span>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs text-neutral-300 font-medium">Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}</p>
                            <p class="text-[11px] text-neutral-400">Pastikan koneksi internet stabil & patuhi tata tertib ujian.</p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Sisi Kanan: Form Login -->
            <div class="w-full lg:w-1/2 p-8 sm:p-12 flex flex-col justify-center bg-white" id="login-form-section">
                <div class="w-full max-w-md mx-auto">
                    @if (!empty($loginUi['show_school_header']))
                        <div class="{{ ($loginUi['cover_mode'] ?? 'cover') === 'logo' ? 'lg:hidden' : '' }} mb-6 pb-5 border-b border-neutral-200/80 flex flex-col items-center text-center">
                            @if (!empty($loginUi['logo_url']))
                                <img
                                    src="{{ $loginUi['logo_url'] }}"
                                    alt="Logo {{ $loginUi['school_name'] ?? 'Sekolah' }}"
                                    class="h-16 w-16 object-contain mb-2.5 drop-shadow-xs"
                                />
                            @endif
                            <h1 class="text-base sm:text-lg font-black text-neutral-900 uppercase tracking-tight leading-snug">
                                {{ $loginUi['school_name'] ?? config('app.name') }}
                            </h1>
                            @if (!empty($loginUi['school_address']))
                                <p class="text-xs text-neutral-500 mt-1 leading-relaxed max-w-sm">
                                    {{ $loginUi['school_address'] }}
                                </p>
                            @endif
                        </div>
                    @endif
                    <div class="mb-6 flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center space-x-2 mb-2 lg:hidden">
                                <div class="w-3 h-6 bg-primary rounded-xs"></div>
                                <span class="font-bold text-lg text-neutral-900">CBT System</span>
                            </div>
                            <h2 class="text-2xl font-black text-neutral-900 tracking-tight">Masuk ke Akun</h2>
                            <p class="text-sm text-neutral-500 mt-1">
                                @if (!empty($loginUi['show_demo_accounts']))
                                    Masukkan kredensial Anda atau pilih akun demo di bawah untuk masuk langsung.
                                @else
                                    Masukkan email, NISN/NIP, atau nomor peserta dan kata sandi Anda.
                                @endif
                            </p>
                        </div>
                        <a
                            href="{{ route('docs') }}"
                            target="_blank"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-primary bg-primary-50 hover:bg-primary-100 rounded-lg border border-primary-200 transition shadow-xs"
                            title="Buka Buku Panduan Pengguna Resmi CBT"
                        >
                            <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span class="hidden sm:inline">Buku Panduan</span>
                        </a>
                    </div>

                    <!-- Alert Feedback jika ada session message -->
                    @if ($prefilledFromQr)
                        <div class="mb-5 p-3.5 bg-primary-50 border border-primary-200 text-primary-800 text-xs sm:text-sm rounded-lg flex items-start space-x-2">
                            <svg class="w-5 h-5 shrink-0 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Username dan kata sandi telah diisi otomatis dari QR Kartu Peserta. Silakan klik <strong>Masuk</strong>.</span>
                        </div>
                    @endif

                    @if (session()->has('error'))
                        <div class="mb-5 p-3.5 bg-danger-50 border border-danger-200 text-danger-700 text-sm rounded-lg flex items-start space-x-2">
                            <svg class="w-5 h-5 shrink-0 text-danger-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    <form wire:submit.prevent="authenticate" class="space-y-4">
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
                        <div x-data="{ showPassword: false }">
                            <label for="password" class="block text-sm font-medium text-neutral-700 mb-1.5">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <input
                                    :type="showPassword ? 'text' : 'password'"
                                    id="password"
                                    wire:model="password"
                                    placeholder="Masukkan kata sandi Anda"
                                    autocomplete="current-password"
                                    class="w-full pl-3.5 pr-11 py-2.5 rounded-md border text-sm transition focus:outline-none focus:ring-1 @error('password') border-danger-500 focus:ring-danger-500 @else border-neutral-300 focus:border-primary focus:ring-primary @enderror bg-white text-neutral-900 placeholder-neutral-400"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                    :title="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-neutral-400 hover:text-neutral-700 focus:outline-none cursor-pointer transition"
                                >
                                    <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="showPassword" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                    </svg>
                                </button>
                            </div>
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
                    </form>

                    @if (!empty($loginUi['show_demo_accounts']))
                    <!-- Akses Cepat Demo 1-Klik (Admin, Guru, Siswa Utama) -->
                    <div class="mt-6 pt-5 border-t border-neutral-200">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-xs font-semibold text-neutral-700 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z"/>
                                </svg>
                                Login Cepat 1-Klik:
                            </span>
                            <a href="#daftar-semua-user" class="text-xs text-primary hover:text-primary-800 font-semibold inline-flex items-center gap-1 hover:underline">
                                <span>Semua User ({{ $roleCounts['all'] }})</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $featuredPengawas ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-2">
                            @if($featuredAdmin)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredAdmin->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-purple-50 hover:bg-purple-100 border border-purple-200 rounded-lg transition group cursor-pointer shadow-xs focus:ring-2 focus:ring-purple-400"
                                    title="Klik untuk login langsung sebagai Administrator"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-purple-800 flex items-center gap-1">
                                            <span>👑</span> Admin
                                        </span>
                                        <span class="text-[9px] font-medium bg-purple-200 text-purple-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredAdmin->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredGuru)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredGuru->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition group cursor-pointer shadow-xs focus:ring-2 focus:ring-blue-400"
                                    title="Klik untuk login langsung sebagai Guru"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-blue-800 flex items-center gap-1">
                                            <span>👨‍🏫</span> Guru
                                        </span>
                                        <span class="text-[9px] font-medium bg-blue-200 text-blue-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredGuru->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredPengawas)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredPengawas->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition group cursor-pointer shadow-xs focus:ring-2 focus:ring-amber-400"
                                    title="Klik untuk login langsung sebagai Pengawas Ujian"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-amber-800 flex items-center gap-1">
                                            <span>🛡️</span> Pengawas
                                        </span>
                                        <span class="text-[9px] font-medium bg-amber-200 text-amber-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredPengawas->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredSiswa)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredSiswa->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition group cursor-pointer shadow-xs focus:ring-2 focus:ring-emerald-400"
                                    title="Klik untuk login langsung sebagai Siswa"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-emerald-800 flex items-center gap-1">
                                            <span>🎓</span> Siswa
                                        </span>
                                        <span class="text-[9px] font-medium bg-emerald-200 text-emerald-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredSiswa->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredWaliKelas)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredWaliKelas->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg transition group cursor-pointer shadow-xs"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-teal-800">📋 Wali Kelas</span>
                                        <span class="text-[9px] font-medium bg-teal-200 text-teal-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredWaliKelas->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredWaka)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredWaka->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg transition group cursor-pointer shadow-xs"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-indigo-800">🏛️ Waka Akademik</span>
                                        <span class="text-[9px] font-medium bg-indigo-200 text-indigo-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredWaka->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredKs)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredKs->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition group cursor-pointer shadow-xs"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-rose-800">🎖️ Kepala Sekolah</span>
                                        <span class="text-[9px] font-medium bg-rose-200 text-rose-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredKs->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredSekretaris)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredSekretaris->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 rounded-lg transition group cursor-pointer shadow-xs"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-cyan-800">📑 Sekretaris</span>
                                        <span class="text-[9px] font-medium bg-cyan-200 text-cyan-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredSekretaris->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            @if($featuredPembina)
                                <button
                                    type="button"
                                    wire:click="quickLogin({{ $featuredPembina->id }})"
                                    wire:loading.attr="disabled"
                                    class="p-2.5 text-left bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg transition group cursor-pointer shadow-xs"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-sky-800">🔎 Pembina Dinas</span>
                                        <span class="text-[9px] font-medium bg-sky-200 text-sky-900 px-1.5 py-0.2 rounded-full">Klik</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-800 font-medium truncate mt-1">{{ $featuredPembina->email }}</div>
                                    <div class="text-[10px] text-neutral-500 font-mono">pw: password</div>
                                </button>
                            @endif

                            <a
                                href="{{ route('portal.orang-tua') }}"
                                class="p-2.5 text-left bg-neutral-50 hover:bg-neutral-100 border border-neutral-200 rounded-lg transition group shadow-xs block"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-neutral-800">👨‍👩‍👧 Portal Orang Tua</span>
                                    <span class="text-[9px] font-medium bg-neutral-200 text-neutral-800 px-1.5 py-0.2 rounded-full">Buka</span>
                                </div>
                                <div class="text-[11px] text-neutral-600 truncate mt-1">NIS + PIN Anak</div>
                                <div class="text-[10px] text-neutral-400 font-mono">/portal/orang-tua</div>
                            </a>
                        </div>
                    </div>

                    <!-- Informasi Bantuan Role -->
                    <div class="mt-5 pt-4 border-t border-neutral-100">
                        <p class="text-[11px] text-center text-neutral-400">
                            CBT System Terpadu &bull; Silakan klik salah satu akun di bawah untuk mencoba sistem dengan berbagai hak akses.
                        </p>
                    </div>
                    @else
                        <div class="mt-6 pt-4 border-t border-neutral-100 flex items-center justify-between text-xs text-neutral-500">
                            <span>Akses wali murid:</span>
                            <a href="{{ route('portal.orang-tua') }}" class="font-semibold text-primary hover:underline">
                                Portal Orang Tua &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        @if (!empty($loginUi['show_demo_accounts']))
        <!-- Section Direktori Semua Pengguna & Akses Cepat Login -->
        <div id="daftar-semua-user" class="w-full bg-white rounded-2xl shadow-xl border border-neutral-200/80 overflow-hidden transition">
            
            <!-- Header Panel -->
            <div class="p-5 sm:p-6 bg-gradient-to-r from-neutral-50 via-white to-neutral-50 border-b border-neutral-200">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <h3 class="text-lg font-bold text-neutral-900 tracking-tight flex items-center gap-2">
                                <span>Daftar Akun Pengguna & Akses Cepat Login</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-primary-50 text-primary-700 font-semibold border border-primary-200">
                                    {{ $roleCounts['all'] }} Akun Tersedia
                                </span>
                            </h3>
                        </div>
                        <p class="text-xs text-neutral-500 mt-1">
                            Pilih akun yang diinginkan. Username dan password sudah tertera, cukup klik tombol <span class="font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">⚡ Klik lalu Login</span> untuk langsung masuk ke sistem tanpa mengetik.
                        </p>
                    </div>

                    <!-- Badge Info Kata Sandi Global -->
                    <div class="shrink-0 flex items-center gap-2 px-3 py-2 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                        <div>
                            <span class="font-medium text-neutral-600">Kata Sandi Default:</span>
                            <code class="px-1.5 py-0.5 bg-amber-100 font-bold font-mono text-amber-950 rounded">password</code>
                            <span class="text-[11px] text-amber-700 block sm:inline sm:ml-1">(atau NISN untuk siswa)</span>
                        </div>
                    </div>
                </div>

                <!-- Toolbar Filter & Search -->
                <div class="mt-5 flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
                    
                    <!-- Role Filter Tabs -->
                    <div class="flex flex-wrap items-center gap-1.5 bg-neutral-100 p-1 rounded-lg border border-neutral-200/80">
                        <button
                            type="button"
                            wire:click="$set('userRoleFilter', 'all')"
                            class="px-3 py-1.5 rounded-md text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 {{ $userRoleFilter === 'all' ? 'bg-white text-neutral-900 shadow-xs' : 'text-neutral-600 hover:text-neutral-900' }}"
                        >
                            <span>🌐 Semua</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $userRoleFilter === 'all' ? 'bg-neutral-200 text-neutral-800' : 'bg-neutral-200/60 text-neutral-600' }}">{{ $roleCounts['all'] }}</span>
                        </button>

                        <button
                            type="button"
                            wire:click="$set('userRoleFilter', 'admin')"
                            class="px-3 py-1.5 rounded-md text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 {{ $userRoleFilter === 'admin' ? 'bg-purple-600 text-white shadow-xs' : 'text-neutral-600 hover:text-purple-700' }}"
                        >
                            <span>👑 Admin</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $userRoleFilter === 'admin' ? 'bg-purple-700 text-white' : 'bg-neutral-200/60 text-neutral-600' }}">{{ $roleCounts['admin'] }}</span>
                        </button>

                        <button
                            type="button"
                            wire:click="$set('userRoleFilter', 'guru')"
                            class="px-3 py-1.5 rounded-md text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 {{ $userRoleFilter === 'guru' ? 'bg-blue-600 text-white shadow-xs' : 'text-neutral-600 hover:text-blue-700' }}"
                        >
                            <span>👨‍🏫 Guru</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $userRoleFilter === 'guru' ? 'bg-blue-700 text-white' : 'bg-neutral-200/60 text-neutral-600' }}">{{ $roleCounts['guru'] }}</span>
                        </button>

                        <button
                            type="button"
                            wire:click="$set('userRoleFilter', 'pengawas')"
                            class="px-3 py-1.5 rounded-md text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 {{ $userRoleFilter === 'pengawas' ? 'bg-amber-600 text-white shadow-xs' : 'text-neutral-600 hover:text-amber-700' }}"
                        >
                            <span>🛡️ Pengawas</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $userRoleFilter === 'pengawas' ? 'bg-amber-700 text-white' : 'bg-neutral-200/60 text-neutral-600' }}">{{ $roleCounts['pengawas'] }}</span>
                        </button>

                        <button
                            type="button"
                            wire:click="$set('userRoleFilter', 'siswa')"
                            class="px-3 py-1.5 rounded-md text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 {{ $userRoleFilter === 'siswa' ? 'bg-emerald-600 text-white shadow-xs' : 'text-neutral-600 hover:text-emerald-700' }}"
                        >
                            <span>🎓 Siswa</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $userRoleFilter === 'siswa' ? 'bg-emerald-700 text-white' : 'bg-neutral-200/60 text-neutral-600' }}">{{ $roleCounts['siswa'] }}</span>
                        </button>

                        @foreach ([
                            'wali_kelas' => '📋 Wali Kelas',
                            'waka_akademik' => '🏛️ Waka',
                            'kepala_sekolah' => '🎖️ Kepsek',
                            'pengawas_pembina' => '🔎 Pembina',
                        ] as $rKey => $rLabel)
                            <button
                                type="button"
                                wire:click="$set('userRoleFilter', '{{ $rKey }}')"
                                class="px-3 py-1.5 rounded-md text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 {{ $userRoleFilter === $rKey ? 'bg-indigo-600 text-white shadow-xs' : 'text-neutral-600 hover:text-indigo-700' }}"
                            >
                                <span>{{ $rLabel }}</span>
                                <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $userRoleFilter === $rKey ? 'bg-indigo-700 text-white' : 'bg-neutral-200/60 text-neutral-600' }}">{{ $roleCounts[$rKey] ?? 0 }}</span>
                            </button>
                        @endforeach
                    </div>

                    <!-- Search Input & Per Page -->
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1 md:w-80">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-neutral-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="userSearch"
                                placeholder="Cari nama, email, NIP, NISN, kelas..."
                                class="w-full pl-9 pr-8 py-2 rounded-lg border border-neutral-300 text-xs text-neutral-800 placeholder-neutral-400 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary bg-white shadow-xs"
                            />
                            @if(!empty($userSearch))
                                <button
                                    type="button"
                                    wire:click="$set('userSearch', '')"
                                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-neutral-400 hover:text-neutral-600 cursor-pointer"
                                    title="Hapus pencarian"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            @endif
                        </div>

                        <!-- Per Page Selector -->
                        <select
                            wire:model.live="perPage"
                            class="py-2 px-2.5 rounded-lg border border-neutral-300 text-xs text-neutral-700 bg-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-xs"
                            title="Jumlah item per halaman"
                        >
                            <option value="10">10 / hal</option>
                            <option value="20">20 / hal</option>
                            <option value="50">50 / hal</option>
                        </select>
                    </div>

                </div>
            </div>

            <!-- Tabel Daftar Pengguna -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-neutral-50/80 border-b border-neutral-200 text-neutral-600 font-semibold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-4 sm:px-6">Pengguna</th>
                            <th class="py-3 px-4">Role</th>
                            <th class="py-3 px-4">Username / ID Login</th>
                            <th class="py-3 px-4">Kata Sandi</th>
                            <th class="py-3 px-4 sm:px-6 text-right">Aksi Login</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200/80">
                        @forelse($users as $u)
                            <tr class="hover:bg-neutral-50/90 transition group">
                                
                                <!-- Kolom Pengguna -->
                                <td class="py-3.5 px-4 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs shrink-0 select-none {{ $u->role === 'admin' ? 'bg-purple-100 text-purple-700 border border-purple-200' : ($u->role === 'guru' ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200') }}">
                                            {{ strtoupper(substr($u->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-neutral-900 truncate flex items-center gap-1.5">
                                                <span>{{ $u->name }}</span>
                                            </div>
                                            <div class="text-[11px] text-neutral-500 truncate">
                                                @if($u->role === 'siswa')
                                                    <span class="inline-flex items-center text-neutral-600 font-medium">
                                                        Kelas: {{ $u->kelas?->nama ?? 'Umum' }}
                                                    </span>
                                                @elseif($u->role === 'guru')
                                                    <span class="inline-flex items-center text-neutral-600 font-medium">
                                                        {{ $u->mataPelajarans->first()?->nama ?? 'Guru Mata Pelajaran' }}
                                                    </span>
                                                @elseif($u->role === 'pengawas')
                                                    <span class="inline-flex items-center text-amber-700 font-medium">
                                                        Pengawas Ruang Ujian
                                                    </span>
                                                @elseif(in_array($u->role, ['wali_kelas', 'waka_akademik', 'kepala_sekolah', 'pengawas_pembina'], true))
                                                    <span class="inline-flex items-center text-indigo-700 font-medium">
                                                        {{ ucwords(str_replace('_', ' ', $u->role)) }}
                                                    </span>
                                                @else
                                                    <span class="text-purple-600 font-medium">Super Administrator</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kolom Role -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($u->role === 'admin')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                            <span>👑</span> Admin
                                        </span>
                                    @elseif($u->role === 'guru')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                            <span>👨‍🏫</span> Guru
                                        </span>
                                    @elseif($u->role === 'pengawas')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <span>🛡️</span> Pengawas
                                        </span>
                                    @elseif($u->role === 'wali_kelas')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-teal-100 text-teal-800 border border-teal-200">
                                            <span>📋</span> Wali Kelas
                                        </span>
                                    @elseif($u->role === 'waka_akademik')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                            <span>🏛️</span> Waka Akademik
                                        </span>
                                    @elseif($u->role === 'kepala_sekolah')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                            <span>🎖️</span> Kepala Sekolah
                                        </span>
                                    @elseif($u->role === 'pengawas_pembina')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800 border border-sky-200">
                                            <span>🔎</span> Pembina Dinas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <span>🎓</span> Siswa
                                        </span>
                                    @endif
                                </td>

                                <!-- Kolom Username / ID Login -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-1.5">
                                            <code class="px-2 py-0.5 bg-neutral-100 text-neutral-900 rounded font-mono font-medium text-[11px] border border-neutral-200 select-all">
                                                {{ $u->email }}
                                            </code>
                                        </div>
                                        @if(!empty($u->nomor_induk) || !empty($u->nomor_peserta))
                                            <div class="text-[10px] text-neutral-500 font-mono flex flex-wrap gap-2">
                                                @if(!empty($u->nomor_induk))
                                                    <span>{{ $u->role === 'guru' ? 'NIP' : 'NISN' }}: <strong class="text-neutral-700 select-all">{{ $u->nomor_induk }}</strong></span>
                                                @endif
                                                @if(!empty($u->nomor_peserta))
                                                    <span>No. Peserta: <strong class="text-neutral-700 select-all">{{ $u->nomor_peserta }}</strong></span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <!-- Kolom Kata Sandi -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <code class="px-2 py-0.5 bg-neutral-100 font-mono font-semibold text-neutral-800 rounded border border-neutral-200 select-all">
                                            password
                                        </code>
                                    </div>
                                    @if($u->role === 'siswa' && !empty($u->nomor_induk))
                                        <div class="text-[10px] text-neutral-400 mt-0.5">
                                            atau NISN: <code class="font-mono text-neutral-600 select-all">{{ $u->nomor_induk }}</code>
                                        </div>
                                    @endif
                                </td>

                                <!-- Kolom Aksi Login Cepat -->
                                <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        
                                        <!-- Tombol Isi Form (Tanpa Login Langsung) -->
                                        <button
                                            type="button"
                                            wire:click="fillCredentials('{{ $u->email }}', 'password')"
                                            class="px-2.5 py-1.5 text-[11px] font-medium rounded-md text-neutral-600 bg-neutral-100 hover:bg-neutral-200 border border-neutral-300 transition cursor-pointer"
                                            title="Salin kredensial ke formulir login di atas"
                                        >
                                            Isi Form
                                        </button>

                                        <!-- Tombol Utama: Klik lalu Langsung Login -->
                                        <button
                                            type="button"
                                            wire:click="quickLogin({{ $u->id }})"
                                            wire:loading.attr="disabled"
                                            class="px-3 py-1.5 text-[11px] font-bold rounded-md text-white bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 transition cursor-pointer shadow-xs inline-flex items-center gap-1.5 disabled:opacity-75 focus:ring-2 focus:ring-emerald-400"
                                            title="Klik untuk langsung login sebagai {{ $u->name }}"
                                        >
                                            <span wire:loading.remove wire:target="quickLogin({{ $u->id }})" class="inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                                </svg>
                                                <span>⚡ Klik lalu Login</span>
                                            </span>
                                            <span wire:loading.flex wire:target="quickLogin({{ $u->id }})" class="items-center gap-1">
                                                <svg class="animate-spin w-3 h-3 text-white" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-100" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <span>Masuk...</span>
                                            </span>
                                        </button>

                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-4 text-center text-neutral-500">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <svg class="w-10 h-10 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <p class="text-sm font-medium text-neutral-700">Tidak ada pengguna yang cocok</p>
                                        <p class="text-xs text-neutral-400">Kata kunci "{{ $userSearch }}" tidak ditemukan pada role yang dipilih.</p>
                                        <button
                                            type="button"
                                            wire:click="resetUserFilters"
                                            class="mt-2 px-3 py-1.5 text-xs font-semibold text-primary bg-primary-50 hover:bg-primary-100 rounded-md transition border border-primary-200 cursor-pointer"
                                        >
                                            Reset Filter Pencarian
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer & Navigasi Paginasi -->
            @if($users->hasPages())
                <div class="p-4 sm:px-6 bg-neutral-50 border-t border-neutral-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="text-xs text-neutral-500">
                        Menampilkan <span class="font-semibold text-neutral-700">{{ $users->firstItem() ?? 0 }}</span> sampai <span class="font-semibold text-neutral-700">{{ $users->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-neutral-900">{{ $users->total() }}</span> pengguna
                    </div>
                    <div class="w-full sm:w-auto">
                        {{ $users->links() }}
                    </div>
                </div>
            @endif

        </div>
        @endif

    </div>
</div>

<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('scroll-to-top', () => {
            const formSection = document.getElementById('login-form-section');
            if (formSection) {
                formSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    });
</script>
