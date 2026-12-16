<?php

namespace App\Livewire\Admin\Settings;

use App\Models\CbtSetting;
use App\Models\MataPelajaran;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithFileUploads;

    // Pengaturan Identitas Sekolah
    public string $school_name = 'SMA / SMK CBT Unggulan';

    public string $school_aksara_jawa = '';

    public string $school_address = 'Jl. Pendidikan No. 123, Kota Pelajar';

    public string $school_phone = '';

    public string $school_fax = '';

    public string $school_email = '';

    public string $school_website = '';

    public string $academic_year = '2026/2027';

    public string $semester = 'Ganjil';

    public string $headmaster_name = 'Dr. H. Ahmad Dahlan, M.Pd.';

    public string $headmaster_nip = '';

    public string $waka_kesiswaan_name = '';

    public string $waka_kesiswaan_nip = '';

    public string $pengawas_pembina_name = '';

    public string $pengawas_pembina_nip = '';

    public $school_logo = null;

    public ?string $current_school_logo = null;

    public $dinas_logo = null;

    public ?string $current_dinas_logo = null;

    // Zona Waktu Indonesia (WIB, WITA, WIT)
    public string $timezone = 'Asia/Jakarta';

    // Password Default Pengguna (Reset 1-Klik)
    public string $default_password = 'password123';

    // Pengaturan Pelaksanaan Ujian (Exam Rules)
    public bool $enable_anti_cheat = true;

    public bool $auto_fullscreen = true;

    public bool $block_shortcuts = true;

    public int $max_violation_count = 3;

    public int $token_lifetime_minutes = 120;

    public bool $allow_late_submit = false;

    public bool $show_score_after_exam = true;

    // Modul Muatan Lokal & Bahasa Asing (On / Off)
    public bool $mulok_jawa_enabled = true;

    public bool $mulok_arab_enabled = true;

    public bool $mulok_prancis_enabled = true;

    public bool $mulok_jerman_enabled = true;

    public bool $mulok_jepang_enabled = true;

    public function mount(): void
    {
        $this->school_name = CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan');
        $this->school_aksara_jawa = CbtSetting::get('school_aksara_jawa', '');
        $this->school_address = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $this->school_phone = CbtSetting::get('school_phone', '');
        $this->school_fax = CbtSetting::get('school_fax', '');
        $this->school_email = CbtSetting::get('school_email', '');
        $this->school_website = CbtSetting::get('school_website', '');
        $this->academic_year = CbtSetting::get('academic_year', '2026/2027');
        $this->semester = CbtSetting::get('semester', 'Ganjil');
        $this->headmaster_name = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
        $this->headmaster_nip = CbtSetting::get('headmaster_nip', '');
        $this->waka_kesiswaan_name = CbtSetting::get('waka_kesiswaan_name', '');
        $this->waka_kesiswaan_nip = CbtSetting::get('waka_kesiswaan_nip', '');
        $this->pengawas_pembina_name = CbtSetting::get('pengawas_pembina_name', '');
        $this->pengawas_pembina_nip = CbtSetting::get('pengawas_pembina_nip', '');
        $this->current_school_logo = CbtSetting::get('school_logo') ?: null;
        $this->current_dinas_logo = CbtSetting::get('dinas_logo') ?: null;
        $this->timezone = CbtSetting::get('timezone', 'Asia/Jakarta');
        $this->default_password = CbtSetting::get('default_password', 'password123');

        $this->enable_anti_cheat = (bool) CbtSetting::get('enable_anti_cheat', true);
        $this->auto_fullscreen = (bool) CbtSetting::get('auto_fullscreen', true);
        $this->block_shortcuts = (bool) CbtSetting::get('block_shortcuts', true);
        $this->max_violation_count = (int) CbtSetting::get('max_violation_count', 3);
        $this->token_lifetime_minutes = (int) CbtSetting::get('token_lifetime_minutes', 120);
        $this->allow_late_submit = (bool) CbtSetting::get('allow_late_submit', false);
        $this->show_score_after_exam = (bool) CbtSetting::get('show_score_after_exam', true);

        $this->mulok_jawa_enabled = (bool) MataPelajaran::isModuleEnabled('JAW');
        $this->mulok_arab_enabled = (bool) MataPelajaran::isModuleEnabled('ARB');
        $this->mulok_prancis_enabled = (bool) MataPelajaran::isModuleEnabled('FRA');
        $this->mulok_jerman_enabled = (bool) MataPelajaran::isModuleEnabled('DEU');
        $this->mulok_jepang_enabled = (bool) MataPelajaran::isModuleEnabled('JPN');
    }

    public function saveSettings(): void
    {
        $this->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'school_aksara_jawa' => ['nullable', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'school_phone' => ['nullable', 'string', 'max:100'],
            'school_fax' => ['nullable', 'string', 'max:100'],
            'school_email' => ['nullable', 'email', 'max:150'],
            'school_website' => ['nullable', 'string', 'max:200'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'string', 'in:Ganjil,Genap'],
            'headmaster_name' => ['nullable', 'string', 'max:255'],
            'headmaster_nip' => ['nullable', 'string', 'max:50'],
            'waka_kesiswaan_name' => ['nullable', 'string', 'max:255'],
            'waka_kesiswaan_nip' => ['nullable', 'string', 'max:50'],
            'pengawas_pembina_name' => ['nullable', 'string', 'max:255'],
            'pengawas_pembina_nip' => ['nullable', 'string', 'max:50'],
            'school_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'dinas_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'timezone' => ['required', 'string', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'default_password' => ['required', 'string', 'min:6', 'max:50'],
            'max_violation_count' => ['required', 'integer', 'min:1', 'max:10'],
            'token_lifetime_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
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
        ]);

        if ($this->school_logo) {
            if ($this->current_school_logo && Storage::disk('public')->exists($this->current_school_logo)) {
                Storage::disk('public')->delete($this->current_school_logo);
            }

            $logoPath = $this->school_logo->store('settings/logos', 'public');
            CbtSetting::set('school_logo', $logoPath, 'school', 'string');
            $this->current_school_logo = $logoPath;
            $this->school_logo = null;
        }

        if ($this->dinas_logo) {
            if ($this->current_dinas_logo && Storage::disk('public')->exists($this->current_dinas_logo)) {
                Storage::disk('public')->delete($this->current_dinas_logo);
            }

            $dinasPath = $this->dinas_logo->store('settings/logos', 'public');
            CbtSetting::set('dinas_logo', $dinasPath, 'school', 'string');
            $this->current_dinas_logo = $dinasPath;
            $this->dinas_logo = null;
        }

        CbtSetting::set('school_name', $this->school_name, 'school', 'string');
        CbtSetting::set('school_aksara_jawa', $this->school_aksara_jawa, 'school', 'string');
        CbtSetting::set('school_address', $this->school_address, 'school', 'text');
        CbtSetting::set('school_phone', $this->school_phone, 'school', 'string');
        CbtSetting::set('school_fax', $this->school_fax, 'school', 'string');
        CbtSetting::set('school_email', $this->school_email, 'school', 'string');
        CbtSetting::set('school_website', $this->school_website, 'school', 'string');
        CbtSetting::set('academic_year', $this->academic_year, 'school', 'string');
        CbtSetting::set('semester', $this->semester, 'school', 'string');
        CbtSetting::set('headmaster_name', $this->headmaster_name, 'school', 'string');
        CbtSetting::set('headmaster_nip', $this->headmaster_nip, 'school', 'string');
        CbtSetting::set('waka_kesiswaan_name', $this->waka_kesiswaan_name, 'school', 'string');
        CbtSetting::set('waka_kesiswaan_nip', $this->waka_kesiswaan_nip, 'school', 'string');
        CbtSetting::set('pengawas_pembina_name', $this->pengawas_pembina_name, 'school', 'string');
        CbtSetting::set('pengawas_pembina_nip', $this->pengawas_pembina_nip, 'school', 'string');
        CbtSetting::set('timezone', $this->timezone, 'general', 'string');
        CbtSetting::set('default_password', $this->default_password, 'auth', 'string');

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

        // Simpan Status Modul Muatan Lokal & Bahasa Asing
        CbtSetting::set('mulok_jawa_enabled', $this->mulok_jawa_enabled, 'mulok', 'boolean');
        MataPelajaran::where('kode', 'JAW')->update(['is_active' => $this->mulok_jawa_enabled]);

        CbtSetting::set('mulok_arab_enabled', $this->mulok_arab_enabled, 'mulok', 'boolean');
        MataPelajaran::where('kode', 'ARB')->update(['is_active' => $this->mulok_arab_enabled]);

        CbtSetting::set('mulok_prancis_enabled', $this->mulok_prancis_enabled, 'mulok', 'boolean');
        MataPelajaran::where('kode', 'FRA')->update(['is_active' => $this->mulok_prancis_enabled]);

        CbtSetting::set('mulok_jerman_enabled', $this->mulok_jerman_enabled, 'mulok', 'boolean');
        MataPelajaran::where('kode', 'DEU')->update(['is_active' => $this->mulok_jerman_enabled]);

        CbtSetting::set('mulok_jepang_enabled', $this->mulok_jepang_enabled, 'mulok', 'boolean');
        MataPelajaran::where('kode', 'JPN')->update(['is_active' => $this->mulok_jepang_enabled]);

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
        return view('livewire.admin.settings.index', [
            'academicYearOptions' => CbtSetting::academicYearOptions([$this->academic_year]),
        ]);
    }
}
