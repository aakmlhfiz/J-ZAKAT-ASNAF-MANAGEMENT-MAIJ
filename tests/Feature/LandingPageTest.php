<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_has_updated_navigation_and_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="utama"', false)
            ->assertSee('id="ciri"', false)
            ->assertSee('id="bantuan"', false)
            ->assertSee('id="cara"', false)
            ->assertSee('id="faq"', false)
            ->assertSee('id="hubungi"', false)
            ->assertSee(__('landing.assistance.title'))
            ->assertDontSee('#statistik')
            ->assertDontSee('Jumlah Permohonan');
    }

    public function test_landing_page_does_not_query_applicant_statistics(): void
    {
        $queries = [];

        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->get('/')->assertOk();

        $applicantQueries = array_filter(
            $queries,
            fn (string $sql): bool => str_contains($sql, 'profil_asnafs')
        );

        $this->assertEmpty($applicantQueries);
    }
}
