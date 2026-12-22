<?php

namespace App\Livewire\Admin\TemaWarna;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\ThemeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $activeTheme = ThemeService::DEFAULT_THEME;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Hanya Admin yang dapat mengubah tema warna.');

        $this->activeTheme = ThemeService::getActiveKey();
    }

    public function selectTheme(string $themeKey): void
    {
        if (array_key_exists($themeKey, ThemeService::themes())) {
            $this->activeTheme = $themeKey;
        }
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $themes = ThemeService::themes();
        abort_unless(array_key_exists($this->activeTheme, $themes), 422);

        ThemeService::setActiveKey($this->activeTheme);
        $themeName = $themes[$this->activeTheme]['name'];

        AuditLog::record(
            'theme.updated',
            "Mengubah tema warna aplikasi menjadi {$themeName}",
            'cbt_settings',
            null,
            ['theme' => $this->activeTheme]
        );

        session()->flash('success', "Tema warna '{$themeName}' berhasil diterapkan untuk seluruh portal.");

        $this->redirectRoute('admin.tema-warna');
    }

    public function render(): View
    {
        return view('livewire.admin.tema-warna.index', [
            'themes' => ThemeService::themes(),
            'savedTheme' => ThemeService::getActiveKey(),
        ])->with('title', 'Tema Warna - CBT Admin');
    }
}
