<?php

namespace App\Services\Tenancy;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TenantManager
{
    public function setCurrent(?Organization $organization): void
    {
        if ($organization) {
            app()->instance('currentOrganization', $organization);
        } else {
            app()->forgetInstance('currentOrganization');
        }
    }

    public function current(): ?Organization
    {
        return app()->bound('currentOrganization') ? app('currentOrganization') : null;
    }

    public function resolveForUser(?User $user): ?Organization
    {
        if (! $user) {
            return null;
        }

        if ($user->is_superadmin && session('superadmin_org_id')) {
            return Organization::withoutGlobalScopes()->find(session('superadmin_org_id'));
        }

        if (! $user->organization_id) {
            return null;
        }

        return Organization::withoutGlobalScopes()->find($user->organization_id);
    }

    /**
     * Run a callback inside a tenant context (used by jobs, commands, superadmin impersonation).
     */
    public function runFor(Organization $organization, callable $callback): mixed
    {
        $previous = $this->current();
        $this->setCurrent($organization);
        try {
            return $callback($organization);
        } finally {
            $previous ? $this->setCurrent($previous) : $this->setCurrent(null);
        }
    }

    /**
     * Platform-level stats for the superadmin panel. Cached briefly.
     */
    public function platformStats(): array
    {
        return Cache::remember('superadmin:platform_stats', 60, function () {
            $orgs = Organization::withoutGlobalScopes();
            $active = (clone $orgs)->whereIn('status', ['active', 'trialing'])->count();

            return [
                'tenants_total' => (clone $orgs)->count(),
                'tenants_active' => $active,
                'tenants_trialing' => (clone $orgs)->where('status', 'trialing')->count(),
                'tenants_suspended' => (clone $orgs)->where('status', 'suspended')->count(),
                'tenants_past_due' => (clone $orgs)->where('status', 'past_due')->count(),
                'users_total' => User::withoutGlobalScopes()->where('is_active', true)->count(),
                'mrr' => (int) (clone $orgs)->whereIn('status', ['active', 'past_due'])->sum('mrr'),
                'arr' => (int) (clone $orgs)->whereIn('status', ['active', 'past_due'])->sum('mrr') * 12,
                'new_tenants_30d' => (clone $orgs)->where('created_at', '>=', now()->subDays(30))->count(),
                'churned_30d' => (clone $orgs)->where('status', 'cancelled')->where('updated_at', '>=', now()->subDays(30))->count(),
                'invoices_overdue' => DB::table('invoices')->where('status', 'open')->where('due_at', '<', now())->count(),
                'revenue_mtd' => (int) DB::table('invoices')->where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
                'open_tickets' => DB::table('support_tickets')->whereIn('status', ['open', 'pending'])->count(),
                'failed_jobs' => DB::table('failed_jobs')->count(),
            ];
        });
    }

    public function flushStats(): void
    {
        Cache::forget('superadmin:platform_stats');
    }

    /**
     * Onboard a new tenant: org + owner + subscription + defaults.
     */
    public function onboard(array $data): Organization
    {
        return DB::transaction(function () use ($data) {
            $planCode = $data['plan_code'] ?? config('qcomos.default_plan');
            $plan = config('qcomos.plans.'.$planCode, config('qcomos.plans.growth'));

            $org = Organization::create([
                'name' => $data['company'],
                'slug' => Organization::uniqueSlug($data['company']),
                'billing_email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'gstin' => $data['gstin'] ?? null,
                'plan_code' => $planCode,
                'status' => $data['status'] ?? 'trialing',
                'trial_ends_at' => now()->addDays(config('qcomos.trial_days')),
                'seats_limit' => $plan['seats'] ?? 5,
                'workspaces_limit' => $plan['workspaces'] ?? 1,
                'platforms_limit' => $plan['platforms'] ?? 1,
                'mrr' => (int) ($plan['price'] ?? 0),
            ]);

            $workspace = Workspace::create([
                'organization_id' => $org->id,
                'name' => $data['brand_name'] ?? $data['company'],
                'slug' => Organization::uniqueSlug($data['brand_name'] ?? $data['company']),
                'category' => $data['category'] ?? null,
                'initials' => strtoupper(substr($data['brand_name'] ?? $data['company'], 0, 2)),
            ]);

            $user = User::create([
                'organization_id' => $org->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'owner',
                'email_verified_at' => now(),
                'accepted_at' => now(),
            ]);

            Subscription::create([
                'organization_id' => $org->id,
                'plan_code' => $planCode,
                'status' => $org->status === 'trialing' ? 'trialing' : 'active',
                'amount' => $plan['price'] ?? 0,
                'trial_ends_at' => $org->trial_ends_at,
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ]);

            $this->flushStats();

            return $org;
        });
    }
}