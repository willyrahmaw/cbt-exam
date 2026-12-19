<?php

namespace App\Services;

use App\Models\HariLibur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar Hari Libur Nasional Indonesia (offline-first, tanpa ketergantungan API eksternal).
 * Prioritas lookup: Database `hari_libur` (dikelola Admin) -> Data SKB 2025–2027 -> Tanggal Tetap Tahunan.
 */
class IndonesianHolidayService
{
    /** @var array<string, string> Format: 'm-d' => Nama Libur */
    private const FIXED_HOLIDAYS = [
        '01-01' => 'Tahun Baru Masehi',
        '05-01' => 'Hari Buruh Internasional',
        '06-01' => 'Hari Lahir Pancasila',
        '08-17' => 'Hari Kemerdekaan Republik Indonesia',
        '12-25' => 'Hari Raya Natal',
    ];

    /** @var array<string, string> Format: 'Y-m-d' => Nama Libur */
    private const YEARLY_HOLIDAYS = [
        // 2025
        '2025-01-27' => 'Isra Mikraj Nabi Muhammad SAW',
        '2025-01-29' => 'Tahun Baru Imlek 2576 Kongzili',
        '2025-03-29' => 'Hari Suci Nyepi (Tahun Baru Saka 1947)',
        '2025-03-31' => 'Hari Raya Idul Fitri 1446 H',
        '2025-04-01' => 'Hari Raya Idul Fitri 1446 H',
        '2025-04-18' => 'Wafat Yesus Kristus',
        '2025-04-20' => 'Kebangkitan Yesus Kristus (Paskah)',
        '2025-05-12' => 'Hari Raya Waisak 2569 BE',
        '2025-05-29' => 'Kenaikan Yesus Kristus',
        '2025-06-06' => 'Hari Raya Idul Adha 1446 H',
        '2025-06-27' => 'Tahun Baru Islam 1447 H',
        '2025-09-05' => 'Maulid Nabi Muhammad SAW',

        // 2026
        '2026-01-16' => 'Isra Mikraj Nabi Muhammad SAW',
        '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
        '2026-03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
        '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
        '2026-03-22' => 'Hari Raya Idul Fitri 1447 H',
        '2026-04-03' => 'Wafat Yesus Kristus',
        '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
        '2026-05-14' => 'Kenaikan Yesus Kristus',
        '2026-05-27' => 'Hari Raya Idul Adha 1447 H',
        '2026-05-31' => 'Hari Raya Waisak 2570 BE',
        '2026-06-16' => 'Tahun Baru Islam 1448 H',
        '2026-08-25' => 'Maulid Nabi Muhammad SAW',

        // 2027
        '2027-01-05' => 'Isra Mikraj Nabi Muhammad SAW',
        '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
        '2027-03-09' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
        '2027-03-10' => 'Hari Raya Idul Fitri 1448 H',
        '2027-03-11' => 'Hari Raya Idul Fitri 1448 H',
        '2027-03-26' => 'Wafat Yesus Kristus',
        '2027-03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
        '2027-05-06' => 'Kenaikan Yesus Kristus',
        '2027-05-16' => 'Hari Raya Idul Adha 1448 H',
        '2027-05-20' => 'Hari Raya Waisak 2571 BE',
        '2027-06-06' => 'Tahun Baru Islam 1449 H',
        '2027-08-15' => 'Maulid Nabi Muhammad SAW',
    ];

    public function getHolidayName(string|Carbon $date): ?string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $fullKey = $carbon->format('Y-m-d');

        $customMap = $this->getCustomHolidayMap();
        if (array_key_exists($fullKey, $customMap)) {
            return $customMap[$fullKey];
        }

        if (isset(self::YEARLY_HOLIDAYS[$fullKey])) {
            return self::YEARLY_HOLIDAYS[$fullKey];
        }

        $monthDay = $carbon->format('m-d');
        if (isset(self::FIXED_HOLIDAYS[$monthDay])) {
            return self::FIXED_HOLIDAYS[$monthDay];
        }

        return null;
    }

    public function isHoliday(string|Carbon $date): bool
    {
        return $this->getHolidayName($date) !== null;
    }

    /**
     * @return array<string, string> Format: 'Y-m-d' => 'Nama Libur'
     */
    public function getCustomHolidayMap(): array
    {
        if (! Schema::hasTable('hari_libur')) {
            return [];
        }

        return Cache::remember(HariLibur::CACHE_KEY, now()->addHours(12), function (): array {
            $map = [];
            foreach (HariLibur::query()->where('is_active', true)->get(['tanggal', 'nama']) as $h) {
                /** @var HariLibur $h */
                $dateKey = $h->tanggal instanceof Carbon
                    ? $h->tanggal->format('Y-m-d')
                    : Carbon::parse((string) $h->tanggal)->format('Y-m-d');
                $map[$dateKey] = (string) $h->nama;
            }

            return $map;
        });
    }

    /**
     * Mengembalikan daftar hari libur bawaan untuk tahun tertentu (fixed + SKB bila tersedia).
     *
     * @return array<string, string>
     */
    public function getBuiltInHolidaysForYear(int $year): array
    {
        $list = [];
        foreach (self::FIXED_HOLIDAYS as $md => $nama) {
            $list["{$year}-{$md}"] = $nama;
        }
        foreach (self::YEARLY_HOLIDAYS as $ymd => $nama) {
            if (str_starts_with($ymd, "{$year}-")) {
                $list[$ymd] = $nama;
            }
        }
        ksort($list);

        return $list;
    }
}
