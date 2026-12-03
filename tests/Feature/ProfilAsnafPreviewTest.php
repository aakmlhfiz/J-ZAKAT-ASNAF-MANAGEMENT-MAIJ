<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\HadKifayahSetting;
use App\Services\HadAlKifayahService;
use Database\Seeders\HadKifayahSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilAsnafPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HadKifayahSettingSeeder::class);
        HadAlKifayahService::bustCache();
    }

    public function test_zero_rates_do_not_produce_a_false_eligibility_decision(): void
    {
        HadKifayahSetting::query()->update(['nilai' => 0]);
        HadAlKifayahService::bustCache();

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->postJson(route('profilasnaf.preview'), [
                'pendapatan' => 500,
                'n_isteri_suami' => 1,
                'lokasi' => 'bandar',
                'status_rumah' => 'percuma',
            ])
            ->assertOk()
            ->assertJson([
                'status' => HadAlKifayahService::STATUS_DALAM_SEMAKAN,
                'rates_configured' => false,
                'had_kifayah_total' => 0,
            ]);
    }

    public function test_configured_maij_rate_is_used_in_preview(): void
    {
        foreach (HadAlKifayahService::categories() as $category) {
            HadKifayahSetting::where('kategori', $category)
                ->where('lokasi', 'bandar')
                ->where('status_rumah', 'percuma')
                ->update(['nilai' => $category === HadAlKifayahService::CATEGORY_HEAD ? 1500 : 100]);
        }
        HadAlKifayahService::bustCache();

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->postJson(route('profilasnaf.preview'), [
                'pendapatan' => 1000,
                'lokasi' => 'bandar',
                'status_rumah' => 'percuma',
            ])
            ->assertOk()
            ->assertJson([
                'status' => HadAlKifayahService::STATUS_LAYAK,
                'rates_configured' => true,
                'had_kifayah_total' => 1500,
            ]);
    }

    public function test_household_category_above_twenty_is_rejected(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->postJson(route('profilasnaf.preview'), [
                'pendapatan' => 500,
                'n_isteri_suami' => 21,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('n_isteri_suami');
    }
}
