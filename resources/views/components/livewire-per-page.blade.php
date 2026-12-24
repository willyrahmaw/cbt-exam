@props([
    'paginator' => null,
    'model' => 'perPage',
    'options' => [10, 15, 25, 50, 100],
])

<div class="no-print flex flex-wrap items-center gap-2 text-xs text-neutral-600 dark:text-neutral-300">
    <label class="font-medium">Tampilkan</label>
    <select
        wire:model.live="{{ $model }}"
        class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs font-bold cursor-pointer focus:outline-none focus:border-primary"
    >
        @foreach ($options as $opt)
            <option value="{{ $opt }}">{{ $opt }}</option>
        @endforeach
    </select>
    <span>data</span>
    @if ($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <span class="hidden sm:inline text-neutral-400">&bull;</span>
        <span class="hidden sm:inline text-[11px] text-neutral-500">
            Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong> dari <strong>{{ $paginator->total() }}</strong> data
        </span>
    @endif
</div>
