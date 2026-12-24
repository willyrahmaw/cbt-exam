<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrestasiSiswa extends Model
{
    use HasFactory;

    public const KATEGORI_OPTIONS = [
        'OSN' => 'OSN (Olimpiade Sains Nasional)',
        'O2SN' => 'O2SN (Olimpiade Olahraga Siswa Nasional)',
        'FLSN' => 'FLSN (Festival Lomba Seni Nasional)',
        'FL2SN' => 'FL2SN (Festival & Lomba Seni Siswa Nasional)',
        'Luar Dinas' => 'Luar Dinas Pendidikan (Umum / Mandiri / Swasta)',
    ];

    public const TINGKAT_OPTIONS = [
        'Sekolah',
        'Kecamatan',
        'Kabupaten',
        'Provinsi',
        'Nasional',
        'Internasional',
    ];

    public const PENYELENGGARA_OPTIONS = [
        'dinas_pendidikan' => 'Dinas Pendidikan',
        'luar_dinas' => 'Di Luar Dinas Pendidikan',
    ];

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'pencatat_id',
        'catatan_poin_id',
        'tahun_pelajaran',
        'semester',
        'kategori_lomba',
        'penyelenggara_tipe',
        'nama_penyelenggara',
        'nama_lomba',
        'tingkat',
        'peringkat',
        'poin_apresiasi',
        'tanggal_lomba',
        'foto_path',
        'bukti_path',
        'catatan',
        'tampil_di_ortu',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lomba' => 'date',
            'tampil_di_ortu' => 'boolean',
            'poin_apresiasi' => 'integer',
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

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pencatat_id');
    }

    public function catatanPoin(): BelongsTo
    {
        return $this->belongsTo(CatatanPoinSiswa::class, 'catatan_poin_id');
    }
}
