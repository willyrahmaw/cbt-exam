<?php

namespace Tests\Unit;

use App\Services\NomorSuratService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class NomorSuratServiceTest extends TestCase
{
    public function test_formats_custom_templates_with_roman_months_and_sequences(): void
    {
        $service = new NomorSuratService;

        $april = Carbon::create(2026, 4, 15);
        $december = Carbon::create(2026, 12, 27);

        $this->assertSame(
            '421.3/007/SKL/IV/2026',
            $service->format('421.3/{SEQ3}/SKL/{BULAN_ROMAWI}/{TAHUN}', 7, $april)
        );
        $this->assertSame(
            '005/12/BK-SMP/XII/26',
            $service->format('005/{SEQ}/BK-SMP/{BULAN_ROMAWI}/{TAHUN_2}', 12, $december)
        );
        $this->assertSame(
            '0003/KP/04/2026',
            $service->format('{SEQ4}/KP/{BULAN}/{TAHUN}', 3, $april)
        );
    }

    public function test_converts_all_months_to_roman_numerals(): void
    {
        $service = new NomorSuratService;
        $expected = [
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

        foreach ($expected as $month => $roman) {
            $this->assertSame($roman, $service->toRomanMonth($month));
        }
    }
}
