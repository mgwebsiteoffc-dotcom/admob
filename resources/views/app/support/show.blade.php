@extends('layouts.app')

@section('title', $ticket->reference)
@section('crumb', 'Support ticket')

@section('content')
<div class="card">
    <div class="card-head">
        <div>
            <h2>{{ $ticket->subject }}</h2>
            <div class="sub">Opened {{ $ticket->created_at->diffForHumans() }} · {{ ucfirst($ticket->category) }}</div>
        </div>
        <div class="btn-row" style="margin-left:auto">
            <x-status-badge :value="$ticket->priority" />
            <x-status-badge :value="$ticket->status" />
        </div>
    </div>
    <div class="card-body">
        <div class="chat">
            <div class="msg them">
                <div class="meta">{{ $ticket->user?->name ?? 'You' }} · {{ $ticket->created_at->format('d M Y, h:i A') }}</div>
                {{ $ticket->body }}
            </div>
            @foreach($ticket->replies->where('is_internal', false) as $reply)
                <div class="msg {{ $reply->is_staff ? 'them' : 'me' }}">
                    <div class="meta">{{ $reply->is_staff ? 'QcomOS support' : ($reply->user?->name ?? 'You') }} · {{ $reply->created_at->format('d M Y, h:i A') }}</div>
                    {{ $reply->body }}
                </div>
            @endforeach
        </div>

        @if($ticket->isOpen())
            <form method="POST" action="{{ route('app.support.reply', $ticket) }}" class="mt-lg">
                @csrf
                <div class="form-row">
                    <textarea class="input" name="body" required maxlength="5000" placeholder="Write a reply…"></textarea>
                </div>
                <button class="btn primary" type="submit">Reply</button>
            </form>
        @else
            <div class="flash ok mt-lg">This ticket is {{ $ticket->status }}. Raise a new ticket if you need more help.</div>
        @endif
    </div>
</div>
@endsection
