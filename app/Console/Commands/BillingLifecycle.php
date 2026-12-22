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
            ->whereDoesntHave('subscriptions', function ($query) {
                $query->where('status', 'past_due')->whereNotNull('grace_ends_at')->where('grace_ends_at', '>', now());
            })
            ->get();

        foreach ($suspend as $org) {
            $org->update(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => 'Trial expired and invoice unpaid after grace period.']);
        }

        $paymentGraceExpired = Subscription::withoutGlobalScopes()
            ->where('status', 'past_due')
            ->whereNotNull('grace_ends_at')
            ->where('grace_ends_at', '<', now())
            ->get();
        $paymentSuspended = 0;
        foreach ($paymentGraceExpired->groupBy('organization_id') as $organizationId => $subscriptions) {
            $hasActiveCoverage = Subscription::withoutGlobalScopes()
                ->where('organization_id', $organizationId)
                ->whereIn('status', ['active', 'trialing'])
                ->where(function ($query) {
                    $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now());
                })->exists();
            if ($hasActiveCoverage) continue;
            $org = Organization::withoutGlobalScopes()->find($organizationId);
            $hasCurrentPlanDebt = $org && $subscriptions->contains(fn (Subscription $subscription) => $subscription->plan_code === $org->plan_code);
            if ($hasCurrentPlanDebt && $org->status !== 'suspended') {
                $org->update([
                    'status' => 'suspended', 'suspended_at' => now(),
                    'suspension_reason' => 'Razorpay renewal remained unpaid after the billing grace period.',
                ]);
                $paymentSuspended++;
            }
        }

        $this->info(sprintf('Trials expired: %d, suspended after trial grace: %d, suspended after payment grace: %d.', $expired->count(), $suspend->count(), $paymentSuspended));

        return self::SUCCESS;
    }
}
