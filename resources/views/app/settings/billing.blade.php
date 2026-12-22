@extends('layouts.app')

@section('title', 'Billing')
@section('crumb', 'Plan, invoices & payment')

@section('content')
<div class="tabs">
    <a href="{{ route('app.settings.index') }}">General</a>
    <a href="{{ route('app.billing') }}" class="active">Billing</a>
</div>

@if($recoverySubscription)
<div class="flash err" role="alert" style="justify-content:space-between;align-items:center">
    <div><strong>Payment needs attention for {{ config('qcomos.plans.'.$recoverySubscription->plan_code.'.name', $recoverySubscription->plan_code) }}.</strong> This subscription is past due{{ $recoverySubscription->grace_ends_at ? ' · service grace period ends '.$recoverySubscription->grace_ends_at->format('d M Y') : '' }}. Retry securely to restore billing.</div>
    @can('manage-billing')
        @if($paymentRecoveryUrl)
            <a class="btn primary" href="{{ $paymentRecoveryUrl }}" target="_blank" rel="noopener noreferrer">Resume secure payment</a>
        @elseif($razorpayEnabled)
            <button class="btn primary razorpay-plan-btn" type="button" data-plan="{{ $recoverySubscription->plan_code }}">Retry payment</button>
        @endif
    @endcan
</div>
@endif

@if($pendingSubscription)
<div class="flash" role="status"><div><strong>Subscription checkout started.</strong> Payment confirmation is pending. This page updates after Razorpay confirms the subscription.</div>@if($paymentRecoveryUrl)<a class="btn sm" href="{{ $paymentRecoveryUrl }}" target="_blank" rel="noopener noreferrer">Continue secure checkout</a>@elseif($razorpayEnabled && auth()->user()?->can('manage-billing'))<button class="btn sm razorpay-plan-btn" type="button" data-plan="{{ $pendingSubscription->plan_code }}">Continue checkout</button>@endif</div>
@endif

@if($subscription)
<div class="card" style="margin-bottom:20px">
    <div class="card-body" style="display:flex;gap:22px;align-items:center;flex-wrap:wrap">
        <div>
            <div class="label" style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)">Current plan</div>
            <div style="font-size:20px;font-weight:800;margin-top:4px">{{ $plan['name'] }}</div>
        </div>
        <div>
            <div class="label" style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)">Status</div>
            <div style="margin-top:6px"><x-status-badge :value="$subscription->status" /></div>
        </div>
        <div>
            <div class="label" style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)">{{ $subscription->razorpay_subscription_id ? 'Next renewal' : 'Access through' }}</div>
            <div style="font-weight:600;margin-top:6px">{{ $subscription->current_period_end?->format('d M Y') ?? '—' }}</div>
        </div>
        @if($organization->isTrialing())
            <div>
                <div class="label" style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)">Trial ends</div>
                <div style="font-weight:600;margin-top:6px">{{ $organization->trial_ends_at->format('d M Y') }}</div>
            </div>
        @endif
    </div>
</div>
@endif

@can('manage-billing')
<div class="grid grid-3">
    @foreach($plans as $code => $p)
        <div class="plan-card {{ $organization->plan_code === $code ? 'current' : '' }}">
            @if($organization->plan_code === $code)
                <span class="badge brand" style="position:absolute;top:14px;right:14px">Current</span>
            @endif
            <h3>{{ $p['name'] }}</h3>
            <div class="price">{{ $code === 'enterprise' ? 'Custom' : ($p['price'] > 0 ? '₹'.number_format($p['price']) : 'Free') }}@if($code !== 'enterprise' && $p['price'] > 0)<span style="font-size:13px;font-weight:500;color:var(--muted)">/mo</span><div style="font-size:11px;color:var(--muted);font-weight:500">+ 18% GST</div>@endif</div>
            <ul>
                <li>{{ $p['platforms'] >= 99 ? 'Unlimited' : $p['platforms'] }} selling platform{{ $p['platforms'] === 1 ? '' : 's' }} · {{ $p['workspaces'] >= 99 ? 'Unlimited' : $p['workspaces'] }} brand workspace{{ $p['workspaces'] === 1 ? '' : 's' }}</li>
                <li>{{ ($p['seats'] ?? 5) >= 999 ? 'Unlimited' : ($p['seats'] ?? 5) }} team members included</li>
                <li>{{ implode(', ', array_map(fn ($product) => config('qcomos.products.'.$product, ucfirst($product)), array_slice($p['products'], 0, 3))) }}</li>
                @if(($p['recon_orders'] ?? 0) > 0)<li>{{ $p['recon_orders'] >= PHP_INT_MAX ? 'Unlimited' : number_format($p['recon_orders']) }} reconciled orders/mo</li>@endif
            </ul>
            @if($organization->plan_code !== $code && $code !== 'enterprise' && ! $pendingSubscription)
                @if((int) $p['price'] > 0)
                    <button class="btn razorpay-plan-btn {{ $p['price'] > $plan['price'] ? 'primary' : '' }}" type="button" data-plan="{{ $code }}" style="width:100%;justify-content:center" {{ $razorpayEnabled ? '' : 'disabled' }}>
                        {{ ! $razorpayEnabled ? 'Online payment unavailable' : (in_array($code, $renewalPlanCodes, true) ? (($p['price'] > $plan['price'] ? 'Subscribe to' : 'Switch to').' '.$p['name']) : 'Pay for one month of '.$p['name']) }}
                    </button>
                @else
                    <form method="POST" action="{{ route('app.billing.plan') }}">
                        @csrf
                        <input type="hidden" name="plan_code" value="{{ $code }}">
                        <button class="btn" type="submit" style="width:100%;justify-content:center">Switch to {{ $p['name'] }}</button>
                    </form>
                @endif
            @endif
        </div>
    @endforeach
