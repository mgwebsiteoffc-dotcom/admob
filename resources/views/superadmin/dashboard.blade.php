@extends('layouts.superadmin')

@section('title', 'Platform overview')
@section('crumb', 'All clients · MRR · health')

@section('topbar-actions')
    <a class="btn primary" href="{{ route('superadmin.clients.create') }}">+ New client</a>
@endsection

@section('content')
<div class="grid grid-5">
    <div class="stat"><div class="label">MRR</div><div class="value">₹{{ number_format($kpis['mrr']) }}</div><div class="hint">ARR ₹{{ number_format($kpis['mrr'] * 12 / 100000, 1) }}L</div></div>
    <div class="stat"><div class="label">Clients</div><div class="value">{{ number_format($kpis['clients']) }}</div><div class="hint">{{ $kpis['trialing'] }} trialing · {{ $kpis['active'] }} active</div></div>
    <div class="stat"><div class="label">Active users</div><div class="value">{{ number_format($kpis['users']) }}</div><div class="hint">{{ number_format($kpis['seats']) }} seats total</div></div>
    <div class="stat"><div class="label">Ad spend managed</div><div class="value">₹{{ number_format($kpis['spend']) }}</div><div class="hint">₹{{ number_format($kpis['sales']) }} sales</div></div>
    <div class="stat"><div class="label">Recovered (all-time)</div><div class="value" style="color:var(--green)">₹{{ number_format($kpis['recoveries']) }}</div></div>
</div>

<div class="grid grid-4 mt-lg">
    <div class="stat"><div class="label">Suspended</div><div class="value" style="color:var(--red)">{{ $kpis['suspended'] }}</div></div>
    <div class="stat"><div class="label">Open tickets</div><div class="value">{{ $kpis['open_tickets'] }}</div></div>
    <div class="stat"><div class="label">Failed jobs (24h)</div><div class="value" style="color:{{ $kpis['failed_jobs'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $kpis['failed_jobs'] }}</div></div>
    <div class="stat"><div class="label">Unpaid invoices</div><div class="value" style="color:{{ $kpis['unpaid_invoices'] > 0 ? 'var(--amber)' : 'var(--green)' }}">₹{{ number_format($kpis['unpaid_invoices']) }}</div></div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Newest clients</h2><a href="{{ route('superadmin.clients.index') }}" style="margin-left:auto;font-size:12.5px">All clients →</a></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Client</th><th>Plan</th><th>Status</th><th class="num">MRR</th><th>Joined</th></tr></thead>
                <tbody>
                @forelse($newClients as $client)
                    <tr>
                        <td><a class="strong" href="{{ route('superadmin.clients.show', $client) }}">{{ $client->name }}</a></td>
                        <td class="dim">{{ $client->plan()['name'] ?? $client->plan_code }}</td>
                        <td><x-status-badge :value="$client->status" /></td>
                        <td class="num">₹{{ number_format($client->mrr) }}</td>
                        <td class="dim">{{ $client->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No clients yet</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>At-risk clients</h2><span class="sub">past due or suspended</span></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Client</th><th>Status</th><th class="num">MRR</th><th>Since</th></tr></thead>
                <tbody>
                @forelse($atRisk as $client)
                    <tr>
                        <td><a class="strong" href="{{ route('superadmin.clients.show', $client) }}">{{ $client->name }}</a></td>
                        <td><x-status-badge :value="$client->status" /></td>
                        <td class="num">₹{{ number_format($client->mrr) }}</td>
                        <td class="dim">{{ $client->updated_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty"><div class="big">Nobody at risk 🎉</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-3 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Plan distribution</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Plan</th><th class="num">Clients</th><th class="num">MRR</th></tr></thead>
                <tbody>
                @foreach($planDistribution as $row)
                    <tr>
                        <td class="strong">{{ config('qcomos.plans.'.$row->plan_code.'.name', $row->plan_code) }}</td>
                        <td class="num">{{ $row->c }}</td>
                        <td class="num">₹{{ number_format($row->mrr) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Platform health</h2><span class="sub">{{ $kpis['connections'] }} connections live</span></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Platform</th><th>Status</th><th class="num">Connections</th></tr></thead>
                <tbody>
                @forelse($platformHealth as $row)
                    <tr>
                        <td class="strong">{{ ucfirst($row->platform) }}</td>
                        <td><x-status-badge :value="$row->status" /></td>
                        <td class="num">{{ $row->c }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty"><div class="big">No connections</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body" style="border-top:1px solid var(--line)">
            <div style="font-size:12.5px;color:var(--muted);font-weight:600;margin-bottom:8px">Service ops (all clients)</div>
            <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:13px">
                <span>📥 {{ $serviceOps['settlements'] }} settlements (7d)</span>
                <span>⚠ {{ $serviceOps['exceptions_open'] }} open exceptions</span>
                <span>✦ {{ $serviceOps['claims_open'] }} open claims</span>
                <span style="color:var(--green)">₹{{ number_format($serviceOps['recovered_30d']) }} recovered (30d)</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Urgent tickets</h2><a href="{{ route('superadmin.support.index') }}" style="margin-left:auto;font-size:12.5px">Desk →</a></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Ticket</th><th>Client</th><th>Priority</th></tr></thead>
                <tbody>
                @forelse($urgentTickets as $ticket)
                    <tr>
                        <td><a class="strong" href="{{ route('superadmin.support.show', $ticket) }}">{{ Str::limit($ticket->subject, 30) }}</a></td>
                        <td class="dim">{{ $ticket->organization?->name ?? '—' }}</td>
                        <td><x-status-badge :value="$ticket->priority" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty"><div class="big">No urgent tickets</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Recent audit events</h2><a href="{{ route('superadmin.audit') }}" style="margin-left:auto;font-size:12.5px">Full audit log →</a></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Action</th><th>Actor</th><th>Outcome</th><th>When</th></tr></thead>
            <tbody>
            @forelse($recentAudit as $log)
                <tr>
                    <td class="mono">{{ $log->action }}</td>
                    <td class="dim">{{ $log->actor_name ?? 'system' }} <span class="badge gray">{{ $log->actor_type }}</span></td>
                    <td><x-status-badge :value="$log->outcome" /></td>
                    <td class="dim">{{ $log->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty"><div class="big">No audit events</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
