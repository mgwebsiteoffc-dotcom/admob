@extends('layouts.superadmin')

@section('title', 'Website enquiries')
@section('crumb', 'Public website · sales enquiries')

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">New enquiries</div><div class="value">{{ number_format($counts['new'] ?? 0) }}</div></div>
    <div class="stat"><div class="label">Being followed up</div><div class="value">{{ number_format($counts['contacted'] ?? 0) }}</div></div>
    <div class="stat"><div class="label">Converted</div><div class="value">{{ number_format($counts['converted'] ?? 0) }}</div></div>
    <div class="stat"><div class="label">Closed</div><div class="value">{{ number_format($counts['closed'] ?? 0) }}</div></div>
</div>

<div class="card mt-lg">
    <div class="card-head">
        <h2>{{ number_format($leads->total()) }} enquiries</h2>
        <form method="GET" class="filter-bar" style="margin:0 0 0 auto">
            <select class="input" name="status" onchange="this.form.submit()">
                @foreach(['all' => 'All statuses', 'new' => 'New', 'contacted' => 'Being followed up', 'converted' => 'Converted', 'closed' => 'Closed'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Received</th><th>Contact</th><th>Brand</th><th>Interested in</th><th>Message</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($leads as $lead)
                <tr>
                    <td class="dim">{{ $lead->created_at->format('d M Y, H:i') }}</td>
                    <td><strong>{{ $lead->name }}</strong><br><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@if($lead->phone)<br><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a>@endif</td>
                    <td>{{ $lead->company ?: '—' }}</td>
                    <td>{{ ['demo' => 'Product demo', 'pricing' => 'Pricing', 'managed_service' => 'Managed reconciliation', 'partnership' => 'Agency / partnership'][$lead->interest] ?? ucfirst($lead->interest) }}</td>
                    <td style="max-width:280px;white-space:normal">{{ $lead->message ?: '—' }}</td>
                    <td><x-status-badge :value="$lead->status" /></td>
                    <td>
                        <form method="POST" action="{{ route('superadmin.leads.update', $lead) }}" class="filter-bar" style="margin:0">
                            @csrf @method('PATCH')
                            <select class="input" name="status" aria-label="Update enquiry status">
                                @foreach(['new' => 'New', 'contacted' => 'Followed up', 'converted' => 'Converted', 'closed' => 'Closed'] as $value => $label)
                                    <option value="{{ $value }}" @selected($lead->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="btn sm" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><div class="big">No enquiries yet</div>Website contact requests will appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $leads->links() }}
</div>
@endsection
