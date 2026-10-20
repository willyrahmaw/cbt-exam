@props([
    'placeholder' => '-- Pilih --',
    'searchPlaceholder' => 'Ketik untuk mencari...',
    'containerClass' => 'relative w-full',
    'buttonClass' => 'w-full px-3.5 py-2.5 text-sm rounded-md border border-neutral-300 dark:border-neutral-700 focus:outline-none focus:border-primary text-neutral-900 dark:text-white bg-white dark:bg-neutral-800 flex items-center justify-between text-left shadow-xs transition cursor-pointer',
])

<div
    x-data="searchableSelect({ placeholder: @js($placeholder) })"
    @click.outside="closeDropdown()"
    @keydown.escape.window="closeDropdown()"
    class="{{ $containerClass }}"
>
    <!-- Hidden native select for Livewire wire:model binding & native accessibility -->
    <select
        x-ref="nativeSelect"
        {{ $attributes->merge(['class' => 'sr-only']) }}
        tabindex="-1"
        aria-hidden="true"
    >
        {{ $slot }}
    </select>

    <!-- Trigger Button -->
    <button
        type="button"
        @click="toggleDropdown()"
        :disabled="disabled"
        :class="disabled ? 'opacity-60 bg-neutral-100 dark:bg-neutral-800 cursor-not-allowed' : '{{ $buttonClass }}'"
        class="{{ $buttonClass }}"
    >
        <span
            x-text="selectedLabel || placeholder"
            :class="(!selectedValue && selectedValue !== 0) ? 'text-neutral-400 dark:text-neutral-500 font-normal' : 'text-neutral-900 dark:text-white font-medium'"
            class="truncate block pr-2"
        >
            {{ $placeholder }}
        </span>

        <span class="pointer-events-none flex items-center text-neutral-400 dark:text-neutral-500 shrink-0">
            <svg
                class="w-4 h-4 transition-transform duration-150"
                :class="open ? 'rotate-180 text-primary' : 'text-neutral-400 dark:text-neutral-500'"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </span>
    </button>

    <!-- Dropdown Menu with Search -->
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-50 mt-1 w-full bg-white dark:bg-neutral-800 rounded-md border border-neutral-200 dark:border-neutral-700 shadow-lg p-1.5"
    >
        <!-- Search Input -->
        <div class="relative mb-1">
            <input
                x-ref="searchInput"
                x-model="search"
                type="text"
                placeholder="{{ $searchPlaceholder }}"
                @keydown.arrow-down.prevent="highlightNext()"
                @keydown.arrow-up.prevent="highlightPrev()"
                @keydown.enter.prevent="selectHighlighted()"
                class="w-full px-2.5 py-1.5 text-xs rounded border border-neutral-300 dark:border-neutral-600 focus:outline-none focus:border-primary pl-7 text-neutral-900 dark:text-white bg-neutral-50 dark:bg-neutral-900"
            />
            <svg
                class="w-3.5 h-3.5 text-neutral-400 dark:text-neutral-500 absolute left-2 top-2 pointer-events-none"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>

        <!-- Options List -->
        <ul x-ref="optionsList" class="max-h-56 overflow-y-auto divide-y divide-neutral-100 dark:divide-neutral-700 text-xs">
            <template x-for="(opt, idx) in filteredOptions" :key="opt.value + '-' + idx">
                <li
                    data-option-item
                    @click="chooseOption(opt)"
                    @mouseenter="highlightedIndex = idx"
                    :class="{
                        'bg-primary-50 dark:bg-primary-950/60 text-primary dark:text-primary-400 font-bold': opt.value == selectedValue,
                        'bg-neutral-100 dark:bg-neutral-700 text-neutral-900 dark:text-white': highlightedIndex === idx && opt.value != selectedValue,
                        'text-neutral-800 dark:text-neutral-200': highlightedIndex !== idx && opt.value != selectedValue,
                        'opacity-50 cursor-not-allowed': opt.disabled
                    }"
                    class="px-2.5 py-1.5 rounded cursor-pointer flex items-center justify-between transition-colors"
                >
                    <span x-text="opt.label" class="truncate pr-2"></span>
                    <svg
                        x-show="opt.value == selectedValue"
                        class="w-3.5 h-3.5 text-primary dark:text-primary-400 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </li>
            </template>

            <!-- Pesan jika tidak ada hasil pencarian -->
            <li x-show="filteredOptions.length === 0" class="px-2.5 py-3 text-center text-neutral-400 dark:text-neutral-500 text-xs">
                Tidak ada pilihan ditemukan
            </li>
        </ul>
    </div>
</div>
