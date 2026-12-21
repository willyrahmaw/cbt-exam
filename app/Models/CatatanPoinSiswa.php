<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatatanPoinSiswa extends Model
{
    protected $table = 'catatan_poin_siswa';

    public const STATUS_OPTIONS = [
        'aktif' => 'Aktif',
        'diproses_bk' => 'Diproses BK',
        'selesai' => 'Selesai',
    ];

    public const STATUS_RESTITUSI_OPTIONS = [
        'selesai' => 'Selesai',
        'dalam_pemantauan' => 'Dalam Pemantauan',
        'perlu_tindak_lanjut' => 'Perlu Tindak Lanjut',
    ];

    public const KATEGORI_MASALAH_OPTIONS = [
        'Kedisiplinan' => 'Kedisiplinan',
        'Kerapian' => 'Kerapian',
        'Kehadiran' => 'Kehadiran',
        'Sikap & Etika' => 'Sikap & Etika',
        'Akademik' => 'Akademik',
        'Keamanan & Ketertiban' => 'Keamanan & Ketertiban',
    ];

    public const KATEGORI_REWARD_OPTIONS = [
        'Prestasi Akademik' => 'Prestasi Akademik',
        'Prestasi Non-Akademik' => 'Prestasi Non-Akademik',
        'Sikap & Karakter' => 'Sikap & Karakter',
        'Kepedulian & Sosial' => 'Kepedulian & Sosial',
        'Kedisiplinan Positif' => 'Kedisiplinan Positif',
    ];

    public const BENTUK_APRESIASI_OPTIONS = [
        'Pujian / Apresiasi langsung' => 'Pujian / Apresiasi langsung',
        'Sertifikat / Piagam penghargaan' => 'Sertifikat / Piagam penghargaan',
        'Diinformasikan ke Orang Tua / Wali' => 'Diinformasikan ke Orang Tua / Wali',
        'Direkomendasikan sebagai Siswa Teladan' => 'Direkomendasikan sebagai Siswa Teladan',
    ];

    /**
     * Daftar cepat perilaku positif / apresiasi (tanpa poin).
     *
     * @var array<string, array<int, string>>
     */
    public const REWARD_PRESETS = [
        'Prestasi Akademik' => [
            'Menjadi tutor sebaya membantu teman belajar',
            'Meraih nilai / capaian belajar terbaik di kelas',
            'Aktif bertanya dan berkontribusi dalam diskusi kelas',
        ],
        'Prestasi Non-Akademik' => [
            'Juara lomba tingkat sekolah / kecamatan',
            'Juara lomba tingkat kabupaten / provinsi / nasional',
            'Aktif memimpin kegiatan ekstrakurikuler / OSIS',
        ],
        'Sikap & Karakter' => [
            'Mengembalikan barang temuan dengan jujur',
            'Menunjukkan sikap sopan santun dan teladan',
            'Berani mengakui kesalahan dan memperbaikinya secara positif',
        ],
        'Kepedulian & Sosial' => [
            'Membantu guru / kegiatan sekolah secara aktif',
            'Membantu teman yang sedang mengalami kesulitan',
            'Aktif menjaga kebersihan dan kerapian lingkungan kelas',
        ],
        'Kedisiplinan Positif' => [
            'Kehadiran penuh tanpa alpa dalam 1 bulan',
            'Selalu datang tepat waktu dan siap belajar',
            'Konsisten mengumpulkan tugas tepat waktu',
        ],
    ];

    public const TINGKAT_KASUS_OPTIONS = [
        'ringan' => 'Ringan',
        'sedang' => 'Sedang',
        'berat' => 'Berat',
    ];

    /**
     * Daftar cepat kejadian per kategori (tanpa sistem poin).
     *
     * @var array<string, array<int, array{label: string, tingkat: string}>>
     */
    public const MASALAH_PRESETS = [
        'Kedisiplinan' => [
            ['label' => 'Terlambat masuk sekolah / kelas', 'tingkat' => 'ringan'],
            ['label' => 'Tidak memperhatikan / bermain saat KBM', 'tingkat' => 'ringan'],
            ['label' => 'Menggunakan HP tanpa izin saat KBM', 'tingkat' => 'sedang'],
            ['label' => 'Keluar lingkungan sekolah tanpa izin', 'tingkat' => 'sedang'],
        ],
        'Kerapian' => [
            ['label' => 'Atribut / seragam tidak lengkap', 'tingkat' => 'ringan'],
            ['label' => 'Rambut / penampilan tidak sesuai tata tertib', 'tingkat' => 'ringan'],
        ],
        'Kehadiran' => [
            ['label' => 'Terlambat kembali setelah jam istirahat', 'tingkat' => 'ringan'],
            ['label' => 'Membolos jam pelajaran', 'tingkat' => 'sedang'],
            ['label' => 'Tidak masuk tanpa keterangan (Alpa berulang)', 'tingkat' => 'sedang'],
        ],
        'Sikap & Etika' => [
            ['label' => 'Gaduh di kelas / mengganggu teman belajar', 'tingkat' => 'ringan'],
            ['label' => 'Berkata tidak sopan kepada guru / teman', 'tingkat' => 'sedang'],
            ['label' => 'Kasus sikap berulang berat / butuh panggilan orang tua', 'tingkat' => 'berat'],
        ],
        'Akademik' => [
            ['label' => 'Tidak membawa buku / alat belajar', 'tingkat' => 'ringan'],
            ['label' => 'Tidak mengerjakan tugas / PR', 'tingkat' => 'ringan'],
            ['label' => 'Menyontek / pelanggaran kejujuran akademik', 'tingkat' => 'sedang'],
        ],
        'Keamanan & Ketertiban' => [
            ['label' => 'Merusak fasilitas kelas ringan', 'tingkat' => 'sedang'],
            ['label' => 'Perkelahian / kekerasan fisik', 'tingkat' => 'berat'],
            ['label' => 'Perundungan (bullying)', 'tingkat' => 'berat'],
            ['label' => 'Merokok / membawa barang terlarang di sekolah', 'tingkat' => 'berat'],
        ],
    ];

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'master_poin_id',
        'pencatat_id',
        'catatan_bk_id',
        'jenis',
        'kategori_masalah',
        'tingkat_kasus',
        'judul',
        'poin',
        'tanggal',
        'keterangan',
        'keyakinan_kelas',
        'alasan_validasi',
        'solusi_komitmen',
        'langkah_pencegahan',
        'status_restitusi',
        'evaluasi_pimpinan',
        'evaluasi_by',
        'evaluasi_at',
        'status',
        'tampil_di_ortu',
    ];

    protected function casts(): array
    {
        return [
            'poin' => 'integer',
            'tanggal' => 'date',
            'evaluasi_at' => 'datetime',
            'tampil_di_ortu' => 'boolean',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function masterPoin(): BelongsTo
    {
        return $this->belongsTo(MasterPoinSiswa::class, 'master_poin_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pencatat_id');
    }

    public function catatanBk(): BelongsTo
    {
        return $this->belongsTo(CatatanBk::class, 'catatan_bk_id');
    }

    public function kolaborasiOrtus(): HasMany
    {
        return $this->hasMany(KolaborasiOrtu::class, 'catatan_poin_id');
    }

    public function evaluasiBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluasi_by');
    }

    /**
     * Daftar tingkat kasus yang boleh diisi oleh pengguna berdasarkan perannya.
     *
     * @return array<int, string>
     */
    public static function allowedTingkatKasus(?User $user, ?int $kelasId = null): array
    {
        if (! $user) {
            return [];
        }

        if ($user->role === 'kepala_sekolah') {
            return [];
        }

        if ($user->isAdmin() || $user->isKesiswaan() || $user->isBk()) {
            return ['ringan', 'sedang', 'berat'];
        }

        if ($user->isWaliKelas()) {
            if ($kelasId === null || $user->waliKelasOf()->where('id', $kelasId)->exists() || $user->role === 'wali_kelas') {
                return ['ringan', 'sedang'];
            }

            return ['ringan'];
        }

        if ($user->role === 'guru') {
            return ['ringan'];
        }

        return [];
    }

    /**
     * Ambil ambang batas peringatan SP yang dikonfigurasi Admin.
     *
     * @return array{sp1: int, sp2: int, sp3: int}
     */
    public static function thresholds(): array
    {
        return [
            'sp1' => max(1, (int) CbtSetting::get('poin_threshold_sp1', 25)),
            'sp2' => max(2, (int) CbtSetting::get('poin_threshold_sp2', 50)),
            'sp3' => max(3, (int) CbtSetting::get('poin_threshold_sp3', 75)),
        ];
    }

    /**
     * Tentukan level peringatan berdasarkan total poin pelanggaran siswa.
     *
     * @param  array{sp1: int, sp2: int, sp3: int}|null  $thresholds
     * @return array{level: string, label: string, color: string}
     */
    public static function resolveWarningLevel(int $totalPelanggaran, ?array $thresholds = null): array
    {
        $t = $thresholds ?? static::thresholds();

        if ($totalPelanggaran >= $t['sp3']) {
            return ['level' => 'SP 3', 'label' => 'SP 3 / Panggilan Orang Tua', 'color' => 'rose'];
        }

        if ($totalPelanggaran >= $t['sp2']) {
            return ['level' => 'SP 2', 'label' => 'SP 2 / Pembinaan Orang Tua', 'color' => 'orange'];
        }

        if ($totalPelanggaran >= $t['sp1']) {
            return ['level' => 'SP 1', 'label' => 'Perhatian / SP 1', 'color' => 'amber'];
        }

        return ['level' => 'aman', 'label' => 'Aman', 'color' => 'emerald'];
    }
}
