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
            <thead><tr><th>Received</th><th>Contact</th><th>Brand details</th><th>Interested in</th><th>Call request</th><th>Message</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($leads as $lead)
                <tr>
                    <td class="dim">{{ $lead->created_at->format('d M Y, H:i') }}</td>
                    <td><strong>{{ $lead->name }}</strong><br><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@if($lead->phone)<br><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a>@endif</td>
                    <td>
                        <strong>{{ $lead->company ?: '—' }}</strong>
                        @if($lead->selling_platforms)<br><span class="dim">{{ implode(', ', $lead->selling_platforms) }}</span>@endif
                        @if($lead->monthly_revenue_range)<br><span class="dim">{{ ['under_10l' => 'Under ₹10 lakh', '10l_50l' => '₹10–50 lakh', '50l_2cr' => '₹50 lakh–₹2 crore', '2cr_10cr' => '₹2–10 crore', 'over_10cr' => 'Over ₹10 crore', 'prefer_not_to_say' => 'Revenue not shared'][$lead->monthly_revenue_range] ?? $lead->monthly_revenue_range }}</span>@endif
                    </td>
                    <td>{{ ['demo' => 'Product demo', 'adpilot' => 'AdPilot', 'salespilot' => 'SalesPilot', 'reconpilot' => 'ReconPilot', 'pricing' => 'Pricing', 'managed_service' => 'Managed reconciliation', 'partnership' => 'Agency / partnership'][$lead->interest] ?? ucfirst($lead->interest) }}</td>
                    <td>
                        @if($lead->call_requested)
                            <span class="badge amber">Requested</span><br>
                            <strong>{{ $lead->preferred_call_date?->format('d M Y') ?: 'Date not set' }}</strong><br>
                            <span class="dim">{{ ['10:00-12:00' => '10 am–12 pm', '12:00-14:00' => '12–2 pm', '14:00-16:00' => '2–4 pm', '16:00-18:00' => '4–6 pm'][$lead->preferred_call_slot] ?? $lead->preferred_call_slot }} IST</span>
                        @else
                            <span class="dim">Not requested</span>
                        @endif
                    </td>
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
                <tr><td colspan="8" class="empty"><div class="big">No enquiries yet</div>Website contact requests will appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $leads->links() }}
</div>
@endsection
