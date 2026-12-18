<?php

namespace Tests\Feature;

use App\Enums\KategoriEvaluasi;
use App\Livewire\Guru\Soal\Index as SoalIndex;
use App\Livewire\Guru\Ujian\Editor as UjianEditor;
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

class CentralExamAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_guru_is_restricted_to_daily_categories_while_coordinator_can_create_central(): void
    {
        $mapel = MataPelajaran::create(['nama' => 'Informatika', 'kode' => 'INF', 'is_active' => true]);
        $regularGuru = User::factory()->create(['role' => 'guru']);
        $koordinator = User::factory()->create([
            'role' => 'guru',
            'can_access_all_mapel' => true,
            'can_manage_central_exam' => true,
        ]);

        // Guru biasa ditolak saat membuat paket kategori ASAS
        Livewire::actingAs($regularGuru)
            ->test(SoalIndex::class)
            ->set('paketNama', 'Paket ASAS Illegal')
            ->set('paketKategoriEvaluasi', KategoriEvaluasi::Asas->value)
            ->set('paketMapelId', $mapel->id)
            ->call('savePaket')
            ->assertHasErrors(['paketKategoriEvaluasi']);

        // Guru biasa boleh membuat paket harian ASESMEN LINGKUP MATERI
        Livewire::actingAs($regularGuru)
            ->test(SoalIndex::class)
            ->set('paketNama', 'Ulangan Harian Bab 1')
            ->set('paketKategoriEvaluasi', KategoriEvaluasi::AsesmenLingkupMateri->value)
            ->set('paketMapelId', $mapel->id)
            ->call('savePaket')
            ->assertHasNoErrors();

        // Koordinator Utama boleh membuat paket ASAS untuk mapel mana pun
        Livewire::actingAs($koordinator)
            ->test(SoalIndex::class)
            ->set('paketNama', 'Paket ASAS Informatika 9')
            ->set('paketKategoriEvaluasi', KategoriEvaluasi::Asas->value)
            ->set('paketMapelId', $mapel->id)
            ->call('savePaket')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('kategori_soal', [
            'guru_id' => $koordinator->id,
            'nama' => 'Paket ASAS Informatika 9',
            'kategori_evaluasi' => 'ASAS',
        ]);
    }

    public function test_central_exam_is_accessible_per_assigned_kelas_only_and_daily_exam_stays_private(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pakA = User::factory()->create(['role' => 'guru']);
        $pakB = User::factory()->create(['role' => 'guru']);

        $mapel = MataPelajaran::create(['nama' => 'Informatika', 'kode' => 'INF', 'is_active' => true]);
        $kelas9A = Kelas::create(['nama' => '9A', 'tingkat' => '9']);
        $kelas9B = Kelas::create(['nama' => '9B', 'tingkat' => '9']);

        // SK Mengajar: Pak A hanya 9A, Pak B hanya 9B
        GuruMapel::create(['guru_id' => $pakA->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas9A->id]);
        GuruMapel::create(['guru_id' => $pakB->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas9B->id]);

        // Admin menjadwalkan 1 ujian ASAS untuk 9A dan 9B
        $ujianAsas = Ujian::create([
            'guru_id' => $admin->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'ASAS Informatika Kelas 9',
            'kategori_evaluasi' => KategoriEvaluasi::Asas->value,
            'token' => 'ASAS01',
            'durasi_menit' => 90,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHours(2),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujianAsas->kelas()->attach([$kelas9A->id, $kelas9B->id]);

        // Pak B membuat ujian harian (LAIN-LAIN)
        $ujianHarianPakB = Ujian::create([
            'guru_id' => $pakB->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Kuis Harian Pak B',
            'kategori_evaluasi' => KategoriEvaluasi::LainLain->value,
            'token' => 'HAR01',
            'durasi_menit' => 45,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHours(2),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujianHarianPakB->kelas()->attach([$kelas9B->id]);

        // Pak A melihat ASAS (tapi tidak melihat ujian harian Pak B)
        $accessiblePakA = Ujian::accessibleForGuru($pakA)->pluck('id')->all();
        $this->assertContains($ujianAsas->id, $accessiblePakA);
        $this->assertNotContains($ujianHarianPakB->id, $accessiblePakA);

        // Pak A hanya mendapat kelas 9A pada ASAS, dan tidak bisa edit/hapus ujian Admin
        $this->assertSame([$kelas9A->id], $ujianAsas->assignedKelasIdsForGuru($pakA));
        $this->assertTrue($pakA->can('view', $ujianAsas));
        $this->assertFalse($pakA->can('update', $ujianAsas));
        $this->assertFalse($pakA->can('delete', $ujianAsas));

        // Admin dapat membuka halaman penjadwalan terpusat /admin/ujian & /admin/ujian/create dengan layout Admin (bukan Guru)
        $this->actingAs($admin)
            ->get(route('admin.ujian.index'))
            ->assertOk()
            ->assertSee('Jadwal Ujian Bersama')
            ->assertDontSee('CBT Guru');

        $this->actingAs($admin)
            ->get(route('admin.ujian.create'))
            ->assertOk()
            ->assertSee('Jadwal Ujian Bersama')
            ->assertDontSee('CBT Guru');

        // Guru membuka /guru/ujian tetap menggunakan layout Guru (bukan Admin Portal) dan filter mapel sesuai penugasan
        $mapelLain = MataPelajaran::create(['nama' => 'Biologi', 'kode' => 'BIO', 'is_active' => true]);
        $this->actingAs($pakA)
            ->get(route('guru.ujian.index'))
            ->assertOk()
            ->assertDontSee('Admin Portal')
            ->assertSee('Informatika')
            ->assertDontSee($mapelLain->nama);

        // Di Buat Ujian Guru, Pak A hanya melihat kelas penugasannya (9A), tidak melihat 9B; Admin tetap melihat semua kelas
        Livewire::actingAs($pakA)
            ->test(UjianEditor::class)
            ->assertViewHas('kelasList', fn ($list) => $list->pluck('id')->all() === [$kelas9A->id]);

        Livewire::actingAs($admin)
            ->test(UjianEditor::class)
            ->assertViewHas('kelasList', fn ($list) => $list->pluck('id')->contains($kelas9A->id) && $list->pluck('id')->contains($kelas9B->id));
    }

    public function test_koordinator_can_pick_central_bank_soal_created_by_another_teacher(): void
    {
        $mapel = MataPelajaran::create(['nama' => 'Bahasa Indonesia', 'kode' => 'BIN', 'is_active' => true]);
        $patih = User::factory()->create(['role' => 'guru', 'name' => 'Patih Gajah Mada']);
        $dewi = User::factory()->create([
            'role' => 'guru',
            'name' => 'Dewi Pohari',
            'can_manage_central_exam' => true,
        ]);

        $paketAsas = KategoriSoal::create([
            'guru_id' => $patih->id,
            'mata_pelajaran_id' => $mapel->id,
            'nama' => 'ASAS Bahasa Indonesia',
            'kategori_evaluasi' => KategoriEvaluasi::Asas->value,
        ]);

        $soal = Soal::create([
            'guru_id' => $patih->id,
            'mata_pelajaran_id' => $mapel->id,
            'kategori_soal_id' => $paketAsas->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Soal ASAS BIN dari Patih',
            'poin' => 10,
        ]);

        Livewire::actingAs($dewi)
            ->test(UjianEditor::class)
            ->set('mata_pelajaran_id', $mapel->id)
            ->call('selectAllFromKategori', $paketAsas->id)
            ->assertSet('selectedSoalIds', [$soal->id]);

        // Dewi juga melihat paket ASAS milik Patih di halaman Bank Soal (/guru/soal) dan detail paketnya
        $this->actingAs($dewi)
            ->get(route('guru.soal.index'))
            ->assertOk()
            ->assertSee('ASAS Bahasa Indonesia');

        $this->actingAs($dewi)
            ->get(route('guru.soal.paket', $paketAsas))
            ->assertOk()
            ->assertSee('Soal ASAS BIN dari Patih');

        // Guru non-koordinator yang mengampu mapel tersebut boleh MELIHAT (read-only) bank soal ASAS
        $guruBiasa = User::factory()->create(['role' => 'guru', 'name' => 'Guru Biasa BIN']);
        $kelas = Kelas::create(['nama' => '9C', 'tingkat' => '9']);
        GuruMapel::create(['guru_id' => $guruBiasa->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas->id]);

        $this->actingAs($guruBiasa)
            ->get(route('guru.soal.index'))
            ->assertOk()
            ->assertSee('ASAS Bahasa Indonesia')
            ->assertSee('Hanya Lihat')
            ->assertDontSee('Import Excel')
            ->assertDontSee('Import Word (.docx)')
            ->assertDontSee('Copas dari Word');

        Livewire::actingAs($guruBiasa)
            ->test(SoalIndex::class)
            ->call('openImportModal')
            ->assertForbidden();

        // Paket kosong (0 soal) juga tidak menampilkan tombol upload/tambah bagi guru non-koordinator
        $paketKosong = KategoriSoal::create([
            'guru_id' => $patih->id,
            'mata_pelajaran_id' => $mapel->id,
            'nama' => 'ASAS Kosong BIN',
            'kategori_evaluasi' => KategoriEvaluasi::Asas->value,
        ]);

        $this->actingAs($guruBiasa)
            ->get(route('guru.soal.paket', $paketKosong))
            ->assertOk()
            ->assertSee('Mode Hanya Lihat')
            ->assertDontSee('+ Tambah Soal Pertama')
            ->assertDontSee('Import Word (.docx)')
            ->assertDontSee('Copas dari Word')
            ->assertDontSee('Import Excel');

        $this->actingAs($guruBiasa)
            ->get(route('guru.soal.paket', $paketAsas))
            ->assertOk()
            ->assertSee('Soal ASAS BIN dari Patih')
            ->assertSee('Mode Hanya Lihat')
            ->assertDontSee('+ Tambah Soal ke Paket');

        // Guru non-koordinator juga bisa memakai soal dari bank soal ASAS mapelnya saat buat ujian
        Livewire::actingAs($guruBiasa)
            ->test(UjianEditor::class)
            ->set('mata_pelajaran_id', $mapel->id)
            ->call('selectAllFromKategori', $paketAsas->id)
            ->assertSet('selectedSoalIds', [$soal->id]);
    }
}
