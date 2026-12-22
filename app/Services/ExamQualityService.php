<?php

namespace App\Services;

use App\Models\Soal;
use Illuminate\Support\Collection;

class ExamQualityService
{
    /**
     * Tipe soal yang wajib memiliki kunci jawaban atau opsi benar sebelum ujian diaktifkan.
     *
     * @var array<int, string>
     */
    private const KEY_REQUIRED_TYPES = [
        'pilihan_ganda',
        'pilihan_ganda_kompleks',
        'benar_salah',
        'isian_singkat',
        'isian_angka',
    ];

    /**
     * Analisis kualitas kumpulan soal berdasarkan daftar ID soal.
     *
     * @param  array<int, int>  $soalIds
     * @return array{missing_key: array<int, array{id: int, label: string}>, missing_poin: array<int, array{id: int, label: string}>, duplicates: array<int, string>}
     */
    public function analyzeSoalIds(array $soalIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $soalIds))));
        if ($ids === []) {
            return [
                'missing_key' => [],
                'missing_poin' => [],
                'duplicates' => [],
            ];
        }

        /** @var Collection<int, Soal> $soals */
        $soals = Soal::with('opsis:id,soal_id,is_benar,label')
            ->whereIn('id', $ids)
            ->get(['id', 'tipe', 'pertanyaan', 'poin', 'kunci_jawaban_singkat']);

        $byId = $soals->keyBy('id');
        $missingKey = [];
        $missingPoin = [];
        $seenTexts = [];
        $duplicates = [];

        foreach ($ids as $index => $id) {
            $soal = $byId->get($id);
            if (! $soal) {
                continue;
            }

            $no = $index + 1;
            $snippet = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $soal->pertanyaan)) ?? ''), 0, 60);
            $label = "No. {$no}: {$snippet}";

            if ((float) ($soal->poin ?? 0) <= 0) {
                $missingPoin[] = ['id' => $soal->id, 'label' => $label];
            }

            if (in_array($soal->tipe, self::KEY_REQUIRED_TYPES, true)) {
                $hasKey = false;
                if (in_array($soal->tipe, ['isian_singkat', 'isian_angka'], true)) {
                    $hasKey = trim((string) ($soal->kunci_jawaban_singkat ?? '')) !== '';
                } else {
                    $hasKey = $soal->opsis->contains(fn ($opsi) => (bool) $opsi->is_benar);
                }

                if (! $hasKey) {
                    $missingKey[] = ['id' => $soal->id, 'label' => $label];
                }
            }

            $normalizedText = mb_strtolower(trim(preg_replace('/\s+/', ' ', strip_tags((string) $soal->pertanyaan)) ?? ''));
            if ($normalizedText !== '') {
                if (isset($seenTexts[$normalizedText])) {
                    $duplicates[] = "No. {$seenTexts[$normalizedText]} & No. {$no}: {$snippet}";
                } else {
                    $seenTexts[$normalizedText] = $no;
                }
            }
        }

        return [
            'missing_key' => $missingKey,
            'missing_poin' => $missingPoin,
            'duplicates' => $duplicates,
        ];
    }
}
