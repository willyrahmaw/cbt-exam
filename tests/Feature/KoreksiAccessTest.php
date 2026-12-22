<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\KoreksiAttempt;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KoreksiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_guru_mapel_teacher_can_open_koreksi_attempt_while_unassigned_gets_403(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guruAssigned = User::factory()->create(['role' => 'guru']);
        $guruOther = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        GuruMapel::create([
            'guru_id' => $guruAssigned->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
        ]);

        // Ujian dibuat oleh Admin (bukan oleh guruAssigned)
        $ujian = Ujian::create([
            'guru_id' => $admin->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'ASAS Matematika Bersama',
            'token' => 'MTK999',
            'durasi_menit' => 90,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'MTK999',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(40),
            'finished_at' => now()->subMinutes(10),
            'needs_grading' => true,
        ]);

        // Guru yang mengampu mapel+kelas tersebut boleh membuka halaman koreksi
        Livewire::actingAs($guruAssigned)
            ->test(KoreksiAttempt::class, ['attempt' => $attempt])
            ->assertOk();

        // Guru yang tidak mengampu tetap 403
        $this->actingAs($guruOther)
            ->get(route('guru.penilaian.koreksi', $attempt))
            ->assertForbidden();
    }
}
