<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\PlatformConnection;
use App\Models\SystemJobMonitor;
use App\Services\Blinkit\BlinkitClient;
use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pull the Blinkit MTD report for yesterday (IST), download the CSV and
 * upsert per-campaign daily metrics. Read-only and idempotent: rows are
 * keyed on campaign_id + date_ist.
 */
class SyncBlinkitDailyMetrics implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $backoff = 300;

    public function __construct(
        public readonly int $connectionId,
        public readonly ?string $reportDate = null, // MM/DD/YYYY (IST)
    ) {}

    public function handle(TenantManager $tenants): void
    {
        $connection = PlatformConnection::withoutGlobalScopes()->find($this->connectionId);
        if (! $connection || ! $connection->isConnected()) {
            return;
        }

        $monitor = SystemJobMonitor::begin(self::class, $connection->organization_id);

        try {
            $tenants->runFor($connection->organization, function () use ($connection) {
                $reportDate = $this->reportDate ?? now('Asia/Kolkata')->subDay()->format('m/d/Y');
                $url = BlinkitClient::for($connection)->mtdReport($reportDate);

                if (! $url) {
                    return; // no report published for that date yet
                }

                $csv = Http::timeout(60)->get($url)->body();
                $this->ingest($csv, $connection);
            });

            $monitor->complete();
        } catch (\Throwable $e) {
            $monitor->fail($e->getMessage());
            throw $e;
        }
    }

    private function ingest(string $csv, PlatformConnection $connection): void
    {
        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $csv)));
        if (count($lines) < 2) {
            return;
        }

        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($lines)));

        // Map Blinkit report headers (with known variants) to our columns.
        $map = [
            'campaign_id' => ['campaign id', 'campaign_id', 'campaignid'],
            'date' => ['date', 'date_ist', 'day'],
            'impressions' => ['impressions'],
            'clicks' => ['clicks'],
            'ctr' => ['ctr', 'ctr %', 'ctr%'],
            'reach' => ['reach', 'unique reach'],
            'direct_sales' => ['direct sales', 'direct_sales'],
            'indirect_sales' => ['indirect sales', 'indirect_sales'],
            'total_sales' => ['total sales', 'total_sales', 'sales'],
            'budget_consumed' => ['budget consumed', 'spend', 'budget_consumed'],
            'direct_roas' => ['direct roas', 'direct_roas'],
            'indirect_roas' => ['indirect roas', 'indirect_roas'],
            'total_roas' => ['total roas', 'roas', 'total_roas'],
            'direct_atc' => ['direct atc', 'direct_atc'],
            'indirect_atc' => ['indirect atc', 'indirect_atc'],
        ];

        $cols = [];
        foreach ($map as $field => $variants) {
            foreach ($variants as $v) {
                $idx = array_search($v, $header, true);
                if ($idx !== false) {
                    $cols[$field] = $idx;
                    break;
                }
            }
        }

        if (! isset($cols['campaign_id'], $cols['date'])) {
            Log::warning('Blinkit MTD report: unrecognised header', ['header' => $header]);
            return;
        }

        foreach ($lines as $line) {
            $row = str_getcsv($line);
            $externalId = (int) ($row[$cols['campaign_id']] ?? 0);
            if (! $externalId) {
                continue;
            }

            $campaign = Campaign::withoutGlobalScopes()
                ->where('platform_connection_id', $connection->id)
                ->where('external_id', $externalId)
                ->first();

            if (! $campaign) {
                continue; // campaign arrives via the campaign sync job
            }

            $date = $this->parseDate($row[$cols['date']] ?? null);
            if (! $date) {
                continue;
            }

            $num = fn (string $field) => isset($cols[$field]) ? (float) preg_replace('/[^\d.\-]/', '', (string) ($row[$cols[$field]] ?? 0)) : 0;
            $int = fn (string $field) => (int) round($num($field));

            CampaignDailyMetric::withoutGlobalScopes()->updateOrCreate(
                ['campaign_id' => $campaign->id, 'date_ist' => $date],
                [
                    'organization_id' => $connection->organization_id,
                    'impressions' => $int('impressions'),
                    'clicks' => $int('clicks'),
                    'ctr' => $num('ctr'),
                    'reach' => $int('reach'),
                    'direct_atc' => $int('direct_atc'),
                    'indirect_atc' => $int('indirect_atc'),
                    'direct_sales' => $num('direct_sales'),
                    'indirect_sales' => $num('indirect_sales'),
                    'total_sales' => $num('total_sales'),
                    'budget_consumed' => $num('budget_consumed'),
                    'direct_roas' => $num('direct_roas'),
                    'indirect_roas' => $num('indirect_roas'),
                    'total_roas' => $num('total_roas'),
                ]
            );
        }
    }

    private function parseDate(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $ts = strtotime(str_replace('/', '-', trim($value)));

        return $ts ? date('Y-m-d', $ts) : null;
    }
}
