@props([
    'title',
    'value',
    'subtitle' => null,
    'tone' => 'primary',
    'href' => null,
    'actionLabel' => null,
    'compact' => false,
    'pulse' => false,
    'valueClass' => '',
    'subtitleClass' => '',
])

@php
$palettes = [
    'primary' => [
        'surface' => 'from-white via-white to-primary-50/70 dark:from-neutral-900 dark:via-neutral-900 dark:to-primary-950/30 hover:border-primary-300 dark:hover:border-primary-700',
        'bar' => 'from-primary-500 to-indigo-500',
        'orb' => 'bg-primary-400/20 dark:bg-primary-500/15',
        'iconBox' => 'bg-gradient-to-br from-primary-500 to-blue-600 text-white shadow-md shadow-primary-500/25',
        'watermark' => 'text-primary-600 dark:text-primary-400',
        'accentText' => 'text-primary-700 dark:text-primary-300',
        'footerBg' => 'bg-primary-50/40 dark:bg-neutral-800/50',
    ],
    'accent' => [
        'surface' => 'from-white via-white to-accent-50/70 dark:from-neutral-900 dark:via-neutral-900 dark:to-accent-950/30 hover:border-accent-300 dark:hover:border-accent-700',
        'bar' => 'from-accent-500 to-teal-500',
        'orb' => 'bg-accent-400/20 dark:bg-accent-500/15',
        'iconBox' => 'bg-gradient-to-br from-accent-500 to-teal-600 text-white shadow-md shadow-accent-500/25',
        'watermark' => 'text-accent-600 dark:text-accent-400',
        'accentText' => 'text-accent-700 dark:text-accent-300',
        'footerBg' => 'bg-accent-50/40 dark:bg-neutral-800/50',
    ],
    'success' => [
        'surface' => 'from-white via-white to-success-50/70 dark:from-neutral-900 dark:via-neutral-900 dark:to-success-950/30 hover:border-success-300 dark:hover:border-success-700',
        'bar' => 'from-success-500 to-emerald-500',
        'orb' => 'bg-success-400/20 dark:bg-success-500/15',
        'iconBox' => 'bg-gradient-to-br from-success-500 to-emerald-600 text-white shadow-md shadow-success-500/25',
        'watermark' => 'text-success-600 dark:text-success-400',
        'accentText' => 'text-success-700 dark:text-success-300',
        'footerBg' => 'bg-success-50/40 dark:bg-neutral-800/50',
    ],
    'warning' => [
        'surface' => 'from-white via-white to-warning-50/80 dark:from-neutral-900 dark:via-neutral-900 dark:to-warning-950/30 hover:border-warning-300 dark:hover:border-warning-700',
        'bar' => 'from-warning-500 to-amber-500',
        'orb' => 'bg-warning-400/25 dark:bg-warning-500/15',
        'iconBox' => 'bg-gradient-to-br from-warning-500 to-amber-600 text-white shadow-md shadow-warning-500/25',
        'watermark' => 'text-warning-600 dark:text-warning-400',
        'accentText' => 'text-warning-700 dark:text-warning-300',
        'footerBg' => 'bg-warning-50/40 dark:bg-neutral-800/50',
    ],
    'danger' => [
        'surface' => 'from-white via-white to-danger-50/75 dark:from-neutral-900 dark:via-neutral-900 dark:to-danger-950/30 hover:border-danger-300 dark:hover:border-danger-700',
        'bar' => 'from-danger-500 to-rose-500',
        'orb' => 'bg-danger-400/20 dark:bg-danger-500/15',
        'iconBox' => 'bg-gradient-to-br from-danger-500 to-rose-600 text-white shadow-md shadow-danger-500/25',
        'watermark' => 'text-danger-600 dark:text-danger-400',
        'accentText' => 'text-danger-700 dark:text-danger-300',
        'footerBg' => 'bg-danger-50/40 dark:bg-neutral-800/50',
    ],
    'neutral' => [
        'surface' => 'from-white via-white to-neutral-100/80 dark:from-neutral-900 dark:via-neutral-900 dark:to-neutral-800/40 hover:border-neutral-300 dark:hover:border-neutral-600',
        'bar' => 'from-neutral-600 to-neutral-800',
        'orb' => 'bg-neutral-400/20 dark:bg-neutral-600/20',
        'iconBox' => 'bg-gradient-to-br from-neutral-700 to-neutral-900 text-white shadow-md shadow-neutral-500/20',
        'watermark' => 'text-neutral-600 dark:text-neutral-400',
        'accentText' => 'text-neutral-700 dark:text-neutral-300',
        'footerBg' => 'bg-neutral-100/60 dark:bg-neutral-800/60',
    ],
];

