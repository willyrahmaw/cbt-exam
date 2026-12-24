@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Backup &amp; Restore Database</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Simpan cadangan seluruh data sekolah (.json.gz) dan pulihkan kapan saja dengan backup pengaman otomatis.
            </p>
        </div>
    </div>

    @if (! $backupEnabled)
        <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex items-start gap-2.5">
            <span class="font-bold uppercase px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] shrink-0">Mode Demo</span>
            <div>
                Fitur <strong>Backup &amp; Restore</strong> saat ini <strong>dinonaktifkan</strong>.
                Untuk mengaktifkan, tambahkan <code>BACKUP_ENABLED=true</code> pada file <code>.env</code> lalu jalankan <code>php artisan config:clear</code>.
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-0.5">
            @foreach ($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div class="text-[11px] font-semibold uppercase text-neutral-500">Driver Database</div>
            <div class="text-lg font-black uppercase text-neutral-900 dark:text-white mt-1">{{ $dbDriver }} <span class="text-xs font-medium normal-case text-neutral-500">({{ $totalTables }} tabel)</span></div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div class="text-[11px] font-semibold uppercase text-neutral-500">Jumlah File Backup</div>
            <div class="text-lg font-black text-neutral-900 dark:text-white mt-1">{{ $totalBackupsCount ?? $backups->total() }} <span class="text-xs font-medium text-neutral-500">file tersimpan</span></div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div class="text-[11px] font-semibold uppercase text-neutral-500">Total Ukuran Backup</div>
            <div class="text-lg font-black text-neutral-900 dark:text-white mt-1">{{ number_format($totalSize / 1024, 1) }} <span class="text-xs font-medium text-neutral-500">KB</span></div>
        </div>
    </div>

    <!-- Aksi Utama -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Buat Backup Baru -->
        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-3">
            <div>
                <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Buat Backup Baru</h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                    Menyimpan snapshot seluruh tabel data aplikasi ke penyimpanan privat server (<code>storage/app/backups</code>). Sesi login aktif tidak ikut tertimpa.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.backup.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Catatan / Label (Opsional)</label>
                    <input type="text" name="note" maxlength="200" @disabled(! $backupEnabled) placeholder="Misal: Sebelum ujian akhir semester..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 disabled:opacity-60">
                </div>
                <button type="submit" @disabled(! $backupEnabled) class="px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    + Buat Backup Sekarang
                </button>
            </form>
        </div>

        <!-- Upload & Restore -->
        <div class="rounded-2xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900 p-5 space-y-3">
            <div>
                <h2 class="text-sm font-bold text-amber-900 dark:text-amber-300">Restore dari File Unggahan</h2>
                <p class="text-xs text-amber-800/80 dark:text-amber-400/80 mt-0.5">
                    Sistem otomatis membuat <strong>backup pengaman</strong> terlebih dahulu sebelum menimpa data dengan isi file backup (<code>.json.gz</code> / <code>.json</code>).
                </p>
            </div>
            <form method="POST" action="{{ route('admin.backup.upload-restore') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">File Backup (.json.gz / .json, maks. 50 MB)</label>
                    <input type="file" name="backup_file" accept=".gz,.json" required @disabled(! $backupEnabled) class="w-full px-3 py-2 rounded-lg border border-amber-300 dark:border-amber-800 bg-white dark:bg-neutral-800 disabled:opacity-60">
                </div>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" name="confirm_text" placeholder="Ketik RESTORE untuk konfirmasi" required @disabled(! $backupEnabled) class="flex-1 px-3 py-2 rounded-lg border border-amber-300 dark:border-amber-800 bg-white dark:bg-neutral-800 disabled:opacity-60">
                    <button type="submit" @disabled(! $backupEnabled) class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold cursor-pointer shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
                        Upload &amp; Restore
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar File Backup -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Riwayat Backup Tersimpan</h2>
        </div>
        <x-table-toolbar :paginator="$backups" placeholder="Cari nama file atau catatan..." :default-per-page="15" />

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800/60 text-[11px] uppercase text-neutral-600 dark:text-neutral-300 border-b border-neutral-200 dark:border-neutral-800">
                    <tr>
                        <th class="px-4 py-3">Nama File</th>
                        <th class="px-4 py-3">Waktu Dibuat</th>
                        <th class="px-4 py-3">Isi Snapshot</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3 text-right">Ukuran</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($backups as $b)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <td class="px-4 py-3 font-mono font-semibold text-neutral-900 dark:text-white whitespace-nowrap">{{ $b['filename'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-600 dark:text-neutral-300">{{ \Carbon\Carbon::parse($b['created_at'])->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-600 dark:text-neutral-300">{{ $b['table_count'] }} tabel &bull; {{ number_format($b['row_count']) }} baris</td>
                            <td class="px-4 py-3 text-neutral-600 dark:text-neutral-300">{{ $b['note'] ?: '-' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ number_format($b['size'] / 1024, 1) }} KB</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                @if ($backupEnabled)
                                    <a href="{{ route('admin.backup.download', $b['filename']) }}" class="inline-block px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold">Download</a>
                                    <button type="button" onclick="openRestoreModal(@js($b['filename']))" class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold cursor-pointer">Restore</button>
                                    <form method="POST" action="{{ route('admin.backup.destroy', $b['filename']) }}" class="inline-block" onsubmit="return confirm('Hapus file backup ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-neutral-400 italic">Nonaktif (Mode Demo)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-neutral-500">
                                Belum ada file backup. Klik <strong>+ Buat Backup Sekarang</strong> untuk menyimpan cadangan pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($backups->hasPages())
            <div class="px-5 py-3 border-t border-neutral-100 dark:border-neutral-800">
                {{ $backups->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Konfirmasi Restore -->
<div id="restore-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between bg-amber-600 text-white">
            <h3 class="text-sm font-bold">Konfirmasi Restore Database</h3>
            <button type="button" onclick="closeRestoreModal()" class="text-white/80 hover:text-white text-xl cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.backup.restore') }}" class="p-5 space-y-3 text-xs">
            @csrf
            <input type="hidden" id="restore-filename" name="filename" value="">
            <p class="text-neutral-700 dark:text-neutral-300">
                Data saat ini akan diganti dengan isi backup <strong id="restore-filename-label" class="font-mono"></strong>.
                Sistem akan otomatis membuat <strong>backup pengaman</strong> terlebih dahulu sebelum restore dijalankan.
            </p>
            <div>
                <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Ketik <code class="text-rose-600 font-bold">RESTORE</code> untuk melanjutkan</label>
                <input type="text" name="confirm_text" required placeholder="RESTORE" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeRestoreModal()" class="px-4 py-2 rounded-lg border border-neutral-300 font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold cursor-pointer">Ya, Restore Sekarang</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRestoreModal(filename) {
        document.getElementById('restore-filename').value = filename;
        document.getElementById('restore-filename-label').textContent = filename;
        document.getElementById('restore-modal').classList.remove('hidden');
    }
    function closeRestoreModal() {
        document.getElementById('restore-modal').classList.add('hidden');
    }
</script>
@endsection
