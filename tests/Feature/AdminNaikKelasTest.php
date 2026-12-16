<?php

namespace Tests\Feature;

use App\Livewire\Admin\NaikKelas\Index as NaikKelasIndex;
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

class AdminNaikKelasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private User $siswa;

    private Kelas $kelas10;

    private Kelas $kelas11;

    private Kelas $kelas12;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Penguji',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $this->guru = User::create([
            'name' => 'Guru Penguji',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->kelas10 = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $this->kelas11 = Kelas::create(['nama' => 'XI MIPA 1', 'tingkat' => '11']);
        $this->kelas12 = Kelas::create(['nama' => 'XII MIPA 1', 'tingkat' => '12']);

        $this->siswa = User::create([
            'name' => 'Siswa Penguji',
            'email' => 'siswa@cbt.com',
            'nomor_induk' => 'NISN001',
            'role' => 'siswa',
            'kelas_id' => $this->kelas10->id,
            'password' => bcrypt('password'),
        ]);
    }

    public function test_admin_can_access_naik_kelas_page(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('admin.naik-kelas'));
        $response->assertStatus(200);
        $response->assertSee('Kenaikan Kelas');
    }

    public function test_unauthorized_users_cannot_access_naik_kelas_page(): void
    {
        // Guru dilarang
        $this->actingAs($this->guru);
        $this->get(route('admin.naik-kelas'))->assertStatus(403);

        // Siswa dilarang
        $this->actingAs($this->siswa);
        $this->get(route('admin.naik-kelas'))->assertStatus(403);
    }

    public function test_admin_can_promote_students_to_next_class(): void
    {
        $this->actingAs($this->admin);

        // Buat 2 siswa tambahan di kelas 10
        $siswa2 = User::create([
            'name' => 'Siswa Dua',
            'email' => 'siswa2@cbt.com',
            'nomor_induk' => 'NISN002',
            'role' => 'siswa',
            'kelas_id' => $this->kelas10->id,
            'password' => bcrypt('password'),
        ]);

        Livewire::test(NaikKelasIndex::class)
            ->set('kelasAsalId', $this->kelas10->id)
            ->set('aksi', 'naik_kelas')
            ->set('kelasTujuanId', $this->kelas11->id)
            ->call('prosesKenaikan')
            ->assertDispatched('swal:alert');

        // Pastikan kedua siswa kini berada di kelas 11
        $this->assertEquals($this->kelas11->id, $this->siswa->fresh()->kelas_id);
        $this->assertEquals($this->kelas11->id, $siswa2->fresh()->kelas_id);
    }

    public function test_unchecked_student_stays_in_original_class(): void
    {
        $this->actingAs($this->admin);

        // Siswa yang akan tinggal kelas
        $siswaTinggal = User::create([
            'name' => 'Siswa Tinggal Kelas',
            'email' => 'tinggal@cbt.com',
            'nomor_induk' => 'NISN999',
            'role' => 'siswa',
            'kelas_id' => $this->kelas10->id,
            'password' => bcrypt('password'),
        ]);

        Livewire::test(NaikKelasIndex::class)
            ->set('kelasAsalId', $this->kelas10->id)
            ->set('aksi', 'naik_kelas')
            ->set('kelasTujuanId', $this->kelas11->id)
            // Hanya pilih $this->siswa, biarkan $siswaTinggal tidak dicentang
            ->set('selectedSiswaIds', [$this->siswa->id])
            ->call('prosesKenaikan')
            ->assertDispatched('swal:alert');

        // Siswa yang dicentang naik ke kelas 11
        $this->assertEquals($this->kelas11->id, $this->siswa->fresh()->kelas_id);

        // Siswa yang tidak dicentang tetap tinggal di kelas 10
        $this->assertEquals($this->kelas10->id, $siswaTinggal->fresh()->kelas_id);
    }

    public function test_admin_can_graduate_students_without_deleting_history(): void
    {
        $this->actingAs($this->admin);

        // Buat siswa kelas 12
        $siswa12 = User::create([
            'name' => 'Siswa Tingkat Akhir',
            'email' => 'siswa12@cbt.com',
            'nomor_induk' => 'NISN1212',
            'role' => 'siswa',
            'kelas_id' => $this->kelas12->id,
            'password' => bcrypt('password'),
        ]);

        // Simulasikan riwayat ujian masa lalu
        $mapel = MataPelajaran::create(['kode' => 'BIO', 'nama' => 'Biologi']);
        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Akhir Sekolah Biologi',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subDays(5),
            'waktu_selesai' => now()->addDays(5),
            'token' => 'LULUS1',
            'is_active' => true,
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa12->id,
            'token_used' => 'LULUS1',
            'status' => 'selesai',
            'started_at' => now()->subDays(5),
            'finished_at' => now()->subDays(5)->addMinutes(45),
            'score_auto' => 85,
            'score_essay' => 10,
            'score_total' => 95,
            'needs_grading' => false,
        ]);

        $soal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Apa itu fotosintesis?',
            'poin' => 10,
        ]);

        $answer = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal->id,
            'jawaban_teks' => 'A',
            'is_correct' => true,
            'score_obtained' => 10,
        ]);

        // Luluskan siswa tingkat akhir
        Livewire::test(NaikKelasIndex::class)
            ->set('kelasAsalId', $this->kelas12->id)
            ->set('aksi', 'lulus')
            ->set('statusKelulusan', 'tetap_aktif')
            ->call('prosesKenaikan')
            ->assertDispatched('swal:alert');

        $siswaFresh = $siswa12->fresh();

        // 1. Kelas menjadi null (alumni)
        $this->assertNull($siswaFresh->kelas_id);
        $this->assertTrue((bool) $siswaFresh->is_active);

        // 2. Kredensial akun tetap utuh
        $this->assertEquals('NISN1212', $siswaFresh->nomor_induk);
        $this->assertEquals('siswa12@cbt.com', $siswaFresh->email);

        // 3. Riwayat ujian masa lalu 100% utuh tidak terhapus
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'user_id' => $siswa12->id,
            'score_total' => 95,
        ]);

        $this->assertDatabaseHas('exam_answers', [
            'id' => $answer->id,
            'exam_attempt_id' => $attempt->id,
            'jawaban_teks' => 'A',
        ]);
    }

    public function test_admin_cannot_promote_to_the_same_class(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(NaikKelasIndex::class)
            ->set('kelasAsalId', $this->kelas10->id)
            ->set('aksi', 'naik_kelas')
            ->set('kelasTujuanId', $this->kelas10->id)
            ->call('prosesKenaikan')
            ->assertDispatched('swal:alert');
    }

    public function test_admin_cannot_promote_without_selected_students(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(NaikKelasIndex::class)
            ->set('kelasAsalId', $this->kelas10->id)
            ->set('aksi', 'naik_kelas')
            ->set('kelasTujuanId', $this->kelas11->id)
            ->set('selectedSiswaIds', [])
            ->call('prosesKenaikan')
            ->assertDispatched('swal:alert');
    }

    public function test_admin_cannot_promote_to_same_grade_level(): void
    {
        $this->actingAs($this->admin);

        $kelas10Lain = Kelas::create(['nama' => 'X MIPA 2', 'tingkat' => '10']);
        $siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $this->kelas10->id,
        ]);

        Livewire::test(NaikKelasIndex::class)
            ->set('kelasAsalId', $this->kelas10->id)
            ->set('aksi', 'naik_kelas')
            ->set('kelasTujuanId', $kelas10Lain->id)
            ->call('prosesKenaikan')
            ->assertDispatched('swal:alert');

        $this->assertEquals($this->kelas10->id, $siswa->fresh()->kelas_id);
    }
}
