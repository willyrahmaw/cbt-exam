<?php

namespace App\Imports;

use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SoalsImport implements ToCollection, WithHeadingRow
{
    protected int $guruId;

    public array $errors = [];

    public int $importedCount = 0;

    public function __construct(int $guruId)
    {
        $this->guruId = $guruId;
    }

    public function collection(Collection $rows): void
    {
        $rowIndex = 2; // Baris 1 adalah header

        foreach ($rows as $row) {
            $data = [
                'mata_pelajaran_kode' => strtoupper(trim($row['mata_pelajaran_kode'] ?? $row['mapel'] ?? '')),
                'kategori' => trim($row['kategori'] ?? ''),
                'tipe' => strtolower(trim($row['tipe'] ?? 'pilihan_ganda')),
                'pertanyaan' => trim($row['pertanyaan'] ?? $row['soal'] ?? ''),
                'poin' => trim($row['poin'] ?? '1'),
                'opsi_a' => trim($row['opsi_a'] ?? ''),
                'opsi_b' => trim($row['opsi_b'] ?? ''),
                'opsi_c' => trim($row['opsi_c'] ?? ''),
                'opsi_d' => trim($row['opsi_d'] ?? ''),
                'opsi_e' => trim($row['opsi_e'] ?? ''),
                'kunci_jawaban' => trim($row['kunci_jawaban'] ?? $row['kunci'] ?? ''),
                'pembahasan' => trim($row['pembahasan'] ?? ''),
            ];

            // Abaikan baris kosong
            if (empty($data['mata_pelajaran_kode']) && empty($data['pertanyaan'])) {
                $rowIndex++;

                continue;
            }

            $validator = Validator::make($data, [
                'mata_pelajaran_kode' => ['required', 'string', 'exists:mata_pelajaran,kode'],
                'tipe' => ['required', 'in:pilihan_ganda,pilihan_ganda_kompleks,benar_salah,isian_singkat,essay,penjodohan'],
                'pertanyaan' => ['required', 'string'],
                'poin' => ['required', 'numeric', 'min:0.01'],
            ], [
                'mata_pelajaran_kode.required' => 'Kode mata pelajaran wajib diisi.',
                'mata_pelajaran_kode.exists' => "Mata pelajaran dengan kode {$data['mata_pelajaran_kode']} tidak ditemukan.",
                'tipe.in' => 'Tipe soal harus: pilihan_ganda, pilihan_ganda_kompleks, benar_salah, isian_singkat, penjodohan, atau essay.',
                'pertanyaan.required' => 'Teks pertanyaan soal wajib diisi.',
                'poin.numeric' => 'Bobot poin harus berupa angka.',
                'poin.min' => 'Bobot poin minimal 0.01.',
            ]);

            if ($validator->fails()) {
                $this->errors[] = [
                    'row' => $rowIndex,
                    'preview' => mb_strimwidth($data['pertanyaan'] ?: '(Tanpa teks)', 0, 40, '...'),
                    'errors' => $validator->errors()->all(),
                ];
                $rowIndex++;

                continue;
            }

            // Validasi spesifik per tipe soal
            if ($data['tipe'] === 'pilihan_ganda' && empty($data['kunci_jawaban'])) {
                $this->errors[] = [
                    'row' => $rowIndex,
                    'preview' => mb_strimwidth($data['pertanyaan'], 0, 40, '...'),
                    'errors' => ['Kunci jawaban pilihan ganda wajib diisi (misal: A, B, C, D, atau E).'],
                ];
                $rowIndex++;

                continue;
            }

            $mapel = MataPelajaran::where('kode', $data['mata_pelajaran_kode'])->first();

            // Tangani kategori soal jika ada
            $kategoriId = null;
            if (! empty($data['kategori'])) {
                $kategori = KategoriSoal::firstOrCreate(
                    [
                        'mata_pelajaran_id' => $mapel->id,
                        'guru_id' => $this->guruId,
                        'nama' => $data['kategori'],
                    ]
                );
                $kategoriId = $kategori->id;
            }

            // Simpan Soal
            $soal = Soal::create([
                'guru_id' => $this->guruId,
                'mata_pelajaran_id' => $mapel->id,
                'kategori_soal_id' => $kategoriId,
                'tipe' => $data['tipe'],
                'pertanyaan' => $data['pertanyaan'],
                'poin' => (float) $data['poin'],
                'kunci_jawaban_singkat' => in_array($data['tipe'], ['isian_singkat', 'essay']) ? $data['kunci_jawaban'] : null,
                'pembahasan' => $data['pembahasan'] ?: null,
            ]);

            // Simpan Opsi sesuai tipe
            if (in_array($data['tipe'], ['pilihan_ganda', 'pilihan_ganda_kompleks'])) {
                $keys = array_map('trim', explode(',', strtoupper($data['kunci_jawaban'])));
                $options = [
                    'A' => $data['opsi_a'],
                    'B' => $data['opsi_b'],
                    'C' => $data['opsi_c'],
                    'D' => $data['opsi_d'],
                    'E' => $data['opsi_e'],
                ];

                $urutan = 1;
                foreach ($options as $lbl => $teks) {
                    if (! empty($teks)) {
                        SoalOpsi::create([
                            'soal_id' => $soal->id,
                            'label' => $lbl,
                            'teks' => $teks,
                            'is_benar' => in_array($lbl, $keys, true),
                            'urutan' => $urutan++,
                        ]);
                    }
                }
            } elseif ($data['tipe'] === 'benar_salah') {
                $kunciLower = strtolower($data['kunci_jawaban']);
                $isBenarTrue = in_array($kunciLower, ['benar', 'true', 'b', '1']);

                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => 'Benar',
                    'teks' => ! empty($data['opsi_a']) ? $data['opsi_a'] : 'Benar',
                    'is_benar' => $isBenarTrue,
                    'urutan' => 1,
                ]);

                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => 'Salah',
                    'teks' => ! empty($data['opsi_b']) ? $data['opsi_b'] : 'Salah',
                    'is_benar' => ! $isBenarTrue,
                    'urutan' => 2,
                ]);
            } elseif ($data['tipe'] === 'penjodohan') {
                $rawSlots = [$data['opsi_a'], $data['opsi_b'], $data['opsi_c'], $data['opsi_d'], $data['opsi_e']];
                $pairNo = 1;
                $distractorNo = 1;
                $urutan = 1;

                foreach ($rawSlots as $slot) {
                    $slotText = trim((string) $slot);
                    if ($slotText === '') {
                        continue;
                    }

                    if (str_contains($slotText, '=>')) {
                        [$left, $right] = array_map('trim', explode('=>', $slotText, 2));
                        SoalOpsi::create([
                            'soal_id' => $soal->id,
                            'label' => (string) ($pairNo++),
                            'teks' => $left,
                            'pair_teks' => $right,
                            'is_benar' => true,
                            'urutan' => $urutan++,
                        ]);
                    } else {
                        SoalOpsi::create([
                            'soal_id' => $soal->id,
                            'label' => 'P'.($distractorNo++),
                            'teks' => '',
                            'pair_teks' => $slotText,
                            'is_benar' => false,
                            'urutan' => $urutan++,
                        ]);
                    }
                }
            }

            $this->importedCount++;
            $rowIndex++;
        }
    }
}
