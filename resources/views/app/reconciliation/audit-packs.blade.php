@extends('layouts.app')

@section('title', 'Audit packs')
@section('crumb', 'Reconciliation · audit-ready evidence')

@section('content')
<div class="card">
    <div class="card-head"><h2>Generate audit pack</h2><span class="sub">Packs expire after 30 days</span></div>
    <div class="card-body">
        <form method="POST" action="{{ route('app.reconciliation.audit-packs.create') }}">
            @csrf
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Pack name</label>
                    <input class="input" name="name" required maxlength="160" placeholder="e.g. Nov 2026 Blinkit audit">
                </div>
                <div>
                    <label class="fl">Period label</label>
                    <input class="input" name="period_label" required maxlength="60" placeholder="e.g. 1–15 Nov 2026">
                </div>
                <div>
                    <label class="fl">Platform</label>
                    <select class="input" name="platform">
                        <option value="">All platforms</option>
                        <option value="blinkit">Blinkit</option>
                        <option value="zepto">Zepto</option>
                        <option value="instamart">Instamart</option>
                    </select>
                </div>
            </div>
            <button class="btn primary" type="submit">Generate pack</button>
        </form>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>{{ number_format($packs->total()) }} packs</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Pack</th><th>Period</th><th>Platform</th><th>Status</th><th>Manifest</th><th>Expires</th><th>Created</th></tr></thead>
            <tbody>
            @forelse($packs as $pack)
                <tr>
                    <td class="strong">{{ $pack->name }}</td>
                    <td class="dim">{{ $pack->period_label }}</td>
                    <td>{{ $pack->platform ? ucfirst($pack->platform) : 'All' }}</td>
                    <td><x-status-badge :value="$pack->status" /></td>
                    <td class="dim" style="font-size:12px">
                        @if($pack->manifest)
                            {{ $pack->manifest['settlements'] ?? 0 }} settlements · {{ $pack->manifest['lines'] ?? 0 }} lines · {{ $pack->manifest['claims'] ?? 0 }} claims
                        @else
                            —
                        @endif
                    </td>
                    <td class="dim">{{ $pack->expires_at?->format('d M Y') ?? '—' }}</td>
                    <td class="dim">{{ $pack->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><div class="big">No audit packs</div>Generate a pack before your next audit or CxO review.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $packs->links() }}
</div>
@endsection
