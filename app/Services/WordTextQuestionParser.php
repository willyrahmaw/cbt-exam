<?php

namespace App\Services;

/**
 * Parser teks soal hasil copy-paste dari Microsoft Word / Google Docs / clipboard.
 * Mendukung Pilihan Ganda, PG Kompleks, Benar/Salah, Isian Singkat, dan Essay.
 */
class WordTextQuestionParser
{
    /**
     * Parse teks mentah yang berisi satu atau banyak butir soal.
     *
     * @param  array<int, array<int, string>>  $paragraphMediaMap  Opsional: peta index-baris => array kunci media
     * @return array{items: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    public function parse(string $rawText, float $defaultPoin = 2.0, array $paragraphMediaMap = []): array
    {
        $normalized = $this->normalizeText($rawText);
        if (trim($normalized) === '') {
            return ['items' => [], 'errors' => ['Teks soal masih kosong.']];
        }

        $lines = explode("\n", $normalized);
        $blocks = $this->splitIntoQuestionBlocks($lines, $paragraphMediaMap);

        $items = [];
        $errors = [];

        foreach ($blocks as $idx => $block) {
            if ($this->isInstructionHeaderBlock($block['lines'])) {
                continue;
            }

            $parsed = $this->parseSingleBlock($block['lines'], $block['media'], $defaultPoin, count($items) + 1);
            if ($parsed !== null) {
                $items[] = $parsed;
            }
        }

        if (empty($items)) {
            $errors[] = 'Tidak ditemukan pola soal yang valid. Pastikan format soal jelas (misal: "1. Pertanyaan..." dan opsi "A. ...").';
        }

        return ['items' => $items, 'errors' => $errors];
    }

    /**
     * Parse tepat satu blok soal (untuk fitur Smart Paste di Editor Soal tunggal).
     *
     * @return array<string, mixed>|null
     */
    public function parseSingle(string $rawText, float $defaultPoin = 2.0): ?array
    {
        $normalized = $this->normalizeText($rawText);
        if (trim($normalized) === '') {
            return null;
        }

        $lines = explode("\n", $normalized);

        return $this->parseSingleBlock($lines, [], $defaultPoin, 1);
    }

    protected function isInstructionHeaderBlock(array $lines): bool
    {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            return (bool) preg_match('/^(?:TEMPLATE\s+(?:SOAL|IMPORT)|PETUNJUK\s+(?:PENGISIAN|PENGGUNAAN|SINGKAT))/iu', $trimmed);
        }

