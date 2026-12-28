@extends('layouts.evoting')

@section('content')
    <div class="max-w-xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-8 sm:p-10 text-center space-y-5 shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 flex items-center justify-center">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-black text-neutral-900 dark:text-white">
                    {{ $alreadyVoted ? 'Hak Suara Sudah Digunakan' : 'Terima Kasih Telah Memilih!' }}
                </h1>
                <p class="text-sm text-neutral-600 dark:text-neutral-300 leading-relaxed">
                    Suara Anda pada <strong>{{ $eventTitle }}</strong> telah tercatat secara <strong>sah dan rahasia</strong>.
                    Untuk menjaga kerahasiaan (LUBERJURDIL), pilihan Anda tidak ditampilkan di layar ini.
                </p>
            </div>

            <div class="pt-3 flex flex-col sm:flex-row items-center justify-center gap-3">
                @if ($mode === 'sso' && auth()->check())
                    <a href="{{ auth()->user()->isSiswa() ? route('siswa.dashboard') : url('/') }}" class="w-full sm:w-auto px-6 py-3 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-black">
                        Kembali ke Dashboard
                    </a>
                @else
                    <a href="{{ route('evoting.index') }}" class="w-full sm:w-auto px-6 py-3 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-black">
                        Selesai (Pemilih Berikutnya)
                    </a>
                @endif
            </div>

            @if ($mode !== 'sso')
                <p class="text-[11px] text-neutral-400" x-data="{ sec: 6 }" x-init="const t = setInterval(() => { sec--; if (sec <= 0) { clearInterval(t); window.location.href = '{{ route('evoting.index') }}'; } }, 1000)">
                    Otomatis kembali ke halaman awal dalam <strong x-text="sec">6</strong> detik...
                </p>
            @endif
        </div>
    </div>
@endsection
