<?php

namespace App\Services;

use App\Models\Soal;
use App\Models\SoalOpsi;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan hasil parsing soal (dari Import .docx maupun Copy-Paste Word)
 * secara transaksional beserta konversi gambar tertanam ke WebP.
 */
class SoalBulkImportService
{
    public function __construct(
        protected ImageOptimizerService $imageOptimizer
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, string>  $mediaBinaries
     * @return array{importedCount: int, errors: array<int, string>}
     */
    public function import(
        int $guruId,
        int $mataPelajaranId,
        ?int $kategoriSoalId,
        array $items,
        array $mediaBinaries = []
    ): array {
        $importedCount = 0;
        $errors = [];

        foreach ($items as $idx => $item) {
            $no = $item['nomor'] ?? ($idx + 1);
            $pertanyaan = trim((string) ($item['pertanyaan'] ?? ''));
            $soalMediaRef = $item['media_ref'] ?? null;

            if ($pertanyaan === '' && ($soalMediaRef === null || ! isset($mediaBinaries[$soalMediaRef]))) {
                $errors[] = "Soal #{$no}: Teks pertanyaan maupun gambar kosong.";

                continue;
            }

            $tipe = $item['tipe'] ?? 'pilihan_ganda';
            $opsis = $item['opsis'] ?? [];

            if (in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks'], true) && count($opsis) < 2) {
                $errors[] = "Soal #{$no}: Pilihan ganda minimal memiliki 2 opsi jawaban.";

                continue;
            }

            try {
                DB::transaction(function () use ($guruId, $mataPelajaranId, $kategoriSoalId, $item, $tipe, $opsis, $pertanyaan, $soalMediaRef, $mediaBinaries) {
                    $soalMediaPath = null;
                    if ($soalMediaRef !== null && isset($mediaBinaries[$soalMediaRef])) {
                        $soalMediaPath = $this->imageOptimizer->convertBinaryToWebp(
                            $mediaBinaries[$soalMediaRef],
                            'soal_images',
                            1200,
                            82,
                            'public'
                        );
                    }

                    $soal = Soal::create([
                        'guru_id' => $guruId,
                        'mata_pelajaran_id' => $mataPelajaranId,
                        'kategori_soal_id' => $kategoriSoalId,
                        'tipe' => $tipe,
                        'pertanyaan' => $pertanyaan !== '' ? $pertanyaan : '(Lihat gambar)',
                        'poin' => max(0.01, (float) ($item['poin'] ?? 2.0)),
                        'kunci_jawaban_singkat' => in_array($tipe, ['isian_singkat', 'essay'], true)
                            ? (trim((string) ($item['kunci_jawaban_singkat'] ?? '')) ?: null)
                            : null,
                        'media_path' => $soalMediaPath,
                        'pembahasan' => trim((string) ($item['pembahasan'] ?? '')) ?: null,
                    ]);

                    if (in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'], true)) {
                        $urutan = 1;
                        foreach ($opsis as $op) {
                            $optMediaPath = null;
                            $optMediaRef = $op['media_ref'] ?? null;
                            if ($optMediaRef !== null && isset($mediaBinaries[$optMediaRef])) {
                                $optMediaPath = $this->imageOptimizer->convertBinaryToWebp(
                                    $mediaBinaries[$optMediaRef],
                                    'soal_images',
                                    800,
                                    80,
                                    'public'
                                );
                            }

                            SoalOpsi::create([
                                'soal_id' => $soal->id,
                                'label' => $op['label'],
                                'teks' => (string) ($op['teks'] ?? ''),
                                'media_path' => $optMediaPath,
                                'is_benar' => (bool) ($op['is_benar'] ?? false),
                                'urutan' => $urutan++,
                            ]);
                        }
                    }
                });

                $importedCount++;
            } catch (\Throwable $e) {
                $errors[] = "Soal #{$no}: Gagal menyimpan ke database ({$e->getMessage()}).";
            }
        }

        return [
            'importedCount' => $importedCount,
            'errors' => $errors,
        ];
    }
}
