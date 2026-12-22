<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\RazorpayGatewaySetting;
use App\Models\RazorpayPaymentOrder;
use App\Models\RazorpayPaymentEvent;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Throwable;

class RazorpayBillingController extends Controller
{
    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate(['plan_code' => ['required', 'string', Rule::in(array_keys(config('qcomos.plans')))] ]);
        $plan = config('qcomos.plans.'.$data['plan_code']);
        $amount = (int) ($plan['price'] ?? 0);
        if ($amount <= 0) return response()->json(['message' => 'This plan does not require a payment.'], 422);
        $tax = (int) round($amount * 0.18);
        $total = $amount + $tax;
        $gateway = RazorpayGatewaySetting::query()->where('is_enabled', true)->first();
        if (! $gateway) return response()->json(['message' => 'Online payments are not currently available. Contact your organization admin.'], 503);
        $planId = (string) data_get($gateway->subscription_plan_ids, $data['plan_code'], '');
        if ($planId !== '') {
            if (! $gateway->webhook_secret) return response()->json(['message' => 'Automatic renewal is not ready yet. Ask your platform administrator to configure the Razorpay webhook signing secret.'], 503);
            return $this->createRecurringSubscription($gateway, $data['plan_code'], $planId, $amount, $tax);
        }
        try {
            $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)->acceptJson()->post('https://api.razorpay.com/v1/orders', [
                'amount' => $total * 100,
                'currency' => 'INR',
                'receipt' => 'org'.app('currentOrganization')->id.'-'.now()->format('ymdHis').'-'.bin2hex(random_bytes(3)),
                'notes' => ['organization_id' => (string) app('currentOrganization')->id, 'plan_code' => $data['plan_code']],
            ]);
            if (! $response->successful() || ! $response->json('id')) throw new \RuntimeException('Razorpay could not create a payment order.');
            $order = RazorpayPaymentOrder::create([
                'organization_id' => app('currentOrganization')->id,
                'created_by' => $request->user()->id,
                'razorpay_order_id' => $response->json('id'),
                'plan_code' => $data['plan_code'],
                'amount' => $total * 100,
            ]);
            return response()->json(['mode' => 'order', 'key' => $gateway->key_id, 'order_id' => $order->razorpay_order_id, 'amount' => $order->amount, 'currency' => 'INR', 'name' => config('app.name'), 'description' => $plan['name'].' subscription · includes 18% GST']);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Could not start checkout. Please try again later.'], 502);
        }
    }

    private function createRecurringSubscription(RazorpayGatewaySetting $gateway, string $planCode, string $planId, int $baseAmount, int $taxAmount): JsonResponse
    {
        if (! preg_match('/^plan_[A-Za-z0-9]+$/', $planId)) {
            return response()->json(['message' => 'The configured Razorpay recurring plan ID is invalid. Ask your platform administrator to review billing settings.'], 422);
        }
        $organization = app('currentOrganization');
        $active = Subscription::withoutGlobalScopes()->where('organization_id', $organization->id)
            ->where('status', 'active')->where('plan_code', $planCode)
            ->where(function ($query) { $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()); })
            ->first();
        if ($active) return response()->json(['message' => 'This plan is already active for your organization.'], 422);

        $pending = Subscription::withoutGlobalScopes()->where('organization_id', $organization->id)
            ->where('plan_code', $planCode)->whereIn('status', ['pending', 'past_due'])->whereNotNull('razorpay_subscription_id')->latest()->first();
        if ($pending) return response()->json([
            'mode' => 'subscription', 'key' => $gateway->key_id,
            'subscription_id' => $pending->razorpay_subscription_id,
            'amount' => ($baseAmount + $taxAmount) * 100, 'currency' => 'INR',
            'name' => config('app.name'), 'description' => config('qcomos.plans.'.$planCode.'.name').' monthly subscription · includes 18% GST',
        ]);
        $creating = Subscription::withoutGlobalScopes()->where('organization_id', $organization->id)
            ->where('plan_code', $planCode)->where('status', 'creating')->latest()->first();
        if ($creating) {
            $message = $creating->created_at?->gt(now()->subMinutes(10))
                ? 'Recurring checkout is still being confirmed with Razorpay. Wait a few minutes before checking again.'
                : 'A previous recurring request may have reached Razorpay without returning confirmation. Check the Razorpay dashboard before asking your platform administrator to retry.';
            return response()->json(['message' => $message], 409);
        }
        $subscription = Subscription::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'plan_code' => $planCode,
            'status' => 'creating',
            'billing_cycle' => 'monthly',
            'amount' => $baseAmount,
            'seats' => (int) ($organization->seats_limit ?: 5),
        ]);

        try {
            $client = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)->acceptJson()->timeout(20);
            $planResponse = $client->get('https://api.razorpay.com/v1/plans/'.rawurlencode($planId));
            $remotePlan = $planResponse->json();
            $correctPlan = $planResponse->successful()
                && is_array($remotePlan)
                && ($remotePlan['period'] ?? null) === 'monthly'
                && (int) ($remotePlan['interval'] ?? 0) === 1
                && (int) data_get($remotePlan, 'item.amount', 0) === ($baseAmount + $taxAmount) * 100
                && ($remotePlan['item']['currency'] ?? null) === 'INR';
            if (! $correctPlan) {
                $subscription->update(['status' => 'failed']);
                return response()->json([
                    'message' => 'The configured Razorpay recurring plan does not match this plan’s monthly GST-inclusive price. Check the subscription plan mapping with your platform administrator.',
                ], 422);
            }

            $response = $client->post('https://api.razorpay.com/v1/subscriptions', [
                'plan_id' => $planId,
                'total_count' => 100,
                'quantity' => 1,
                'customer_notify' => 1,
                'notes' => ['organization_id' => (string) $organization->id, 'plan_code' => $planCode],
            ]);
            $subscriptionId = (string) $response->json('id', '');
            if (! $response->successful() || $subscriptionId === '') {
                $subscription->update(['status' => 'failed']);
                throw new \RuntimeException('Razorpay could not create a recurring subscription.');
            }
            $subscription->update([
                'status' => 'pending',
                'razorpay_subscription_id' => $subscriptionId,
                'razorpay_subscription_url' => $response->json('short_url'),
            ]);

            AuditLog::record('billing.razorpay_subscription_created', [
                'outcome' => 'pending_verification', 'organization_id' => $organization->id,
                'auditable_type' => Subscription::class, 'auditable_id' => $subscription->id,
                'request_payload' => ['plan' => $planCode],
            ]);

            return response()->json([
                'mode' => 'subscription', 'key' => $gateway->key_id,
                'subscription_id' => $subscriptionId, 'amount' => ($baseAmount + $taxAmount) * 100,
                'currency' => 'INR', 'name' => config('app.name'),
                'description' => config('qcomos.plans.'.$planCode.'.name').' monthly subscription · includes 18% GST',
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Could not start recurring checkout. Please try again later.'], 502);
        }
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:256'],
        ]);
        $order = RazorpayPaymentOrder::where('organization_id', app('currentOrganization')->id)
            ->where('razorpay_order_id', $data['razorpay_order_id'])->firstOrFail();
        $gateway = RazorpayGatewaySetting::query()->first();
        $expected = $gateway ? hash_hmac('sha256', $data['razorpay_order_id'].'|'.$data['razorpay_payment_id'], $gateway->key_secret) : '';
        if (! $gateway || ! hash_equals($expected, $data['razorpay_signature'])) return response()->json(['message' => 'Payment signature verification failed.'], 422);
        try {
            $payment = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)->acceptJson()->get('https://api.razorpay.com/v1/payments/'.$data['razorpay_payment_id']);
            if (! $payment->successful() || $payment->json('order_id') !== $order->razorpay_order_id || $payment->json('status') !== 'captured' || $payment->json('currency') !== $order->currency || (int) $payment->json('amount') !== (int) $order->amount) {
                return response()->json(['message' => 'The payment is not captured or does not match this order.'], 422);
            }
            $this->completePayment($order, $data['razorpay_payment_id']);
            return response()->json(['message' => 'Payment confirmed. Your plan is now active.']);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Payment confirmation is pending. Refresh billing shortly.'], 502);
        }
    }

    public function webhook(Request $request)
    {
        $gateway = RazorpayGatewaySetting::query()->first();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        if (! $gateway || ! $gateway->webhook_secret || $signature === '') return response('Webhook not configured', 503);
        $expected = hash_hmac('sha256', $request->getContent(), $gateway->webhook_secret);
        if (! hash_equals($expected, $signature)) return response('Invalid signature', 401);
        $payload = $request->json()->all();
        if (! is_array($payload)) return response('Invalid payload', 400);

        $event = (string) ($payload['event'] ?? '');
        $payment = data_get($payload, 'payload.payment.entity', []);
        $subscription = data_get($payload, 'payload.subscription.entity', []);

        if (in_array($event, ['payment.captured', 'subscription.charged'], true)) {
            if (! empty($payment['subscription_id']) || $event === 'subscription.charged') {
                return $this->captureRecurringPayment($payment, $subscription) ? response('OK', 200) : response('Subscription payment not found or invalid', 404);
            }
            $orderId = (string) ($payment['order_id'] ?? '');
            $paymentId = (string) ($payment['id'] ?? '');
            $order = RazorpayPaymentOrder::where('razorpay_order_id', $orderId)->first();
            if (! $order || $paymentId === '' || (string) ($payment['currency'] ?? '') !== $order->currency || (int) ($payment['amount'] ?? 0) !== (int) $order->amount) return response('Order not found', 404);
            $this->completePayment($order, $paymentId);
            return response('OK', 200);
        }

        if ($event === 'payment.failed') {
            return $this->failPayment($payment) ? response('OK', 200) : response('Payment not found', 404);
        }
        if ($event === 'subscription.activated') {
            return $this->recordSubscriptionActivation($subscription) ? response('OK', 200) : response('Subscription not found', 404);
        }
        if ($event === 'subscription.halted') {
            return $this->markRecurringPastDue((string) ($subscription['id'] ?? ''), 'Razorpay has halted automatic collection after failed attempts.')
                ? response('OK', 200) : response('Subscription not found', 404);
        }
        if ($event === 'subscription.cancelled') {
            $local = Subscription::withoutGlobalScopes()->where('razorpay_subscription_id', $subscription['id'] ?? '')->first();
            if (! $local) return response('Subscription not found', 404);
            $local->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
            return response('OK', 200);
        }

        return response('Ignored', 200);
    }

    private function recordSubscriptionActivation(array $remote): bool
    {
        $subscriptionId = (string) ($remote['id'] ?? '');
        if ($subscriptionId === '') return false;
        $local = Subscription::withoutGlobalScopes()->where('razorpay_subscription_id', $subscriptionId)->first();
        if (! $local) return false;
        if ($local->status === 'creating') $local->update(['status' => 'pending']);
        return true;
    }

    private function captureRecurringPayment(array $payment, array $remoteSubscription = []): bool
    {
        $paymentId = (string) ($payment['id'] ?? '');
        $subscriptionId = (string) ($payment['subscription_id'] ?? $remoteSubscription['id'] ?? '');
        if ($paymentId === '' || $subscriptionId === '') return false;
        if (($payment['status'] ?? null) !== 'captured' || ($payment['currency'] ?? null) !== 'INR') return false;
        $local = Subscription::withoutGlobalScopes()->where('razorpay_subscription_id', $subscriptionId)->first();
        if (! $local) return false;
        $expectedAmount = ((int) $local->amount + (int) round((int) $local->amount * 0.18)) * 100;
        if ((int) ($payment['amount'] ?? 0) !== $expectedAmount) return false;
        $existing = RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', $paymentId)->first();
        if ($existing?->status === 'captured') return true;

        $supersededIds = Subscription::withoutGlobalScopes()->where('organization_id', $local->organization_id)
            ->where('id', '!=', $local->id)->whereNotNull('razorpay_subscription_id')
            ->whereIn('status', ['active', 'trialing', 'past_due', 'pending'])->pluck('razorpay_subscription_id')->all();
        $applied = DB::transaction(function () use ($local, $payment, $paymentId, $subscriptionId, $remoteSubscription) {
            $locked = Subscription::withoutGlobalScopes()->whereKey($local->id)->lockForUpdate()->firstOrFail();
            $event = RazorpayPaymentEvent::withoutGlobalScopes()->firstOrNew(['razorpay_payment_id' => $paymentId]);
            if ($event->exists && $event->status === 'captured') return false;
            $invoice = Invoice::withoutGlobalScopes()->where('organization_id', $locked->organization_id)
                ->where('subscription_id', $locked->id)->where('status', 'open')->latest()->lockForUpdate()->first();
            $periodStart = $this->providerDate($remoteSubscription['current_start'] ?? null)
                ?? $this->providerDate($payment['created_at'] ?? null)
                ?? now();
            $periodEnd = $this->providerDate($remoteSubscription['current_end'] ?? null) ?? $periodStart->copy()->addMonth();
            $base = (int) $locked->amount;
            $tax = (int) round($base * 0.18);
            if (! $invoice) {
                $invoice = new Invoice([
                    'organization_id' => $locked->organization_id,
                    'subscription_id' => $locked->id,
                    'number' => 'INV-'.strtoupper(bin2hex(random_bytes(5))),
                    'subtotal' => $base, 'tax' => $tax, 'total' => $base + $tax, 'currency' => 'INR',
                    'period_start' => $periodStart->toDateString(), 'period_end' => $periodEnd->toDateString(),
                    'payment_method' => 'razorpay',
                    'line_items' => [['description' => config('qcomos.plans.'.$locked->plan_code.'.name').' monthly subscription', 'amount' => $base]],
                ]);
            }
            $invoice->forceFill([
                'status' => 'paid', 'paid_at' => now(), 'due_at' => null,
                'razorpay_payment_id' => $paymentId, 'failure_description' => null,
            ])->save();
            $event->forceFill([
                'organization_id' => $locked->organization_id, 'subscription_id' => $locked->id,
                'invoice_id' => $invoice->id, 'plan_code' => $locked->plan_code, 'razorpay_payment_id' => $paymentId,
                'razorpay_subscription_id' => $subscriptionId, 'amount' => (int) ($payment['amount'] ?? 0),
                'currency' => (string) ($payment['currency'] ?? 'INR'), 'status' => 'captured',
                'failure_code' => null, 'failure_description' => null, 'paid_at' => now(),
            ])->save();

            if (! in_array($locked->status, ['creating', 'pending', 'active', 'past_due'], true)) {
                return false;
            }

            $start = $this->providerDate($remoteSubscription['current_start'] ?? null) ?? $periodStart;
            $end = $this->providerDate($remoteSubscription['current_end'] ?? null) ?? $periodEnd;
            $locked->forceFill([
                'status' => 'active', 'current_period_start' => $start, 'current_period_end' => $end,
                'grace_ends_at' => null,
            ])->save();
            Subscription::withoutGlobalScopes()->where('organization_id', $locked->organization_id)
                ->where('id', '!=', $locked->id)->whereIn('status', ['active', 'trialing', 'past_due', 'pending'])
                ->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Replaced by a new Razorpay subscription.']);
            $org = Organization::withoutGlobalScopes()->findOrFail($locked->organization_id);
            $org->update(['plan_code' => $locked->plan_code, 'status' => 'active', 'trial_ends_at' => null, 'suspended_at' => null, 'suspension_reason' => null]);
            $org->recalculateMrr();
            return true;
        });
        if ($applied) $this->cancelRemoteSubscriptions($supersededIds);
        return true;
    }

    private function failPayment(array $payment): bool
    {
        $paymentId = (string) ($payment['id'] ?? '');
        if ($paymentId === '') return false;
        $subscriptionId = (string) ($payment['subscription_id'] ?? '');
        $subscription = $subscriptionId !== ''
            ? Subscription::withoutGlobalScopes()->where('razorpay_subscription_id', $subscriptionId)->first()
            : null;
        $order = empty($payment['order_id']) ? null : RazorpayPaymentOrder::where('razorpay_order_id', $payment['order_id'])->first();
        if (! $subscription && ! $order) return false;
        if (($payment['currency'] ?? null) !== 'INR') return false;
        $expectedAmount = $subscription
            ? ((int) $subscription->amount + (int) round((int) $subscription->amount * 0.18)) * 100
            : (int) $order->amount;
        if ((int) ($payment['amount'] ?? 0) !== $expectedAmount) return false;
        $organizationId = $subscription?->organization_id ?? $order->organization_id;
        $event = RazorpayPaymentEvent::withoutGlobalScopes()->where('razorpay_payment_id', $paymentId)->first();
        if ($event?->status === 'captured') return true;
        $description = mb_substr((string) ($payment['error_description'] ?? 'Payment failed. Please retry or update your payment method.'), 0, 1000);
        $grace = max(1, (int) config('qcomos.billing_grace_days', 7));

        DB::transaction(function () use ($payment, $paymentId, $subscriptionId, $subscription, $order, $organizationId, $description, $grace) {
            $event = RazorpayPaymentEvent::withoutGlobalScopes()->firstOrNew(['razorpay_payment_id' => $paymentId]);
            if ($event->exists && $event->status === 'captured') return;
            $invoice = null;
            $affectsAccess = false;
            if ($subscription) {
                $locked = Subscription::withoutGlobalScopes()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
                if (in_array($locked->status, ['creating', 'pending', 'active', 'past_due'], true)) {
                    $locked->forceFill(['status' => 'past_due', 'grace_ends_at' => now()->addDays($grace)])->save();
                    $invoice = $this->openInvoiceForSubscription($locked, $description);
                    $affectsAccess = true;
                }
            } else {
                $order->forceFill(['status' => 'failed'])->save();
            }
            $event->forceFill([
                'organization_id' => $organizationId, 'subscription_id' => $subscription?->id,
                'invoice_id' => $invoice?->id, 'plan_code' => $subscription?->plan_code ?? $order?->plan_code,
                'razorpay_payment_id' => $paymentId,
                'razorpay_subscription_id' => $subscriptionId ?: null,
                'amount' => (int) ($payment['amount'] ?? 0), 'currency' => (string) ($payment['currency'] ?? 'INR'),
                'status' => 'failed', 'failure_code' => mb_substr((string) ($payment['error_code'] ?? ''), 0, 100),
                'failure_description' => $description, 'paid_at' => null,
            ])->save();
            if ($subscription && $affectsAccess) {
                $hasOtherCoverage = Subscription::withoutGlobalScopes()->where('organization_id', $organizationId)
                    ->where('id', '!=', $subscription->id)->whereIn('status', ['active', 'trialing'])
                    ->where(function ($query) { $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()); })
                    ->exists();
                $organization = Organization::withoutGlobalScopes()->find($organizationId);
                if (! $hasOtherCoverage && $organization?->plan_code === $subscription->plan_code) {
                    $organization->update(['status' => 'past_due']);
                }
            }
        });
        return true;
    }

    private function markRecurringPastDue(string $subscriptionId, string $reason): bool
    {
        if ($subscriptionId === '') return false;
        $subscription = Subscription::withoutGlobalScopes()->where('razorpay_subscription_id', $subscriptionId)->first();
        if (! $subscription) return false;
        $grace = max(1, (int) config('qcomos.billing_grace_days', 7));
        DB::transaction(function () use ($subscription, $reason, $grace) {
            $locked = Subscription::withoutGlobalScopes()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['creating', 'pending', 'active', 'past_due'], true)) return;
            $locked->forceFill(['status' => 'past_due', 'grace_ends_at' => now()->addDays($grace)])->save();
            $this->openInvoiceForSubscription($locked, $reason);
            $hasOtherCoverage = Subscription::withoutGlobalScopes()->where('organization_id', $locked->organization_id)
                ->where('id', '!=', $locked->id)->whereIn('status', ['active', 'trialing'])
                ->where(function ($query) { $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()); })
                ->exists();
            $organization = Organization::withoutGlobalScopes()->find($locked->organization_id);
            if (! $hasOtherCoverage && $organization?->plan_code === $locked->plan_code) $organization->update(['status' => 'past_due']);
        });
        return true;
    }

    private function openInvoiceForSubscription(Subscription $subscription, string $reason): Invoice
    {
        $invoice = Invoice::withoutGlobalScopes()->where('organization_id', $subscription->organization_id)
            ->where('subscription_id', $subscription->id)->where('status', 'open')->latest()->lockForUpdate()->first();
        if ($invoice) {
            if (! $invoice->failure_description) $invoice->forceFill(['failure_description' => $reason])->save();
            return $invoice;
        }
        $base = (int) $subscription->amount;
        $tax = (int) round($base * 0.18);
        return Invoice::withoutGlobalScopes()->create([
            'organization_id' => $subscription->organization_id,
            'subscription_id' => $subscription->id,
            'number' => 'INV-'.strtoupper(bin2hex(random_bytes(5))),
            'status' => 'open', 'subtotal' => $base, 'tax' => $tax, 'total' => $base + $tax,
            'currency' => 'INR', 'period_start' => $subscription->current_period_start?->toDateString() ?? now()->toDateString(),
            'period_end' => $subscription->current_period_end?->toDateString() ?? now()->addMonth()->toDateString(),
            'due_at' => $subscription->grace_ends_at ?? now()->addDays(max(1, (int) config('qcomos.billing_grace_days', 7))),
            'payment_method' => 'razorpay', 'failure_description' => $reason,
            'line_items' => [['description' => config('qcomos.plans.'.$subscription->plan_code.'.name').' monthly subscription', 'amount' => $base]],
        ]);
    }

    private function providerDate(mixed $timestamp): ?\Illuminate\Support\Carbon
    {
        if (! is_numeric($timestamp) || (int) $timestamp <= 0) return null;
        return \Illuminate\Support\Carbon::createFromTimestamp((int) $timestamp);
    }

    private function cancelRemoteSubscriptions(array $subscriptionIds): void
    {
        if ($subscriptionIds === []) return;
        $gateway = RazorpayGatewaySetting::query()->first();
        if (! $gateway) return;
        foreach (array_unique($subscriptionIds) as $subscriptionId) {
            try {
                $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)->acceptJson()->timeout(15)
                    ->post('https://api.razorpay.com/v1/subscriptions/'.rawurlencode($subscriptionId).'/cancel', ['cancel_at_cycle_end' => 0]);
                if (! $response->successful()) report(new \RuntimeException('Could not cancel a superseded Razorpay subscription.'));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function completePayment(RazorpayPaymentOrder $order, string $paymentId): void
    {
        $supersededIds = Subscription::withoutGlobalScopes()->where('organization_id', $order->organization_id)
            ->whereNotNull('razorpay_subscription_id')->whereIn('status', ['active', 'trialing', 'past_due', 'pending'])
            ->pluck('razorpay_subscription_id')->all();
        DB::transaction(function () use ($order, $paymentId) {
            $locked = RazorpayPaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid') return;
            $org = Organization::withoutGlobalScopes()->findOrFail($locked->organization_id);
            $plan = config('qcomos.plans.'.$locked->plan_code);
            abort_unless($plan, 422);
            $start = now();
            $end = $start->copy()->addMonth();
            $baseAmount = (int) ($plan['price'] ?? 0);
            $taxAmount = (int) round($baseAmount * 0.18);
            Subscription::withoutGlobalScopes()->where('organization_id', $org->id)
                ->whereIn('status', ['active', 'trialing', 'past_due', 'pending'])
                ->update(['status' => 'cancelled', 'cancelled_at' => $start, 'cancel_reason' => 'Replaced by a new paid subscription.']);
            $subscription = Subscription::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'plan_code' => $locked->plan_code, 'status' => 'active', 'billing_cycle' => 'monthly',
                'amount' => $baseAmount, 'seats' => (int) ($org->seats_limit ?: 5), 'current_period_start' => $start,
                'current_period_end' => $end,
            ]);
            $invoice = Invoice::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'subscription_id' => $subscription->id,
                'number' => 'INV-'.strtoupper(bin2hex(random_bytes(5))), 'status' => 'paid',
                'subtotal' => $baseAmount, 'tax' => $taxAmount, 'total' => $baseAmount + $taxAmount,
                'currency' => 'INR', 'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
                'paid_at' => $start, 'payment_method' => 'razorpay', 'razorpay_payment_id' => $paymentId,
                'notes' => 'Razorpay payment '.$paymentId,
                'line_items' => [['description' => config('qcomos.plans.'.$locked->plan_code.'.name').' subscription', 'amount' => $baseAmount]],
            ]);
            $org->update(['plan_code' => $locked->plan_code, 'status' => 'active', 'trial_ends_at' => null, 'suspended_at' => null, 'suspension_reason' => null]);
            $org->recalculateMrr();
            $locked->update(['status' => 'paid', 'razorpay_payment_id' => $paymentId]);
            $event = \App\Models\RazorpayPaymentEvent::withoutGlobalScopes()->firstOrNew(['razorpay_payment_id' => $paymentId]);
            $event->forceFill([
                'organization_id' => $org->id, 'subscription_id' => $subscription->id, 'invoice_id' => $invoice->id,
                'plan_code' => $locked->plan_code, 'razorpay_payment_id' => $paymentId, 'amount' => $locked->amount, 'currency' => $locked->currency,
                'status' => 'captured', 'failure_code' => null, 'failure_description' => null, 'paid_at' => $start,
            ])->save();
            AuditLog::record('billing.razorpay_payment_captured', ['outcome' => 'success', 'organization_id' => $org->id, 'request_payload' => ['plan' => $locked->plan_code, 'amount_minor' => $locked->amount]]);
        });
        $this->cancelRemoteSubscriptions($supersededIds);
    }
}
