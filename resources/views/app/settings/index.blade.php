@extends('layouts.app')

@section('title', 'Settings')
@section('crumb', 'Organization, workspaces & account connections')

@section('content')
<div class="tabs">
    <a href="{{ route('app.settings.index') }}" class="active">General</a>
    <a href="{{ route('app.billing') }}">Billing</a>
</div>

@if(session('blinkit_diagnostic'))
    @php($diagnostic = session('blinkit_diagnostic'))
    <div class="flash {{ ($diagnostic['level'] ?? 'error') === 'success' ? 'ok' : 'err' }}" role="status">
        <div>
            <strong>Blinkit connection test · {{ $diagnostic['http_status'] ? 'HTTP '.$diagnostic['http_status'] : 'No HTTP response' }}</strong>
            <div style="margin-top:4px">{{ $diagnostic['message'] }}</div>
            <div style="margin-top:4px;font-size:12px">GET {{ $diagnostic['endpoint'] }} · {{ $diagnostic['checked_at'] }}</div>
        </div>
    </div>
@endif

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

<div class="card mt-lg" id="meta-whatsapp" data-tour="whatsapp-setup">
    <div class="card-head">
        <h2>Meta WhatsApp Cloud API</h2>
        @if($metaWhatsAppConnection)
            <span class="badge green">Connected</span>
        @else
            <span class="badge gray">Not connected</span>
        @endif
    </div>
    <div class="card-body" style="display:grid;gap:14px">
        <p class="dim" style="margin:0">Connect your official Meta WhatsApp Business Account (WABA). Selected active team members can ask about saved sales and inventory, and receive a daily summary at 8:00 AM in the organization timezone.</p>
        <div class="form-hint">Configure the Meta app webhook callback as <code>{{ url('/api/webhooks/meta/whatsapp') }}</code>, subscribe it to <code>messages</code>, and set <code>META_GRAPH_API_VERSION</code>, <code>META_WHATSAPP_APP_SECRET</code>, and <code>META_WHATSAPP_VERIFY_TOKEN</code> in the server environment.</div>
        @if($metaWhatsAppConnection)
            <div class="form-hint">Access token is encrypted and hidden. Leave it blank to keep it. Sender: {{ $metaWhatsAppConnection->display_phone_number ?: $metaWhatsAppConnection->phone_number_id }} · WABA ID: {{ $metaWhatsAppConnection->waba_id }}.</div>
        @endif
        @can('manage-tenant')
            <form method="POST" action="{{ route('app.settings.connections.meta-whatsapp') }}" style="border-top:1px dashed var(--line);padding-top:16px">
                @csrf
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Meta system-user access token</label>
                        <input class="input" type="password" name="access_token" minlength="20" maxlength="5000" autocomplete="new-password" placeholder="{{ $metaWhatsAppConnection ? 'Leave blank to keep saved token' : 'Paste the Meta system-user token' }}" {{ $metaWhatsAppConnection ? '' : 'required' }}>
                        <div class="form-hint">Stored encrypted and never shown again. Use a Meta system-user token with WhatsApp Business permissions.</div>
                    </div>
                    <div>
                        <label class="fl">WhatsApp Business Account ID (WABA ID)</label>
                        <input class="input" name="waba_id" required maxlength="64" pattern="[0-9]+" value="{{ old('waba_id', $metaWhatsAppConnection?->waba_id) }}">
                        <div class="form-hint">Meta verifies that the selected phone number belongs to this WABA.</div>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl">Phone Number ID</label>
                        <input class="input" name="phone_number_id" required maxlength="64" pattern="[0-9]+" value="{{ old('phone_number_id', $metaWhatsAppConnection?->phone_number_id) }}">
                    </div>
                    <div>
                        <label class="fl">Approved utility template name</label>
                        <input class="input" name="template_name" required maxlength="120" pattern="[A-Za-z0-9_]+" value="{{ old('template_name', $metaWhatsAppConnection?->template_name) }}" placeholder="For example, qcomos_daily_summary">
                    </div>
                </div>
                <div class="form-row" style="max-width:360px">
                    <div>
                        <label class="fl">Template language code</label>
                        <input class="input" name="template_language" required maxlength="24" value="{{ old('template_language', $metaWhatsAppConnection?->template_language ?? 'en_US') }}" placeholder="en_US">
                        <div class="form-hint">Use the exact language code shown for the approved Meta template.</div>
                    </div>
                </div>
                <div class="form-hint" style="margin-bottom:12px">The approved utility template must have exactly four body placeholders, ordered as: date, sales total/record count, units sold/cities, and latest inventory date/quantity. Meta validates the WABA, phone number, token permissions, and template before saving.</div>
                <div style="font-weight:700;margin:6px 0 8px">Daily summary and inbound Q&amp;A recipients</div>
                <div class="form-hint" style="margin-bottom:8px">Select only team members who have agreed to receive WhatsApp updates from your business.</div>
                <div style="display:grid;gap:8px;max-width:700px">
                    @php
                        $selectedRecipientIds = collect(old('recipient_user_ids', $metaWhatsAppConnection?->recipient_user_ids ?? []))->map(fn ($id) => (int) $id)->all();
                    @endphp
                    @forelse($teamMembers as $member)
                        <label style="display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:9px;padding:10px 12px">
                            <input type="checkbox" name="recipient_user_ids[]" value="{{ $member->id }}" @checked(in_array($member->id, $selectedRecipientIds, true))>
                            <span><span class="strong">{{ $member->name }}</span><span class="dim" style="display:block;font-size:12px">{{ $member->phone ? 'Phone: '.$member->phone : 'Add a phone number with country code in Team settings' }}</span></span>
                        </label>
                    @empty
                        <div class="form-hint">Add active team members first. Each recipient needs a phone number with country code.</div>
                    @endforelse
                </div>
                <div class="btn-row" style="margin-top:14px">
                    <button class="btn primary" type="submit">{{ $metaWhatsAppConnection ? 'Save Meta WhatsApp settings' : 'Connect Meta WhatsApp' }}</button>
                </div>
            </form>
            @if($metaWhatsAppConnection)
                <form method="POST" action="{{ route('app.settings.connections.meta-whatsapp.destroy') }}" onsubmit="return confirm('Disconnect Meta WhatsApp and remove its saved access token?')">
                    @csrf @method('DELETE')
                    <button class="btn sm danger" type="submit">Disconnect Meta WhatsApp</button>
                </form>
            @endif
        @else
            <div class="form-hint">Only organization admins can configure this connection. Team members can update their phone numbers in Team settings.</div>
        @endcan
    </div>
