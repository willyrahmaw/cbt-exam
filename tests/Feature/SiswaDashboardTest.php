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

class SiswaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_dashboard_renders_fresh_content_and_statistics(): void
    {
        $kelas = Kelas::create(['nama' => 'XII MIPA 1']);

        $siswa = User::create([
            'name' => 'Bintang Siswa',
            'email' => 'bintang@siswa.com',
            'nomor_induk' => 'NISN998811',
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('password'),
        ]);

        $guru = User::create([
            'name' => 'Guru Pengampu',
            'email' => 'guru@test.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['nama' => 'Fisika Terapan', 'kode' => 'FIS-01']);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ulangan Harian Fisika Dinamika',
            'deskripsi' => 'Ujian bab dinamika partikel',
            'durasi_menit' => 60,
            'kkm' => 75,
            'token' => 'FSK123',
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $response = $this->actingAs($siswa)->get(route('siswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Halo, Bintang Siswa!');
        $response->assertSee('XII MIPA 1');
        $response->assertSee('NISN998811');
        $response->assertSee('Ulangan Harian Fisika Dinamika');
        $response->assertSee('Ujian Tersedia');
        $response->assertSee('Jadwal Mendatang');
        $response->assertSee('Telah Diselesaikan');
        $response->assertSee('Rata-Rata Nilai');
        $response->assertSee('Identitas Peserta');
        $response->assertSee('Protokol Keamanan CBT');
    }

    public function test_siswa_dashboard_displays_ongoing_active_attempt_banner(): void
    {
        $kelas = Kelas::create(['nama' => 'XI MIPA 2']);

        $siswa = User::create([
            'name' => 'Citra Siswi',
            'email' => 'citra@siswa.com',
            'nomor_induk' => 'NISN554433',
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('password'),
        ]);

        $guru = User::create([
            'name' => 'Guru Matematika',
            'email' => 'gurumtk@test.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['nama' => 'Matematika Peminatan', 'kode' => 'MTK-P']);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'PTS Kalkulus Diferensial',
            'deskripsi' => 'Ujian kalkulus diferensial',
            'durasi_menit' => 90,
            'kkm' => 75,
            'token' => 'MTK999',
            'waktu_mulai' => Carbon::now()->subMinutes(20),
            'waktu_selesai' => Carbon::now()->addHours(1),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'MTK999',
            'status' => 'berlangsung',
            'started_at' => Carbon::now()->subMinutes(15),
        ]);

        $response = $this->actingAs($siswa)->get(route('siswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Sesi Berlangsung');
        $response->assertSee('PTS Kalkulus Diferensial');
        $response->assertSee('Lanjutkan Pengerjaan Ujian');
        $response->assertSee(route('siswa.ujian.kerjakan', $attempt->id));
    }
}
