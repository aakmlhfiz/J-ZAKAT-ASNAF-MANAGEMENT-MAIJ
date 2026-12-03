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
            if (str_contains(self::norm((string) $line['text']), $labelNorm)) {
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
            [$value, $confidence] = self::rightValue($pageLines, $labelLine, $anchorLabels);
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
    private static function rightValue(array $pageLines, array $labelLine, array $anchorLabels): array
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

            if ($verticalOverlap <= 0 || $bounds['left'] < $labelBounds['right'] - 5) {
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

            if ($horizontalOverlap <= 0) {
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
