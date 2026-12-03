<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Application;
use App\Models\PortalUser;
use App\Models\ProfilAsnaf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPortalApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function application(array $overrides = []): Application
    {
        $user = PortalUser::factory()->create(['ic_no' => '900101011234']);

        return Application::create(array_merge([
            'user_id' => $user->id,
            'full_name' => 'Ali Bin Abu',
            'ic_no' => '900101011234',
            'phone' => '0123456789',
            'email' => $user->email,
            'lokasi' => 'bandar',
            'status_rumah' => 'percuma',
            'household_count' => 1,
            'monthly_income' => 800,
            'status' => 'submitted',
            'submitted_at' => now(),
        ], $overrides));
    }

    public function test_admin_can_view_portal_applications(): void
    {
        $admin = Admin::factory()->create();
        $application = $this->application();

        $this->actingAs($admin, 'web')
            ->get(route('admin.portal-applications.index'))
            ->assertOk()
            ->assertSee($application->application_no)
            ->assertSee('Ali Bin Abu');
    }

    public function test_opening_application_marks_it_under_review(): void
    {
        $admin = Admin::factory()->create();
        $application = $this->application();

        $this->actingAs($admin, 'web')
            ->get(route('admin.portal-applications.show', $application->id))
            ->assertOk();

        $this->assertSame('under_review', $application->refresh()->status);
    }

    public function test_admin_can_approve_an_application(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = Admin::factory()->create();
        $application = $this->application();

        ProfilAsnaf::create([
            'nama' => 'Ali Bin Abu',
            'ic' => '900101011234',
            'pendapatan' => 800,
            'status_kelayakan' => 'Layak',
            'approval_status' => 'pending',
        ]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.portal-applications.approve', $application->id))
            ->assertRedirect(route('admin.portal-applications.show', $application->id));

        $this->assertSame('approved', $application->refresh()->status);
        $this->assertDatabaseHas('profil_asnafs', [
            'ic' => '900101011234',
            'approval_status' => 'approved',
        ]);
    }
}
