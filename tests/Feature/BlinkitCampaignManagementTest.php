<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlinkitCampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => 'Campaign Toolkit Test',
            'slug' => 'campaign-toolkit-test',
            'plan_code' => 'scale',
            'status' => 'active',
        ]);

        return User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Campaign Owner',
            'email' => 'campaign-owner@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    public function test_campaign_toolkit_exposes_live_campaign_keyword_and_creative_workflows(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->get(route('app.campaigns.manage'))
            ->assertOk()
            ->assertSee('Create a PRODUCT_LISTING campaign')
            ->assertSee('Create a BANNER_LISTING campaign')
            ->assertSee('Keyword suggestions & watchlist')
            ->assertSee('Creative asset library')
            ->assertSee('No connected Blinkit advertiser');
    }

    public function test_sync_skips_advertiser_disabled_campaign_types_without_aborting(): void
    {
        $user = $this->owner();
        $organization = Organization::withoutGlobalScopes()->findOrFail($user->organization_id);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Sync Brand',
            'slug' => 'sync-brand',
            'initials' => 'SB',
            'is_active' => true,
        ]);
        $connection = PlatformConnection::create([
            'organization_id' => $organization->id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'driver' => 'blinkit_api',
            'environment' => 'sandbox',
            'status' => 'connected',
            'base_url' => 'https://sandbox.blinkit.test/adservice/api/v1',
        ]);
        $connection->setApiKey('campaign-sync-key-1234');
        $connection->save();

        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/config')) {
                return Http::response(['success' => true, 'data' => [
                    'assets' => ['PRODUCT_LISTING', 'BANNER_LISTING'],
                ]], 200);
            }

            $type = data_get($request->data(), 'campaign_types.0');
            if ($type === 'BANNER_LISTING') {
                return Http::response(['success' => false, 'message' => "['BANNER_LISTING'] are not enabled for given advertiser"], 400);
            }

            return Http::response(['success' => true, 'data' => [
                'campaigns' => [],
                'pagination' => ['has_more_entities' => false],
            ]], 200);
        });

        $this->actingAs($user)
            ->post(route('app.campaigns.sync'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Campaigns refreshed. 0 campaigns are up to date.');

        $this->assertDatabaseHas('platform_connections', [
            'id' => $connection->id,
            'status' => 'connected',
        ]);
        Http::assertSentCount(4); // config + two windows for PRODUCT_LISTING + one rejected optional type
    }

    public function test_product_listing_campaign_is_sent_to_blinkit_and_saved_locally(): void
    {
        $user = $this->owner();
        $organization = Organization::withoutGlobalScopes()->findOrFail($user->organization_id);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Campaign Brand',
            'slug' => 'campaign-brand',
            'initials' => 'CB',
            'is_active' => true,
        ]);
        $connection = PlatformConnection::create([
            'organization_id' => $organization->id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'driver' => 'blinkit_api',
            'environment' => 'sandbox',
            'status' => 'connected',
            'base_url' => 'https://sandbox.blinkit.test/adservice/api/v1',
        ]);
        $connection->setApiKey('campaign-test-key-1234');
        $connection->save();

        Http::fake([
            '*/config' => Http::response(['success' => true, 'data' => ['assets' => ['PRODUCT_LISTING']]], 200),
            '*/campaigns' => Http::response(['success' => true, 'data' => [99123]], 201),
        ]);

        $this->actingAs($user)
            ->post(route('app.campaigns.create-blinkit'), [
                'asset_type' => 'PRODUCT_LISTING',
                'campaign_name' => 'Soap case search',
                'product_ids' => '523812, 523815',
                'campaign_start' => now()->addDay()->toDateString(),
                'campaign_end' => now()->addDays(10)->toDateString(),
                'city_ids' => '-1',
                'total_budget' => 5000,
                'pacing_type' => 'DAILY',
            ])
            ->assertRedirect(route('app.campaigns.index'))
            ->assertSessionHas('status');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/campaigns')
            && data_get($request->data(), 'campaigns_data.0.asset_type') === 'PRODUCT_LISTING'
            && data_get($request->data(), 'campaigns_data.0.campaign_targeting.city_ids') === [-1]);

        $this->assertDatabaseHas('campaigns', [
            'workspace_id' => $workspace->id,
            'external_id' => 99123,
            'name' => 'Soap case search',
            'asset_type' => 'PRODUCT_LISTING',
        ]);
    }

    public function test_campaign_write_without_a_connected_blinkit_account_is_rejected_before_any_api_call(): void
    {
        $user = $this->owner();
        Http::fake();

        $this->actingAs($user)
            ->from(route('app.campaigns.manage'))
            ->post(route('app.campaigns.create-blinkit'), [
                'asset_type' => 'PRODUCT_LISTING',
                'campaign_name' => 'Test search campaign',
                'product_ids' => '523812',
                'campaign_start' => now()->addDay()->toDateString(),
                'campaign_end' => now()->addDays(10)->toDateString(),
                'city_ids' => '-1',
                'total_budget' => 5000,
                'pacing_type' => 'DAILY',
            ])
            ->assertRedirect(route('app.campaigns.manage'))
            ->assertSessionHasErrors('create');

        Http::assertNothingSent();
    }
}
