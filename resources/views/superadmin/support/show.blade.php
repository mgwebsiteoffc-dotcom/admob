@extends('layouts.superadmin')

@section('title', $ticket->reference ?? 'Ticket')
@section('crumb', 'Support · ' . ($ticket->organization?->name ?? 'unknown client'))

@section('content')
<div class="card">
    <div class="card-head">
        <div>
            <h2>{{ $ticket->subject }}</h2>
            <div class="sub">{{ $ticket->user?->name }} ({{ $ticket->user?->email }}) · {{ $ticket->organization?->name }} · {{ ucfirst($ticket->category) }}</div>
        </div>
        <div class="btn-row" style="margin-left:auto">
            <x-status-badge :value="$ticket->priority" />
            <x-status-badge :value="$ticket->status" />
        </div>
    </div>
    <div class="card-body">
        <div class="chat">
            <div class="msg them">
                <div class="meta">{{ $ticket->user?->name }} · {{ $ticket->created_at->format('d M Y, h:i A') }}</div>
                {{ $ticket->body }}
            </div>
            @foreach($ticket->replies as $reply)
                @if($reply->is_internal)
                    <div class="msg me internal">
                        <div class="meta">🔒 Internal note · {{ $reply->user?->name ?? 'Staff' }} · {{ $reply->created_at->format('d M Y, h:i A') }}</div>
                        {{ $reply->body }}
                    </div>
                @else
                    <div class="msg {{ $reply->is_staff ? 'me' : 'them' }}">
                        <div class="meta">{{ $reply->is_staff ? 'Staff · '.($reply->user?->name ?? '') : ($reply->user?->name ?? 'Client') }} · {{ $reply->created_at->format('d M Y, h:i A') }}</div>
                        {{ $reply->body }}
                    </div>
                @endif
            @endforeach
        </div>

        <form method="POST" action="{{ route('superadmin.support.reply', $ticket) }}" class="mt-lg">
            @csrf
            <div class="form-row">
                <textarea class="input" name="body" required maxlength="5000" placeholder="Reply to client…"></textarea>
            </div>
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Set status</label>
                    <select class="input" name="status">
                        @foreach(['open','pending','resolved','closed'] as $s)
                            <option value="{{ $s }}" @selected($ticket->status === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;align-items:flex-end">
                    <label class="checkbox"><input type="checkbox" name="is_internal" value="1"> Internal note (hidden from client)</label>
                </div>
            </div>
            <button class="btn primary" type="submit">Send reply</button>
        </form>
    </div>
</div>
@endsection
