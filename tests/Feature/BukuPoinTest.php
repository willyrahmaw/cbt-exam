<?php

namespace Tests\Feature;

use App\Livewire\Guru\Bk\Index as GuruBkIndex;
use App\Livewire\Guru\BukuPoin\Index as GuruBukuPoinIndex;
use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BukuPoinTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_can_record_restitution_and_cannot_edit_other_guru_entries(): void
    {
        $kelas = Kelas::create(['nama' => 'VIII-A', 'tingkat' => '8']);
        $guruA = User::factory()->create(['role' => 'guru']);
        $guruB = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Budi Santoso']);

        Livewire::actingAs($guruA)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('tanggal', now()->toDateString())
            ->set('deskripsi_kejadian', 'Terlambat masuk kelas 15 menit setelah jam istirahat.')
            ->set('alasan_validasi', 'Mengobrol dengan teman di kantin.')
            ->set('keyakinan_kelas', 'Menghargai waktu & tanggung jawab.')
            ->set('solusi_komitmen', 'Akan langsung kembali ke kelas saat bel berbunyi.')
            ->set('langkah_pencegahan', 'Memperhatikan bel masuk istirahat.')
            ->set('status_restitusi', 'selesai')
            ->call('save')
            ->assertHasNoErrors();

        $record = CatatanPoinSiswa::firstOrFail();
        $this->assertSame($guruA->id, $record->pencatat_id);
        $this->assertSame('selesai', $record->status_restitusi);
        $this->assertSame('Menghargai waktu & tanggung jawab.', $record->keyakinan_kelas);
        $this->assertTrue(AuditLog::where('action', 'restitusi.saved')->exists());

        // Guru B tidak boleh mengedit atau menghapus catatan Guru A
        Livewire::actingAs($guruB)
            ->test(GuruBukuPoinIndex::class)
            ->call('openEdit', $record->id)
            ->assertForbidden();

        Livewire::actingAs($guruB)
            ->test(GuruBukuPoinIndex::class)
            ->call('delete', $record->id)
            ->assertForbidden();
    }

    public function test_bk_sees_perlu_tindak_lanjut_restitusi_alert(): void
    {
        $kelas = Kelas::create(['nama' => 'IX-B', 'tingkat' => '9']);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siti Aminah']);

        CatatanPoinSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $guruBk->id,
            'jenis' => 'pelanggaran',
            'judul' => 'Meninggalkan kelas tanpa izin',
            'poin' => 0,
            'tanggal' => now()->toDateString(),
            'status' => 'aktif',
            'status_restitusi' => 'perlu_tindak_lanjut',
        ]);

        Livewire::actingAs($guruBk)
            ->test(GuruBkIndex::class)
            ->assertSee('Catatan Restitusi: Perlu Tindak Lanjut')
            ->assertSee('Siti Aminah')
            ->assertSee('Meninggalkan kelas tanpa izin');
    }

    public function test_admin_and_wali_kelas_can_view_recap_print_a4_and_export_excel(): void
    {
        $kelasA = Kelas::create(['nama' => 'VII-A', 'tingkat' => '7']);
        $kelasB = Kelas::create(['nama' => 'VII-B', 'tingkat' => '7']);
        $admin = User::factory()->create(['role' => 'admin']);
        $waliA = User::factory()->create(['role' => 'guru']);
        $kelasA->update(['wali_kelas_id' => $waliA->id]);

        $siswaA = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelasA->id, 'name' => 'Andi Kelas A']);
        $siswaB = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelasB->id, 'name' => 'Rina Kelas B']);

        $catatanA = CatatanPoinSiswa::create([
            'siswa_id' => $siswaA->id,
            'kelas_id' => $kelasA->id,
            'pencatat_id' => $admin->id,
            'jenis' => 'pelanggaran',
            'judul' => 'Terlambat masuk kelas',
            'poin' => 0,
            'keyakinan_kelas' => 'Menghargai waktu',
            'solusi_komitmen' => 'Datang tepat waktu',
            'status_restitusi' => 'selesai',
            'tanggal' => now()->toDateString(),
        ]);
        CatatanPoinSiswa::create([
            'siswa_id' => $siswaB->id,
            'kelas_id' => $kelasB->id,
            'pencatat_id' => $admin->id,
            'jenis' => 'pelanggaran',
            'judul' => 'Tidak membawa buku',
            'poin' => 0,
            'status_restitusi' => 'dalam_pemantauan',
            'tanggal' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.buku-poin'))
            ->assertOk()
            ->assertSee('Andi Kelas A')
            ->assertSee('Rina Kelas B')
            ->assertDontSee('Skor Bersih');

        $this->actingAs($admin)
            ->get(route('buku-poin.restitusi', $catatanA->id))
            ->assertOk()
            ->assertSee('LEMBAR DIALOG')
            ->assertSee('Andi Kelas A')
            ->assertSee('Menghargai waktu')
            ->assertDontSee('poin)');

        $this->actingAs($admin)
            ->get(route('admin.buku-poin.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($waliA)
            ->get(route('wali-kelas.buku-poin'))
            ->assertOk()
            ->assertSee('Andi Kelas A')
            ->assertDontSee('Rina Kelas B');

        $this->actingAs($waliA)
            ->get(route('buku-poin.cetak-individu', $siswaA->id))
            ->assertOk()
            ->assertSee('Rekap Per Individu')
            ->assertSee('Andi Kelas A')
            ->assertSee('Menghargai waktu');

        $this->actingAs($waliA)
            ->get(route('buku-poin.cetak-kelas', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('330mm 215mm')
            ->assertSee('Andi Kelas A')
            ->assertDontSee('Rina Kelas B');
    }

    public function test_guru_can_record_parent_collaboration(): void
    {
        $kelas = Kelas::create(['nama' => 'VIII-B', 'tingkat' => '8']);
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Raka Pratama']);

        Livewire::actingAs($guru)
            ->test(GuruBukuPoinIndex::class)
            ->call('openKolaborasi', $siswa->id, $siswa->name)
            ->set('kolabBentuk', 'wa')
            ->set('kolabDiskusi', 'Koordinasi kedisiplinan jam masuk setelah istirahat.')
            ->set('kolabKesepakatan', 'Orang tua mengingatkan disiplin waktu di rumah.')
            ->call('saveKolaborasi')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('kolaborasi_ortu', [
            'siswa_id' => $siswa->id,
            'bentuk_komunikasi' => 'wa',
        ]);
    }

    public function test_rbac_enforces_severity_levels_and_ks_evaluation_only(): void
    {
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $ks = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Drs. Kepala Sekolah']);
        $kesiswaan = User::factory()->create(['role' => 'kesiswaan']);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $waliKelas = User::factory()->create(['role' => 'guru']);
        $kelas->update(['wali_kelas_id' => $waliKelas->id]);
        $guruMapel = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Dewi Lestari']);

        // Guru Mapel hanya boleh kasus ringan (sedang / berat ditolak 403)
        Livewire::actingAs($guruMapel)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('kategori_masalah', 'Sikap & Etika')
            ->set('tingkat_kasus', 'sedang')
            ->set('deskripsi_kejadian', 'Berkata tidak sopan')
            ->call('save')
            ->assertForbidden();

        // Wali Kelas boleh ringan & sedang, tetapi berat ditolak 403
        Livewire::actingAs($waliKelas)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('kategori_masalah', 'Kedisiplinan')
            ->set('tingkat_kasus', 'sedang')
            ->set('deskripsi_kejadian', 'Membolos jam pelajaran')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($waliKelas)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('kategori_masalah', 'Keamanan & Ketertiban')
            ->set('tingkat_kasus', 'berat')
            ->set('deskripsi_kejadian', 'Perkelahian di sekolah')
            ->call('save')
            ->assertForbidden();

        // Guru BK boleh mengisi kasus berat
        Livewire::actingAs($guruBk)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('kategori_masalah', 'Keamanan & Ketertiban')
            ->set('tingkat_kasus', 'berat')
            ->set('deskripsi_kejadian', 'Perundungan di halaman sekolah')
            ->call('save')
            ->assertHasNoErrors();

        $beratRecord = CatatanPoinSiswa::where('tingkat_kasus', 'berat')->firstOrFail();

        // KS hanya melihat & memberi evaluasi (tidak bisa hapus)
        $this->actingAs($ks)
            ->get(route('portal.kepala-sekolah.restitusi'))
            ->assertOk()
            ->assertSee('Dewi Lestari')
            ->assertSee('Beri Evaluasi');

        $this->actingAs($ks)
            ->post(route('buku-poin.evaluasi', $beratRecord->id), [
                'evaluasi_pimpinan' => 'Segera jadwalkan pertemuan bersama orang tua dan wali kelas.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('catatan_poin_siswa', [
            'id' => $beratRecord->id,
            'evaluasi_by' => $ks->id,
        ]);

        // Guru BK tidak boleh mengisi evaluasi pimpinan
        $this->actingAs($guruBk)
            ->post(route('buku-poin.evaluasi', $beratRecord->id), [
                'evaluasi_pimpinan' => 'Coba evaluasi ilegal',
            ])
            ->assertForbidden();

        // Waka Kesiswaan boleh melihat & memberi evaluasi
        $this->actingAs($kesiswaan)
            ->get(route('kesiswaan.buku-poin'))
            ->assertOk()
            ->assertSee('Dewi Lestari');

        // Kasus berat otomatis muncul di peringatan BK
        Livewire::actingAs($guruBk)
            ->test(GuruBkIndex::class)
            ->assertSee('Perundungan di halaman sekolah');
    }

    public function test_guru_mapel_can_record_reward_without_triggering_bk_alert(): void
    {
        $kelas = Kelas::create(['nama' => 'VII-C', 'tingkat' => '7']);
        $guruMapel = User::factory()->create(['role' => 'guru']);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Citra Kirana']);

        Livewire::actingAs($guruMapel)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate', 'reward')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('kategori_masalah', 'Sikap & Karakter')
            ->set('deskripsi_kejadian', 'Mengembalikan barang temuan dengan jujur')
            ->set('bentuk_apresiasi', 'Sertifikat / Piagam penghargaan')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('catatan_poin_siswa', [
            'siswa_id' => $siswa->id,
            'jenis' => 'reward',
            'status_restitusi' => 'selesai',
            'solusi_komitmen' => 'Sertifikat / Piagam penghargaan',
        ]);

        // Reward tidak boleh muncul sebagai peringatan di BK
        Livewire::actingAs($guruBk)
            ->test(GuruBkIndex::class)
            ->assertDontSee('Mengembalikan barang temuan dengan jujur');
    }
}
