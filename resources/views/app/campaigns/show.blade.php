@extends('layouts.app')

@section('title', Str::limit($campaign->name, 50))
@section('crumb', 'Campaigns · #' . $campaign->external_id)

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Status</div><div class="value" style="font-size:17px;margin-top:10px"><x-status-badge :value="$campaign->status" /></div></div>
    <div class="stat"><div class="label">Budget</div><div class="value">₹{{ number_format($campaign->budget) }}</div><div class="hint">{{ $campaign->pacing_type ?: '—' }} pacing</div></div>
    <div class="stat"><div class="label">Spend</div><div class="value">₹{{ number_format($campaign->spend) }}</div><div class="hint">{{ number_format($campaign->impressions) }} impressions</div></div>
    <div class="stat"><div class="label">Sales</div><div class="value">₹{{ number_format($campaign->sales) }}</div><div class="hint">ROAS {{ $campaign->roas() }}×</div></div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Details</h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt>Platform</dt><dd>{{ ucfirst($campaign->platform) }}</dd>
                <dt>Type</dt><dd>{{ ucwords(strtolower(str_replace('_', ' ', $campaign->asset_type))) }}</dd>
                <dt>Workspace</dt><dd>{{ $campaign->workspace?->name ?? '—' }}</dd>
                <dt>Schedule</dt><dd>{{ $campaign->start_date?->format('d M Y') ?? '—' }} → {{ $campaign->end_date?->format('d M Y') ?? 'No end date' }}</dd>
                <dt>Cities</dt><dd>{{ $campaign->city_ids ? implode(', ', $campaign->city_ids) : 'All India' }}</dd>
                <dt>Days / timeslots</dt><dd>{{ $campaign->days_of_week ? implode(', ', $campaign->days_of_week) : 'All days' }} · {{ $campaign->timeslots ? count($campaign->timeslots).' slots' : 'All day' }}</dd>
                <dt>Last synced</dt><dd>{{ $campaign->last_synced_at?->diffForHumans() ?? 'Never' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Targets</h2><span class="sub">{{ $campaign->targets->count() }} rows</span></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Target</th><th>Type</th><th>Match</th><th class="num">CPM</th><th class="num">Max boost</th></tr></thead>
                <tbody>
                @forelse($campaign->targets as $target)
                    <tr>
                        <td class="strong">{{ $target->target_key }}</td>
                        <td class="dim">{{ $target->target_type }}</td>
                        <td class="dim">{{ $target->match_type ?? '—' }}</td>
                        <td class="num">₹{{ number_format($target->cpm, 2) }}</td>
                        <td class="num">{{ $target->max_boost ? '₹'.number_format($target->max_boost, 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No targeting synced</div>Targets sync with campaign detail pulls.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Daily performance (last 30 days)</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Date (IST)</th><th class="num">Impr.</th><th class="num">Clicks</th><th class="num">CTR</th><th class="num">Direct sales</th><th class="num">Indirect sales</th><th class="num">Budget used</th><th class="num">Total ROAS</th></tr></thead>
            <tbody>
            @forelse($campaign->dailyMetrics as $m)
                <tr>
                    <td class="mono">{{ $m->date_ist->format('d M Y') }}</td>
                    <td class="num">{{ number_format($m->impressions) }}</td>
                    <td class="num">{{ number_format($m->clicks) }}</td>
                    <td class="num">{{ number_format($m->ctr, 2) }}%</td>
                    <td class="num">₹{{ number_format($m->direct_sales) }}</td>
                    <td class="num">₹{{ number_format($m->indirect_sales) }}</td>
                    <td class="num">₹{{ number_format($m->budget_consumed) }}</td>
                    <td class="num strong">{{ number_format($m->total_roas, 2) }}×</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><div class="big">No daily metrics yet</div>Metrics land with the daily report sync.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
