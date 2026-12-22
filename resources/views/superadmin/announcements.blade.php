@extends('layouts.superadmin')

@section('title', 'Announcements')
@section('crumb', 'Platform-wide banners shown to tenants')

@section('content')
<div class="card">
    <div class="card-head"><h2>New announcement</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ route('superadmin.announcements.store') }}">
            @csrf
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Title</label>
                    <input class="input" name="title" required maxlength="200">
                </div>
                <div>
                    <label class="fl">Level</label>
                    <select class="input" name="level">
                        <option value="info">Info</option>
                        <option value="success">Success</option>
                        <option value="warning">Warning</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label class="fl">Message</label>
                    <textarea class="input" name="body" required maxlength="3000"></textarea>
                </div>
            </div>
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Audience</label>
                    <select class="input" name="audience">
                        <option value="all">All tenants</option>
                        <option value="trialing">Trialing</option>
                        <option value="active">Active</option>
                        <option value="enterprise">Enterprise</option>
                    </select>
                </div>
                <div>
                    <label class="fl">Starts at (optional)</label>
                    <input class="input" type="datetime-local" name="starts_at">
                </div>
                <div>
                    <label class="fl">Ends at (optional)</label>
                    <input class="input" type="datetime-local" name="ends_at">
                </div>
            </div>
            <button class="btn primary" type="submit">Publish</button>
        </form>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>{{ number_format($announcements->total()) }} announcements</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Title</th><th>Level</th><th>Audience</th><th>Window</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($announcements as $announcement)
                <tr>
                    <td>
                        <div class="strong">{{ $announcement->title }}</div>
                        <div class="dim" style="font-size:11.5px">{{ Str::limit($announcement->body, 70) }}</div>
                    </td>
                    <td><x-status-badge :value="$announcement->level" /></td>
                    <td class="dim">{{ ucfirst($announcement->audience) }}</td>
                    <td class="dim">{{ $announcement->starts_at?->format('d M') ?? 'now' }} → {{ $announcement->ends_at?->format('d M Y') ?? 'open' }}</td>
                    <td><x-status-badge :value="$announcement->isLive() ? 'published' : ($announcement->is_active ? 'draft' : 'disabled')" /></td>
                    <td>
                        @if($announcement->is_active)
                            <form method="POST" action="{{ route('superadmin.announcements.destroy', $announcement) }}">
                                @csrf @method('DELETE')
                                <button class="btn sm danger" type="submit">Deactivate</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><div class="big">No announcements</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $announcements->links() }}
</div>
@endsection
