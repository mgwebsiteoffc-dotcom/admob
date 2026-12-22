@extends('layouts.superadmin')

@section('title', 'AI customer assistant')
@section('crumb', 'Customer WhatsApp understanding')

@section('content')
<div class="card" style="max-width:780px">
    <div class="card-head"><h2>Customer WhatsApp AI</h2><span class="badge {{ $settings?->is_enabled ? 'success' : 'gray' }}">{{ $settings?->is_enabled ? 'Enabled' : 'Disabled' }}</span></div>
    <div class="card-body">
        <form method="POST" action="{{ route('superadmin.ai-settings.update') }}">
            @csrf @method('PUT')
            <div style="margin-bottom:16px">
                <label class="fl" for="ai-model">Model</label>
                <input class="input" id="ai-model" name="model" value="{{ old('model', $settings?->model ?? 'gpt-4o-mini') }}" maxlength="100" required>
                @error('model')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <div style="margin-bottom:16px">
                <label class="fl" for="ai-api-key">OpenAI API key</label>
                <input class="input" id="ai-api-key" name="api_key" type="password" value="" autocomplete="new-password" placeholder="{{ $settings ? 'Saved securely — leave blank to keep current key' : 'Enter API key' }}" {{ $settings ? '' : 'required' }}>
                @error('api_key')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <label style="display:flex;align-items:center;gap:8px;margin:8px 0 18px"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings?->is_enabled))> Enable AI understanding for customer WhatsApp</label>
            <button class="btn primary" type="submit">Save AI settings</button>
        </form>
    </div>
</div>
<div class="card" style="max-width:780px;margin-top:16px"><div class="card-body">
    <div class="label">Data handling</div>
    <div class="dim" style="margin-top:8px">Customer messages are sent to OpenAI for intent and product-name interpretation when enabled. QcomOS uses its own saved inventory for availability facts; the model does not receive inventory or sales records and cannot invent stock figures. Customer phone numbers and email addresses are redacted before interpretation.</div>
</div></div>
@endsection
