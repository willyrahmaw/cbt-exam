<?php

namespace App\Services;

use App\Models\CbtSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NomorSuratService
{
    public const DOC_SKL = 'skl';

    public const DOC_BK = 'bk';

    public const DOC_PEMILOS_BAST = 'pemilos_bast';

    public const DOC_PEMILOS_SK = 'pemilos_sk';

    /** @var array<int, string> */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /** @var array<string, array{enabled_key: string, template_key: string, seq_key: string, default_template: string, group: string}> */
    private const CONFIG = [
        self::DOC_SKL => [
            'enabled_key' => 'skl_nomor_auto_enabled',
            'template_key' => 'skl_nomor_template',
            'seq_key' => 'skl_nomor_next_seq',
            'default_template' => '421.3/{SEQ3}/SKL/{BULAN_ROMAWI}/{TAHUN}',
            'group' => 'surat',
        ],
        self::DOC_BK => [
            'enabled_key' => 'bk_nomor_auto_enabled',
            'template_key' => 'bk_nomor_template',
            'seq_key' => 'bk_nomor_next_seq',
            'default_template' => '421.3/{SEQ3}/BK/{BULAN_ROMAWI}/{TAHUN}',
            'group' => 'surat',
        ],
        self::DOC_PEMILOS_BAST => [
            'enabled_key' => 'pemilos_bast_nomor_auto_enabled',
            'template_key' => 'pemilos_bast_nomor_template',
            'seq_key' => 'pemilos_bast_nomor_next_seq',
            'default_template' => '{SEQ3}/BAST-PEMILOS/{BULAN_ROMAWI}/{TAHUN}',
            'group' => 'surat',
        ],
        self::DOC_PEMILOS_SK => [
            'enabled_key' => 'pemilos_sk_nomor_auto_enabled',
            'template_key' => 'pemilos_sk_nomor_template',
            'seq_key' => 'pemilos_sk_nomor_next_seq',
            'default_template' => '421.3/{SEQ3}/SK-OSIS/{BULAN_ROMAWI}/{TAHUN}',
            'group' => 'surat',
        ],
    ];

    /**
     * Daftar placeholder template yang didukung beserta contoh.
     *
     * @return array<string, string>
     */
    public static function availablePlaceholders(): array
    {
        return [
            '{SEQ}' => 'Nomor urut tanpa nol di depan (mis. 7)',
            '{SEQ2}' => 'Nomor urut 2 digit (mis. 07)',
            '{SEQ3}' => 'Nomor urut 3 digit (mis. 007)',
            '{SEQ4}' => 'Nomor urut 4 digit (mis. 0007)',
            '{BULAN}' => 'Bulan 2 digit angka (mis. 04)',
            '{BULAN_ROMAWI}' => 'Bulan angka Romawi (mis. IV)',
            '{TAHUN}' => 'Tahun 4 digit (mis. 2026)',
            '{TAHUN_2}' => 'Tahun 2 digit (mis. 26)',
        ];
    }

    public function toRomanMonth(int $month): string
    {
        return self::ROMAN_MONTHS[$month] ?? 'I';
    }

    public function defaultTemplate(string $docType): string
    {
        return $this->configFor($docType)['default_template'];
    }

    public function isEnabled(string $docType): bool
    {
        $cfg = $this->configFor($docType);

        return (bool) CbtSetting::get($cfg['enabled_key'], false);
    }

    public function getTemplate(string $docType): string
    {
        $cfg = $this->configFor($docType);
        $template = trim((string) CbtSetting::get($cfg['template_key'], $cfg['default_template']));

        return $template !== '' ? $template : $cfg['default_template'];
    }

    public function getNextSequence(string $docType): int
    {
        $cfg = $this->configFor($docType);
        $seq = (int) CbtSetting::get($cfg['seq_key'], 1);

        return max(1, $seq);
    }

    public function format(string $template, int $seq, ?Carbon $date = null): string
    {
        $date = $date ?? now();
        $seq = max(1, $seq);
        $trimmed = trim($template);

        if ($trimmed === '') {
            return '';
        }

        $replacements = [
            '{SEQ4}' => str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            '{SEQ3}' => str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            '{SEQ2}' => str_pad((string) $seq, 2, '0', STR_PAD_LEFT),
            '{SEQ}' => (string) $seq,
            '{BULAN_ROMAWI}' => $this->toRomanMonth((int) $date->format('n')),
            '{BULAN}' => $date->format('m'),
            '{TAHUN_2}' => $date->format('y'),
            '{TAHUN}' => $date->format('Y'),
        ];

        return strtr($trimmed, $replacements);
    }

    public function preview(
        string $docType,
        ?int $seqOverride = null,
        ?string $templateOverride = null,
        ?Carbon $date = null
    ): string {
        $template = $templateOverride !== null && trim($templateOverride) !== ''
            ? $templateOverride
            : $this->getTemplate($docType);
        $seq = $seqOverride !== null ? max(1, $seqOverride) : $this->getNextSequence($docType);

        return $this->format($template, $seq, $date);
    }

    public function suggest(string $docType, ?Carbon $date = null): string
    {
        if (! $this->isEnabled($docType)) {
            return '';
        }

        return $this->preview($docType, null, null, $date);
    }

    public function consumeNext(string $docType, ?Carbon $date = null): string
    {
        $cfg = $this->configFor($docType);

        return DB::transaction(function () use ($cfg, $date): string {
            $setting = CbtSetting::where('key', $cfg['seq_key'])->lockForUpdate()->first();
            $currentSeq = $setting ? max(1, (int) $setting->value) : 1;
            $template = trim((string) CbtSetting::get($cfg['template_key'], $cfg['default_template']));
            if ($template === '') {
                $template = $cfg['default_template'];
            }

            $generated = $this->format($template, $currentSeq, $date);

            CbtSetting::set($cfg['seq_key'], $currentSeq + 1, $cfg['group'], 'integer');

            return $generated;
        });
    }

    public function advanceIfMatches(string $docType, string $submittedNumber, ?Carbon $date = null): void
    {
        $submittedNumber = trim($submittedNumber);
        if ($submittedNumber === '' || ! $this->isEnabled($docType)) {
            return;
        }

        $cfg = $this->configFor($docType);

        DB::transaction(function () use ($cfg, $submittedNumber, $date): void {
            $setting = CbtSetting::where('key', $cfg['seq_key'])->lockForUpdate()->first();
            $currentSeq = $setting ? max(1, (int) $setting->value) : 1;
            $template = trim((string) CbtSetting::get($cfg['template_key'], $cfg['default_template']));
            if ($template === '') {
                $template = $cfg['default_template'];
            }

            $expected = $this->format($template, $currentSeq, $date);
            if ($submittedNumber === $expected) {
                CbtSetting::set($cfg['seq_key'], $currentSeq + 1, $cfg['group'], 'integer');
            }
        });
    }

    /**
     * @return array{enabled_key: string, template_key: string, seq_key: string, default_template: string, group: string}
     */
    private function configFor(string $docType): array
    {
        if (! isset(self::CONFIG[$docType])) {
            throw new InvalidArgumentException("Tipe dokumen nomor surat tidak dikenal: {$docType}");
        }

        return self::CONFIG[$docType];
    }
}
