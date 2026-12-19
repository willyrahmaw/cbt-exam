<?php

namespace Tests\Feature;

use App\Livewire\Guru\Ujian\Editor;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UjianSusulanTest extends TestCase
{
    use RefreshDatabase;

    public function test_susulan_prefills_only_unattempted_students_and_restricts_visibility(): void
    {
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X IPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'is_active' => true]);
        GuruMapel::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas->id]);

        $siswaSudahIkut = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $siswaBelumIkut = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $soal = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Contoh pertanyaan susulan?',
            'kunci_jawaban_singkat' => 'ya',
            'poin' => 100,
        ]);

        $ujianUtama = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ulangan Harian 1',
            'token' => 'UH0001',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subDay(),
            'waktu_selesai' => now()->addDay(),
            'kkm' => 75,
            'is_active' => true,
            'is_remedial' => false,
            'is_susulan' => false,
        ]);
        $ujianUtama->kelas()->attach($kelas->id);
        $ujianUtama->soals()->attach($soal->id, ['urutan' => 1]);

        ExamAttempt::create([
            'ujian_id' => $ujianUtama->id,
            'user_id' => $siswaSudahIkut->id,
            'token_used' => 'UH0001',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(10),
            'status' => 'selesai',
            'score_total' => 85,
        ]);

        $this->actingAs($guru);

        Livewire::withQueryParams(['susulan_from' => $ujianUtama->id])
            ->test(Editor::class)
            ->assertSet('is_susulan', true)
            ->assertSet('is_remedial', false)
            ->assertSet('parent_ujian_id', $ujianUtama->id)
            ->assertSet('judul', '[SUSULAN] Ulangan Harian 1')
            ->assertSet('selectedTargetSiswaIds', [$siswaBelumIkut->id])
            ->set('token', 'SUS001')
            ->call('save')
            ->assertHasNoErrors();

        $susulan = Ujian::where('token', 'SUS001')->firstOrFail();
        $this->assertTrue($susulan->is_susulan);
        $this->assertFalse($susulan->is_remedial);
        $this->assertSame($ujianUtama->id, $susulan->parent_ujian_id);
        $this->assertTrue($ujianUtama->susulanUjians()->whereKey($susulan->id)->exists());

        // Hanya siswa yang belum ikut yang melihat ujian susulan
        $this->assertTrue(Ujian::visibleForStudent($siswaBelumIkut)->whereKey($susulan->id)->exists());
        $this->assertFalse(Ujian::visibleForStudent($siswaSudahIkut)->whereKey($susulan->id)->exists());
    }
}
