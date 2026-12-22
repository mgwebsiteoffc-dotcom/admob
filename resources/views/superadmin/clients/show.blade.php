@extends('layouts.superadmin')

@section('title', $client->name)
@section('crumb', 'Clients · ' . $client->billing_email)

@section('topbar-actions')
    <div class="btn-row">
        <x-status-badge :value="$client->status" />
        @if($client->status === 'suspended')
            <form method="POST" action="{{ route('superadmin.clients.reactivate', $client) }}">@csrf
                <button class="btn primary" type="submit">Reactivate</button>
            </form>
        @else
            <form method="POST" action="{{ route('superadmin.clients.suspend', $client) }}" onsubmit="return confirm('Suspend {{ $client->name }}? Users will be locked out immediately.')">@csrf
                <button class="btn warn" type="submit">Suspend</button>
            </form>
        @endif
        <form method="POST" action="{{ route('superadmin.clients.impersonate', $client) }}" onsubmit="return confirm('Open this brand account as its owner? Your support access and actions will be recorded.')">@csrf
            <button class="btn primary" type="submit">👤 Open brand account</button>
        </form>
    </div>
@endsection

@section('content')
<div class="grid grid-4">
    <div class="stat"><div class="label">MRR</div><div class="value">₹{{ number_format($client->mrr) }}</div><div class="hint">{{ $plan['name'] }}</div></div>
    <div class="stat"><div class="label">Ad spend</div><div class="value">₹{{ number_format($usage['spend']) }}</div><div class="hint">{{ number_format($usage['campaigns']) }} campaigns</div></div>
    <div class="stat"><div class="label">Settlements</div><div class="value">{{ number_format($usage['settlements']) }}</div><div class="hint">{{ number_format($usage['claims']) }} claims</div></div>
    <div class="stat"><div class="label">Recovered</div><div class="value" style="color:var(--green)">₹{{ number_format($usage['recovered']) }}</div></div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Organization</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.clients.update', $client) }}">
                @csrf @method('PATCH')
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Name</label>
                        <input class="input" name="name" value="{{ $client->name }}" required>
                    </div>
                    <div>
                        <label class="fl">Legal name</label>
                        <input class="input" name="legal_name" value="{{ $client->legal_name }}">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Billing email</label>
                        <input class="input" type="email" name="billing_email" value="{{ $client->billing_email }}">
                    </div>
                    <div>
                        <label class="fl">GSTIN</label>
                        <input class="input" name="gstin" value="{{ $client->gstin }}" maxlength="20">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Seat limit</label>
                        <input class="input" type="number" name="seats_limit" value="{{ $client->seats_limit }}" min="1" max="500" required>
                    </div>
                    <div>
                        <label class="fl">Internal notes</label>
                        <input class="input" name="notes" value="{{ $client->settings['notes'] ?? '' }}" maxlength="2000">
                    </div>
                </div>
                <button class="btn primary" type="submit">Save</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Plan & subscription</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.clients.plan', $client) }}">
                @csrf @method('PATCH')
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Plan</label>
                        <select class="input" name="plan_code">
                            @foreach($plans as $code => $p)
                                <option value="{{ $code }}" @selected($client->plan_code === $code)>{{ $p['name'] }} — ₹{{ number_format($p['price']) }}/mo</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="fl">Status</label>
                        <select class="input" name="status">
                            @foreach(['trialing','active','past_due','suspended','cancelled'] as $s)
                                <option value="{{ $s }}" @selected($client->status === $s)>{{ ucwords(str_replace('_',' ', $s)) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Trial ends</label>
                        <input class="input" type="date" name="trial_ends_at" value="{{ $client->trial_ends_at?->format('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="fl">Seats</label>
                        <input class="input" type="number" name="seats_limit" value="{{ $client->seats_limit }}" min="1" max="500">
                    </div>
                </div>
                <button class="btn primary" type="submit">Update plan</button>
            </form>
        </div>
    </div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Product entitlements</h2><span class="sub">overrides on top of the plan</span></div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.clients.entitlements', $client) }}">
                @csrf @method('PATCH')
                @php($overrides = $client->feature_overrides ?? [])
                <div style="display:grid;gap:10px;margin-bottom:14px">
                    <div style="font-size:12px;font-weight:700;color:var(--muted)">PRODUCTS</div>
                    @foreach(['adpilot' => 'AdPilot', 'reconpilot' => 'ReconPilot', 'profitpilot' => 'ProfitPilot', 'service' => 'Managed service'] as $key => $label)
                        <label class="checkbox">
                            <input type="checkbox" name="products[]" value="{{ $key }}" @checked(in_array($key, $overrides['products'] ?? []))>
                            {{ $label }}
                            @if(in_array($key, $plan['products'] ?? [])) <span class="badge gray">in plan</span> @endif
                        </label>
                    @endforeach
                    <div style="font-size:12px;font-weight:700;color:var(--muted);margin-top:6px">FEATURES</div>
                    @foreach(['automation','alerts','reports','watchlist','benchmarks','api','audit_log','white_label','multi_brand'] as $feature)
                        <label class="checkbox">
                            <input type="checkbox" name="features[]" value="{{ $feature }}" @checked(in_array($feature, $overrides['features'] ?? []))>
                            {{ ucwords(str_replace('_', ' ', $feature)) }}
                            @if(in_array($feature, $plan['features'] ?? [])) <span class="badge gray">in plan</span> @endif
                        </label>
                    @endforeach
                </div>
                <button class="btn primary" type="submit">Save entitlements</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Workspaces & connections</h2></div>
        <div class="card-body" style="display:grid;gap:10px">
            @foreach($client->workspaces as $workspace)
                <div style="display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:10px;padding:10px 14px">
                    <span class="avatar" style="border-radius:8px">{{ $workspace->initials }}</span>
                    <div>
                        <div class="strong">{{ $workspace->name }}</div>
                        <div class="dim" style="font-size:11.5px">{{ $workspace->slug }}</div>
                    </div>
                    <span class="badge {{ $workspace->is_active ? 'green' : 'gray' }}" style="margin-left:auto">{{ $workspace->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            @endforeach
            @foreach($connections as $connection)
                <div style="display:flex;align-items:center;gap:10px;border:1px dashed var(--line);border-radius:10px;padding:10px 14px">
                    <div>
                        <div class="strong">{{ ucfirst($connection->platform) }}</div>
                        <div class="dim" style="font-size:11.5px">{{ ucfirst($connection->environment) }} · key ••••{{ $connection->api_key_last4 }} · {{ $connection->remote_account_name ?? 'unverified' }}</div>
                    </div>
                    <x-status-badge :value="$connection->status" style="margin-left:auto" />
                </div>
            @endforeach

            <form method="POST" action="{{ route('superadmin.clients.workspaces.store', $client) }}" class="btn-row" style="border-top:1px dashed var(--line);padding-top:12px">
                @csrf
                <input class="input" name="name" placeholder="New workspace" required style="flex:1">
                <select class="input" name="kind" style="width:auto"><option value="brand">Brand</option><option value="client">Client</option></select>
                <button class="btn sm" type="submit">+ Add</button>
            </form>
        </div>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Users</h2><span class="sub">{{ $members->count() }} / {{ $client->seats_limit }} seats</span></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead>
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
                    <td><span class="badge brand">{{ ucwords(str_replace('_', ' ', $member->role)) }}</span></td>
                    <td><x-status-badge :value="$member->is_active ? 'active' : 'disabled'" /></td>
                    <td class="dim">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td>
                        <form method="POST" action="{{ route('superadmin.clients.users.toggle', [$client, $member]) }}">
                            @csrf @method('PATCH')
                            <button class="btn sm" type="submit">{{ $member->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body" style="border-top:1px solid var(--line)">
        <form method="POST" action="{{ route('superadmin.clients.users.store', $client) }}">
            @csrf
            <div class="form-row cols-2">
                <input class="input" name="name" placeholder="Full name" required maxlength="120">
                <input class="input" type="email" name="email" placeholder="Email" required>
            </div>
            <div class="form-row cols-2">
                <select class="input" name="role">
                    @foreach(['owner' => 'Owner','admin' => 'Admin','ads_manager' => 'Ads manager','finance_approver' => 'Finance approver','recon_ops' => 'Recon ops','analyst' => 'Analyst','viewer' => 'Viewer'] as $v => $l)
                        <option value="{{ $v }}">{{ $l }}</option>
                    @endforeach
                </select>
                <input class="input" type="password" name="password" placeholder="Temporary password" required autocomplete="new-password">
            </div>
            <button class="btn" type="submit">+ Add user</button>
        </form>
    </div>
</div>

<div class="grid grid-2 mt-lg">
    <div class="card">
        <div class="card-head"><h2>Invoices</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Number</th><th class="num">Total</th><th>Status</th><th>Due</th><th></th></tr></thead>
                <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="mono">{{ $invoice->number }}</td>
                        <td class="num strong">₹{{ number_format($invoice->total) }}</td>
                        <td><x-status-badge :value="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                        <td class="dim">{{ $invoice->due_at?->format('d M Y') ?? '—' }}</td>
                        <td>
                            @if($invoice->status !== 'paid')
                                <form method="POST" action="{{ route('superadmin.clients.invoices.paid', [$client, $invoice]) }}">@csrf
                                    <button class="btn sm" type="submit">Mark paid</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No invoices</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body" style="border-top:1px solid var(--line)">
            <form method="POST" action="{{ route('superadmin.clients.invoices.store', $client) }}">
                @csrf
                <div class="form-row cols-3">
                    <input class="input" type="number" step="0.01" min="1" name="amount" placeholder="Amount ₹" required>
                    <input class="input" name="description" placeholder="Description" required maxlength="200">
                    <input class="input" type="date" name="due_at" required>
                </div>
                <button class="btn" type="submit">Issue invoice (+18% GST)</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Support tickets</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Ref</th><th>Subject</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td class="mono">{{ $ticket->reference }}</td>
                        <td><a href="{{ route('superadmin.support.show', $ticket) }}" class="strong">{{ Str::limit($ticket->subject, 34) }}</a></td>
                        <td><x-status-badge :value="$ticket->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty"><div class="big">No tickets</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Recent audit events</h2><span class="sub">{{ number_format($usage['audit_events']) }} total</span></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Action</th><th>Actor</th><th>Outcome</th><th>When</th></tr></thead>
            <tbody>
            @forelse($recentAudit as $log)
                <tr>
                    <td class="mono">{{ $log->action }}</td>
                    <td class="dim">{{ $log->actor_name ?? 'system' }}</td>
                    <td><x-status-badge :value="$log->outcome" /></td>
                    <td class="dim">{{ $log->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty"><div class="big">No events</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-lg" style="border-color:#F3C1C1">
    <div class="card-head"><h2 style="color:var(--red)">Danger zone</h2></div>
    <div class="card-body" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
        <div style="color:var(--muted);font-size:13px">Soft-deletes the client. Data is retained and recoverable, but users lose access immediately.</div>
        <form method="POST" action="{{ route('superadmin.clients.destroy', $client) }}" style="margin-left:auto" onsubmit="return confirm('Soft-delete {{ $client->name }}? This can be reversed by engineering.')">
            @csrf @method('DELETE')
            <button class="btn danger" type="submit">Delete client</button>
        </form>
    </div>
</div>
@endsection
