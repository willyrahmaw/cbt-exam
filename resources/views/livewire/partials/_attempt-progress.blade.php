@props(['attempt', 'totalSoal' => 0])

@if ($attempt && $totalSoal > 0)
    @php
        $answeredCount = min((int) ($attempt->answered_count ?? 0), (int) $totalSoal);
        $percent = (int) round(($answeredCount / $totalSoal) * 100);
        $barColor = match ($attempt->status) {
            'dilanggar' => 'bg-amber-500',
            'selesai', 'waktu_habis' => 'bg-emerald-600',
            default => $answeredCount >= $totalSoal ? 'bg-emerald-500' : 'bg-blue-600',
        };
    @endphp
    <div class="mt-2 w-36 max-w-full" title="{{ $answeredCount }} dari {{ $totalSoal }} soal terjawab ({{ $percent }}%)">
        <div class="flex items-center justify-between text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mb-1">
            <span>Progres</span>
            <span class="font-mono tabular-nums text-neutral-800 dark:text-neutral-200">{{ $answeredCount }}/{{ $totalSoal }}</span>
        </div>
        <div class="h-1.5 w-full rounded-full bg-neutral-200 dark:bg-neutral-700 overflow-hidden">
            <div class="h-full rounded-full transition-all duration-300 {{ $barColor }}" style="width: {{ $percent }}%"></div>
        </div>
    </div>
@endif
