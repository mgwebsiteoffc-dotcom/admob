@extends('layouts.app')

@section('title', 'Settings')
@section('crumb', 'Organization, workspaces & account connections')

@section('content')
<div class="tabs">
    <a href="{{ route('app.settings.index') }}" class="active">General</a>
    <a href="{{ route('app.billing') }}">Billing</a>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h2>Organization</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('app.settings.organization') }}">
                @csrf @method('PATCH')
                <div class="form-row">
                    <div>
                        <label class="fl">Organization name</label>
                        <input class="input" name="name" value="{{ old('name', $organization->name) }}" required maxlength="160">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Billing email</label>
                        <input class="input" type="email" name="billing_email" value="{{ old('billing_email', $organization->billing_email) }}">
                    </div>
                    <div>
                        <label class="fl">GSTIN</label>
                        <input class="input" name="gstin" value="{{ old('gstin', $organization->gstin) }}" maxlength="15">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="fl">Timezone</label>
                        <select class="input" name="timezone">
                            @foreach(['Asia/Kolkata' => 'India (IST)', 'Asia/Dubai' => 'Dubai (GST)', 'Asia/Singapore' => 'Singapore (SGT)'] as $tz => $label)
                                <option value="{{ $tz }}" @selected(old('timezone', $organization->timezone ?? 'Asia/Kolkata') === $tz)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button class="btn primary" type="submit">Save changes</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Workspaces</h2><span class="sub">{{ $organization->workspaces->count() }} / {{ $organization->workspaces_limit }}</span></div>
        <div class="card-body" style="display:grid;gap:12px">
            @foreach($organization->workspaces as $workspace)
                <div style="display:flex;align-items:center;gap:12px;border:1px solid var(--line);border-radius:10px;padding:12px 14px">
                    <span class="avatar" style="border-radius:9px">{{ $workspace->initials }}</span>
                    <div>
                        <div class="strong">{{ $workspace->name }}</div>
                        <div class="dim" style="font-size:11.5px">{{ ucfirst($workspace->settings['kind'] ?? 'brand') }} · {{ $workspace->sku_count }} products</div>
                    </div>
                    <span class="badge {{ $workspace->is_active ? 'green' : 'gray' }}" style="margin-left:auto">{{ $workspace->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            @endforeach

            @can('manage-tenant')
                @if($organization->workspaces->count() < $organization->workspaces_limit)
                    <form method="POST" action="{{ route('app.settings.workspaces.store') }}" style="border-top:1px dashed var(--line);padding-top:14px;display:grid;gap:10px">
                        @csrf
                        <div class="form-row cols-3" style="margin-bottom:0">
                            <input class="input" name="name" placeholder="New workspace name" required maxlength="160">
                            <select class="input" name="kind">
                                <option value="brand">Brand</option>
                                <option value="client">Client (agency)</option>
                            </select>
                            <button class="btn" type="submit">+ Add workspace</button>
                        </div>
                    </form>
                @else
                    <div class="form-hint">Workspace limit reached on the {{ $plan['name'] }} plan. <a href="{{ route('app.billing') }}">Upgrade</a>.</div>
                @endif
            @endcan
        </div>
    </div>
</div>

<div class="card mt-lg" id="connections">
    <div class="card-head"><h2>Connected accounts</h2><span class="sub">Your Blinkit access key is stored securely and never shown again.</span></div>
    <div class="card-body" style="display:grid;gap:12px">
        @forelse($connections as $connection)
            <div style="display:flex;align-items:center;gap:14px;border:1px solid var(--line);border-radius:10px;padding:14px 16px">
                <div>
                    <div class="strong">{{ $platforms[$connection->platform]['name'] ?? ucfirst($connection->platform) }}</div>
                    <div class="dim" style="font-size:12px">
                        {{ $connection->workspace?->name }} · {{ $connection->environment === 'sandbox' ? 'Test account' : 'Live account' }}

                        @if($connection->last_synced_at) · last checked {{ $connection->last_synced_at->diffForHumans() }} @endif
                    </div>
                    @if($connection->last_error)
                        <div style="color:var(--red);font-size:12px">Your connection needs attention. Please reconnect Blinkit or contact support.</div>
                    @endif
                </div>
                <div class="btn-row" style="margin-left:auto">
                    <x-status-badge :value="$connection->status" />
                    @can('manage-tenant')
                        <form method="POST" action="{{ route('app.settings.connections.destroy', $connection) }}" onsubmit="return confirm('Disconnect {{ $connection->platform }}? Campaign updates will stop.')">
                            @csrf @method('DELETE')
                            <button class="btn sm danger" type="submit">Disconnect</button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <div class="empty" style="padding:20px"><div class="big">No platforms connected</div></div>
        @endforelse

        @can('manage-tenant')
            <form method="POST" action="{{ route('app.settings.connections.blinkit') }}" style="border-top:1px dashed var(--line);padding-top:16px">
                @csrf
                <div style="font-weight:700;margin-bottom:10px">Connect Blinkit</div>
                <div class="form-row cols-3">
                    <div>
                        <label class="fl">Workspace</label>
                        <select class="input" name="workspace_id" required>
                            @foreach($organization->workspaces as $workspace)
                                <option value="{{ $workspace->id }}">{{ $workspace->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="fl">Account type</label>
                        <select class="input" name="environment">
                            <option value="sandbox">Test account</option>
                            <option value="production">Live account</option>
                        </select>
                    </div>
                    <div>
                        <label class="fl">Blinkit access key</label>
                        <input class="input" name="api_key" required minlength="8" placeholder="Find this in your Blinkit Brands account">
                    </div>
                </div>
                <div class="form-row" style="max-width:720px">
                    <div>
                        <label class="fl">Live Blinkit address (provided to your brand)</label>
                        <input class="input" type="url" name="base_url" value="{{ old('base_url') }}" placeholder="https://your-brand.blinkit.com/adservice/api/v1">
                        <div class="form-hint">Required for a live account. Each brand uses the live address Blinkit provided to it; test accounts use the test address automatically.</div>
                    </div>
                </div>
                <button class="btn primary" type="submit">Connect Blinkit</button>
            </form>
        @endcan
    </div>
</div>
@endsection
