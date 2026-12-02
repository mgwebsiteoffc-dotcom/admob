@extends('layouts.app')

@section('title', 'Billing')
@section('crumb', 'Plan, invoices & payment')

@section('content')
<div class="tabs">
    <a href="{{ route('app.settings.index') }}">General</a>
    <a href="{{ route('app.billing') }}" class="active">Billing</a>
</div>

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
            <div class="label" style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)">Renews</div>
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
            <div class="price">{{ $code === 'enterprise' ? 'Custom' : ($p['price'] > 0 ? '₹'.number_format($p['price']) : 'Free') }}@if($code !== 'enterprise' && $p['price'] > 0)<span style="font-size:13px;font-weight:500;color:var(--muted)">/mo</span>@endif</div>
            <ul>
                <li>{{ $p['platforms'] >= 99 ? 'Unlimited' : $p['platforms'] }} selling platform{{ $p['platforms'] === 1 ? '' : 's' }} · {{ $p['workspaces'] >= 99 ? 'Unlimited' : $p['workspaces'] }} brand workspace{{ $p['workspaces'] === 1 ? '' : 's' }}</li>
                <li>{{ ($p['seats'] ?? 5) >= 999 ? 'Unlimited' : ($p['seats'] ?? 5) }} team members included</li>
                <li>{{ implode(', ', array_map(fn ($product) => config('qcomos.products.'.$product, ucfirst($product)), array_slice($p['products'], 0, 3))) }}</li>
                @if(($p['recon_orders'] ?? 0) > 0)<li>{{ $p['recon_orders'] >= PHP_INT_MAX ? 'Unlimited' : number_format($p['recon_orders']) }} reconciled orders/mo</li>@endif
            </ul>
            @if($organization->plan_code !== $code)
                <form method="POST" action="{{ route('app.billing.plan') }}">
                    @csrf
                    <input type="hidden" name="plan_code" value="{{ $code }}">
                    <button class="btn {{ $p['price'] > $plan['price'] ? 'primary' : '' }}" type="submit" style="width:100%;justify-content:center">
                        {{ $p['price'] > $plan['price'] ? 'Upgrade' : 'Switch' }} to {{ $p['name'] }}
                    </button>
                </form>
            @endif
        </div>
    @endforeach
</div>
@endcan

<div class="card mt-lg">
    <div class="card-head"><h2>Invoices</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Number</th><th>Period</th><th class="num">Subtotal</th><th class="num">GST (18%)</th><th class="num">Total</th><th>Status</th><th>Due</th></tr></thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td class="mono">{{ $invoice->number }}</td>
                    <td class="dim">{{ $invoice->period_start?->format('d M') }} – {{ $invoice->period_end?->format('d M Y') }}</td>
                    <td class="num">₹{{ number_format($invoice->subtotal) }}</td>
                    <td class="num">₹{{ number_format($invoice->tax) }}</td>
                    <td class="num strong">₹{{ number_format($invoice->total) }}</td>
                    <td><x-status-badge :value="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                    <td class="dim">{{ $invoice->due_at?->format('d M Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><div class="big">No invoices yet</div>Invoices are issued at the start of each billing period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
