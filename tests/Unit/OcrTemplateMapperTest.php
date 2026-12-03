<?php

namespace Tests\Unit;

use App\Services\Ocr\OcrTemplateMapper;
use Tests\TestCase;

class OcrTemplateMapperTest extends TestCase
{
    public function test_it_maps_anchor_fields_and_structure_tables(): void
    {
        $result = [
            'lines' => [
                [
                    'page' => 1,
                    'text' => 'Nama Pemohon',
                    'confidence' => 0.9,
                    'box' => [[10, 10], [120, 10], [120, 24], [10, 24]],
                ],
                [
                    'page' => 1,
                    'text' => 'Ali Bin Abu',
                    'confidence' => 0.92,
                    'box' => [[130, 10], [260, 10], [260, 24], [130, 24]],
                ],
            ],
            'tables' => [
                [
                    'page' => 3,
                    'rows' => [
                        ['Bil', 'Sumber Pendapatan', 'RM', 'Bil', 'Perbelanjaan Bulanan', 'RM'],
                        ['1', 'Diri', '1500', '1', 'Makan/Minum', '500'],
                    ],
                ],
            ],
        ];

        $fields = collect(OcrTemplateMapper::extract($result))->keyBy('field_key');

        $this->assertSame('Ali Bin Abu', $fields['nama']['value_text']);
        $this->assertEquals(1500, $fields['pendapatan_diri']['value_numeric']);
        $this->assertEquals(500, $fields['perbelanjaan_makan']['value_numeric']);
    }
}
