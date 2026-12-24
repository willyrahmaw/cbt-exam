<?php

namespace App\Services;

use App\Models\CatatanPoinSiswa;
use App\Models\PrestasiSiswa;

class PrestasiPoinService
{
    /**
     * Poin dasar apresiasi berdasarkan tingkat kejuaraan.
     *
     * @var array<string, int>
     */
    private const BASE_POINTS_BY_TINGKAT = [
        'Sekolah' => 10,
        'Kecamatan' => 15,
        'Kabupaten' => 25,
        'Provinsi' => 40,
        'Nasional' => 60,
        'Internasional' => 80,
    ];

    /**
     * Hitung poin positif otomatis berdasarkan tingkat dan peringkat lomba.
     */
    public static function calculatePoints(string $tingkat, string $peringkat): int
    {
        $base = self::BASE_POINTS_BY_TINGKAT[$tingkat] ?? 10;
        $normalized = mb_strtolower(trim($peringkat));

        $multiplier = match (true) {
            str_contains($normalized, 'juara 1'),
            str_contains($normalized, 'juara i '),
            $normalized === 'juara i',
            str_contains($normalized, 'emas'),
            str_contains($normalized, 'gold'),
            str_contains($normalized, 'terbaik 1'),
            str_contains($normalized, 'champion') => 1.0,

            str_contains($normalized, 'juara 2'),
            str_contains($normalized, 'juara ii '),
            $normalized === 'juara ii',
            str_contains($normalized, 'perak'),
            str_contains($normalized, 'silver'),
            str_contains($normalized, 'terbaik 2'),
            str_contains($normalized, 'runner') => 0.8,

            str_contains($normalized, 'juara 3'),
            str_contains($normalized, 'juara iii'),
            str_contains($normalized, 'perunggu'),
            str_contains($normalized, 'bronze'),
            str_contains($normalized, 'terbaik 3') => 0.65,

            str_contains($normalized, 'harapan'),
            str_contains($normalized, 'favorit'),
            str_contains($normalized, 'terbaik'),
            str_contains($normalized, 'khusus') => 0.45,

            default => 0.3,
        };

        return max(5, (int) (round(($base * $multiplier) / 5) * 5));
    }

    /**
     * Sinkronisasi data prestasi ke CatatanPoinSiswa (reward/apresiasi).
     */
    public static function syncToBukuPoin(PrestasiSiswa $prestasi, int $pencatatId): CatatanPoinSiswa
    {
        $poin = self::calculatePoints($prestasi->tingkat, $prestasi->peringkat);
        $kategori = $prestasi->kategori_lomba === 'OSN' ? 'Prestasi Akademik' : 'Prestasi Non-Akademik';
        $judul = mb_substr("{$prestasi->peringkat} {$prestasi->nama_lomba} ({$prestasi->tingkat})", 0, 180);
        $keterangan = sprintf(
            'Otomatis dari Data Anak Berprestasi (%s) — Penyelenggara: %s.%s',
            $prestasi->kategori_lomba,
            $prestasi->nama_penyelenggara,
            $prestasi->catatan ? " Catatan: {$prestasi->catatan}" : ''
        );

        $payload = [
            'siswa_id' => $prestasi->siswa_id,
            'kelas_id' => $prestasi->kelas_id,
            'master_poin_id' => null,
            'jenis' => 'reward',
            'kategori_masalah' => $kategori,
            'tingkat_kasus' => 'ringan',
            'judul' => $judul,
            'poin' => $poin,
            'tanggal' => $prestasi->tanggal_lomba,
            'keterangan' => $keterangan,
            'keyakinan_kelas' => null,
            'alasan_validasi' => null,
            'solusi_komitmen' => 'Sertifikat / Piagam penghargaan',
            'langkah_pencegahan' => null,
            'status_restitusi' => 'selesai',
            'status' => 'aktif',
            'tampil_di_ortu' => (bool) $prestasi->tampil_di_ortu,
        ];

        $catatan = $prestasi->catatan_poin_id
            ? CatatanPoinSiswa::find($prestasi->catatan_poin_id)
            : null;

        if ($catatan) {
            $catatan->update($payload);
        } else {
            $catatan = CatatanPoinSiswa::create($payload + ['pencatat_id' => $pencatatId]);
        }

        $prestasi->forceFill([
            'catatan_poin_id' => $catatan->id,
            'poin_apresiasi' => $poin,
        ])->saveQuietly();

        return $catatan;
    }

    /**
     * Hapus catatan apresiasi yang tertaut saat prestasi dihapus atau sinkronisasi dimatikan.
     */
    public static function removeFromBukuPoin(PrestasiSiswa $prestasi): void
    {
        if ($prestasi->catatan_poin_id) {
            CatatanPoinSiswa::whereKey($prestasi->catatan_poin_id)->delete();
            $prestasi->forceFill([
                'catatan_poin_id' => null,
                'poin_apresiasi' => 0,
            ])->saveQuietly();
        }
    }
}
