<?php

namespace Tests\Feature;

use App\Livewire\Guru\Ujian\Editor as UjianEditor;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RemedialExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_remedial_prefills_below_kktp_students_preserves_original_score_and_restricts_visibility(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => '9A', 'tingkat' => '9']);
        GuruMapel::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas->id]);

        $siswaTuntas = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siswa Tuntas']);
        $siswaRemidi = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siswa Remidi']);

        $paket = KategoriSoal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'nama' => 'Bank Soal MTK',
        ]);
        $soal = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kategori_soal_id' => $paket->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => '1 + 1 = ?',
            'poin' => 100,
        ]);

        $ujianAsli = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'PH 1 Matematika',
            'token' => 'MTK001',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujianAsli->kelas()->attach([$kelas->id]);
        $ujianAsli->soals()->attach([$soal->id => ['urutan' => 1]]);

        $attemptTuntas = ExamAttempt::create([
            'ujian_id' => $ujianAsli->id,
            'user_id' => $siswaTuntas->id,
            'token_used' => 'MTK001',
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHour(),
            'status' => 'selesai',
            'score_total' => 85,
        ]);
        $attemptRemidi = ExamAttempt::create([
            'ujian_id' => $ujianAsli->id,
            'user_id' => $siswaRemidi->id,
            'token_used' => 'MTK001',
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHour(),
            'status' => 'selesai',
            'score_total' => 55,
        ]);

        // Pre-fill editor dari ?remedial_from=...
        Livewire::actingAs($guru)
            ->withQueryParams(['remedial_from' => $ujianAsli->id])
            ->test(UjianEditor::class)
            ->assertSet('is_remedial', true)
            ->assertSet('parent_ujian_id', $ujianAsli->id)
            ->assertSet('judul', '[REMIDI] PH 1 Matematika')
            ->assertSet('selectedSoalIds', [$soal->id])
            ->assertSet('selectedTargetSiswaIds', [$siswaRemidi->id])
            ->set('waktu_mulai', now()->subMinutes(10)->format('Y-m-d\TH:i'))
            ->set('waktu_selesai', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasNoErrors();

        $ujianRemidi = Ujian::where('parent_ujian_id', $ujianAsli->id)->firstOrFail();
        $this->assertTrue($ujianRemidi->is_remedial);
        $this->assertSame([$siswaRemidi->id], $ujianRemidi->targetSiswa()->pluck('users.id')->all());

        // Nilai asli tidak berubah sama sekali
        $this->assertSame(85.0, (float) $attemptTuntas->fresh()->score_total);
        $this->assertSame(55.0, (float) $attemptRemidi->fresh()->score_total);

        // Hanya siswa di bawah KKTP yang bisa melihat & mengakses ujian remidi
        $this->assertTrue(Ujian::whereKey($ujianRemidi->id)->visibleForStudent($siswaRemidi)->exists());
        $this->assertFalse(Ujian::whereKey($ujianRemidi->id)->visibleForStudent($siswaTuntas)->exists());

        $this->actingAs($siswaTuntas)
            ->get(route('siswa.ujian.konfirmasi', $ujianRemidi))
            ->assertForbidden();

        $this->actingAs($siswaRemidi)
            ->get(route('siswa.ujian.konfirmasi', $ujianRemidi))
            ->assertOk();
    }
}
