<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Smp2WonosariMasterSeeder extends Seeder
{
    /**
     * Seed pengaturan sekolah SMP Negeri 2 Wonosari, logo, tampilan login,
     * akun Admin, 21 Kelas, dan 15 Mata Pelajaran.
     */
    public function run(): void
    {
        $data = self::loadSnapshot();

        // Salin logo sekolah & logo instansi/dinas dari public/images ke storage/app/public agar Storage::url() langsung aktif
        $logoRelPath = 'settings/logo-smp2wonosari.png';
        $logoSource = public_path('images/logo-smp2wonosari.png');
        if (is_file($logoSource)) {
            Storage::disk('public')->put($logoRelPath, (string) file_get_contents($logoSource));
        }

        $dinasLogoRelPath = 'settings/logo-gunungkidul.png';
        $dinasLogoSource = public_path('images/logo-gunungkidul.png');
        if (is_file($dinasLogoSource)) {
            Storage::disk('public')->put($dinasLogoRelPath, (string) file_get_contents($dinasLogoSource));
        }

        $school = $data['school'] ?? [];
        $settings = [
            // 01. Identitas Instansi
            ['school_header_pemerintah', 'PEMERINTAH KABUPATEN GUNUNGKIDUL', 'school', 'string'],
            ['school_header_dinas', 'DINAS PENDIDIKAN', 'school', 'string'],

            // 02. Identitas Sekolah
            ['school_name', $school['name'] ?? 'SMP Negeri 2 Wonosari', 'school', 'string'],
            ['school_npsn', '', 'school', 'string'],
            ['school_kabupaten', 'Gunungkidul', 'school', 'string'],
            ['school_tempat_ttd', 'Wonosari', 'school', 'string'],
            ['school_propinsi', 'Daerah Istimewa Yogyakarta', 'school', 'string'],
            ['school_aksara_jawa', 'ꦌꦱ꧀ꦩ꧀ꦥꦺ꧈ꦤꦼꦒꦼꦫꦶ꧈꧒꧈ꦮꦺꦴꦤꦺꦴꦱꦫꦶ', 'school', 'string'],
            ['academic_year', $school['academic_year'] ?? '2026/2027', 'school', 'string'],
            ['semester', $school['semester'] ?? 'Ganjil', 'school', 'string'],
            ['headmaster_name', $school['headmaster_name'] ?? 'Suhartati,M.Pd.', 'school', 'string'],
            ['headmaster_nip', '197010091997022002', 'school', 'string'],

            // 03. Informasi Kontak Sekolah
            ['school_phone', '0274391037', 'school', 'string'],
            ['school_fax', '0274391037', 'school', 'string'],
            ['school_email', 'smp2wonosari@yahoo.co.id', 'school', 'string'],
            ['school_website', 'www.smp2wonosari.sch.id', 'school', 'string'],
            ['school_social', '', 'school', 'string'],

            // 04. Pengaturan Footer Website
            ['footer_text', 'Tim IT SMPN 2 Wonosari', 'school', 'string'],
            ['footer_badge', '', 'school', 'string'],

            // 05. Informasi Tambahan & Logo Sekolah / Instansi
            ['school_address', 'Jalan Veteran 8 Wonosari, Gunungkidul 55813', 'school', 'text'],
            ['school_logo', $logoRelPath, 'school', 'string'],
            ['dinas_logo', $dinasLogoRelPath, 'school', 'string'],

            // Tampilan Login (Judul, Visi, Logo Double, Background Teks Looping)
            ['login_app_title', 'Ekosistem CBT Espero', 'login', 'string'],
            ['login_school_name', 'SMP Negeri 2 Wonosari', 'login', 'string'],
            ['login_school_address', 'Jalan Veteran 8 Wonosari, Gunungkidul 55813', 'login', 'text'],
            ['login_school_vision', 'Terwujudnya Generasi Yang Beriman Dan Bertaqwa, Unggul Dalam Prestasi, Terampil, Mandiri, Sehat, Serta Berbudaya Adi Luhung', 'login', 'text'],
            ['login_logo_path', $logoRelPath, 'login', 'string'],
            ['login_cover_mode', 'logo', 'login', 'string'],
            ['login_bg_mode', 'text', 'login', 'string'],
            ['login_bg_text', 'Ekosistem CBT Espero', 'login', 'string'],
            ['login_bg_opacity', 25, 'login', 'integer'],
            ['login_bg_text_size', 18, 'login', 'integer'],
            ['login_bg_text_rotate', -20, 'login', 'integer'],
            ['login_bg_text_color', '#64748b', 'login', 'string'],
            ['login_bg_color', '#f3f4f6', 'login', 'string'],
            ['login_show_school_header', '1', 'login', 'string'],
            ['login_show_demo_accounts', '0', 'login', 'string'],

            // Pengaturan Umum & Ujian
            ['timezone', 'Asia/Jakarta', 'general', 'string'],
            ['enable_anti_cheat', true, 'exam', 'boolean'],
            ['max_violation_count', 3, 'exam', 'integer'],
        ];

        foreach ($settings as [$key, $value, $group, $type]) {
            CbtSetting::set($key, $value, $group, $type);
        }

        User::firstOrCreate(
            ['email' => (string) env('CBT_ADMIN_EMAIL', 'admin@smp2wonosari.sch.id')],
            [
                'name' => (string) env('CBT_ADMIN_NAME', 'Administrator Espero CBT'),
                'password' => Hash::make((string) env('CBT_ADMIN_PASSWORD', 'esperojayaroot')),
                'role' => 'admin',
                'nomor_induk' => 'ADM001',
                'is_active' => true,
            ]
        );

        foreach ($data['kelas'] ?? [] as $row) {
            Kelas::updateOrCreate(
                ['nama' => $row['nama']],
                ['tingkat' => (string) $row['tingkat']]
            );
        }

        foreach ($data['mata_pelajaran'] ?? [] as $row) {
            MataPelajaran::updateOrCreate(
                ['kode' => $row['kode']],
                [
                    'nama' => $row['nama'],
                    'agama' => $row['agama'] ?? null,
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function loadSnapshot(): array
    {
        $jsonPath = database_path('seeders/data/smp2wonosari_seed.json');

        if (! is_file($jsonPath)) {
            throw new RuntimeException("File snapshot seeder tidak ditemukan: {$jsonPath}");
        }

        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($data)) {
            throw new RuntimeException('Format JSON snapshot SMP Negeri 2 Wonosari tidak valid.');
        }

        return $data;
    }
}
