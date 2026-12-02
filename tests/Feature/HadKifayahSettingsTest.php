<?php

namespace Tests\Feature;

use App\Events\HadKifayahRecalculationProgress;
use App\Events\RealtimeResourceChanged;
use App\Models\Admin;
use App\Models\HadKifayahSetting;
use App\Models\ProfilAsnaf;
use App\Services\HadAlKifayahService;
use Database\Seeders\HadKifayahSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class HadKifayahSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HadKifayahSettingSeeder::class);
        config(['app.super_admin_emails' => ['super@test.com']]);
        HadAlKifayahService::bustCache();
    }

    private function superAdmin(): Admin
    {
        return Admin::factory()->create(['email' => 'super@test.com']);
    }

    public function test_super_admin_can_update_rates_with_audit_and_updated_by(): void
    {
        Event::fake([RealtimeResourceChanged::class]);

        $admin = $this->superAdmin();
        $setting = HadKifayahSetting::where('kategori', HadAlKifayahService::CATEGORY_HEAD)
            ->where('lokasi', 'bandar')
            ->where('status_rumah', 'percuma')
            ->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('hadkifayah.settings.update'), [
                'rows' => [
                    ['id' => $setting->id, 'nilai' => 1750, 'status' => 'active'],
                ],
            ])
            ->assertRedirect(route('hadkifayah.settings'));

        $this->assertDatabaseHas('had_kifayah_settings', [
            'id' => $setting->id,
            'nilai' => 1750,
            'updated_by_admin_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'hadkifayah_rates_updated',
            'category' => 'system',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('hadkifayah.settings'))
            ->assertOk()
            ->assertSee($admin->name);

        Event::assertDispatched(RealtimeResourceChanged::class, function (RealtimeResourceChanged $event) {
            return $event->resource === 'hadkifayah' && $event->action === 'rates_updated';
        });
    }

    public function test_normal_admin_cannot_update_rates(): void
    {
        $admin = Admin::factory()->create(['email' => 'normal@test.com']);
        $setting = HadKifayahSetting::firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('hadkifayah.settings.update'), [
                'rows' => [
                    ['id' => $setting->id, 'nilai' => 1750, 'status' => 'active'],
                ],
            ])
            ->assertForbidden();
    }

    public function test_super_admin_can_recalculate_all_profiles(): void
    {
        Event::fake([HadKifayahRecalculationProgress::class]);

        $admin = $this->superAdmin();

        foreach (HadAlKifayahService::categories() as $category) {
            HadKifayahSetting::where('kategori', $category)
                ->where('lokasi', 'bandar')
                ->where('status_rumah', 'percuma')
                ->update(['nilai' => $category === HadAlKifayahService::CATEGORY_HEAD ? 1500 : 100]);
        }
        HadAlKifayahService::bustCache();

        $profile = ProfilAsnaf::create([
            'nama' => 'Ali Bin Abu',
            'ic' => '900101011234',
            'pendapatan' => 1000,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
            'status_kelayakan' => 'Tidak Layak',
            'had_kifayah' => 0,
            'ai_score' => 0,
        ]);

        $this->actingAs($admin, 'web')
            ->post(route('hadkifayah.settings.recalculate'))
            ->assertRedirect(route('hadkifayah.settings'));

        $profile->refresh();

        $this->assertSame(HadAlKifayahService::STATUS_LAYAK, $profile->status_kelayakan);
        $this->assertGreaterThan(0, (float) $profile->had_kifayah);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'hadkifayah_recalculated',
            'category' => 'system',
        ]);

        Event::assertDispatched(HadKifayahRecalculationProgress::class, function (HadKifayahRecalculationProgress $event) {
            return ($event->progress['status'] ?? null) === 'completed';
        });
    }
}
