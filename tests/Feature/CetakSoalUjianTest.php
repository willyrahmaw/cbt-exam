<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CetakSoalUjianTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $guruLain;

    private User $admin;

    private User $siswa;

    private MataPelajaran $mapel;

    private Kelas $kelas;

    private Ujian $ujian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->guruLain = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->kelas = Kelas::create([
            'nama' => 'X MIPA 1',
            'tingkat' => 10,
        ]);

        $this->siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'is_active' => true,
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'MAT-10',
            'nama' => 'Matematika Peminatan',
        ]);

        $this->ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Penilaian Harian Matematika',
            'deskripsi' => 'Ujian bab trigonometri',
            'durasi_menit' => 90,
            'waktu_mulai' => now()->subDay(),
            'waktu_selesai' => now()->addDay(),
            'kkm' => 75,
            'token' => 'ABC123',
            'is_active' => true,
        ]);

        $this->ujian->kelas()->attach($this->kelas->id);

        // Buat butir-butir soal dari berbagai tipe
        $soalPg = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Nilai dari $\\sin(30^\\circ)$ adalah...',
            'poin' => 20,
        ]);

        SoalOpsi::create([
            'soal_id' => $soalPg->id,
            'label' => 'A',
            'teks' => '$\\frac{1}{2}$',
            'is_benar' => true,
            'urutan' => 1,
        ]);
        SoalOpsi::create([
            'soal_id' => $soalPg->id,
            'label' => 'B',
            'teks' => '$\\frac{1}{2}\\sqrt{2}$',
            'is_benar' => false,
            'urutan' => 2,
        ]);

        $soalPgk = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Pilihlah rumus trigonometri yang bernilai positif di kuadran I:',
            'poin' => 20,
        ]);

        SoalOpsi::create([
            'soal_id' => $soalPgk->id,
            'label' => 'A',
            'teks' => 'Sinus',
            'is_benar' => true,
            'urutan' => 1,
        ]);
        SoalOpsi::create([
            'soal_id' => $soalPgk->id,
            'label' => 'B',
            'teks' => 'Cosinus',
            'is_benar' => true,
            'urutan' => 2,
        ]);

        $soalIsian = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Berapa besar sudut siku-siku dalam derajat?',
            'kunci_jawaban_singkat' => '90',
            'poin' => 20,
        ]);

        $soalEssay = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Buktikan bahwa $\\sin^2(x) + \\cos^2(x) = 1$!',
            'pembahasan' => 'Gunakan identitas phytagoras pada segitiga siku-siku dengan sisi $a, b, c$.',
            'poin' => 40,
        ]);

        $this->ujian->soals()->attach([
            $soalPg->id => ['urutan' => 1, 'poin_override' => null],
            $soalPgk->id => ['urutan' => 2, 'poin_override' => null],
            $soalIsian->id => ['urutan' => 3, 'poin_override' => null],
            $soalEssay->id => ['urutan' => 4, 'poin_override' => null],
        ]);
    }

    public function test_guru_can_access_cetak_soal_for_own_exam(): void
    {
        $response = $this->actingAs($this->guru)
            ->get(route('guru.ujian.cetak-soal', $this->ujian));

        $response->assertStatus(200);
        $response->assertSee('Penilaian Harian Matematika');
        $response->assertSee('Matematika Peminatan');
        $response->assertSee('X MIPA 1');
        $response->assertSee('Nilai dari $\\sin(30^\\circ)$ adalah...', false);
        $response->assertSee('Buktikan bahwa $\\sin^2(x) + \\cos^2(x) = 1$!', false);
        $response->assertSee('1 Kolom (Kebawah)');
        $response->assertSee('2 Kolom (Buku)');
        $response->assertSee('Times New Roman', false);
        $response->assertSee('PETUNJUK PENGERJAAN & ATURAN CARA MENJAWAB', false);
        $response->assertSee('TATA CARA MENJAWAB SOAL', false);
        $response->assertSee('Pilihan Ganda (PG)', false);
    }

    public function test_guru_can_access_cetak_soal_with_two_column_layout_param(): void
    {
        $response = $this->actingAs($this->guru)
            ->get(route('guru.ujian.cetak-soal', [
                'ujian' => $this->ujian,
                'layout' => '2',
            ]));

        $response->assertStatus(200);
        $response->assertSee("layout: '2'", false);
        $response->assertSee('content-soal-wrapper print-two-columns', false);
    }

    public function test_guru_can_access_cetak_soal_with_show_kunci_param(): void
    {
        $response = $this->actingAs($this->guru)
            ->get(route('guru.ujian.cetak-soal', [
                'ujian' => $this->ujian,
                'show_kunci' => 1,
            ]));

        $response->assertStatus(200);
        $response->assertSee('NASKAH MASTER SOAL & KUNCI JAWABAN', false);
        $response->assertSee('[KUNCI JAWABAN]:', false);
        $response->assertSee('90');
        $response->assertSee('Gunakan identitas phytagoras');
    }

    public function test_guru_cannot_access_another_gurus_exam_print(): void
    {
        $response = $this->actingAs($this->guruLain)
            ->get(route('guru.ujian.cetak-soal', $this->ujian));

        $response->assertStatus(403);
    }

    public function test_admin_can_access_cetak_soal(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.ujian.cetak-soal', $this->ujian));

        $response->assertStatus(200);
        $response->assertSee('Penilaian Harian Matematika');
        $response->assertSee('1 Kolom (Kebawah)');
    }

    public function test_siswa_cannot_access_guru_cetak_soal_route(): void
    {
        $response = $this->actingAs($this->siswa)
            ->get(route('guru.ujian.cetak-soal', $this->ujian));

        $response->assertStatus(403);
    }

    public function test_siswa_can_access_cetak_soal_for_their_class_exam(): void
    {
        $response = $this->actingAs($this->siswa)
            ->get(route('siswa.ujian.cetak-soal', [
                'ujian' => $this->ujian,
                'show_kunci' => 1, // Mencoba memaksakan tampil kunci
            ]));

        $response->assertStatus(200);
        $response->assertSee('Penilaian Harian Matematika');
        $response->assertSee('Nilai dari $\\sin(30^\\circ)$ adalah...', false);
        $response->assertSee('1 Kolom (Kebawah)');
        $response->assertSee('2 Kolom (Buku)');

        // Keamanan: Siswa tidak boleh melihat banner master atau kunci jawaban
        $response->assertDontSee('NASKAH MASTER SOAL & KUNCI JAWABAN', false);
        $response->assertDontSee('[✓ KUNCI]', false);
        $response->assertDontSee('[KUNCI JAWABAN]:', false);
        $response->assertDontSee('id="btnToggleKunci"', false);
    }

    public function test_siswa_cannot_access_cetak_soal_for_another_class_exam(): void
    {
        $kelasLain = Kelas::create([
            'nama' => 'XI MIPA 2',
            'tingkat' => 11,
        ]);

        $ujianKelasLain = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Kelas Lain',
            'deskripsi' => 'Ujian khusus kelas lain',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subDay(),
            'waktu_selesai' => now()->addDay(),
            'kkm' => 75,
            'token' => 'XYZ789',
            'is_active' => true,
        ]);
        $ujianKelasLain->kelas()->attach($kelasLain->id);

        $response = $this->actingAs($this->siswa)
            ->get(route('siswa.ujian.cetak-soal', $ujianKelasLain));

        $response->assertStatus(403);
    }

    public function test_siswa_can_print_own_kartu_peserta(): void
    {
        $response = $this->actingAs($this->siswa)
            ->get(route('siswa.cetak.kartu-peserta.print'));

        $response->assertStatus(200);
        $response->assertSee($this->siswa->name);
        $response->assertSee('X MIPA 1');
    }

    public function test_non_siswa_cannot_access_siswa_cetak_kartu_peserta(): void
    {
        $response = $this->actingAs($this->guru)
            ->get(route('siswa.cetak.kartu-peserta.print'));

        $response->assertStatus(403);
    }

    public function test_guest_cannot_access_cetak_soal(): void
    {
        $response = $this->get(route('guru.ujian.cetak-soal', $this->ujian));

        $response->assertRedirect(route('login'));
    }
}
