<?php

namespace Tests\Feature;

use App\Events\RealtimeResourceChanged;
use App\Models\Application;
use App\Models\HadKifayahSetting;
use App\Models\Notification;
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

    public function test_store_generates_next_application_number_after_gaps(): void
    {
        $user = PortalUser::factory()->create();
        $year = date('Y');

        foreach (['0003', '0004'] as $sequence) {
            Application::create([
                'user_id' => $user->id,
                'application_no' => "APP-{$year}-{$sequence}",
                'full_name' => 'Existing Applicant',
                'ic_no' => '900101011234',
                'phone' => '0123456789',
                'email' => $user->email,
                'status' => 'draft',
            ]);
        }

        $this->actingAs($user, 'portal')->post(route('user.applications.store'), [
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
            'n_isteri_suami' => 0,
            'n_ibu_bapa' => 0,
            'n_dewasa_tidak_bekerja' => 0,
            'n_dewasa_bekerja_tanggung' => 0,
            'n_ipt' => 0,
            'n_remaja' => 0,
            'n_kanak_rendah' => 0,
            'n_kanak_tadika' => 0,
            'n_kanak_tidak_bersekolah' => 0,
            'n_kanak_bawah_5' => 0,
            'monthly_income' => 1500,
        ])->assertRedirect();

        $application = Application::latest('id')->first();

        $this->assertSame("APP-{$year}-0005", $application->application_no);
        $this->assertSame('draft', $application->status);
    }

    public function test_portal_user_can_mark_all_personal_notifications_as_read(): void
    {
        $user = PortalUser::factory()->create();

        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => 'test',
            'title' => 'Test',
            'body' => 'Test notification',
        ]);

        $this->actingAs($user, 'portal')
            ->post(route('user.notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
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
            'kos_sebut_harga_perubatan' => 100,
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
        $this->assertEquals(100, (float) $profile->kos_sebut_harga_perubatan);
        $this->assertEquals(-1500, (float) $profile->jumlah_nilai_perubatan);
        $this->assertEquals(700, (float) $profile->bantuan_perubatan);
        $this->assertEquals(700, (float) $application->bantuan_perubatan);
    }

    public function test_portal_user_can_edit_and_update_a_draft(): void
    {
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
            ->get(route('user.applications.edit', $application->id))
            ->assertOk()
            ->assertSee('Ali Bin Abu');

        $this->actingAs($user, 'portal')
            ->put(route('user.applications.update', $application->id), [
                'full_name' => 'Ali Bin Abu Updated',
                'ic_no' => '900101011234',
                'phone' => '0199999999',
                'email' => $user->email,
                'lokasi' => 'luar_bandar',
                'status_rumah' => 'berbayar',
                'n_isteri_suami' => 1,
                'n_ibu_bapa' => 0,
                'n_dewasa_tidak_bekerja' => 0,
                'n_dewasa_bekerja_tanggung' => 0,
                'n_ipt' => 0,
                'n_remaja' => 0,
                'n_kanak_rendah' => 0,
                'n_kanak_tadika' => 0,
                'n_kanak_tidak_bersekolah' => 0,
                'n_kanak_bawah_5' => 0,
                'monthly_income' => 900,
                'kos_sebut_harga_perubatan' => 150,
            ])
            ->assertRedirect(route('user.applications.show', $application->id));

        $application->refresh();

        $this->assertEquals('Ali Bin Abu Updated', $application->full_name);
        $this->assertEquals('luar_bandar', $application->lokasi);
        $this->assertEquals('berbayar', $application->status_rumah);
        $this->assertEquals(2, $application->household_count);
        $this->assertEquals(150, (float) $application->kos_sebut_harga_perubatan);
        $this->assertEquals('draft', $application->status);
    }

    public function test_submitted_application_cannot_be_edited(): void
    {
        $user = PortalUser::factory()->create();
        $application = Application::create([
            'user_id' => $user->id,
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->actingAs($user, 'portal')
            ->get(route('user.applications.edit', $application->id))
            ->assertRedirect(route('user.applications.show', $application->id))
            ->assertSessionHas('error');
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
            'assistance_frequency' => 'monthly',
        ]);

        $this->actingAs($user, 'portal')->get(route('user.applications.status'))
            ->assertOk()
            ->assertSee('Sara Hidup');

        $this->actingAs($user, 'portal')->get(route('user.applications.show', $application->id))
            ->assertOk()
            ->assertSee(__('applications.show.assistance_section'))
            ->assertSee('Sara Hidup')
            ->assertSee(__('applications.frequency.monthly'));
    }

    public function test_create_page_groups_assistance_types(): void
    {
        $user = PortalUser::factory()->create();

        $this->actingAs($user, 'portal')
            ->get(route('user.applications.create'))
            ->assertOk()
            ->assertSee(__('applications.create.summary_title'))
            ->assertSee(__('applications.create.section_personal'))
            ->assertSee(__('applications.create.review_title'))
            ->assertSee('<optgroup label="Sara Hidup">', false)
            ->assertSee('<optgroup label="Perubatan &amp; Dialisis">', false)
            ->assertSee('<optgroup label="Pendidikan">', false)
            ->assertSee('<optgroup label="Sewa Rumah &amp; Kecemasan">', false)
            ->assertSee('<option value="Perubatan">Perubatan</option>', false)
            ->assertSee('<option value="Dialisis">Dialisis</option>', false);
    }
}
