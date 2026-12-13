<?php

namespace Tests\Feature;

use App\Exports\UserTemplateExport;
use App\Imports\UsersImport;
use App\Livewire\Admin\Mapel\Index as AdminMapelIndex;
use App\Livewire\Guru\Soal\Editor as SoalEditor;
use App\Livewire\Guru\Soal\Index as SoalIndex;
use App\Livewire\Guru\Ujian\Editor as UjianEditor;
use App\Livewire\Siswa\Dashboard as SiswaDashboard;
use App\Livewire\Siswa\Ujian\Index as SiswaUjianIndex;
use App\Models\ExamAttempt;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AgamaMapelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgamaExamFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_template_export_contains_agama_heading_and_sample_values(): void
    {
        $export = new UserTemplateExport('siswa');
        $headings = $export->headings();
        $rows = $export->collection();

        $this->assertContains('agama', $headings);
        $this->assertSame('Islam', $rows[0]['agama']);
        $this->assertSame('Kristen', $rows[1]['agama']);
        $this->assertSame('Hindu', $rows[2]['agama']);
    }

    public function test_users_import_normalizes_agama_and_rejects_invalid_agama(): void
    {
        $importer = new UsersImport;
        $importer->collection(collect([
            collect([
                'nama' => 'Siswa Islam',
                'email' => 'islam@cbt.test',
                'role' => 'siswa',
                'nomor_induk' => '1001',
                'kelas' => 'X IPA 1',
                'agama' => 'islam',
            ]),
            collect([
                'nama' => 'Siswa Kristen',
                'email' => 'kristen@cbt.test',
                'role' => 'siswa',
                'nomor_induk' => '1002',
                'kelas' => 'X IPA 1',
                'agama' => 'Kristen Protestan',
            ]),
            collect([
                'nama' => 'Siswa Buddha',
                'email' => 'buddha@cbt.test',
                'role' => 'siswa',
                'nomor_induk' => '1003',
                'kelas' => 'X IPA 1',
                'agama' => 'budha',
            ]),
            collect([
                'nama' => 'Siswa Tidak Valid',
                'email' => 'invalid@cbt.test',
                'role' => 'siswa',
                'nomor_induk' => '1004',
                'kelas' => 'X IPA 1',
                'agama' => 'Fiktif',
            ]),
        ]));

        $this->assertSame(3, $importer->importedCount);
        $this->assertCount(1, $importer->errors);
        $this->assertSame('Islam', User::where('email', 'islam@cbt.test')->value('agama'));
        $this->assertSame('Kristen', User::where('email', 'kristen@cbt.test')->value('agama'));
        $this->assertSame('Buddha', User::where('email', 'buddha@cbt.test')->value('agama'));
    }

    public function test_admin_sets_mapel_agama_once_soal_has_no_checklist_and_ujian_auto_inherits_target_agama(): void
    {
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => 10]);
        $admin = User::create([
            'name' => 'Admin CBT',
            'email' => 'admin@cbt.test',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);
        $guruPai = User::create([
            'name' => 'Guru PAI',
            'email' => 'gurupai@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        // 1. Admin mengatur agama khusus langsung di data Mata Pelajaran
        $this->actingAs($admin);
        Livewire::test(AdminMapelIndex::class)
            ->set('kode', 'PAI')
            ->set('nama', 'Pendidikan Agama Islam')
            ->set('agama', 'Islam')
            ->call('save')
            ->assertHasNoErrors();

        $mapelPai = MataPelajaran::where('kode', 'PAI')->firstOrFail();
        $this->assertSame('Islam', $mapelPai->agama);

        // 2. Guru membuat paket & soal tanpa perlu checklist agama
        $this->actingAs($guruPai);

        Livewire::test(SoalIndex::class)
            ->assertDontSee('Checklist Mapel Agama')
            ->set('paketNama', 'UTS PAI X')
            ->set('paketMapelId', $mapelPai->id)
            ->call('savePaket')
            ->assertHasNoErrors();

        $paket = KategoriSoal::where('nama', 'UTS PAI X')->firstOrFail();

        Livewire::test(SoalEditor::class)
            ->assertDontSee('Checklist Mapel Agama')
            ->set('mata_pelajaran_id', $mapelPai->id)
            ->set('kategori_soal_id', $paket->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', 'Rukun Islam ada berapa?')
            ->set('poin', '10')
            ->set('opsis.0.teks', '5')
            ->set('opsis.1.teks', '6')
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::where('guru_id', $guruPai->id)->firstOrFail();

        // 3. Saat Guru membuat Ujian & memilih MataPelajaran PAI -> target_agama otomatis terisi Islam
        Livewire::test(UjianEditor::class)
            ->set('judul', 'UTS Pendidikan Agama Islam')
            ->set('mata_pelajaran_id', $mapelPai->id)
            ->assertSet('is_mapel_agama', true)
            ->assertSet('target_agama', 'Islam')
            ->assertSee('Mapel Agama Otomatis: Islam')
            ->set('durasi_menit', 60)
            ->set('waktu_mulai', Carbon::now()->subMinutes(5)->format('Y-m-d\TH:i'))
            ->set('waktu_selesai', Carbon::now()->addHour()->format('Y-m-d\TH:i'))
            ->set('selectedKelasIds', [$kelas->id])
            ->call('toggleSelectSoal', $soal->id)
            ->call('save')
            ->assertRedirect(route('guru.ujian.index'));

        $ujian = Ujian::where('judul', 'UTS Pendidikan Agama Islam')->firstOrFail();
        $this->assertTrue($ujian->is_mapel_agama);
        $this->assertSame('Islam', $ujian->target_agama);
    }

    public function test_students_only_see_and_can_start_exams_matching_their_agama(): void
    {
        $kelas = Kelas::create(['nama' => 'XI IPS 1', 'tingkat' => 11]);
        $guruPai = User::create(['name' => 'Guru PAI', 'email' => 'pai@cbt.test', 'role' => 'guru', 'password' => bcrypt('password')]);
        $guruPak = User::create(['name' => 'Guru PAK', 'email' => 'pak@cbt.test', 'role' => 'guru', 'password' => bcrypt('password')]);

        $siswaIslam = User::create(['name' => 'Ali', 'email' => 'ali@cbt.test', 'role' => 'siswa', 'kelas_id' => $kelas->id, 'agama' => 'Islam', 'password' => bcrypt('password')]);
        $siswaKristen = User::create(['name' => 'Grace', 'email' => 'grace@cbt.test', 'role' => 'siswa', 'kelas_id' => $kelas->id, 'agama' => 'Kristen', 'password' => bcrypt('password')]);
        $siswaTanpaAgama = User::create(['name' => 'Budi', 'email' => 'budi@cbt.test', 'role' => 'siswa', 'kelas_id' => $kelas->id, 'agama' => null, 'password' => bcrypt('password')]);

        $mapelPai = MataPelajaran::create(['kode' => 'PAI-11', 'nama' => 'Agama Islam']);
        $mapelPak = MataPelajaran::create(['kode' => 'PAK-11', 'nama' => 'Agama Kristen']);
        $mapelUmum = MataPelajaran::create(['kode' => 'MTK-11', 'nama' => 'Matematika']);

        $soalPai = Soal::create(['guru_id' => $guruPai->id, 'mata_pelajaran_id' => $mapelPai->id, 'tipe' => 'isian_singkat', 'is_mapel_agama' => true, 'agama' => 'Islam', 'pertanyaan' => 'Soal PAI', 'kunci_jawaban_singkat' => 'Benar', 'poin' => 10]);
        $soalPak = Soal::create(['guru_id' => $guruPak->id, 'mata_pelajaran_id' => $mapelPak->id, 'tipe' => 'isian_singkat', 'is_mapel_agama' => true, 'agama' => 'Kristen', 'pertanyaan' => 'Soal PAK', 'kunci_jawaban_singkat' => 'Benar', 'poin' => 10]);
        $soalUmum = Soal::create(['guru_id' => $guruPai->id, 'mata_pelajaran_id' => $mapelUmum->id, 'tipe' => 'pilihan_ganda', 'pertanyaan' => '2+2=?', 'poin' => 10]);
        SoalOpsi::create(['soal_id' => $soalUmum->id, 'label' => 'A', 'teks' => '4', 'is_benar' => true, 'urutan' => 1]);

        $ujianPai = Ujian::create([
            'guru_id' => $guruPai->id,
            'mata_pelajaran_id' => $mapelPai->id,
            'judul' => 'Ujian PAI XI',
            'token' => 'PAI123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addHour(),
            'is_anti_cheat' => false,
            'is_active' => true,
            'is_mapel_agama' => true,
            'target_agama' => 'Islam',
        ]);
        $ujianPai->kelas()->attach($kelas->id);
        $ujianPai->soals()->sync([$soalPai->id => ['urutan' => 1]]);

        $ujianPak = Ujian::create([
            'guru_id' => $guruPak->id,
            'mata_pelajaran_id' => $mapelPak->id,
            'judul' => 'Ujian PAK XI',
            'token' => 'PAK123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addHour(),
            'is_anti_cheat' => false,
            'is_active' => true,
            'is_mapel_agama' => true,
            'target_agama' => 'Kristen',
        ]);
        $ujianPak->kelas()->attach($kelas->id);
        $ujianPak->soals()->sync([$soalPak->id => ['urutan' => 1]]);

        $ujianUmum = Ujian::create([
            'guru_id' => $guruPai->id,
            'mata_pelajaran_id' => $mapelUmum->id,
            'judul' => 'Ujian Matematika XI',
            'token' => 'MTK123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addHour(),
            'is_anti_cheat' => false,
            'is_active' => true,
            'is_mapel_agama' => false,
            'target_agama' => null,
        ]);
        $ujianUmum->kelas()->attach($kelas->id);
        $ujianUmum->soals()->sync([$soalUmum->id => ['urutan' => 1]]);

        // 1. Siswa Islam melihat Ujian PAI + Matematika, TIDAK melihat Ujian PAK
        $this->actingAs($siswaIslam);
        Livewire::test(SiswaUjianIndex::class)
            ->assertSee('Ujian PAI XI')
            ->assertSee('Ujian Matematika XI')
            ->assertDontSee('Ujian PAK XI')
            // Coba bypass startExam Ujian PAK -> ditolak di server, tidak buat attempt
            ->call('startExam', $ujianPak->id, 'PAK123');

        $this->assertDatabaseMissing('exam_attempts', [
            'ujian_id' => $ujianPak->id,
            'user_id' => $siswaIslam->id,
        ]);

        Livewire::test(SiswaDashboard::class)
            ->assertSee('Ujian PAI XI')
            ->assertDontSee('Ujian PAK XI');

        // Siswa Islam bisa memulai Ujian PAI
        Livewire::test(SiswaUjianIndex::class)
            ->call('startExam', $ujianPai->id, 'PAI123')
            ->assertRedirect();
        $this->assertTrue(ExamAttempt::where('ujian_id', $ujianPai->id)->where('user_id', $siswaIslam->id)->exists());

        // 2. Siswa Kristen melihat Ujian PAK + Matematika, TIDAK melihat Ujian PAI
        $this->actingAs($siswaKristen);
        Livewire::test(SiswaUjianIndex::class)
            ->assertSee('Ujian PAK XI')
            ->assertSee('Ujian Matematika XI')
            ->assertDontSee('Ujian PAI XI');

        // 3. Siswa tanpa agama hanya melihat Ujian Matematika + banner peringatan data agama belum diisi
        $this->actingAs($siswaTanpaAgama);
        Livewire::test(SiswaUjianIndex::class)
            ->assertSee('Ujian Matematika XI')
            ->assertDontSee('Ujian PAI XI')
            ->assertDontSee('Ujian PAK XI')
            ->assertSee('data agama pada akun Anda belum diisi');

        // 4. Daftar Hadir Ujian PAI hanya mencantumkan siswa beragama Islam
        $this->actingAs($guruPai)
            ->get(route('guru.ujian.cetak-daftar-hadir', $ujianPai))
            ->assertOk()
            ->assertSee('Ali')
            ->assertDontSee('Grace');
    }

    public function test_agama_mapel_seeder_is_idempotent_and_isolates_exams_for_all_six_religions(): void
    {
        $this->seed(AgamaMapelSeeder::class);
        $this->seed(AgamaMapelSeeder::class); // Jalankan 2x untuk pastikan tidak duplikat

        $expectedCodes = ['PAI', 'PAK', 'PAKAT', 'PAH', 'PAB', 'PAKH'];
        foreach ($expectedCodes as $kode) {
            $this->assertSame(1, MataPelajaran::where('kode', $kode)->count());
        }

        $this->assertSame(6, MataPelajaran::whereNotNull('agama')->count());
        $this->assertSame(6, Ujian::where('is_mapel_agama', true)->count());
        $this->assertSame(12, Soal::count());

        // Siswa Hindu hanya melihat ujian Agama Hindu dan tidak melihat PAI/PAK/dll.
        $siswaHindu = User::where('email', 'siswa.hindu@cbt.com')->firstOrFail();
        $this->actingAs($siswaHindu);

        Livewire::test(SiswaUjianIndex::class)
            ->assertSee('Pendidikan Agama Hindu & Budi Pekerti')
            ->assertDontSee('Pendidikan Agama Islam & Budi Pekerti')
            ->assertDontSee('Pendidikan Agama Konghucu & Budi Pekerti');
    }
}
