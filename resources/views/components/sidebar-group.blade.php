@props(['title'])

<div class="px-3 pt-4 pb-1.5">
    <p
        x-show="!sidebarCollapsed || mobileSidebarOpen"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="text-[10.5px] font-bold uppercase tracking-[0.12em] text-neutral-400/90 dark:text-neutral-500 select-none truncate flex items-center gap-2"
    >
        <span>{{ $title }}</span>
        <span class="flex-1 h-px bg-gradient-to-r from-neutral-200/80 to-transparent dark:from-neutral-800"></span>
    </p>
    <div x-show="sidebarCollapsed && !mobileSidebarOpen" class="w-6 mx-auto border-t border-neutral-200/80 dark:border-neutral-800 my-1.5"></div>
</div>
