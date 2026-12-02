@extends('layouts.site')

@section('title', 'Pricing — QcomOS plans for every stage of quick-commerce growth')
@section('meta_description', 'Transparent pricing for Blinkit ads automation and quick-commerce reconciliation. Free plan for early brands, growth plans from ₹24,999/month, agency and enterprise options.')

@section('content')
<section class="section">
    <div class="section-head">
        <h1 style="font-size:36px;font-weight:800;letter-spacing:-.02em">Simple pricing, serious outcomes</h1>
        <p>Start free. Upgrade when you scale. Every plan includes a 14-day trial and in-app support.</p>
    </div>

    <div class="pricing-grid">
        @foreach($plans as $code => $plan)
            <div class="plan-card">
                <h3>{{ $plan['name'] }}</h3>
                <div class="price">
                    @if($plan['price'] > 0)
                        ₹{{ number_format($plan['price']) }}<span style="font-size:13px;font-weight:500;color:var(--muted)">/mo</span>
                    @else
                        {{ $code === 'enterprise' ? 'Custom' : 'Free' }}
                    @endif
                </div>
                <ul>
                    <li>{{ $plan['platforms'] >= 99 ? 'Unlimited' : $plan['platforms'] }} selling platform{{ $plan['platforms'] === 1 ? '' : 's' }} · {{ $plan['workspaces'] >= 99 ? 'Unlimited' : $plan['workspaces'] }} brand workspace{{ $plan['workspaces'] === 1 ? '' : 's' }}</li>
                    <li>{{ $plan['seats'] >= 999 ? 'Unlimited' : $plan['seats'] }} team members</li>
                    <li>{{ implode(' + ', array_map(fn ($k) => config('qcomos.products.'.$k, ucfirst($k)), $plan['products'])) }}</li>
                    @if(($plan['recon_orders'] ?? 0) > 0)
                        <li>{{ $plan['recon_orders'] >= PHP_INT_MAX ? 'Unlimited' : number_format($plan['recon_orders']) }} reconciled orders/mo</li>
                    @endif
                </ul>
                <a class="btn {{ in_array($code, ['growth','scale']) ? 'primary' : '' }}" style="width:100%;justify-content:center" href="{{ $code === 'enterprise' ? route('site.contact', ['interest' => 'pricing']) : route('register', ['plan' => $code]) }}">
                    {{ $code === 'enterprise' ? 'Talk to sales' : 'Start free trial' }}
                </a>
            </div>
        @endforeach
    </div>

    <div class="card mt-lg" style="max-width:760px;margin:32px auto 0">
        <div class="card-body" style="text-align:center">
            <h2 style="font-size:18px;font-weight:700;margin-bottom:8px">Managed reconciliation service</h2>
            <p style="color:var(--muted);font-size:14px">Monthly fee + a small percentage of what we recover. If we recover nothing, you pay no success fee.</p>
            <div class="btn-row" style="justify-content:center;margin-top:14px">
                <a class="btn" href="{{ route('site.feature', 'managed-reconciliation') }}">See how it works →</a>
                <a class="btn primary" href="{{ route('site.contact', ['interest' => 'pricing']) }}">Schedule a pricing call</a>
            </div>
        </div>
    </div>
</section>
@endsection
