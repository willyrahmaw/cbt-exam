<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatNilaiExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $guru;

    protected User $siswa;

    protected Kelas $kelas;

    protected MataPelajaran $mapel;

    protected Ujian $ujian;

    protected ExamAttempt $attempt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->guru = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->kelas = Kelas::create([
            'nama' => 'XII MIPA 1',
            'tingkat' => 12,
        ]);

        $this->siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'nomor_induk' => 'NISN123456',
            'is_active' => true,
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'MAT-12',
            'nama' => 'Matematika Peminatan',
        ]);

        $this->ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Akhir Semester Matematika',
            'deskripsi' => 'Ujian akhir semester genap',
            'durasi_menit' => 90,
            'waktu_mulai' => Carbon::now()->subDays(2),
            'waktu_selesai' => Carbon::now()->addDays(2),
            'token' => 'MAT123',
            'kkm' => 75.0,
            'acak_soal' => false,
            'acak_opsi' => false,
            'tampilkan_nilai' => true,
            'is_active' => true,
        ]);

        $this->attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'MAT123',
            'status' => 'selesai',
            'score_auto' => 60.0,
            'score_essay' => 25.0,
            'score_total' => 85.0,
            'needs_grading' => false,
            'started_at' => Carbon::now()->subHours(2),
            'finished_at' => Carbon::now()->subHour(),
        ]);
    }

    public function test_siswa_can_view_riwayat_nilai_page(): void
    {
        $response = $this->actingAs($this->siswa)->get(route('siswa.riwayat-nilai.index'));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Nilai & Transkrip');
        $response->assertSee('Ujian Akhir Semester Matematika');
        $response->assertSee('85.0');
        $response->assertSee('Lulus KKM');
    }

    public function test_siswa_can_export_transkrip_pdf(): void
    {
        $response = $this->actingAs($this->siswa)->get(route('siswa.riwayat-nilai.export-pdf'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_siswa_can_export_riwayat_excel(): void
    {
        $response = $this->actingAs($this->siswa)->get(route('siswa.riwayat-nilai.export-excel'));

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition') ?? '', '.xlsx') ||
            str_contains($response->headers->get('content-type') ?? '', 'spreadsheet')
        );
    }

    public function test_guest_cannot_export_siswa_riwayat(): void
    {
        $response = $this->get(route('siswa.riwayat-nilai.export-pdf'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_export_rekap_pdf_and_excel(): void
    {
        $pdfResponse = $this->actingAs($this->admin)->get(route('admin.rekap.export-pdf'));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');

        $excelResponse = $this->actingAs($this->admin)->get(route('admin.rekap.export-excel'));
        $excelResponse->assertStatus(200);
    }

    public function test_admin_can_export_individual_siswa_pdf(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.rekap.siswa-pdf', $this->siswa));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_guru_can_export_ujian_rekap_pdf(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.penilaian.export-pdf', $this->ujian));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }
}
