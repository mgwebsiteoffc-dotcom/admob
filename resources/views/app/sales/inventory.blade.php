@extends('layouts.app')

@section('title', 'Inventory snapshots')
@section('crumb', 'SalesPilot · saved stock by SKU and city')

@section('topbar-actions')
    <a class="btn sm" href="{{ route('app.sales.dashboard') }}">← Sales overview</a>
    <a class="btn sm" href="{{ route('app.sales.inventory.backup') }}">⬇ Backup inventory</a>
@endsection

@section('content')
<section class="card mb-lg">
    <div class="card-head">
        <div><h2>Save inventory snapshots</h2><div class="sub">Inventory is stored in this organization’s database and is available for future reports and WhatsApp answers.</div></div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('app.sales.inventory.import') }}" enctype="multipart/form-data" class="form-row cols-3" style="align-items:end" data-tour="inventory-import">
            @csrf
            <div><label class="fl" for="inventory-file">Inventory CSV</label><input class="input" id="inventory-file" type="file" name="file" accept=".csv,.txt,text/csv" required></div>
            <div><label class="fl" for="inventory-mode">Upload mode</label><select class="input" id="inventory-mode" name="mode" required><option value="dates">Refresh snapshot dates in file</option><option value="append">Append rows</option></select></div>
            <button class="btn primary" type="submit">Save inventory snapshot</button>
        </form>
        <div class="form-hint">Required columns: <code>sku_code, product_name, city_name, available_qty, snapshot_date</code>. Use a non-negative stock quantity and a date in YYYY-MM-DD or M/D/YYYY format.</div>
        <div class="btn-row mt-lg">
            <a class="btn sm" href="{{ route('app.sales.inventory.template') }}">Download CSV template</a>
            <a class="btn sm" href="{{ route('app.sales.inventory.backup') }}">Download all saved snapshots</a>
        </div>
    </div>
</section>

<section class="card">
    <div class="card-head" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <div><h2>Saved inventory</h2><div class="sub">{{ number_format($rowCount) }} matching rows · {{ $selectedDate === 'all' ? 'all snapshot dates' : ($selectedDate ?: 'no snapshots yet') }}</div></div>
        <form method="GET" action="{{ route('app.sales.inventory') }}" class="btn-row" style="margin-left:auto">
            <select class="input" name="snapshot_date" aria-label="Choose inventory snapshot date">
                <option value="all" @selected($selectedDate === 'all')>All snapshot dates</option>
                @foreach($snapshotDates as $snapshotDate)
                    <option value="{{ $snapshotDate }}" @selected($selectedDate === (string) $snapshotDate)>{{ $snapshotDate }}</option>
                @endforeach
            </select>
            <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Search SKU, product, city…" aria-label="Search inventory">
            <button class="btn sm" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Snapshot date</th><th>SKU</th><th>Product</th><th>City</th><th class="num">Available quantity</th><th>Source file</th></tr></thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td>{{ $record->snapshot_date->format('Y-m-d') }}</td>
                        <td>{{ $record->sku_code }}</td>
                        <td>{{ $record->product_name }}</td>
                        <td>{{ $record->city_name }}</td>
                        <td class="num">{{ number_format((float) $record->available_qty, 3) }}</td>
                        <td>{{ $record->source_file }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No saved inventory rows match this view. Import an inventory CSV to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-lg">{{ $records->links() }}</div>
</section>
@endsection
