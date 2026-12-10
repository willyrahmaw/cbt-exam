<?php

namespace App\Services;

use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

class DynamicQuestionService
{
    private const RESERVED_IDENTIFIERS = [
        'sqrt', 'abs', 'round', 'floor', 'ceil', 'min', 'max', 'pow',
        'gcd', 'lcm', 'sin', 'cos', 'tan', 'sin_deg', 'cos_deg', 'tan_deg',
        'deg2rad', 'log', 'log10', 'pi', 'true', 'false',
    ];

    /**
     * Generate a set of dynamic parameter values respecting bounds, constraints, and option uniqueness.
     *
     * @param  array<string, mixed>  $paramConfig
     * @param  array<int, string>  $uniqueOptionTemplates
     * @return array<string, float|int|string>
     */
    public function generateParams(
        array $paramConfig,
        ?int $seed = null,
        array $uniqueOptionTemplates = [],
    ): array {
        $variables = $this->normalizeVariables((array) ($paramConfig['variables'] ?? []));
        if ($variables === []) {
            return [];
        }

        $constraints = $this->normalizeConstraints($paramConfig['constraints'] ?? []);
        $randomizer = $seed !== null
            ? new Randomizer(new Mt19937($seed))
            : new Randomizer;

        $lastReason = 'Kombinasi variabel tidak memenuhi batasan yang ditetapkan.';

        for ($attempt = 0; $attempt < 80; $attempt++) {
            $candidate = [];
            foreach ($variables as $var) {
                $candidate[$var['name']] = $this->drawVariableValue($var, $randomizer);
            }

            try {
                if (! $this->passesConstraints($constraints, $candidate)) {
                    $lastReason = 'Syarat batasan antar variabel (constraints) tidak terpenuhi.';

                    continue;
                }

                if (count($uniqueOptionTemplates) > 1) {
                    $renderedSet = [];
                    $hasCollision = false;
                    foreach ($uniqueOptionTemplates as $tpl) {
                        $val = mb_strtolower(trim($this->renderText($tpl, $candidate)), 'UTF-8');
                        if ($val === '') {
                            continue;
                        }
                        if (isset($renderedSet[$val])) {
                            $hasCollision = true;
                            $lastReason = "Dua opsi jawaban menghasilkan nilai yang sama ({$val}).";
                            break;
                        }
                        $renderedSet[$val] = true;
                    }
                    if ($hasCollision) {
                        continue;
                    }
                }

                return $candidate;
            } catch (InvalidArgumentException $e) {
                $lastReason = $e->getMessage();
            }
        }

        throw new RuntimeException($lastReason);
    }

