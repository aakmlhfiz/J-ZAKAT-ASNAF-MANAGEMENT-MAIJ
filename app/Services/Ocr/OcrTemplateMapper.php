<?php

namespace App\Services\Ocr;

class OcrTemplateMapper
{
    /**
     * @return array<int, array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}>
     */
    public static function extract(array $result): array
    {
        $config = config('ocr_templates.maij', []);
        $lines = array_values(array_filter($result['lines'] ?? [], fn ($line) => is_array($line) && isset($line['text'])));
        $tables = $result['tables'] ?? [];
        $fields = [];

        // Normalise every engine to the 200-DPI PaddleOCR canvas the
        // template coordinates were measured against.
        $pageSizes = collect($result['page_sizes'] ?? [])->keyBy('page');
        $referenceWidth = 1700.0;
        $referenceHeight = 2200.0;

        foreach ($lines as &$line) {
            $size = $pageSizes->get((int) ($line['page'] ?? 0));
            $width = (float) ($size['width'] ?? 0);
            $height = (float) ($size['height'] ?? 0);
            $box = $line['box'] ?? null;

            if ($width <= 0 || $height <= 0 || ! is_array($box) || $box === []) {
                continue;
            }

            $scaleX = $referenceWidth / $width;
            $scaleY = $referenceHeight / $height;

            $line['box'] = array_map(
                fn ($point) => [(float) ($point[0] ?? 0) * $scaleX, (float) ($point[1] ?? 0) * $scaleY],
                $box,
            );
        }
        unset($line);

        $anchorLabels = collect($config['anchors'] ?? [])->pluck('label')->all();

        foreach ($config['anchors'] ?? [] as $anchor) {
            $field = self::readAnchor($lines, $anchor, $anchorLabels);

            if ($field !== null) {
                $fields[] = $field;
            }
        }

        foreach ($config['tables'] ?? [] as $tableConfig) {
            $table = self::findTable($tables, (int) ($tableConfig['page'] ?? 0), $tableConfig['match'] ?? []);

            if (! $table) {
                continue;
            }

            if (isset($tableConfig['json'])) {
                $rows = array_values(array_filter(
                    $table['rows'] ?? [],
                    fn ($row) => is_array($row) && trim(implode('', $row)) !== '',
                ));

                if ($rows !== []) {
                    $fields[] = self::field(
                        (string) ($tableConfig['json']['section'] ?? 'jadual'),
                        (string) ($tableConfig['json']['key'] ?? 'jadual'),
                        (string) ($tableConfig['json']['display'] ?? 'Jadual'),
                        json_encode($rows, JSON_UNESCAPED_UNICODE) ?: null,
                        null,
                        0.5,
                    );
                }

                continue;
            }

            foreach (['income', 'expense'] as $side) {
                foreach ($tableConfig[$side] ?? [] as $label => $definition) {
                    $amount = self::amountForLabel($table['rows'] ?? [], (string) $label);

                    if ($amount === null) {
                        continue;
                    }

                    $fields[] = self::field(
                        (string) ($definition['section'] ?? 'jadual'),
                        (string) ($definition['key'] ?? $label),
                        (string) ($definition['display'] ?? $label),
                        null,
                        $amount,
                        0.5,
                    );
                }
            }
        }

        foreach ($config['line_tables'] ?? [] as $tableConfig) {
            foreach (self::extractLineTable($lines, $tableConfig) as $field) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $anchor
     * @param  array<int, string>  $anchorLabels
     * @return array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}|null
     */
    private static function readAnchor(array $lines, array $anchor, array $anchorLabels): ?array
    {
        $page = (int) ($anchor['page'] ?? 0);
        $label = (string) ($anchor['label'] ?? '');
        $labelNorm = self::norm($label);

        if ($labelNorm === '') {
            return null;
        }

        $pageLines = array_values(array_filter($lines, fn ($line) => (int) ($line['page'] ?? 0) === $page));
        $labelLine = null;

        foreach ($pageLines as $line) {
            $lineNorm = self::norm((string) $line['text']);
            $matches = (bool) ($anchor['exact'] ?? false)
                ? $lineNorm === $labelNorm
                : str_contains($lineNorm, $labelNorm);

            if ($matches) {
                $labelLine = $line;
                break;
            }
        }

        if (! $labelLine) {
            return null;
        }

        $mode = (string) ($anchor['mode'] ?? 'right');
        $value = '';
        $confidence = (float) ($labelLine['confidence'] ?? 0.5);

        $inline = self::inlineValue((string) $labelLine['text'], $label);
        if ($inline !== '' && ! self::isLabelLike($inline, $anchorLabels)) {
            $value = $inline;
        } elseif ($mode === 'below') {
            [$value, $confidence] = self::belowValue($pageLines, $labelLine, (int) ($anchor['max_lines'] ?? 2), $anchorLabels);
        } else {
            [$value, $confidence] = self::rightValue(
                $pageLines,
                $labelLine,
                $anchorLabels,
                (float) ($anchor['right_tolerance'] ?? 30),
            );
        }

        if ($mode === 'amount') {
            $value = self::lastNumber($value);
        }

        if ($value === '') {
            return null;
        }

        return self::field(
            (string) ($anchor['section'] ?? 'umum'),
            (string) ($anchor['key'] ?? $label),
            (string) ($anchor['display'] ?? $label),
            $mode === 'amount' ? null : $value,
            $mode === 'amount' ? (float) $value : null,
            round($confidence, 2),
        );
    }

    private static function inlineValue(string $text, string $label): string
    {
        $position = mb_stripos($text, $label);

        if ($position === false) {
            return '';
        }

        $after = mb_substr($text, $position + mb_strlen($label));

        return trim($after, " \t\n\r\0\x0B.:;-");
    }

    /**
     * @param  array<int, array<string, mixed>>  $pageLines
     * @return array{0:string, 1:float}
     */
    private static function rightValue(array $pageLines, array $labelLine, array $anchorLabels, float $tolerance = 30): array
    {
        $labelBounds = self::bounds($labelLine);

        if (! $labelBounds) {
            return ['', (float) ($labelLine['confidence'] ?? 0.5)];
        }

        $best = null;
        $bestDistance = null;

        foreach ($pageLines as $line) {
            if ($line === $labelLine) {
                continue;
            }

            if (self::isLabelLike((string) $line['text'], $anchorLabels)) {
                continue;
            }

            $bounds = self::bounds($line);

            if (! $bounds) {
                continue;
            }

            $verticalOverlap = min($labelBounds['bottom'], $bounds['bottom']) - max($labelBounds['top'], $bounds['top']);

            if ($verticalOverlap <= 0 || $bounds['left'] < $labelBounds['right'] - $tolerance) {
                continue;
            }

            $distance = $bounds['left'] - $labelBounds['right'];

            if ($bestDistance === null || $distance < $bestDistance) {
                $best = $line;
                $bestDistance = $distance;
            }
        }

        return $best
            ? [trim((string) $best['text']), (float) ($best['confidence'] ?? 0.5)]
            : ['', (float) ($labelLine['confidence'] ?? 0.5)];
    }

    /**
     * @param  array<int, array<string, mixed>>  $pageLines
     * @param  array<int, string>  $anchorLabels
     * @return array{0:string, 1:float}
     */
    private static function belowValue(array $pageLines, array $labelLine, int $maxLines, array $anchorLabels): array
    {
        $labelBounds = self::bounds($labelLine);

        if (! $labelBounds) {
            return ['', (float) ($labelLine['confidence'] ?? 0.5)];
        }

        $stop = array_map(fn ($label) => self::norm($label), $anchorLabels);
        $candidates = [];

        foreach ($pageLines as $line) {
            if ($line === $labelLine) {
                continue;
            }

            $bounds = self::bounds($line);

            if (! $bounds || $bounds['top'] < $labelBounds['bottom'] - 5) {
                continue;
            }

            $horizontalOverlap = min($labelBounds['right'], $bounds['right']) - max($labelBounds['left'], $bounds['left']);

            if ($horizontalOverlap <= -40) {
                continue;
            }

            $lineNorm = self::norm((string) $line['text']);

            foreach ($stop as $stopLabel) {
                if ($stopLabel !== '' && str_contains($lineNorm, $stopLabel)) {
                    continue 2;
                }
            }

            if (self::isLabelLike((string) $line['text'], $anchorLabels)) {
                continue;
            }

            $candidates[] = $line;
        }

        usort($candidates, fn ($a, $b) => [self::bounds($a)['top'], self::bounds($a)['left']] <=> [self::bounds($b)['top'], self::bounds($b)['left']]);

        $values = [];
        $confidence = 0.0;
        $count = 0;

        foreach (array_slice($candidates, 0, $maxLines) as $candidate) {
            $values[] = trim((string) $candidate['text']);
            $confidence += (float) ($candidate['confidence'] ?? 0.5);
            $count++;
        }

        return [
            trim(implode(' ', $values)),
            $count > 0 ? $confidence / $count : (float) ($labelLine['confidence'] ?? 0.5),
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private static function amountForLabel(array $rows, string $label): ?float
    {
        $needle = self::norm($label);

        foreach ($rows as $row) {
            foreach ($row as $index => $cell) {
                if (! str_contains(self::norm((string) $cell), $needle)) {
                    continue;
                }

                for ($i = $index + 1; $i < count($row); $i++) {
                    $amount = self::lastNumber((string) $row[$i]);

                    if ($amount !== '') {
                        return (float) $amount;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $tables
     * @param  array<int, string>  $matches
     * @return array<string, mixed>|null
     */
    private static function findTable(array $tables, int $page, array $matches): ?array
    {
        foreach ($tables as $table) {
            if ((int) ($table['page'] ?? 0) !== $page) {
                continue;
            }

            $cells = collect($table['rows'] ?? [])->flatten()->map(fn ($cell) => self::norm((string) $cell))->implode(' ');

            foreach ($matches as $match) {
                if (str_contains($cells, self::norm($match))) {
                    return $table;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $config
     * @return array<int, array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}>
     */
    private static function extractLineTable(array $lines, array $config): array
    {
        return match ((string) ($config['type'] ?? '')) {
            'rows' => self::lineRows($lines, $config),
            'income_expense' => self::lineIncomeExpense($lines, $config),
            default => [],
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    private static function pageLines(array $lines, int $page): array
    {
        return array_values(array_filter($lines, function (array $line) use ($page): bool {
            return (int) ($line['page'] ?? 0) === $page && self::bounds($line) !== null;
        }));
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $config
     * @return array<int, array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}>
     */
    private static function lineRows(array $lines, array $config): array
    {
        $pageLines = self::pageLines($lines, (int) ($config['page'] ?? 0));
        $fields = [];
        $rowX = $config['row_number_x'] ?? [0, 0];
        $tolerance = (float) ($config['row_tolerance'] ?? 35);
        $rows = [];

        foreach ($pageLines as $line) {
            $text = trim((string) ($line['text'] ?? ''));
            $bounds = self::bounds($line);

            if ($bounds === null || ! preg_match('/^\d{1,2}\.?$/', $text)) {
                continue;
            }

            $centerX = ($bounds['left'] + $bounds['right']) / 2;
            $centerY = ($bounds['top'] + $bounds['bottom']) / 2;

            if (
                $centerX < (float) ($rowX[0] ?? 0)
                || $centerX > (float) ($rowX[1] ?? 0)
                || $centerY < (float) ($config['row_y_min'] ?? 0)
                || $centerY > (float) ($config['row_y_max'] ?? 0)
            ) {
                continue;
            }

            $rows[] = [
                'number' => (int) preg_replace('/\D/', '', $text),
                'y' => $centerY,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $a['y'] <=> $b['y']);

        if ($rows === [] && isset($config['columns'][0])) {
            $column = $config['columns'][0];
            $candidates = [];

            foreach ($pageLines as $line) {
                $text = trim((string) ($line['text'] ?? ''));
                $bounds = self::bounds($line);

                if ($bounds === null || $text === '') {
                    continue;
                }

                $centerX = ($bounds['left'] + $bounds['right']) / 2;
                $centerY = ($bounds['top'] + $bounds['bottom']) / 2;

                if (
                    $centerX < (float) ($column['min_x'] ?? 0)
                    || $centerX > (float) ($column['max_x'] ?? 0)
                    || $centerY < (float) ($config['row_y_min'] ?? 0)
                    || $centerY > (float) ($config['row_y_max'] ?? 0)
                ) {
                    continue;
                }

                $candidates[] = $centerY;
            }

            sort($candidates);

            $lastY = null;
            $number = 0;

            foreach ($candidates as $candidateY) {
                if ($lastY !== null && abs($candidateY - $lastY) < 20) {
                    continue;
                }

                $rows[] = ['number' => ++$number, 'y' => $candidateY];
                $lastY = $candidateY;
            }
        }

        foreach ($rows as $row) {
            foreach ($config['columns'] ?? [] as $column) {
                $best = null;
                $bestDistance = null;

                foreach ($pageLines as $line) {
                    $text = trim((string) ($line['text'] ?? ''));
                    $bounds = self::bounds($line);

                    if ($bounds === null || $text === '' || preg_match('/^\d{1,2}\.?$/', $text)) {
                        continue;
                    }

                    $centerX = ($bounds['left'] + $bounds['right']) / 2;
                    $centerY = ($bounds['top'] + $bounds['bottom']) / 2;

                    if (
                        $centerX < (float) ($column['min_x'] ?? 0)
                        || $centerX > (float) ($column['max_x'] ?? 0)
                        || abs($centerY - $row['y']) > $tolerance
                    ) {
                        continue;
                    }

                    if (($column['type'] ?? 'text') === 'amount' && self::lastNumber($text) === '') {
                        continue;
                    }

                    $distance = abs($centerY - $row['y']);

                    if ($bestDistance === null || $distance < $bestDistance) {
                        $best = $line;
                        $bestDistance = $distance;
                    }
                }

                if ($best === null) {
                    continue;
                }

                $value = trim((string) ($best['text'] ?? ''));
                $isAmount = ($column['type'] ?? 'text') === 'amount';

                if (! empty($column['pattern']) && preg_match((string) $column['pattern'], $value, $matches)) {
                    $value = $matches[0];
                }

                if ($value === '') {
                    continue;
                }

                $fields[] = self::field(
                    (string) ($column['section'] ?? 'jadual'),
                    'tanggungan_'.$row['number'].'_'.(string) ($column['key'] ?? 'nilai'),
                    'Tanggungan '.$row['number'].' - '.(string) ($column['label'] ?? $column['key'] ?? 'Nilai'),
                    $isAmount ? null : $value,
                    $isAmount ? (float) self::lastNumber($value) : null,
                    round((float) ($best['confidence'] ?? 0.5), 2),
                );
            }
        }

        return $fields;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $config
     * @return array<int, array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}>
     */
    private static function lineIncomeExpense(array $lines, array $config): array
    {
        $pageLines = self::pageLines($lines, (int) ($config['page'] ?? 0));
        $fields = [];
        $tolerance = (float) ($config['y_tolerance'] ?? 45);
        $yMin = (float) ($config['y_min'] ?? 0);
        $yMax = (float) ($config['y_max'] ?? PHP_FLOAT_MAX);

        foreach (['income', 'expense'] as $side) {
            $labelX = $side === 'income'
                ? ($config['income_x'] ?? [0, PHP_FLOAT_MAX])
                : ($config['expense_x'] ?? [0, PHP_FLOAT_MAX]);
            $amountX = $side === 'income'
                ? ($config['income_amount_x'] ?? [0, PHP_FLOAT_MAX])
                : ($config['expense_amount_x'] ?? [0, PHP_FLOAT_MAX]);

            foreach (($config[$side] ?? []) as $label => $definition) {
                $labelLine = self::findLineInRange($pageLines, (string) $label, $labelX, $yMin, $yMax);

                if ($labelLine === null) {
                    continue;
                }

                $amountLine = self::nearestAmountLine($pageLines, $labelLine, $amountX, $tolerance);

                if ($amountLine === null) {
                    continue;
                }

                $amount = self::lastNumber((string) ($amountLine['text'] ?? ''));

                if ($amount === '') {
                    continue;
                }

                $fields[] = self::field(
                    (string) ($definition['section'] ?? 'jadual'),
                    (string) ($definition['key'] ?? $label),
                    (string) ($definition['display'] ?? $label),
                    null,
                    (float) $amount,
                    round((float) ($amountLine['confidence'] ?? 0.5), 2),
                );
            }
        }

        foreach ($config['totals'] ?? [] as $total) {
            $labelLine = self::findLineInRange(
                $pageLines,
                (string) ($total['label'] ?? ''),
                $total['label_x'] ?? [0, PHP_FLOAT_MAX],
                $yMin,
                $yMax,
            );

            if ($labelLine === null) {
                continue;
            }

            $amountLine = self::nearestAmountLine(
                $pageLines,
                $labelLine,
                $total['amount_x'] ?? [0, PHP_FLOAT_MAX],
                $tolerance,
            );

            if ($amountLine === null) {
                continue;
            }

            $amount = self::lastNumber((string) ($amountLine['text'] ?? ''));

            if ($amount === '') {
                continue;
            }

            $fields[] = self::field(
                (string) ($total['section'] ?? 'jadual'),
                (string) ($total['key'] ?? $total['label'] ?? 'jumlah'),
                (string) ($total['display'] ?? $total['label'] ?? 'Jumlah'),
                null,
                (float) $amount,
                round((float) ($amountLine['confidence'] ?? 0.5), 2),
            );
        }

        return $fields;
    }

    /**
     * @param  array<int, array<string, mixed>>  $pageLines
     * @param  array{0:float, 1:float}|array<int, float>  $xRange
     * @return array<string, mixed>|null
     */
    private static function findLineInRange(array $pageLines, string $label, array $xRange, float $yMin, float $yMax): ?array
    {
        $needle = self::norm($label);
        $needleCompact = str_replace(' ', '', $needle);

        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestY = null;

        foreach ($pageLines as $line) {
            $text = self::norm((string) ($line['text'] ?? ''));
            $textCompact = str_replace(' ', '', $text);

            if (! str_contains($text, $needle) && ! str_contains($textCompact, $needleCompact)) {
                continue;
            }

            $bounds = self::bounds($line);

            if ($bounds === null) {
                continue;
            }

            $centerX = ($bounds['left'] + $bounds['right']) / 2;
            $centerY = ($bounds['top'] + $bounds['bottom']) / 2;

            if (
                $centerX < (float) ($xRange[0] ?? 0)
                || $centerX > (float) ($xRange[1] ?? PHP_FLOAT_MAX)
                || $centerY < $yMin
                || $centerY > $yMax
            ) {
                continue;
            }

            if ($bestY === null || $centerY < $bestY) {
                $best = $line;
                $bestY = $centerY;
            }
        }

        return $best;
    }

    /**
     * @param  array<int, array<string, mixed>>  $pageLines
     * @param  array{0:float, 1:float}|array<int, float>  $xRange
     * @return array<string, mixed>|null
     */
    private static function nearestAmountLine(array $pageLines, array $labelLine, array $xRange, float $tolerance): ?array
    {
        $labelBounds = self::bounds($labelLine);

        if ($labelBounds === null) {
            return null;
        }

        $labelY = ($labelBounds['top'] + $labelBounds['bottom']) / 2;
        $best = null;
        $bestDistance = null;

        foreach ($pageLines as $line) {
            $text = trim((string) ($line['text'] ?? ''));
            $bounds = self::bounds($line);

            if ($bounds === null || $text === '' || ! preg_match('/[0-9]/', $text)) {
                continue;
            }

            $centerX = ($bounds['left'] + $bounds['right']) / 2;
            $centerY = ($bounds['top'] + $bounds['bottom']) / 2;

            if (
                $centerX < (float) ($xRange[0] ?? 0)
                || $centerX > (float) ($xRange[1] ?? PHP_FLOAT_MAX)
                || abs($centerY - $labelY) > $tolerance
            ) {
                continue;
            }

            if (preg_match('/^\d{1,2}\.?$/', $text)) {
                continue;
            }

            $distance = abs($centerY - $labelY);

            if ($bestDistance === null || $distance < $bestDistance) {
                $best = $line;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    private static function lastNumber(string $value): string
    {
        if (preg_match_all('/[0-9][0-9,.]*/', $value, $matches)) {
            return str_replace(',', '', end($matches[0]));
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array{left:float, top:float, right:float, bottom:float}|null
     */
    private static function bounds(array $line): ?array
    {
        $box = $line['box'] ?? null;

        if (! is_array($box) || $box === []) {
            return null;
        }

        $xs = array_map(fn ($point) => (float) ($point[0] ?? 0), $box);
        $ys = array_map(fn ($point) => (float) ($point[1] ?? 0), $box);

        return [
            'left' => min($xs),
            'top' => min($ys),
            'right' => max($xs),
            'bottom' => max($ys),
        ];
    }

    public static function isLabelLike(string $text, array $anchorLabels): bool
    {
        $norm = self::norm($text);

        if ($norm === '') {
            return true;
        }

        if (preg_match('/:\s*$/u', $text)) {
            return true;
        }

        foreach ($anchorLabels as $label) {
            if ($norm === self::norm((string) $label)) {
                return true;
            }
        }

        $headings = array_merge(
            ['maklumat', 'keterangan', 'bahagian', 'seksyen', 'permohonan bantuan'],
            (array) config('ocr_templates.maij.stop_words', []),
        );

        foreach ($headings as $heading) {
            $needle = self::norm((string) $heading);

            if ($needle === '') {
                continue;
            }

            if ($norm === $needle || (mb_strlen($needle) > 3 && str_contains($norm, $needle))) {
                return true;
            }
        }

        return false;
    }

    private static function norm(string $value): string
    {
        $value = mb_strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    /**
     * @return array{section:string, field_key:string, label:string, value_text:?string, value_numeric:?float, confidence:float}
     */
    private static function field(
        string $section,
        string $key,
        string $label,
        ?string $text,
        ?float $numeric,
        float $confidence,
    ): array {
        return [
            'section' => $section,
            'field_key' => $key,
            'label' => $label,
            'value_text' => $text,
            'value_numeric' => $numeric,
            'confidence' => $confidence,
        ];
    }
}
