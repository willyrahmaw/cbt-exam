@props([
    'tone' => 'primary', // primary | accent | success
    'title' => '',
    'subtitle' => null,
])

@php
    $tones = [
        'primary' => [
            'bg' => 'from-slate-900 via-primary-950 to-slate-950 dark:from-neutral-900 dark:via-primary-950/90 dark:to-neutral-950',
            'border' => 'border-primary-800/60 dark:border-primary-700/50',
            'topBar' => 'from-primary-400 via-sky-400 to-indigo-400',
            'orbA' => 'bg-primary-500/25',
            'orbB' => 'bg-sky-400/15',
            'leftStripe' => 'bg-primary-400',
            'watermark' => 'text-primary-300/10',
            'subtitleText' => 'text-slate-300',
        ],
        'accent' => [
            'bg' => 'from-slate-900 via-teal-950 to-slate-950 dark:from-neutral-900 dark:via-teal-950/85 dark:to-neutral-950',
            'border' => 'border-teal-800/60 dark:border-teal-700/50',
            'topBar' => 'from-teal-400 via-emerald-400 to-cyan-400',
            'orbA' => 'bg-teal-500/25',
            'orbB' => 'bg-emerald-400/15',
            'leftStripe' => 'bg-teal-400',
            'watermark' => 'text-teal-300/10',
            'subtitleText' => 'text-slate-300',
        ],
        'success' => [
            'bg' => 'from-emerald-950 via-slate-900 to-teal-950 dark:from-neutral-900 dark:via-emerald-950/85 dark:to-neutral-950',
            'border' => 'border-emerald-800/60 dark:border-emerald-700/50',
            'topBar' => 'from-emerald-400 via-lime-300 to-teal-400',
            'orbA' => 'bg-emerald-500/25',
            'orbB' => 'bg-teal-400/15',
            'leftStripe' => 'bg-emerald-400',
            'watermark' => 'text-emerald-300/10',
            'subtitleText' => 'text-slate-300',
        ],
    ];
    $t = $tones[$tone] ?? $tones['primary'];
@endphp

<section {{ $attributes->merge(['class' => "cbt-welcome-hero cbt-card-plain relative overflow-hidden rounded-none border {$t['border']} bg-gradient-to-br {$t['bg']} text-white shadow-md"]) }}>
    {{-- Top sharp accent gradient line --}}
    <div class="h-1 w-full bg-gradient-to-r {{ $t['topBar'] }}"></div>

    {{-- Architectural grid pattern + ambient glow --}}
    <div class="pointer-events-none absolute inset-0 opacity-20"
         style="background-image: linear-gradient(to right, rgba(255,255,255,0.08) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.08) 1px, transparent 1px); background-size: 28px 28px;">
    </div>
    <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full blur-3xl {{ $t['orbA'] }}"></div>
    <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full blur-3xl {{ $t['orbB'] }}"></div>

    {{-- Educational geometric ghost artwork (desktop subtle layer) --}}
    <svg class="pointer-events-none absolute right-6 top-1/2 -translate-y-1/2 h-44 w-44 {{ $t['watermark'] }} hidden sm:block" viewBox="0 0 160 160" fill="none" aria-hidden="true">
        <circle cx="80" cy="80" r="68" stroke="currentColor" stroke-width="1.2" stroke-dasharray="4 6"/>
        <circle cx="80" cy="80" r="46" stroke="currentColor" stroke-width="1"/>
        <path d="M80 34L124 54L80 74L36 54L80 34Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
        <path d="M52 62V88C52 96 64.5 104 80 104C95.5 104 108 96 108 88V62" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M124 54V86" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <rect x="28" y="114" width="104" height="10" stroke="currentColor" stroke-width="1.5"/>
    </svg>

    <div class="relative p-6 sm:p-8">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-6">
            {{-- Left: Avatar + Badges + Heading + Subtitle --}}
            <div class="flex items-start gap-4 min-w-0">
                @isset($avatar)
                    <div class="shrink-0">
                        {{ $avatar }}
                    </div>
                @endisset

                <div class="space-y-2.5 min-w-0">
                    @isset($badges)
                        <div class="flex flex-wrap items-center gap-2">
                            {{ $badges }}
                        </div>
                    @endisset

                    <div class="flex items-stretch gap-3">
                        <span class="hidden sm:block w-1 shrink-0 {{ $t['leftStripe'] }}"></span>
                        <div class="space-y-1 min-w-0">
                            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                                {{ $title }}
                            </h1>
                            @if ($subtitle)
                                <p class="text-xs sm:text-sm {{ $t['subtitleText'] }} leading-relaxed max-w-2xl">
                                    {{ $subtitle }}
                                </p>
                            @elseif (isset($description))
                                <div class="text-xs sm:text-sm {{ $t['subtitleText'] }} leading-relaxed max-w-2xl">
                                    {{ $description }}
                                </div>
                            @endif
                        </div>
                    </div>

                    @isset($meta)
                        <div class="pt-1 flex flex-wrap items-center gap-3 text-xs text-slate-300">
                            {{ $meta }}
                        </div>
                    @endisset
                </div>
            </div>

            {{-- Right: Quick Actions --}}
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0 xl:justify-end">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    </div>
</section>
