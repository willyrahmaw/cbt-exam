<?php

namespace Tests\Feature;

use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\IjazahEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\SupervisionNote;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamScoringService;
use App\Services\IjazahService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicPortalsAndCharacterTest extends TestCase
{
    use RefreshDatabase;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private MataPelajaran $mapel;

    private User $guru;

    private User $waliKelas;

    private User $waka;

    private User $ks;

    private User $pembina;

    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->waliKelas = User::create([
            'name' => 'Wali Kelas IX-A',
            'email' => 'wali.ixa@cbt.test',
            'role' => 'wali_kelas',
            'password' => bcrypt('password'),
        ]);
        $this->waka = User::create([
            'name' => 'Waka Akademik',
            'email' => 'waka@cbt.test',
            'role' => 'waka_akademik',
            'password' => bcrypt('password'),
        ]);
        $this->ks = User::create([
            'name' => 'Kepala Sekolah',
            'email' => 'ks@cbt.test',
            'role' => 'kepala_sekolah',
            'password' => bcrypt('password'),
        ]);
        $this->pembina = User::create([
            'name' => 'Pengawas Pembina',
            'email' => 'pembina@cbt.test',
            'role' => 'pengawas_pembina',
            'password' => bcrypt('password'),
        ]);
        $this->guru = User::create([
            'name' => 'Guru Mapel',
            'email' => 'guru.portal@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->kelasA = Kelas::create([
            'nama' => 'IX-A',
            'tingkat' => 9,
            'wali_kelas_id' => $this->waliKelas->id,
        ]);
        $this->kelasB = Kelas::create([
            'nama' => 'IX-B',
            'tingkat' => 9,
        ]);

        $this->siswa = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@cbt.test',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => '20261001',
            'nomor_peserta' => 'U-1001',
            'parent_access_code' => 'PIN999',
            'password' => bcrypt('20261001'),
        ]);

        $this->mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);
    }

    public function test_character_report_is_auto_generated_on_exam_grade(): void
    {
        $soal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => '2 + 2 = ?',
            'poin' => 100,
        ]);
        $opsi = SoalOpsi::create([
            'soal_id' => $soal->id,
            'label' => 'A',
            'teks' => '4',
            'is_benar' => true,
            'urutan' => 1,
        ]);
        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'ASAS Matematika',
            'token' => 'MTK001',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHour(),
        ]);
        $ujian->soals()->attach($soal->id, ['urutan' => 1]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'MTK001',
            'started_at' => Carbon::now()->subMinutes(5),
            'status' => 'berlangsung',
            'violation_count' => 1,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal->id,
            'selected_opsi_ids' => [$opsi->id],
        ]);
        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'tab_hidden',
            'description' => 'Pindah tab 1x',
            'created_at' => Carbon::now(),
        ]);

        app(ExamScoringService::class)->gradeAttempt($attempt, 'selesai');

        $report = $attempt->fresh()->characterReport;
        $this->assertNotNull($report);
        $this->assertSame(85, $report->kejujuran);
        $this->assertSame(100, $report->kedisiplinan);
        $this->assertSame(100, $report->tanggung_jawab);
        $this->assertSame(95, $report->integritas);
        $this->assertSame('Sangat Baik', $report->predikat);
        $this->assertStringContainsString('1x berpindah tab', (string) $report->catatan_deskripsi);
    }

    public function test_ijazah_formula_with_and_without_ujian_praktik(): void
    {
        $service = app(IjazahService::class);

        // Dengan Ujian Tulis & Ujian Praktik: AS = (80 + 90)/2 = 85; NI = 0.6*80 + 0.4*85 = 48 + 34 = 82
        $withUp = $service->calculateScores(80.0, 80.0, 90.0, true);
        $this->assertSame(85.0, $withUp['as_score']);
        $this->assertSame(82.0, $withUp['nilai_ijazah']);

        // Hanya Ujian Tulis saja: AS = 80; NI = 0.6*80 + 0.4*80 = 80
        $utOnly = $service->calculateScores(80.0, 80.0, 90.0, false);
        $this->assertSame(80.0, $utOnly['as_score']);
        $this->assertSame(80.0, $utOnly['nilai_ijazah']);
    }

    public function test_wali_kelas_is_scoped_and_readonly_while_waka_can_edit_ijazah(): void
    {
        $gb = Gradebook::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'kelas_id' => $this->kelasA->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);
        GradebookEntry::create([
            'gradebook_id' => $gb->id,
            'siswa_id' => $this->siswa->id,
            'na_sas' => 88.5,
            'nr_as' => 84.0,
            'nilai_rapor' => 85,
        ]);

        // Wali Kelas dapat melihat semua halaman di portalnya untuk kelas IX-A
        $this->actingAs($this->waliKelas)->get(route('wali-kelas.dashboard'))->assertOk();
        $this->actingAs($this->waliKelas)->get(route('wali-kelas.rekap-murni'))->assertOk()->assertSee('88.5');
        $this->actingAs($this->waliKelas)->get(route('wali-kelas.leger-rapor'))->assertOk()->assertSee('85');
        $this->actingAs($this->waliKelas)->get(route('wali-kelas.rekap-semester'))->assertOk();
        $this->actingAs($this->waliKelas)->get(route('wali-kelas.nilai-ijazah'))->assertOk();
        $this->actingAs($this->waliKelas)->get(route('wali-kelas.rapor-karakter'))->assertOk();

        // Wali Kelas ditolak mengakses route edit Waka
        $this->actingAs($this->waliKelas)
            ->post(route('waka.nilai-ijazah.save'), [])
            ->assertForbidden();

        // Waka Akademik bisa melihat semua kelas & menyimpan Nilai Ijazah
        $this->actingAs($this->waka)->get(route('waka.dashboard'))->assertOk()->assertSee('IX-B');
        $this->actingAs($this->waka)
            ->post(route('waka.nilai-ijazah.save'), [
                'kelas_id' => $this->kelasA->id,
                'mata_pelajaran_id' => $this->mapel->id,
                'tahun_pelajaran' => '2026/2027',
                'entries' => [
                    $this->siswa->id => [
                        'nr_sem_1' => 80,
                        'nr_sem_2' => 80,
                        'has_praktik' => '1',
                        'ut_score' => 80,
                        'up_score' => 90,
                    ],
                ],
            ])
            ->assertRedirect();

        $ijazah = IjazahEntry::where('siswa_id', $this->siswa->id)->firstOrFail();
        $this->assertEquals(85.0, $ijazah->as_score);
        $this->assertEquals(82.0, $ijazah->nilai_ijazah);

        // Cetak SKL oleh Waka & Wali Kelas menampilkan Surat Keterangan Kelulusan & nilai Ijazah
        $this->actingAs($this->waka)
            ->get(route('waka.nilai-ijazah.cetak-skl', ['kelas_id' => $this->kelasA->id]))
            ->assertOk()
            ->assertSee('SURAT KETERANGAN KELULUSAN')
            ->assertSee('LULUS')
            ->assertSee('82,00');

        $this->actingAs($this->waliKelas)
            ->get(route('wali-kelas.nilai-ijazah.cetak-skl', ['siswa_id' => $this->siswa->id]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('82,00');
    }

    public function test_orang_tua_ks_and_pengawas_pembina_portals_work(): void
    {
        // Portal Orang Tua
        $this->post(route('portal.orang-tua.login'), [
            'identifier' => '20261001',
            'pin' => 'SALAH',
        ])->assertRedirect();
        $this->assertNull(session('parent_portal_student_id'));

        $this->post(route('portal.orang-tua.login'), [
            'identifier' => '20261001',
            'pin' => 'PIN999',
        ])->assertRedirect(route('portal.orang-tua'));

        $this->get(route('portal.orang-tua'))
            ->assertOk()
            ->assertSee('Budi Santoso');

        // Pengawas Pembina buka 4 menu terpisah, kirim catatan supervisi & download CSV
        $this->actingAs($this->pembina)
            ->get(route('portal.pengawas-pembina'))
            ->assertOk();

        $this->actingAs($this->pembina)
            ->get(route('portal.pengawas-pembina.grafik'))
            ->assertOk();

        $this->actingAs($this->pembina)
            ->get(route('portal.pengawas-pembina.rapor-karakter'))
            ->assertOk();

        $this->actingAs($this->pembina)
            ->get(route('portal.pengawas-pembina.pembinaan'))
            ->assertOk();

        $this->actingAs($this->pembina)
            ->post(route('portal.pengawas-pembina.supervision.store'), [
                'kategori' => 'pembinaan',
                'judul' => 'Supervisi Semester Ganjil',
                'catatan_pengawas' => 'Tingkatkan integritas pengawasan ruang 3.',
            ])
            ->assertRedirect();

        $this->actingAs($this->pembina)
            ->get(route('portal.pengawas-pembina.export-csv'))
            ->assertOk();

        $note = SupervisionNote::firstOrFail();

        // Kepala Sekolah melihat & merespon catatan supervisi
        $this->actingAs($this->ks)
            ->get(route('portal.kepala-sekolah'))
            ->assertOk()
            ->assertSee('Supervisi Semester Ganjil');

        $this->actingAs($this->ks)
            ->post(route('portal.kepala-sekolah.supervision.respond', $note), [
                'respon_kepala_sekolah' => 'Sudah kami tindak lanjuti bersama panitia.',
                'status' => 'selesai',
            ])
            ->assertRedirect();

        $this->assertSame('selesai', $note->fresh()->status);
    }

    public function test_admin_can_access_academic_grade_menus_inside_admin_layout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.akademik.rekap-murni'))
            ->assertOk()
            ->assertSee('Nilai & Akademik')
            ->assertSee('Admin Portal')
            ->assertSee('size: 330mm 215mm;', false);

        $this->actingAs($admin)
            ->get(route('admin.akademik.leger-rapor'))
            ->assertOk()
            ->assertSee('Leger Rapor');

        $this->actingAs($admin)
            ->get(route('admin.akademik.rekap-semester'))
            ->assertOk()
            ->assertSee('Rapor Sem 1-6');

        $this->actingAs($admin)
            ->get(route('admin.akademik.nilai-ijazah'))
            ->assertOk()
            ->assertSee('Nilai Ijazah & SKL');

        $this->actingAs($admin)
            ->get(route('admin.akademik.rapor-karakter'))
            ->assertOk()
            ->assertSee('Rapor Karakter');

        $this->actingAs($admin)
            ->post(route('admin.akademik.nilai-ijazah.save'), [
                'kelas_id' => $this->kelasA->id,
                'mata_pelajaran_id' => $this->mapel->id,
                'tahun_pelajaran' => '2026/2027',
                'entries' => [
                    $this->siswa->id => [
                        'nr_sem_1' => 80,
                        'nr_sem_2' => 80,
                        'has_praktik' => '1',
                        'ut_score' => 80,
                        'up_score' => 90,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.akademik.nilai-ijazah.cetak-skl', ['kelas_id' => $this->kelasA->id]))
            ->assertOk()
            ->assertSee(route('admin.akademik.nilai-ijazah', ['kelas_id' => $this->kelasA->id, 'tahun_pelajaran' => '2026/2027']))
            ->assertSee('SURAT KETERANGAN KELULUSAN');

        $this->actingAs($this->waka)
            ->get(route('admin.akademik.rekap-murni'))
            ->assertForbidden();
    }
}
