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

    public function test_it_reads_values_that_start_close_to_the_label_edge(): void
    {
        $result = [
            'lines' => [
                $this->line(1, 'Poskod', 698, 1739, 115, 26),
                $this->line(1, '81300', 804, 1735, 74, 25),
                $this->line(1, 'Bandar: Johor Bahru', 1072, 1735, 245, 30),
            ],
            'tables' => [],
        ];

        $fields = collect(OcrTemplateMapper::extract($result))->keyBy('field_key');

        $this->assertSame('81300', $fields['poskod']['value_text']);
    }

    public function test_it_extracts_line_based_tanggungan_and_income_tables(): void
    {
        $result = [
            'lines' => [
                $this->line(3, '1', 164, 264, 12, 13),
                $this->line(3, 'Nurul Huda binti Ahmad.', 252, 257, 332, 34),
                $this->line(3, '140905-01-2218', 651, 261, 229, 30),
                $this->line(3, 'SK Kempas', 877, 259, 128, 37),
                $this->line(3, 'RM0.00', 1072, 264, 108, 25),
                $this->line(3, 'Anak', 1201, 261, 81, 32),
                $this->line(3, 'Tinggal bersama', 1340, 266, 152, 25),

                $this->line(3, 'Diri', 363, 1577, 46, 27),
                $this->line(3, '0.00', 564, 1581, 74, 35),
                $this->line(3, 'Makan/Minum', 1005, 1577, 148, 25),
                $this->line(3, '550.00', 1257, 1581, 110, 35),
                $this->line(3, 'JUMLAH PENDAPATAN', 243, 2019, 286, 23),
                $this->line(3, '250.00', 598, 2014, 106, 35),
            ],
            'tables' => [],
        ];

        $fields = collect(OcrTemplateMapper::extract($result))->keyBy('field_key');

        $this->assertSame('Nurul Huda binti Ahmad.', $fields['tanggungan_1_nama']['value_text']);
        $this->assertSame('140905-01-2218', $fields['tanggungan_1_ic']['value_text']);
        $this->assertSame('Anak', $fields['tanggungan_1_hubungan']['value_text']);
        $this->assertEquals(0, $fields['pendapatan_diri']['value_numeric']);
        $this->assertEquals(550, $fields['perbelanjaan_makan']['value_numeric']);
        $this->assertEquals(250, $fields['jumlah_pendapatan']['value_numeric']);
    }

    public function test_it_uses_an_exact_match_for_the_pengesahan_name_label(): void
    {
        $result = [
            'lines' => [
                $this->line(4, 'Dengan Nama Allah S.W.T sesungguhnya saya_', 150, 215, 451, 30),
                $this->line(4, 'Ahmad bin Ismail', 584, 206, 206, 28),
                $this->line(4, 'Haji Razak bin Salleh', 233, 710, 268, 30),
                $this->line(4, 'Nama', 152, 729, 67, 23),
                $this->line(4, 'Ketua Kampung', 247, 756, 208, 35),
                $this->line(4, 'Jawatan', 150, 779, 90, 23),
            ],
            'tables' => [],
        ];

        $fields = collect(OcrTemplateMapper::extract($result))->keyBy('field_key');

        $this->assertSame('Haji Razak bin Salleh', $fields['nama_pengesah']['value_text']);
        $this->assertSame('Ketua Kampung', $fields['jawatan']['value_text']);
    }

    public function test_it_normalises_300_dpi_boxes_to_the_template_canvas(): void
    {
        $result = [
            'page_sizes' => [
                ['page' => 3, 'width' => 2550, 'height' => 3300],
            ],
            'lines' => [
                // 200-DPI template coordinates multiplied by 1.5.
                $this->line(3, 'Nurul Huda binti Ahmad.', 378, 386, 498, 51),
                $this->line(3, 'Diri', 545, 2366, 69, 41),
                $this->line(3, '0.00', 846, 2372, 111, 53),
            ],
            'tables' => [],
        ];

        $fields = collect(OcrTemplateMapper::extract($result))->keyBy('field_key');

        $this->assertSame('Nurul Huda binti Ahmad.', $fields['tanggungan_1_nama']['value_text']);
        $this->assertEquals(0, $fields['pendapatan_diri']['value_numeric']);
    }

    /**
     * @return array<string, mixed>
     */
    private function line(int $page, string $text, int $x, int $y, int $width, int $height): array
    {
        return [
            'page' => $page,
            'text' => $text,
            'confidence' => 0.95,
            'box' => [
                [$x, $y],
                [$x + $width, $y],
                [$x + $width, $y + $height],
                [$x, $y + $height],
            ],
        ];
    }
}
