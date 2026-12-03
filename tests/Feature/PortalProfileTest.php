<?php

namespace Tests\Feature;

use App\Models\PortalUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_user_can_update_profile_fields(): void
    {
        $user = PortalUser::factory()->create();

        $this->actingAs($user, 'portal')
            ->put(route('user.profile.update'), [
                'name' => 'Ahmad Updated',
                'phone' => '0199999999',
                'address' => 'No 1, Jalan Test',
                'district' => 'Johor Bahru',
                'mukim' => 'Mukim Test',
                'occupation' => 'Guru',
                'marital_status' => 'married',
                'monthly_income' => 2500,
                'state' => 'Johor',
                'postcode' => '80000',
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertSame('Ahmad Updated', $user->name);
        $this->assertSame('Mukim Test', $user->mukim);
        $this->assertSame('Guru', $user->occupation);
        $this->assertSame('married', $user->marital_status);
        $this->assertSame('2500.00', $user->monthly_income);
    }
}
