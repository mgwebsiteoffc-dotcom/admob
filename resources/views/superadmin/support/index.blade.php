@extends('layouts.superadmin')

@section('title', 'Support desk')
@section('crumb', 'Tickets across all clients')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Open</div><div class="value">{{ number_format($kpis['open']) }}</div></div>
    <div class="stat"><div class="label">Pending</div><div class="value" style="color:var(--amber)">{{ number_format($kpis['pending']) }}</div></div>
    <div class="stat"><div class="label">Urgent</div><div class="value" style="color:var(--red)">{{ number_format($kpis['urgent']) }}</div></div>
    <div class="stat"><div class="label">Resolved (7d)</div><div class="value" style="color:var(--green)">{{ number_format($kpis['resolved_7d']) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($tickets->total()) }} tickets</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <select class="input" name="status" onchange="this.form.submit()">
                <option value="all">All statuses</option>
                @foreach(['open','pending','resolved','closed'] as $s)
                    <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Ref</th><th>Subject</th><th>Client</th><th>Category</th><th>Priority</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
            @forelse($tickets as $ticket)
                <tr>
                    <td class="mono">{{ $ticket->reference }}</td>
                    <td><a class="strong" href="{{ route('superadmin.support.show', $ticket) }}">{{ Str::limit($ticket->subject, 38) }}</a></td>
                    <td class="dim">{{ $ticket->organization?->name ?? '—' }}</td>
                    <td class="dim">{{ ucfirst($ticket->category) }}</td>
                    <td><x-status-badge :value="$ticket->priority" /></td>
                    <td><x-status-badge :value="$ticket->status" /></td>
                    <td class="dim">{{ $ticket->updated_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><div class="big">No tickets</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
</div>
@endsection
