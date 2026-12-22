<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Organization;
use App\Models\RazorpayGatewaySetting;
use App\Models\RazorpayPaymentEvent;
use App\Models\RazorpayPaymentOrder;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_razorpay_renewal_migration_can_be_retried_without_dropping_financial_data(): void
    {
        $migration = require database_path('migrations/2026_12_03_000001_add_razorpay_renewals_and_payment_history.php');
        $migration->up();

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('subscriptions', 'razorpay_subscription_id'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'razorpay_payment_id'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('razorpay_payment_events'));
    }

    public function test_configured_recurring_plan_creates_subscription_instead_of_one_time_order(): void
    {
        [$organization, $owner] = $this->tenant('Recurring Brand', 'recurring-brand');
        $gateway = RazorpayGatewaySetting::create([
            'key_id' => 'rzp_test_public123', 'key_secret' => 'test-secret-12345678',
            'webhook_secret' => 'webhook-secret-12345678', 'is_enabled' => true, 'is_live' => false,
            'subscription_plan_ids' => ['growth' => 'plan_growth123'],
        ]);
        $totalPaise = (24999 + (int) round(24999 * 0.18)) * 100;
        Http::fake([
            'api.razorpay.com/v1/plans/plan_growth123' => Http::response([
                'id' => 'plan_growth123', 'period' => 'monthly', 'interval' => 1,
                'item' => ['amount' => $totalPaise, 'currency' => 'INR'],
            ]),
            'api.razorpay.com/v1/subscriptions' => Http::response([
                'id' => 'sub_growth123', 'short_url' => 'https://rzp.io/i/example', 'status' => 'created',
            ], 200),
        ]);

        $this->actingAs($owner)->postJson(route('app.billing.razorpay.order'), ['plan_code' => 'growth'])
            ->assertOk()->assertJsonPath('mode', 'subscription')->assertJsonPath('subscription_id', 'sub_growth123');

        $this->assertDatabaseHas('subscriptions', [
            'organization_id' => $organization->id, 'razorpay_subscription_id' => 'sub_growth123',
            'plan_code' => 'growth', 'status' => 'pending',
        ]);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/subscriptions')
            && $request['plan_id'] === 'plan_growth123'
            && $request['total_count'] === 100);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/orders'));
    }

    public function test_retry_reuses_existing_past_due_recurring_subscription_instead_of_creating_another(): void
    {
        [, $owner] = $this->tenant('Existing Recovery Brand', 'existing-recovery-brand');
        RazorpayGatewaySetting::create([
            'key_id' => 'rzp_test_public123', 'key_secret' => 'test-secret-12345678',
            'webhook_secret' => 'webhook-secret-12345678', 'is_enabled' => true, 'is_live' => false,
            'subscription_plan_ids' => ['growth' => 'plan_growth123'],
        ]);
        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $owner->organization_id, 'plan_code' => 'growth', 'status' => 'past_due',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'razorpay_subscription_id' => 'sub_retry_existing123',
        ]);
        Http::fake();

        $this->actingAs($owner)->postJson(route('app.billing.razorpay.order'), ['plan_code' => 'growth'])
            ->assertOk()->assertJsonPath('mode', 'subscription')->assertJsonPath('subscription_id', 'sub_retry_existing123');

        Http::assertSentCount(0);
    }

    public function test_uncertain_recurring_creation_is_not_automatically_retried_after_timeout_window(): void
    {
        [, $owner] = $this->tenant('Uncertain Creation Brand', 'uncertain-creation-brand');
        RazorpayGatewaySetting::create([
            'key_id' => 'rzp_test_public123', 'key_secret' => 'test-secret-12345678',
            'webhook_secret' => 'webhook-secret-12345678', 'is_enabled' => true, 'is_live' => false,
            'subscription_plan_ids' => ['growth' => 'plan_growth123'],
        ]);
        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $owner->organization_id, 'plan_code' => 'growth', 'status' => 'creating',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'created_at' => now()->subMinutes(20), 'updated_at' => now()->subMinutes(20),
        ]);
        Http::fake();

        $this->actingAs($owner)->postJson(route('app.billing.razorpay.order'), ['plan_code' => 'growth'])
            ->assertStatus(409)->assertJsonPath('message', 'A previous recurring request may have reached Razorpay without returning confirmation. Check the Razorpay dashboard before asking your platform administrator to retry.');

        Http::assertSentCount(0);
    }

    public function test_subscription_activation_alone_does_not_grant_a_plan_before_capture(): void
    {
        [$organization] = $this->tenant('Mandate Brand', 'mandate-brand');
        $this->gateway();
        $organization->update(['plan_code' => 'incubator']);
        $subscription = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'pending',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'razorpay_subscription_id' => 'sub_mandate123',
        ]);
        $this->postWebhook([
            'event' => 'subscription.activated',
            'payload' => ['subscription' => ['entity' => ['id' => 'sub_mandate123']]],
        ])->assertOk();

        $this->assertSame('incubator', $organization->fresh()->plan_code);
        $this->assertSame('pending', $subscription->fresh()->status);
    }

    public function test_failed_recurring_payment_creates_invoice_and_successful_retry_restores_tenant(): void
    {
        [$organization, $owner] = $this->tenant('Recovery Brand', 'recovery-brand');
        $this->gateway();
        $subscription = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'active',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_start' => now()->subMonth(), 'current_period_end' => now(),
            'razorpay_subscription_id' => 'sub_recovery123',
        ]);
        $amount = (24999 + (int) round(24999 * 0.18)) * 100;

        $this->postWebhook([
            'event' => 'payment.failed',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_failed123', 'subscription_id' => 'sub_recovery123', 'amount' => $amount,
                'currency' => 'INR', 'error_code' => 'BAD_REQUEST_ERROR', 'error_description' => 'Card was declined',
            ]]],
        ])->assertOk();

        $this->assertSame('past_due', $organization->fresh()->status);
        $this->assertSame('past_due', $subscription->fresh()->status);
        $this->assertDatabaseHas('invoices', [
            'organization_id' => $organization->id, 'subscription_id' => $subscription->id, 'status' => 'open',
        ]);
        $this->assertSame('failed', RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', 'pay_failed123')->value('status'));
        $this->actingAs($owner)->get(route('app.billing'))
            ->assertOk()->assertSee('Payment history')->assertSee('pay_failed123')->assertSee('Card was declined');

        $this->postWebhook([
            'event' => 'subscription.charged',
            'payload' => [
                'payment' => ['entity' => [
                    'id' => 'pay_recovered123', 'subscription_id' => 'sub_recovery123', 'amount' => $amount,
                    'currency' => 'INR', 'status' => 'captured', 'created_at' => now()->timestamp,
                ]],
                'subscription' => ['entity' => [
                    'id' => 'sub_recovery123', 'current_start' => now()->timestamp,
                    'current_end' => now()->addMonth()->timestamp,
                ]],
            ],
        ])->assertOk();

        $this->assertSame('active', $organization->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertSame('paid', Invoice::withoutGlobalScopes()->where('subscription_id', $subscription->id)->value('status'));
        $this->assertSame('captured', RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', 'pay_recovered123')->value('status'));
    }

    public function test_failed_upgrade_subscription_does_not_mark_the_existing_plan_past_due(): void
    {
        [$organization, $owner] = $this->tenant('Upgrade Recovery Brand', 'upgrade-recovery-brand');
        $this->gateway();
        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'active',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_start' => now()->subDays(5), 'current_period_end' => now()->addDays(25),
        ]);
        $pendingUpgrade = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'scale', 'status' => 'pending',
            'billing_cycle' => 'monthly', 'amount' => 59999, 'seats' => 5,
            'razorpay_subscription_id' => 'sub_failed_upgrade123',
        ]);
        $this->postWebhook([
            'event' => 'payment.failed',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_failed_upgrade123', 'subscription_id' => 'sub_failed_upgrade123',
                'amount' => (59999 + (int) round(59999 * 0.18)) * 100,
                'currency' => 'INR', 'error_description' => 'Authentication failed',
            ]]],
        ])->assertOk();

        $this->assertSame('active', $organization->fresh()->status);
        $this->assertSame('past_due', $pendingUpgrade->fresh()->status);
        $this->actingAs($owner)->get(route('app.billing'))
            ->assertOk()->assertSee('Payment needs attention for AdPilot Scale')->assertSee('Retry payment');
    }

    public function test_repeated_renewal_webhook_does_not_duplicate_invoice_or_payment_event(): void
    {
        [$organization] = $this->tenant('Idempotent Brand', 'idempotent-brand');
        $this->gateway();
        $subscription = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'active',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_start' => now()->subMonth(), 'current_period_end' => now(),
            'razorpay_subscription_id' => 'sub_idempotent123',
        ]);
        $payload = [
            'event' => 'subscription.charged',
            'payload' => [
                'payment' => ['entity' => [
                    'id' => 'pay_idempotent123', 'subscription_id' => 'sub_idempotent123',
                    'amount' => (24999 + (int) round(24999 * 0.18)) * 100,
                    'currency' => 'INR', 'status' => 'captured', 'created_at' => now()->timestamp,
                ]],
                'subscription' => ['entity' => [
                    'id' => 'sub_idempotent123', 'current_start' => now()->timestamp,
                    'current_end' => now()->addMonth()->timestamp,
                ]],
            ],
        ];

        $this->postWebhook($payload)->assertOk();
        $this->postWebhook($payload)->assertOk();

        $this->assertSame(1, Invoice::withoutGlobalScopes()->where('subscription_id', $subscription->id)->count());
        $this->assertSame(1, RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', 'pay_idempotent123')->count());
    }

    public function test_billing_lifecycle_suspends_only_after_renewal_grace_expires(): void
    {
        [$organization] = $this->tenant('Grace Brand', 'grace-brand');
        $organization->update(['status' => 'past_due']);
        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'past_due',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_start' => now()->subMonths(2), 'current_period_end' => now()->subMonth(),
            'grace_ends_at' => now()->subDay(), 'razorpay_subscription_id' => 'sub_expired123',
        ]);

        $this->artisan('qcomos:billing-lifecycle')->assertExitCode(0);
        $this->assertSame('suspended', $organization->fresh()->status);
    }

    public function test_late_charge_for_superseded_subscription_is_recorded_without_reactivating_it(): void
    {
        [$organization] = $this->tenant('Superseded Subscription Brand', 'superseded-subscription-brand');
        $this->gateway();
        $current = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'active',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_start' => now(), 'current_period_end' => now()->addMonth(),
            'razorpay_subscription_id' => 'sub_current_active123',
        ]);
        $superseded = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'scale', 'status' => 'cancelled',
            'billing_cycle' => 'monthly', 'amount' => 59999, 'seats' => 5,
            'razorpay_subscription_id' => 'sub_old_cancelled123',
        ]);
        Http::fake();

        $this->postWebhook([
            'event' => 'subscription.charged',
            'payload' => [
                'payment' => ['entity' => [
                    'id' => 'pay_late_old_charge', 'subscription_id' => 'sub_old_cancelled123',
                    'amount' => (59999 + (int) round(59999 * 0.18)) * 100,
                    'currency' => 'INR', 'status' => 'captured', 'created_at' => now()->timestamp,
                ]],
                'subscription' => ['entity' => [
                    'id' => 'sub_old_cancelled123', 'current_start' => now()->timestamp,
                    'current_end' => now()->addMonth()->timestamp,
                ]],
            ],
        ])->assertOk();

        $this->assertSame('cancelled', $superseded->fresh()->status);
        $this->assertSame('active', $current->fresh()->status);
        $this->assertSame('growth', $organization->fresh()->plan_code);
        $this->assertSame('captured', RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', 'pay_late_old_charge')->value('status'));
        Http::assertSentCount(0);
    }

    public function test_trial_expiry_does_not_bypass_an_active_recurring_payment_grace_window(): void
    {
        [$organization] = $this->tenant('Combined Grace Brand', 'combined-grace-brand');
        $organization->update(['status' => 'past_due', 'trial_ends_at' => now()->subDays(30)]);
        $subscription = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'past_due',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_start' => now()->subMonths(2), 'current_period_end' => now()->subMonth(),
            'grace_ends_at' => now()->addDays(3), 'razorpay_subscription_id' => 'sub_combined_grace123',
        ]);

        $this->artisan('qcomos:billing-lifecycle')->assertExitCode(0);
        $this->assertSame('past_due', $organization->fresh()->status);

        $subscription->update(['grace_ends_at' => now()->subSecond()]);
        $this->artisan('qcomos:billing-lifecycle')->assertExitCode(0);
        $this->assertSame('suspended', $organization->fresh()->status);
    }

    public function test_pending_unpaid_subscription_does_not_count_as_current_plan_coverage(): void
    {
        [$organization] = $this->tenant('Pending Coverage Brand', 'pending-coverage-brand');
        $organization->update(['status' => 'past_due']);
        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'growth', 'status' => 'past_due',
            'billing_cycle' => 'monthly', 'amount' => 24999, 'seats' => 5,
            'current_period_end' => now()->subDay(), 'grace_ends_at' => now()->subDay(),
            'razorpay_subscription_id' => 'sub_debt_pending_coverage',
        ]);
        Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'plan_code' => 'scale', 'status' => 'pending',
            'billing_cycle' => 'monthly', 'amount' => 59999, 'seats' => 5,
        ]);

        $this->artisan('qcomos:billing-lifecycle')->assertExitCode(0);
        $this->assertSame('suspended', $organization->fresh()->status);
    }

    public function test_payment_history_is_scoped_to_the_current_organization(): void
    {
        [$organization, $owner] = $this->tenant('Private History', 'private-history');
        [$otherOrganization] = $this->tenant('Other History', 'other-history');
        RazorpayPaymentEvent::create([
            'organization_id' => $organization->id, 'razorpay_payment_id' => 'pay_private_001',
            'amount' => 10000, 'currency' => 'INR', 'status' => 'captured', 'paid_at' => now(),
        ]);
        RazorpayPaymentEvent::create([
            'organization_id' => $otherOrganization->id, 'razorpay_payment_id' => 'pay_other_002',
            'amount' => 90000, 'currency' => 'INR', 'status' => 'failed', 'failure_description' => 'Private provider detail',
        ]);

        $this->actingAs($owner)->get(route('app.billing'))
            ->assertOk()->assertSee('pay_private_001')->assertDontSee('pay_other_002')->assertDontSee('Private provider detail');
    }

    public function test_failed_one_time_upgrade_does_not_suspend_current_plan(): void
    {
        [$organization] = $this->tenant('Upgrade Brand', 'upgrade-brand');
        $this->gateway();
        RazorpayPaymentOrder::create([
            'organization_id' => $organization->id, 'razorpay_order_id' => 'order_upgradefailed',
            'plan_code' => 'scale', 'amount' => 7079900, 'currency' => 'INR', 'status' => 'created',
        ]);
        $this->postWebhook([
            'event' => 'payment.failed',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_upgradefailed', 'order_id' => 'order_upgradefailed', 'amount' => 7079900,
                'currency' => 'INR', 'error_description' => 'Declined',
            ]]],
        ])->assertOk();

        $this->assertSame('active', $organization->fresh()->status);
        $this->assertSame('failed', RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', 'pay_upgradefailed')->value('status'));
    }

    private function postWebhook(array $payload)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'webhook-secret-12345678');
        return $this->call('POST', '/api/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $body);
    }

    private function gateway(): RazorpayGatewaySetting
    {
        return RazorpayGatewaySetting::create([
            'key_id' => 'rzp_test_public123', 'key_secret' => 'test-secret-12345678',
            'webhook_secret' => 'webhook-secret-12345678', 'is_enabled' => true, 'is_live' => false,
        ]);
    }

    private function tenant(string $name, string $slug): array
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => $name, 'slug' => $slug, 'plan_code' => 'growth', 'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);
        $owner = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id, 'name' => 'Billing Owner',
            'email' => $slug.'@example.test', 'password' => bcrypt('Password123'),
            'role' => 'owner', 'is_active' => true,
        ]);
        return [$organization, $owner];
    }
}
