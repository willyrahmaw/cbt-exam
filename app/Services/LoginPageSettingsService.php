<?php

namespace App\Services;

use App\Models\CbtSetting;
use Illuminate\Support\Facades\Storage;

class LoginPageSettingsService
{
    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $defaultSchoolName = (string) CbtSetting::get('school_name', config('app.name', 'CBT Sekolah'));
        $defaultAddress = (string) CbtSetting::get('school_address', '');
        $defaultLogo = (string) CbtSetting::get('school_logo', '');

        $schoolName = (string) CbtSetting::get('login_school_name', '');
        $schoolAddress = (string) CbtSetting::get('login_school_address', '');
        $schoolVision = (string) CbtSetting::get('login_school_vision', '');
        $logoPath = (string) CbtSetting::get('login_logo_path', '');
        $coverPath = (string) CbtSetting::get('login_cover_image_path', '');
        $coverMode = (string) CbtSetting::get('login_cover_mode', 'cover');
        if (! in_array($coverMode, ['cover', 'logo'], true)) {
            $coverMode = 'cover';
        }
        $appTitle = (string) CbtSetting::get('login_app_title', '');
        $bgImagePath = (string) CbtSetting::get('login_bg_image_path', '');

        $bgMode = (string) CbtSetting::get('login_bg_mode', 'image');
        if (! in_array($bgMode, ['image', 'text'], true)) {
            $bgMode = 'image';
        }

        $bgText = (string) CbtSetting::get('login_bg_text', '');
        $bgOpacity = max(5, min(100, (int) CbtSetting::get('login_bg_opacity', 40)));
        $bgTextSize = max(10, min(64, (int) CbtSetting::get('login_bg_text_size', 14)));
        $bgTextRotate = max(-45, min(45, (int) CbtSetting::get('login_bg_text_rotate', 0)));
        $bgTextColor = $this->sanitizeHex((string) CbtSetting::get('login_bg_text_color', '#64748b'), '#64748b');
        $bgColor = $this->sanitizeHex((string) CbtSetting::get('login_bg_color', '#f3f4f6'), '#f3f4f6');
        $showHeader = filter_var(CbtSetting::get('login_show_school_header', '1'), FILTER_VALIDATE_BOOL);
        $showDemoAccounts = filter_var(CbtSetting::get('login_show_demo_accounts', '0'), FILTER_VALIDATE_BOOL);

        $effectiveLogoPath = $logoPath !== '' ? $logoPath : $defaultLogo;
        $effectiveSchoolName = $schoolName !== '' ? $schoolName : $defaultSchoolName;
        $effectiveAddress = $schoolAddress !== '' ? $schoolAddress : $defaultAddress;

        return [
            'show_school_header' => $showHeader,
            'show_demo_accounts' => $showDemoAccounts,
            'school_name' => $effectiveSchoolName,
            'school_address' => $effectiveAddress,
            'school_vision' => $schoolVision,
            'raw_school_name' => $schoolName,
            'raw_school_address' => $schoolAddress,
            'logo_path' => $logoPath,
            'logo_url' => $effectiveLogoPath !== '' ? Storage::url($effectiveLogoPath) : null,
            'cover_image_path' => $coverPath,
            'cover_mode' => $coverMode,
            'app_title' => $appTitle !== '' ? $appTitle : 'CBT System • Asesmen Sekolah',
            'raw_app_title' => $appTitle,
            'cover_url' => $coverPath !== '' ? Storage::url($coverPath) : asset('images/login-cover-compressed.jpg'),
            'bg_mode' => $bgMode,
            'bg_image_path' => $bgImagePath,
            'bg_image_url' => $bgImagePath !== '' ? Storage::url($bgImagePath) : asset('images/doodle-bg.jpg'),
            'bg_image_is_custom' => $bgImagePath !== '',
            'bg_opacity' => $bgOpacity,
            'bg_text' => $bgText !== '' ? $bgText : $effectiveSchoolName,
            'bg_text_color' => $bgTextColor,
            'bg_color' => $bgColor,
            'bg_text_size' => $bgTextSize,
            'bg_text_rotate' => $bgTextRotate,
        ];
    }

    /**
     * Bangun data URI SVG yang mengulang teks background ke seluruh halaman secara presisi & ringan.
     */
    public static function buildLoopingTextSvgUri(
        string $text,
        string $color = '#64748b',
        int $fontSize = 22,
        int $rotate = -20
    ): string {
        $cleanText = trim($text) !== '' ? trim($text) : 'CBT SEKOLAH';
        $escaped = htmlspecialchars($cleanText, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $approxWidth = max(240, (int) (mb_strlen($cleanText) * $fontSize * 0.72) + 80);
        $tileHeight = max(140, $fontSize * 5 + 40);
        $cx = (int) ($approxWidth / 2);
        $cy = (int) ($tileHeight / 2);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$approxWidth.'" height="'.$tileHeight.'" viewBox="0 0 '.$approxWidth.' '.$tileHeight.'">'
            .'<text x="'.$cx.'" y="'.$cy.'" fill="'.$color.'" font-family="system-ui, -apple-system, sans-serif" font-size="'.$fontSize.'" font-weight="700" letter-spacing="1.5" text-anchor="middle" dominant-baseline="middle" transform="rotate('.$rotate.' '.$cx.' '.$cy.')">'
            .$escaped
            .'</text></svg>';

        return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
    }

    private function sanitizeHex(string $value, string $fallback): string
    {
        $value = trim($value);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $fallback;
    }
}
