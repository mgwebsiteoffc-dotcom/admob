<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\RazorpayGatewaySetting;
use App\Models\RazorpayPaymentOrder;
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
        try {
            $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)->acceptJson()->post('https://api.razorpay.com/v1/orders', [
                'amount' => $total * 100,
                'currency' => 'INR',
                'receipt' => 'org'.app('currentOrganization')->id.'-'.now()->format('ymdHis'),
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
            return response()->json(['key' => $gateway->key_id, 'order_id' => $order->razorpay_order_id, 'amount' => $order->amount, 'currency' => 'INR', 'name' => config('app.name'), 'description' => $plan['name'].' subscription · includes 18% GST']);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Could not start checkout. Please try again later.'], 502);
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
            if (! $payment->successful() || $payment->json('order_id') !== $order->razorpay_order_id || $payment->json('status') !== 'captured' || (int) $payment->json('amount') !== (int) $order->amount) {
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
        if (($payload['event'] ?? '') !== 'payment.captured') return response('Ignored', 200);
        $payment = data_get($payload, 'payload.payment.entity', []);
        $orderId = (string) ($payment['order_id'] ?? '');
        $paymentId = (string) ($payment['id'] ?? '');
        $order = RazorpayPaymentOrder::where('razorpay_order_id', $orderId)->first();
        if (! $order || $paymentId === '' || (int) ($payment['amount'] ?? 0) !== (int) $order->amount) return response('Order not found', 404);
        $this->completePayment($order, $paymentId);
        return response('OK', 200);
    }

    private function completePayment(RazorpayPaymentOrder $order, string $paymentId): void
    {
        DB::transaction(function () use ($order, $paymentId) {
            $locked = RazorpayPaymentOrder::whereKey($order->id)->lockForUpdate()->first();
            if ($locked->status === 'paid') return;
            $org = Organization::withoutGlobalScopes()->findOrFail($locked->organization_id);
            $plan = config('qcomos.plans.'.$locked->plan_code);
            abort_unless($plan, 422);
            $start = now();
            $end = $start->copy()->addMonth();
            $baseAmount = (int) ($plan['price'] ?? 0);
            $taxAmount = (int) round($baseAmount * 0.18);
            Subscription::withoutGlobalScopes()->where('organization_id', $org->id)->whereIn('status', ['active', 'trialing'])->update(['status' => 'cancelled', 'cancelled_at' => $start]);
            $subscription = Subscription::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'plan_code' => $locked->plan_code, 'status' => 'active', 'billing_cycle' => 'monthly',
                'amount' => $baseAmount, 'seats' => (int) ($org->seats_limit ?: 5), 'current_period_start' => $start,
                'current_period_end' => $end,
            ]);
            $number = 'INV-'.strtoupper(bin2hex(random_bytes(5)));
            Invoice::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'subscription_id' => $subscription->id, 'number' => $number, 'status' => 'paid',
                'subtotal' => $baseAmount, 'tax' => $taxAmount, 'total' => $baseAmount + $taxAmount, 'currency' => 'INR', 'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(), 'paid_at' => $start, 'payment_method' => 'razorpay',
                'notes' => 'Razorpay payment '.$paymentId, 'line_items' => [['description' => config('qcomos.plans.'.$locked->plan_code.'.name').' subscription', 'amount' => $baseAmount]],
            ]);
            $org->update(['plan_code' => $locked->plan_code, 'status' => 'active', 'trial_ends_at' => null]);
            $org->recalculateMrr();
            $locked->update(['status' => 'paid', 'razorpay_payment_id' => $paymentId]);
            AuditLog::record('billing.razorpay_payment_captured', ['outcome' => 'success', 'organization_id' => $org->id, 'request_payload' => ['plan' => $locked->plan_code, 'amount_minor' => $locked->amount]]);
        });
    }
}