        return false;
    }

    protected function normalizeText(string $text): string
    {
        // Normalisasi line endings dan spasi non-breaking khas copy-paste Word
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace(["\u{00A0}", "\u{200B}"], [' ', ''], $text);

        return trim($text);
    }

    /**
     * Pecah baris teks menjadi blok-blok soal terpisah sambil menjaga daftar bernomor di dalam batang soal.
     *
     * @param  array<int, string>  $lines
     * @param  array<int, array<int, string>>  $paragraphMediaMap
     * @return array<int, array{lines: array<int, string>, media: array<int, array<int, string>>}>
     */
    protected function splitIntoQuestionBlocks(array $lines, array $paragraphMediaMap): array
    {
        $blocks = [];
        $currentLines = [];
        $currentMedia = [];
        $hasOptionsOrFooter = false;
        $prevWasBlank = true;

        foreach ($lines as $lineIdx => $line) {
            $trimmed = trim($line);
            $lineMedia = $paragraphMediaMap[$lineIdx] ?? [];

            // Pemisah eksplisit "---" atau "==="
            if (preg_match('/^[-=]{3,}$/', $trimmed)) {
                if (! empty($currentLines)) {
                    $blocks[] = ['lines' => $currentLines, 'media' => $currentMedia];
                    $currentLines = [];
                    $currentMedia = [];
                    $hasOptionsOrFooter = false;
                }
                $prevWasBlank = true;

                continue;
            }

            $isExplicitSoalHeader = (bool) preg_match('/^(?:soal|no\.?)\s*\d+\s*[:\.\)]\s*/i', $trimmed);
            $isNumberedStart = (bool) preg_match('/^\d{1,3}\s*[\.\)]\s+\S/u', $trimmed);

            $shouldStartNewBlock = false;
            if (! empty($currentLines)) {
                if ($isExplicitSoalHeader) {
                    $shouldStartNewBlock = true;
                } elseif ($isNumberedStart && ($hasOptionsOrFooter || $prevWasBlank)) {
                    $shouldStartNewBlock = true;
                }
            }

            if ($shouldStartNewBlock) {
                $blocks[] = ['lines' => $currentLines, 'media' => $currentMedia];
                $currentLines = [];
                $currentMedia = [];
                $hasOptionsOrFooter = false;
            }

            // Deteksi apakah kita sudah memasuki area opsi atau metadata akhir soal
            if (preg_match('/^(?:[A-Ha-h][\.\)]|\([A-Ha-h]\))\s+/u', $trimmed)
                || preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|pembahasan|solusi|poin|bobot|skor|tipe)\s*[:=]/i', $trimmed)) {
                $hasOptionsOrFooter = true;
            }

            $localIdx = count($currentLines);
            $currentLines[] = $line;
            if (! empty($lineMedia)) {
                $currentMedia[$localIdx] = $lineMedia;
            }

            $prevWasBlank = ($trimmed === '');
        }

        if (! empty($currentLines)) {
            $blocks[] = ['lines' => $currentLines, 'media' => $currentMedia];
        }

        return $blocks;
    }

    /**
     * @param  array<int, string>  $lines
     * @param  array<int, array<int, string>>  $mediaByLine
     * @return array<string, mixed>|null
     */
    protected function parseSingleBlock(array $lines, array $mediaByLine, float $defaultPoin, int $fallbackNumber): ?array
    {
        $stemLines = [];
        $stemMedia = [];
        $options = []; // label => ['label' => 'A', 'teks_lines' => [], 'media' => []]
        $currentOption = null;
        $inPembahasan = false;
        $pembahasanLines = [];

        $kunciRaw = '';
        $tipeExplicit = '';
        $poin = $defaultPoin;
        $nomor = $fallbackNumber;

        foreach ($lines as $idx => $rawLine) {
            $line = rtrim($rawLine);
            $trimmed = trim($line);
            $lineMedia = $mediaByLine[$idx] ?? [];

            if ($trimmed === '' && empty($lineMedia)) {
                if ($inPembahasan && ! empty($pembahasanLines)) {
                    $pembahasanLines[] = '';
                } elseif ($currentOption === null && ! empty($stemLines)) {
                    $stemLines[] = '';
                }

                continue;
            }

            // Baris pertama mungkin diawali nomor soal "1. " atau "Soal 1:"
            if (empty($stemLines) && $currentOption === null && ! $inPembahasan) {
                if (preg_match('/^(?:(?:soal|no\.?)\s*)?(\d{1,3})\s*[:\.\)]\s*(.*)$/iu', $trimmed, $m)) {
                    $nomor = (int) $m[1];
                    $trimmed = trim($m[2]);
                    $line = $trimmed;
                }
            }

            // Metadata: Kunci / Jawaban
            if (preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban(?:\s+benar)?)\s*[:=]\s*(.*)$/iu', $trimmed, $m)) {
                $kunciRaw = trim($m[1]);
                $currentOption = null;
                $inPembahasan = false;

                continue;
            }

            // Metadata: Tipe
            if (preg_match('/^(?:tipe(?:\s+soal)?)\s*[:=]\s*(.*)$/iu', $trimmed, $m)) {
                $tipeExplicit = strtolower(trim($m[1]));
                $currentOption = null;
                $inPembahasan = false;

                continue;
            }

            // Metadata: Poin / Bobot / Skor
            if (preg_match('/^(?:poin|bobot|skor)\s*[:=]\s*([0-9]+(?:[\.,][0-9]+)?)/iu', $trimmed, $m)) {
                $parsedPoin = (float) str_replace(',', '.', $m[1]);
                if ($parsedPoin > 0) {
                    $poin = $parsedPoin;
                }
                $currentOption = null;
                $inPembahasan = false;

                continue;
            }

            // Metadata: Pembahasan / Solusi
            if (preg_match('/^(?:pembahasan|solusi|penjelasan)\s*[:=]\s*(.*)$/iu', $trimmed, $m)) {
                $inPembahasan = true;
                $currentOption = null;
                if (trim($m[1]) !== '') {
                    $pembahasanLines[] = trim($m[1]);
                }

                continue;
            }

            // Cek jika ada opsi inline dipisah tab atau spasi lebar, misal: "A. Satu    B. Dua"
            if (! $inPembahasan && $this->tryParseInlineOptions($trimmed, $options)) {
                $currentOption = array_key_last($options);
                if (! empty($lineMedia) && $currentOption !== null) {
                    $options[$currentOption]['media'] = array_merge($options[$currentOption]['media'], $lineMedia);
                }

                continue;
            }

            // Cek awal baris opsi tunggal: "A. Teks", "a) Teks", "(A) Teks", "*A. Teks" (tanda * = kunci!)
            if (! $inPembahasan && preg_match('/^(\*)?\s*(?:\(?([A-Ha-h])\)?[\.\)])\s*(.*)$/u', $trimmed, $m)) {
                $isStarred = ! empty($m[1]);
                $label = strtoupper($m[2]);
                $optText = trim($m[3]);

                // Support tanda centang/kunci di akhir atau awal teks jika ada
                if ($isStarred) {
                    $kunciRaw = $kunciRaw !== '' ? ($kunciRaw.','.$label) : $label;
                }

                if (! isset($options[$label])) {
                    $options[$label] = [
                        'label' => $label,
                        'teks_lines' => [],
                        'media' => [],
                    ];
                }
                if ($optText !== '') {
                    $options[$label]['teks_lines'][] = $optText;
                }
                if (! empty($lineMedia)) {
                    $options[$label]['media'] = array_merge($options[$label]['media'], $lineMedia);
                }
                $currentOption = $label;

                continue;
            }

            // Lanjutan baris saat ini
            if ($inPembahasan) {
                $pembahasanLines[] = $trimmed;
            } elseif ($currentOption !== null) {
                if ($trimmed !== '') {
                    $options[$currentOption]['teks_lines'][] = $trimmed;
                }
                if (! empty($lineMedia)) {
                    $options[$currentOption]['media'] = array_merge($options[$currentOption]['media'], $lineMedia);
                }
            } else {
                if ($trimmed !== '') {
                    $stemLines[] = $trimmed;
                }
                if (! empty($lineMedia)) {
                    $stemMedia = array_merge($stemMedia, $lineMedia);
                }
            }
        }

        $pertanyaan = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $stemLines)) ?? '');
        $pembahasan = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $pembahasanLines)) ?? '');

        if ($pertanyaan === '' && empty($stemMedia) && empty($options)) {
            return null;
        }

        return $this->finalizeQuestionItem([
            'nomor' => $nomor,
            'tipe_explicit' => $tipeExplicit,
            'pertanyaan' => $pertanyaan,
            'poin' => $poin,
            'options' => $options,
            'kunci_raw' => $kunciRaw,
            'pembahasan' => $pembahasan,
            'media' => $stemMedia[0] ?? null,
        ]);
    }

    /**
     * Tangkap opsi sebaris seperti "A. Satu   B. Dua   C. Tiga" dari dokumen Word multi-kolom.
     *
     * @param  array<string, array<string, mixed>>  $options
     */
    protected function tryParseInlineOptions(string $trimmed, array &$options): bool
    {
        $pattern = '/(?:^|\t|\s{2,})(\*)?\(?([A-Ha-h])\)?[\.\)]\s+/u';
        if (preg_match_all($pattern, $trimmed, $matches, PREG_OFFSET_CAPTURE) < 2) {
            return false;
        }

        // Pastikan kecocokan pertama berada di awal baris
        if ($matches[0][0][1] !== 0) {
            return false;
        }

        $count = count($matches[0]);
        for ($i = 0; $i < $count; $i++) {
            $label = strtoupper($matches[2][$i][0]);
            $startOffset = $matches[0][$i][1] + strlen($matches[0][$i][0]);
            $endOffset = ($i + 1 < $count) ? $matches[0][$i + 1][1] : strlen($trimmed);
            $text = trim(substr($trimmed, $startOffset, $endOffset - $startOffset));

            $options[$label] = [
                'label' => $label,
                'teks_lines' => $text !== '' ? [$text] : [],
                'media' => [],
            ];
        }

        return true;
    }

    /**
     * Tentukan tipe soal, pemetaan kunci, serta daftar peringatan validasi per butir.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function finalizeQuestionItem(array $raw): array
    {
        $tipe = $this->resolveTipe($raw['tipe_explicit'] ?? '', $raw['options'] ?? [], $raw['kunci_raw'] ?? '');
        $kunciRaw = trim((string) ($raw['kunci_raw'] ?? ''));
        $warnings = [];

        $normalizedOptions = [];
        $kunciSingkat = '';

        if (in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks'], true)) {
            $keyLabels = $this->extractOptionKeys($kunciRaw);

            foreach ($raw['options'] as $opt) {
                $lbl = strtoupper($opt['label']);
                $teks = trim(implode("\n", $opt['teks_lines'] ?? []));
                $media = $opt['media'][0] ?? ($opt['media_ref'] ?? null);

                if ($teks === '' && $media === null) {
                    continue;
                }

                $normalizedOptions[] = [
                    'label' => $lbl,
                    'teks' => $teks,
                    'media_ref' => $media,
                    'is_benar' => in_array($lbl, $keyLabels, true),
                ];
            }

            if (count($normalizedOptions) < 2) {
                $warnings[] = 'Opsi jawaban kurang dari 2 pilihan.';
            }

            $hasCorrect = collect($normalizedOptions)->contains(fn ($o) => $o['is_benar']);
            if (! $hasCorrect) {
                $warnings[] = 'Kunci jawaban belum terdeteksi (tambahkan misal: "Kunci: A").';
            }
        } elseif ($tipe === 'benar_salah') {
            $kunciLower = strtolower($kunciRaw);
            $isTrue = in_array($kunciLower, ['benar', 'true', 'b', '1', 'ya', 's'], true) && $kunciLower !== 'salah' && $kunciLower !== 's';
            if ($kunciLower === '') {
                $warnings[] = 'Kunci Benar/Salah belum ditentukan (misal: "Kunci: Benar").';
            }

            $normalizedOptions = [
                ['label' => 'Benar', 'teks' => $raw['options']['A']['teks_lines'][0] ?? 'Pernyataan Benar', 'media_ref' => null, 'is_benar' => $isTrue],
                ['label' => 'Salah', 'teks' => $raw['options']['B']['teks_lines'][0] ?? 'Pernyataan Salah', 'media_ref' => null, 'is_benar' => ! $isTrue],
            ];
        } else {
            // isian_singkat atau essay
            $kunciSingkat = $kunciRaw;
        }

        if (trim((string) $raw['pertanyaan']) === '' && empty($raw['media'])) {
            $warnings[] = 'Teks pertanyaan kosong.';
        }

        return [
            'nomor' => (int) ($raw['nomor'] ?? 1),
            'tipe' => $tipe,
            'pertanyaan' => trim((string) $raw['pertanyaan']),
            'poin' => max(0.01, (float) ($raw['poin'] ?? 2.0)),
            'opsis' => $normalizedOptions,
            'kunci_jawaban_singkat' => $kunciSingkat,
            'pembahasan' => trim((string) ($raw['pembahasan'] ?? '')),
            'media_ref' => $raw['media'] ?? null,
            'warnings' => $warnings,
        ];
    }

    protected function resolveTipe(string $explicit, array $options, string $kunciRaw): string
    {
        $norm = str_replace(['-', ' '], '_', strtolower(trim($explicit)));
        if ($norm !== '') {
            if (in_array($norm, ['pg', 'pilihan_ganda', 'single', 'single_choice'], true)) {
                return 'pilihan_ganda';
            }
            if (in_array($norm, ['pgk', 'pg_kompleks', 'pilihan_ganda_kompleks', 'multi', 'kompleks'], true)) {
                return 'pilihan_ganda_kompleks';
            }
            if (in_array($norm, ['bs', 'benar_salah', 'benar/salah', 'true_false'], true)) {
                return 'benar_salah';
            }
            if (in_array($norm, ['isian', 'isian_singkat', 'singkat', 'short_answer'], true)) {
                return 'isian_singkat';
            }
            if (in_array($norm, ['essay', 'uraian'], true)) {
                return 'essay';
            }
        }

        if (! empty($options)) {
            $keys = $this->extractOptionKeys($kunciRaw);

            return count($keys) > 1 ? 'pilihan_ganda_kompleks' : 'pilihan_ganda';
        }

        $kunciLower = strtolower(trim($kunciRaw));
        if (in_array($kunciLower, ['benar', 'salah', 'true', 'false'], true)) {
            return 'benar_salah';
        }

        return $kunciRaw !== '' ? 'isian_singkat' : 'essay';
    }

    /**
     * @return array<int, string>
     */
    protected function extractOptionKeys(string $kunciRaw): array
    {
        if ($kunciRaw === '') {
            return [];
        }

        // Ambil huruf A-H yang dipisahkan koma/spasi/atau/dan, mis. "A", "A, C", "A dan B"
        $cleaned = preg_replace('/\b(?:dan|atau|and|or)\b/iu', ',', $kunciRaw) ?? $kunciRaw;
        if (preg_match_all('/\b([A-Ha-h])\b/u', strtoupper($cleaned), $matches)) {
            return array_values(array_unique($matches[1]));
        }

        return [];
    }
}
