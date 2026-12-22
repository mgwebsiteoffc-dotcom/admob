<?php

namespace Tests\Feature;

use App\Models\MarketplaceChannelDailyMetric;
use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarketplaceChannelReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_metrics_migration_is_safe_to_retry(): void
    {
        $migration = require database_path('migrations/2026_12_03_000002_create_marketplace_channel_daily_metrics.php');
        $migration->up();

        $this->assertTrue(Schema::hasTable('marketplace_channel_daily_metrics'));
        $this->assertTrue(Schema::hasColumn('marketplace_channel_daily_metrics', 'platform_connection_id'));
    }

    public function test_workspace_can_enable_a_csv_report_feed_without_marketplace_credentials(): void
    {
        [$organization, $owner, $workspace] = $this->tenant('CSV Brand', 'csv-brand');

        $this->actingAs($owner)->post(route('app.settings.connections.report'), [
            'platform' => 'zepto', 'workspace_id' => $workspace->id,
        ])->assertRedirect()->assertSessionHas('status');

        $connection = PlatformConnection::withoutGlobalScopes()->where('organization_id', $organization->id)->where('platform', 'zepto')->firstOrFail();
        $this->assertSame('report_ingest', $connection->driver);
        $this->assertSame('connected', $connection->status);
        $this->assertNull($connection->api_key_encrypted);
        $this->assertNull($connection->base_url);
    }

    public function test_a_tenant_cannot_enable_a_report_feed_for_another_tenants_workspace(): void
    {
        [, $owner] = $this->tenant('Feed Boundary', 'feed-boundary');
        [$otherOrganization, , $foreignWorkspace] = $this->tenant('Foreign Workspace', 'foreign-workspace');

        $this->actingAs($owner)->post(route('app.settings.connections.report'), [
            'platform' => 'zepto', 'workspace_id' => $foreignWorkspace->id,
        ])->assertNotFound();

        $this->assertDatabaseMissing('platform_connections', [
            'organization_id' => $otherOrganization->id,
            'workspace_id' => $foreignWorkspace->id,
            'platform' => 'zepto',
        ]);
    }

    public function test_zepto_csv_aliases_import_to_normalized_channel_metrics(): void
    {
        [$organization, $owner, $workspace] = $this->tenant('Zepto Brand', 'zepto-brand');
        $connection = $this->reportConnection($organization, $workspace, 'zepto');
        $file = UploadedFile::fake()->createWithContent('zepto-daily.csv', implode("\n", [
            'report_date,sku,product,city,qty_sold,gmv,spend,orders,stock',
            '2026-12-01,Z-100,Protein Bar,Delhi,12,2400.00,125.50,10,31',
        ]));

        $this->actingAs($owner)->post(route('app.sales.channels.import'), [
            'connection_id' => $connection->id, 'file' => $file, 'mode' => 'dates',
        ])->assertRedirect(route('app.sales.channels', ['platform' => 'zepto']))
            ->assertSessionHas('status');

        $row = MarketplaceChannelDailyMetric::withoutGlobalScopes()->where('organization_id', $organization->id)->firstOrFail();
        $this->assertSame('zepto', $row->platform);
        $this->assertSame('Z-100', $row->sku_code);
        $this->assertSame('Protein Bar', $row->product_name);
        $this->assertEquals(12, (float) $row->units_sold);
        $this->assertEquals(2400, (float) $row->sales_value);
        $this->assertEquals(125.5, (float) $row->ad_spend);
        $this->assertSame(10, $row->orders);
        $this->assertEquals(31, (float) $row->available_qty);
        $this->assertSame($connection->id, $row->platform_connection_id);
    }

    public function test_refreshing_dates_replaces_only_that_channel_and_workspace(): void
    {
        [$organization, $owner, $workspace] = $this->tenant('Refresh Brand', 'refresh-brand');
        $connection = $this->reportConnection($organization, $workspace, 'instamart');
        MarketplaceChannelDailyMetric::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'workspace_id' => $workspace->id,
            'platform_connection_id' => $connection->id, 'platform' => 'instamart', 'report_date' => '2026-12-01',
            'product_name' => 'Old row', 'units_sold' => 1,
        ]);
        MarketplaceChannelDailyMetric::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'workspace_id' => $workspace->id,
            'platform_connection_id' => $connection->id, 'platform' => 'zepto', 'report_date' => '2026-12-01',
            'product_name' => 'Keep this channel', 'units_sold' => 7,
        ]);
        $file = UploadedFile::fake()->createWithContent('instamart.csv', "date,item_name,city,quantity,revenue\n2026-12-01,New row,Pune,9,1800.50\n");

        $this->actingAs($owner)->post(route('app.sales.channels.import'), [
            'connection_id' => $connection->id, 'file' => $file, 'mode' => 'dates',
        ])->assertRedirect();

        $this->assertDatabaseMissing('marketplace_channel_daily_metrics', ['organization_id' => $organization->id, 'platform' => 'instamart', 'product_name' => 'Old row']);
        $this->assertDatabaseHas('marketplace_channel_daily_metrics', ['organization_id' => $organization->id, 'platform' => 'instamart', 'product_name' => 'New row']);
        $this->assertDatabaseHas('marketplace_channel_daily_metrics', ['organization_id' => $organization->id, 'platform' => 'zepto', 'product_name' => 'Keep this channel']);
    }

    public function test_marketplace_report_page_shows_channel_totals_and_is_tenant_scoped(): void
    {
        [$organization, $owner, $workspace] = $this->tenant('Private Channel', 'private-channel');
        [$otherOrganization, , $otherWorkspace] = $this->tenant('Other Channel', 'other-channel');
        $connection = $this->reportConnection($organization, $workspace, 'zepto');
        $otherConnection = $this->reportConnection($otherOrganization, $otherWorkspace, 'zepto');
        MarketplaceChannelDailyMetric::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'workspace_id' => $workspace->id, 'platform_connection_id' => $connection->id,
            'platform' => 'zepto', 'report_date' => '2026-12-01', 'product_name' => 'Own product', 'sales_value' => 1500,
        ]);
        MarketplaceChannelDailyMetric::withoutGlobalScopes()->create([
            'organization_id' => $otherOrganization->id, 'workspace_id' => $otherWorkspace->id, 'platform_connection_id' => $otherConnection->id,
            'platform' => 'zepto', 'report_date' => '2026-12-01', 'product_name' => 'Other private product', 'sales_value' => 9999,
        ]);

        $this->actingAs($owner)->get(route('app.sales.channels'))
            ->assertOk()->assertSee('Own product')->assertSee('1,500.00')->assertDontSee('Other private product')->assertDontSee('9,999.00');
    }

    public function test_another_tenant_cannot_import_using_a_foreign_channel_connection(): void
    {
        [$organization, $owner, $workspace] = $this->tenant('Import Boundary', 'import-boundary');
        [$otherOrganization, , $otherWorkspace] = $this->tenant('Foreign Feed', 'foreign-feed');
        $this->reportConnection($otherOrganization, $otherWorkspace, 'zepto');
        $foreignConnection = PlatformConnection::withoutGlobalScopes()->where('organization_id', $otherOrganization->id)->firstOrFail();
        $file = UploadedFile::fake()->createWithContent('report.csv', "date,sku,units_sold\n2026-12-01,X-1,1\n");

        $this->actingAs($owner)->post(route('app.sales.channels.import'), [
            'connection_id' => $foreignConnection->id, 'file' => $file, 'mode' => 'append',
        ])->assertNotFound();

        $this->assertSame(0, MarketplaceChannelDailyMetric::withoutGlobalScopes()->where('organization_id', $organization->id)->count());
    }

    private function reportConnection(Organization $organization, Workspace $workspace, string $platform): PlatformConnection
    {
        return PlatformConnection::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'workspace_id' => $workspace->id,
            'platform' => $platform, 'driver' => 'report_ingest', 'environment' => 'production',
            'status' => 'connected', 'settings' => ['ingest_mode' => 'csv'],
        ]);
    }

    private function tenant(string $name, string $slug): array
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => $name, 'slug' => $slug, 'plan_code' => 'growth', 'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);
        $owner = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'name' => 'Channel Owner',
            'email' => $slug.'@example.test', 'password' => bcrypt('Password123'),
            'role' => 'owner', 'is_active' => true,
        ]);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'name' => 'Main Workspace', 'slug' => 'main-workspace', 'is_active' => true,
        ]);
        return [$organization, $owner, $workspace];
    }
}