$p = $palettes[$tone] ?? $palettes['primary'];
@endphp

<div {{ $attributes->merge(['class' => "cbt-card-lift group relative overflow-hidden rounded-none border border-neutral-200/80 dark:border-neutral-800 bg-gradient-to-br {$p['surface']} shadow-xs flex flex-col justify-between"]) }}>
    <!-- Aksen Garis Atas Minimalis -->
    <div class="h-1 w-full bg-gradient-to-r {{ $p['bar'] }} opacity-85"></div>

    <!-- Ambient Glow Halus -->
    <div class="pointer-events-none absolute -top-10 -right-10 w-28 h-28 rounded-full {{ $p['orb'] }} blur-2xl transition-transform duration-500 group-hover:scale-125"></div>

    <!-- Ghost Watermark Element di Sudut Kanan Bawah (Modern AdminLTE Vibe) -->
    <div class="pointer-events-none absolute -bottom-3 -right-3 {{ $compact ? 'w-20 h-20' : 'w-24 h-24' }} {{ $p['watermark'] }} opacity-[0.07] dark:opacity-[0.10] -rotate-12 transition-all duration-300 ease-out group-hover:opacity-[0.13] group-hover:scale-110 group-hover:-rotate-3 [&>svg]:w-full [&>svg]:h-full">
        {{ $slot }}
    </div>

    <!-- Konten Utama Card -->
    <div class="relative {{ $compact ? 'p-4' : 'p-5' }} flex-1">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-neutral-500 dark:text-neutral-400 truncate">
                    {{ $title }}
                </p>
                <div class="mt-2 flex items-baseline gap-2 flex-wrap">
                    <span class="{{ $compact ? 'text-2xl' : 'text-3xl' }} font-black tracking-tight tabular-nums text-neutral-900 dark:text-white {{ $valueClass }}">
                        {{ $value }}
                    </span>
                    @if ($compact && $subtitle)
                        <span class="text-[11px] font-semibold inline-flex items-center gap-1 {{ $subtitleClass ?: $p['accentText'] }}">
                            @if ($pulse)
                                <span class="w-1.5 h-1.5 rounded-full bg-current animate-ping"></span>
                            @endif
                            <span>{{ $subtitle }}</span>
                        </span>
                    @endif
                </div>
            </div>

            <!-- Icon Badge Bergradasi -->
            <div class="cbt-stat-icon {{ $compact ? 'w-10 h-10 rounded-xl' : 'w-11 h-11 rounded-2xl' }} {{ $p['iconBox'] }} flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105 [&>svg]:w-5 [&>svg]:h-5">
                {{ $slot }}
            </div>
        </div>

        @isset($meta)
            <div class="mt-2">
                {{ $meta }}
            </div>
        @endisset
    </div>

    <!-- Footer Strip Opsional dengan Tautan Interaktif -->
    @if (!$compact && ($subtitle || ($href && $actionLabel)))
        <div class="relative px-5 py-2.5 {{ $p['footerBg'] }} border-t border-neutral-100/90 dark:border-neutral-800/80 flex items-center justify-between text-xs">
            <span class="text-neutral-500 dark:text-neutral-400 font-medium truncate">
                {{ $subtitle ?? '' }}
            </span>
            @if ($href)
                <a
                    href="{{ $href }}"
                    class="inline-flex items-center gap-1 font-bold {{ $p['accentText'] }} hover:underline shrink-0 ml-2 group-hover:translate-x-0.5 transition-transform"
                >
                    <span>{{ $actionLabel ?? 'Lihat' }}</span>
                    <span>&rarr;</span>
                </a>
            @endif
        </div>
    @endif
</div>
