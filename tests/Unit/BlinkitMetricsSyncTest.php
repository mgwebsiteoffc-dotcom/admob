<?php

namespace Tests\Unit;

use App\Jobs\SyncBlinkitDailyMetrics;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlinkitMetricsSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_mtd_report_ingest_upserts_daily_metrics(): void
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Metrics Co', 'slug' => 'metrics-co', 'plan_code' => 'growth', 'status' => 'active',
        ]);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Main', 'slug' => 'metrics-main', 'initials' => 'MC',
        ]);
        $connection = PlatformConnection::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'workspace_id' => $workspace->id,
            'platform' => 'blinkit', 'environment' => 'sandbox', 'status' => 'connected',
        ]);
        $connection->setApiKey('metrics-key-9999');
        $connection->save();

        $campaign = Campaign::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'workspace_id' => $workspace->id,
            'platform_connection_id' => $connection->id, 'platform' => 'blinkit',
            'external_id' => 555001, 'name' => 'Atta PLA', 'asset_type' => 'PRODUCT_LISTING', 'status' => 'ACTIVE',
        ]);

        $csv = "Date,Campaign ID,Impressions,Clicks,CTR,Direct Sales,Indirect Sales,Total Sales,Budget Consumed,ROAS\n"
             ."12/01/2026,555001,42000,1700,4.05,2900,1600,4500,1000,4.5\n";

        Http::fake([
            '*/campaigns/mtd-report*' => Http::response(['data' => 'https://reports.example.com/mtd.csv'], 200),
            'https://reports.example.com/mtd.csv' => Http::response($csv, 200),
        ]);

        (new SyncBlinkitDailyMetrics($connection->id, '12/01/2026'))->handle(app(\App\Services\Tenancy\TenantManager::class));

        $metric = CampaignDailyMetric::withoutGlobalScopes()
            ->where('campaign_id', $campaign->id)
            ->where('date_ist', '2026-12-01')
            ->first();

        $this->assertNotNull($metric);
        $this->assertSame(42000, (int) $metric->impressions);
        $this->assertSame(4500.0, (float) $metric->total_sales);
        $this->assertSame(4.5, (float) $metric->total_roas);

        // Idempotent: running again must not duplicate.
        (new SyncBlinkitDailyMetrics($connection->id, '12/01/2026'))->handle(app(\App\Services\Tenancy\TenantManager::class));
        $this->assertSame(1, CampaignDailyMetric::withoutGlobalScopes()->where('campaign_id', $campaign->id)->count());
    }
}
