<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\PlatformConnection;
use App\Models\SystemJobMonitor;
use App\Services\Blinkit\BlinkitClient;
use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Pull the last 30 days of campaigns for one Blinkit connection.
 * Read-only and idempotent (updateOrCreate keyed on external_id).
 */
class SyncBlinkitConnection implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 120;

    public function __construct(public readonly int $connectionId) {}

    public function handle(TenantManager $tenants): void
    {
        $connection = PlatformConnection::withoutGlobalScopes()->find($this->connectionId);
        if (! $connection || ! $connection->isConnected()) {
            return;
        }

        $monitor = SystemJobMonitor::begin(self::class, $connection->organization_id);

        try {
            $tenants->runFor($connection->organization, function () use ($connection) {
                $client = BlinkitClient::for($connection);
                $page = 1;

                do {
                    $result = $client->searchCampaigns([
                        'from_date' => now()->subDays(30)->format('m/d/Y'),
                        'to_date' => now()->format('m/d/Y'),
                        'campaign_types' => config('qcomos.blinkit.campaign_types'),
                        'status' => ['DRAFT', 'UNDER_REVIEW', 'SCHEDULED', 'ACTIVE', 'ON_HOLD', 'COMPLETED', 'STOPPED', 'INVALID'],
                        'page_number' => $page,
                    ]);

                    foreach ($result['campaigns'] ?? [] as $row) {
                        Campaign::updateOrCreate(
                            ['workspace_id' => $connection->workspace_id, 'platform' => 'blinkit', 'external_id' => $row['campaign_id']],
                            [
                                'organization_id' => $connection->organization_id,
                                'platform_connection_id' => $connection->id,
                                'name' => $row['campaign_name'],
                                'asset_type' => $row['campaign_type'],
                                'status' => $row['campaign_status'],
                                'pacing_type' => $row['pacing_type'] ?? null,
                                'budget' => $row['campaign_budget'] ?? 0,
                                'start_date' => $this->parseDate($row['campaign_start'] ?? null),
                                'end_date' => $this->parseDate($row['campaign_end'] ?? null),
                                'city_ids' => $row['targeted_city_ids'] ?? [],
                                'raw' => $row,
                                'last_synced_at' => now(),
                            ]
                        );
                    }

                    $hasMore = $result['pagination']['has_more_entities'] ?? false;
                    $page++;
                } while ($hasMore && $page <= 100);

                $connection->markSynced();
            });

            $monitor->complete();
        } catch (\Throwable $e) {
            $connection->markError($e->getMessage());
            $monitor->fail($e->getMessage());
            throw $e;
        }
    }

    private function parseDate(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $ts = strtotime(str_replace('/', '-', $value));

        return $ts ? date('Y-m-d', $ts) : null;
    }
}
