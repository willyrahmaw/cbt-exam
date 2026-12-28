@extends('layouts.evoting')

@section('content')
    <div
        class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6"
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
            },
            maxVotes() {
                if (!this.state || !this.state.kandidats || !this.state.kandidats.length) return 0;
                return Math.max(...this.state.kandidats.map(k => k.votes));
            },
            leaderCount() {
                const m = this.maxVotes();
                if (m <= 0) return 0;
                return this.state.kandidats.filter(k => k.votes === m).length;
            },
            isLeader(k) {
                return k.votes > 0 && k.votes === this.maxVotes() && this.leaderCount() === 1;
            },
            isTiedTop(k) {
                return k.votes > 0 && k.votes === this.maxVotes() && this.leaderCount() > 1;
            }
        }"
    >
        @if (! $event)
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-10 text-center text-sm text-neutral-500">
                Belum ada event pemilihan untuk ditampilkan.
            </div>
        @else
            <!-- Header Scoreboard Ringkas -->
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                <div class="space-y-1 min-w-0">
                    <div class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-widest text-rose-600 dark:text-rose-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                        <span>Live Quick Count</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black tracking-tight text-neutral-900 dark:text-white leading-tight" x-text="state.judul"></h1>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Pembaruan otomatis tiap 5 detik &bull; Terakhir: <span class="font-mono font-bold text-neutral-700 dark:text-neutral-200" x-text="state.updated_at"></span>
                    </p>
                </div>
            </div>

            <!-- Card Info Ringkas -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Total DPT</div>
                    <div class="text-2xl sm:text-3xl font-black text-neutral-900 dark:text-white mt-1 tabular-nums" x-text="state.total_dpt"></div>
                </div>
                <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 rounded-2xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Sudah Memilih</div>
                    <div class="text-2xl sm:text-3xl font-black text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums" x-text="state.total_voted"></div>
                </div>
                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 rounded-2xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Belum Memilih</div>
                    <div class="text-2xl sm:text-3xl font-black text-amber-700 dark:text-amber-300 mt-1 tabular-nums" x-text="state.total_pending"></div>
                </div>
                <div class="bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 rounded-2xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">Partisipasi</div>
                    <div class="text-2xl sm:text-3xl font-black text-indigo-700 dark:text-indigo-300 mt-1 tabular-nums"><span x-text="state.participation_percent"></span>%</div>
                </div>
            </div>

            <!-- Jika Hasil Dikunci -->
            <template x-if="!state.can_show_votes">
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-12 text-center space-y-3 shadow-xs">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <h2 class="text-xl font-black text-neutral-900 dark:text-white">Perolehan Suara Dikunci Sementara</h2>
                    <p class="text-sm text-neutral-500 max-w-md mx-auto">
                        Hasil perolehan suara baru akan ditampilkan setelah pemungutan suara resmi ditutup.
                    </p>
                </div>
            </template>

            <!-- Grid Kartu Perolehan Suara Realtime -->
            <template x-if="state.can_show_votes">
                <div
                    class="grid gap-6"
                    :class="state.kandidats.length === 2 ? 'grid-cols-1 md:grid-cols-2 max-w-4xl mx-auto' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3'"
                >
                    <template x-for="k in state.kandidats" :key="k.no_urut">
                        <article
                            class="bg-white dark:bg-neutral-900 border-2 rounded-3xl overflow-hidden shadow-xs flex flex-col transition-all duration-300"
                            :class="isLeader(k) ? 'border-emerald-500 shadow-lg' : (isTiedTop(k) ? 'border-amber-500 shadow-md' : 'border-neutral-200 dark:border-neutral-800')"
                        >
                            <!-- Foto / Placeholder -->
                            <div class="relative bg-neutral-100 dark:bg-neutral-800 aspect-[4/3] overflow-hidden">
                                <template x-if="k.foto_url">
                                    <img :src="k.foto_url" :alt="k.nama" class="w-full h-full object-cover object-top">
                                </template>
                                <template x-if="!k.foto_url">
                                    <div class="w-full h-full flex flex-col items-center justify-center text-neutral-400 gap-1">
                                        <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                        <span class="text-[11px] font-bold" x-text="'Paslon No. ' + k.no_urut"></span>
                                    </div>
                                </template>

                                <div class="absolute top-3.5 left-3.5 w-12 h-12 rounded-2xl bg-primary text-white font-black text-2xl flex items-center justify-center shadow-lg ring-4 ring-white/90 dark:ring-neutral-900/90" x-text="k.no_urut"></div>

                                <template x-if="isLeader(k)">
                                    <span class="absolute top-3.5 right-3.5 px-3 py-1 rounded-full bg-emerald-600 text-white text-[10px] font-black uppercase tracking-wider shadow-md">
                                        Memimpin
                                    </span>
                                </template>
                                <template x-if="isTiedTop(k)">
                                    <span class="absolute top-3.5 right-3.5 px-3 py-1 rounded-full bg-amber-500 text-white text-[10px] font-black uppercase tracking-wider shadow-md">
                                        Seri
                                    </span>
                                </template>
                            </div>

                            <!-- Nama + Persentase + Bar -->
                            <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-4">
                                <h2 class="text-base sm:text-lg font-black text-neutral-900 dark:text-white leading-snug text-center" x-text="k.nama"></h2>

                                <div class="space-y-2.5 text-center">
                                    <div>
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Perolehan Sementara</div>
                                        <div class="text-4xl sm:text-5xl font-black leading-none tabular-nums mt-1" :class="isLeader(k) ? 'text-emerald-600 dark:text-emerald-400' : 'text-primary'" x-text="k.percent + '%'"></div>
                                    </div>

                                    <div class="w-full h-4 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-700"
                                            :class="isLeader(k) ? 'bg-emerald-500' : (isTiedTop(k) ? 'bg-amber-500' : 'bg-primary')"
                                            :style="'width: ' + k.percent + '%'"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </template>
        @endif
    </div>
@endsection
