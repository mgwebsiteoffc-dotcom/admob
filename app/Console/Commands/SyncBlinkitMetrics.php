<?php

namespace App\Console\Commands;

use App\Jobs\SyncBlinkitDailyMetrics;
use App\Models\PlatformConnection;
use Illuminate\Console\Command;

class SyncBlinkitMetrics extends Command
{
    protected $signature = 'qcomos:sync-blinkit-metrics {--date= : Report date MM/DD/YYYY (IST), defaults to yesterday}';

    protected $description = 'Dispatch daily-metrics report sync for every connected Blinkit connection.';

    public function handle(): int
    {
        $connections = PlatformConnection::withoutGlobalScopes()
            ->where('platform', 'blinkit')
            ->where('status', 'connected')
            ->pluck('id');

        foreach ($connections as $connectionId) {
            SyncBlinkitDailyMetrics::dispatch($connectionId, $this->option('date'));
        }

        $this->info('Dispatched metrics sync for '.$connections->count().' connection(s).');

        return self::SUCCESS;
    }
}