</div>
@endcan

<div class="card mt-lg">
    <div class="card-head"><h2>Invoices</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Invoice</th><th>Period</th><th class="num">Subtotal</th><th class="num">GST (18%)</th><th class="num">Total</th><th>Status</th><th>Payment reference</th><th>Paid / due</th></tr></thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td class="mono">{{ $invoice->number }}</td>
                    <td class="dim">{{ $invoice->period_start?->format('d M') }} – {{ $invoice->period_end?->format('d M Y') }}</td>
                    <td class="num">₹{{ number_format($invoice->subtotal) }}</td>
                    <td class="num">₹{{ number_format($invoice->tax) }}</td>
                    <td class="num strong">₹{{ number_format($invoice->total) }}</td>
                    <td><x-status-badge :value="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                    <td class="mono" style="font-size:11px">{{ $invoice->razorpay_payment_id ?? '—' }}</td>
                    <td class="dim">{{ $invoice->paid_at?->format('d M Y') ?? ($invoice->due_at?->format('d M Y') ?? '—') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><div class="big">No invoices yet</div>Invoices are issued at the start of each billing period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Payment history</h2><span class="sub">Recent captured payments and failed attempts</span></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Payment reference</th><th>Plan</th><th class="num">Amount</th><th>Status</th><th>Details</th></tr></thead>
            <tbody>
            @forelse($paymentEvents as $paymentEvent)
                <tr>
                    <td class="dim">{{ ($paymentEvent->paid_at ?? $paymentEvent->created_at)?->format('d M Y H:i') ?? '—' }}</td>
                    <td class="mono">{{ $paymentEvent->razorpay_payment_id }}</td>
                    <td>{{ $paymentEvent->plan_code ? (config('qcomos.plans.'.$paymentEvent->plan_code.'.name') ?? $paymentEvent->plan_code) : 'Plan payment' }}</td>
                    <td class="num">₹{{ number_format($paymentEvent->amount / 100, 2) }}</td>
                    <td><x-status-badge :value="$paymentEvent->status" /></td>
                    <td class="dim">{{ $paymentEvent->failure_description ? \Illuminate\Support\Str::limit($paymentEvent->failure_description, 180) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><div class="big">No payment attempts yet</div>Payment attempts and renewal outcomes will appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@if($razorpayEnabled)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.querySelectorAll('.razorpay-plan-btn').forEach((button) => button.addEventListener('click', async () => {
    const original = button.textContent.trim(); button.disabled = true; button.textContent = 'Starting secure checkout…';
    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const orderResponse = await fetch(@json(route('app.billing.razorpay.order')), {
            method: 'POST', headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
            body: JSON.stringify({plan_code: button.dataset.plan})
        });
        const order = await orderResponse.json(); if (!orderResponse.ok) throw new Error(order.message || 'Could not start checkout.');
        const checkout = new Razorpay({key:order.key, amount:order.amount, currency:order.currency, name:order.name, description:order.description,
            ...(order.mode === 'subscription' ? {subscription_id:order.subscription_id} : {order_id:order.order_id}),
            handler: async (payment) => {
                if (order.mode === 'subscription') {
                    alert('Payment submitted. Razorpay will confirm your subscription shortly; refresh Billing in a moment.');
                    window.location.reload(); return;
                }
                try {
                    const verified = await fetch(@json(route('app.billing.razorpay.verify')), {
                        method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                        body:JSON.stringify(payment)
                    });
                    const result = await verified.json(); if (!verified.ok) throw new Error(result.message || 'Payment verification failed.');
                    window.location.reload();
                } catch (error) { alert(error.message); button.disabled=false; button.textContent=original; }
            }, modal:{ondismiss:()=>{button.disabled=false;button.textContent=original;}}
        });
        checkout.on('payment.failed', (event) => { alert(event.error?.description || 'Payment failed.'); button.disabled=false; button.textContent=original; });
        checkout.open();
    } catch (error) { alert(error.message); button.disabled=false; button.textContent=original; }
}));
</script>
@endif
@endsection
