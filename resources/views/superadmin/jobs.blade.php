@extends('layouts.superadmin')

@section('title', 'Jobs & webhooks')
@section('crumb', 'Queue health, sync jobs and event delivery')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Running now</div><div class="value">{{ number_format($kpis['running']) }}</div></div>
    <div class="stat"><div class="label">Completed (24h)</div><div class="value" style="color:var(--green)">{{ number_format($kpis['completed_24h']) }}</div></div>
    <div class="stat"><div class="label">Failed (24h)</div><div class="value" style="color:{{ $kpis['failed_24h'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format($kpis['failed_24h']) }}</div></div>
    <div class="stat"><div class="label">Webhook failures</div><div class="value" style="color:{{ $kpis['webhook_failures'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format($kpis['webhook_failures']) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Job monitor</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Job</th><th>Org</th><th>Status</th><th class="num">Attempts</th><th>Started</th><th>Finished</th><th>Error</th><th></th></tr></thead>
            <tbody>
            @forelse($jobs as $job)
                <tr>
                    <td class="mono">{{ class_basename($job->job_class) }}</td>
                    <td class="dim">{{ $job->organization_id ?? '—' }}</td>
                    <td><x-status-badge :value="$job->status" /></td>
                    <td class="num">{{ $job->attempts }}</td>
                    <td class="dim">{{ $job->started_at?->diffForHumans() ?? '—' }}</td>
                    <td class="dim">{{ $job->finished_at?->diffForHumans() ?? '—' }}</td>
                    <td class="dim" style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $job->last_error ?? '—' }}</td>
                    <td>
                        @if($job->status === 'failed')
                            <form method="POST" action="{{ route('superadmin.jobs.retry', $job) }}">@csrf
                                <button class="btn sm" type="submit">Retry</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><div class="big">No jobs recorded</div>Sync and automation runs appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $jobs->links() }}
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Recent webhook events</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Source</th><th>Event</th><th>Status</th><th>Processed</th><th>Error</th></tr></thead>
            <tbody>
            @forelse($webhooks as $hook)
                <tr>
                    <td class="strong">{{ ucfirst($hook->source) }}</td>
                    <td class="mono">{{ $hook->event_type ?? '—' }}</td>
                    <td><x-status-badge :value="$hook->status" /></td>
                    <td class="dim">{{ $hook->processed_at?->diffForHumans() ?? '—' }}</td>
                    <td class="dim" style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $hook->error ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><div class="big">No webhook events</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
