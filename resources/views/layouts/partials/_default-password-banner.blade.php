@if (auth()->check() && session('is_using_default_password', false) && ! request()->routeIs('profile', '*.profile'))
    <div class="no-print mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 px-4 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 shadow-xs">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
            </svg>
            <span>
                <strong>Keamanan Akun:</strong> Anda masih menggunakan <strong>kata sandi default</strong>. Segera ganti kata sandi Anda agar akun tetap aman.
            </span>
        </div>
        <a
            href="{{ route('profile', ['tab' => 'password']) }}"
            class="inline-flex items-center justify-center gap-1 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold transition shrink-0"
        >
            Ganti Kata Sandi &rarr;
        </a>
    </div>
@endif
