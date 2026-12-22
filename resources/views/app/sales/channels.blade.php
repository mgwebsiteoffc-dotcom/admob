@extends('layouts.app')

@section('title', 'Marketplace reports')
@section('crumb', 'SalesPilot · cross-marketplace reporting')

@section('topbar-actions')
    <a class="btn sm" href="{{ route('app.sales.dashboard') }}">← Sales overview</a>
    <a class="btn sm" href="{{ route('app.settings.index') }}#connections">Connected accounts</a>
    <a class="btn sm" href="{{ route('app.sales.channels.template') }}">⬇ CSV template</a>
@endsection

@section('content')
<div class="card mb-lg">
    <div class="card-head"><div><h2>Marketplace report feeds</h2><span class="sub">One normalized daily view for connected channels. Upload the marketplace’s CSV when a live API feed is not available.</span></div></div>
    <div class="card-body">
        @if($connections->isEmpty())
            <div class="flash">No marketplace feeds are enabled for this workspace. Connect a CSV feed in <a href="{{ route('app.settings.index') }}#connections">Settings → Connected accounts</a> first.</div>
        @else
            <div class="btn-row" style="margin-bottom:14px">
                @foreach($connections as $connection)
                    <span class="badge green">{{ $platforms[$connection->platform]['name'] ?? ucfirst($connection->platform) }} · {{ $connection->workspace?->name }} · {{ $connection->last_synced_at ? 'updated '.$connection->last_synced_at->diffForHumans() : 'ready for import' }}</span>
                @endforeach
            </div>
            @can('manage-tenant')
                <form method="POST" action="{{ route('app.sales.channels.import') }}" enctype="multipart/form-data" class="form-row cols-3" style="align-items:end">
                    @csrf
                    <div><label class="fl" for="channel-connection">Marketplace & workspace</label>
                        <select class="input" id="channel-connection" name="connection_id" required>
                            @foreach($connections as $connection)
                                <option value="{{ $connection->id }}">{{ $platforms[$connection->platform]['name'] ?? ucfirst($connection->platform) }} · {{ $connection->workspace?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="fl" for="channel-file">Daily report CSV</label><input class="input" id="channel-file" type="file" name="file" accept=".csv,.txt,text/csv" required></div>
                    <div><label class="fl" for="channel-mode">Import mode</label><select class="input" id="channel-mode" name="mode" required><option value="dates">Refresh dates in this file</option><option value="append">Append rows</option></select></div>
                    <button class="btn primary" type="submit">Import marketplace report</button>
                </form>
            @endcan
            <div class="form-hint">Accepted columns include <code>report_date, sku_code, product_name, city_name, units_sold, sales_value, ad_spend, orders, available_qty</code>. Common marketplace aliases such as GMV, revenue, quantity, inventory and stock are recognized. Use ISO dates (YYYY-MM-DD) where possible; only data present in the upload is stored.</div>
        @endif
    </div>
</div>

<div class="grid grid-3 mb-lg">
    @forelse($summary as $channel)
        <div class="card">
            <div class="card-head"><h2>{{ $platforms[$channel->platform]['name'] ?? ucfirst($channel->platform) }}</h2></div>
            <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div><div class="dim">Report rows</div><strong>{{ number_format($channel->row_count) }}</strong></div>
                <div><div class="dim">Units sold</div><strong>{{ number_format((float) $channel->units_sold, 3) }}</strong></div>
                <div><div class="dim">Sales value</div><strong>₹{{ number_format((float) $channel->sales_value, 2) }}</strong></div>
                <div><div class="dim">Ad spend</div><strong>₹{{ number_format((float) $channel->ad_spend, 2) }}</strong></div>
                <div><div class="dim">Orders</div><strong>{{ number_format((int) $channel->orders) }}</strong></div>
                <div><div class="dim">Available stock</div><strong>{{ number_format((float) $channel->available_qty, 3) }}</strong></div>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body"><div class="strong">No channel reports imported yet</div><div class="dim" style="margin-top:4px">Enable a CSV feed, then upload a daily report to begin cross-marketplace reporting.</div></div></div>
    @endforelse
</div>

<div class="card">
    <div class="card-head" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <div><h2>Normalized channel data</h2><span class="sub">{{ number_format($rowCount) }} rows</span></div>
        <form method="GET" action="{{ route('app.sales.channels') }}" class="btn-row" style="margin-left:auto">
            <select class="input" name="platform" aria-label="Marketplace">
                <option value="all">All marketplaces</option>
                @foreach($supportedPlatforms as $platformCode)
                    <option value="{{ $platformCode }}" @selected($filters['platform'] === $platformCode)>{{ $platforms[$platformCode]['name'] ?? ucfirst($platformCode) }}</option>
                @endforeach
            </select>
            <input class="input" type="date" name="from" value="{{ $filters['from'] }}" aria-label="From date">
            <input class="input" type="date" name="to" value="{{ $filters['to'] }}" aria-label="To date">
            <button class="btn sm" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Marketplace</th><th>Workspace</th><th>SKU</th><th>Product</th><th>City</th><th class="num">Units</th><th class="num">Sales value</th><th class="num">Ad spend</th><th class="num">Orders</th><th class="num">Stock</th><th>Source</th></tr></thead>
            <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->report_date->format('Y-m-d') }}</td>
                    <td>{{ $platforms[$record->platform]['name'] ?? ucfirst($record->platform) }}</td>
                    <td>{{ $record->workspace?->name ?? '—' }}</td>
                    <td>{{ $record->sku_code ?? '—' }}</td>
                    <td>{{ $record->product_name ?? '—' }}</td>
                    <td>{{ $record->city_name ?? '—' }}</td>
                    <td class="num">{{ $record->units_sold === null ? '—' : number_format((float) $record->units_sold, 3) }}</td>
                    <td class="num">{{ $record->sales_value === null ? '—' : '₹'.number_format((float) $record->sales_value, 2) }}</td>
                    <td class="num">{{ $record->ad_spend === null ? '—' : '₹'.number_format((float) $record->ad_spend, 2) }}</td>
                    <td class="num">{{ $record->orders === null ? '—' : number_format($record->orders) }}</td>
                    <td class="num">{{ $record->available_qty === null ? '—' : number_format((float) $record->available_qty, 3) }}</td>
                    <td>{{ $record->source_file }}</td>
                </tr>
            @empty
                <tr><td colspan="12" class="empty">No marketplace report rows match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-lg">{{ $records->links() }}</div>
</div>
@endsection
