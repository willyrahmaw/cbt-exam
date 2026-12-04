@props(['href', 'active' => false, 'title', 'badge' => null])

@php
$itemClasses = $active
    ? 'cbt-nav-item-active font-semibold'
    : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100/80 dark:hover:bg-neutral-800/75 hover:text-neutral-900 dark:hover:text-white hover:translate-x-0.5';

$iconWrapperClasses = $active
    ? 'bg-white/20 text-white shadow-2xs'
    : 'bg-neutral-100/90 dark:bg-neutral-800/90 text-neutral-500 dark:text-neutral-400 group-hover:bg-white dark:group-hover:bg-neutral-700 group-hover:text-neutral-900 dark:group-hover:text-white group-hover:shadow-2xs';
@endphp

<a
    href="{{ $href }}"
    title="{{ $title }}"
    {{ $attributes }}
    class="cbt-nav-item flex items-center px-2.5 py-2 rounded-xl text-[13.5px] group my-0.5 relative {{ $itemClasses }}"
    :class="(sidebarCollapsed && !mobileSidebarOpen) ? 'justify-center' : 'justify-between'"
>
    <div class="flex items-center min-w-0" :class="(sidebarCollapsed && !mobileSidebarOpen) ? '' : 'space-x-3'">
        <span class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center transition-all duration-200 group-hover:scale-105 {{ $iconWrapperClasses }}">
            <span class="w-[18px] h-[18px] flex items-center justify-center [&>svg]:w-[18px] [&>svg]:h-[18px]">
                {{ $slot }}
            </span>
        </span>
        <span
            x-show="!sidebarCollapsed || mobileSidebarOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-x-1"
            x-transition:enter-end="opacity-100 translate-x-0"
            class="truncate tracking-[-0.01em]"
        >
            {{ $title }}
        </span>
    </div>

    @if ($badge)
        <span
            x-show="!sidebarCollapsed || mobileSidebarOpen"
            class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-accent-500 text-white shrink-0 shadow-2xs"
        >
            {{ $badge }}
        </span>
    @endif
</a>
