@extends('layouts.app')

@section('title', Str::limit($campaign->name, 50))
@section('crumb', 'Campaign details')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Status</div><div class="value" style="font-size:17px;margin-top:10px"><x-status-badge :value="$campaign->status" /></div></div>
    <div class="stat"><div class="label">Budget</div><div class="value">₹{{ number_format($campaign->budget) }}</div><div class="hint">{{ $campaign->pacing_type ?: '—' }} pacing</div></div>
    <div class="stat"><div class="label">Spend</div><div class="value">₹{{ number_format($campaign->spend) }}</div><div class="hint">{{ number_format($campaign->impressions) }} impressions</div></div>
    <div class="stat"><div class="label">Sales</div><div class="value">₹{{ number_format($campaign->sales) }}</div><div class="hint">Return on ad spend (ROAS) {{ $campaign->roas() }}×</div></div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Details</h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt>Platform</dt><dd>{{ ucfirst($campaign->platform) }}</dd>
                <dt>Type</dt><dd>{{ config('qcomos.blinkit.campaign_type_labels.'.$campaign->asset_type, ucwords(strtolower(str_replace('_', ' ', $campaign->asset_type)))) }}</dd>
                <dt>Workspace</dt><dd>{{ $campaign->workspace?->name ?? '—' }}</dd>
                <dt>Schedule</dt><dd>{{ $campaign->start_date?->format('d M Y') ?? '—' }} → {{ $campaign->end_date?->format('d M Y') ?? 'No end date' }}</dd>
                <dt>Locations</dt><dd>{{ in_array(-1, array_map('intval', $campaign->city_ids ?? []), true) ? 'All India' : (count($campaign->city_ids ?? []) ? count($campaign->city_ids).' selected cities' : 'All India') }}</dd>
                <dt>Days and times</dt><dd>{{ $campaign->days_of_week ? count($campaign->days_of_week).' selected days' : 'All days' }} · {{ $campaign->timeslots ? count($campaign->timeslots).' time slots' : 'All day' }}</dd>
                <dt>Last updated</dt><dd>{{ $campaign->last_synced_at?->diffForHumans() ?? 'Never' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Targets</h2><span class="sub">{{ $campaign->targets->count() }} rows</span></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Target</th><th>Type</th><th>Match</th><th class="num">Cost per 1,000 impressions</th><th class="num">Max bid boost</th></tr></thead>
                <tbody>
                @forelse($campaign->targets as $target)
                    <tr>
                        <td class="strong">{{ is_numeric($target->target_key) ? 'Category selection' : $target->target_key }}</td>
                        <td class="dim">{{ ucwords(str_replace('_', ' ', $target->target_type)) }}</td>
                        <td class="dim">{{ $target->match_type ? ucfirst(strtolower($target->match_type)) : '—' }}</td>
                        <td class="num">₹{{ number_format($target->cpm, 2) }}</td>
                        <td class="num">{{ $target->max_boost ? '₹'.number_format($target->max_boost, 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No audience details yet</div>Audience details will appear here when Blinkit shares them.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($campaign->platform === 'blinkit' && in_array($campaign->asset_type, ['PRODUCT_LISTING', 'BANNER_LISTING'], true) && $campaign->external_id)
<div class="card mt-lg"><div class="card-head"><h2>Add keyword targets on Blinkit</h2><span class="sub">EXACT / SMART CPM bidding</span></div><div class="card-body">
@if($errors->has('keywords'))<div class="alert error">{{ $errors->first('keywords') }}</div>@endif
<p class="dim">Add or update one keyword per line: keyword | EXACT CPM | SMART CPM. To remove a target, enter REMOVE: keyword. Blinkit may apply performance targeting asynchronously. A timeout may have an uncertain result; verify before resubmitting.</p>
<form method="POST" action="{{ route('app.campaigns.keywords.update', $campaign) }}">@csrf
<textarea class="input" name="keywords" rows="4" placeholder="bath soap case | 450 | 300&#10;soap holder | 250 |">{{ old('keywords') }}</textarea>
<div class="mt-lg"><button class="btn primary" type="submit">Add / update keywords in Blinkit</button></div></form>
</div></div>
@endif

<div class="card mt-lg">
    <div class="card-head"><h2>Daily performance (last 30 days)</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Date (IST)</th><th class="num">Impressions</th><th class="num">Clicks</th><th class="num">Click-through rate</th><th class="num">Direct sales</th><th class="num">Indirect sales</th><th class="num">Budget used</th><th class="num">Return on ad spend (ROAS)</th></tr></thead>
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
                <tr><td colspan="8" class="empty"><div class="big">No daily performance yet</div>Daily campaign results will appear here when available.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
