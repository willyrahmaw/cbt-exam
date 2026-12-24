<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Audit Trail Aktivitas Sensitif</h1>
        <p class="text-sm text-neutral-500 mt-0.5">Catatan otomatis untuk perubahan Nilai Ijazah, koreksi Absen Piket, reset sesi login, dan reset ujian siswa.</p>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-4 flex flex-col sm:flex-row gap-3">
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari deskripsi atau nama pelaku..."
            class="flex-1 px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
        />
        <select wire:model.live="filterAction" class="w-full sm:w-64 px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
            <option value="">Semua Jenis Aksi</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}">{{ $act }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$logs" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800 text-xs uppercase text-neutral-600 dark:text-neutral-300">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3 whitespace-nowrap">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-4 py-3 whitespace-nowrap text-xs text-neutral-500">
                                {{ $log->created_at?->translatedFormat('d M Y, H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-neutral-900 dark:text-white text-xs">{{ $log->user?->name ?? 'Sistem' }}</div>
                                <div class="text-[11px] text-neutral-500">{{ $log->user?->role ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-mono font-semibold">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-neutral-800 dark:text-neutral-200">{{ $log->description }}</td>
                            <td class="px-4 py-3 text-xs font-mono text-neutral-500">{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-neutral-500">Belum ada aktivitas sensitif yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
            {{ $logs->links() }}
        </div>
    </div>
</div>
