@props(['title'])

<div class="px-3 pt-5 pb-1">
    <p 
        x-show="!sidebarCollapsed" 
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-neutral-500 select-none truncate"
    >
        {{ $title }}
    </p>
    <div x-show="sidebarCollapsed" class="w-full border-t border-neutral-200 dark:border-neutral-800 my-1"></div>
</div>