    /**
     * Validate a dynamic question configuration across multiple random trials.
     *
     * @param  array<string, mixed>  $paramConfig
     * @param  array<int, string>  $optionTemplates
     * @return array{valid: bool, errors: array<int, string>, sample_params: array<string, float|int|string>}
     */
    public function validateConfig(
        array $paramConfig,
        string $pertanyaan,
        array $optionTemplates = [],
        ?string $kunciSingkat = null,
        ?string $pembahasan = null,
        string $tipe = 'pilihan_ganda',
        int $samples = 15,
    ): array {
        $errors = [];
        $rawVars = (array) ($paramConfig['variables'] ?? []);

        if ($rawVars === []) {
            return [
                'valid' => false,
                'errors' => ['Minimal harus terdapat 1 variabel dinamis (misal: a, b).'],
                'sample_params' => [],
            ];
        }

        $seenNames = [];
        foreach ($rawVars as $idx => $v) {
            $name = trim((string) ($v['name'] ?? ''));
            if ($name === '' || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
                $errors[] = 'Nama variabel baris #'.($idx + 1).' harus berupa huruf/angka (contoh: a, x1).';

                continue;
            }
            if (in_array(strtolower($name), self::RESERVED_IDENTIFIERS, true)) {
                $errors[] = "Nama variabel '{$name}' bentrok dengan nama fungsi matematika bawaan.";

                continue;
            }
            if (isset($seenNames[$name])) {
                $errors[] = "Nama variabel '{$name}' tidak boleh duplikat.";

                continue;
            }
            $seenNames[$name] = true;

            $type = (string) ($v['type'] ?? 'int');
            if ($type === 'choice') {
                $choices = $this->parseChoiceList($v['options'] ?? []);
                if ($choices === []) {
                    $errors[] = "Variabel pilihan '{$name}' harus memiliki minimal 1 nilai.";
                }
            } else {
                $min = (float) ($v['min'] ?? 1);
                $max = (float) ($v['max'] ?? 10);
                $step = (float) ($v['step'] ?? ($type === 'decimal' ? 0.5 : 1));
                if ($min > $max) {
                    $errors[] = "Batas Min variabel '{$name}' tidak boleh lebih besar dari Max.";
                }
                if ($step <= 0) {
                    $errors[] = "Step variabel '{$name}' harus lebih besar dari 0.";
                }
            }
        }

        if ($errors !== []) {
            return ['valid' => false, 'errors' => $errors, 'sample_params' => []];
        }

        $checkUniqueOptions = in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'], true)
            ? $optionTemplates
            : [];

        $sampleParams = [];
        $allTemplates = array_merge([$pertanyaan, (string) $kunciSingkat, (string) $pembahasan], $optionTemplates);

        for ($i = 0; $i < $samples; $i++) {
            try {
                $params = $this->generateParams($paramConfig, null, $checkUniqueOptions);
                if ($i === 0) {
                    $sampleParams = $params;
                }
                foreach ($allTemplates as $tpl) {
                    if ($tpl !== '') {
                        $this->renderTextStrict($tpl, $params);
                    }
                }
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
                break;
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'sample_params' => $sampleParams,
        ];
    }

    /**
     * Render all {{ expr }} placeholders in a template using parameter values.
     *
     * @param  array<string, float|int|string>  $params
     */
    public function renderText(?string $template, array $params): string
    {
        $text = (string) ($template ?? '');
        if ($text === '' || $params === [] || ! str_contains($text, '{{')) {
            return $text;
        }

        return (string) preg_replace_callback('/\{\{([^{}]+)\}\}/', function (array $m) use ($params): string {
            $expr = trim($m[1]);
            if ($expr === '') {
                return $m[0];
            }

            if (array_key_exists($expr, $params) && ! is_numeric($params[$expr])) {
                return (string) $params[$expr];
            }

            try {
                $val = $this->evaluateExpression($expr, $params);

                return $this->formatNumber($val);
            } catch (InvalidArgumentException) {
                return $m[0];
            }
        }, $text);
    }

    /**
     * Render strictly and throw on any expression or undefined-variable error.
     *
     * @param  array<string, float|int|string>  $params
     */
    public function renderTextStrict(?string $template, array $params): string
    {
        $text = (string) ($template ?? '');
        if ($text === '' || ! str_contains($text, '{{')) {
            return $text;
        }

        return (string) preg_replace_callback('/\{\{([^{}]+)\}\}/', function (array $m) use ($params): string {
            $expr = trim($m[1]);
            if ($expr === '') {
                throw new InvalidArgumentException('Ekspresi {{ }} tidak boleh kosong.');
            }

            if (array_key_exists($expr, $params) && ! is_numeric($params[$expr])) {
                return (string) $params[$expr];
            }

            $val = $this->evaluateExpression($expr, $params);

            return $this->formatNumber($val);
        }, $text);
    }

    /**
     * Check whether a submitted short-text answer matches the expected dynamic answer (supporting numeric tolerance).
     */
    public function isAnswerMatch(string $expectedRaw, string $submittedRaw, float $tolerance = 0.01): bool
    {
        $submitted = trim($submittedRaw);
        if ($submitted === '') {
            return false;
        }

        $submittedNormText = mb_strtolower((string) preg_replace('/\s+/', ' ', $submitted), 'UTF-8');
        $submittedNum = $this->parseLocalizedNumber($submitted);

        $candidates = preg_split('/[\|\r\n]+/', $expectedRaw) ?: [$expectedRaw];
        foreach ($candidates as $cand) {
            $candTrim = trim((string) $cand);
            if ($candTrim === '') {
                continue;
            }
            if (mb_strtolower($candTrim, 'UTF-8') === $submittedNormText) {
                return true;
            }
            if ($submittedNum !== null) {
                $candNum = $this->parseLocalizedNumber($candTrim);
                if ($candNum !== null && abs($candNum - $submittedNum) <= max(0.0, $tolerance)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Safely evaluate a math or boolean expression against parameter values (without eval).
     *
     * @param  array<string, float|int|string>  $params
     */
    public function evaluateExpression(string $expression, array $params = []): float|int|bool
    {
        $tokens = $this->tokenize($expression);
        if ($tokens === []) {
            throw new InvalidArgumentException('Ekspresi kosong.');
        }

        $pos = 0;
        $result = $this->parseOr($tokens, $pos, $params);
        if ($pos < count($tokens)) {
            throw new InvalidArgumentException("Sintaks tidak valid di sekitar '{$tokens[$pos]['val']}'.");
        }

        return $result;
    }

    public function formatNumber(float|int|bool $val): string
    {
        if (is_bool($val)) {
            return $val ? 'true' : 'false';
        }
        if (is_int($val)) {
            return (string) $val;
        }

        $rounded = round($val, 6);
        if (abs($rounded) < 1e-9) {
            return '0';
        }
        if (abs($rounded - round($rounded)) < 1e-9) {
            return (string) ((int) round($rounded));
        }

        $str = rtrim(rtrim(sprintf('%.6F', $rounded), '0'), '.');

        return $str === '-0' ? '0' : $str;
    }

    private function parseLocalizedNumber(string $raw): ?float
    {
        $clean = str_replace([' ', "\u{00A0}"], '', trim($raw));
        if ($clean === '') {
            return null;
        }
        if (str_contains($clean, ',') && ! str_contains($clean, '.')) {
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    /**
     * @param  array<int, mixed>  $rawVars
     * @return array<int, array<string, mixed>>
     */
    private function normalizeVariables(array $rawVars): array
    {
        $out = [];
        foreach ($rawVars as $v) {
            if (! is_array($v)) {
                continue;
            }
            $name = trim((string) ($v['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $type = (string) ($v['type'] ?? 'int');
            if ($type === 'choice') {
                $options = $this->parseChoiceList($v['options'] ?? []);
                if ($options !== []) {
                    $out[] = ['name' => $name, 'type' => 'choice', 'options' => $options];
                }

                continue;
            }

            $min = (float) ($v['min'] ?? 1);
            $max = (float) ($v['max'] ?? 10);
            if ($min > $max) {
                [$min, $max] = [$max, $min];
            }
            $step = (float) ($v['step'] ?? ($type === 'decimal' ? 0.5 : 1));
            if ($step <= 0) {
                $step = $type === 'decimal' ? 0.5 : 1.0;
            }

            $out[] = [
                'name' => $name,
                'type' => $type === 'decimal' ? 'decimal' : 'int',
                'min' => $min,
                'max' => $max,
                'step' => $step,
            ];
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    private function parseChoiceList(mixed $raw): array
    {
        if (is_string($raw)) {
            $parts = array_map('trim', explode(',', $raw));

            return array_values(array_filter($parts, fn (string $x) => $x !== ''));
        }
        if (is_array($raw)) {
            return array_values(array_filter(array_map(fn ($x) => trim((string) $x), $raw), fn (string $x) => $x !== ''));
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $var
     */
    private function drawVariableValue(array $var, Randomizer $randomizer): float|int|string
    {
        if ($var['type'] === 'choice') {
            $opts = $var['options'];
            $chosen = $opts[$randomizer->getInt(0, count($opts) - 1)];

            return is_numeric($chosen) ? (str_contains($chosen, '.') ? (float) $chosen : (int) $chosen) : $chosen;
        }

        $min = (float) $var['min'];
        $max = (float) $var['max'];
        $step = (float) $var['step'];
        $count = max(0, (int) floor(($max - $min + 1e-9) / $step));
        $idx = $randomizer->getInt(0, $count);
        $val = round($min + ($idx * $step), 6);

        if ($var['type'] === 'int' && abs($val - round($val)) < 1e-9) {
            return (int) round($val);
        }

        return $val;
    }

    /**
     * @return array<int, string>
     */
    private function normalizeConstraints(mixed $raw): array
    {
        if (is_string($raw)) {
            $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];

            return array_values(array_filter(array_map('trim', $parts), fn (string $s) => $s !== ''));
        }
        if (is_array($raw)) {
            return array_values(array_filter(array_map(fn ($s) => trim((string) $s), $raw), fn (string $s) => $s !== ''));
        }

        return [];
    }

    /**
     * @param  array<int, string>  $constraints
     * @param  array<string, float|int|string>  $params
     */
    private function passesConstraints(array $constraints, array $params): bool
    {
        foreach ($constraints as $c) {
            $res = $this->evaluateExpression($c, $params);
            if (is_bool($res)) {
                if (! $res) {
                    return false;
                }
            } elseif (abs((float) $res) < 1e-9) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, array{type: string, val: string}>
     */
    private function tokenize(string $expr): array
    {
        $tokens = [];
        $len = strlen($expr);
        $i = 0;

        while ($i < $len) {
            $ch = $expr[$i];
            if (ctype_space($ch)) {
                $i++;

                continue;
            }

            if (ctype_digit($ch) || ($ch === '.' && $i + 1 < $len && ctype_digit($expr[$i + 1]))) {
                $start = $i;
                $hasDot = false;
                while ($i < $len && (ctype_digit($expr[$i]) || ($expr[$i] === '.' && ! $hasDot))) {
                    if ($expr[$i] === '.') {
                        $hasDot = true;
                    }
                    $i++;
                }
                $tokens[] = ['type' => 'num', 'val' => substr($expr, $start, $i - $start)];

                continue;
            }

            if (ctype_alpha($ch) || $ch === '_') {
                $start = $i;
                while ($i < $len && (ctype_alnum($expr[$i]) || $expr[$i] === '_')) {
                    $i++;
                }
                $tokens[] = ['type' => 'ident', 'val' => substr($expr, $start, $i - $start)];

                continue;
            }

            $two = $i + 1 < $len ? $ch.$expr[$i + 1] : '';
            if (in_array($two, ['**', '==', '!=', '<=', '>=', '&&', '||'], true)) {
                $tokens[] = ['type' => 'op', 'val' => $two === '**' ? '^' : $two];
                $i += 2;

                continue;
            }

            if (in_array($ch, ['+', '-', '*', '/', '%', '^', '<', '>', '!', '(', ')', ','], true)) {
                $tokens[] = ['type' => 'op', 'val' => $ch];
                $i++;

                continue;
            }

            throw new InvalidArgumentException("Karakter tidak dikenali pada ekspresi: '{$ch}'.");
        }

        return $tokens;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parseOr(array $tokens, int &$pos, array $params): float|int|bool
    {
        $left = $this->parseAnd($tokens, $pos, $params);
        while ($pos < count($tokens) && $tokens[$pos]['val'] === '||') {
            $pos++;
            $right = $this->parseAnd($tokens, $pos, $params);
            $left = $this->toBool($left) || $this->toBool($right);
        }

        return $left;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parseAnd(array $tokens, int &$pos, array $params): float|int|bool
    {
        $left = $this->parseCompare($tokens, $pos, $params);
        while ($pos < count($tokens) && $tokens[$pos]['val'] === '&&') {
            $pos++;
            $right = $this->parseCompare($tokens, $pos, $params);
            $left = $this->toBool($left) && $this->toBool($right);
        }

        return $left;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parseCompare(array $tokens, int &$pos, array $params): float|int|bool
    {
        $left = $this->parseAddSub($tokens, $pos, $params);
        while ($pos < count($tokens) && in_array($tokens[$pos]['val'], ['==', '!=', '<', '<=', '>', '>='], true)) {
            $op = $tokens[$pos]['val'];
            $pos++;
            $right = $this->parseAddSub($tokens, $pos, $params);
            $l = (float) $left;
            $r = (float) $right;
            $left = match ($op) {
                '==' => abs($l - $r) < 1e-9,
                '!=' => abs($l - $r) >= 1e-9,
                '<' => $l < $r - 1e-9,
                '<=' => $l <= $r + 1e-9,
                '>' => $l > $r + 1e-9,
                '>=' => $l >= $r - 1e-9,
            };
        }

        return $left;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parseAddSub(array $tokens, int &$pos, array $params): float|int|bool
    {
        $left = $this->parseMulDiv($tokens, $pos, $params);
        while ($pos < count($tokens) && in_array($tokens[$pos]['val'], ['+', '-'], true)) {
            $op = $tokens[$pos]['val'];
            $pos++;
            $right = $this->parseMulDiv($tokens, $pos, $params);
            $left = $op === '+' ? ((float) $left + (float) $right) : ((float) $left - (float) $right);
        }

        return $left;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parseMulDiv(array $tokens, int &$pos, array $params): float|int|bool
    {
        $left = $this->parseUnary($tokens, $pos, $params);
        while ($pos < count($tokens) && in_array($tokens[$pos]['val'], ['*', '/', '%'], true)) {
            $op = $tokens[$pos]['val'];
            $pos++;
            $right = (float) $this->parseUnary($tokens, $pos, $params);
            if ($op === '*') {
                $left = (float) $left * $right;
            } elseif ($op === '/') {
                if (abs($right) < 1e-12) {
                    throw new InvalidArgumentException('Pembagian dengan nol pada rumus.');
                }
                $left = (float) $left / $right;
            } else {
                $modDiv = (int) round($right);
                if ($modDiv === 0) {
                    throw new InvalidArgumentException('Modulo dengan nol pada rumus.');
                }
                $left = ((int) round((float) $left)) % $modDiv;
            }
        }

        return $left;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parseUnary(array $tokens, int &$pos, array $params): float|int|bool
    {
        if ($pos < count($tokens) && in_array($tokens[$pos]['val'], ['+', '-', '!'], true)) {
            $op = $tokens[$pos]['val'];
            $pos++;
            $val = $this->parseUnary($tokens, $pos, $params);
            if ($op === '!') {
                return ! $this->toBool($val);
            }

            return $op === '-' ? -((float) $val) : (float) $val;
        }

        return $this->parsePow($tokens, $pos, $params);
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parsePow(array $tokens, int &$pos, array $params): float|int|bool
    {
        $base = $this->parsePrimary($tokens, $pos, $params);
        if ($pos < count($tokens) && $tokens[$pos]['val'] === '^') {
            $pos++;
            $exp = $this->parseUnary($tokens, $pos, $params);

            return pow((float) $base, (float) $exp);
        }

        return $base;
    }

    /**
     * @param  array<int, array{type: string, val: string}>  $tokens
     * @param  array<string, float|int|string>  $params
     */
    private function parsePrimary(array $tokens, int &$pos, array $params): float|int|bool
    {
        if ($pos >= count($tokens)) {
            throw new InvalidArgumentException('Ekspresi tidak lengkap.');
        }

        $tok = $tokens[$pos];
        if ($tok['type'] === 'num') {
            $pos++;

            return str_contains($tok['val'], '.') ? (float) $tok['val'] : (int) $tok['val'];
        }

        if ($tok['val'] === '(') {
            $pos++;
            $val = $this->parseOr($tokens, $pos, $params);
            if ($pos >= count($tokens) || $tokens[$pos]['val'] !== ')') {
                throw new InvalidArgumentException('Kurung tutup ")" tidak ditemukan.');
            }
            $pos++;

            return $val;
        }

        if ($tok['type'] === 'ident') {
            $name = $tok['val'];
            $pos++;

            if ($pos < count($tokens) && $tokens[$pos]['val'] === '(') {
                $pos++;
                $args = [];
                if ($pos < count($tokens) && $tokens[$pos]['val'] !== ')') {
                    while (true) {
                        $args[] = $this->parseOr($tokens, $pos, $params);
                        if ($pos < count($tokens) && $tokens[$pos]['val'] === ',') {
                            $pos++;

                            continue;
                        }
                        break;
                    }
                }
                if ($pos >= count($tokens) || $tokens[$pos]['val'] !== ')') {
                    throw new InvalidArgumentException("Kurung tutup fungsi '{$name}(...)' tidak ditemukan.");
                }
                $pos++;

                return $this->callFunction(strtolower($name), $args);
            }

            if (array_key_exists($name, $params)) {
                $v = $params[$name];
                if (is_numeric($v)) {
                    return is_int($v) ? $v : (float) $v;
                }
                throw new InvalidArgumentException("Variabel '{$name}' bernilai teks dan tidak dapat dihitung secara aritmetika.");
            }

            return match (strtolower($name)) {
                'pi' => M_PI,
                'true' => true,
                'false' => false,
                default => throw new InvalidArgumentException("Variabel '{$name}' belum didefinisikan."),
            };
        }

        throw new InvalidArgumentException("Token tidak terduga: '{$tok['val']}'.");
    }

    /**
     * @param  array<int, float|int|bool>  $args
     */
    private function callFunction(string $fn, array $args): float|int
    {
        $n = count($args);

        return match ($fn) {
            'pi' => M_PI,
            'sqrt' => (function () use ($args, $n): float {
                if ($n !== 1) {
                    throw new InvalidArgumentException('sqrt() membutuhkan 1 argumen.');
                }
                $x = (float) $args[0];
                if ($x < 0) {
                    throw new InvalidArgumentException('Akar dari bilangan negatif.');
                }

                return sqrt($x);
            })(),
            'abs' => $n === 1 ? abs((float) $args[0]) : throw new InvalidArgumentException('abs() membutuhkan 1 argumen.'),
            'round' => $n === 1 ? round((float) $args[0]) : ($n === 2 ? round((float) $args[0], (int) $args[1]) : throw new InvalidArgumentException('round() membutuhkan 1 atau 2 argumen.')),
            'floor' => $n === 1 ? floor((float) $args[0]) : throw new InvalidArgumentException('floor() membutuhkan 1 argumen.'),
            'ceil' => $n === 1 ? ceil((float) $args[0]) : throw new InvalidArgumentException('ceil() membutuhkan 1 argumen.'),
            'pow' => $n === 2 ? pow((float) $args[0], (float) $args[1]) : throw new InvalidArgumentException('pow() membutuhkan 2 argumen.'),
            'min' => $n >= 1 ? min(array_map('floatval', $args)) : throw new InvalidArgumentException('min() membutuhkan minimal 1 argumen.'),
            'max' => $n >= 1 ? max(array_map('floatval', $args)) : throw new InvalidArgumentException('max() membutuhkan minimal 1 argumen.'),
            'gcd' => $n === 2 ? $this->gcd((int) round((float) $args[0]), (int) round((float) $args[1])) : throw new InvalidArgumentException('gcd() membutuhkan 2 argumen.'),
            'lcm' => $n === 2 ? $this->lcm((int) round((float) $args[0]), (int) round((float) $args[1])) : throw new InvalidArgumentException('lcm() membutuhkan 2 argumen.'),
            'sin' => $n === 1 ? sin((float) $args[0]) : throw new InvalidArgumentException('sin() membutuhkan 1 argumen.'),
            'cos' => $n === 1 ? cos((float) $args[0]) : throw new InvalidArgumentException('cos() membutuhkan 1 argumen.'),
            'tan' => $n === 1 ? tan((float) $args[0]) : throw new InvalidArgumentException('tan() membutuhkan 1 argumen.'),
            'sin_deg' => $n === 1 ? sin(deg2rad((float) $args[0])) : throw new InvalidArgumentException('sin_deg() membutuhkan 1 argumen.'),
            'cos_deg' => $n === 1 ? cos(deg2rad((float) $args[0])) : throw new InvalidArgumentException('cos_deg() membutuhkan 1 argumen.'),
            'tan_deg' => $n === 1 ? tan(deg2rad((float) $args[0])) : throw new InvalidArgumentException('tan_deg() membutuhkan 1 argumen.'),
            'deg2rad' => $n === 1 ? deg2rad((float) $args[0]) : throw new InvalidArgumentException('deg2rad() membutuhkan 1 argumen.'),
            'log' => (function () use ($args, $n): float {
                if ($n !== 1 || (float) $args[0] <= 0) {
                    throw new InvalidArgumentException('log() membutuhkan 1 argumen positif.');
                }

                return log((float) $args[0]);
            })(),
            'log10' => (function () use ($args, $n): float {
                if ($n !== 1 || (float) $args[0] <= 0) {
                    throw new InvalidArgumentException('log10() membutuhkan 1 argumen positif.');
                }

                return log10((float) $args[0]);
            })(),
            default => throw new InvalidArgumentException("Fungsi '{$fn}' tidak dikenali."),
        };
    }

    private function gcd(int $a, int $b): int
    {
        $a = abs($a);
        $b = abs($b);
        while ($b !== 0) {
            $t = $a % $b;
            $a = $b;
            $b = $t;
        }

        return $a;
    }

    private function lcm(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return (int) (abs($a * $b) / $this->gcd($a, $b));
    }

    private function toBool(float|int|bool $val): bool
    {
        return is_bool($val) ? $val : abs((float) $val) >= 1e-9;
    }
}
