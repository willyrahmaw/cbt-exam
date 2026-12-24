<?php

namespace App\Services;

use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RolePermissionService
{
    private const CACHE_KEY = 'cbt.role_permissions.matrix.v2';

    public const ROLES = [
        'guru' => 'Guru Mapel',
        'wali_kelas' => 'Wali Kelas',
        'bk' => 'Guru BK (Bimbingan Konseling)',
        'sekretaris_akademik' => 'Sekretaris Akademik',
        'waka_akademik' => 'Waka Akademik & Kurikulum',
        'kesiswaan' => 'Waka Kesiswaan',
        'kepala_sekolah' => 'Kepala Sekolah',
        'pengawas' => 'Pengawas Ruang',
    ];

    public const MODULES = [
        // Asesmen & Ujian
        'bank_soal' => [
            'group' => 'Asesmen & Ujian',
            'label' => 'Bank Soal & Paket Soal',
            'desc' => 'Buat, lihat, edit, hapus butir soal, import Word/Excel, & kategori paket soal',
        ],
        'ujian' => [
            'group' => 'Asesmen & Ujian',
            'label' => 'Jadwal & Pengelolaan Ujian',
            'desc' => 'Kelola ujian reguler, ASAS, ASAT, Tryout, PTS, PAS, susulan & remedial',
        ],
        'monitoring_ujian' => [
            'group' => 'Asesmen & Ujian',
            'label' => 'Monitoring & Reset Ujian',
            'desc' => 'Pantau peserta live, reset login terkunci, & reset attempt ujian siswa',
        ],
        'koreksi_nilai' => [
            'group' => 'Asesmen & Ujian',
            'label' => 'Koreksi Essay & Buku Nilai',
            'desc' => 'Koreksi jawaban uraian, buku nilai per mapel, & analisis butir soal',
        ],
        'administrasi_ujian' => [
            'group' => 'Asesmen & Ujian',
            'label' => 'Administrasi Ujian',
            'desc' => 'Kartu login peserta, daftar hadir (dadir), berita acara, & naskah soal',
        ],

        // Akademik & Nilai
        'rekap_nilai' => [
            'group' => 'Akademik & Nilai',
            'label' => 'Rekap Nilai & Rapor (Sem 1–6)',
            'desc' => 'Rekap nilai murni, leger rapor, rapor semester 1–6, cetak F4 & export Excel',
        ],
        'nilai_ijazah' => [
            'group' => 'Akademik & Nilai',
            'label' => 'Nilai Ijazah & SKL',
            'desc' => 'Create = tarik NR/UT CBT, Read = lihat/cetak SKL, Update = edit/simpan nilai',
        ],
        'rapor_karakter' => [
            'group' => 'Akademik & Nilai',
            'label' => 'Rapor Karakter Siswa',
            'desc' => 'Rekap penilaian karakter & perkembangan sikap peserta didik',
        ],
        'naik_kelas' => [
            'group' => 'Akademik & Nilai',
            'label' => 'Kenaikan Kelas & Mutasi',
            'desc' => 'Proses kenaikan tingkat, perpindahan rombel, & kelulusan siswa',
        ],

        // Presensi, Kesiswaan & BK
        'daftar_hadir_mapel' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Daftar Hadir Mapel',
            'desc' => 'Presensi siswa per mata pelajaran & cetak buku kehadiran kelas',
        ],
        'agenda_harian' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Agenda Harian Mengajar',
            'desc' => 'Pencatatan jurnal materi & pelaksanaan mengajar harian guru',
        ],
        'absen_piket' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Absen Piket Harian',
            'desc' => 'Input & rekap kehadiran global harian (bulanan & semesteran e-Rapor)',
        ],
        'bk_konseling' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Bimbingan Konseling (BK)',
            'desc' => 'Catatan konseling siswa, arsip surat & cetak surat otomatis A4',
        ],
        'restitusi' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Catatan Restitusi & Apresiasi',
            'desc' => 'Buku catatan perilaku, segitiga restitusi, apresiasi/reward & kolaborasi ortu',
        ],
        'prestasi_siswa' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Data Anak Berprestasi',
            'desc' => 'Pendataan lomba OSN, O2SN, FLSN, FL2SN & lomba luar Dinas Pendidikan',
        ],
        'evaluasi_pimpinan' => [
            'group' => 'Presensi, Kesiswaan & BK',
            'label' => 'Evaluasi / Arahan Pimpinan',
            'desc' => 'Memberi catatan evaluasi/arahan pada laporan perilaku & restitusi',
        ],

        // Master Data & Sistem
        'data_master' => [
            'group' => 'Master Data & Sistem',
            'label' => 'Data Master & Pengguna',
            'desc' => 'Kelola akun pengguna, kelas, mapel, muatan lokal, SK mengajar & ruang ujian',
        ],
        'jadwal_piket' => [
            'group' => 'Master Data & Sistem',
            'label' => 'Jadwal Piket & Hari Libur',
            'desc' => 'Pengaturan jadwal piket guru Senin–Jumat & kalender hari libur nasional',
        ],
        'pengaturan_sistem' => [
            'group' => 'Master Data & Sistem',
            'label' => 'Pengaturan CBT & Kop Surat',
            'desc' => 'Identitas sekolah, kop surat dokumen cetak, logo & konfigurasi ujian',
        ],
        'audit_logs' => [
            'group' => 'Master Data & Sistem',
            'label' => 'Audit Trail',
            'desc' => 'Melihat riwayat perubahan sensitif & aktivitas pengguna',
        ],
        'backup_restore' => [
            'group' => 'Master Data & Sistem',
            'label' => 'Backup & Restore Database',
            'desc' => 'Buat cadangan database, download, restore & hapus arsip backup',
        ],
    ];

    /**
     * Matriks default yang selaras dengan perilaku aplikasi saat ini.
     *
     * @return array<string, array<string, array{create: bool, read: bool, update: bool, delete: bool}>>
     */
    public function defaults(): array
    {
        $none = ['create' => false, 'read' => false, 'update' => false, 'delete' => false];
        $r = ['create' => false, 'read' => true, 'update' => false, 'delete' => false];
        $ru = ['create' => false, 'read' => true, 'update' => true, 'delete' => false];
        $cru = ['create' => true, 'read' => true, 'update' => true, 'delete' => false];
        $crud = ['create' => true, 'read' => true, 'update' => true, 'delete' => true];

        $base = [];
        foreach (array_keys(self::MODULES) as $moduleKey) {
            $base[$moduleKey] = $none;
        }

        return [
            'guru' => array_replace($base, [
                'bank_soal' => $crud,
                'ujian' => $crud,
                'monitoring_ujian' => $ru,
                'koreksi_nilai' => $cru,
                'administrasi_ujian' => $r,
                'daftar_hadir_mapel' => $crud,
                'agenda_harian' => $crud,
                'absen_piket' => $r,
                'restitusi' => $crud,
            ]),
            'wali_kelas' => array_replace($base, [
                'administrasi_ujian' => $r,
                'rekap_nilai' => $r,
                'nilai_ijazah' => $r,
                'rapor_karakter' => $r,
                'absen_piket' => $r,
                'restitusi' => $crud,
                'prestasi_siswa' => $r,
            ]),
            'bk' => array_replace($base, [
                'absen_piket' => $r,
                'bk_konseling' => $crud,
                'restitusi' => $crud,
                'prestasi_siswa' => $crud,
            ]),
            'sekretaris_akademik' => array_replace($base, [
                'administrasi_ujian' => $r,
                'rekap_nilai' => $r,
                'nilai_ijazah' => $cru,
                'rapor_karakter' => $r,
                'prestasi_siswa' => $r,
            ]),
            'waka_akademik' => array_replace($base, [
                'administrasi_ujian' => $r,
                'rekap_nilai' => $r,
                'nilai_ijazah' => $cru,
                'rapor_karakter' => $r,
                'absen_piket' => $r,
                'restitusi' => $r,
                'prestasi_siswa' => $r,
            ]),
            'kesiswaan' => array_replace($base, [
                'rekap_nilai' => $r,
                'rapor_karakter' => $r,
                'absen_piket' => $cru,
                'bk_konseling' => $r,
                'restitusi' => $crud,
                'prestasi_siswa' => $crud,
                'evaluasi_pimpinan' => $cru,
            ]),
            'kepala_sekolah' => array_replace($base, [
                'rekap_nilai' => $r,
                'nilai_ijazah' => $r,
                'rapor_karakter' => $r,
                'absen_piket' => $r,
                'bk_konseling' => $r,
                'restitusi' => $r,
                'prestasi_siswa' => $r,
                'evaluasi_pimpinan' => $cru,
            ]),
            'pengawas' => array_replace($base, [
                'monitoring_ujian' => $ru,
                'administrasi_ujian' => $r,
            ]),
        ];
    }

    /**
     * @return array<string, array<string, array{create: bool, read: bool, update: bool, delete: bool}>>
     */
    public function getMatrix(): array
    {
        $defaults = $this->defaults();

        if (! Schema::hasTable('role_permissions')) {
            return $defaults;
        }

        $stored = Cache::remember(self::CACHE_KEY, 300, function () {
            $rows = RolePermission::all();
            $map = [];
            foreach ($rows as $row) {
                $map[$row->role_key][$row->module_key] = [
                    'create' => (bool) $row->can_create,
                    'read' => (bool) $row->can_read,
                    'update' => (bool) $row->can_update,
                    'delete' => (bool) $row->can_delete,
                ];
            }

            return $map;
        });

        foreach ($defaults as $roleKey => $modules) {
            foreach ($modules as $moduleKey => $perms) {
                if (isset($stored[$roleKey][$moduleKey])) {
                    $defaults[$roleKey][$moduleKey] = $stored[$roleKey][$moduleKey];
                }
            }
        }

        return $defaults;
    }

    /**
     * Cek apakah user memiliki izin CRUD pada modul tertentu (gabungan OR lintas multi-peran).
     */
    public function can(?User $user, string $moduleKey, string $action = 'read'): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $action = strtolower($action);
        if (! in_array($action, ['create', 'read', 'update', 'delete'], true)) {
            return false;
        }

        $matrix = $this->getMatrix();
        foreach ($user->effectiveRoleKeys() as $roleKey) {
            if (! empty($matrix[$roleKey][$moduleKey][$action])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, array{create?: bool, read?: bool, update?: bool, delete?: bool}>  $permissions
     */
    public function saveRolePermissions(string $roleKey, array $permissions): void
    {
        foreach (array_keys(self::MODULES) as $moduleKey) {
            $p = $permissions[$moduleKey] ?? [];
            RolePermission::updateOrCreate(
                [
                    'role_key' => $roleKey,
                    'module_key' => $moduleKey,
                ],
                [
                    'can_create' => ! empty($p['create']),
                    'can_read' => ! empty($p['read']),
                    'can_update' => ! empty($p['update']),
                    'can_delete' => ! empty($p['delete']),
                ]
            );
        }

        $this->invalidateCache();
    }

    public function resetRoleToDefault(string $roleKey): void
    {
        $defaults = $this->defaults()[$roleKey] ?? [];
        if ($defaults !== []) {
            $this->saveRolePermissions($roleKey, $defaults);
        }
    }

    public function seedDefaults(): void
    {
        foreach ($this->defaults() as $roleKey => $modules) {
            foreach ($modules as $moduleKey => $perms) {
                RolePermission::firstOrCreate(
                    [
                        'role_key' => $roleKey,
                        'module_key' => $moduleKey,
                    ],
                    [
                        'can_create' => $perms['create'],
                        'can_read' => $perms['read'],
                        'can_update' => $perms['update'],
                        'can_delete' => $perms['delete'],
                    ]
                );
            }
        }

        $this->invalidateCache();
    }

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
