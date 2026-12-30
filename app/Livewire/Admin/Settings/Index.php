<?php

namespace App\Livewire\Admin\Settings;

use App\Models\CbtSetting;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\NomorSuratService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithFileUploads;

    // Pengaturan Identitas Sekolah
    public string $school_header_pemerintah = '';

    public string $school_header_dinas = 'DINAS PENDIDIKAN';

    public string $school_name = 'SMA / SMK CBT Unggulan';

    public string $school_npsn = '';

    public string $school_kabupaten = '';

    public string $school_tempat_ttd = '';

    public string $school_propinsi = '';

    public string $school_aksara_jawa = '';

    public string $school_address = 'Jl. Pendidikan No. 123, Kota Pelajar';

    public string $school_phone = '';

    public string $school_fax = '';

    public string $school_email = '';

    public string $school_website = '';

    public string $school_social = '';

    public string $footer_text = '';

    public string $footer_badge = '';

    public string $academic_year = '2026/2027';

    public string $semester = 'Ganjil';

    public string $headmaster_name = 'Dr. H. Ahmad Dahlan, M.Pd.';

    public string $headmaster_nip = '';

    /** @var TemporaryUploadedFile|null */
    public $school_logo = null;

    public ?string $current_school_logo = null;

    /** @var TemporaryUploadedFile|null */
    public $dinas_logo = null;

    public ?string $current_dinas_logo = null;

    // Zona Waktu Indonesia (WIB, WITA, WIT)
    public string $timezone = 'Asia/Jakarta';

    // Password Default Pengguna (Reset 1-Klik)
    public string $default_password = 'password123';

    public bool $force_change_default_password = false;

    // Pengaturan Pelaksanaan Ujian (Exam Rules)
    public bool $enable_anti_cheat = true;

    public bool $auto_fullscreen = true;

    public bool $block_shortcuts = true;

    public int $max_violation_count = 3;

    public int $token_lifetime_minutes = 120;

    public bool $allow_late_submit = false;

    public bool $show_score_after_exam = true;

    public bool $show_student_character_score = true;

    public bool $show_parent_cognitive_score = true;

    public bool $show_parent_character_score = true;

    public bool $show_parent_rank = false;

    public bool $enable_device_binding = true;

    // Pengaturan Nomor Surat Otomatis / Manual (SKL & Surat BK)
    public bool $skl_nomor_auto_enabled = false;

    public string $skl_nomor_template = '421.3/{SEQ3}/SKL/{BULAN_ROMAWI}/{TAHUN}';

    public int $skl_nomor_next_seq = 1;

    public bool $bk_nomor_auto_enabled = false;

    public string $bk_nomor_template = '421.3/{SEQ3}/BK/{BULAN_ROMAWI}/{TAHUN}';

    public int $bk_nomor_next_seq = 1;

    public bool $pemilos_bast_nomor_auto_enabled = false;

    public string $pemilos_bast_nomor_template = '{SEQ3}/BAST-PEMILOS/{BULAN_ROMAWI}/{TAHUN}';

    public int $pemilos_bast_nomor_next_seq = 1;

    public bool $pemilos_sk_nomor_auto_enabled = false;

    public string $pemilos_sk_nomor_template = '421.3/{SEQ3}/SK-OSIS/{BULAN_ROMAWI}/{TAHUN}';

    public int $pemilos_sk_nomor_next_seq = 1;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('pengaturan_sistem', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Pengaturan Sistem.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('pengaturan_sistem', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Pengaturan Sistem.');
        $this->school_header_pemerintah = CbtSetting::get('school_header_pemerintah', '');
        $this->school_header_dinas = CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN');
        $this->school_name = CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan');
        $this->school_npsn = CbtSetting::get('school_npsn', '');
        $this->school_kabupaten = CbtSetting::get('school_kabupaten', '');
        $this->school_tempat_ttd = CbtSetting::get('school_tempat_ttd', '');
        $this->school_propinsi = CbtSetting::get('school_propinsi', '');
        $this->school_aksara_jawa = CbtSetting::get('school_aksara_jawa', '');
        $this->school_address = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $this->school_phone = CbtSetting::get('school_phone', '');
        $this->school_fax = CbtSetting::get('school_fax', '');
        $this->school_email = CbtSetting::get('school_email', '');
        $this->school_website = CbtSetting::get('school_website', '');
        $this->school_social = CbtSetting::get('school_social', '');
        $this->footer_text = CbtSetting::get('footer_text', '');
        $this->footer_badge = CbtSetting::get('footer_badge', '');
        $this->academic_year = CbtSetting::get('academic_year', '2026/2027');
        $this->semester = CbtSetting::get('semester', 'Ganjil');
        $this->headmaster_name = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
        $this->headmaster_nip = CbtSetting::get('headmaster_nip', '');
        $this->current_school_logo = CbtSetting::get('school_logo') ?: null;
        $this->current_dinas_logo = CbtSetting::get('dinas_logo') ?: null;
        $this->timezone = CbtSetting::get('timezone', 'Asia/Jakarta');
        $this->default_password = CbtSetting::get('default_password', 'password123');
        $this->force_change_default_password = (bool) CbtSetting::get('force_change_default_password', false);

        $this->enable_anti_cheat = (bool) CbtSetting::get('enable_anti_cheat', true);
        $this->auto_fullscreen = (bool) CbtSetting::get('auto_fullscreen', true);
        $this->block_shortcuts = (bool) CbtSetting::get('block_shortcuts', true);
        $this->max_violation_count = (int) CbtSetting::get('max_violation_count', 3);
        $this->token_lifetime_minutes = (int) CbtSetting::get('token_lifetime_minutes', 120);
        $this->allow_late_submit = (bool) CbtSetting::get('allow_late_submit', false);
        $this->show_score_after_exam = (bool) CbtSetting::get('show_score_after_exam', true);
        $this->show_student_character_score = (bool) CbtSetting::get('show_student_character_score', true);
        $this->show_parent_cognitive_score = (bool) CbtSetting::get('show_parent_cognitive_score', true);
        $this->show_parent_character_score = (bool) CbtSetting::get('show_parent_character_score', true);
        $this->show_parent_rank = (bool) CbtSetting::get('show_parent_rank', false);
        $this->enable_device_binding = (bool) CbtSetting::get('enable_device_binding', true);

        $nomorSurat = app(NomorSuratService::class);
        $this->skl_nomor_auto_enabled = $nomorSurat->isEnabled(NomorSuratService::DOC_SKL);
        $this->skl_nomor_template = $nomorSurat->getTemplate(NomorSuratService::DOC_SKL);
        $this->skl_nomor_next_seq = $nomorSurat->getNextSequence(NomorSuratService::DOC_SKL);

        $this->bk_nomor_auto_enabled = $nomorSurat->isEnabled(NomorSuratService::DOC_BK);
        $this->bk_nomor_template = $nomorSurat->getTemplate(NomorSuratService::DOC_BK);
        $this->bk_nomor_next_seq = $nomorSurat->getNextSequence(NomorSuratService::DOC_BK);

        $this->pemilos_bast_nomor_auto_enabled = $nomorSurat->isEnabled(NomorSuratService::DOC_PEMILOS_BAST);
        $this->pemilos_bast_nomor_template = $nomorSurat->getTemplate(NomorSuratService::DOC_PEMILOS_BAST);
        $this->pemilos_bast_nomor_next_seq = $nomorSurat->getNextSequence(NomorSuratService::DOC_PEMILOS_BAST);

        $this->pemilos_sk_nomor_auto_enabled = $nomorSurat->isEnabled(NomorSuratService::DOC_PEMILOS_SK);
        $this->pemilos_sk_nomor_template = $nomorSurat->getTemplate(NomorSuratService::DOC_PEMILOS_SK);
        $this->pemilos_sk_nomor_next_seq = $nomorSurat->getNextSequence(NomorSuratService::DOC_PEMILOS_SK);
    }

    public function saveSettings(): void
    {
        $this->validate([
            'school_header_pemerintah' => ['nullable', 'string', 'max:255'],
            'school_header_dinas' => ['nullable', 'string', 'max:255'],
            'school_name' => ['required', 'string', 'max:255'],
            'school_npsn' => ['nullable', 'string', 'max:50'],
            'school_kabupaten' => ['nullable', 'string', 'max:150'],
            'school_tempat_ttd' => ['nullable', 'string', 'max:150'],
            'school_propinsi' => ['nullable', 'string', 'max:150'],
            'school_aksara_jawa' => ['nullable', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'school_phone' => ['nullable', 'string', 'max:100'],
            'school_fax' => ['nullable', 'string', 'max:100'],
            'school_email' => ['nullable', 'email', 'max:150'],
            'school_website' => ['nullable', 'string', 'max:200'],
            'school_social' => ['nullable', 'string', 'max:100'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'footer_badge' => ['nullable', 'string', 'max:100'],
            'headmaster_name' => ['nullable', 'string', 'max:255'],
            'headmaster_nip' => ['nullable', 'string', 'max:50'],
            'school_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'dinas_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'timezone' => ['required', 'string', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'default_password' => ['required', 'string', 'min:6', 'max:50'],
            'max_violation_count' => ['required', 'integer', 'min:1', 'max:10'],
            'token_lifetime_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'skl_nomor_auto_enabled' => ['boolean'],
            'skl_nomor_template' => ['required', 'string', 'max:120'],
            'skl_nomor_next_seq' => ['required', 'integer', 'min:1', 'max:999999'],
            'bk_nomor_auto_enabled' => ['boolean'],
            'bk_nomor_template' => ['required', 'string', 'max:120'],
            'bk_nomor_next_seq' => ['required', 'integer', 'min:1', 'max:999999'],
            'pemilos_bast_nomor_auto_enabled' => ['boolean'],
            'pemilos_bast_nomor_template' => ['required', 'string', 'max:120'],
            'pemilos_bast_nomor_next_seq' => ['required', 'integer', 'min:1', 'max:999999'],
            'pemilos_sk_nomor_auto_enabled' => ['boolean'],
            'pemilos_sk_nomor_template' => ['required', 'string', 'max:120'],
            'pemilos_sk_nomor_next_seq' => ['required', 'integer', 'min:1', 'max:999999'],
        ], [
            'school_name.required' => 'Nama sekolah / institusi wajib diisi.',
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'school_logo.image' => 'Berkas logo sekolah harus berupa gambar.',
            'school_logo.mimes' => 'Format logo harus JPG, PNG, atau WebP.',
            'school_logo.max' => 'Ukuran berkas logo maksimal 2 MB.',
            'dinas_logo.image' => 'Berkas logo dinas pendidikan harus berupa gambar.',
            'dinas_logo.mimes' => 'Format logo dinas harus JPG, PNG, atau WebP.',
            'dinas_logo.max' => 'Ukuran berkas logo dinas maksimal 2 MB.',
            'timezone.required' => 'Zona waktu wajib dipilih.',
            'default_password.required' => 'Password default wajib diisi.',
            'default_password.min' => 'Password default minimal 6 karakter.',
            'max_violation_count.min' => 'Batas pelanggaran minimal 1 kali.',
            'token_lifetime_minutes.min' => 'Masa aktif token minimal 15 menit.',
            'skl_nomor_template.required' => 'Format nomor seri SKL wajib diisi.',
            'skl_nomor_next_seq.min' => 'Nomor urut berikutnya SKL minimal 1.',
            'bk_nomor_template.required' => 'Format nomor seri Surat BK wajib diisi.',
            'bk_nomor_next_seq.min' => 'Nomor urut berikutnya Surat BK minimal 1.',
        ]);

        $optimizer = app(ImageOptimizerService::class);

        if ($this->school_logo) {
            if ($this->current_school_logo && Storage::disk('public')->exists($this->current_school_logo)) {
                Storage::disk('public')->delete($this->current_school_logo);
            }

            $logoPath = $optimizer->convertToWebp($this->school_logo, 'settings/logos', 600, 88, 'public');
            CbtSetting::set('school_logo', $logoPath, 'school', 'string');
            $this->current_school_logo = $logoPath;
            $this->school_logo = null;
        }

        if ($this->dinas_logo) {
            if ($this->current_dinas_logo && Storage::disk('public')->exists($this->current_dinas_logo)) {
                Storage::disk('public')->delete($this->current_dinas_logo);
            }

            $dinasPath = $optimizer->convertToWebp($this->dinas_logo, 'settings/logos', 600, 88, 'public');
            CbtSetting::set('dinas_logo', $dinasPath, 'school', 'string');
            $this->current_dinas_logo = $dinasPath;
            $this->dinas_logo = null;
        }

        CbtSetting::set('school_header_pemerintah', $this->school_header_pemerintah, 'school', 'string');
        CbtSetting::set('school_header_dinas', $this->school_header_dinas, 'school', 'string');
        CbtSetting::set('school_name', $this->school_name, 'school', 'string');
        CbtSetting::set('school_npsn', $this->school_npsn, 'school', 'string');
        CbtSetting::set('school_kabupaten', $this->school_kabupaten, 'school', 'string');
        CbtSetting::set('school_tempat_ttd', $this->school_tempat_ttd, 'school', 'string');
        CbtSetting::set('school_propinsi', $this->school_propinsi, 'school', 'string');
        CbtSetting::set('school_aksara_jawa', $this->school_aksara_jawa, 'school', 'string');
        CbtSetting::set('school_address', $this->school_address, 'school', 'text');
        CbtSetting::set('school_phone', $this->school_phone, 'school', 'string');
        CbtSetting::set('school_fax', $this->school_fax, 'school', 'string');
        CbtSetting::set('school_email', $this->school_email, 'school', 'string');
        CbtSetting::set('school_website', $this->school_website, 'school', 'string');
        CbtSetting::set('school_social', $this->school_social, 'school', 'string');
        CbtSetting::set('footer_text', trim($this->footer_text), 'school', 'string');
        CbtSetting::set('footer_badge', trim($this->footer_badge), 'school', 'string');
        CbtSetting::set('headmaster_name', $this->headmaster_name, 'school', 'string');
        CbtSetting::set('headmaster_nip', $this->headmaster_nip, 'school', 'string');
        CbtSetting::set('timezone', $this->timezone, 'general', 'string');
        CbtSetting::set('default_password', $this->default_password, 'auth', 'string');
        CbtSetting::set('force_change_default_password', $this->force_change_default_password, 'auth', 'boolean');

        // Update runtime timezone saat ini
        date_default_timezone_set($this->timezone);
        config(['app.timezone' => $this->timezone]);

        CbtSetting::set('enable_anti_cheat', $this->enable_anti_cheat, 'exam', 'boolean');
        CbtSetting::set('auto_fullscreen', $this->auto_fullscreen, 'exam', 'boolean');
        CbtSetting::set('block_shortcuts', $this->block_shortcuts, 'exam', 'boolean');
        CbtSetting::set('max_violation_count', $this->max_violation_count, 'exam', 'integer');
        CbtSetting::set('token_lifetime_minutes', $this->token_lifetime_minutes, 'exam', 'integer');
        CbtSetting::set('allow_late_submit', $this->allow_late_submit, 'exam', 'boolean');
        CbtSetting::set('show_score_after_exam', $this->show_score_after_exam, 'exam', 'boolean');
        CbtSetting::set('show_student_character_score', $this->show_student_character_score, 'exam', 'boolean');
        CbtSetting::set('show_parent_cognitive_score', $this->show_parent_cognitive_score, 'exam', 'boolean');
        CbtSetting::set('show_parent_character_score', $this->show_parent_character_score, 'exam', 'boolean');
        CbtSetting::set('show_parent_rank', $this->show_parent_rank, 'exam', 'boolean');
        CbtSetting::set('enable_device_binding', $this->enable_device_binding, 'exam', 'boolean');

        CbtSetting::set('skl_nomor_auto_enabled', $this->skl_nomor_auto_enabled, 'surat', 'boolean');
        CbtSetting::set('skl_nomor_template', trim($this->skl_nomor_template), 'surat', 'string');
        CbtSetting::set('skl_nomor_next_seq', max(1, (int) $this->skl_nomor_next_seq), 'surat', 'integer');

        CbtSetting::set('bk_nomor_auto_enabled', $this->bk_nomor_auto_enabled, 'surat', 'boolean');
        CbtSetting::set('bk_nomor_template', trim($this->bk_nomor_template), 'surat', 'string');
        CbtSetting::set('bk_nomor_next_seq', max(1, (int) $this->bk_nomor_next_seq), 'surat', 'integer');

        CbtSetting::set('pemilos_bast_nomor_auto_enabled', $this->pemilos_bast_nomor_auto_enabled, 'surat', 'boolean');
        CbtSetting::set('pemilos_bast_nomor_template', trim($this->pemilos_bast_nomor_template), 'surat', 'string');
        CbtSetting::set('pemilos_bast_nomor_next_seq', max(1, (int) $this->pemilos_bast_nomor_next_seq), 'surat', 'integer');

        CbtSetting::set('pemilos_sk_nomor_auto_enabled', $this->pemilos_sk_nomor_auto_enabled, 'surat', 'boolean');
        CbtSetting::set('pemilos_sk_nomor_template', trim($this->pemilos_sk_nomor_template), 'surat', 'string');
        CbtSetting::set('pemilos_sk_nomor_next_seq', max(1, (int) $this->pemilos_sk_nomor_next_seq), 'surat', 'integer');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengaturan CBT Disimpan',
            'message' => 'Konfigurasi sistem ujian dan data sekolah berhasil diperbarui.',
        ]);
    }

    public function deleteSchoolLogo(): void
    {
        if ($this->current_school_logo && Storage::disk('public')->exists($this->current_school_logo)) {
            Storage::disk('public')->delete($this->current_school_logo);
        }

        CbtSetting::set('school_logo', '', 'school', 'string');
        $this->current_school_logo = null;
        $this->school_logo = null;

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Logo Sekolah Dihapus',
            'message' => 'Logo sekolah berhasil dihapus dan dikembalikan ke ikon standar.',
        ]);
    }

    public function deleteDinasLogo(): void
    {
        if ($this->current_dinas_logo && Storage::disk('public')->exists($this->current_dinas_logo)) {
            Storage::disk('public')->delete($this->current_dinas_logo);
        }

        CbtSetting::set('dinas_logo', '', 'school', 'string');
        $this->current_dinas_logo = null;
        $this->dinas_logo = null;

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Logo Dinas Dihapus',
            'message' => 'Logo Dinas Pendidikan berhasil dihapus.',
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Pengaturan Sistem CBT')]
    public function render()
    {
        $nomorSurat = app(NomorSuratService::class);

        return view('livewire.admin.settings.index', [
            'academicYearOptions' => CbtSetting::academicYearOptions([$this->academic_year]),
            'nomorPlaceholders' => NomorSuratService::availablePlaceholders(),
            'sklNomorPreview' => $nomorSurat->preview(
                NomorSuratService::DOC_SKL,
                max(1, (int) $this->skl_nomor_next_seq),
                $this->skl_nomor_template
            ),
            'bkNomorPreview' => $nomorSurat->preview(
                NomorSuratService::DOC_BK,
                max(1, (int) $this->bk_nomor_next_seq),
                $this->bk_nomor_template
            ),
            'pemilosBastNomorPreview' => $nomorSurat->preview(
                NomorSuratService::DOC_PEMILOS_BAST,
                max(1, (int) $this->pemilos_bast_nomor_next_seq),
                $this->pemilos_bast_nomor_template
            ),
            'pemilosSkNomorPreview' => $nomorSurat->preview(
                NomorSuratService::DOC_PEMILOS_SK,
                max(1, (int) $this->pemilos_sk_nomor_next_seq),
                $this->pemilos_sk_nomor_template
            ),
        ]);
    }
}
