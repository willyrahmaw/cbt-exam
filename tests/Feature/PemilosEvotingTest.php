<?php

namespace Tests\Feature;

use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PemilosEvotingTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_voter_can_vote_once_and_ballot_is_anonymous(): void
    {
        $event = PemilosEvent::create([
            'judul' => 'Pemilos Test 2026',
            'tahun_pelajaran' => '2026/2027',
            'status' => 'aktif',
            'target_pemilih' => 'siswa',
            'login_mode' => 'token',
            'tampilkan_hasil_live' => false,
            'allow_abstain' => false,
        ]);

        $kandidat = PemilosKandidat::create([
            'event_id' => $event->id,
            'no_urut' => 1,
            'nama_ketua' => 'Calon A',
        ]);

        $student = User::factory()->create([
            'role' => 'siswa',
            'nis' => '123456',
            'is_active' => true,
        ]);

        $dpt = PemilosDpt::create([
            'event_id' => $event->id,
            'user_id' => $student->id,
            'token' => 'ABC234',
            'is_eligible' => true,
        ]);

        $this->post(route('evoting.login-token'), [
            'event_id' => $event->id,
            'nis' => '123456',
            'token' => 'abc234',
        ])->assertRedirect(route('evoting.bilik'));

        $this->post(route('evoting.vote'), [
            'kandidat_id' => (string) $kandidat->id,
        ])->assertRedirect(route('evoting.selesai'));

        $dpt->refresh();
        $this->assertTrue($dpt->is_voted);
        $this->assertNotNull($dpt->token_used_at);
        $this->assertSame(1, PemilosVoter::where('event_id', $event->id)->count());
        $this->assertSame(1, PemilosVote::where('event_id', $event->id)->count());
        $this->assertFalse(Schema::hasColumn('pemilos_votes', 'user_id'));

        // Token yang sudah dipakai harus ditolak
        $this->post(route('evoting.login-token'), [
            'event_id' => $event->id,
            'nis' => '123456',
            'token' => 'ABC234',
        ])->assertSessionHas('error');
    }

    public function test_sso_voter_cannot_vote_twice(): void
    {
        $event = PemilosEvent::create([
            'judul' => 'Pemilos SSO 2026',
            'tahun_pelajaran' => '2026/2027',
            'status' => 'aktif',
            'target_pemilih' => 'siswa',
            'login_mode' => 'sso',
            'tampilkan_hasil_live' => true,
            'allow_abstain' => false,
        ]);

        $kandidat = PemilosKandidat::create([
            'event_id' => $event->id,
            'no_urut' => 1,
            'nama_ketua' => 'Calon B',
        ]);

        $student = User::factory()->create([
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->post(route('evoting.vote'), ['kandidat_id' => (string) $kandidat->id])
            ->assertRedirect(route('evoting.selesai'));

        $this->actingAs($student)
            ->post(route('evoting.vote'), ['kandidat_id' => (string) $kandidat->id])
            ->assertRedirect(route('evoting.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, PemilosVoter::where('event_id', $event->id)->count());
        $this->assertSame(1, PemilosVote::where('event_id', $event->id)->count());
    }

    public function test_live_result_respects_lock_setting(): void
    {
        $event = PemilosEvent::create([
            'judul' => 'Pemilos Terkunci',
            'tahun_pelajaran' => '2026/2027',
            'status' => 'aktif',
            'target_pemilih' => 'siswa',
            'login_mode' => 'token',
            'tampilkan_hasil_live' => false,
        ]);

        $kandidat = PemilosKandidat::create([
            'event_id' => $event->id,
            'no_urut' => 1,
            'nama_ketua' => 'Calon C',
        ]);

        PemilosVote::create([
            'event_id' => $event->id,
            'kandidat_id' => $kandidat->id,
            'voted_at' => now(),
        ]);

        $this->getJson(route('evoting.live.data', ['event' => $event->id]))
            ->assertOk()
            ->assertJsonPath('data.can_show_votes', false)
            ->assertJsonPath('data.total_votes', 0)
            ->assertJsonPath('data.kandidats', []);

        $event->update(['tampilkan_hasil_live' => true]);

        $this->getJson(route('evoting.live.data', ['event' => $event->id]))
            ->assertOk()
            ->assertJsonPath('data.can_show_votes', true)
            ->assertJsonPath('data.total_votes', 1)
            ->assertJsonPath('data.kandidats.0.votes', 1);
    }

    public function test_abstain_vote_is_allowed_only_when_enabled(): void
    {
        $event = PemilosEvent::create([
            'judul' => 'Pemilos Calon Tunggal',
            'tahun_pelajaran' => '2026/2027',
            'status' => 'aktif',
            'target_pemilih' => 'siswa',
            'login_mode' => 'sso',
            'allow_abstain' => false,
        ]);

        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        $this->actingAs($student)
            ->post(route('evoting.vote'), ['kandidat_id' => 'abstain'])
            ->assertSessionHas('error');

        $event->update(['allow_abstain' => true]);

        $this->actingAs($student)
            ->post(route('evoting.vote'), ['kandidat_id' => 'abstain'])
            ->assertRedirect(route('evoting.selesai'));

        $this->assertSame(1, PemilosVote::where('event_id', $event->id)->whereNull('kandidat_id')->count());
    }
}
