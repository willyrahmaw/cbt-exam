@extends('layouts.admin', ['title' => 'Pantau Server - CBT Admin'])

@section('content')
<div class="space-y-6" x-data="serverMonitor({{ \Illuminate\Support\Js::from($metrics) }})">
    <!-- Header -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/>
                </svg>
                Pantau Kesehatan Server
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">
                Pembaruan terakhir: <span class="font-mono font-semibold" x-text="m.checked_at"></span>
                <span x-show="autoRefresh" class="ml-2 inline-flex items-center gap-1 text-emerald-600 font-semibold">
                    &bull; Auto-refresh 5s
                </span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 text-xs font-semibold cursor-pointer">
                <input type="checkbox" x-model="autoRefresh" @change="toggleTimer()" class="rounded">
                Auto-refresh (5d)
            </label>
            <button
                type="button"
                @click="refresh()"
                :disabled="loading"
                class="px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-700 cursor-pointer disabled:opacity-50"
            >
                <span x-text="loading ? 'Memuat...' : 'Refresh Sekarang'">Refresh Sekarang</span>
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Status Database</p>
            <p class="text-2xl font-black mt-2" :class="m.db_ok ? 'text-emerald-600' : 'text-rose-600'" x-text="m.db_ok ? 'TERHUBUNG' : 'TERPUTUS'"></p>
            <p class="text-xs text-neutral-500 mt-1">Latency: <span class="font-mono font-bold" x-text="(m.db_latency_ms ?? '-') + ' ms'"></span> &bull; <span class="font-mono" x-text="m.db_size_mb + ' MB'"></span></p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Penyimpanan Disk</p>
            <p class="text-2xl font-black mt-2 text-neutral-900 dark:text-white" x-text="m.disk_percent + '%'"></p>
            <div class="h-1.5 w-full rounded-full bg-neutral-200 dark:bg-neutral-700 mt-2 overflow-hidden">
                <div class="h-full rounded-full transition-all" :class="m.disk_percent > 85 ? 'bg-rose-600' : (m.disk_percent > 65 ? 'bg-amber-500' : 'bg-emerald-600')" :style="'width: ' + m.disk_percent + '%'"></div>
            </div>
            <p class="text-[11px] text-neutral-500 mt-1" x-text="'Terpakai ' + m.disk_used_gb + ' / ' + m.disk_total_gb + ' GB (Sisa ' + m.disk_free_gb + ' GB)'"></p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Memori PHP</p>
            <p class="text-2xl font-black mt-2 text-neutral-900 dark:text-white" x-text="m.mem_used_mb + ' MB'"></p>
            <p class="text-xs text-neutral-500 mt-1">Peak: <span class="font-mono" x-text="m.mem_peak_mb + ' MB'"></span> &bull; Limit: <span class="font-mono" x-text="m.mem_limit"></span></p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Sesi Ujian Aktif</p>
            <p class="text-2xl font-black mt-2 text-blue-600" x-text="m.active_attempts"></p>
            <p class="text-xs text-neutral-500 mt-1">Pelanggaran: <span class="font-bold text-rose-600" x-text="m.violated_attempts"></span> &bull; User Aktif: <span class="font-bold" x-text="m.total_users"></span></p>
        </div>
    </div>

    <!-- Detail Lingkungan -->
    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/50">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Informasi Lingkungan Server</h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 divide-y sm:divide-y-0 sm:gap-px bg-neutral-200 dark:bg-neutral-800 text-xs">
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Versi PHP</span><span class="font-mono font-bold" x-text="m.php_version"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Versi Laravel</span><span class="font-mono font-bold" x-text="m.laravel_version"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Environment</span><span class="font-mono font-bold uppercase" x-text="m.app_env"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Nama Database</span><span class="font-mono font-bold" x-text="m.db_name"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Cache Driver</span><span class="font-mono font-bold" x-text="m.cache_driver"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Session / Queue</span><span class="font-mono font-bold" x-text="m.session_driver + ' / ' + m.queue_driver"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Debug Mode</span><span class="font-bold" :class="m.app_debug ? 'text-amber-600' : 'text-emerald-600'" x-text="m.app_debug ? 'ON' : 'OFF'"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">CPU Load Avg (1m)</span><span class="font-mono font-bold" x-text="m.load_avg ?? 'N/A (Windows)'"></span></div>
        </div>
    </div>
</div>

<script>
    function serverMonitor(initial) {
        return {
            m: initial,
            loading: false,
            autoRefresh: true,
            timer: null,
            init() {
                this.toggleTimer();
            },
            toggleTimer() {
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
                if (this.autoRefresh) {
                    this.timer = setInterval(() => this.refresh(), 5000);
                }
            },
            async refresh() {
                if (this.loading) return;
                this.loading = true;
                try {
                    const res = await fetch('{{ route('admin.server-monitor.stats') }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        this.m = await res.json();
                    }
                } finally {
                    this.loading = false;
                }
            }
        };
    }
</script>
@endsection
