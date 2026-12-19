<?php

namespace App\Services;

use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Wacana;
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
        /** @var array<string, int> $wacanaCache */
        $wacanaCache = [];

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
            $paramConfig = is_array($item['param_config'] ?? null) ? $item['param_config'] : null;

            if (in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'matrik_benar_salah', 'mengurutkan', 'penjodohan', 'pg_kategori', 'klasifikasi'], true) && count($opsis) < 2) {
                $errors[] = "Soal #{$no}: Tipe {$tipe} minimal memiliki 2 butir opsi/pasangan/item.";

                continue;
            }

            if (in_array($tipe, ['pg_kategori', 'klasifikasi'], true) && count($paramConfig['categories'] ?? []) < 2) {
                $errors[] = "Soal #{$no}: Tipe {$tipe} wajib memiliki minimal 2 kategori.";

                continue;
            }

            if ($tipe === 'penjodohan_banyak') {
                $rightCount = count(array_filter($opsis, fn ($o) => ! (bool) ($o['is_benar'] ?? false)));
                $leftCount = count(array_filter($opsis, fn ($o) => (bool) ($o['is_benar'] ?? false)));
                if ($rightCount < 2 || $leftCount < 2) {
                    $errors[] = "Soal #{$no}: Menjodohkan Banyak Pasangan membutuhkan minimal 2 item kanan dan 2 premis kiri.";

                    continue;
                }
            }

            if ($tipe === 'isian_angka') {
                $normNum = str_replace([',', ' '], ['.', ''], trim((string) ($item['kunci_jawaban_singkat'] ?? '')));
                if ($normNum === '' || ! preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)$/', $normNum)) {
                    $errors[] = "Soal #{$no}: Kunci jawaban Isian Angka harus berupa angka yang valid.";

                    continue;
                }
            }

            try {
                DB::transaction(function () use ($guruId, $mataPelajaranId, $kategoriSoalId, $item, $tipe, $opsis, $paramConfig, $pertanyaan, $soalMediaRef, $mediaBinaries, &$wacanaCache) {
                    $wacanaId = null;
                    $wacanaUrutan = null;
                    $wacanaKonten = trim((string) ($item['wacana_konten'] ?? ''));

                    if ($wacanaKonten !== '') {
                        $wacanaJudul = trim((string) ($item['wacana_judul'] ?? '')) ?: 'Wacana Tanpa Judul';
                        $wacanaKey = (string) ($item['wacana_key'] ?? md5($wacanaJudul.'|'.$wacanaKonten));

                        if (! isset($wacanaCache[$wacanaKey])) {
                            $wacana = Wacana::create([
                                'guru_id' => $guruId,
                                'mata_pelajaran_id' => $mataPelajaranId,
                                'kategori_soal_id' => $kategoriSoalId,
                                'judul' => $wacanaJudul,
                                'konten' => $wacanaKonten,
                            ]);
                            $wacanaCache[$wacanaKey] = $wacana->id;
                        }

                        $wacanaId = $wacanaCache[$wacanaKey];
                        $wacanaUrutan = isset($item['wacana_urutan']) ? (int) $item['wacana_urutan'] : null;
                    }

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
                        'wacana_id' => $wacanaId,
                        'wacana_urutan' => $wacanaUrutan,
                        'tipe' => $tipe,
                        'param_config' => $paramConfig,
                        'pertanyaan' => $pertanyaan !== '' ? $pertanyaan : '(Lihat gambar)',
                        'poin' => max(0.01, (float) ($item['poin'] ?? 2.0)),
                        'kunci_jawaban_singkat' => in_array($tipe, ['isian_singkat', 'isian_angka', 'essay'], true)
                            ? (trim((string) ($item['kunci_jawaban_singkat'] ?? '')) ?: null)
                            : null,
                        'media_path' => $soalMediaPath,
                        'pembahasan' => trim((string) ($item['pembahasan'] ?? '')) ?: null,
                    ]);

                    $optionTypes = [
                        'pilihan_ganda',
                        'pilihan_ganda_kompleks',
                        'benar_salah',
                        'matrik_benar_salah',
                        'mengurutkan',
                        'penjodohan',
                        'penjodohan_banyak',
                        'pg_kategori',
                        'klasifikasi',
                    ];

                    if (in_array($tipe, $optionTypes, true)) {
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
                                'pair_teks' => isset($op['pair_teks']) && $op['pair_teks'] !== '' ? (string) $op['pair_teks'] : null,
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
