<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\KoreksiAttempt;
use App\Livewire\Guru\Ujian\Index as GuruUjianIndex;
use App\Models\AuditLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DuplicateUjianAndScoreAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_can_duplicate_exam_with_questions_and_classes(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);
        $soal = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan teorema Pythagoras.',
            'poin' => 20,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH Matematika',
            'token' => 'ORIG12',
            'durasi_menit' => 60,
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);
        $ujian->soals()->attach($soal->id, ['urutan' => 1, 'poin_override' => 25]);

        Livewire::actingAs($guru)
            ->test(GuruUjianIndex::class)
            ->call('duplicateUjian', $ujian->id)
            ->assertHasNoErrors();

        $copy = Ujian::where('judul', 'UH Matematika (Salinan)')->firstOrFail();
        $this->assertFalse($copy->is_active);
        $this->assertNotSame($ujian->token, $copy->token);
        $this->assertCount(1, $copy->kelas);
        $this->assertCount(1, $copy->soals);
        $this->assertSame(25.0, (float) $copy->soals->first()->pivot->poin_override);
        $this->assertTrue(AuditLog::where('action', 'ujian.duplicated')->exists());
    }

    public function test_saving_koreksi_attempt_records_audit_log(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'X MIPA 2', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'is_active' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);
        $soal = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Tuliskan paragraf narasi.',
            'poin' => 20,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH Bahasa',
            'token' => 'BIN999',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujian->soals()->attach($soal->id, ['urutan' => 1]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'BIN999',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(30),
            'finished_at' => now()->subMinutes(5),
            'score_auto' => 50,
            'score_essay' => 0,
            'score_total' => 50,
            'needs_grading' => true,
        ]);

        $answer = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal->id,
            'jawaban_teks' => 'Jawaban siswa...',
            'is_graded' => false,
        ]);

        Livewire::actingAs($guru)
            ->test(KoreksiAttempt::class, ['attempt' => $attempt])
            ->set("scores.{$answer->id}", 18)
            ->call('saveGrades')
            ->assertHasNoErrors();

        $this->assertTrue(AuditLog::where('action', 'nilai.koreksi_updated')->exists());
        $log = AuditLog::where('action', 'nilai.koreksi_updated')->latest('id')->firstOrFail();
        $this->assertStringContainsString('50 → 68', $log->description);
    }
}