</div>

<div class="card mt-lg" id="connections">
    <div class="card-head"><h2>Connected accounts</h2><span class="sub">API credentials are encrypted; CSV report feeds store no marketplace secrets.</span></div>
    <div class="card-body" style="display:grid;gap:12px">
        @forelse($connections as $connection)
            <div style="display:flex;align-items:center;gap:14px;border:1px solid var(--line);border-radius:10px;padding:14px 16px">
                <div>
                    <div class="strong">{{ $platforms[$connection->platform]['name'] ?? ucfirst($connection->platform) }}</div>
                    <div class="dim" style="font-size:12px">
                        {{ $connection->workspace?->name }} · {{ $connection->driver === 'report_ingest' ? 'CSV report feed' : ($connection->environment === 'sandbox' ? 'Test account' : 'Live account') }}

                        @if($connection->last_synced_at) · {{ $connection->driver === 'report_ingest' ? 'last report imported' : 'last checked' }} {{ $connection->last_synced_at->diffForHumans() }} @endif
                    </div>
                    @if($connection->last_error)
                        <div style="color:var(--red);font-size:12px">{{ $connection->driver === 'report_ingest' ? 'This CSV report feed needs attention. Re-enable it to import another report.' : 'Your API connection needs attention. Review the connection settings or contact support.' }}</div>
                    @endif
                </div>
                <div class="btn-row" style="margin-left:auto">
                    <x-status-badge :value="$connection->status" />
                    @can('manage-tenant')
                        @if($connection->platform === 'blinkit')
                            <form method="POST" action="{{ route('app.settings.connections.test', $connection) }}">
                                @csrf
                                <button class="btn sm" type="submit">Test connection</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('app.settings.connections.destroy', $connection) }}" onsubmit="return confirm('Disconnect {{ $connection->platform }}? {{ $connection->driver === 'report_ingest' ? 'New CSV imports will stop.' : 'Connected platform features will stop.' }}')">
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
                        <select class="input" name="environment" required>
                            <option value="" disabled selected>Select to match your Blinkit key</option>
                            <option value="sandbox">Sandbox / test key</option>
                            <option value="production">Production / live key</option>
                        </select>
                    </div>
                    <div>
                        <label class="fl">Blinkit access key</label>
                        <input class="input" name="api_key" required minlength="8" placeholder="Find this in your Blinkit Brands account">
                        <div class="form-hint">Use a sandbox key with Test account, or the live key issued for this brand with Live account. Surrounding spaces are removed.</div>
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

            <form method="POST" action="{{ route('app.settings.connections.report') }}" style="border-top:1px dashed var(--line);padding-top:16px;margin-top:16px">
                @csrf
                <div style="font-weight:700;margin-bottom:6px">Enable marketplace CSV report feeds</div>
                <div class="form-hint" style="margin-bottom:10px">Enable a CSV feed for a workspace and upload daily exports in SalesPilot → Marketplace reports. This is a fallback for API outages and the standard route for channels without a supported API. No marketplace password or API key is requested.</div>
                <div class="form-row cols-3">
                    <div>
                        <label class="fl">Marketplace</label>
                        <select class="input" name="platform" required>
                            <option value="" disabled selected>Select a marketplace</option>
                            @foreach($platforms as $platformCode => $platform)
                                @if($platformCode === 'blinkit' || in_array($platform['driver'] ?? '', ['report_ingest', 'shopify_api'], true))
                                    <option value="{{ $platformCode }}">{{ $platform['name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="fl">Workspace</label>
                        <select class="input" name="workspace_id" required>
                            @foreach($organization->workspaces as $workspace)
                                <option value="{{ $workspace->id }}">{{ $workspace->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="align-self:end"><button class="btn" type="submit">Enable CSV feed</button></div>
                </div>
            </form>
        @endcan
    </div>
</div>
@endsection
