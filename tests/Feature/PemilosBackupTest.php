<?php

namespace Tests\Feature;

use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use App\Services\PemilosBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemilosBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilos_backup_exports_anonymous_aggregates_and_imports_without_overwriting(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $s1 = User::factory()->create(['role' => 'siswa', 'nomor_induk' => '0091000001', 'nis' => '5001', 'is_active' => true]);
        $s2 = User::factory()->create(['role' => 'siswa', 'nomor_induk' => '0091000002', 'nis' => '5002', 'is_active' => true]);
        $s3 = User::factory()->create(['role' => 'siswa', 'nomor_induk' => '0091000003', 'nis' => '5003', 'is_active' => true]);

        $event = PemilosEvent::create([
            'judul' => 'Pemilos OSIS 2026/2027',
            'tahun_pelajaran' => '2026/2027',
            'status' => 'selesai',
            'target_pemilih' => 'siswa',
            'login_mode' => 'token',
            'allow_abstain' => true,
        ]);

        $k1 = PemilosKandidat::create(['event_id' => $event->id, 'no_urut' => 1, 'nama_ketua' => 'Calon Satu']);
        $k2 = PemilosKandidat::create(['event_id' => $event->id, 'no_urut' => 2, 'nama_ketua' => 'Calon Dua']);

        PemilosDpt::create(['event_id' => $event->id, 'user_id' => $s1->id, 'token' => 'AAA111', 'is_voted' => true, 'voted_at' => now()]);
        PemilosDpt::create(['event_id' => $event->id, 'user_id' => $s2->id, 'token' => 'BBB222', 'is_voted' => true, 'voted_at' => now()]);
        PemilosDpt::create(['event_id' => $event->id, 'user_id' => $s3->id, 'token' => 'CCC333', 'is_voted' => false]);

        PemilosVoter::create(['event_id' => $event->id, 'user_id' => $s1->id, 'login_via' => 'token']);
        PemilosVoter::create(['event_id' => $event->id, 'user_id' => $s2->id, 'login_via' => 'token']);

        PemilosVote::create(['event_id' => $event->id, 'kandidat_id' => $k1->id]);
        PemilosVote::create(['event_id' => $event->id, 'kandidat_id' => null]); // abstain

        /** @var PemilosBackupService $service */
        $service = app(PemilosBackupService::class);
        $package = $service->exportEvent($event);

        // Pastikan skema valid & suara bersifat agregat anonim (tidak ada user_id di vote_counts)
        $this->assertSame(PemilosBackupService::SCHEMA, $package['schema']);
        $this->assertCount(2, $package['kandidats']);
        $this->assertCount(3, $package['dpt']);
        $this->assertArrayNotHasKey('votes', $package);
        foreach ($package['vote_counts'] as $vc) {
            $this->assertArrayNotHasKey('user_id', $vc);
            $this->assertArrayNotHasKey('voted_at', $vc);
        }

        // Impor ulang -> wajib membuat event baru (tidak menimpa event asli)
        $result = $service->importPackage($package, $admin);
        $this->assertSame(2, PemilosEvent::count());
        $this->assertNotSame($event->id, $result['event_id']);
        $this->assertSame(2, $result['kandidat_count']);
        $this->assertSame(3, $result['dpt_matched']);
        $this->assertSame(0, $result['dpt_unmatched']);
        $this->assertSame(2, $result['votes_imported']);

        $importedVotes = PemilosVote::where('event_id', $result['event_id'])->get();
        $this->assertCount(2, $importedVotes);
        $this->assertSame(1, $importedVotes->whereNull('kandidat_id')->count());
        $this->assertSame(2, PemilosVoter::where('event_id', $result['event_id'])->count());
    }
}
