<?php

namespace Tests\Feature;

use App\Livewire\Guru\Ujian\Editor;
use App\Livewire\Guru\Ujian\Index;
use App\Livewire\Guru\Ujian\Monitoring;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuruUjianTest extends TestCase
{
    use RefreshDatabase;

    private User $guru1;

    private User $guru2;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private MataPelajaran $mapelFisika;

    private Soal $soal1;

    private Soal $soal2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru1 = User::create([
            'name' => 'Guru Fisika',
            'email' => 'fisika@guru.cbt',
            'role' => 'guru',
            'nomor_induk' => '198501012010',
            'password' => bcrypt('password'),
        ]);

        $this->guru2 = User::create([
            'name' => 'Guru Biologi',
            'email' => 'biologi@guru.cbt',
            'role' => 'guru',
            'nomor_induk' => '198701012011',
            'password' => bcrypt('password'),
        ]);

        $this->kelasA = Kelas::create(['nama' => 'XII MIPA 1', 'tingkat' => 12]);
        $this->kelasB = Kelas::create(['nama' => 'XII MIPA 2', 'tingkat' => 12]);

        $this->mapelFisika = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika']);

        $this->soal1 = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Sebuah pegas memiliki konstanta $k = 200\\text{ N/m}$. Hitung energi potensial!',
            'poin' => 10.0,
        ]);

        $this->soal2 = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan hukum Faraday dan penerapannya!',
            'poin' => 20.0,
        ]);
    }

    public function test_guru_can_view_ujian_index_and_see_only_their_own_exams(): void
    {
        $ujian1 = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Tengah Semester Fisika',
            'token' => 'FISIKA',
            'durasi_menit' => 90,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 75.0,
            'is_active' => true,
        ]);

        $ujian2 = Ujian::create([
            'guru_id' => $this->guru2->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Biologi Seluler',
            'token' => 'BIOLOG',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 70.0,
            'is_active' => true,
        ]);

        $this->actingAs($this->guru1);

        $response = $this->get(route('guru.ujian.index'));
        $response->assertOk();
        $response->assertSee('Ujian Tengah Semester Fisika');
        $response->assertSee('FISIKA');
        $response->assertDontSee('Ujian Biologi Seluler');
        $response->assertDontSee('BIOLOG');
    }

    public function test_guru_can_create_new_ujian_with_classes_and_questions(): void
    {
        $this->actingAs($this->guru1);

        $mulai = Carbon::now()->addDay()->format('Y-m-d\TH:i');
        $selesai = Carbon::now()->addDays(2)->format('Y-m-d\TH:i');

        Livewire::test(Editor::class)
            ->set('judul', 'Penilaian Harian Fisika Inti')
            ->set('mata_pelajaran_id', $this->mapelFisika->id)
            ->set('deskripsi', 'Kerjakan soal dengan teliti dan jujur.')
            ->set('durasi_menit', 75)
            ->set('waktu_mulai', $mulai)
            ->set('waktu_selesai', $selesai)
            ->set('kkm', 80.0)
            ->set('token', 'INTI99')
            ->set('acak_soal', true)
            ->set('acak_opsi', true)
            ->set('selectedKelasIds', [$this->kelasA->id, $this->kelasB->id])
            ->set('selectedSoalIds', [$this->soal1->id, $this->soal2->id])
            ->set('soalOverrides', [
                $this->soal1->id => 15.0,
                $this->soal2->id => 35.0,
            ])
            ->call('save')
            ->assertRedirect(route('guru.ujian.index'));

        $this->assertDatabaseHas('ujian', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Penilaian Harian Fisika Inti',
            'token' => 'INTI99',
            'durasi_menit' => 75,
            'kkm' => 80.0,
            'acak_soal' => true,
            'acak_opsi' => true,
        ]);

        $ujian = Ujian::where('judul', 'Penilaian Harian Fisika Inti')->first();
        $this->assertNotNull($ujian);

        // Verifikasi relasi kelas
        $this->assertEquals(2, $ujian->kelas()->count());
        $this->assertTrue($ujian->kelas->contains($this->kelasA));
        $this->assertTrue($ujian->kelas->contains($this->kelasB));

        // Verifikasi relasi butir soal dan bobot override
        $this->assertEquals(2, $ujian->soals()->count());
        $pivots = $ujian->soals()->get()->keyBy('id');
        $this->assertEquals(15.0, (float) $pivots[$this->soal1->id]->pivot->poin_override);
        $this->assertEquals(35.0, (float) $pivots[$this->soal2->id]->pivot->poin_override);
    }

    public function test_guru_can_edit_existing_ujian(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Judul Awal',
            'token' => 'AWAL11',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->addDay(),
            'waktu_selesai' => Carbon::now()->addDays(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->sync([$this->kelasA->id]);
        $ujian->soals()->sync([$this->soal1->id => ['urutan' => 1, 'poin_override' => 10.0]]);

        $this->actingAs($this->guru1);

        Livewire::test(Editor::class, ['ujian' => $ujian])
            ->assertSet('judul', 'Judul Awal')
            ->assertSet('token', 'AWAL11')
            ->set('judul', 'Judul Telah Direvisi')
            ->set('durasi_menit', 120)
            ->call('save')
            ->assertRedirect(route('guru.ujian.index'));

        $this->assertDatabaseHas('ujian', [
            'id' => $ujian->id,
            'judul' => 'Judul Telah Direvisi',
            'durasi_menit' => 120,
        ]);
    }

    public function test_guru_can_regenerate_token(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Listrik Dinamis',
            'token' => 'OLDTOK',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 75.0,
            'is_active' => true,
        ]);

        $this->actingAs($this->guru1);

        Livewire::test(Index::class)
            ->call('regenerateToken', $ujian->id)
            ->assertDispatched('swal:alert');

        $ujian->refresh();
        $this->assertNotEquals('OLDTOK', $ujian->token);
        $this->assertEquals(6, strlen($ujian->token));
    }

    public function test_guru_cannot_edit_or_delete_other_gurus_ujian(): void
    {
        $ujianMilikhGuru2 = Ujian::create([
            'guru_id' => $this->guru2->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Rahasia Guru 2',
            'token' => 'SECRET',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->addDay(),
            'waktu_selesai' => Carbon::now()->addDays(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);

        $this->actingAs($this->guru1);

        // Percobaan akses edit via HTTP
        $response = $this->get(route('guru.ujian.edit', $ujianMilikhGuru2));
        $response->assertForbidden();

        // Percobaan delete via Livewire
        Livewire::test(Index::class)
            ->call('delete', $ujianMilikhGuru2->id)
            ->assertForbidden();

        $this->assertDatabaseHas('ujian', ['id' => $ujianMilikhGuru2->id]);
    }

    public function test_guru_can_view_monitoring_page_and_reset_student_attempt(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Termodinamika',
            'token' => 'TERMO1',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelasA->id);

        $siswa = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '2026001',
            'password' => bcrypt('password'),
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'TERMO1',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(15),
            'violation_count' => 3,
        ]);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'fullscreenchange',
            'description' => 'Siswa keluar dari layar penuh / fullscreen',
            'created_at' => Carbon::now()->subMinutes(5),
        ]);

        $this->actingAs($this->guru1);

        // Buka halaman monitoring
        $response = $this->get(route('guru.ujian.monitoring', $ujian));
        $response->assertOk();
        $response->assertSee('Budi Santoso');
        $response->assertSee('DILANGGAR');
        $response->assertSee('TERMO1');

        // Buka modal log aktivitas
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('openLogs', $attempt->id)
            ->assertSet('isLogModalOpen', true)
            ->assertSee('Siswa keluar dari layar penuh / fullscreen');

        // Reset attempt siswa
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('resetAttempt', $attempt->id)
            ->assertDispatched('swal:alert');

        $this->assertDatabaseMissing('exam_attempts', ['id' => $attempt->id]);
    }

    public function test_guru_can_allow_resume_student_attempt_with_same_token_and_preserved_answers(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Gelombang',
            'token' => 'GLMB01',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelasA->id);
        $ujian->soals()->attach($this->soal1->id, ['urutan' => 1, 'poin_override' => 10.0]);

        $siswa = User::create([
            'name' => 'Siswa Pelanggar',
            'email' => 'pelanggar@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '2026999',
            'password' => bcrypt('password'),
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'GLMB01',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(15),
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 1,
        ]);

        $answer = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soal1->id,
            'jawaban_teks' => 'Jawaban awal siswa',
            'is_ragu' => false,
        ]);

        $this->actingAs($this->guru1);

        // Guru mengklik "Izinkan Lanjut" di monitoring
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('allowResume', $attempt->id)
            ->assertDispatched('swal:alert');

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertNull($attempt->finished_at);
        $this->assertNull($attempt->device_id);

        // Siswa mencoba masuk kembali menggunakan TOKEN LAMA yang sama (GLMB01)
        $this->actingAs($siswa);
        Livewire::test(\App\Livewire\Siswa\Ujian\Index::class)
            ->call('startExam', $ujian->id, 'GLMB01')
            ->assertRedirect(route('siswa.ujian.kerjakan', $attempt));

        // Jawaban siswa tetap aman
        $answer->refresh();
        $this->assertEquals('Jawaban awal siswa', $answer->jawaban_teks);
    }

    public function test_guru_can_only_create_exam_for_their_assigned_subject(): void
    {
        // Beri guru1 penugasan mapel Fisika
        GuruMapel::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'kelas_id' => $this->kelasA->id,
        ]);

        // Buat mapel Kimia yang tidak diampu oleh guru1
        $mapelKimia = MataPelajaran::create(['kode' => 'KIM', 'nama' => 'Kimia']);

        $this->actingAs($this->guru1);

        // 1. Saat membuka editor ujian baru, mapel otomatis terisi Fisika
        Livewire::test(Editor::class)
            ->assertSet('mata_pelajaran_id', $this->mapelFisika->id);

        // 2. Jika mencoba memaksa memilih mapel Kimia yang bukan penugasannya, validasi menolak
        $mulai = Carbon::now()->addDay()->format('Y-m-d\TH:i');
        $selesai = Carbon::now()->addDays(2)->format('Y-m-d\TH:i');

        Livewire::test(Editor::class)
            ->set('judul', 'Ujian Kimia Ilegal')
            ->set('mata_pelajaran_id', $mapelKimia->id)
            ->set('durasi_menit', 60)
            ->set('waktu_mulai', $mulai)
            ->set('waktu_selesai', $selesai)
            ->set('kkm', 75.0)
            ->set('token', 'KIM999')
            ->set('selectedKelasIds', [$this->kelasA->id])
            ->set('selectedSoalIds', [$this->soal1->id])
            ->call('save')
            ->assertHasErrors(['mata_pelajaran_id']);

        $this->assertDatabaseMissing('ujian', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $mapelKimia->id,
        ]);
    }

    public function test_guru_can_create_and_update_exam_with_anti_cheat_toggle_option(): void
    {
        $this->actingAs($this->guru1);

        $mulai = Carbon::now()->addDay()->format('Y-m-d\TH:i');
        $selesai = Carbon::now()->addDays(2)->format('Y-m-d\TH:i');

        // 1. Buat ujian dengan anti-cheat dimatikan (mode fleksibel)
        Livewire::test(Editor::class)
            ->set('judul', 'Ujian Latihan Fleksibel')
            ->set('mata_pelajaran_id', $this->mapelFisika->id)
            ->set('durasi_menit', 45)
            ->set('waktu_mulai', $mulai)
            ->set('waktu_selesai', $selesai)
            ->set('kkm', 70.0)
            ->set('token', 'FLX123')
            ->set('is_anti_cheat', false)
            ->set('selectedKelasIds', [$this->kelasA->id])
            ->set('selectedSoalIds', [$this->soal1->id])
            ->call('save')
            ->assertHasNoErrors();

        $ujian = Ujian::where('judul', 'Ujian Latihan Fleksibel')->first();
        $this->assertNotNull($ujian);
        $this->assertFalse((bool) $ujian->is_anti_cheat);

        // 2. Edit ujian untuk mengaktifkan kembali proteksi anti-cheat
        Livewire::test(Editor::class, ['ujian' => $ujian])
            ->assertSet('is_anti_cheat', false)
            ->set('is_anti_cheat', true)
            ->call('save')
            ->assertHasNoErrors();

        $ujian->refresh();
        $this->assertTrue((bool) $ujian->is_anti_cheat);
    }

    public function test_guru_can_allow_resume_multiple_times_and_resets_violation_count(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Fisika Berulang',
            'token' => 'FSK999',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelasA->id);

        $siswa = User::create([
            'name' => 'Bambang Siswa',
            'email' => 'bambang@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '20268899',
            'password' => bcrypt('password'),
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'FSK999',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(20),
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 3,
        ]);

        $this->actingAs($this->guru1);

        // 1. Izin pertama
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('allowResume', $attempt->id)
            ->assertDispatched('swal:alert');

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        // Catatan pelanggaran TIDAK HILANG (tetap 3x)
        $this->assertEquals(3, $attempt->violation_count);

        // 2. Terkena pelanggaran lagi (ke-4 kali)
        $attempt->update([
            'status' => 'dilanggar',
            'finished_at' => Carbon::now(),
            'violation_count' => 4,
        ]);

        // Izin kedua kali
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('allowResume', $attempt->id)
            ->assertDispatched('swal:alert');

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        // Catatan pelanggaran tetap bertambah dan tidak hilang (tetap 4x)
        $this->assertEquals(4, $attempt->violation_count);

        // Verifikasi log tercatat 2 kali izin
        $logCount = ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->where('event_type', 'proctor_unlocked')
            ->count();
        $this->assertEquals(2, $logCount);
    }

    public function test_guru_can_allow_resume_or_reset_completed_student_for_remedial(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Remedial Fisika',
            'token' => 'RMD123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelasA->id);

        $siswa = User::create([
            'name' => 'Candra Siswa',
            'email' => 'candra@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '20267788',
            'password' => bcrypt('password'),
        ]);

        // Attempt sudah berstatus selesai
        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'RMD123',
            'status' => 'selesai',
            'started_at' => Carbon::now()->subMinutes(30),
            'finished_at' => Carbon::now()->subMinutes(5),
            'score_total' => 50.0,
        ]);

        $this->actingAs($this->guru1);

        // 1. Guru bisa membuka kembali sesi yang sudah selesai (allowResume)
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('allowResume', $attempt->id)
            ->assertDispatched('swal:alert');

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertNull($attempt->finished_at);

        // 2. Guru bisa mereset attempt siswa untuk ujian ulang dari nol (remedial)
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('resetAttempt', $attempt->id)
            ->assertDispatched('swal:alert');

        $this->assertDatabaseMissing('exam_attempts', [
            'id' => $attempt->id,
        ]);
    }

    public function test_guru_can_allow_resume_all_violated_students_in_bulk(): void
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Fisika Massal',
            'token' => 'MSL123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelasA->id);

        $siswa1 = User::create([
            'name' => 'Siswa Massal 1',
            'email' => 'massal1@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '20261111',
            'password' => bcrypt('password'),
        ]);

        $siswa2 = User::create([
            'name' => 'Siswa Massal 2',
            'email' => 'massal2@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '20262222',
            'password' => bcrypt('password'),
        ]);

        $attempt1 = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa1->id,
            'token_used' => 'MSL123',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(15),
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 3,
        ]);

        $attempt2 = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa2->id,
            'token_used' => 'MSL123',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(15),
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 3,
        ]);

        $this->actingAs($this->guru1);

        // Eksekusi izin massal
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('allowResumeAllViolated')
            ->assertDispatched('swal:alert');

        $attempt1->refresh();
        $attempt2->refresh();

        $this->assertEquals('berlangsung', $attempt1->status);
        $this->assertEquals(3, $attempt1->violation_count);
        $this->assertEquals('berlangsung', $attempt2->status);
        $this->assertEquals(3, $attempt2->violation_count);
    }
}
