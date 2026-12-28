@extends('layouts.evoting')

@section('content')
    <div
        class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6"
        x-data="{
            state: @js($data),
            eventId: {{ $event?->id ?? 0 }},
            init() {
                if (!this.eventId) return;
                setInterval(async () => {
                    try {
                        const res = await fetch('{{ route('evoting.live.data') }}?event=' + this.eventId);
                        if (!res.ok) return;
                        const json = await res.json();
                        if (json.ok && json.data) this.state = json.data;
                    } catch (e) {}
                }, 5000);
            }
        }"
    >
        @if (! $event)
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-10 text-center text-sm text-neutral-500">
                Belum ada event pemilihan untuk ditampilkan.
            </div>
        @else
            <!-- Header Realtime Perolehan Suara -->
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-6 flex flex-wrap items-center justify-between gap-4 shadow-xs">
                <div>
                    <div class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-primary">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Perolehan Suara Realtime
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-neutral-900 dark:text-white mt-1" x-text="state.judul"></h1>
                    <p class="text-xs text-neutral-500 mt-0.5">
                        Auto-refresh tiap 5 detik &bull; Pembaruan terakhir: <span class="font-mono font-bold" x-text="state.updated_at"></span>
                    </p>
                </div>
                <template x-if="state.can_show_votes">
                    <div class="text-right">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Total Suara Masuk</div>
                        <div class="text-3xl font-black text-primary leading-none mt-1" x-text="state.total_votes"></div>
                    </div>
                </template>
            </div>

            <!-- Perolehan Suara -->
            <template x-if="!state.can_show_votes">
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-10 text-center space-y-2 shadow-xs">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <h2 class="text-lg font-black text-neutral-900 dark:text-white">Perolehan Suara Dikunci Sementara</h2>
                    <p class="text-sm text-neutral-500 max-w-md mx-auto">
                        Hasil perolehan suara baru akan ditampilkan setelah pemungutan suara resmi ditutup.
                    </p>
                </div>
            </template>

            <template x-if="state.can_show_votes">
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xs">
                    <template x-for="k in state.kandidats" :key="k.no_urut">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-11 h-11 rounded-xl bg-primary text-white font-black text-lg flex items-center justify-center shrink-0" x-text="k.no_urut"></span>
                                    <template x-if="k.foto_url">
                                        <img :src="k.foto_url" alt="" class="w-12 h-12 rounded-xl object-cover object-top border border-neutral-200 shrink-0">
                                    </template>
                                    <span class="text-base sm:text-lg font-black text-neutral-900 dark:text-white truncate" x-text="k.nama"></span>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-2xl sm:text-3xl font-black text-primary leading-none" x-text="k.percent + '%'"></span>
                                    <span class="block text-xs font-bold text-neutral-500 mt-0.5"><span x-text="k.votes"></span> suara</span>
                                </div>
                            </div>
                            <div class="w-full h-6 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                <div class="h-full rounded-full bg-primary transition-all duration-700" :style="'width: ' + k.percent + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        @endif
    </div>
@endsection
