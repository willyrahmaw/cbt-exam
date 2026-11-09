@props(['href', 'active' => false, 'title', 'badge' => null])

@php
$classes = $active
    ? 'bg-primary text-white font-semibold shadow-xs'
    : 'text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 hover:text-neutral-900 dark:hover:text-white transition-colors duration-150';
@endphp

<a
    href="{{ $href }}"
    title="{{ $title }}"
    {{ $attributes }}
    class="flex items-center px-3 py-2.5 rounded-lg text-sm group my-0.5 relative transition-all {{ $classes }}"
    :class="sidebarCollapsed ? 'justify-center' : 'justify-between'"
>
    <div class="flex items-center min-w-0" :class="sidebarCollapsed ? '' : 'space-x-3'">
        <span class="shrink-0 w-5 h-5 flex items-center justify-center">
            {{ $slot }}
        </span>
        <span
            x-show="!sidebarCollapsed"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-x-1"
            x-transition:enter-end="opacity-100 translate-x-0"
            class="truncate"
        >
            {{ $title }}
        </span>
    </div>

    @if ($badge)
        <span
            x-show="!sidebarCollapsed"
            class="px-2 py-0.5 text-xs font-semibold rounded-full bg-accent-500 text-white shrink-0"
        >
            {{ $badge }}
        </span>
    @endif
</a>
