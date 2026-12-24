<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly DatabaseBackupService $backupService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->canModule('backup_restore', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Backup Database.');
        $backups = $this->backupService->listBackups();
        $totalSize = array_sum(array_column($backups, 'size'));
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        $filteredBackups = $backups;
        if ($search !== '') {
            $filteredBackups = array_values(array_filter($backups, function (array $b) use ($search): bool {
                return str_contains(mb_strtolower((string) ($b['filename'] ?? '')), $search)
                    || str_contains(mb_strtolower((string) ($b['note'] ?? '')), $search);
            }));
        }
        $perPage = in_array((int) $request->query('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->query('per_page', 15)
            : 15;
        $page = max(1, (int) $request->query('page', 1));
        $paginatedBackups = new LengthAwarePaginator(
            array_slice($filteredBackups, ($page - 1) * $perPage, $perPage),
            count($filteredBackups),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.backup.index', [
            'backups' => $paginatedBackups,
            'totalBackupsCount' => count($backups),
            'totalSize' => $totalSize,
            'dbDriver' => DB::getDriverName(),
            'totalTables' => count($this->backupService->getAllTables()),
            'backupEnabled' => $this->isEnabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canModule('backup_restore', 'create'), 403, 'Peran Anda tidak memiliki izin membuat Backup Database.');
        $this->ensureEnabled();

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $result = $this->backupService->createBackup((string) ($validated['note'] ?? ''));

            AuditLog::record(
                'backup.created',
                "Membuat backup database {$result['filename']} ({$result['table_count']} tabel, {$result['row_count']} baris)",
                'backup',
                null
            );

            return back()->with('success', "Backup {$result['filename']} berhasil dibuat ({$result['table_count']} tabel, {$result['row_count']} baris).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat backup: '.$e->getMessage());
        }
    }

    public function download(Request $request, string $filename): BinaryFileResponse|RedirectResponse
    {
        abort_unless($request->user()?->canModule('backup_restore', 'read'), 403, 'Peran Anda tidak memiliki izin mengunduh Backup Database.');
        $this->ensureEnabled();

        try {
            $path = $this->backupService->resolveSafePath($filename);

            AuditLog::record(
                'backup.downloaded',
                "Mengunduh file backup {$filename}",
                'backup',
                null
            );

            return response()->download($path, basename($path));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function restore(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canModule('backup_restore', 'update'), 403, 'Peran Anda tidak memiliki izin memulihkan database.');
        $this->ensureEnabled();

        $validated = $request->validate([
            'filename' => ['required', 'string'],
            'confirm_text' => ['required', 'string', 'in:RESTORE'],
        ], [
            'confirm_text.in' => 'Ketik persis kata RESTORE untuk mengonfirmasi pemulihan database.',
        ]);

        try {
            $path = $this->backupService->resolveSafePath($validated['filename']);
            $result = $this->backupService->restoreFromFile($path);

            AuditLog::record(
                'backup.restored',
                "Memulihkan database dari backup {$validated['filename']} ({$result['table_count']} tabel, {$result['row_count']} baris)",
                'backup',
                null
            );

            return back()->with('success', "Restore selesai ({$result['table_count']} tabel, {$result['row_count']} baris). Backup pengaman otomatis tersimpan sebagai {$result['safety_backup']}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal melakukan restore: '.$e->getMessage());
        }
    }

    public function uploadRestore(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canModule('backup_restore', 'update'), 403, 'Peran Anda tidak memiliki izin memulihkan database.');
        $this->ensureEnabled();

        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'],
            'confirm_text' => ['required', 'string', 'in:RESTORE'],
        ], [
            'confirm_text.in' => 'Ketik persis kata RESTORE untuk mengonfirmasi pemulihan database.',
            'backup_file.required' => 'Pilih file backup (.json.gz atau .json) terlebih dahulu.',
        ]);

        $file = $request->file('backup_file');
        $originalName = strtolower((string) $file?->getClientOriginalName());
        if (! str_ends_with($originalName, '.json') && ! str_ends_with($originalName, '.json.gz')) {
            return back()->with('error', 'Format file harus .json.gz atau .json.');
        }

        try {
            $result = $this->backupService->restoreFromFile($file->getRealPath());

            AuditLog::record(
                'backup.restored',
                "Memulihkan database dari unggahan file {$file->getClientOriginalName()} ({$result['table_count']} tabel, {$result['row_count']} baris)",
                'backup',
                null
            );

            return back()->with('success', "Restore dari file unggahan selesai ({$result['table_count']} tabel, {$result['row_count']} baris). Backup pengaman otomatis tersimpan sebagai {$result['safety_backup']}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memulihkan file unggahan: '.$e->getMessage());
        }
    }

    public function destroy(Request $request, string $filename): RedirectResponse
    {
        abort_unless($request->user()?->canModule('backup_restore', 'delete'), 403, 'Peran Anda tidak memiliki izin menghapus file backup.');
        $this->ensureEnabled();

        try {
            $this->backupService->deleteBackup($filename);

            AuditLog::record(
                'backup.deleted',
                "Menghapus file backup {$filename}",
                'backup',
                null
            );

            return back()->with('success', "File backup {$filename} berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function isEnabled(): bool
    {
        return (bool) config('cbt.backup_enabled', false);
    }

    private function ensureEnabled(): void
    {
        abort_unless($this->isEnabled(), 403, 'Fitur Backup & Restore sedang dinonaktifkan (mode demo). Aktifkan melalui BACKUP_ENABLED=true di file .env.');
    }
}
