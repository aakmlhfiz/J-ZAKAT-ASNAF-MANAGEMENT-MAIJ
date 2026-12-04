<?php

namespace App\Services\Ocr;

use App\Models\OcrDocument;
use App\Models\OcrFieldValue;

class OcrFormSchema
{
    private const PAGES = [
        'pemohon' => 1,
        'bantuan' => 2,
        'perubatan' => 2,
        'berdikari' => 2,
        'perumahan' => 2,
        'hutang' => 2,
        'tanggungan' => 3,
        'tempat_tinggal' => 3,
        'pekerjaan' => 3,
        'pendapatan' => 3,
        'perbelanjaan' => 3,
        'pengakuan' => 4,
        'pengesahan' => 4,
    ];

    /**
     * Build the full form schema with the values detected by OCR.
     *
     * @return array{sections: array<string, array<string, mixed>>, total: int, filled: int, percent: int}
     */
    public static function build(OcrDocument $document): array
    {
        $document->loadMissing('fields');

        $config = (array) config('ocr_form_schema.sections', []);
        $detected = $document->fields->keyBy(
            fn (OcrFieldValue $field): string => $field->section.'|'.$field->field_key,
        );

        $sections = [];
        $total = 0;
        $filled = 0;

        foreach ($config as $sectionKey => $section) {
            $fields = [];

            foreach ($section['fields'] ?? [] as $definition) {
                $field = $detected->get($sectionKey.'|'.$definition['key']);
                $value = $field?->effectiveValue();
                $source = self::source($field, $value);

                $fields[] = array_merge($definition, [
                    'section' => $sectionKey,
                    'value' => $value ?? '',
                    'confidence' => $field?->confidence,
                    'verified' => (bool) ($field?->is_verified ?? false),
                    'source' => $source,
                ]);
            }

            foreach ($document->fields as $field) {
                if ($field->section !== $sectionKey) {
                    continue;
                }

                if (collect($section['fields'] ?? [])->contains(fn (array $definition): bool => $definition['key'] === $field->field_key)) {
                    continue;
                }

                $value = $field->effectiveValue();

                $fields[] = [
                    'key' => $field->field_key,
                    'label' => $field->label ?: $field->field_key,
                    'type' => 'text',
                    'section' => $sectionKey,
                    'value' => $value ?? '',
                    'confidence' => $field->confidence,
                    'verified' => (bool) $field->is_verified,
                    'source' => self::source($field, $value),
                ];
            }

            $missing = collect($fields)->filter(fn (array $field): bool => trim((string) $field['value']) === '')->count();

            $sections[$sectionKey] = array_merge($section, [
                'key' => $sectionKey,
                'page' => $section['page'] ?? self::PAGES[$sectionKey] ?? null,
                'fields' => $fields,
                'total' => count($fields),
                'filled' => count($fields) - $missing,
                'missing' => $missing,
            ]);

            $total += count($fields);
            $filled += count($fields) - $missing;
        }

        $knownSections = array_keys($config);
        $unknownFields = $document->fields
            ->filter(fn (OcrFieldValue $field): bool => ! in_array($field->section, $knownSections, true))
            ->values();

        if ($unknownFields->isNotEmpty()) {
            $fields = $unknownFields->map(function (OcrFieldValue $field): array {
                $value = $field->effectiveValue();

                return [
                    'key' => $field->field_key,
                    'label' => $field->label ?: $field->field_key,
                    'type' => 'text',
                    'section' => $field->section,
                    'value' => $value ?? '',
                    'confidence' => $field->confidence,
                    'verified' => (bool) $field->is_verified,
                    'source' => self::source($field, $value),
                ];
            })->all();

            $sections['umum'] = [
                'key' => 'umum',
                'icon' => 'fa-circle-info',
                'fields' => $fields,
                'total' => count($fields),
                'filled' => collect($fields)->filter(fn (array $field): bool => trim((string) $field['value']) !== '')->count(),
                'missing' => collect($fields)->filter(fn (array $field): bool => trim((string) $field['value']) === '')->count(),
            ];

            $total += count($fields);
            $filled += collect($fields)->filter(fn (array $field): bool => trim((string) $field['value']) !== '')->count();
        }

        return [
            'sections' => $sections,
            'total' => $total,
            'filled' => $filled,
            'percent' => $total > 0 ? (int) round(($filled / $total) * 100) : 0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fields(): array
    {
        $fields = [];

        foreach (config('ocr_form_schema.sections', []) as $sectionKey => $section) {
            foreach ($section['fields'] ?? [] as $field) {
                $fields[] = array_merge($field, [
                    'section' => $sectionKey,
                    'page' => $section['page'] ?? self::PAGES[$sectionKey] ?? null,
                ]);
            }
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function definition(string $section, string $key): ?array
    {
        foreach (config('ocr_form_schema.sections', []) as $sectionKey => $definition) {
            if ($sectionKey !== $section) {
                continue;
            }

            foreach ($definition['fields'] ?? [] as $field) {
                if ($field['key'] === $key) {
                    return $field;
                }
            }
        }

        return null;
    }

    private static function source(?OcrFieldValue $field, ?string $value): string
    {
        if ($field === null) {
            return 'empty';
        }

        if ($field->is_verified) {
            return 'manual';
        }

        return $value !== null && trim($value) !== '' ? 'ocr' : 'empty';
    }
}
