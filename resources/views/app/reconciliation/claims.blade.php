@extends('layouts.app')

@section('title', 'Claims')
@section('crumb', 'Reconciliation · recover what you are owed')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Total claimed</div><div class="value">₹{{ number_format($kpis['claimed']) }}</div></div>
    <div class="stat"><div class="label">Recovered</div><div class="value" style="color:var(--green)">₹{{ number_format($kpis['recovered']) }}</div></div>
    <div class="stat"><div class="label">Open claims</div><div class="value">{{ number_format($kpis['open']) }}</div></div>
    <div class="stat"><div class="label">Success rate</div><div class="value">{{ $kpis['success_rate'] }}%</div><div class="hint">recovered vs closed</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($claims->total()) }} claims</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <select class="input" name="status" onchange="this.form.submit()">
                <option value="all">All statuses</option>
                @foreach(['evidence_ready','submitted','under_review','approved','recovered','rejected'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucwords(str_replace('_',' ', $st)) }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Reference</th><th>Platform</th><th>Portal case</th><th>Stage</th><th class="num">Claimed</th><th class="num">Recovered</th><th>Filed</th><th></th></tr></thead>
            <tbody>
            @forelse($claims as $claim)
                <tr>
                    <td class="mono">{{ $claim->reference }}</td>
                    <td>{{ ucfirst($claim->platform ?? '—') }}</td>
                    <td class="mono dim">{{ $claim->portal_case_id ?? '—' }}</td>
                    <td><x-status-badge :value="$claim->status" /></td>
                    <td class="num">₹{{ number_format($claim->amount_claimed) }}</td>
                    <td class="num money pos">₹{{ number_format($claim->recovered_amount) }}</td>
                    <td class="dim">{{ $claim->filed_on?->format('d M Y') ?? '—' }}</td>
                    <td>
                        @if(! in_array($claim->status, ['recovered', 'rejected'], true))
                            <form method="POST" action="{{ route('app.reconciliation.claims.advance', $claim) }}" class="btn-row">
                                @csrf
                                <input type="hidden" name="note" value="">
                                <button class="btn sm primary" type="submit">Advance →</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><div class="big">No claims yet</div>Raise a claim from an open exception to start recovery.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $claims->links() }}
</div>

<div class="card mt-lg">
    <div class="card-body" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
        <span class="badge violet">Managed reconciliation</span>
        <span style="color:var(--muted);font-size:13px">Our ops team files, follows up and recovers for you — zero-leakage playbook, audit-ready evidence.</span>
        <a class="btn sm" style="margin-left:auto" href="{{ route('app.reconciliation.managed-service') }}">Explore managed service</a>
    </div>
</div>
@endsection
