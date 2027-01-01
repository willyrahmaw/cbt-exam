<?php

namespace Tests\Feature;

use App\Models\CbtSetting;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Database\Seeders\Smp2WonosariSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Smp2WonosariSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_imports_exact_client_counts_mappings_and_excludes_retired_teachers(): void
    {
        $this->seed(Smp2WonosariSeeder::class);

        $this->assertSame(21, Kelas::count());
        $this->assertSame(15, MataPelajaran::count());
        $this->assertSame(665, User::where('role', 'siswa')->count());
        $this->assertSame(38, User::where('role', 'guru')->count());
        $this->assertSame(1, User::where('role', 'kepala_sekolah')->count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(253, GuruMapel::count());

        // Wali kelas VIIA sengaja dikosongkan
        $this->assertNull(Kelas::where('nama', 'VIIA')->firstOrFail()->wali_kelas_id);
        $this->assertSame(20, Kelas::whereNotNull('wali_kelas_id')->count());

        // Pastikan guru pensiun (berwarna merah) tidak ikut masuk
        $this->assertDatabaseMissing('users', ['name' => 'Dra. Nuryanti']);
        $this->assertDatabaseMissing('users', ['name' => 'Sumaryanta, S.Pd']);

        // Pastikan mapping NIPD -> nis, NISN -> nomor_induk, agama normalisasi, dan password sesuai kolom Pass
        $siswa = User::where('email', 'espero10821@smp2wonosari.sch.id')->firstOrFail();
        $this->assertSame('141602279', $siswa->nomor_induk);
        $this->assertSame('10821', $siswa->nis);
        $this->assertSame('Islam', $siswa->agama);
        $this->assertTrue(Hash::check('esp10821*', $siswa->password));
        $this->assertSame('esp10821*', $siswa->getPrintablePassword());

        $katolik = User::where('email', 'espero10825@smp2wonosari.sch.id')->firstOrFail();
        $this->assertSame('Katolik', $katolik->agama);

        // Pastikan guru dengan 2 mapel (Iswanto & Anansah Agustina) tercatat keduanya
        $iswanto = User::where('email', 'iswanto@smp2wonosari.sch.id')->firstOrFail();
        $this->assertSame(11, GuruMapel::where('guru_id', $iswanto->id)->count());
        $this->assertTrue(Hash::check('esperojayaroot', $iswanto->password));

        $anansah = User::where('email', 'anansah@smp2wonosari.sch.id')->firstOrFail();
        $this->assertSame(6, GuruMapel::where('guru_id', $anansah->id)->count());

        // Pastikan akun Admin default sesuai arahan klien
        $admin = User::where('email', 'admin@smp2wonosari.sch.id')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('esperojayaroot', $admin->password));

        // Pastikan pengaturan instansi, sekolah, login, logo, dan background teks looping terisi
        $this->assertSame('PEMERINTAH KABUPATEN GUNUNGKIDUL', CbtSetting::get('school_header_pemerintah'));
        $this->assertSame('DINAS PENDIDIKAN', CbtSetting::get('school_header_dinas'));
        $this->assertSame('SMP Negeri 2 Wonosari', CbtSetting::get('school_name'));
        $this->assertSame('Jalan Veteran 8 Wonosari, Gunungkidul 55813', CbtSetting::get('school_address'));
        $this->assertSame('0274391037', CbtSetting::get('school_phone'));
        $this->assertSame('smp2wonosari@yahoo.co.id', CbtSetting::get('school_email'));
        $this->assertSame('www.smp2wonosari.sch.id', CbtSetting::get('school_website'));
        $this->assertSame('Ekosistem CBT Espero', CbtSetting::get('login_app_title'));
        $this->assertSame('text', CbtSetting::get('login_bg_mode'));
        $this->assertSame('logo', CbtSetting::get('login_cover_mode'));
        $this->assertSame('settings/logo-smp2wonosari.png', CbtSetting::get('school_logo'));
        $this->assertSame('settings/logo-smp2wonosari.png', CbtSetting::get('login_logo_path'));
        $this->assertSame('settings/logo-gunungkidul.png', CbtSetting::get('dinas_logo'));
        $this->assertSame('Tim IT SMPN 2 Wonosari', CbtSetting::get('footer_text'));
    }
}
