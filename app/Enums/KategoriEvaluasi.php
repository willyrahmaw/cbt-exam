<?php

namespace App\Enums;

enum KategoriEvaluasi: string
{
    case Asas = 'ASAS';
    case Asat = 'ASAT';
    case AsesmenLingkupMateri = 'ASESMEN LINGKUP MATERI';
    case UjianSekolah = 'UJIAN SEKOLAH';
    case Tryout = 'TRYOUT';
    case LainLain = 'LAIN-LAIN';

    /**
     * Daftar seluruh nilai string kategori evaluasi.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * Kategori ujian bersama / terpusat (ASAS, ASAT, Ujian Sekolah, Tryout).
     *
     * @return array<int, string>
     */
    public static function centralValues(): array
    {
        return [
            self::Asas->value,
            self::Asat->value,
            self::UjianSekolah->value,
            self::Tryout->value,
        ];
    }

    /**
     * Kategori ujian harian / privat guru.
     *
     * @return array<int, string>
     */
    public static function dailyValues(): array
    {
        return [
            self::AsesmenLingkupMateri->value,
            self::LainLain->value,
        ];
    }

    public static function isCentralValue(?string $value): bool
    {
        return in_array((string) $value, self::centralValues(), true);
    }
}
