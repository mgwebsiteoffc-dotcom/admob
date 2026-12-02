<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Subscription;
use Illuminate\Console\Command;

/**
 * Daily billing lifecycle: expired trials become past_due, and tenants that
 * stay past_due beyond the grace window are suspended.
 */
class BillingLifecycle extends Command
{
    protected $signature = 'qcomos:billing-lifecycle';

    protected $description = 'Transition expired trials to past_due and suspend long-overdue tenants.';

    public function handle(): int
    {
        $expired = Organization::withoutGlobalScopes()
            ->where('status', 'trialing')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())
            ->get();

        foreach ($expired as $org) {
            $org->update(['status' => 'past_due']);
            Subscription::withoutGlobalScopes()
                ->where('organization_id', $org->id)
                ->where('status', 'trialing')
                ->update(['status' => 'past_due']);
        }

        $graceDays = (int) config('qcomos.billing_grace_days', 7);
        $suspend = Organization::withoutGlobalScopes()
            ->where('status', 'past_due')
            ->where('trial_ends_at', '<', now()->subDays($graceDays))
            ->get();

        foreach ($suspend as $org) {
            $org->update(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => 'Trial expired and invoice unpaid after grace period.']);
        }

        $this->info(sprintf('Trials expired: %d, suspended: %d.', $expired->count(), $suspend->count()));

        return self::SUCCESS;
    }
}
