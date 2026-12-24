@props([
    'paginator' => null,
    'action' => url()->current(),
    'placeholder' => 'Cari data...',
    'perPageOptions' => [10, 15, 25, 50, 100],
    'defaultPerPage' => 15,
])

@php
    $currentSearch = trim((string) request()->query('q', ''));
    $currentPerPage = (int) request()->query('per_page', $defaultPerPage);
    if (! in_array($currentPerPage, $perPageOptions, true)) {
        $currentPerPage = $defaultPerPage;
    }
    $hiddenParams = collect(request()->query())
        ->except(['q', 'per_page', 'page'])
        ->all();
@endphp

<div class="no-print px-5 py-3 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ $action }}" class="flex flex-wrap items-center justify-between gap-3 w-full">
        @foreach ($hiddenParams as $k => $v)
            @if (is_scalar($v))
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endif
        @endforeach

        <div class="flex items-center gap-2 text-xs text-neutral-600 dark:text-neutral-300">
            <label for="dt-per-page-{{ md5($action) }}" class="font-medium">Tampilkan</label>
            <select
                id="dt-per-page-{{ md5($action) }}"
                name="per_page"
                onchange="this.form.submit()"
                class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs font-bold cursor-pointer"
            >
                @foreach ($perPageOptions as $opt)
                    <option value="{{ $opt }}" @selected($currentPerPage === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span>data</span>
            @if ($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <span class="hidden md:inline text-neutral-400">&bull;</span>
                <span class="hidden md:inline text-[11px] text-neutral-500">
                    Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong> dari <strong>{{ $paginator->total() }}</strong> data
                </span>
            @endif
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <div class="relative flex-1 sm:w-64">
                <input
                    type="search"
                    name="q"
                    value="{{ $currentSearch }}"
                    placeholder="{{ $placeholder }}"
                    class="w-full pl-3 pr-8 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs focus:outline-none focus:border-primary"
                >
            </div>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-neutral-800 hover:bg-neutral-900 dark:bg-neutral-700 dark:hover:bg-neutral-600 text-white text-xs font-bold cursor-pointer">
                Cari
            </button>
            @if ($currentSearch !== '')
                <a
                    href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => 1]) }}"
                    class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-xs font-semibold text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800"
                    title="Reset pencarian"
                >
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>
