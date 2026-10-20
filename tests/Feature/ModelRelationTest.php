<?php

namespace Tests\Feature;

use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cbt_models_and_relationships(): void
    {
        // 1. Kelas & Siswa
        $kelas = Kelas::create(['nama' => 'XII MIPA 1', 'tingkat' => '12']);
        $siswa = User::create([
            'name' => 'Budi Siswa',
            'email' => 'siswa@test.com',
            'role' => 'siswa',
            'nomor_induk' => 'NIS12345',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('password'),
        ]);

        $this->assertTrue($siswa->isSiswa());
        $this->assertEquals($kelas->id, $siswa->kelas->id);
        $this->assertEquals(1, $kelas->siswas()->count());

        // 2. Guru & Mapel
        $guru = User::create([
            'name' => 'Pak Guru Kimia',
            'email' => 'guru@test.com',
            'role' => 'guru',
            'nomor_induk' => 'NIP99999',
            'password' => bcrypt('password'),
        ]);
        $mapel = MataPelajaran::create([
            'kode' => 'KIM',
            'nama' => 'Kimia Terapan',
        ]);
        GuruMapel::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
        ]);

        $this->assertTrue($guru->isGuru());
        $this->assertEquals(1, $guru->mataPelajarans()->count());
        $this->assertEquals(1, $mapel->gurus()->count());

        // 3. Kategori Soal & Soal & Opsi
        $kategori = KategoriSoal::create([
            'mata_pelajaran_id' => $mapel->id,
            'guru_id' => $guru->id,
            'nama' => 'Stoikiometri',
        ]);
        $soal = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kategori_soal_id' => $kategori->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Berapa massa molekul relatif dari $\\ce{H2O}$?',
            'poin' => 5.0,
        ]);
        $opsiBenar = SoalOpsi::create([
            'soal_id' => $soal->id,
            'label' => 'A',
            'teks' => '18 g/mol',
            'is_benar' => true,
            'urutan' => 1,
        ]);
        $opsiSalah = SoalOpsi::create([
            'soal_id' => $soal->id,
            'label' => 'B',
            'teks' => '16 g/mol',
            'is_benar' => false,
            'urutan' => 2,
        ]);

        $this->assertEquals(2, $soal->opsis()->count());
        $this->assertEquals($soal->id, $opsiBenar->soal->id);

        // 4. Ujian & UjianSoal & UjianKelas
        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Tengah Semester Kimia',
            'token' => 'KIMIA1',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75.0,
        ]);
        $ujian->soals()->attach($soal->id, ['urutan' => 1, 'poin_override' => 10.0]);
        $ujian->kelas()->attach($kelas->id);

        $this->assertEquals(1, $ujian->soals()->count());
        $this->assertEquals(1, $ujian->kelas()->count());
        $this->assertEquals(10.0, $ujian->totalPoin());

        // 5. Exam Attempt & Answers & Logs
        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'KIMIA1',
            'status' => 'berlangsung',
            'started_at' => now(),
        ]);
        $answer = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal->id,
            'selected_opsi_ids' => [$opsiBenar->id],
            'is_ragu' => false,
            'is_correct' => true,
            'score_obtained' => 10.0,
        ]);
        $log = ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'fullscreen_exit',
            'description' => 'Siswa keluar fullscreen',
        ]);

        $this->assertEquals(1, $attempt->answers()->count());
        $this->assertEquals(1, $attempt->activityLogs()->count());
        $this->assertEquals($attempt->id, $answer->attempt->id);
        $this->assertEquals($attempt->id, $log->attempt->id);
    }
}
