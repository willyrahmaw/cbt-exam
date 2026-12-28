@extends('layouts.evoting')

@section('content')
    <div class="min-h-[calc(100vh-130px)] flex items-center justify-center px-4 py-6 sm:py-10">
        @if (! $event)
            <div class="w-full max-w-md bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-8 sm:p-10 text-center space-y-4 shadow-sm">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center text-neutral-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h1 class="text-xl font-black text-neutral-900 dark:text-white">Bilik Suara Belum Dibuka</h1>
                <p class="text-sm text-neutral-500 dark:text-neutral-400 leading-relaxed">
                    Saat ini belum ada jadwal E-Voting OSIS (Pemilos) yang aktif. Silakan hubungi panitia untuk informasi lebih lanjut.
                </p>
            </div>
        @else
            <div class="w-full max-w-5xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl overflow-hidden shadow-xl shadow-neutral-900/5 dark:shadow-black/30">
                <!-- Garis Aksen Atas -->
                <div class="h-1.5 w-full bg-gradient-to-r from-primary via-indigo-500 to-primary"></div>

                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <!-- Kolom Kiri: Ilustrasi Pemilos OSIS (Bersih Tanpa Overlay) -->
                    @php
                        $customBilikImage = \App\Models\CbtSetting::get('evoting_bilik_image') ?: null;
                        $bilikImageUrl = $customBilikImage ? asset('storage/'.$customBilikImage) : asset('images/pemilos-bilik.jpg');
                    @endphp
                    <div class="lg:col-span-7 bg-neutral-100 dark:bg-neutral-800 min-h-[260px] lg:min-h-[520px] overflow-hidden">
                        <img
                            src="{{ $bilikImageUrl }}"
                            alt="Pemilihan Ketua dan Wakil Ketua OSIS"
                            class="w-full h-full object-cover object-center"
                        >
                    </div>

                    <!-- Kolom Kanan: Form Masuk Bilik Suara -->
                    <div class="lg:col-span-5 p-6 sm:p-8 flex flex-col justify-center space-y-5">
                        <div class="space-y-1">
                            <h1 class="text-xl font-black text-neutral-900 dark:text-white">Masuk Bilik Suara</h1>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                                Masukkan NIS / NIP dan token unik pada kartu pemilih Anda untuk mulai memilih.
                            </p>
                        </div>

                        @if (session('error'))
                            <div class="px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-semibold text-center">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if (! $event->isOpenForVoting())
                            <div class="px-4 py-5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-sm text-center leading-relaxed">
                                @if ($event->status === 'selesai')
                                    Pemungutan suara telah resmi ditutup.<br>Terima kasih atas partisipasi Anda!
                                @else
                                    Bilik suara belum dibuka. Silakan kembali sesuai jadwal pemilihan.
                                @endif
                            </div>
                        @else
                            @if ($event->allowsTokenLogin())
                                <form method="POST" action="{{ route('evoting.login-token') }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="event_id" value="{{ $event->id }}">

                                    <div>
                                        <label for="evoting-nis" class="block text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300 mb-1.5">
                                            NIS / NIP Pemilih
                                        </label>
                                        <input
                                            id="evoting-nis"
                                            type="text"
                                            name="nis"
                                            value="{{ old('nis', request('nis')) }}"
                                            required
                                            autocomplete="off"
                                            autofocus
                                            placeholder="Masukkan NIS atau NIP"
                                            class="w-full px-4 py-3 rounded-2xl border-2 border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-sm font-bold text-neutral-900 dark:text-white focus:outline-none focus:border-primary focus:bg-white dark:focus:bg-neutral-900 transition"
                                        />
                                    </div>

                                    <div x-data="{ showToken: false }">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label for="evoting-token" class="block text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                                                Token Pemilih
                                            </label>
                                            <span class="text-[11px] font-medium text-neutral-400">6 karakter unik</span>
                                        </div>
                                        <div class="relative">
                                            <input
                                                id="evoting-token"
                                                :type="showToken ? 'text' : 'password'"
                                                name="token"
                                                value="{{ old('token', request('token')) }}"
                                                required
                                                maxlength="12"
                                                autocomplete="off"
                                                placeholder="••••••"
                                                class="w-full px-4 pr-11 py-3 rounded-2xl border-2 border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-center font-mono text-2xl font-black uppercase tracking-[0.35em] text-neutral-900 dark:text-white focus:outline-none focus:border-primary focus:bg-white dark:focus:bg-neutral-900 transition"
                                            />
                                            <button
                                                type="button"
                                                @click="showToken = !showToken"
                                                class="absolute inset-y-0 right-0 px-3.5 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 cursor-pointer"
                                                :title="showToken ? 'Sembunyikan Token' : 'Tampilkan Token'"
                                                aria-label="Toggle visibilitas token"
                                            >
                                                <svg x-show="!showToken" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <svg x-show="showToken" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        class="w-full py-3.5 rounded-2xl bg-primary hover:bg-primary-700 active:scale-[0.99] text-white text-sm font-black uppercase tracking-wider shadow-md shadow-primary/25 cursor-pointer transition flex items-center justify-center gap-2"
                                    >
                                        <span>Masuk Bilik Suara</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif

                            @if ($event->allowsTokenLogin() && $event->allowsSsoLogin())
                                <div class="relative flex items-center">
                                    <div class="flex-grow border-t border-neutral-200 dark:border-neutral-800"></div>
                                    <span class="px-3 text-[11px] font-bold uppercase tracking-wider text-neutral-400">atau</span>
                                    <div class="flex-grow border-t border-neutral-200 dark:border-neutral-800"></div>
                                </div>
                            @endif

                            @if ($event->allowsSsoLogin())
                                @if ($authUser)
                                    @if ($ssoHasVoted)
                                        <div class="px-4 py-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-bold text-center">
                                            Anda ({{ $authUser->name }}) sudah menggunakan hak suara.
                                        </div>
                                    @else
                                        <a
                                            href="{{ route('evoting.bilik') }}"
                                            class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-black text-center shadow-sm transition flex items-center justify-center gap-2"
                                        >
                                            <span>Pilih sebagai {{ $authUser->name }}</span>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                            </svg>
                                        </a>
                                    @endif
                                @else
                                    <a
                                        href="{{ route('login') }}"
                                        class="block w-full py-3 rounded-2xl border-2 border-neutral-200 dark:border-neutral-700 hover:border-primary hover:text-primary text-neutral-700 dark:text-neutral-200 text-xs font-bold text-center transition"
                                    >
                                        Masuk Menggunakan Akun CBT
                                    </a>
                                @endif
                            @endif
                        @endif

                        <!-- Footer Keamanan -->
                        <div class="pt-4 border-t border-neutral-100 dark:border-neutral-800 flex flex-col items-center gap-1 text-center">
                            <div class="inline-flex items-center gap-1.5 text-[11px] font-bold text-neutral-600 dark:text-neutral-300">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>1 Pemilih = 1 Suara &bull; Pilihan Dijamin Rahasia</span>
                            </div>
                            @if ($event->allowsTokenLogin() && $event->isOpenForVoting())
                                <p class="text-[11px] text-neutral-400">
                                    Punya Kartu Pemilih? Scan QR Code pada kartu untuk isi otomatis.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
