<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $slug): array
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => ucfirst($slug), 'slug' => $slug, 'plan_code' => 'growth', 'status' => 'active',
        ]);
        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Owner '.$slug, 'email' => 'owner@'.$slug.'.in',
            'password' => bcrypt('Password123'), 'role' => 'owner', 'is_active' => true,
        ]);

        return [$org, $user];
    }

    public function test_tenant_only_sees_own_campaigns(): void
    {
        [$orgA, $userA] = $this->tenant('alpha');
        [$orgB, $userB] = $this->tenant('beta');

        Campaign::withoutGlobalScopes()->create([
            'organization_id' => $orgA->id, 'platform' => 'blinkit', 'external_id' => 111,
            'name' => 'Alpha campaign', 'asset_type' => 'PRODUCT_LISTING', 'status' => 'ACTIVE',
        ]);
        Campaign::withoutGlobalScopes()->create([
            'organization_id' => $orgB->id, 'platform' => 'blinkit', 'external_id' => 222,
            'name' => 'Beta campaign', 'asset_type' => 'PRODUCT_LISTING', 'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($userA)->get(route('app.campaigns.index'));
        $response->assertOk();
        $response->assertSee('Alpha campaign');
        $response->assertDontSee('Beta campaign');
    }

    public function test_tenant_cannot_open_another_tenants_campaign(): void
    {
        [$orgA, $userA] = $this->tenant('alpha');
        [$orgB, $userB] = $this->tenant('beta');

        $foreign = Campaign::withoutGlobalScopes()->create([
            'organization_id' => $orgB->id, 'platform' => 'blinkit', 'external_id' => 333,
            'name' => 'Beta secret campaign', 'asset_type' => 'PRODUCT_LISTING', 'status' => 'ACTIVE',
        ]);

        $this->actingAs($userA)->get(route('app.campaigns.show', $foreign))->assertNotFound();
    }

    public function test_team_index_never_leaks_other_orgs(): void
    {
        [$orgA, $userA] = $this->tenant('alpha');
        [$orgB, $userB] = $this->tenant('beta');

        $response = $this->actingAs($userA)->get(route('app.team.index'));
        $response->assertOk();
        $response->assertSee('owner@alpha.in');
        $response->assertDontSee('owner@beta.in');
    }

    public function test_suspended_tenant_gets_suspended_page(): void
    {
        [$org, $user] = $this->tenant('suspect');
        $org->update(['status' => 'suspended', 'suspended_at' => now()]);

        $this->actingAs($user)->get(route('app.dashboard'))->assertForbidden();
    }
}
