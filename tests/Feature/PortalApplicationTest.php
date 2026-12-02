<?php

namespace Tests\Feature;

use App\Events\RealtimeResourceChanged;
use App\Models\Application;
use App\Models\HadKifayahSetting;
use App\Models\PortalUser;
use App\Models\ProfilAsnaf;
use App\Services\HadAlKifayahService;
use Database\Seeders\HadKifayahSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_saves_assistance_type_and_documents(): void
    {
        Storage::fake('local');

        $user = PortalUser::factory()->create();

        $file = UploadedFile::fake()->create('ic.pdf', 100, 'application/pdf');

        $this->actingAs($user, 'portal')->post(route('user.applications.store'), [
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
            'n_isteri_suami' => 1,
            'n_ibu_bapa' => 0,
            'n_dewasa_tidak_bekerja' => 0,
            'n_dewasa_bekerja_tanggung' => 0,
            'n_ipt' => 0,
            'n_remaja' => 0,
            'n_kanak_rendah' => 1,
            'n_kanak_tadika' => 0,
            'n_kanak_tidak_bersekolah' => 0,
            'n_kanak_bawah_5' => 0,
            'monthly_income' => 1500,
            'assistance_type' => 'Sara Hidup',
            'assistance_frequency' => 'monthly',
            'ic_document' => $file,
        ])->assertRedirect();

        $application = Application::latest('id')->first();

        $this->assertEquals('Sara Hidup', $application->assistance_type);
        $this->assertEquals('monthly', $application->assistance_frequency);
        $this->assertNotNull($application->ic_document);
        $this->assertEquals('draft', $application->status);
        $this->assertEquals('bandar', $application->lokasi);
        $this->assertEquals('percuma', $application->status_rumah);
        $this->assertEquals(3, $application->household_count);
    }

    public function test_submit_populates_maij_profile_and_application_result(): void
    {
        $this->seed(HadKifayahSettingSeeder::class);

        foreach (HadAlKifayahService::categories() as $category) {
            HadKifayahSetting::where('kategori', $category)
                ->where('lokasi', 'luar_bandar')
                ->where('status_rumah', 'berbayar')
                ->update(['nilai' => $category === HadAlKifayahService::CATEGORY_HEAD ? 1200 : 250]);
        }
        HadAlKifayahService::bustCache();

        $user = PortalUser::factory()->create(['ic_no' => '900101011234']);
        $application = Application::create([
            'user_id' => $user->id,
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'lokasi' => 'luar_bandar',
            'status_rumah' => 'berbayar',
            'household_count' => 5,
            'n_isteri_suami' => 1,
            'n_ibu_bapa' => 0,
            'n_dewasa_tidak_bekerja' => 0,
            'n_dewasa_bekerja_tanggung' => 0,
            'n_ipt' => 1,
            'n_remaja' => 1,
            'n_kanak_rendah' => 1,
            'n_kanak_tadika' => 0,
            'n_kanak_tidak_bersekolah' => 0,
            'n_kanak_bawah_5' => 0,
            'monthly_income' => 800,
            'status' => 'draft',
        ]);

        $this->actingAs($user, 'portal')
            ->post(route('user.applications.submit', $application->id))
            ->assertRedirect(route('user.applications.show', $application->id));

        $profile = ProfilAsnaf::where('ic', '900101011234')->firstOrFail();
        $application->refresh();

        $this->assertEquals('luar_bandar', $profile->lokasi);
        $this->assertEquals('berbayar', $profile->status_rumah);
        $this->assertEquals('sewa', $profile->perumahan);
        $this->assertEquals(1, $profile->n_isteri_suami);
        $this->assertEquals(1, $profile->n_ipt);
        $this->assertEquals(1, $profile->n_remaja);
        $this->assertEquals(1, $profile->n_kanak_rendah);
        $this->assertEquals(4, $profile->bilangan_tanggungan);
        $this->assertGreaterThan(0, (float) $profile->had_kifayah);
        $this->assertEquals($profile->had_kifayah, $application->had_kifayah_result);
    }

    public function test_submit_broadcasts_realtime_application_update(): void
    {
        Event::fake([RealtimeResourceChanged::class]);

        $user = PortalUser::factory()->create(['ic_no' => '900101011234']);
        $application = Application::create([
            'user_id' => $user->id,
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
            'household_count' => 1,
            'monthly_income' => 800,
            'status' => 'draft',
        ]);

        $this->actingAs($user, 'portal')
            ->post(route('user.applications.submit', $application->id))
            ->assertRedirect(route('user.applications.show', $application->id));

        Event::assertDispatched(RealtimeResourceChanged::class, function (RealtimeResourceChanged $event) use ($user) {
            return $event->resource === 'application'
                && $event->action === 'submitted'
                && $event->portalUserId === $user->id;
        });
    }

    public function test_status_page_requires_authentication(): void
    {
        $this->get(route('user.applications.status'))->assertRedirect(route('user.login'));
    }

    public function test_status_and_show_pages_render(): void
    {
        $user = PortalUser::factory()->create(['ic_no' => '900101011234']);

        $application = Application::create([
            'user_id' => $user->id,
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'status' => 'under_review',
            'submitted_at' => now(),
            'assistance_type' => 'Sara Hidup',
        ]);

        $this->actingAs($user, 'portal')->get(route('user.applications.status'))
            ->assertOk();

        $this->actingAs($user, 'portal')->get(route('user.applications.show', $application->id))
            ->assertOk();
    }
}
