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

    public function test_zero_rates_return_under_review_not_a_false_decision(): void
    {
        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => 500,
            'n_dewasa' => 1,
        ]);

        $this->assertFalse($result['rates_configured']);
        $this->assertEquals(0, $result['had_kifayah_total']);
        $this->assertEquals(HadAlKifayahService::STATUS_DALAM_SEMAKAN, $result['status']);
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
    }

    public function test_calculate_handles_defaults_for_missing_inputs(): void
    {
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
}
