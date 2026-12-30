@extends('layouts.admin', ['title' => 'Pantau Server - CBT Admin'])

@section('content')
<div class="space-y-6" x-data="serverMonitor(window.__CBT_SERVER_METRICS__)">
    <!-- Header -->
    <div class="bg-white dark:bg-neutral-900 p-6 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/>
                </svg>
                Pantau Kesehatan & Maintenance Server
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">
                Pembaruan terakhir: <span class="font-mono font-semibold" x-text="m.checked_at"></span>
                <span x-show="autoRefresh" class="ml-2 inline-flex items-center gap-1 text-emerald-600 font-semibold">
                    &bull; Auto-refresh 5d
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

    <!-- Banner Mode Demo -->
    <div x-show="m.is_demo" style="display:none" class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-200 flex items-start gap-3">
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
        <div>
            <p class="font-bold">Mode Demo Aktif (`APP_DEMO=true`)</p>
            <p class="mt-0.5">Informasi sensitif (nama database, versi server, daftar tabel, isi `laravel.log`) disembunyikan dan tindakan maintenance dinonaktifkan untuk keamanan.</p>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs border-t-4 border-t-emerald-500">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Database</p>
            <p class="text-2xl font-black mt-2" :class="m.db_ok ? 'text-emerald-600' : 'text-rose-600'" x-text="m.db_ok ? 'TERHUBUNG' : 'TERPUTUS'"></p>
            <p class="text-[11px] text-neutral-500 mt-1">
                <span class="font-mono font-bold" x-text="(m.db_latency_ms ?? '-') + ' ms'"></span> &bull;
                <span class="font-mono" x-text="m.db_size_mb + ' MB'"></span>
                <template x-if="m.db_connections !== null">
                    <span> &bull; <span class="font-mono" x-text="m.db_connections + ' conn'"></span></span>
                </template>
            </p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs border-t-4 border-t-indigo-500">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">RAM Server (OS)</p>
            <p class="text-2xl font-black mt-2 text-neutral-900 dark:text-white" x-text="m.ram_supported ? m.ram_percent + '%' : 'N/A'"></p>
            <div x-show="m.ram_supported" class="h-1.5 w-full rounded-full bg-neutral-200 dark:bg-neutral-700 mt-2 overflow-hidden">
                <div class="h-full rounded-full transition-all" :class="m.ram_percent > 85 ? 'bg-rose-600' : (m.ram_percent > 70 ? 'bg-amber-500' : 'bg-indigo-600')" :style="'width: ' + m.ram_percent + '%'"></div>
            </div>
            <p class="text-[11px] text-neutral-500 mt-1" x-text="m.ram_supported ? (m.ram_used_gb + ' / ' + m.ram_total_gb + ' GB (Sisa ' + m.ram_free_gb + ' GB)') : 'Tidak didukung oleh host'"></p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs border-t-4 border-t-teal-500">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Penyimpanan Disk</p>
            <p class="text-2xl font-black mt-2 text-neutral-900 dark:text-white" x-text="m.disk_percent + '%'"></p>
            <div class="h-1.5 w-full rounded-full bg-neutral-200 dark:bg-neutral-700 mt-2 overflow-hidden">
                <div class="h-full rounded-full transition-all" :class="m.disk_percent > 85 ? 'bg-rose-600' : (m.disk_percent > 65 ? 'bg-amber-500' : 'bg-emerald-600')" :style="'width: ' + m.disk_percent + '%'"></div>
            </div>
            <p class="text-[11px] text-neutral-500 mt-1" x-text="m.disk_used_gb + ' / ' + m.disk_total_gb + ' GB (Sisa ' + m.disk_free_gb + ' GB)'"></p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs border-t-4 border-t-amber-500">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Memori PHP</p>
            <p class="text-2xl font-black mt-2 text-neutral-900 dark:text-white" x-text="m.mem_used_mb + ' MB'"></p>
            <p class="text-[11px] text-neutral-500 mt-1">Peak: <span class="font-mono" x-text="m.mem_peak_mb + ' MB'"></span> &bull; Limit: <span class="font-mono" x-text="m.mem_limit"></span></p>
        </div>

        <div class="bg-white dark:bg-neutral-900 p-5 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs border-t-4 border-t-blue-500">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Sesi Ujian & Antrean</p>
            <p class="text-2xl font-black mt-2 text-blue-600" x-text="m.active_attempts"></p>
            <p class="text-[11px] text-neutral-500 mt-1">
                Langgar: <span class="font-bold text-rose-600" x-text="m.violated_attempts"></span> &bull;
                Failed Jobs: <span class="font-bold" :class="m.failed_jobs > 0 ? 'text-rose-600' : 'text-emerald-600'" x-text="m.failed_jobs"></span>
            </p>
        </div>
    </div>

    <!-- Tindakan Cepat Maintenance -->
    <div x-show="!m.is_demo" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/50 flex items-center justify-between">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Tindakan Cepat Maintenance</h2>
            <span class="text-[11px] text-neutral-500">Setiap tindakan tercatat di Audit Trail</span>
        </div>
        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
            <button type="button" :disabled="acting" @click="runAction('cache_clear', 'Bersihkan Cache Aplikasi?', 'Cache aplikasi akan dikosongkan dan dibangun ulang saat dibutuhkan.')" class="p-3.5 rounded-xl border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-left cursor-pointer transition disabled:opacity-50">
                <p class="font-bold text-neutral-900 dark:text-white">Bersihkan Cache Aplikasi</p>
                <p class="text-[11px] text-neutral-500 mt-0.5">Menjalankan <span class="font-mono">cache:clear</span></p>
            </button>
            <button type="button" :disabled="acting" @click="runAction('view_clear', 'Bersihkan Cache View?', 'Seluruh hasil kompilasi Blade akan dibersihkan.')" class="p-3.5 rounded-xl border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-left cursor-pointer transition disabled:opacity-50">
                <p class="font-bold text-neutral-900 dark:text-white">Bersihkan Cache View</p>
                <p class="text-[11px] text-neutral-500 mt-0.5">Menjalankan <span class="font-mono">view:clear</span></p>
            </button>
            <button type="button" :disabled="acting" @click="runAction('config_route_clear', 'Bersihkan Config & Route?', 'Cache config & route akan dihapus (aman saat ada update .env).')" class="p-3.5 rounded-xl border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-left cursor-pointer transition disabled:opacity-50">
                <p class="font-bold text-neutral-900 dark:text-white">Bersihkan Config & Route</p>
                <p class="text-[11px] text-neutral-500 mt-0.5">Menjalankan <span class="font-mono">config:clear</span> & <span class="font-mono">route:clear</span></p>
            </button>
            <button type="button" :disabled="acting" @click="runAction('optimize', 'Optimasi Sistem Sekarang?', 'Config, route, dan view akan di-cache ulang agar respon lebih cepat.')" class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/40 dark:bg-emerald-950/20 hover:bg-emerald-50 text-left cursor-pointer transition disabled:opacity-50">
                <p class="font-bold text-emerald-700 dark:text-emerald-300">Optimasi Sistem (Speed Boost)</p>
                <p class="text-[11px] text-emerald-600/80 dark:text-emerald-400/80 mt-0.5">Menjalankan <span class="font-mono">optimize</span></p>
            </button>
            <button type="button" :disabled="acting" @click="runAction('flush_failed_jobs', 'Kosongkan Failed Jobs?', 'Seluruh riwayat antrean job yang gagal akan dihapus permanen.')" class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50/40 dark:bg-amber-950/20 hover:bg-amber-50 text-left cursor-pointer transition disabled:opacity-50">
                <p class="font-bold text-amber-800 dark:text-amber-300">Kosongkan Failed Jobs (<span x-text="m.failed_jobs"></span>)</p>
                <p class="text-[11px] text-amber-700/80 dark:text-amber-400/80 mt-0.5">Menjalankan <span class="font-mono">queue:flush</span></p>
            </button>
            <button type="button" :disabled="acting" @click="runAction('clear_log', 'Kosongkan File Log Laravel?', 'Isi storage/logs/laravel.log akan dikosongkan permanen.')" class="p-3.5 rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50/40 dark:bg-rose-950/20 hover:bg-rose-50 text-left cursor-pointer transition disabled:opacity-50">
                <p class="font-bold text-rose-700 dark:text-rose-300">Kosongkan Log Laravel (<span x-text="m.log_size_kb"></span> KB)</p>
                <p class="text-[11px] text-rose-600/80 dark:text-rose-400/80 mt-0.5">Truncate <span class="font-mono">laravel.log</span></p>
            </button>
        </div>
    </div>

    <!-- Grafik Mini Tren RAM & Latency -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Riwayat RAM Server (20 sampel terakhir)</h2>
                <span class="text-xs font-mono font-bold text-indigo-600" x-text="m.ram_supported ? m.ram_percent + '%' : 'N/A'"></span>
            </div>
            <div class="h-20 flex items-end gap-1">
                <template x-for="(val, idx) in ramHistory" :key="idx">
                    <div class="flex-1 rounded-t transition-all" :class="val > 85 ? 'bg-rose-500' : (val > 70 ? 'bg-amber-500' : 'bg-indigo-500')" :style="'height:' + Math.max(6, Math.min(100, val)) + '%'" :title="val + '%'"></div>
                </template>
            </div>
        </div>

        <div x-show="!m.is_demo" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Top 6 Tabel Database Terbesar</h2>
                <span class="text-xs font-mono text-neutral-500" x-text="'Total: ' + m.db_size_mb + ' MB'"></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-neutral-500 border-b border-neutral-200 dark:border-neutral-800">
                            <th class="py-1.5 text-left">Tabel</th>
                            <th class="py-1.5 text-right">Baris</th>
                            <th class="py-1.5 text-right">Ukuran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        <template x-for="t in (m.top_tables || [])" :key="t.name">
                            <tr>
                                <td class="py-1.5 font-mono font-semibold" x-text="t.name"></td>
                                <td class="py-1.5 text-right font-mono" x-text="t.rows.toLocaleString('id-ID')"></td>
                                <td class="py-1.5 text-right font-mono font-bold" x-text="t.size_mb + ' MB'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Detail Lingkungan & Ekstensi -->
    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/50">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Informasi Lingkungan Server & Ekstensi PHP</h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-neutral-200 dark:bg-neutral-800 text-xs">
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Versi PHP / OS</span><span class="font-mono font-bold" x-text="m.php_version + ' (' + m.os_family + ')'"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Versi Laravel</span><span class="font-mono font-bold" x-text="m.laravel_version"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Versi MySQL</span><span class="font-mono font-bold" x-text="m.db_version"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Environment / Debug</span><span class="font-mono font-bold uppercase" x-text="m.app_env + ' / ' + (m.app_debug ? 'DEBUG ON' : 'OFF')"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Cache / Session / Queue</span><span class="font-mono font-bold" x-text="m.cache_driver + ' / ' + m.session_driver + ' / ' + m.queue_driver"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Upload / Post / Timeout</span><span class="font-mono font-bold" x-text="m.upload_max + ' / ' + m.post_max + ' / ' + m.max_exec"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Zona Waktu</span><span class="font-mono font-bold" x-text="m.timezone"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">Jobs Pending / User Aktif</span><span class="font-mono font-bold" x-text="m.pending_jobs + ' / ' + m.total_users"></span></div>
            <div class="bg-white dark:bg-neutral-900 p-4 flex justify-between"><span class="text-neutral-500">CPU Load Avg (1m)</span><span class="font-mono font-bold" x-text="m.load_avg ?? 'N/A (Windows)'"></span></div>
        </div>
        <div class="p-4 border-t border-neutral-200 dark:border-neutral-800 flex flex-wrap items-center gap-1.5">
            <template x-for="ext in (m.extensions || [])" :key="ext.name">
                <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border" :class="ext.loaded ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'" x-text="(ext.loaded ? '✓ ' : '✗ ') + ext.name"></span>
            </template>
            <span class="mx-1 text-neutral-300 dark:text-neutral-700">|</span>
            <span
                class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border inline-flex items-center gap-1"
                :class="m.ffmpeg_available ? 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800'"
            >
                <span x-text="m.ffmpeg_available ? ('✓ ffmpeg' + (m.ffmpeg_version ? ' ' + m.ffmpeg_version : '') + ' — Auto-Kompres MP3 64kbps Aktif') : '✗ ffmpeg belum terpasang — Audio disimpan format asli'"></span>
            </span>
            <span x-show="!m.ffmpeg_available && !m.is_demo" class="text-[11px] font-mono text-neutral-500">
                (<code>sudo apt install -y ffmpeg</code>)
            </span>
        </div>
    </div>

    <!-- Log Tail -->
    <div x-show="!m.is_demo" class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/50 flex items-center justify-between">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">25 Baris Terakhir `storage/logs/laravel.log`</h2>
            <span class="text-xs font-mono text-neutral-500" x-text="m.log_size_kb + ' KB'"></span>
        </div>
        <div class="p-4 bg-neutral-950 text-neutral-200 font-mono text-[11px] leading-relaxed max-h-64 overflow-y-auto whitespace-pre-wrap">
            <template x-if="(m.log_tail || []).length === 0">
                <span class="text-neutral-500 italic">File log kosong — tidak ada error tercatat.</span>
            </template>
            <template x-for="(line, i) in (m.log_tail || [])" :key="i">
                <div :class="line.includes('ERROR') || line.includes('CRITICAL') ? 'text-rose-400' : (line.includes('WARNING') ? 'text-amber-300' : 'text-neutral-300')" x-text="line"></div>
            </template>
        </div>
    </div>
