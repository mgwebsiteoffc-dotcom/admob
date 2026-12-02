<?php

namespace Database\Seeders;

use App\Models\AuditPack;
use App\Models\AutomationRule;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\Claim;
use App\Models\ClaimEvent;
use App\Models\FeatureFlag;
use App\Models\Invoice;
use App\Models\ManagedServicePlan;
use App\Models\Organization;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformConnection;
use App\Models\ReconException;
use App\Models\Settlement;
use App\Models\SettlementLine;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the platform: one superadmin, feature flags, a platform
     * announcement, and one fully-worked demo client (Asha Foods) with
     * campaigns, settlements, exceptions, claims and invoices.
     */
    public function run(): void
    {
        $this->seedSuperAdmin();
        $this->seedFeatureFlags();
        $this->seedAnnouncement();
        $this->seedDemoClient();
    }

    private function seedSuperAdmin(): void
    {
        User::withoutGlobalScopes()->updateOrCreate(
            ['email' => config('qcomos.superadmin.email')],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make(config('qcomos.superadmin.password')),
                'role' => 'superadmin',
                'is_superadmin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
                'organization_id' => null,
            ]
        );
    }

    private function seedFeatureFlags(): void
    {
        $flags = [
            ['key' => 'blinkit_writes', 'description' => 'Allow Blinkit write operations (create/update/stop campaigns).', 'is_enabled' => true],
            ['key' => 'automation_engine', 'description' => 'Run due automation rules on schedule.', 'is_enabled' => true],
            ['key' => 'recon_imports', 'description' => 'Allow tenants to import settlement CSVs.', 'is_enabled' => true],
            ['key' => 'api_v1', 'description' => 'Expose the Sanctum-authenticated v1 API.', 'is_enabled' => true],
            ['key' => 'visual_campaign_uploads', 'description' => 'Creative asset uploads for visual campaign types.', 'is_enabled' => false],
        ];

        foreach ($flags as $flag) {
            FeatureFlag::updateOrCreate(['key' => $flag['key']], $flag);
        }
    }

    private function seedAnnouncement(): void
    {
        PlatformAnnouncement::updateOrCreate(
            ['title' => 'Welcome to QcomOS'],
            [
                'body' => 'Blinkit-first ads automation and reconciliation is live. Zepto and Instamart report ingestion arrives next quarter.',
                'level' => 'info',
                'audience' => 'all',
                'is_active' => true,
                'published_at' => now(),
            ]
        );
    }

    private function seedDemoClient(): void
    {
        if (Organization::withoutGlobalScopes()->where('slug', 'asha-foods')->exists()) {
            return;
        }

        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Asha Foods',
            'slug' => 'asha-foods',
            'legal_name' => 'Asha Foods Private Limited',
            'gstin' => '27AABCA1234F1Z5',
            'billing_email' => 'finance@ashafoods.in',
            'phone' => '+91 98110 22334',
            'country' => 'IN',
            'timezone' => 'Asia/Kolkata',
            'plan_code' => 'scale',
            'status' => 'active',
            'seats_limit' => 15,
            'workspaces_limit' => 3,
            'platforms_limit' => 3,
            'mrr' => 59999,
        ]);

        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name' => 'Asha Foods',
            'slug' => 'asha-foods-main',
            'initials' => 'AF',
            'color' => '#5B54E8',
            'category' => 'Packaged foods',
            'sku_count' => 48,
            'is_active' => true,
        ]);

        $owner = User::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name' => 'Asha Verma',
            'email' => 'asha@ashafoods.in',
            'password' => Hash::make('DemoPass123'),
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
            'accepted_at' => now(),
        ]);

        User::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name' => 'Rohan Iyer',
            'email' => 'rohan@ashafoods.in',
            'password' => Hash::make('DemoPass123'),
            'role' => 'ads_manager',
            'is_active' => true,
            'email_verified_at' => now(),
            'accepted_at' => now(),
        ]);

        User::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name' => 'Meera Nair',
            'email' => 'meera@ashafoods.in',
            'password' => Hash::make('DemoPass123'),
            'role' => 'finance_approver',
            'is_active' => true,
            'email_verified_at' => now(),
            'accepted_at' => now(),
        ]);

        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'plan_code' => 'scale',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'amount' => 59999,
            'seats' => 15,
            'current_period_start' => now()->startOfMonth(),
            'current_period_end' => now()->endOfMonth(),
        ]);

        $connection = PlatformConnection::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'driver' => 'blinkit_api',
            'environment' => 'sandbox',
            'status' => 'connected',
            'remote_account_name' => 'Asha Foods (sandbox)',
            'created_by' => $owner->id,
            'last_synced_at' => now(),
        ]);

        $this->seedCampaigns($org, $workspace, $connection);
        $settlement = $this->seedSettlement($org, $workspace, $owner);
        $this->seedClaims($org, $workspace, $settlement, $owner);
        $this->seedInvoices($org);
        $this->seedAutomation($org, $workspace, $owner);

        SupportTicket::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'reference' => 'TKT-DEMO01',
            'subject' => 'How do visual campaigns get reviewed?',
            'category' => 'onboarding',
            'priority' => 'normal',
            'status' => 'open',
            'body' => 'We want to launch a banner campaign. What is the creative review process?',
        ]);

        ManagedServicePlan::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'plan_code' => 'recon_scale',
            'status' => 'active',
            'platforms_limit' => 3,
            'orders_limit' => 100000,
            'monthly_fee' => 34999,
            'recovery_fee_pct' => 8,
            'ops_lead' => 'Kavita S.',
            'ops_analyst' => 'Arjun D.',
            'reviewer' => 'Priya M.',
            'started_on' => now()->subMonths(2)->toDateString(),
            'renews_on' => now()->addMonth()->startOfMonth()->toDateString(),
            'is_active' => true,
        ]);
    }

    private function seedCampaigns(Organization $org, Workspace $workspace, PlatformConnection $connection): void
    {
        $campaigns = [
            ['name' => 'Atta & Flours — Search PLA', 'asset_type' => 'PRODUCT_LISTING', 'status' => 'ACTIVE', 'budget' => 45000, 'spend' => 31240, 'sales' => 187600],
            ['name' => 'Ghee 500ml — Booster', 'asset_type' => 'BRAND_BOOSTER', 'status' => 'ACTIVE', 'budget' => 30000, 'spend' => 22100, 'sales' => 99300],
            ['name' => 'Festive Combos — Story', 'asset_type' => 'STORY_DIY', 'status' => 'SCHEDULED', 'budget' => 25000, 'spend' => 0, 'sales' => 0],
            ['name' => 'Snacks — Recommendation', 'asset_type' => 'PRODUCT_RECOMMENDATION', 'status' => 'ACTIVE', 'budget' => 38000, 'spend' => 29850, 'sales' => 104200],
            ['name' => 'Oils — Search PLA', 'asset_type' => 'PRODUCT_LISTING', 'status' => 'COMPLETED', 'budget' => 20000, 'spend' => 19800, 'sales' => 61400],
        ];

        foreach ($campaigns as $i => $data) {
            $campaign = Campaign::withoutGlobalScopes()->create([
                'organization_id' => $org->id,
                'workspace_id' => $workspace->id,
                'platform_connection_id' => $connection->id,
                'platform' => 'blinkit',
                'external_id' => 900001 + $i,
                'name' => $data['name'],
                'asset_type' => $data['asset_type'],
                'status' => $data['status'],
                'pacing_type' => 'SCHEDULED',
                'budget' => $data['budget'],
                'spend' => $data['spend'],
                'sales' => $data['sales'],
                'impressions' => $data['spend'] * 42,
                'clicks' => $data['spend'] * 1.7,
                'start_date' => now()->subDays(21)->toDateString(),
                'end_date' => now()->addDays(9)->toDateString(),
                'last_synced_at' => now(),
            ]);

            for ($d = 13; $d >= 0; $d--) {
                $daySpend = $data['spend'] > 0 ? round($data['spend'] / 14 * (0.8 + ($d % 5) * 0.1), 2) : 0;
                $impressions = (int) ($daySpend * 42);
                $clicks = (int) ($daySpend * 1.7);
                CampaignDailyMetric::withoutGlobalScopes()->create([
                    'organization_id' => $org->id,
                    'campaign_id' => $campaign->id,
                    'date_ist' => now()->subDays($d)->toDateString(),
                    'impressions' => $impressions,
                    'clicks' => $clicks,
                    'ctr' => $impressions > 0 ? round(100 * $clicks / $impressions, 2) : 0,
                    'direct_sales' => $daySpend * 2.9,
                    'indirect_sales' => $daySpend * 1.6,
                    'total_sales' => $daySpend * 4.5,
                    'budget_consumed' => $daySpend,
                    'total_roas' => $daySpend > 0 ? 4.5 : 0,
                ]);
            }
        }
    }

    private function seedSettlement(Organization $org, Workspace $workspace, User $owner): Settlement
    {
        $settlement = Settlement::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'reference' => 'BLK-NOV-W2',
            'platform' => 'blinkit',
            'period_from' => now()->subDays(14)->toDateString(),
            'period_to' => now()->subDays(7)->toDateString(),
            'period_start' => now()->subDays(14)->toDateString(),
            'period_end' => now()->subDays(7)->toDateString(),
            'status' => 'processed',
            'line_count' => 6,
            'matched_count' => 4,
            'exception_count' => 2,
            'expected_amount' => 412300,
            'actual_amount' => 396150,
            'variance' => -16150,
            'orders_count' => 6120,
            'imported_by' => $owner->id,
        ]);

        $lines = [
            ['order_ref' => 'ORD-10101', 'sku' => 'ATTA-5KG', 'expected_amount' => 82400, 'actual_amount' => 82400, 'match_status' => 'matched', 'reason' => null],
            ['order_ref' => 'ORD-10102', 'sku' => 'GHEE-500', 'expected_amount' => 61900, 'actual_amount' => 61900, 'match_status' => 'matched', 'reason' => null],
            ['order_ref' => 'ORD-10103', 'sku' => 'OIL-1L', 'expected_amount' => 74200, 'actual_amount' => 74200, 'match_status' => 'matched', 'reason' => null],
            ['order_ref' => 'ORD-10104', 'sku' => 'SNACK-COMBO', 'expected_amount' => 54800, 'actual_amount' => 54800, 'match_status' => 'matched', 'reason' => null],
            ['order_ref' => 'ORD-10105', 'sku' => 'ATTA-10KG', 'expected_amount' => 96300, 'actual_amount' => 85500, 'match_status' => 'exception', 'reason' => 'short_settlement', 'fees_charged' => 10800],
            ['order_ref' => 'ORD-10106', 'sku' => 'GHEE-1L', 'expected_amount' => 42700, 'actual_amount' => 37350, 'match_status' => 'exception', 'reason' => 'commission_overcharge', 'fees_charged' => 5350],
        ];

        foreach ($lines as $line) {
            SettlementLine::withoutGlobalScopes()->create($line + [
                'organization_id' => $org->id,
                'settlement_id' => $settlement->id,
                'workspace_id' => $workspace->id,
                'platform' => 'blinkit',
                'line_type' => 'order',
                'variance' => $line['actual_amount'] - $line['expected_amount'],
                'match_confidence' => $line['match_status'] === 'matched' ? 1.0 : 0.62,
            ]);
        }

        return $settlement;
    }

    private function seedClaims(Organization $org, Workspace $workspace, Settlement $settlement, User $owner): void
    {
        $exception = ReconException::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'settlement_id' => $settlement->id,
            'reference' => 'EXC-DEMO001',
            'type' => 'short_settlement',
            'priority' => 'high',
            'platform' => 'blinkit',
            'title' => 'Short Settlement — ORD-10105',
            'description' => 'Received ₹10,800 less than expected on ATTA-10KG lines.',
            'amount' => 10800,
            'status' => 'claim_raised',
            'detected_on' => now()->subDays(6)->toDateString(),
        ]);

        ReconException::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'settlement_id' => $settlement->id,
            'reference' => 'EXC-DEMO002',
            'type' => 'commission_overcharge',
            'priority' => 'medium',
            'platform' => 'blinkit',
            'title' => 'Commission Overcharge — ORD-10106',
            'description' => 'Commission charged at 12.5% against the contracted 10%.',
            'amount' => 5350,
            'status' => 'open',
            'detected_on' => now()->subDays(6)->toDateString(),
        ]);

        $claim = Claim::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'recon_exception_id' => $exception->id,
            'reference' => 'CLM-DEMO001',
            'status' => 'under_review',
            'stage' => 'under_review',
            'subject' => 'Short settlement recovery — ORD-10105',
            'amount_claimed' => 10800,
            'recovered_amount' => 0,
            'portal_case_id' => 'BLK-73412-882',
            'filed_on' => now()->subDays(5)->toDateString(),
        ]);

        $exception->update(['claim_id' => $claim->id]);

        foreach ([
            ['event' => 'claim.raised', 'from_status' => null, 'to_status' => 'evidence_ready', 'note' => 'Claim created from reconciliation exception.'],
            ['event' => 'claim.advanced', 'from_status' => 'evidence_ready', 'to_status' => 'submitted', 'note' => 'Filed on brand portal.'],
            ['event' => 'claim.advanced', 'from_status' => 'submitted', 'to_status' => 'under_review', 'note' => 'Platform acknowledged; under review.'],
        ] as $event) {
            ClaimEvent::withoutGlobalScopes()->create($event + [
                'organization_id' => $org->id,
                'claim_id' => $claim->id,
                'actor_user_id' => $owner->id,
            ]);
        }

        AuditPack::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'name' => 'Nov W2 Blinkit audit',
            'period_label' => 'Nov W2',
            'platform' => 'blinkit',
            'status' => 'ready',
            'manifest' => ['settlements' => 1, 'lines' => 6, 'exceptions' => 2, 'claims' => 1],
            'generated_by' => $owner->id,
            'expires_at' => now()->addDays(30),
        ]);
    }

    private function seedInvoices(Organization $org): void
    {
        Invoice::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'number' => 'INV-'.now()->subMonth()->format('Ym').'-DEMO1',
            'status' => 'paid',
            'currency' => 'INR',
            'subtotal' => 59999,
            'tax' => 10800,
            'total' => 70799,
            'period_start' => now()->subMonth()->startOfMonth()->toDateString(),
            'period_end' => now()->subMonth()->endOfMonth()->toDateString(),
            'due_at' => now()->subMonth()->startOfMonth()->addDays(7),
            'paid_at' => now()->subMonth()->startOfMonth()->addDays(3),
            'payment_method' => 'bank_transfer',
            'line_items' => [['description' => 'AdPilot Scale — monthly', 'amount' => 59999]],
        ]);

        Invoice::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'number' => 'INV-'.now()->format('Ym').'-DEMO2',
            'status' => 'open',
            'currency' => 'INR',
            'subtotal' => 59999,
            'tax' => 10800,
            'total' => 70799,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'due_at' => now()->startOfMonth()->addDays(7),
            'line_items' => [['description' => 'AdPilot Scale — monthly', 'amount' => 59999]],
        ]);
    }

    private function seedAutomation(Organization $org, Workspace $workspace, User $owner): void
    {
        AutomationRule::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'name' => 'ROAS scaler',
            'description' => 'Add 15% budget when ROAS is above 4.',
            'rule_type' => 'budget_scale',
            'product' => 'adpilot',
            'platform' => 'blinkit',
            'frequency' => 'daily',
            'approval_mode' => 'approval',
            'conditions' => [['metric' => 'roas', 'operator' => 'gt', 'value' => 4]],
            'actions' => [['type' => 'add_budget_pct', 'value' => 15]],
            'guardrails' => ['daily_budget_cap' => 8000, 'max_bid' => 180],
            'scope' => ['campaign_ids' => null],
            'is_enabled' => true,
            'next_run_at' => now()->addDay(),
            'created_by' => $owner->id,
        ]);
    }
}
