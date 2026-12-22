<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users\Index as AdminUsersIndex;
use App\Livewire\Guru\Dashboard as GuruDashboard;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SekretarisAkademikTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_sekretaris_akademik_flag(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru', 'is_sekretaris_akademik' => false]);

        Livewire::actingAs($admin)
            ->test(AdminUsersIndex::class)
            ->call('edit', $guru->id)
            ->set('is_sekretaris_akademik', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($guru->fresh()->isSekretarisAkademik());
    }

    public function test_sekretaris_can_print_all_exam_docs_and_edit_nilai_ijazah_while_regular_guru_is_forbidden(): void
    {
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'MAT', 'nama' => 'Matematika']);
        $otherGuru = User::factory()->create(['role' => 'guru', 'is_sekretaris_akademik' => false]);
        $sekretaris = User::factory()->create(['role' => 'guru', 'is_sekretaris_akademik' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Rina Siswa']);

        $ujian = Ujian::create([
            'judul' => 'ASAS Matematika Kelas IX',
            'mata_pelajaran_id' => $mapel->id,
            'guru_id' => $otherGuru->id,
            'kategori_evaluasi' => 'asas',
            'token' => 'ASAS01',
            'durasi_menit' => 90,
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHours(2),
            'is_active' => true,
        ]);

        // Guru biasa ditolak di portal Sekretaris & dokumen ujian milik guru lain
        $this->actingAs($otherGuru)
            ->get(route('sekretaris.index'))
            ->assertForbidden();

        $this->actingAs($otherGuru)
            ->get(route('sekretaris.nilai-ijazah'))
            ->assertForbidden();

        // Sekretaris melihat kartu di dashboard guru
        Livewire::actingAs($sekretaris)
            ->test(GuruDashboard::class)
            ->assertSee('Sekretaris Akademik');

        // Sekretaris bisa melihat & mencetak semua administrasi ujian guru lain
        $this->actingAs($sekretaris)
            ->get(route('sekretaris.index'))
            ->assertOk()
            ->assertSee('ASAS Matematika Kelas IX');

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.ujian.cetak-daftar-hadir', $ujian->id))
            ->assertOk();

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.ujian.cetak-berita-acara', $ujian->id))
            ->assertOk();

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.ujian.cetak-soal', $ujian->id))
            ->assertOk();

        // Sekretaris bisa mengakses rekap & mengedit Nilai Ijazah
        $this->actingAs($sekretaris)
            ->get(route('sekretaris.rekap-semester', ['kelas_id' => $kelas->id]))
            ->assertOk();

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.nilai-ijazah', ['kelas_id' => $kelas->id, 'mata_pelajaran_id' => $mapel->id]))
            ->assertOk();

        $this->actingAs($sekretaris)
            ->post(route('sekretaris.nilai-ijazah.save'), [
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => $mapel->id,
                'tahun_pelajaran' => '2026/2027',
                'entries' => [
                    $siswa->id => [
                        'sem1' => 85,
                        'sem2' => 86,
                        'sem3' => 87,
                        'sem4' => 88,
                        'sem5' => 89,
                        'ut' => 90,
                        'up' => 88,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertTrue(AuditLog::where('action', 'ijazah.update')->exists());

        // Sekretaris tetap tidak boleh mengakses area sensitif Admin
        $this->actingAs($sekretaris)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($sekretaris)
            ->get(route('admin.backup'))
            ->assertForbidden();
    }
}
