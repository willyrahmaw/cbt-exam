<?php

namespace Tests\Feature;

use App\Livewire\Admin\JadwalPiket\Index as AdminJadwalPiketIndex;
use App\Livewire\Guru\Bk\Index as GuruBkIndex;
use App\Livewire\Guru\Piket\AbsenHarian as GuruPiketAbsenHarian;
use App\Models\AbsensiPiketDetail;
use App\Models\AbsensiPiketHarian;
use App\Models\CatatanBk;
use App\Models\JadwalPiket;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class BkPiketKesiswaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_jadwal_piket_and_bk_access_is_scoped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guruBiasa = User::factory()->create(['role' => 'guru', 'is_bk' => false]);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $kelas = Kelas::create(['nama' => 'VII-A', 'tingkat' => 7]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        // Admin menjadwalkan guru biasa sebagai piket hari Senin
        Livewire::actingAs($admin)
            ->test(AdminJadwalPiketIndex::class)
            ->call('toggleGuru', $guruBiasa->id)
            ->call('save');

        $this->assertDatabaseHas('jadwal_piket', [
            'hari' => 1,
            'guru_id' => $guruBiasa->id,
            'is_active' => true,
        ]);

        // Guru biasa ditolak akses BK, Guru BK diizinkan
        $this->actingAs($guruBiasa)->get(route('guru.bk'))->assertForbidden();
        $this->actingAs($guruBk)->get(route('guru.bk'))->assertOk();

        // Guru BK membuat 1 catatan tampil di kesiswaan & 1 catatan rahasia
        Livewire::actingAs($guruBk)
            ->test(GuruBkIndex::class)
            ->call('openCreate')
            ->set('formKelasId', (string) $kelas->id)
            ->set('formSiswaId', (string) $siswa->id)
            ->set('tanggal', '2026-12-20')
            ->set('jenis_layanan', 'individu')
            ->set('kategori', 'kedisiplinan')
            ->set('permasalahan', 'Terlambat 3 kali berturut-turut')
            ->set('tindak_lanjut', 'Pembinaan lisan')
            ->set('tampil_di_kesiswaan', true)
            ->call('save');

        Livewire::actingAs($guruBk)
            ->test(GuruBkIndex::class)
            ->call('openCreate')
            ->set('formKelasId', (string) $kelas->id)
            ->set('formSiswaId', (string) $siswa->id)
            ->set('tanggal', '2026-12-20')
            ->set('permasalahan', 'Catatan rahasia keluarga')
            ->set('tampil_di_kesiswaan', false)
            ->call('save');

        $this->assertSame(2, CatatanBk::count());
    }

    public function test_piket_attendance_flows_to_wali_kelas_and_kesiswaan_with_dot_print_symbol(): void
    {
        $guruPiket = User::factory()->create(['role' => 'guru']);
        $waliKelas = User::factory()->create(['role' => 'wali_kelas']);
        $kesiswaan = User::factory()->create(['role' => 'kesiswaan']);
        $admin = User::factory()->create(['role' => 'admin']);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);

        JadwalPiket::create(['hari' => 1, 'guru_id' => $guruPiket->id, 'urutan' => 1, 'is_active' => true]);

        $kelas = Kelas::create(['nama' => 'VIII-A', 'tingkat' => 8, 'wali_kelas_id' => $waliKelas->id]);
        $siswaHadir = User::factory()->create(['role' => 'siswa', 'name' => 'Andi Hadir', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $siswaSakit = User::factory()->create(['role' => 'siswa', 'name' => 'Budi Sakit', 'kelas_id' => $kelas->id, 'is_active' => true]);

        CatatanBk::create([
            'guru_bk_id' => $guruBk->id,
            'siswa_id' => $siswaSakit->id,
            'kelas_id' => $kelas->id,
            'tanggal' => '2026-12-18',
            'jenis_layanan' => 'individu',
            'kategori' => 'belajar',
            'permasalahan' => 'Catatan BK Publik',
            'status' => 'proses',
            'tampil_di_kesiswaan' => true,
        ]);

        CatatanBk::create([
            'guru_bk_id' => $guruBk->id,
            'siswa_id' => $siswaSakit->id,
            'kelas_id' => $kelas->id,
            'tanggal' => '2026-12-18',
            'jenis_layanan' => 'individu',
            'kategori' => 'pribadi',
            'permasalahan' => 'Catatan BK Rahasia',
            'status' => 'proses',
            'tampil_di_kesiswaan' => false,
        ]);

        // Guru piket mengisi absen harian
        Livewire::actingAs($guruPiket)
            ->test(GuruPiketAbsenHarian::class)
            ->set('tanggal', '2026-12-18')
            ->call('openKelas', $kelas->id)
            ->call('markAllHadir')
            ->set("statuses.{$siswaSakit->id}", 'S')
            ->set("keterangans.{$siswaSakit->id}", 'Demam')
            ->call('save', false);

        $this->assertSame('.', AbsensiPiketDetail::printSymbol('H'));
        $this->assertSame('S', AbsensiPiketDetail::printSymbol('S'));
        $this->assertSame('I', AbsensiPiketDetail::printSymbol('I'));
        $this->assertSame('A', AbsensiPiketDetail::printSymbol('A'));

        // Wali Kelas menerima rekap absen otomatis (untuk e-Rapor)
        $this->actingAs($waliKelas)
            ->get(route('wali-kelas.rekap-absen', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Andi Hadir')
            ->assertSee('Budi Sakit')
            ->assertSee('S');

        $exportResponse = $this->actingAs($waliKelas)
            ->get(route('wali-kelas.export-absen', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $spreadsheet = IOFactory::load($exportResponse->getFile()->getPathname());
        $sheetRows = $spreadsheet->getActiveSheet()->toArray();
        $this->assertSame('Andi Hadir', $sheetRows[1][2]);
        $this->assertSame('.', $sheetRows[1][4]);
        $this->assertSame('Budi Sakit', $sheetRows[2][2]);
        $this->assertSame('S', $sheetRows[2][4]);
        $this->assertEquals(1, $sheetRows[2][5]);

        // Kesiswaan dapat mengakses Leger Rapor, Rekap Kehadiran, dan hanya Catatan BK publik
        $this->actingAs($kesiswaan)
            ->get(route('kesiswaan.leger-rapor'))
            ->assertOk();

        $this->actingAs($kesiswaan)
            ->get(route('kesiswaan.rekap-absen', ['kelas_id' => $kelas->id, 'bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Andi Hadir');

        $this->actingAs($kesiswaan)
            ->get(route('kesiswaan.catatan-bk'))
            ->assertOk()
            ->assertSee('Catatan BK Publik')
            ->assertDontSee('Catatan BK Rahasia');

        // Admin juga dapat mengakses menu baru di portal Admin
        $this->actingAs($admin)->get(route('admin.jadwal-piket'))->assertOk();
        $this->actingAs($admin)->get(route('admin.akademik.rekap-absen', ['kelas_id' => $kelas->id, 'bulan' => '2026-12']))->assertOk();
        $this->actingAs($admin)->get(route('admin.akademik.catatan-bk'))->assertOk()->assertSee('Catatan BK Publik');

        // Guru BK menyatu di portal Guru (/guru/dashboard & /guru/bk)
        $this->actingAs($guruBk)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Bimbingan Konseling');
        $this->actingAs($guruBk)
            ->get(route('guru.bk'))
            ->assertOk()
            ->assertSee('Bimbingan Konseling (BK)');
    }

    public function test_semester_recap_bk_alpa_alert_parent_attendance_dashboards_and_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $waliKelas = User::factory()->create(['role' => 'guru', 'name' => 'Guru Multi Peran', 'is_bk' => true]);
        $petugas1 = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'IX-C', 'tingkat' => 9, 'wali_kelas_id' => $waliKelas->id]);
        Kelas::create(['nama' => 'IX-D', 'tingkat' => 9]);
        $siswa = User::factory()->create([
            'role' => 'siswa',
            'name' => 'Citra Alpa',
            'nomor_induk' => '99887766',
            'kelas_id' => $kelas->id,
            'is_active' => true,
        ]);

        JadwalPiket::create(['hari' => now()->dayOfWeekIso <= 5 ? now()->dayOfWeekIso : 1, 'guru_id' => $waliKelas->id, 'urutan' => 1, 'is_active' => true]);

        // Buat 3 hari Alpa di Semester Ganjil 2026 (Desember 2026)
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $tgl) {
            $header = AbsensiPiketHarian::create([
                'kelas_id' => $kelas->id,
                'tanggal' => $tgl,
                'petugas_id' => $petugas1->id,
            ]);
            AbsensiPiketDetail::create([
                'absensi_piket_harian_id' => $header->id,
                'siswa_id' => $siswa->id,
                'status' => 'A',
            ]);
        }

        // 1. Rekap Absen Semesteran (view & .xlsx) untuk Wali Kelas & Waka Akademik
        $this->actingAs($waliKelas)
            ->get(route('wali-kelas.rekap-absen', ['mode' => 'semester', 'semester' => 'ganjil', 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Semester Ganjil (Jul–Des 2026)')
            ->assertSee('Citra Alpa');

        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $this->actingAs($waka)
            ->get(route('waka.rekap-absen', ['mode' => 'semester', 'semester' => 'ganjil', 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Semester Ganjil (Jul–Des 2026)')
            ->assertSee('Citra Alpa');
        $this->actingAs($waka)
            ->get(route('waka.export-absen', ['mode' => 'semester', 'semester' => 'ganjil', 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $semExport = $this->actingAs($waliKelas)
            ->get(route('wali-kelas.export-absen', ['mode' => 'semester', 'semester' => 'ganjil', 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertNotEmpty($semExport->getFile()->getPathname());

        // 2. Alert Alpa >= 3 di Guru BK + tombol pre-fill form
        Livewire::actingAs($waliKelas)
            ->test(GuruBkIndex::class)
            ->assertSee('Citra Alpa')
            ->assertSee('3x Alpa')
            ->call('openCreateForStudent', $siswa->id, $kelas->id, 3)
            ->assertSet('formSiswaId', (string) $siswa->id)
            ->assertSet('kategori', 'kedisiplinan')
            ->assertSet('isModalOpen', true);

        // 3. Kehadiran anak di Portal Orang Tua
        $this->post(route('portal.orang-tua.login'), ['identifier' => '99887766', 'pin' => '99887766'])
            ->assertRedirect(route('portal.orang-tua'));
        $this->get(route('portal.orang-tua', ['tab' => 'kehadiran']))
            ->assertOk()
            ->assertSee('Rekap Kehadiran Anak')
            ->assertSee('Alpa (A)');

        // 4. Kartu Tugas Tambahan Saya di Dashboard Guru
        $this->actingAs($waliKelas)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Tugas Tambahan Saya')
            ->assertSee('IX-C')
            ->assertSee('Guru BK');

        // 5. Ringkasan Absen Piket di Dashboard Admin (IX-D belum diabsen hari ini)
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Status Absen Piket Hari Ini')
            ->assertSee('IX-D');

        // 6. Audit Trail tercatat saat petugas berbeda mengoreksi absen piket
        Livewire::actingAs($admin)
            ->test(GuruPiketAbsenHarian::class)
            ->set('tanggal', '2026-12-01')
            ->call('openKelas', $kelas->id)
            ->set("statuses.{$siswa->id}", 'I')
            ->call('save', false);

        $this->assertDatabaseHas('audit_logs', ['action' => 'piket.override']);
        $this->actingAs($admin)
            ->get(route('admin.audit-logs'))
            ->assertOk()
            ->assertSee('piket.override');
    }

    public function test_bk_can_create_save_and_print_a4_letters_while_regular_guru_is_forbidden(): void
    {
        $guruBiasa = User::factory()->create(['role' => 'guru', 'is_bk' => false]);
        $guruBk = User::factory()->create(['role' => 'guru', 'name' => 'Konselor BK', 'is_bk' => true]);
        $kelas = Kelas::create(['nama' => 'VII-B', 'tingkat' => 7]);
        $siswa = User::factory()->create(['role' => 'siswa', 'name' => 'Dina Siswa', 'nomor_induk' => '12345678', 'kelas_id' => $kelas->id]);

        $catatan = CatatanBk::create([
            'guru_bk_id' => $guruBk->id,
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tanggal' => '2026-12-21',
            'jenis_layanan' => 'individu',
            'kategori' => 'kedisiplinan',
            'permasalahan' => 'Sering terlambat dan 3x alpa',
            'tindak_lanjut' => 'Panggilan orang tua',
            'status' => 'pantau',
        ]);

        // Guru biasa ditolak
        $this->actingAs($guruBiasa)->get(route('guru.bk.surat', $catatan->id))->assertForbidden();

        // Guru BK dapat membuka halaman surat A4 (hanya TTD Guru BK, tanpa Kepala Sekolah)
        $this->actingAs($guruBk)
            ->get(route('guru.bk.surat', $catatan->id))
            ->assertOk()
            ->assertSee('210mm 297mm', false)
            ->assertSee('Dina Siswa')
            ->assertSee('VII-B')
            ->assertSee('Guru Bimbingan dan Konseling (BK)')
            ->assertDontSee('Mengetahui,');

        // Simpan surat ke arsip surat_bk & audit log
        $this->actingAs($guruBk)
            ->post(route('guru.bk.surat.store', $catatan->id), [
                'jenis_surat' => 'panggilan_ortu',
                'nomor_surat' => '421.3/009/BK/2026',
                'tempat_surat' => 'Wonosari',
                'tanggal_surat' => '2026-12-21',
                'hari_tanggal_temu' => 'Rabu, 23 Desember 2026',
                'waktu_temu' => '09.00 WIB',
                'tempat_temu' => 'Ruang BK',
                'menghadap' => 'Konselor BK',
                'isi_alasan' => 'Koordinasi pembinaan kedisiplinan siswa',
                'action' => 'save_and_print',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('surat_bk', [
            'catatan_bk_id' => $catatan->id,
            'siswa_id' => $siswa->id,
            'nomor_surat' => '421.3/009/BK/2026',
            'jenis_surat' => 'panggilan_ortu',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bk.surat_saved']);

        // Buka ulang menampilkan arsip tersimpan
        $this->actingAs($guruBk)
            ->get(route('guru.bk.surat', $catatan->id))
            ->assertOk()
            ->assertSee('421.3/009/BK/2026')
            ->assertSee('Rabu, 23 Desember 2026');
    }
}
