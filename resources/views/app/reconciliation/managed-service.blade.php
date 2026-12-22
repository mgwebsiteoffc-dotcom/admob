@extends('layouts.app')

@section('title', 'Managed reconciliation')
@section('crumb', 'We run reconciliation for you')

@section('content')
<div class="card">
    <div class="card-body" style="display:grid;gap:8px">
        <span class="badge violet" style="width:max-content">Service, not just software</span>
        <h2 style="font-size:20px;font-weight:800;letter-spacing:-.02em">Zero-leakage reconciliation, run by our ops team</h2>
        <p style="color:var(--muted);max-width:720px">
            We ingest settlements across platforms, investigate every exception, file and follow up claims on brand
            portals, and hand you an audit-ready evidence pack each period — the same playbook as dedicated
            reconciliation partners, wired straight into your QcomOS workspace.
        </p>
        <div class="grid grid-3" style="margin-top:10px">
            <div class="stat"><div class="label">Zero leakage</div><div class="hint" style="margin-top:6px">Every order line matched to payout; every rupee of variance owned until closure.</div></div>
            <div class="stat"><div class="label">Faster close</div><div class="hint" style="margin-top:6px">Period close in days, not weeks — with a named ops lead and reviewer on your account.</div></div>
            <div class="stat"><div class="label">Audit ready</div><div class="hint" style="margin-top:6px">Signed evidence packs, claim trails and recovery proofs — exportable any time.</div></div>
        </div>
    </div>
</div>

@if($activePlan)
<div class="card mt-lg" style="border-color:var(--green-line)">
    <div class="card-head"><h2>Your engagement</h2><x-status-badge value="active" /></div>
    <div class="card-body">
        <dl class="kv">
            <dt>Plan</dt><dd>{{ config('qcomos.plans.'.$activePlan->plan_code.'.name', 'Managed reconciliation') }}</dd>
            <dt>Ops lead</dt><dd>{{ $activePlan->ops_lead ?? 'Assigning…' }}</dd>
            <dt>Reviewer</dt><dd>{{ $activePlan->reviewer ?? 'Assigning…' }}</dd>
            <dt>Monthly fee</dt><dd>₹{{ number_format($activePlan->monthly_fee) }} + {{ $activePlan->recovery_fee_pct }}% of recoveries</dd>
            <dt>Renews</dt><dd>{{ $activePlan->renews_on?->format('d M Y') ?? '—' }}</dd>
        </dl>
    </div>
</div>
@else
<div class="grid grid-3 mt-lg">
    <div class="plan-card">
        <h3>Recon Starter</h3>
        <div class="price">₹14,999<span style="font-size:13px;font-weight:500;color:var(--muted)">/mo</span></div>
        <ul>
            <li>1 platform (Blinkit)</li>
            <li>Up to 10k orders / month</li>
            <li>Weekly settlement reconciliation</li>
            <li>Exception triage & claim filing</li>
        </ul>
    </div>
    <div class="plan-card">
        <h3>Recon Scale</h3>
        <div class="price">₹34,999<span style="font-size:13px;font-weight:500;color:var(--muted)">/mo</span></div>
        <ul>
            <li>Up to 3 platforms</li>
            <li>Up to 100k orders / month</li>
            <li>Daily reconciliation & follow-ups</li>
            <li>Named ops lead + monthly audit pack</li>
        </ul>
    </div>
    <div class="plan-card">
        <h3>Enterprise</h3>
        <div class="price">Custom</div>
        <ul>
            <li>All selling platforms and accounting records kept in step</li>
            <li>Unlimited orders</li>
            <li>Dedicated pod (lead, analyst, reviewer)</li>
            <li>Custom SLAs & on-call escalation</li>
        </ul>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-body" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
        <div>
            <div style="font-weight:700">Talk to us about managed reconciliation</div>
            <div style="color:var(--muted);font-size:13px">Raise a ticket and our team will scope your engagement within one business day.</div>
        </div>
        <a class="btn primary" style="margin-left:auto" href="{{ route('app.support.index') }}">Contact the team</a>
    </div>
</div>
@endif

@if($engagements->count() > 1)
<div class="card mt-lg">
    <div class="card-head"><h2>Engagement history</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Plan</th><th>Started</th><th>Renews</th><th>Fee</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($engagements as $engagement)
                <tr>
                    <td class="strong">{{ config('qcomos.plans.'.$engagement->plan_code.'.name', 'Managed reconciliation') }}</td>
                    <td class="dim">{{ $engagement->started_on?->format('d M Y') ?? '—' }}</td>
                    <td class="dim">{{ $engagement->renews_on?->format('d M Y') ?? '—' }}</td>
                    <td class="num">₹{{ number_format($engagement->monthly_fee) }}</td>
                    <td><x-status-badge :value="$engagement->is_active ? 'active' : 'closed'" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
