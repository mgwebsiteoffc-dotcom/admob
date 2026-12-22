@extends('layouts.app')

@section('title', 'Support')
@section('crumb', 'Tickets & platform help')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h2>Your tickets</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Reference</th><th>Subject</th><th>Priority</th><th>Status</th><th>Updated</th></tr></thead>
                <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td class="mono">{{ $ticket->reference }}</td>
                        <td><a class="strong" href="{{ route('app.support.show', $ticket) }}">{{ Str::limit($ticket->subject, 40) }}</a></td>
                        <td><x-status-badge :value="$ticket->priority" /></td>
                        <td><x-status-badge :value="$ticket->status" /></td>
                        <td class="dim">{{ $ticket->updated_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No tickets</div>We usually respond within a few hours.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $tickets->links() }}
    </div>

    <div class="card">
        <div class="card-head"><h2>Raise a ticket</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('app.support.store') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="fl">Subject</label>
                        <input class="input" name="subject" required maxlength="200">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Category</label>
                        <select class="input" name="category">
                            <option value="general">General</option>
                            <option value="billing">Billing</option>
                            <option value="technical">Product help</option>
                            <option value="onboarding">Onboarding</option>
                            <option value="reconciliation">Reconciliation</option>
                        </select>
                    </div>
                    <div>
                        <label class="fl">Priority</label>
                        <select class="input" name="priority">
                            <option value="low">Low</option>
                            <option value="normal" selected>Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="fl">Describe the issue</label>
                        <textarea class="input" name="body" required maxlength="5000"></textarea>
                    </div>
                </div>
                <button class="btn primary" type="submit">Submit ticket</button>
            </form>
        </div>
    </div>
</div>
@endsection
