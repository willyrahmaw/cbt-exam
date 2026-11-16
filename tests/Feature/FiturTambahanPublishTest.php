<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\Index as AdminSettings;
use App\Livewire\Guru\Ujian\Monitoring;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\CbtSetting;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use App\Services\ExamTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FiturTambahanPublishTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    private Ujian $ujian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->kelas = Kelas::create(['nama' => 'XII MIPA 1', 'tingkat' => 12]);

        $this->guru = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
            'nomor_induk' => '198501012010011001',
        ]);

        $this->siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'is_active' => true,
            'nomor_induk' => '0051234567',
        ]);

        $this->mapel = MataPelajaran::create([
            'nama' => 'Matematika Peminatan',
            'kode' => 'MTK-XII',
        ]);

        GuruMapel::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
        ]);

        $this->ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Akhir Semester',
            'durasi_menit' => 90,
            'kkm' => 75.0,
            'token' => app(ExamTokenService::class)->generateToken(),
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHours(2),
            'is_active' => true,
        ]);

        $this->ujian->kelas()->attach($this->kelas->id);
    }

    public function test_admin_and_guru_can_access_cetak_kartu_peserta(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.cetak.kartu-peserta'));
        $response->assertOk();
        $response->assertSee($this->siswa->name);
        $response->assertSee('Cetak Kartu Peserta Ujian');

        $printResponse = $this->get(route('admin.cetak.kartu-peserta.print', ['kelas_id' => $this->kelas->id]));
        $printResponse->assertOk();
        $printResponse->assertSee('KARTU PESERTA UJIAN');
        $printResponse->assertSee('SMA Negeri 1 CBT Unggulan');

        $this->actingAs($this->guru);
        $responseGuru = $this->get(route('guru.cetak.kartu-peserta'));
        $responseGuru->assertOk();
        $responseGuru->assertSee('Cetak Kartu Peserta Ujian');

        $printResponseGuru = $this->get(route('guru.cetak.kartu-peserta.print', ['kelas_id' => $this->kelas->id]));
        $printResponseGuru->assertOk();
        $printResponseGuru->assertSee('KARTU PESERTA UJIAN');
        $printResponseGuru->assertSee('SMA Negeri 1 CBT Unggulan');
    }

    public function test_admin_and_guru_can_access_cetak_berita_acara_and_daftar_hadir(): void
    {
        $this->actingAs($this->guru);
        $beritaAcara = $this->get(route('guru.ujian.cetak-berita-acara', $this->ujian));
        $beritaAcara->assertOk();
        $beritaAcara->assertSee('PANITIA PENYELENGGARA UJIAN BERBASIS KOMPUTER (CBT)');
        $beritaAcara->assertSee('BERITA ACARA PELAKSANAAN UJIAN');
        $beritaAcara->assertSee($this->ujian->judul);
        $beritaAcara->assertSee('SMA Negeri 1 CBT Unggulan');
        $beritaAcara->assertSee('Dr. H. Ahmad Dahlan, M.Pd.');

        $daftarHadir = $this->get(route('guru.ujian.cetak-daftar-hadir', $this->ujian));
        $daftarHadir->assertOk();
        $daftarHadir->assertSee('PANITIA PENYELENGGARA UJIAN BERBASIS KOMPUTER (CBT)');
        $daftarHadir->assertSee('DAFTAR HADIR PESERTA UJIAN');
        $daftarHadir->assertSee($this->siswa->name);
        $daftarHadir->assertSee('SMA Negeri 1 CBT Unggulan');
        $daftarHadir->assertSee('Dr. H. Ahmad Dahlan, M.Pd.');
    }

    public function test_guru_can_broadcast_announcement_and_disable_it(): void
    {
        Livewire::actingAs($this->guru)
            ->test(Monitoring::class, ['ujian' => $this->ujian])
            ->set('broadcastPesan', 'Perhatian: Waktu tersisa 15 menit lagi, harap periksa kembali!')
            ->set('broadcastTipe', 'warning')
            ->call('sendBroadcast')
            ->assertDispatched('swal:alert');

        $this->assertDatabaseHas('ujian_pengumuman', [
            'ujian_id' => $this->ujian->id,
            'guru_id' => $this->guru->id,
            'pesan' => 'Perhatian: Waktu tersisa 15 menit lagi, harap periksa kembali!',
            'tipe' => 'warning',
            'is_active' => true,
        ]);

        $pengumuman = UjianPengumuman::where('ujian_id', $this->ujian->id)->first();

        // Guru bisa menonaktifkan pengumuman
        Livewire::actingAs($this->guru)
            ->test(Monitoring::class, ['ujian' => $this->ujian])
            ->call('disableAnnouncement', $pengumuman->id);

        $this->assertFalse($pengumuman->fresh()->is_active);
    }

    public function test_student_can_sync_offline_answers_after_reconnecting(): void
    {
        $soal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Nilai dari 2 + 2 = ?',
            'poin' => 10.0,
        ]);

        $opsiA = SoalOpsi::create([
            'soal_id' => $soal->id,
            'label' => 'A',
            'teks' => '4',
            'is_benar' => true,
            'urutan' => 1,
        ]);

        $this->ujian->soals()->attach($soal->id, ['urutan' => 1, 'poin_override' => 10.0]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => $this->ujian->token,
            'status' => 'berlangsung',
            'started_at' => now(),
            'needs_grading' => false,
        ]);

        $examAnswer = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal->id,
            'is_ragu' => false,
        ]);

        Livewire::actingAs($this->siswa)
            ->test(Kerjakan::class, ['attempt' => $attempt])
            ->call('syncOfflineAnswers', [
                [
                    'soalId' => $soal->id,
                    'selectedOpsiIds' => [$opsiA->id],
                    'ragu' => false,
                ],
            ])
            ->assertDispatched('swal:alert');

        $this->assertDatabaseHas('exam_answers', [
            'id' => $examAnswer->id,
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal->id,
            'is_ragu' => false,
        ]);
    }

    public function test_admin_can_upload_and_delete_school_logo_in_settings(): void
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('logo-sekolah.png', 200, 200);

        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->set('school_logo', $logo)
            ->call('saveSettings')
            ->assertHasNoErrors()
            ->assertDispatched('swal:alert');

        $savedPath = CbtSetting::get('school_logo');
        $this->assertNotEmpty($savedPath);
        $this->assertTrue(Storage::disk('public')->exists($savedPath));

        // Pastikan logo tampil di dokumen cetak
        $this->actingAs($this->guru);
        $beritaAcara = $this->get(route('guru.ujian.cetak-berita-acara', $this->ujian));
        $beritaAcara->assertOk();
        $beritaAcara->assertSee($savedPath);

        // Hapus logo sekolah
        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->call('deleteSchoolLogo')
            ->assertDispatched('swal:alert');

        $this->assertEmpty(CbtSetting::get('school_logo'));
        Storage::disk('public')->assertMissing($savedPath);
    }
}
