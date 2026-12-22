@extends('layouts.app')

@section('title', 'Settlements')
@section('crumb', 'Reconciliation · expected vs received')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">Expected</div><div class="value">₹{{ number_format($kpis['expected']) }}</div></div>
    <div class="stat"><div class="label">Received</div><div class="value">₹{{ number_format($kpis['actual']) }}</div></div>
    <div class="stat"><div class="label">Variance</div><div class="value" style="color:{{ $kpis['variance'] < 0 ? 'var(--red)' : 'var(--green)' }}">{{ $kpis['variance'] < 0 ? '−' : '+' }}₹{{ number_format(abs($kpis['variance'])) }}</div></div>
    <div class="stat"><div class="label">Line match rate</div><div class="value">{{ $kpis['lines'] > 0 ? round(100 * $kpis['matched'] / $kpis['lines'], 1) : 0 }}%</div><div class="hint">{{ number_format($kpis['matched']) }} / {{ number_format($kpis['lines']) }} lines</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Upload settlement report</h2><a class="btn sm" href="{{ route('app.reconciliation.template') }}">⬇ Download spreadsheet template</a></div>
    <div class="card-body">
        <p class="form-hint" style="margin-bottom:14px">Use the template to prepare your settlement lines, then upload the completed spreadsheet. Save as CSV and enter amounts as numbers without currency signs or commas.</p>
        <form method="POST" action="{{ route('app.reconciliation.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Platform</label>
                    <select class="input" name="platform">
                        <option value="blinkit">Blinkit</option>
                        <option value="zepto">Zepto</option>
                        <option value="instamart">Instamart</option>
                    </select>
                </div>
                <div>
                    <label class="fl">Reference</label>
                    <input class="input" name="reference" required maxlength="80" placeholder="e.g. BLK-NOV-W2">
                </div>
                <div>
                    <label class="fl">Settlement report</label>
                    <input class="input" type="file" name="file" accept=".csv,.txt" required>
                </div>
            </div>
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Period from</label>
                    <input class="input" type="date" name="period_from" required>
                </div>
                <div>
                    <label class="fl">Period to</label>
                    <input class="input" type="date" name="period_to" required>
                </div>
            </div>
            <button class="btn primary" type="submit">Import & reconcile</button>
        </form>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($settlements->total()) }} settlements</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <select class="input" name="platform" onchange="this.form.submit()">
                <option value="all">All platforms</option>
                @foreach(['blinkit','zepto','instamart'] as $p)
                    <option value="{{ $p }}" @selected(($filters['platform'] ?? '') === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <select class="input" name="status" onchange="this.form.submit()">
                <option value="all">All statuses</option>
                @foreach(['processed','reconciled','disputed'] as $s)
                    <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Reference</th><th>Platform</th><th>Period</th><th class="num">Lines</th><th class="num">Expected</th><th class="num">Received</th><th class="num">Variance</th><th class="num">Exceptions</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($settlements as $s)
                <tr>
                    <td class="mono">{{ $s->reference }}</td>
                    <td>{{ ucfirst($s->platform) }}</td>
                    <td class="dim">{{ $s->period_from?->format('d M') }} – {{ $s->period_to?->format('d M Y') }}</td>
                    <td class="num">{{ number_format($s->line_count) }}</td>
                    <td class="num">₹{{ number_format($s->expected_amount) }}</td>
                    <td class="num">₹{{ number_format($s->actual_amount) }}</td>
                    <td class="num money {{ $s->variance < 0 ? 'neg' : 'pos' }}">{{ $s->variance < 0 ? '−' : '+' }}₹{{ number_format(abs($s->variance)) }}</td>
                    <td class="num">{{ number_format($s->exception_count) }}</td>
                    <td><x-status-badge :value="$s->status" /></td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty"><div class="big">No settlements yet</div>Upload your first settlement report above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $settlements->links() }}
</div>
@endsection
