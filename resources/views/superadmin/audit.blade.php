@extends('layouts.superadmin')

@section('title', 'Audit log')
@section('crumb', 'Every privileged action, platform-wide')

@section('content')
<div class="grid grid-3">
    <div class="stat"><div class="label">Total events</div><div class="value">{{ number_format($counts['total']) }}</div></div>
    <div class="stat"><div class="label">Today</div><div class="value">{{ number_format($counts['today']) }}</div></div>
    <div class="stat"><div class="label">Failed outcomes</div><div class="value" style="color:{{ $counts['failed'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format($counts['failed']) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($logs->total()) }} events</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <input class="input" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="Action contains…" style="width:180px">
            <input class="input" name="organization_id" value="{{ $filters['organization_id'] ?? '' }}" placeholder="Org ID" style="width:90px">
            <select class="input" name="outcome">
                <option value="all">All outcomes</option>
                <option value="success" @selected(($filters['outcome'] ?? '') === 'success')>Success</option>
                <option value="failed" @selected(($filters['outcome'] ?? '') === 'failed')>Failed</option>
            </select>
            <button class="btn" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Action</th><th>Actor</th><th>Org</th><th>Outcome</th><th>IP</th><th>When</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="mono">{{ $log->action }}</td>
                    <td>
                        {{ $log->actor_name ?? 'system' }}
                        <span class="badge gray">{{ $log->actor_type }}</span>
                    </td>
                    <td class="dim">{{ $log->organization_id ?? '—' }}</td>
                    <td><x-status-badge :value="$log->outcome" /></td>
                    <td class="mono dim">{{ $log->ip_address ?? '—' }}</td>
                    <td class="dim">{{ $log->created_at->format('d M, h:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><div class="big">No events match</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
