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
        $activeWacana = null;
        $wacanaOrder = 0;

        foreach ($blocks as $idx => $block) {
            if ($this->isInstructionHeaderBlock($block['lines'])) {
                continue;
            }

            $firstNonEmpty = $this->firstNonEmptyLine($block['lines']);
            if ($firstNonEmpty !== null && preg_match('/^\[\/?AKHIR[_\s]WACANA\]$/i', $firstNonEmpty)) {
                $activeWacana = null;
                $wacanaOrder = 0;

                continue;
            }

            if ($firstNonEmpty !== null && preg_match('/^\[WACANA\]$/i', $firstNonEmpty)) {
                $parsedWacana = $this->parseWacanaBlock($block['lines']);
                if ($parsedWacana !== null) {
                    $activeWacana = [
                        'key' => md5($parsedWacana['judul'].'|'.$parsedWacana['konten'].'|'.$idx),
                        'judul' => $parsedWacana['judul'],
                        'konten' => $parsedWacana['konten'],
                    ];
                    $wacanaOrder = 0;
                }

                continue;
            }

            $parsed = $this->parseSingleBlock($block['lines'], $block['media'], $defaultPoin, count($items) + 1);
            if ($parsed !== null) {
                if ($activeWacana !== null) {
                    $parsed['wacana_key'] = $activeWacana['key'];
                    $parsed['wacana_judul'] = $activeWacana['judul'];
                    $parsed['wacana_konten'] = $activeWacana['konten'];
                    $parsed['wacana_urutan'] = ++$wacanaOrder;
                }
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
    /**
     * @param  array<int, string>  $lines
     */
    protected function firstNonEmptyLine(array $lines): ?string
    {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $lines
     * @return array{judul: string, konten: string}|null
     */
    protected function parseWacanaBlock(array $lines): ?array
    {
        $judul = '';
        $contentLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^\[\/?WACANA\]$/i', $trimmed)) {
                continue;
            }
            if ($judul === '' && preg_match('/^judul(?:\s+wacana)?\s*[:=]\s*(.+)$/iu', $trimmed, $m)) {
                $judul = trim($m[1]);

                continue;
            }
            $contentLines[] = $line;
        }

        $konten = trim(implode("\n", $contentLines));
        if ($konten === '') {
            return null;
        }

        return [
            'judul' => $judul !== '' ? $judul : 'Wacana Tanpa Judul',
            'konten' => $konten,
        ];
    }

    protected function splitIntoQuestionBlocks(array $lines, array $paragraphMediaMap): array
    {
        $blocks = [];
        $currentLines = [];
        $currentMedia = [];
        $hasOptionsOrFooter = false;
        $prevWasBlank = true;
        $inWacana = false;

        foreach ($lines as $lineIdx => $line) {
            $trimmed = trim($line);
            $lineMedia = $paragraphMediaMap[$lineIdx] ?? [];

            if (preg_match('/^\[WACANA\]$/i', $trimmed)) {
                if (! empty($currentLines)) {
                    $blocks[] = ['lines' => $currentLines, 'media' => $currentMedia];
                    $currentLines = [];
                    $currentMedia = [];
                    $hasOptionsOrFooter = false;
                }
                $inWacana = true;
                $currentLines[] = $line;
                $prevWasBlank = false;

                continue;
            }

            if ($inWacana) {
                $currentLines[] = $line;
                if (preg_match('/^\[\/WACANA\]$/i', $trimmed)) {
                    $blocks[] = ['lines' => $currentLines, 'media' => $currentMedia];
                    $currentLines = [];
                    $currentMedia = [];
                    $hasOptionsOrFooter = false;
                    $inWacana = false;
                    $prevWasBlank = true;
                }

                continue;
            }

            if (preg_match('/^\[\/?AKHIR[_\s]WACANA\]$/i', $trimmed)) {
                if (! empty($currentLines)) {
                    $blocks[] = ['lines' => $currentLines, 'media' => $currentMedia];
                    $currentLines = [];
                    $currentMedia = [];
                    $hasOptionsOrFooter = false;
                }
                $blocks[] = ['lines' => [$line], 'media' => []];
                $prevWasBlank = true;

                continue;
            }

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
            if (preg_match('/^(?:[A-Ha-h][\.\)]|\([A-Ha-h]\)|[RL]\d+[\.\):])\s+/u', $trimmed)
                || preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|pembahasan|solusi|poin|bobot|skor|tipe|toleransi|kategori|kelompok|kanan|kiri)\s*[:=]/i', $trimmed)) {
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
        $tolerance = 0.0;
        $categories = [];
        $multiRights = [];
        $multiLefts = [];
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

            // Metadata: Toleransi (untuk isian_angka)
            if (preg_match('/^toleransi\s*[:=]\s*([0-9]+(?:[\.,][0-9]+)?)/iu', $trimmed, $m)) {
                $tolerance = max(0.0, (float) str_replace(',', '.', $m[1]));
                $currentOption = null;
                $inPembahasan = false;

                continue;
            }

            // Metadata: Kategori / Kelompok (untuk pg_kategori & klasifikasi)
            if (preg_match('/^(?:kategori|kelompok)\s*[:=]\s*(.+)$/iu', $trimmed, $m)) {
                $categories = array_values(array_unique(array_filter(
                    array_map('trim', preg_split('/[,;|]/', $m[1]) ?: [])
                )));
                $currentOption = null;
                $inPembahasan = false;

                continue;
            }

            // Header seksi Kanan: / Kiri: (untuk penjodohan_banyak)
            if (preg_match('/^(?:kanan|kiri)\s*[:=]\s*$/iu', $trimmed)) {
                $currentOption = null;
                $inPembahasan = false;

                continue;
            }

            // Item R1. ... / L1. ... (untuk penjodohan_banyak)
            if (! $inPembahasan && preg_match('/^(R\d+)\s*[\.\):]\s*(.+)$/iu', $trimmed, $m)) {
                $multiRights[strtoupper($m[1])] = trim($m[2]);
                $currentOption = null;

                continue;
            }
            if (! $inPembahasan && preg_match('/^(L\d+)\s*[\.\):]\s*(.+)$/iu', $trimmed, $m)) {
                $multiLefts[strtoupper($m[1])] = trim($m[2]);
                $currentOption = null;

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

        if ($pertanyaan === '' && empty($stemMedia) && empty($options) && empty($multiRights) && empty($multiLefts)) {
            return null;
        }

        return $this->finalizeQuestionItem([
            'nomor' => $nomor,
            'tipe_explicit' => $tipeExplicit,
            'pertanyaan' => $pertanyaan,
            'poin' => $poin,
            'options' => $options,
            'kunci_raw' => $kunciRaw,
            'tolerance' => $tolerance,
            'categories' => $categories,
            'multi_rights' => $multiRights,
            'multi_lefts' => $multiLefts,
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
        $tipe = $this->resolveTipe($raw);
        $kunciRaw = trim((string) ($raw['kunci_raw'] ?? ''));
        $warnings = [];

        $normalizedOptions = [];
        $kunciSingkat = '';
        $paramConfig = null;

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
            $isTrue = in_array($kunciLower, ['benar', 'true', 'b', '1', 'ya'], true);
            if ($kunciLower === '') {
                $warnings[] = 'Kunci Benar/Salah belum ditentukan (misal: "Kunci: Benar").';
            }

            $normalizedOptions = [
                ['label' => 'Benar', 'teks' => $raw['options']['A']['teks_lines'][0] ?? 'Pernyataan Benar', 'media_ref' => null, 'is_benar' => $isTrue],
                ['label' => 'Salah', 'teks' => $raw['options']['B']['teks_lines'][0] ?? 'Pernyataan Salah', 'media_ref' => null, 'is_benar' => ! $isTrue],
            ];
        } elseif ($tipe === 'matrik_benar_salah') {
            $normalizedOptions = $this->parseMatrixTrueFalseOptions($raw['options'] ?? [], $kunciRaw);
            if (count($normalizedOptions) < 2) {
                $warnings[] = 'Matrik Benar/Salah membutuhkan minimal 2 butir pernyataan.';
            }
        } elseif ($tipe === 'mengurutkan') {
            $normalizedOptions = $this->parseOrderingOptions($raw['options'] ?? [], $kunciRaw);
            if (count($normalizedOptions) < 2) {
                $warnings[] = 'Tipe Mengurutkan membutuhkan minimal 2 item.';
            }
        } elseif ($tipe === 'penjodohan') {
            $normalizedOptions = $this->parseMatchingOptions($raw['options'] ?? [], $warnings);
            if (count($normalizedOptions) < 2) {
                $warnings[] = 'Tipe Menjodohkan membutuhkan minimal 2 pasangan (format: A. Kiri => Kanan).';
            }
        } elseif ($tipe === 'penjodohan_banyak') {
            $normalizedOptions = $this->parseMultiMatchingOptions($raw, $warnings);
        } elseif (in_array($tipe, ['pg_kategori', 'klasifikasi'], true)) {
            [$normalizedOptions, $categories] = $this->parseCategoryOptions($raw, $kunciRaw, $warnings);
            $paramConfig = ['categories' => $categories];
        } elseif ($tipe === 'isian_angka') {
            [$kunciSingkat, $tolerance] = $this->parseNumericAnswerAndTolerance(
                $kunciRaw,
                (float) ($raw['tolerance'] ?? 0.0),
                $warnings
            );
            $paramConfig = ['tolerance' => $tolerance];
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
            'param_config' => $paramConfig,
            'pembahasan' => trim((string) ($raw['pembahasan'] ?? '')),
            'media_ref' => $raw['media'] ?? null,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    protected function resolveTipe(array $raw): string
    {
        $explicit = (string) ($raw['tipe_explicit'] ?? '');
        $options = (array) ($raw['options'] ?? []);
        $kunciRaw = (string) ($raw['kunci_raw'] ?? '');

        $norm = str_replace(['-', ' '], '_', strtolower(trim($explicit)));
        if ($norm !== '') {
            if (in_array($norm, ['pg', 'pilihan_ganda', 'single', 'single_choice'], true)) {
                return 'pilihan_ganda';
            }
            if (in_array($norm, ['pgk', 'pg_kompleks', 'pilihan_ganda_kompleks', 'multi', 'kompleks', 'mcma', 'kotak_centang'], true)) {
                return 'pilihan_ganda_kompleks';
            }
            if (in_array($norm, ['bs', 'benar_salah', 'benar/salah', 'true_false'], true)) {
                return 'benar_salah';
            }
            if (in_array($norm, ['matrik_benar_salah', 'matrik_bs', 'matriks_benar_salah', 'matriks_bs', 'matrik'], true)) {
                return 'matrik_benar_salah';
            }
            if (in_array($norm, ['isian', 'isian_singkat', 'singkat', 'short_answer'], true)) {
                return 'isian_singkat';
            }
            if (in_array($norm, ['isian_angka', 'angka', 'numeric', 'isian_angka_toleransi'], true)) {
                return 'isian_angka';
            }
            if (in_array($norm, ['penjodohan', 'menjodohkan', 'matching', 'jodoh'], true)) {
                return 'penjodohan';
            }
            if (in_array($norm, ['penjodohan_banyak', 'menjodohkan_banyak', 'menjodohkan_banyak_pasangan', 'multi_matching'], true)) {
                return 'penjodohan_banyak';
            }
            if (in_array($norm, ['mengurutkan', 'urut', 'urutkan', 'ordering', 'sorting'], true)) {
                return 'mengurutkan';
            }
            if (in_array($norm, ['pg_kategori', 'pilihan_ganda_kategori', 'kategori'], true)) {
                return 'pg_kategori';
            }
            if (in_array($norm, ['klasifikasi', 'classification', 'kelompok', 'drag_drop', 'tarik_letakkan'], true)) {
                return 'klasifikasi';
            }
            if (in_array($norm, ['essay', 'uraian', 'paragraf'], true)) {
                return 'essay';
            }
        }

        if (! empty($raw['multi_rights']) || ! empty($raw['multi_lefts'])) {
            return 'penjodohan_banyak';
        }

        if ((float) ($raw['tolerance'] ?? 0.0) > 0) {
            return 'isian_angka';
        }

        if (! empty($raw['categories'])) {
            return 'pg_kategori';
        }

        if (! empty($options)) {
            $arrowCount = 0;
            foreach ($options as $opt) {
                $txt = implode(' ', $opt['teks_lines'] ?? []);
                if (preg_match('/(?:=>|->)/', $txt)) {
                    $arrowCount++;
                }
            }
            if ($arrowCount >= 2) {
                return 'penjodohan';
            }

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
     * @param  array<string, array<string, mixed>>  $options
     * @return array<int, array<string, mixed>>
     */
    protected function parseMatrixTrueFalseOptions(array $options, string $kunciRaw): array
    {
        $keyMap = $this->parseKeyValueAssignments($kunciRaw);
        $seqAnswers = [];
        if ($keyMap === [] && $kunciRaw !== '') {
            foreach (preg_split('/[,;|]/', $kunciRaw) ?: [] as $part) {
                $p = strtolower(trim($part));
                if ($p !== '') {
                    $seqAnswers[] = in_array($p, ['benar', 'true', 'b', '1', 'ya'], true);
                }
            }
        }

        $result = [];
        $idx = 0;
        foreach ($options as $opt) {
            $lbl = strtoupper($opt['label']);
            $teks = trim(implode("\n", $opt['teks_lines'] ?? []));
            $media = $opt['media'][0] ?? ($opt['media_ref'] ?? null);
            if ($teks === '' && $media === null) {
                continue;
            }

            $isBenar = false;
            if (preg_match('/^(.*?)\s*[\[\(]\s*(benar|salah|true|false)\s*[\]\)]\s*$/iu', $teks, $m)) {
                $teks = trim($m[1]);
                $isBenar = in_array(strtolower($m[2]), ['benar', 'true'], true);
            } elseif (isset($keyMap[$lbl])) {
                $isBenar = in_array(strtolower($keyMap[$lbl]), ['benar', 'true', 'b', '1', 'ya'], true);
            } elseif (isset($seqAnswers[$idx])) {
                $isBenar = $seqAnswers[$idx];
            }

            $idx++;
            $result[] = [
                'label' => (string) $idx,
                'teks' => $teks,
                'pair_teks' => null,
                'media_ref' => $media,
                'is_benar' => $isBenar,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, array<string, mixed>>  $options
     * @return array<int, array<string, mixed>>
     */
    protected function parseOrderingOptions(array $options, string $kunciRaw): array
    {
        $byLabel = [];
        foreach ($options as $opt) {
            $lbl = strtoupper($opt['label']);
            $teks = trim(implode("\n", $opt['teks_lines'] ?? []));
            $media = $opt['media'][0] ?? ($opt['media_ref'] ?? null);
            if ($teks === '' && $media === null) {
                continue;
            }
            $byLabel[$lbl] = ['teks' => $teks, 'media_ref' => $media];
        }

        $orderedLabels = $this->extractOptionKeys($kunciRaw);
        $finalList = [];

        if (! empty($orderedLabels)) {
            foreach ($orderedLabels as $lbl) {
                if (isset($byLabel[$lbl])) {
                    $finalList[] = $byLabel[$lbl];
                    unset($byLabel[$lbl]);
                }
            }
        }
        foreach ($byLabel as $remaining) {
            $finalList[] = $remaining;
        }

        $result = [];
        foreach (array_values($finalList) as $i => $item) {
            $result[] = [
                'label' => (string) ($i + 1),
                'teks' => $item['teks'],
                'pair_teks' => null,
                'media_ref' => $item['media_ref'],
                'is_benar' => true,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, array<string, mixed>>  $options
     * @param  array<int, string>  $warnings
     * @return array<int, array<string, mixed>>
     */
    protected function parseMatchingOptions(array $options, array &$warnings): array
    {
        $result = [];
        $idx = 1;
        foreach ($options as $opt) {
            $teks = trim(implode(' ', $opt['teks_lines'] ?? []));
            if ($teks === '') {
                continue;
            }

            if (preg_match('/^(.*?)\s*(?:=>|->)\s*(.+)$/u', $teks, $m)) {
                $left = trim($m[1]);
                $right = trim($m[2]);
            } elseif (preg_match('/^(.*?)\s*=\s*(.+)$/u', $teks, $m)) {
                $left = trim($m[1]);
                $right = trim($m[2]);
            } else {
                $warnings[] = "Pasangan '{$teks}' tidak memakai pemisah '=>' (contoh: Indonesia => Jakarta).";

                continue;
            }

            $isPair = $left !== '';
            $result[] = [
                'label' => (string) $idx++,
                'teks' => $isPair ? $left : '',
                'pair_teks' => $right,
                'media_ref' => null,
                'is_benar' => $isPair,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $warnings
     * @return array<int, array<string, mixed>>
     */
    protected function parseMultiMatchingOptions(array $raw, array &$warnings): array
    {
        $rights = (array) ($raw['multi_rights'] ?? []);
        $lefts = (array) ($raw['multi_lefts'] ?? []);

        // Dukungan tambahan apabila item R1/L1 ditulis di dalam kolom tabel Opsi A..E
        foreach ((array) ($raw['options'] ?? []) as $opt) {
            $lines = $opt['teks_lines'] ?? [];
            foreach ($lines as $line) {
                $line = trim((string) $line);
                if (preg_match('/^(R\d+)\s*[\.\):]\s*(.+)$/iu', $line, $m)) {
                    $rights[strtoupper($m[1])] = trim($m[2]);
                } elseif (preg_match('/^(L\d+)\s*[\.\):]\s*(.+)$/iu', $line, $m)) {
                    $lefts[strtoupper($m[1])] = trim($m[2]);
                }
            }
        }

        $result = [];
        $validRightLabels = [];
        foreach ($rights as $rLabel => $rTeks) {
            $rTeks = trim((string) $rTeks);
            if ($rTeks === '') {
                continue;
            }
            $validRightLabels[] = $rLabel;
            $result[] = [
                'label' => $rLabel,
                'teks' => $rTeks,
                'pair_teks' => null,
                'media_ref' => null,
                'is_benar' => false,
            ];
        }

        $leftCount = 0;
        foreach ($lefts as $lLabel => $lExpr) {
            $lExpr = trim((string) $lExpr);
            if ($lExpr === '') {
                continue;
            }
            if (preg_match('/^(.*?)\s*(?:=>|->|=)\s*(.+)$/u', $lExpr, $m)) {
                $lTeks = trim($m[1]);
                $targetsRaw = preg_split('/[,;|]/', trim($m[2])) ?: [];
                $targets = array_values(array_intersect(
                    array_map(fn ($t) => strtoupper(trim($t)), $targetsRaw),
                    $validRightLabels
                ));
            } else {
                $lTeks = $lExpr;
                $targets = [];
            }

            if ($targets === []) {
                $warnings[] = "Premis {$lLabel} ('{$lTeks}') belum memiliki target kanan valid (misal: => R1, R2).";
            }

            $leftCount++;
            $result[] = [
                'label' => $lLabel,
                'teks' => $lTeks,
                'pair_teks' => json_encode($targets) ?: '[]',
                'media_ref' => null,
                'is_benar' => true,
            ];
        }

        if (count($validRightLabels) < 2 || $leftCount < 2) {
            $warnings[] = 'Menjodohkan Banyak Pasangan membutuhkan minimal 2 item Kanan (R1, R2) dan 2 premis Kiri (L1, L2).';
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $warnings
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    protected function parseCategoryOptions(array $raw, string $kunciRaw, array &$warnings): array
    {
        $categories = array_values(array_unique(array_filter(
            array_map('trim', (array) ($raw['categories'] ?? []))
        )));

        // Support format tabel: "Kategori: A, B | A=..., B=..."
        $kunciRemainder = $kunciRaw;
        if (preg_match('/kategori\s*[:=]\s*([^|]+)\|?(.*)$/iu', $kunciRaw, $m)) {
            $extraCats = array_values(array_filter(array_map('trim', explode(',', $m[1]))));
            $categories = array_values(array_unique(array_merge($categories, $extraCats)));
            $kunciRemainder = trim($m[2]);
        }

        $keyMap = $this->parseKeyValueAssignments($kunciRemainder);
        $items = [];
        $derivedCategories = $categories;
        $idx = 1;

        foreach ((array) ($raw['options'] ?? []) as $opt) {
            $lbl = strtoupper($opt['label']);
            $teks = trim(implode("\n", $opt['teks_lines'] ?? []));
            if ($teks === '') {
                continue;
            }

            $assigned = '';
            if (preg_match('/^(.*?)\s*[\[\(]([^\[\]\(\)]+)[\]\)]\s*$/u', $teks, $m)) {
                $teks = trim($m[1]);
                $assigned = trim($m[2]);
            } elseif (isset($keyMap[$lbl])) {
                $assigned = trim($keyMap[$lbl]);
            }

            if ($assigned !== '' && ! in_array($assigned, $derivedCategories, true)) {
                $derivedCategories[] = $assigned;
            }

            if ($assigned === '') {
                $warnings[] = "Pernyataan '{$teks}' belum dipasangkan ke kategori (tambahkan [Nama Kategori]).";
            }

            $items[] = [
                'label' => (string) $idx++,
                'teks' => $teks,
                'pair_teks' => $assigned,
                'media_ref' => null,
                'is_benar' => true,
            ];
        }

        $categories = array_values(array_unique(array_filter($derivedCategories)));
        if (count($categories) < 2) {
            $warnings[] = 'Tipe ini wajib memiliki minimal 2 kategori kolom.';
        }
        if (count($items) < 2) {
            $warnings[] = 'Tambahkan minimal 2 butir pernyataan/item.';
        }

        return [$items, $categories];
    }

    /**
     * @param  array<int, string>  $warnings
     * @return array{0: string, 1: float}
     */
    protected function parseNumericAnswerAndTolerance(string $kunciRaw, float $explicitTolerance, array &$warnings): array
    {
        $tolerance = max(0.0, $explicitTolerance);
        $ansRaw = $kunciRaw;

        if (preg_match('/(.*?)(?:\(\s*±\s*([0-9]+(?:[\.,][0-9]+)?)\s*\)|\|\s*toleransi\s*[:=]\s*([0-9]+(?:[\.,][0-9]+)?))/iu', $kunciRaw, $m)) {
            $ansRaw = trim($m[1]);
            $tolStr = $m[2] !== '' ? $m[2] : ($m[3] ?? '0');
            $tolerance = max($tolerance, (float) str_replace(',', '.', $tolStr));
        }

        $normNum = str_replace([',', ' '], ['.', ''], trim($ansRaw));
        if ($normNum === '' || ! preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)$/', $normNum)) {
            $warnings[] = 'Kunci jawaban tipe Isian Angka harus berupa angka yang valid (contoh: 12.5).';
        }

        return [$normNum, $tolerance];
    }

    /**
     * Parse pasangan "A=Benar, B=Salah" atau "A:Sesuai; B:Tidak Sesuai".
     *
     * @return array<string, string>
     */
    protected function parseKeyValueAssignments(string $raw): array
    {
        $map = [];
        if ($raw === '') {
            return $map;
        }

        foreach (preg_split('/[,;|]/', $raw) ?: [] as $part) {
            if (preg_match('/^\s*([A-Ha-h])\s*[:=]\s*(.+?)\s*$/u', $part, $m)) {
                $map[strtoupper($m[1])] = trim($m[2]);
            }
        }

        return $map;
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
