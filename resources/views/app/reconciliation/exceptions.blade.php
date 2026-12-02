@extends('layouts.app')

@section('title', 'Exceptions')
@section('crumb', 'Reconciliation · unresolved leakage')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Open</div><div class="value">{{ number_format($kpis['open']) }}</div></div>
    <div class="stat"><div class="label">Open value</div><div class="value" style="color:var(--red)">₹{{ number_format($kpis['open_value']) }}</div></div>
    <div class="stat"><div class="label">Investigating</div><div class="value">{{ number_format($kpis['investigating']) }}</div></div>
    <div class="stat"><div class="label">Recovered</div><div class="value" style="color:var(--green)">₹{{ number_format($kpis['recovered']) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($exceptions->total()) }} exceptions</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <select class="input" name="status" onchange="this.form.submit()">
                <option value="all">All statuses</option>
                @foreach(['open','investigating','claim_raised','recovered','written_off'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucwords(str_replace('_',' ', $st)) }}</option>
                @endforeach
            </select>
            <select class="input" name="platform" onchange="this.form.submit()">
                <option value="all">All platforms</option>
                @foreach(['blinkit','zepto','instamart'] as $p)
                    <option value="{{ $p }}" @selected(($filters['platform'] ?? '') === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Reference</th><th>Exception</th><th>Platform</th><th>Priority</th><th class="num">Amount</th><th>Status</th><th>Claim</th><th></th></tr></thead>
            <tbody>
            @forelse($exceptions as $exception)
                <tr>
                    <td class="mono">{{ $exception->reference }}</td>
                    <td>
                        <div class="strong">{{ $exception->title }}</div>
                        <div class="dim" style="font-size:11.5px">{{ ucwords(str_replace('_',' ', $exception->type ?? $exception->exception_type ?? 'variance')) }}</div>
                    </td>
                    <td>{{ ucfirst($exception->platform ?? '—') }}</td>
                    <td><x-status-badge :value="$exception->priority ?? 'normal'" /></td>
                    <td class="num money neg">₹{{ number_format($exception->amount) }}</td>
                    <td><x-status-badge :value="$exception->status" /></td>
                    <td>
                        @if($exception->claim_id)
                            <span class="badge blue">Claim #{{ $exception->claim_id }}</span>
                        @else
                            <span class="dim">—</span>
                        @endif
                    </td>
                    <td>
                        @if(! $exception->claim_id && $exception->status === 'open')
                            <form method="POST" action="{{ route('app.reconciliation.exceptions.claim', $exception) }}">
                                @csrf
                                <button class="btn sm primary" type="submit">Raise claim</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><div class="big">No exceptions</div>When settlement lines don't match, they appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $exceptions->links() }}
</div>
@endsection
