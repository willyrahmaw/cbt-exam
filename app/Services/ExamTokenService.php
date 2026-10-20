<?php

namespace App\Services;

use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ExamTokenService
{
    /**
     * Kumpulan karakter alfanumerik yang mudah dibaca tanpa ambigu (tanpa 0, O, 1, I).
     */
    protected const CHARSET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /**
     * Generate string token acak dengan panjang tertentu (default 6 karakter).
     */
    public function generateToken(int $length = 6): string
    {
        $characters = self::CHARSET;
        $charLength = strlen($characters);
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= $characters[random_int(0, $charLength - 1)];
        }

        return $result;
    }

    /**
     * Generate token unik yang belum digunakan oleh ujian aktif lain dan berbeda dari exclude.
     */
    public function generateUniqueToken(?string $excludeToken = null, int $length = 6): string
    {
        $attempts = 0;
        $maxAttempts = 50;

        do {
            $token = $this->generateToken($length);
            $attempts++;

            if ($excludeToken !== null && $token === $excludeToken) {
                continue;
            }

            // Periksa apakah token sedang dipakai oleh ujian lain yang masih aktif
            $exists = Ujian::query()
                ->where('token', $token)
                ->where('is_active', true)
                ->where('waktu_selesai', '>=', Carbon::now())
                ->exists();

            if (! $exists) {
                return $token;
            }
        } while ($attempts < $maxAttempts);

        // Fallback jika terjadi kepadatan sangat tinggi
        return Str::upper(Str::random($length));
    }

    /**
     * Generate token baru untuk sebuah ujian dan langsung simpan ke database.
     */
    public function regenerateForUjian(Ujian $ujian): string
    {
        $newToken = $this->generateUniqueToken(excludeToken: $ujian->token);

        $ujian->update([
            'token' => $newToken,
        ]);

        return $newToken;
    }
}
