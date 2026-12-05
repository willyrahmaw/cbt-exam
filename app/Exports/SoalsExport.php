<?php

namespace App\Exports;

use App\Models\Soal;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SoalsExport implements FromCollection, WithHeadings
{
    protected int $guruId;

    protected ?int $mataPelajaranId;

    protected ?int $kategoriId;

    public function __construct(int $guruId, ?int $mataPelajaranId = null, ?int $kategoriId = null)
    {
        $this->guruId = $guruId;
        $this->mataPelajaranId = $mataPelajaranId;
        $this->kategoriId = $kategoriId;
    }

    public function headings(): array
    {
        return [
            'mata_pelajaran_kode',
            'kategori',
            'tipe',
            'pertanyaan',
            'poin',
            'opsi_a',
            'opsi_b',
            'opsi_c',
            'opsi_d',
            'opsi_e',
            'kunci_jawaban',
            'pembahasan',
        ];
    }

    public function collection(): Collection
    {
        $soals = Soal::with(['mataPelajaran', 'kategoriSoal', 'opsis'])
            ->where('guru_id', $this->guruId)
            ->when($this->mataPelajaranId, fn ($q) => $q->where('mata_pelajaran_id', $this->mataPelajaranId))
            ->when($this->kategoriId, fn ($q) => $q->where('kategori_soal_id', $this->kategoriId))
            ->get();

        return $soals->map(function ($soal) {
            $opsisByLabel = $soal->opsis->keyBy('label');

            // Format kunci jawaban
            $kunci = '';
            if ($soal->tipe === 'pilihan_ganda') {
                $benar = $soal->opsis->firstWhere('is_benar', true);
                $kunci = $benar ? $benar->label : '';
            } elseif ($soal->tipe === 'pilihan_ganda_kompleks') {
                $kunci = $soal->opsis->where('is_benar', true)->pluck('label')->implode(',');
            } elseif ($soal->tipe === 'benar_salah') {
                $benar = $soal->opsis->firstWhere('is_benar', true);
                $kunci = $benar ? $benar->label : '';
            } elseif ($soal->tipe === 'isian_singkat') {
                $kunci = $soal->kunci_jawaban_singkat ?? '';
            } elseif ($soal->tipe === 'penjodohan') {
                $kunci = $soal->opsis
                    ->where('is_benar', true)
                    ->map(fn ($o) => "{$o->label}: {$o->teks} => {$o->pair_teks}")
                    ->implode(' | ');
            }

            if ($soal->tipe === 'penjodohan') {
                $ops = $soal->opsis->values();
                $formatMatch = function ($idx) use ($ops) {
                    $o = $ops->get($idx);
                    if (! $o) {
                        return '';
                    }

                    return $o->is_benar ? "{$o->teks} => {$o->pair_teks}" : (string) $o->pair_teks;
                };

                return [
                    'mata_pelajaran_kode' => $soal->mataPelajaran->kode,
                    'kategori' => $soal->kategoriSoal?->nama ?? '',
                    'tipe' => $soal->tipe,
                    'pertanyaan' => $soal->pertanyaan,
                    'poin' => (float) $soal->poin,
                    'opsi_a' => $formatMatch(0),
                    'opsi_b' => $formatMatch(1),
                    'opsi_c' => $formatMatch(2),
                    'opsi_d' => $formatMatch(3),
                    'opsi_e' => $formatMatch(4),
                    'kunci_jawaban' => $kunci,
                    'pembahasan' => $soal->pembahasan ?? '',
                ];
            }

            return [
                'mata_pelajaran_kode' => $soal->mataPelajaran->kode,
                'kategori' => $soal->kategoriSoal?->nama ?? '',
                'tipe' => $soal->tipe,
                'pertanyaan' => $soal->pertanyaan,
                'poin' => (float) $soal->poin,
                'opsi_a' => $opsisByLabel->get('A')?->teks ?? '',
                'opsi_b' => $opsisByLabel->get('B')?->teks ?? '',
                'opsi_c' => $opsisByLabel->get('C')?->teks ?? '',
                'opsi_d' => $opsisByLabel->get('D')?->teks ?? '',
                'opsi_e' => $opsisByLabel->get('E')?->teks ?? '',
                'kunci_jawaban' => $kunci,
                'pembahasan' => $soal->pembahasan ?? '',
            ];
        });
    }
}
