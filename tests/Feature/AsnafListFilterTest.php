<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ProfilAsnaf;
use App\Services\HadAlKifayahService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsnafListFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_asnaf_list_filters_by_status(): void
    {
        $admin = Admin::factory()->create();

        ProfilAsnaf::factory()->create([
            'nama' => 'Asnaf Layak',
            'status_kelayakan' => HadAlKifayahService::STATUS_LAYAK,
        ]);
        ProfilAsnaf::factory()->create([
            'nama' => 'Asnaf Tidak Layak',
            'status_kelayakan' => HadAlKifayahService::STATUS_TIDAK_LAYAK,
        ]);
        ProfilAsnaf::factory()->create([
            'nama' => 'Asnaf Semakan',
            'status_kelayakan' => HadAlKifayahService::STATUS_DALAM_SEMAKAN,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('viewprofile.index', ['status' => HadAlKifayahService::STATUS_LAYAK]))
            ->assertOk()
            ->assertSee('Asnaf Layak')
            ->assertDontSee('Asnaf Tidak Layak')
            ->assertDontSee('Asnaf Semakan');
    }

    public function test_history_route_redirects_to_merged_asnaf_list(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('history', ['status' => 'Layak', 'search' => 'Ali']))
            ->assertRedirect(route('viewprofile.index', ['status' => 'Layak', 'search' => 'Ali']));
    }
}
