@extends('layouts.superadmin')

@section('title', 'Razorpay billing')
@section('crumb', 'Platform billing gateway')

@section('content')
<div class="card" style="max-width:780px">
    <div class="card-head"><h2>Razorpay checkout</h2><span class="badge {{ $settings?->is_enabled ? 'success' : 'muted' }}">{{ $settings?->is_enabled ? 'Enabled' : 'Disabled' }}</span></div>
    <div class="card-body">
        <form method="POST" action="{{ route('superadmin.billing.razorpay.update') }}">
            @csrf @method('PUT')
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1">
                    <label for="key_id">Razorpay Key ID</label>
                    <input class="input" id="key_id" name="key_id" value="{{ old('key_id', $settings?->key_id) }}" autocomplete="off" required placeholder="rzp_test_…">
                    @error('key_id')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group" style="grid-column:1/-1">
                    <label for="key_secret">Razorpay Key Secret</label>
                    <input class="input" id="key_secret" name="key_secret" type="password" value="" autocomplete="new-password" placeholder="{{ $settings ? 'Saved securely — leave blank to keep current secret' : 'Enter key secret' }}" {{ $settings ? '' : 'required' }}>
                    @error('key_secret')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group" style="grid-column:1/-1">
                    <label for="webhook_secret">Webhook signing secret</label>
                    <input class="input" id="webhook_secret" name="webhook_secret" type="password" value="" autocomplete="new-password" placeholder="{{ $settings?->webhook_secret ? 'Saved securely — leave blank to keep current secret' : 'Optional until you configure the webhook' }}">
                    @error('webhook_secret')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <label class="check-row"><input type="checkbox" name="is_live" value="1" @checked(old('is_live', $settings?->is_live))> Live mode</label>
                <label class="check-row"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings?->is_enabled))> Enable checkout</label>
            </div>
            <div style="margin-top:18px"><button class="btn primary" type="submit">Save gateway settings</button></div>
        </form>
    </div>
</div>
<div class="card" style="max-width:780px;margin-top:16px"><div class="card-body">
    <div class="label">Webhook endpoint</div>
    <code>{{ url('/api/webhooks/razorpay') }}</code>
    <div class="dim" style="margin-top:8px">Subscribe to <code>payment.captured</code>. Credentials are encrypted in the database; secrets are never rendered back into the form.</div>
</div></div>
@endsection