</div>

<script>
    window.__CBT_SERVER_METRICS__ = @json($metrics);
    function serverMonitor(initial) {
        return {
            m: initial,
            loading: false,
            acting: false,
            autoRefresh: true,
            timer: null,
            ramHistory: initial.ram_supported ? [initial.ram_percent] : [],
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
                        const data = await res.json();
                        this.m = data;
                        if (data.ram_supported) {
                            this.ramHistory.push(data.ram_percent);
                            if (this.ramHistory.length > 20) this.ramHistory.shift();
                        }
                    }
                } finally {
                    this.loading = false;
                }
            },
            async runAction(action, title, message) {
                const confirmed = await window.swalConfirm({
                    title,
                    message,
                    confirmText: 'Ya, Jalankan',
                    danger: action === 'clear_log' || action === 'flush_failed_jobs',
                });
                if (!confirmed) return;

                this.acting = true;
                try {
                    const res = await fetch('{{ route('admin.server-monitor.action') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        },
                        body: JSON.stringify({ action }),
                    });
                    const data = await res.json();
                    if (res.ok && data.ok) {
                        if (data.metrics) this.m = data.metrics;
                        window.Swal?.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 2500, showConfirmButton: false });
                    } else {
                        window.Swal?.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Tindakan gagal dijalankan.' });
                    }
                } finally {
                    this.acting = false;
                }
            }
        };
    }
</script>
@endsection
