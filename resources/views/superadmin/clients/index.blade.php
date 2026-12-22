@extends('layouts.superadmin')

@section('title', 'Clients')
@section('crumb', 'Every organization on the platform')

@section('topbar-actions')
    <a class="btn primary" href="{{ route('superadmin.clients.create') }}">+ New client</a>
@endsection

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">All clients</div><div class="value">{{ number_format($totals['all']) }}</div></div>
    <div class="stat"><div class="label">Active</div><div class="value" style="color:var(--green)">{{ number_format($totals['active']) }}</div></div>
    <div class="stat"><div class="label">Trialing</div><div class="value" style="color:var(--amber)">{{ number_format($totals['trial']) }}</div></div>
    <div class="stat"><div class="label">Suspended</div><div class="value" style="color:var(--red)">{{ number_format($totals['suspended']) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($clients->total()) }} clients</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, legal name, email, GSTIN…" style="width:240px">
            <select class="input" name="status">
                <option value="all">All statuses</option>
                @foreach(['trialing','active','past_due','suspended','cancelled'] as $s)
                    <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucwords(str_replace('_',' ', $s)) }}</option>
                @endforeach
            </select>
            <select class="input" name="plan">
                <option value="all">All plans</option>
                @foreach($plans as $code => $plan)
                    <option value="{{ $code }}" @selected(($filters['plan'] ?? '') === $code)>{{ $plan['name'] }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Client</th><th>Plan</th><th>Status</th><th class="num">MRR</th><th class="num">Users</th><th class="num">Workspaces</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            @forelse($clients as $client)
                <tr>
                    <td>
                        <a class="strong" href="{{ route('superadmin.clients.show', $client) }}">{{ $client->name }}</a>
                        <div class="dim" style="font-size:11.5px">{{ $client->billing_email }}</div>
                    </td>
                    <td class="dim">{{ $client->plan()['name'] ?? $client->plan_code }}</td>
                    <td><x-status-badge :value="$client->status" /></td>
                    <td class="num">₹{{ number_format($client->mrr) }}</td>
                    <td class="num">{{ $client->users_count }}</td>
                    <td class="num">{{ $client->workspaces_count }}</td>
                    <td class="dim">{{ $client->created_at->format('d M Y') }}</td>
                    <td><a class="btn sm" href="{{ route('superadmin.clients.show', $client) }}">Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><div class="big">No clients match</div>Adjust filters or create a client.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $clients->links() }}
</div>
@endsection
