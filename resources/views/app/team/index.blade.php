@extends('layouts.app')

@section('title', 'Team')
@section('crumb', 'Workspace members & roles')

@section('content')
<div class="card">
    <div class="card-head"><h2>{{ $members->count() }} members</h2><span class="sub">Seat limit: {{ $currentOrganization->seatsUsed() }} / {{ $currentOrganization->seats_limit }}</span></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Member</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead>
            <tbody>
            @foreach($members as $member)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <span class="avatar" style="background:{{ $member->avatar_color ?? '#5B54E8' }}">{{ $member->initials() }}</span>
                            <div>
                                <div class="strong">{{ $member->name }}</div>
                                <div class="dim" style="font-size:11.5px">{{ $member->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge brand">{{ $roles[$member->role] ?? ucfirst($member->role) }}</span></td>
                    <td><x-status-badge :value="$member->is_active ? 'active' : 'disabled'" /></td>
                    <td class="dim">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td>
                        @can('manage-team')
                            @if($member->id !== auth()->id() && $member->role !== 'owner')
                                <form method="POST" action="{{ route('app.team.destroy', $member) }}" onsubmit="return confirm('Remove {{ $member->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn sm danger" type="submit">Remove</button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

@can('manage-team')
<div class="card mt-lg">
    <div class="card-head"><h2>Add member</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ route('app.team.store') }}">
            @csrf
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Name</label>
                    <input class="input" name="name" required maxlength="120">
                </div>
                <div>
                    <label class="fl">Email</label>
                    <input class="input" type="email" name="email" required maxlength="160">
                </div>
            </div>
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Role</label>
                    <select class="input" name="role">
                        @foreach($roles as $value => $label)
                            @if($value !== 'owner')
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="fl">Temporary password</label>
                    <input class="input" type="password" name="password" required autocomplete="new-password">
                    <div class="form-hint">Min 10 chars, mixed case + number. Ask them to change it on first login.</div>
                </div>
            </div>
            <button class="btn primary" type="submit">Add member</button>
        </form>
    </div>
</div>
@endcan
@endsection
