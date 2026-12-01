<?php

namespace Tests\Feature;

use App\Models\PortalUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalFormDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_user_can_download_blank_maij_form(): void
    {
        $user = PortalUser::factory()->create();

        $response = $this->actingAs($user, 'portal')
            ->get(route('user.forms.borang-bantuan'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertDownload('Borang-Bantuan-MAIJ.pdf');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'user_role' => 'portal',
            'action' => 'form_template_downloaded',
            'category' => 'document',
        ]);
    }

    public function test_guest_cannot_download_blank_maij_form(): void
    {
        $this->get(route('user.forms.borang-bantuan'))
            ->assertRedirect(route('user.login'));
    }

    public function test_portal_applications_page_shows_blank_form_download_link(): void
    {
        $user = PortalUser::factory()->create();

        $this->actingAs($user, 'portal')
            ->get(route('user.applications.index'))
            ->assertOk()
            ->assertSee(route('user.forms.borang-bantuan'));
    }

    public function test_portal_dashboard_shows_blank_form_download_link(): void
    {
        $user = PortalUser::factory()->create();

        $this->actingAs($user, 'portal')
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee(route('user.forms.borang-bantuan'));
    }
}
