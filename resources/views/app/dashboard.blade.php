@extends('layouts.app')

@section('title', 'Dashboard')
@section('crumb', app('currentOrganization')->name . ' · growth command centre')

@section('topbar-actions')
    <form method="POST" action="{{ route('app.campaigns.sync') }}">
        @csrf
        <button class="btn" type="submit">⟳ Refresh Blinkit campaigns</button>
    </form>
@endsection

@section('content')
<div class="grid grid-4">
    <div class="stat">
        <div class="label">Ad spend (30d)</div>
        <div class="value">₹{{ number_format($kpis['spend']) }}</div>
        <div class="hint">across {{ number_format($kpis['active_campaigns']) }} active campaigns</div>
    </div>
    <div class="stat">
        <div class="label">Ad sales (30d)</div>
        <div class="value">₹{{ number_format($kpis['sales']) }}</div>
        <div class="hint"><span class="delta up">Return on ad spend {{ $kpis['roas'] }}×</span></div>
    </div>
    <div class="stat">
        <div class="label">Potential settlement shortfall</div>
        <div class="value" style="color:var(--red)">₹{{ number_format($kpis['open_variance']) }}</div>
        <div class="hint">{{ number_format($kpis['open_exceptions']) }} items to review</div>
    </div>
    <div class="stat">
        <div class="label">Recovered</div>
        <div class="value" style="color:var(--green)">₹{{ number_format($kpis['recovered']) }}</div>
        <div class="hint">{{ number_format($kpis['open_claims']) }} claims being followed up</div>
    </div>
</div>

@if(count($attention))
<div class="card mt-lg">
    <div class="card-head"><h2>Needs attention</h2><span class="sub">{{ count($attention) }} items</span></div>
    <div class="card-body" style="display:grid;gap:10px">
        @foreach($attention as $item)
            <div style="display:flex;gap:12px;align-items:flex-start">
                <span class="dot {{ $item['level'] === 'red' ? 'red' : ($item['level'] === 'amber' ? 'amber' : 'green') }}" style="margin-top:7px"></span>
                <div>
                    <div style="font-weight:600;font-size:13px">{{ $item['title'] }}</div>
                    <div style="color:var(--muted);font-size:12.5px">{{ $item['detail'] }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head">
            <h2>Top campaigns by sales</h2>
            <a href="{{ route('app.campaigns.index') }}" style="margin-left:auto;font-size:12.5px">View all →</a>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Campaign</th><th>Status</th><th class="num">Spend</th><th class="num">Sales</th><th class="num">Return on ad spend</th></tr></thead>
                <tbody>
                @forelse($topCampaigns as $campaign)
                    <tr>
                        <td><a href="{{ route('app.campaigns.show', $campaign) }}" class="strong">{{ Str::limit($campaign->name, 34) }}</a></td>
                        <td><x-status-badge :value="$campaign->status" /></td>
                        <td class="num">₹{{ number_format($campaign->spend) }}</td>
                        <td class="num">₹{{ number_format($campaign->sales) }}</td>
                        <td class="num strong">{{ $campaign->roas() }}×</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No campaigns yet</div>Connect your Blinkit account to see campaign performance here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Recent settlements</h2>
            <a href="{{ route('app.reconciliation.settlements') }}" style="margin-left:auto;font-size:12.5px">Reconciliation →</a>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Reference</th><th>Period</th><th class="num">Expected</th><th class="num">Variance</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($recentSettlements as $settlement)
                    <tr>
                        <td class="mono">{{ $settlement->reference }}</td>
                        <td class="dim">{{ $settlement->period_from?->format('d M') }} – {{ $settlement->period_to?->format('d M') }}</td>
                        <td class="num">₹{{ number_format($settlement->expected_amount) }}</td>
                        <td class="num money {{ $settlement->variance < 0 ? 'neg' : 'pos' }}">{{ $settlement->variance < 0 ? '−' : '+' }}₹{{ number_format(abs($settlement->variance)) }}</td>
                        <td><x-status-badge :value="$settlement->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No settlements imported</div>Upload your first settlement report to begin matching payouts.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head">
            <h2>Claims in flight</h2>
            <a href="{{ route('app.reconciliation.claims') }}" style="margin-left:auto;font-size:12.5px">All claims →</a>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Reference</th><th>Stage</th><th class="num">Claimed</th><th class="num">Recovered</th></tr></thead>
                <tbody>
                @forelse($recentClaims as $claim)
                    <tr>
                        <td class="mono">{{ $claim->reference }}</td>
                        <td><x-status-badge :value="$claim->status" /></td>
                        <td class="num">₹{{ number_format($claim->amount_claimed) }}</td>
                        <td class="num money pos">₹{{ number_format($claim->recovered_amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty"><div class="big">No claims</div>Raise a claim from any open exception.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Activity</h2></div>
        <div class="card-body">
            <div class="timeline">
                @forelse($activity as $event)
                    <div class="tl-item">
                        <div style="font-size:13px;font-weight:600">{{ $event->action }}</div>
                        <div style="font-size:12px;color:var(--muted)">{{ $event->actor_name ?? 'QcomOS' }} · {{ $event->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="empty"><div class="big">No activity yet</div>Actions across your workspace appear here.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-body" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
        <span class="badge violet">⚡ {{ number_format($kpis['active_rules']) }} automation rules active</span>
        <span style="color:var(--muted);font-size:13px">Automation keeps budgets and bids inside your guardrails while you sleep.</span>
        <a href="{{ route('app.automation.index') }}" class="btn sm" style="margin-left:auto">Manage rules</a>
    </div>
</div>
@endsection
