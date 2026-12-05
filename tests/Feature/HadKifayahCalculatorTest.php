<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\HadAlKifayahService;
use Database\Seeders\HadKifayahSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HadKifayahCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private function input(): array
    {
        return [
            'pendapatan_pemohon' => 1200,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
            'n_isteri_suami' => 1,
            'n_remaja' => 1,
            'n_kanak_rendah' => 1,
        ];
    }

    public function test_calculator_preview_returns_asnaf_classification(): void
    {
        $this->seed(HadKifayahSettingSeeder::class);
        HadAlKifayahService::bustCache();

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->postJson(route('hadkifayah.preview'), $this->input())
            ->assertOk()
            ->assertJsonPath('status', HadAlKifayahService::STATUS_LAYAK)
            ->assertJsonPath('asnaf_category', 'miskin')
            ->assertJsonPath('income_ratio', 70.3);
    }

    public function test_calculator_page_and_print_report_show_asnaf_classification(): void
    {
        $this->seed(HadKifayahSettingSeeder::class);
        HadAlKifayahService::bustCache();

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('hadkifayah'))
            ->assertOk()
            ->assertSee(__('hadkifayah.assessment.asnaf_category'))
            ->assertSee(__('hadkifayah.assessment.income_ratio'));

        $this->actingAs($admin, 'web')
            ->post(route('hadkifayah.print'), $this->input())
            ->assertOk()
            ->assertSee(__('hadkifayah.print.asnaf_category'))
            ->assertSee(__('hadkifayah.asnaf.miskin'))
            ->assertSee('70.3%');
    }
}
