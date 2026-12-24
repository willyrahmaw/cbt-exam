@extends($layout)

@section('content')
<div class="space-y-5">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Kunci &amp; Log Perubahan Nilai (Grade Audit)</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Kunci buku nilai pasca rapat pleno agar tidak berubah tanpa sengaja. Setiap pembukaan kunci dan revisi darurat tercatat otomatis lengkap dengan nilai lama &rarr; nilai baru.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route($routePrefix.'.kunci-nilai.bulk') }}" class="flex items-center gap-2" onsubmit="return confirmGradeLockAction(event, 'Kunci Seluruh Nilai Semester?', @js('Seluruh buku nilai terbuka pada Semester '.$semester.' ('.$tahunPelajaran.') akan dikunci sehingga guru tidak bisa mengubah nilai tanpa dibuka kunci kembali.'), 'Ya, Kunci Semua')">
                @csrf
                <input type="hidden" name="semester" value="{{ $semester }}">
                <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                <input type="hidden" name="action" value="lock">
                <input type="text" name="reason" placeholder="Catatan kunci (opsional)..." class="hidden sm:block w-48 px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                    Kunci Semua Semester
                </button>
            </form>

            <form method="POST" action="{{ route($routePrefix.'.kunci-nilai.bulk') }}" onsubmit="return confirmGradeLockAction(event, 'Buka Kunci Seluruh Nilai?', @js('Seluruh buku nilai terkunci pada Semester '.$semester.' ('.$tahunPelajaran.') akan dibuka sementara ke Mode Revisi.'), 'Ya, Buka Kunci Semua')">
                @csrf
                <input type="hidden" name="semester" value="{{ $semester }}">
                <input type="hidden" name="tahun_pelajaran" value="{{ $tahunPelajaran }}">
                <input type="hidden" name="action" value="unlock">
                <input type="hidden" name="reason" value="Dibuka massal untuk revisi oleh {{ auth()->user()?->name }}">
                <button type="submit" class="px-3.5 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold cursor-pointer">
                    Buka Kunci Semua
                </button>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div class="px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- KPI Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div class="text-[11px] font-semibold text-neutral-500">Total Buku Nilai</div>
            <div class="text-2xl font-black mt-1 tabular-nums">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900 p-4">
            <div class="text-[11px] font-semibold text-rose-700 dark:text-rose-300">Terkunci</div>
            <div class="text-2xl font-black text-rose-700 dark:text-rose-300 mt-1 tabular-nums">{{ $stats['locked'] }}</div>
        </div>
        <div class="rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900 p-4">
            <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Terbuka</div>
            <div class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">{{ $stats['unlocked'] }}</div>
        </div>
        <div class="rounded-2xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-900 p-4">
            <div class="text-[11px] font-semibold text-sky-700 dark:text-sky-300">Mode Revisi</div>
            <div class="text-2xl font-black text-sky-700 dark:text-sky-300 mt-1 tabular-nums">{{ $stats['reopened'] }}</div>
        </div>
        <div class="rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-900 p-4">
            <div class="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300">Total Log Audit</div>
            <div class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1 tabular-nums">{{ $stats['audit_count'] }}</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="no-print rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 space-y-3">
        <form method="GET" action="{{ route($routePrefix.'.kunci-nilai') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="w-36">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Semester</label>
                <select name="semester" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="1(Ganjil)" @selected($semester === '1(Ganjil)')>1 (Ganjil)</option>
                    <option value="2(Genap)" @selected($semester === '2(Genap)')>2 (Genap)</option>
                </select>
            </div>
            <div class="w-32">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Tahun</label>
                <select name="tahun_pelajaran" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    @foreach ($tahunPelajaranOptions as $opt)
                        <option value="{{ $opt }}" @selected($tahunPelajaran === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-44">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Kelas</label>
                <select name="kelas_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" @selected($selectedKelasId === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-52">
                <label class="block text-xs font-semibold text-neutral-500 mb-1">Mata Pelajaran</label>
                <select name="mapel_id" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                    <option value="">Semua Mapel</option>
                    @foreach ($mapelList as $m)
                        <option value="{{ $m->id }}" @selected($selectedMapelId === $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            @if ($tab === 'lock')
                <div class="w-36">
                    <label class="block text-xs font-semibold text-neutral-500 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                        <option value="">Semua Status</option>
                        <option value="locked" @selected($statusFilter === 'locked')>Terkunci</option>
                        <option value="unlocked" @selected($statusFilter === 'unlocked')>Terbuka</option>
                    </select>
                </div>
            @endif
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">Tampilkan</button>
        </form>

        <!-- Tab Switch -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
            <div class="inline-flex rounded-xl border border-neutral-200 dark:border-neutral-700 p-1 bg-neutral-50 dark:bg-neutral-800 text-xs font-bold">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'lock', 'page' => 1]) }}" class="px-3.5 py-1.5 rounded-lg {{ $tab === 'lock' ? 'bg-white dark:bg-neutral-900 shadow-xs text-primary' : 'text-neutral-500 hover:text-neutral-800' }}">
                    Status Kunci Buku Nilai
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'audit', 'audit_page' => 1]) }}" class="px-3.5 py-1.5 rounded-lg {{ $tab === 'audit' ? 'bg-white dark:bg-neutral-900 shadow-xs text-primary' : 'text-neutral-500 hover:text-neutral-800' }}">
                    Riwayat Perubahan ({{ $stats['audit_count'] }})
                </a>
            </div>
        </div>
    </div>

    @if ($tab === 'lock')
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <x-table-toolbar :paginator="$gradebooks" :action="route($routePrefix.'.kunci-nilai')" placeholder="Cari kelas, mapel, guru..." :default-per-page="15" />
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/70 uppercase text-[11px] text-neutral-600 dark:text-neutral-300">
                        <tr>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Mata Pelajaran</th>
                            <th class="px-4 py-3">Guru</th>
                            <th class="px-4 py-3 text-center">Jml Nilai</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3">Catatan / Info Kunci</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse ($gradebooks as $gb)
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                <td class="px-4 py-3 font-bold">{{ $gb->kelas?->nama ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $gb->mataPelajaran?->nama ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $gb->guru?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-center tabular-nums">{{ $gb->entries_count }}</td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if ($gb->is_locked)
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold">Terkunci</span>
                                    @elseif ($gb->was_reopened)
                                        <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[11px] font-bold">Mode Revisi</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Terbuka</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[11px] text-neutral-500">
                                    @if ($gb->is_locked && $gb->locked_at)
                                        <div>{{ $gb->locked_at->translatedFormat('d M Y H:i') }} oleh <strong>{{ $gb->lockedBy?->name ?? '-' }}</strong></div>
                                    @endif
                                    <div>{{ $gb->lock_note ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @php
                                        $gbLabel = ($gb->kelas?->nama ?? '-').' — '.($gb->mataPelajaran?->nama ?? '-');
                                        $confirmTitle = $gb->is_locked ? 'Buka Kunci Buku Nilai?' : 'Kunci Buku Nilai?';
                                        $confirmMsg = $gb->is_locked
                                            ? "Buku nilai {$gbLabel} akan dibuka sementara ke Mode Revisi. Perubahan berikutnya wajib menyertakan alasan dan tercatat di Log Audit."
                                            : "Buku nilai {$gbLabel} akan dikunci sehingga guru tidak bisa mengubah nilai tanpa dibuka kunci kembali.";
                                        $confirmBtn = $gb->is_locked ? 'Ya, Buka Kunci' : 'Ya, Kunci Nilai';
                                    @endphp
                                    <form method="POST" action="{{ route($routePrefix.'.kunci-nilai.toggle', $gb->id) }}" class="inline-flex items-center gap-1.5" onsubmit="return confirmGradeLockAction(event, @js($confirmTitle), @js($confirmMsg), @js($confirmBtn))">
                                        @csrf
                                        <input type="hidden" name="action" value="{{ $gb->is_locked ? 'unlock' : 'lock' }}">
                                        <input type="text" name="reason" placeholder="Alasan..." class="hidden xl:block w-36 px-2.5 py-1 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-[11px]">
                                        @if ($gb->is_locked)
                                            <button type="submit" class="px-3 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-bold cursor-pointer">
                                                Buka Kunci
                                            </button>
                                        @else
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">
                                                Kunci
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-neutral-500">Belum ada buku nilai pada semester dan tahun pelajaran ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($gradebooks->hasPages())
                <div class="px-5 py-3 border-t border-neutral-100 dark:border-neutral-800">
                    {{ $gradebooks->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <x-table-toolbar :paginator="$auditLogs" :action="route($routePrefix.'.kunci-nilai')" placeholder="Cari siswa, kolom, pengubah, alasan..." :default-per-page="15" />
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/70 uppercase text-[11px] text-neutral-600 dark:text-neutral-300">
                        <tr>
                            <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Kelas &amp; Mapel</th>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3">Kolom</th>
                            <th class="px-4 py-3 text-center">Perubahan</th>
                            <th class="px-4 py-3">Oleh</th>
                            <th class="px-4 py-3">Alasan / Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse ($auditLogs as $log)
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                <td class="px-4 py-3 whitespace-nowrap text-[11px] text-neutral-500">{{ $log->created_at?->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @php
                                        $badge = match ($log->action) {
                                            'lock' => 'bg-rose-100 text-rose-800',
                                            'unlock' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-sky-100 text-sky-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $badge }}">{{ $log->actionLabel() }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold">{{ $log->gradebook?->kelas?->nama ?? '-' }}</div>
                                    <div class="text-[11px] text-neutral-500">{{ $log->gradebook?->mataPelajaran?->nama ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $log->siswa?->name ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-[11px]">{{ $log->fieldLabel() }}</td>
                                <td class="px-4 py-3 text-center whitespace-nowrap tabular-nums">
                                    <span class="text-neutral-500">{{ $log->old_value ?? '-' }}</span>
                                    <span class="mx-1 text-neutral-400">&rarr;</span>
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $log->new_value ?? '-' }}</span>
                                </td>
                                <td class="px-4 py-3">{{ $log->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-[11px] text-neutral-600 dark:text-neutral-300">{{ $log->reason ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-neutral-500">Belum ada log perubahan nilai pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($auditLogs->hasPages())
                <div class="px-5 py-3 border-t border-neutral-100 dark:border-neutral-800">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    @endif
</div>

<script>
    function confirmGradeLockAction(event, title, message, confirmText) {
        const form = event.currentTarget;
        if (form.dataset.confirmed === '1') {
            return true;
        }
        event.preventDefault();
        if (typeof window.swalConfirm === 'function') {
            window.swalConfirm({
                title: title,
                message: message,
                confirmText: confirmText,
            }).then(function (confirmed) {
                if (confirmed) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
            return false;
        }
        if (window.confirm(title + '\n\n' + message)) {
            form.dataset.confirmed = '1';
            form.submit();
        }
        return false;
    }
</script>
@endsection
