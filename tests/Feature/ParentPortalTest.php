<?php

namespace Tests\Feature;

use App\Models\CatatanPoinSiswa;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\KolaborasiOrtu;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_login_and_see_rapor_restitusi_apresiasi_without_hidden_notes(): void
    {
        $kelas = Kelas::create(['nama' => 'VIII-B', 'tingkat' => '8']);
        $guru = User::factory()->create(['role' => 'guru']);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA Terpadu']);
        $siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'nis' => '24001',
            'nomor_induk' => '0099887766',
            'nomor_peserta' => 'CBT26-0099',
            'parent_access_code' => '123456',
        ]);

        $gradebook = Gradebook::create([
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);
        GradebookEntry::create([
            'gradebook_id' => $gradebook->id,
            'siswa_id' => $siswa->id,
            'na_sas' => 84,
            'nilai_rapor' => 88,
        ]);

        CatatanPoinSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $guru->id,
            'jenis' => 'reward',
            'judul' => 'Membantu merapikan laboratorium',
            'poin' => 0,
            'tanggal' => now()->toDateString(),
            'solusi_komitmen' => 'Pujian di depan kelas',
            'status_restitusi' => 'selesai',
            'tampil_di_ortu' => true,
        ]);
        CatatanPoinSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $guru->id,
            'jenis' => 'pelanggaran',
            'judul' => 'Catatan internal rahasia guru',
            'poin' => 0,
            'tanggal' => now()->toDateString(),
            'status_restitusi' => 'dalam_pemantauan',
            'tampil_di_ortu' => false,
        ]);
        KolaborasiOrtu::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $guru->id,
            'tanggal' => now()->toDateString(),
            'bentuk_komunikasi' => 'wa',
            'poin_diskusi' => 'Pendampingan belajar di rumah',
            'kesepakatan' => 'Jadwal belajar malam 19.00',
        ]);

        // PIN salah ditolak
        $this->post(route('portal.orang-tua.login'), [
            'identifier' => '24001',
            'pin' => 'salah',
        ])->assertRedirect();
        $this->assertNull(session('parent_portal_student_id'));

        // Login pakai NIS + PIN berhasil
        $this->post(route('portal.orang-tua.login'), [
            'identifier' => '24001',
            'pin' => '123456',
        ])->assertRedirect(route('portal.orang-tua'));

        $this->get(route('portal.orang-tua'))
            ->assertOk()
            ->assertSee($siswa->name)
            ->assertSee('Persentase Kehadiran')
            ->assertSee('Nilai Ujian CBT')
            ->assertSee('Nilai Rapor')
            ->assertSee('Restitusi &amp; Apresiasi', false)
            ->assertDontSee('Membantu merapikan laboratorium')
            ->assertDontSee('Catatan internal rahasia guru');

        $this->get(route('portal.orang-tua', ['tab' => 'rapor']))
            ->assertOk()
            ->assertSee('IPA Terpadu')
            ->assertSee('88.0');

        $this->get(route('portal.orang-tua', ['tab' => 'restitusi']))
            ->assertOk()
            ->assertSee('Membantu merapikan laboratorium')
            ->assertSee('Pendampingan belajar di rumah')
            ->assertDontSee('Catatan internal rahasia guru');

        // Logout membersihkan sesi dan mengirim header anti-cache
        $this->post(route('portal.orang-tua.logout'))
            ->assertRedirect(route('portal.orang-tua'))
            ->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
        $this->assertNull(session('parent_portal_student_id'));

        // GET logout fallback aman (tidak 405)
        $this->get('/portal/orang-tua/logout')
            ->assertRedirect(route('portal.orang-tua'));
    }
}
