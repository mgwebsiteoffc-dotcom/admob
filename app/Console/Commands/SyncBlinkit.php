<?php

namespace App\Console\Commands;

use App\Jobs\SyncBlinkitConnection;
use App\Models\PlatformConnection;
use Illuminate\Console\Command;

class SyncBlinkit extends Command
{
    protected $signature = 'qcomos:sync-blinkit {--connection= : Sync a single connection id}';

    protected $description = 'Dispatch a campaign sync job for every connected Blinkit connection.';

    public function handle(): int
    {
        $query = PlatformConnection::withoutGlobalScopes()
            ->where('platform', 'blinkit')
            ->where('status', 'connected');

        if ($id = $this->option('connection')) {
            $query->where('id', (int) $id);
        }

        $count = 0;
        foreach ($query->pluck('id') as $connectionId) {
            SyncBlinkitConnection::dispatch($connectionId);
            $count++;
        }

        $this->info("Dispatched sync for {$count} Blinkit connection(s).");

        return self::SUCCESS;
    }
}
