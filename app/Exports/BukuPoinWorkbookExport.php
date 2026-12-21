<?php

namespace App\Exports;

use App\Models\CatatanPoinSiswa;
use App\Models\KolaborasiOrtu;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class BukuPoinWorkbookExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, CatatanPoinSiswa>  $records
     * @param  Collection<int, KolaborasiOrtu>  $kolaborasiList
     * @param  array<string, string>  $meta
     */
    public function __construct(
        private readonly Collection $records,
        private readonly Collection $kolaborasiList,
        private readonly array $meta,
    ) {}

    public function sheets(): array
    {
        $totalKasus = $this->records->count();
        $selesai = $this->records->where('status_restitusi', 'selesai')->count();
        $pantau = $this->records->where('status_restitusi', 'dalam_pemantauan')->count();
        $tindakLanjut = $this->records->where('status_restitusi', 'perlu_tindak_lanjut')->count();
        $totalKolab = $this->kolaborasiList->count();

        $sampulRows = [
            ['BUKU CATATAN PERILAKU, POIN & RESTITUSI SISWA'],
            ['Berbasis Disiplin Positif - Kurikulum Merdeka'],
            [''],
            ['IDENTITAS BUKU & SEKOLAH', ''],
            ['Nama Sekolah', $this->meta['school_name'] ?? '-'],
            ['Alamat Sekolah', $this->meta['school_address'] ?? '-'],
            ['Tahun Ajaran', $this->meta['academic_year'] ?? '-'],
            ['Semester', $this->meta['semester'] ?? '-'],
            ['Periode Rekap', $this->meta['periode'] ?? '-'],
            ['Kepala Sekolah', $this->meta['headmaster_name'] ?? '-'],
            ['NIP Kepala Sekolah', $this->meta['headmaster_nip'] ?? '-'],
            [''],
            ['RINGKASAN STATISTIK PENANGANAN', ''],
            ['Total Catatan Harian Tercatat', $totalKasus.' Kasus'],
            ['Status: Selesai / Terpantau Baik', $selesai.' Kasus'],
            ['Status: Dalam Pemantauan', $pantau.' Kasus'],
            ['Status: Perlu Tindak Lanjut', $tindakLanjut.' Kasus'],
            ['Total Sesi Kolaborasi Orang Tua', $totalKolab.' Sesi'],
        ];

        $panduanRows = [
            ['PRINSIP PENGISIAN & PANDUAN DISIPLIN POSITIF', '', ''],
            ['No', 'Prinsip Utama', 'Penjelasan & Praktik Terbaik'],
            [1, 'Fokus pada Solusi', 'Catat fakta perilaku secara objektif dan spesifik. Hindari memberi label negatif pada siswa.'],
            [2, 'Posisi Kontrol Manajer', 'Berperan sebagai pembimbing yang menuntun siswa memahami kesalahannya dan mencari jalan keluar.'],
            [3, 'Berbasis Keyakinan Kelas', 'Kaitkan setiap tindakan perbaikan dengan nilai kebajikan atau keyakinan kelas/sekolah.'],
            [4, 'Rahasia & Profesional', 'Dokumen pendampingan perkembangan karakter siswa, bukan untuk mempermalukan siswa.'],
            ['', '', ''],
            ['Tahap', 'Langkah Segitiga Restitusi', 'Contoh Kalimat Pertanyaan / Pernyataan Guru'],
            [1, 'Menstabilkan Identitas', 'Setiap orang pernah membuat kesalahan. Bapak/Ibu tidak mencari siapa yang salah, kita cari solusinya bersama.'],
            [2, 'Validasi Tindakan yang Salah', 'Kamu tentu punya alasan mengapa melakukan hal tersebut. Kebutuhan apa yang sedang kamu coba penuhi saat itu?'],
            [3, 'Menanyakan Keyakinan', 'Keyakinan kelas/sekolah mana yang belum kamu jalankan? Apa yang bisa kamu lakukan sekarang untuk memperbaiki keadaan?'],
        ];

        $rekapHeaders = [
            'No',
            'Hari / Tanggal',
            'Nama Siswa',
            'Kelas',
            'Jenis',
            'Kategori / Tingkat',
            'Deskripsi Kejadian (Fakta Objektif)',
            'Keyakinan Kelas/Sekolah yang Belum Terpenuhi',
            'Solusi / Komitmen / Bentuk Apresiasi',
            'Tindak Lanjut / Status',
            'Evaluasi / Arahan Pimpinan',
            'Paraf Siswa & Guru',
        ];
        $rekapRows = [$rekapHeaders];
        foreach ($this->records as $idx => $row) {
            $hariTanggal = $row->tanggal ? Carbon::parse($row->tanggal)->translatedFormat('l, d/m/Y') : '-';
            $deskripsi = trim($row->judul.($row->keterangan ? ' - '.$row->keterangan : ''));
            $isReward = $row->jenis === 'reward';
            $katTingkat = $isReward
                ? ($row->kategori_masalah ?: 'Sikap & Karakter')
                : ($row->kategori_masalah ?: 'Kedisiplinan').' - '.(CatatanPoinSiswa::TINGKAT_KASUS_OPTIONS[$row->tingkat_kasus] ?? 'Ringan');
            $rekapRows[] = [
                $idx + 1,
                $hariTanggal,
                $row->siswa?->name ?? '-',
                $row->kelas?->nama ?? '-',
                $isReward ? 'Apresiasi / Reward' : 'Pembinaan & Restitusi',
                $katTingkat,
                $deskripsi,
                $isReward ? '-' : ($row->keyakinan_kelas ?: '-'),
                $row->solusi_komitmen ?: '-',
                CatatanPoinSiswa::STATUS_RESTITUSI_OPTIONS[$row->status_restitusi] ?? 'Dalam Pemantauan',
                $row->evaluasi_pimpinan ?: '-',
                '',
            ];
        }

        $kolabHeaders = [
            'No',
            'Tanggal',
            'Nama Siswa',
            'Kelas',
            'Bentuk Komunikasi',
            'Poin Diskusi & Kesepakatan Bersama di Rumah',
            'Pencatat',
            'Tanda Tangan Orang Tua / Wali',
        ];
        $kolabRows = [$kolabHeaders];
        foreach ($this->kolaborasiList as $idx => $k) {
            $diskusi = trim($k->poin_diskusi.($k->kesepakatan ? ' | Kesepakatan: '.$k->kesepakatan : ''));
            $kolabRows[] = [
                $idx + 1,
                $k->tanggal ? Carbon::parse($k->tanggal)->format('d/m/Y') : '-',
                $k->siswa?->name ?? '-',
                $k->kelas?->nama ?? '-',
                KolaborasiOrtu::BENTUK_OPTIONS[$k->bentuk_komunikasi] ?? $k->bentuk_komunikasi,
                $diskusi,
                $k->pencatat?->name ?? '-',
                '',
            ];
        }

        return [
            new class($sampulRows, '1. Sampul & Identitas') implements FromArray, ShouldAutoSize, WithTitle
            {
                public function __construct(private readonly array $rows, private readonly string $title) {}

                public function array(): array
                {
                    return $this->rows;
                }

                public function title(): string
                {
                    return $this->title;
                }
            },
            new class($panduanRows, '2. Panduan Guru') implements FromArray, ShouldAutoSize, WithTitle
            {
                public function __construct(private readonly array $rows, private readonly string $title) {}

                public function array(): array
                {
                    return $this->rows;
                }

                public function title(): string
                {
                    return $this->title;
                }
            },
            new class($rekapRows, '3. Rekap Harian') implements FromArray, ShouldAutoSize, WithTitle
            {
                public function __construct(private readonly array $rows, private readonly string $title) {}

                public function array(): array
                {
                    return $this->rows;
                }

                public function title(): string
                {
                    return $this->title;
                }
            },
            new class($kolabRows, '4. Kolaborasi Ortu') implements FromArray, ShouldAutoSize, WithTitle
            {
                public function __construct(private readonly array $rows, private readonly string $title) {}

                public function array(): array
                {
                    return $this->rows;
                }

                public function title(): string
                {
                    return $this->title;
                }
            },
        ];
    }
}
