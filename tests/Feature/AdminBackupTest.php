<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBackupTest extends TestCase
{
    use RefreshDatabase;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        $dir = storage_path('app/backups');
        foreach ($this->createdFiles as $file) {
            $path = $dir.DIRECTORY_SEPARATOR.$file;
            if (is_file($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_admin_can_create_download_restore_and_delete_backup(): void
    {
        config(['cbt.backup_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = Kelas::create(['nama' => 'X-BACKUP', 'tingkat' => '10']);

        $service = app(DatabaseBackupService::class);
        $before = array_column($service->listBackups(), 'filename');

        // Create backup via HTTP
        $this->actingAs($admin)
            ->post(route('admin.backup.store'), ['note' => 'Test snapshot'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $after = array_column($service->listBackups(), 'filename');
        $newFiles = array_values(array_diff($after, $before));
        $this->assertNotEmpty($newFiles);
        $filename = $newFiles[0];
        $this->createdFiles[] = $filename;

        // Index & download
        $this->actingAs($admin)
            ->get(route('admin.backup'))
            ->assertOk()
            ->assertSee($filename)
            ->assertSee('Test snapshot');

        $this->actingAs($admin)
            ->get(route('admin.backup.download', $filename))
            ->assertOk();

        // Hapus data setelah backup
        $kelas->delete();
        $this->assertDatabaseMissing('kelas', ['nama' => 'X-BACKUP']);

        // Restore harus menolak jika confirm_text salah
        $this->actingAs($admin)
            ->post(route('admin.backup.restore'), [
                'filename' => $filename,
                'confirm_text' => 'SALAH',
            ])
            ->assertSessionHasErrors('confirm_text');

        // Restore dengan konfirmasi RESTORE
        $beforeRestore = array_column($service->listBackups(), 'filename');
        $this->actingAs($admin)
            ->post(route('admin.backup.restore'), [
                'filename' => $filename,
                'confirm_text' => 'RESTORE',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $afterRestore = array_column($service->listBackups(), 'filename');
        foreach (array_diff($afterRestore, $beforeRestore) as $safetyFile) {
            $this->createdFiles[] = $safetyFile;
        }

        // Data X-BACKUP kembali utuh!
        $this->assertDatabaseHas('kelas', ['nama' => 'X-BACKUP']);
        $this->assertTrue(AuditLog::where('action', 'backup.created')->exists());
        $this->assertTrue(AuditLog::where('action', 'backup.restored')->exists());

        // Delete backup
        $this->actingAs($admin)
            ->delete(route('admin.backup.destroy', $filename))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_non_admin_cannot_access_backup_module(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.backup'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->post(route('admin.backup.store'))
            ->assertForbidden();
    }

    public function test_path_traversal_is_rejected(): void
    {
        $service = app(DatabaseBackupService::class);
        $this->assertFalse($service->isValidFilename('../.env'));
        $this->assertFalse($service->isValidFilename('..\\config\\app.php'));
        $this->assertTrue($service->isValidFilename('backup_20261221_120000.json.gz'));
    }

    public function test_backup_actions_are_blocked_when_disabled_in_demo_mode(): void
    {
        config(['cbt.backup_enabled' => false]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.backup'))
            ->assertOk()
            ->assertSee('Mode Demo')
            ->assertSee('BACKUP_ENABLED=true');

        $this->actingAs($admin)
            ->post(route('admin.backup.store'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.backup.restore'), ['filename' => 'test.json.gz', 'confirm_text' => 'RESTORE'])
            ->assertForbidden();
    }
}
