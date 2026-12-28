@php
    $footerSchoolName = $cbtSchoolName ?? \App\Models\CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan');
    $globalFooterText = trim((string) \App\Models\CbtSetting::get('footer_text', ''));
    $globalFooterBadge = trim((string) \App\Models\CbtSetting::get('footer_badge', ''));
    $currentYear = date('Y');
    $renderedFooterText = $globalFooterText !== ''
        ? str_replace('{TAHUN}', $currentYear, $globalFooterText)
        : '';
    $resolvedBadge = $globalFooterBadge !== ''
        ? $globalFooterBadge
        : ($defaultFooterBadge ?? '');
@endphp
<footer class="no-print mt-auto shrink-0 border-t border-neutral-200/80 dark:border-neutral-800/80 bg-white/75 dark:bg-neutral-900/75 backdrop-blur-xs">
    <div class="w-full {{ $footerContainerClass ?? 'px-4 sm:px-6 lg:px-8' }} py-3 flex flex-col sm:flex-row items-center justify-between gap-1.5 text-[11px] font-medium text-neutral-500 dark:text-neutral-400">
        <span>
            @if ($renderedFooterText !== '')
                {{ $renderedFooterText }}
            @else
                &copy; {{ $currentYear }} <strong class="text-neutral-700 dark:text-neutral-200">{{ $footerSchoolName }}</strong>@if (! empty($footerSuffix)) &bull; {{ $footerSuffix }} @endif
            @endif
        </span>
        @if ($resolvedBadge !== '')
            <span class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                {{ $resolvedBadge }}
            </span>
        @endif
    </div>
</footer>
