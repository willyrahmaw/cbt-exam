<?php

namespace App\Services;

use App\Models\CbtSetting;

class ThemeService
{
    public const SETTING_KEY = 'app_color_theme';

    public const DEFAULT_THEME = 'biru';

    /**
     * Daftar pilihan tema warna resmi aplikasi.
     *
     * @return array<string, array{
     *     name: string,
     *     subtitle: string,
     *     swatch: string,
     *     primary: array<string, string>,
     *     accent: array<string, string>
     * }>
     */
    public static function themes(): array
    {
        return [
            'tosca' => [
                'name' => 'Biru Tosca',
                'subtitle' => 'Biru tosca segar ala Telegram (ciri khas SMP Negeri 2 Wonosari)',
                'swatch' => '#229ed9',
                'primary' => [
                    '50' => '#f0f9ff',
                    '100' => '#dff2fc',
                    '200' => '#bae4f8',
                    '300' => '#7dd0f3',
                    '400' => '#38b5eb',
                    '500' => '#229ed9',
                    '600' => '#0088cc',
                    '700' => '#0073ad',
                    '800' => '#035d8c',
                    '900' => '#084e73',
                    '950' => '#05314b',
                    'DEFAULT' => '#0088cc',
                ],
                'accent' => [
                    '50' => '#ecfeff',
                    '100' => '#cffafe',
                    '200' => '#a5f3fc',
                    '300' => '#67e8f9',
                    '400' => '#22d3ee',
                    '500' => '#06b6d4',
                    '600' => '#0891b2',
                    '700' => '#0e7490',
                    '800' => '#155e75',
                    '900' => '#164e63',
                    'DEFAULT' => '#0891b2',
                ],
            ],
            'biru' => [
                'name' => 'Biru',
                'subtitle' => 'Biru akademik klasik (default)',
                'swatch' => '#1d4ed8',
                'primary' => [
                    '50' => '#eff6ff',
                    '100' => '#dbeafe',
                    '200' => '#bfdbfe',
                    '300' => '#93c5fd',
                    '400' => '#60a5fa',
                    '500' => '#3b82f6',
                    '600' => '#2563eb',
                    '700' => '#1d4ed8',
                    '800' => '#1e40af',
                    '900' => '#1e3a8a',
                    '950' => '#172554',
                    'DEFAULT' => '#1d4ed8',
                ],
                'accent' => [
                    '50' => '#f0fdfa',
                    '100' => '#ccfbf1',
                    '200' => '#99f6e4',
                    '300' => '#5eead4',
                    '400' => '#2dd4bf',
                    '500' => '#14b8a6',
                    '600' => '#0d9488',
                    '700' => '#0f766e',
                    '800' => '#115e59',
                    '900' => '#134e4a',
                    'DEFAULT' => '#0f766e',
                ],
            ],
            'hijau' => [
                'name' => 'Hijau',
                'subtitle' => 'Nuansa hijau zamrud segar & sejuk',
                'swatch' => '#15803d',
                'primary' => [
                    '50' => '#f0fdf4',
                    '100' => '#dcfce7',
                    '200' => '#bbf7d0',
                    '300' => '#86efac',
                    '400' => '#4ade80',
                    '500' => '#22c55e',
                    '600' => '#16a34a',
                    '700' => '#15803d',
                    '800' => '#166534',
                    '900' => '#14532d',
                    '950' => '#052e16',
                    'DEFAULT' => '#15803d',
                ],
                'accent' => [
                    '50' => '#ecfdf5',
                    '100' => '#d1fae5',
                    '200' => '#a7f3d0',
                    '300' => '#6ee7b7',
                    '400' => '#34d399',
                    '500' => '#10b981',
                    '600' => '#059669',
                    '700' => '#047857',
                    '800' => '#065f46',
                    '900' => '#064e3b',
                    'DEFAULT' => '#047857',
                ],
            ],
            'merah' => [
                'name' => 'Merah',
                'subtitle' => 'Merah tegas berenergi & resmi',
                'swatch' => '#b91c1c',
                'primary' => [
                    '50' => '#fef2f2',
                    '100' => '#fee2e2',
                    '200' => '#fecaca',
                    '300' => '#fca5a5',
                    '400' => '#f87171',
                    '500' => '#ef4444',
                    '600' => '#dc2626',
                    '700' => '#b91c1c',
                    '800' => '#991b1b',
                    '900' => '#7f1d1d',
                    '950' => '#450a0a',
                    'DEFAULT' => '#b91c1c',
                ],
                'accent' => [
                    '50' => '#fff7ed',
                    '100' => '#ffedd5',
                    '200' => '#fed7aa',
                    '300' => '#fdba74',
                    '400' => '#fb923c',
                    '500' => '#f97316',
                    '600' => '#ea580c',
                    '700' => '#c2410c',
                    '800' => '#9a3412',
                    '900' => '#7c2d12',
                    'DEFAULT' => '#c2410c',
                ],
            ],
            'abu' => [
                'name' => 'Abu',
                'subtitle' => 'Abu elegan modern & minimalis',
                'swatch' => '#334155',
                'primary' => [
                    '50' => '#f8fafc',
                    '100' => '#f1f5f9',
                    '200' => '#e2e8f0',
                    '300' => '#cbd5e1',
                    '400' => '#94a3b8',
                    '500' => '#64748b',
                    '600' => '#475569',
                    '700' => '#334155',
                    '800' => '#1e293b',
                    '900' => '#0f172a',
                    '950' => '#020617',
                    'DEFAULT' => '#334155',
                ],
                'accent' => [
                    '50' => '#f9fafb',
                    '100' => '#f3f4f6',
                    '200' => '#e5e7eb',
                    '300' => '#d1d5db',
                    '400' => '#9ca3af',
                    '500' => '#6b7280',
                    '600' => '#4b5563',
                    '700' => '#374151',
                    '800' => '#1f2937',
                    '900' => '#111827',
                    'DEFAULT' => '#374151',
                ],
            ],
        ];
    }

    public static function getActiveKey(): string
    {
        $key = (string) CbtSetting::get(self::SETTING_KEY, self::DEFAULT_THEME);

        return array_key_exists($key, self::themes()) ? $key : self::DEFAULT_THEME;
    }

    public static function setActiveKey(string $key): void
    {
        if (array_key_exists($key, self::themes())) {
            CbtSetting::set(self::SETTING_KEY, $key);
        }
    }

    /**
     * Hasilkan deklarasi CSS custom properties untuk tema aktif.
     */
    public static function buildCssVariables(?string $key = null): string
    {
        $themes = self::themes();
        $activeKey = ($key && isset($themes[$key])) ? $key : self::getActiveKey();
        $theme = $themes[$activeKey];

        $lines = [];
        foreach ($theme['primary'] as $shade => $hex) {
            $lines[] = $shade === 'DEFAULT'
                ? "--color-primary: {$hex};"
                : "--color-primary-{$shade}: {$hex};";
        }
        foreach ($theme['accent'] as $shade => $hex) {
            $lines[] = $shade === 'DEFAULT'
                ? "--color-accent: {$hex};"
                : "--color-accent-{$shade}: {$hex};";
        }

        return implode("\n    ", $lines);
    }
}
