<?php

namespace App\Livewire\Admin\TampilanLogin;

use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\LoginPageSettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithFileUploads;

    public bool $show_school_header = true;

    public bool $show_demo_accounts = false;

    public string $school_name = '';

    public string $school_address = '';

    public string $school_vision = '';

    public string $app_title = '';

    public string $cover_mode = 'cover';

    public string $bg_mode = 'image';

    public string $bg_text = '';

    public string $bg_text_color = '#64748b';

    public string $bg_color = '#f3f4f6';

    public int $bg_opacity = 40;

    public int $bg_text_size = 14;

    public int $bg_text_rotate = 0;

    public mixed $logoUpload = null;

    public mixed $coverUpload = null;

    public mixed $bgImageUpload = null;

    public ?string $logoPath = null;

    public ?string $coverPath = null;

    public ?string $bgImagePath = null;

    public function mount(LoginPageSettingsService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Hanya Admin yang dapat mengatur tampilan login.');

        $this->fillFromService($service);
    }

    public function save(LoginPageSettingsService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $this->validate([
            'school_name' => ['nullable', 'string', 'max:150'],
            'school_address' => ['nullable', 'string', 'max:300'],
            'school_vision' => ['nullable', 'string', 'max:400'],
            'app_title' => ['nullable', 'string', 'max:100'],
            'cover_mode' => ['required', 'in:cover,logo'],
            'bg_mode' => ['required', 'in:image,text'],
            'bg_text' => ['nullable', 'string', 'max:80'],
            'bg_text_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'bg_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'bg_opacity' => ['required', 'integer', 'min:5', 'max:100'],
            'bg_text_size' => ['required', 'integer', 'min:10', 'max:64'],
            'bg_text_rotate' => ['required', 'integer', 'min:-45', 'max:45'],
            'logoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'coverUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'bgImageUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        CbtSetting::set('login_show_school_header', $this->show_school_header ? '1' : '0');
        CbtSetting::set('login_show_demo_accounts', $this->show_demo_accounts ? '1' : '0');
        CbtSetting::set('login_school_name', trim($this->school_name));
        CbtSetting::set('login_school_address', trim($this->school_address));
        CbtSetting::set('login_school_vision', trim($this->school_vision));
        CbtSetting::set('login_app_title', trim($this->app_title));
        CbtSetting::set('login_cover_mode', $this->cover_mode);
        CbtSetting::set('login_bg_mode', $this->bg_mode);
        CbtSetting::set('login_bg_text', trim($this->bg_text));
        CbtSetting::set('login_bg_text_color', $this->bg_text_color);
        CbtSetting::set('login_bg_color', $this->bg_color);
        CbtSetting::set('login_bg_opacity', (string) $this->bg_opacity);
        CbtSetting::set('login_bg_text_size', (string) $this->bg_text_size);
        CbtSetting::set('login_bg_text_rotate', (string) $this->bg_text_rotate);

        $optimizer = app(ImageOptimizerService::class);

        if ($this->logoUpload) {
            if ($this->logoPath && Storage::disk('public')->exists($this->logoPath)) {
                Storage::disk('public')->delete($this->logoPath);
            }
            $this->logoPath = $optimizer->convertToWebp($this->logoUpload, 'login_branding', 600, 88, 'public');
            CbtSetting::set('login_logo_path', $this->logoPath);
            $this->logoUpload = null;
        }

        if ($this->coverUpload) {
            if ($this->coverPath && Storage::disk('public')->exists($this->coverPath)) {
                Storage::disk('public')->delete($this->coverPath);
            }
            $this->coverPath = $optimizer->convertToWebp($this->coverUpload, 'login_branding', 1600, 84, 'public');
            CbtSetting::set('login_cover_image_path', $this->coverPath);
            $this->coverUpload = null;
        }

        if ($this->bgImageUpload) {
            if ($this->bgImagePath && Storage::disk('public')->exists($this->bgImagePath)) {
                Storage::disk('public')->delete($this->bgImagePath);
            }
            $this->bgImagePath = $optimizer->convertToWebp($this->bgImageUpload, 'login_branding', 1920, 82, 'public');
            CbtSetting::set('login_bg_image_path', $this->bgImagePath);
            $this->bgImageUpload = null;
        }

        AuditLog::record(
            'login.appearance_updated',
            'Memperbarui pengaturan tampilan halaman login (mode background: '.$this->bg_mode.')',
            'cbt_settings',
            null
        );

        $this->fillFromService($service);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => 'Tampilan halaman login berhasil diperbarui.',
        ]);
    }

    public function resetImage(string $target, LoginPageSettingsService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $map = [
            'logo' => ['setting' => 'login_logo_path', 'prop' => 'logoPath'],
            'cover' => ['setting' => 'login_cover_image_path', 'prop' => 'coverPath'],
            'bg' => ['setting' => 'login_bg_image_path', 'prop' => 'bgImagePath'],
        ];

        if (! isset($map[$target])) {
            return;
        }

        $prop = $map[$target]['prop'];
        $path = $this->{$prop};
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        $this->{$prop} = null;
        CbtSetting::set($map[$target]['setting'], '');
        $this->fillFromService($service);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Gambar Direset',
            'message' => 'Gambar dikembalikan ke default.',
        ]);
    }

    public function render(LoginPageSettingsService $service): View
    {
        return view('livewire.admin.tampilan-login.index', [
            'preview' => $service->getSettings(),
        ])->with('title', 'Tampilan Login - CBT Admin');
    }

    private function fillFromService(LoginPageSettingsService $service): void
    {
        $s = $service->getSettings();
        $this->show_school_header = (bool) $s['show_school_header'];
        $this->show_demo_accounts = (bool) $s['show_demo_accounts'];
        $this->school_name = (string) $s['raw_school_name'];
        $this->school_address = (string) $s['raw_school_address'];
        $this->school_vision = (string) $s['school_vision'];
        $this->app_title = (string) $s['raw_app_title'];
        $this->cover_mode = (string) $s['cover_mode'];
        $this->bg_mode = (string) $s['bg_mode'];
        $this->bg_text = (string) $s['bg_text'];
        $this->bg_text_color = (string) $s['bg_text_color'];
        $this->bg_color = (string) $s['bg_color'];
        $this->bg_opacity = (int) $s['bg_opacity'];
        $this->bg_text_size = (int) $s['bg_text_size'];
        $this->bg_text_rotate = (int) $s['bg_text_rotate'];
        $this->logoPath = $s['logo_path'] !== '' ? (string) $s['logo_path'] : null;
        $this->coverPath = $s['cover_image_path'] !== '' ? (string) $s['cover_image_path'] : null;
        $this->bgImagePath = $s['bg_image_path'] !== '' ? (string) $s['bg_image_path'] : null;
    }
}
