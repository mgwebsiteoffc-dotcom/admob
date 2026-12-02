@extends('layouts.app')

@section('title', 'Campaigns')
@section('crumb', 'Blinkit advertising · synced from the platform')

@section('topbar-actions')
    <form method="POST" action="{{ route('app.campaigns.sync') }}">
        @csrf
        <button class="btn primary" type="submit">⟳ Sync from Blinkit</button>
    </form>
@endsection

@section('content')
<div class="filter-bar">
    <form method="GET" action="{{ route('app.campaigns.index') }}" class="filter-bar" style="margin-bottom:0">
        <select class="input" name="status" onchange="this.form.submit()">
            <option value="all">All statuses</option>
            @foreach(['DRAFT','UNDER_REVIEW','SCHEDULED','ACTIVE','ON_HOLD','COMPLETED','STOPPED','INVALID'] as $s)
                <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucwords(strtolower(str_replace('_',' ', $s))) }}{{ isset($counts[$s]) ? ' · '.$counts[$s] : '' }}</option>
            @endforeach
        </select>
        <select class="input" name="type" onchange="this.form.submit()">
            <option value="all">All types</option>
            @foreach($types as $t)
                <option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ ucwords(strtolower(str_replace('_',' ', $t))) }}</option>
            @endforeach
        </select>
        <input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search campaigns…" style="width:220px">
        <button class="btn" type="submit">Filter</button>
    </form>
</div>

<div class="card">
    <form method="POST" id="bulk-form">
        @csrf
        <div class="card-head">
            <h2>{{ number_format($campaigns->total()) }} campaigns</h2>
            <div class="btn-row" style="margin-left:auto">
                <button class="btn sm" type="submit" formaction="{{ route('app.campaigns.stop') }}" form="bulk-form"
                        onclick="return confirm('Stop the selected campaigns? UNDER_REVIEW and DRAFT campaigns cannot be stopped.')">■ Stop selected</button>
            </div>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:34px"><input type="checkbox" onclick="document.querySelectorAll('.cselect').forEach(c => c.checked = this.checked)"></th>
                        <th>Campaign</th><th>Type</th><th>Status</th>
                        <th class="num">Budget</th><th class="num">Spend</th><th class="num">Sales</th><th class="num">ROAS</th>
                        <th>Last synced</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($campaigns as $campaign)
                    <tr>
                        <td>
                            @if(in_array($campaign->status, ['ACTIVE','ON_HOLD','SCHEDULED']))
                                <input class="cselect" type="checkbox" name="campaign_ids[]" value="{{ $campaign->id }}">
                            @endif
                        </td>
                        <td>
                            <a class="strong" href="{{ route('app.campaigns.show', $campaign) }}">{{ Str::limit($campaign->name, 40) }}</a>
                            <div class="dim" style="font-size:11.5px">#{{ $campaign->external_id }} · {{ $campaign->workspace?->name }}</div>
                        </td>
                        <td class="dim">{{ ucwords(strtolower(str_replace('_',' ', $campaign->asset_type))) }}</td>
                        <td><x-status-badge :value="$campaign->status" /></td>
                        <td class="num">₹{{ number_format($campaign->budget) }}</td>
                        <td class="num">₹{{ number_format($campaign->spend) }}</td>
                        <td class="num">₹{{ number_format($campaign->sales) }}</td>
                        <td class="num strong">{{ $campaign->roas() }}×</td>
                        <td class="dim">{{ $campaign->last_synced_at?->diffForHumans() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty">
                            <div class="big">No campaigns found</div>
                            <p style="margin-bottom:14px">Connect a Blinkit API key, then sync — campaigns appear here within seconds.</p>
                            <a class="btn primary" href="{{ route('app.settings.index') }}#connections">Connect Blinkit</a>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </form>
    {{ $campaigns->links() }}
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Repeat a winning campaign to new cities</h2><span class="sub">Batches of 1–10 per Blinkit write rules</span></div>
    <div class="card-body">
        <form method="POST" action="{{ route('app.campaigns.repeat') }}">
            @csrf
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Source campaign</label>
                    <select class="input" name="source_campaign_id" required>
                        @foreach($campaigns->whereIn('status', ['ACTIVE','COMPLETED']) as $campaign)
                            <option value="{{ $campaign->id }}">{{ Str::limit($campaign->name, 46) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="fl">Target city IDs (comma separated)</label>
                    <input class="input" name="city_ids_csv" required placeholder="e.g. 1, 5, 12 or -1 for All India">
                    <div class="form-hint">Blinkit city ids; -1 targets All India. Max 10 per batch.</div>
                </div>
                <div>
                    <label class="fl">Budget scale</label>
                    <select class="input" name="budget_scale">
                        <option value="0.5">0.5×</option>
                        <option value="1" selected>1×</option>
                        <option value="1.5">1.5×</option>
                        <option value="2">2×</option>
                    </select>
                </div>
            </div>
            <button class="btn primary" type="submit">Create repeats</button>
        </form>
    </div>
</div>
@endsection
