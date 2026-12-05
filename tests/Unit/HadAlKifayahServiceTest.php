<?php

namespace Tests\Unit;

use App\Models\HadKifayahSetting;
use App\Services\HadAlKifayahService;
use Database\Seeders\HadKifayahSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HadAlKifayahServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HadKifayahSettingSeeder::class);
        HadAlKifayahService::bustCache();
    }

    private function configureRates(): void
    {
        $rates = [
            HadAlKifayahService::CATEGORY_HEAD => 1000,
            HadAlKifayahService::CATEGORY_ADULT => 300,
            HadAlKifayahService::CATEGORY_ADULT_STUDY => 500,
            HadAlKifayahService::CATEGORY_TEEN => 250,
            HadAlKifayahService::CATEGORY_CHILD_SCHOOL => 200,
            HadAlKifayahService::CATEGORY_CHILD_NOT_SCHOOL => 150,
            HadAlKifayahService::CATEGORY_CHILD_UNDER_5 => 100,
        ];

        foreach ($rates as $category => $value) {
            HadKifayahSetting::where('kategori', $category)
                ->where('lokasi', 'bandar')
                ->where('status_rumah', 'percuma')
                ->update(['nilai' => $value]);
        }

        HadAlKifayahService::bustCache();
    }

    private function zeroRates(): void
    {
        HadKifayahSetting::query()->update(['nilai' => 0]);
        HadAlKifayahService::bustCache();
    }

    public function test_zero_rates_return_under_review_not_a_false_decision(): void
    {
        $this->zeroRates();

        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 500,
            'n_dewasa' => 1,
        ]);

        $this->assertFalse($result['rates_configured']);
        $this->assertEquals(0, $result['had_kifayah_total']);
        $this->assertEquals(HadAlKifayahService::STATUS_DALAM_SEMAKAN, $result['status']);
        $this->assertEquals('dalam_semakan', $result['asnaf_category']);
        $this->assertNull($result['income_ratio']);
    }

    public function test_calculate_returns_layak_when_income_below_had_kifayah(): void
    {
        $this->configureRates();

        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 500,
            'n_dewasa' => 1,
            'n_remaja_bersekolah' => 2,
        ]);

        $this->assertTrue($result['rates_configured']);
        $this->assertGreaterThan(0, $result['had_kifayah_total']);
        $this->assertLessThan(0, $result['baki']);
        $this->assertEquals(HadAlKifayahService::STATUS_LAYAK, $result['status']);
        $this->assertEquals('fakir', $result['asnaf_category']);
        $this->assertNotNull($result['income_ratio']);
        $this->assertArrayHasKey('breakdown', $result);
        $this->assertIsArray($result['reasoning']);
        $this->assertGreaterThanOrEqual(50, $result['confidence']);
    }

    public function test_calculate_returns_tidak_layak_when_income_above_had_kifayah(): void
    {
        $this->configureRates();

        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 10000,
            'n_dewasa' => 0,
        ]);

        $this->assertGreaterThan(0, $result['had_kifayah_total']);
        $this->assertGreaterThan(0, $result['baki']);
        $this->assertEquals(HadAlKifayahService::STATUS_TIDAK_LAYAK, $result['status']);
        $this->assertEquals('tidak_layak', $result['asnaf_category']);
    }

    public function test_classifies_miskin_between_half_and_full_had_kifayah(): void
    {
        $this->configureRates();

        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 800,
            'n_dewasa' => 1,
        ]);

        $this->assertEquals(1300, $result['had_kifayah_total']);
        $this->assertEquals(HadAlKifayahService::STATUS_LAYAK, $result['status']);
        $this->assertEquals('miskin', $result['asnaf_category']);
        $this->assertEquals(61.5, $result['income_ratio']);
    }

    public function test_asnaf_classification_boundaries_follow_the_official_definitions(): void
    {
        $this->configureRates();

        $cases = [
            ['income' => 499.99, 'expected' => 'fakir'],
            ['income' => 500.00, 'expected' => 'miskin'],
            ['income' => 999.99, 'expected' => 'miskin'],
            ['income' => 1000.00, 'expected' => 'tidak_layak'],
        ];

        foreach ($cases as $case) {
            $result = HadAlKifayahService::calculate([
                'pendapatan_pemohon' => $case['income'],
            ]);

            $this->assertEquals(1000, $result['had_kifayah_total']);
            $this->assertEquals($case['expected'], $result['asnaf_category']);
        }
    }

    public function test_calculate_handles_defaults_for_missing_inputs(): void
    {
        $this->zeroRates();

        $result = HadAlKifayahService::calculate([]);

        $this->assertArrayHasKey('pendapatan_total', $result);
        $this->assertArrayHasKey('baki', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertEquals(0, $result['pendapatan_total']);
        $this->assertEquals(HadAlKifayahService::STATUS_DALAM_SEMAKAN, $result['status']);
    }

    public function test_calculate_returns_consistent_results(): void
    {
        $this->configureRates();

        $input = [
            'pendapatan_pemohon' => 1500,
            'n_dewasa' => 1,
            'n_kanak_bawah_5' => 1,
        ];

        $first = HadAlKifayahService::calculate($input);
        $second = HadAlKifayahService::calculate($input);

        $this->assertEquals($first['had_kifayah_total'], $second['had_kifayah_total']);
        $this->assertEquals($first['status'], $second['status']);
        $this->assertEquals($first['confidence'], $second['confidence']);
    }

    public function test_calculate_includes_maij_composition_in_breakdown(): void
    {
        $this->configureRates();

        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 2000,
            'n_dewasa' => 1,
            'n_dewasa_bersekolah' => 2,
            'n_kanak_bawah_5' => 3,
        ]);

        $labels = array_map(fn ($item) => $item['label'], $result['breakdown']);
        $joined = implode(' ', $labels);

        $this->assertStringContainsString('Dewasa', $joined);
        $this->assertStringContainsString('Dewasa Bersekolah', $joined);
        $this->assertStringContainsString('Kanak-Kanak Bawah 5', $joined);
    }

    public function test_location_and_house_status_change_the_rate(): void
    {
        $this->configureRates();
        HadKifayahSetting::where('kategori', HadAlKifayahService::CATEGORY_HEAD)
            ->where('lokasi', 'bandaraya')
            ->where('status_rumah', 'berbayar')
            ->update(['nilai' => 2000]);
        HadAlKifayahService::bustCache();

        $bandar = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 0,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
        ]);
        $bandaraya = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 0,
            'lokasi' => 'bandaraya',
            'status_rumah' => 'berbayar',
        ]);

        $this->assertEquals(1000, $bandar['had_kifayah_total']);
        $this->assertEquals(2000, $bandaraya['had_kifayah_total']);
    }

    public function test_official_august_2025_rates_reproduce_the_five_slide_rows(): void
    {
        $cases = [
            ['counts' => [], 'bandar' => 831.25, 'luar_bandar' => 806.25],
            ['counts' => ['n_dewasa' => 1], 'bandar' => 1093.75, 'luar_bandar' => 1068.75],
            ['counts' => ['n_dewasa' => 1, 'n_remaja_bersekolah' => 1], 'bandar' => 1443.75, 'luar_bandar' => 1418.75],
            ['counts' => ['n_dewasa' => 1, 'n_remaja_bersekolah' => 1, 'n_kanak_bersekolah' => 1], 'bandar' => 1706.25, 'luar_bandar' => 1681.25],
            ['counts' => ['n_dewasa' => 1, 'n_remaja_bersekolah' => 1, 'n_kanak_bersekolah' => 1, 'n_kanak_bawah_5' => 1], 'bandar' => 1956.25, 'luar_bandar' => 1931.25],
        ];

        foreach ($cases as $case) {
            $bandar = HadAlKifayahService::calculate($case['counts'] + ['lokasi' => 'bandar']);
            $luar = HadAlKifayahService::calculate($case['counts'] + ['lokasi' => 'luar_bandar']);

            $this->assertTrue($bandar['rates_configured']);
            $this->assertEquals($case['bandar'], $bandar['had_kifayah_total']);
            $this->assertEquals($case['luar_bandar'], $luar['had_kifayah_total']);
        }

        $bandaraya = HadAlKifayahService::calculate(['lokasi' => 'bandaraya']);
        $berbayar = HadAlKifayahService::calculate(['lokasi' => 'bandar', 'status_rumah' => 'berbayar']);

        $this->assertEquals(831.25, $bandaraya['had_kifayah_total']);
        $this->assertEquals(831.25, $berbayar['had_kifayah_total']);
    }

    public function test_absent_category_without_rate_does_not_block_a_decision(): void
    {
        $withoutMissingCategory = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 0,
            'n_dewasa' => 0,
        ]);
        $withMissingCategory = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 0,
            'n_dewasa_bersekolah' => 1,
        ]);

        $this->assertTrue($withoutMissingCategory['rates_configured']);
        $this->assertNotEquals(HadAlKifayahService::STATUS_DALAM_SEMAKAN, $withoutMissingCategory['status']);
        $this->assertFalse($withMissingCategory['rates_configured']);
        $this->assertEquals(HadAlKifayahService::STATUS_DALAM_SEMAKAN, $withMissingCategory['status']);
    }

    public function test_medical_assistance_uses_the_official_tiers(): void
    {
        $this->configureRates();

        $cases = [
            ['income' => 1000, 'cost' => 100, 'expected' => 300.0],
            ['income' => 500, 'cost' => 100, 'expected' => 500.0],
            ['income' => 500, 'cost' => 1000, 'expected' => 700.0],
            ['income' => 500, 'cost' => 2000, 'expected' => 1000.0],
            ['income' => 2000, 'cost' => 100, 'expected' => 0.0],
        ];

        foreach ($cases as $case) {
            $result = HadAlKifayahService::calculate([
                'pendapatan_pemohon' => $case['income'],
                'n_dewasa' => 0,
                'kos_sebut_harga_perubatan' => $case['cost'],
            ]);

            $this->assertEquals($case['expected'], $result['bantuan_perubatan']);
        }
    }
}
