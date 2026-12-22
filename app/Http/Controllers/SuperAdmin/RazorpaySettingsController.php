<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RazorpayGatewaySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RazorpaySettingsController extends Controller
{
    public function edit(): View
    {
        $settings = RazorpayGatewaySetting::query()->first();
        return view('superadmin.razorpay', ['settings' => $settings]);
    }

    public function update(Request $request): RedirectResponse
    {
        $secret = trim((string) $request->input('key_secret', ''));
        $webhookSecret = trim((string) $request->input('webhook_secret', ''));
        $request->request->remove('key_secret');
        $request->request->remove('webhook_secret');
        $data = $request->validate([
            'key_id' => ['required', 'string', 'max:100', 'regex:/^rzp_(test|live)_[A-Za-z0-9]+$/'],
            'is_live' => ['nullable', 'boolean'],
            'is_enabled' => ['nullable', 'boolean'],
            'subscription_plan_ids' => ['nullable', 'array'],
            'subscription_plan_ids.*' => ['nullable', 'string', 'max:100', 'regex:/^plan_[A-Za-z0-9]+$/'],

        ]);
        $settings = RazorpayGatewaySetting::query()->first();
        if ($secret !== '' && strlen($secret) < 8) {
            return back()->withErrors(['key_secret' => 'Enter a valid Razorpay key secret.']);
        }
        if ($webhookSecret !== '' && strlen($webhookSecret) < 8) {
            return back()->withErrors(['webhook_secret' => 'Enter a valid webhook signing secret.']);
        }
        if (! $settings && $secret === '') {
            return back()->withErrors(['key_secret' => 'Enter the secret for this Razorpay key.']);
        }
        if ($settings && $settings->key_id !== $data['key_id'] && $secret === '') {
            return back()->withErrors(['key_secret' => 'Enter the secret when changing the Razorpay Key ID.']);
        }
        $isLive = $request->boolean('is_live');
        if (($isLive && ! str_starts_with($data['key_id'], 'rzp_live_')) || (! $isLive && ! str_starts_with($data['key_id'], 'rzp_test_'))) {
            return back()->withErrors(['key_id' => 'The key prefix must match the selected test or live mode.']);
        }
        $settings ??= new RazorpayGatewaySetting();
        $settings->key_id = $data['key_id'];
        if ($secret !== '') $settings->key_secret = $secret;
        if ($webhookSecret !== '') $settings->webhook_secret = $webhookSecret;
        $settings->is_live = $isLive;
        $settings->is_enabled = $request->boolean('is_enabled');
        $paidPlanCodes = collect(config('qcomos.plans'))->filter(fn (array $plan) => (int) ($plan['price'] ?? 0) > 0)->keys();
        $settings->subscription_plan_ids = collect($data['subscription_plan_ids'] ?? [])
            ->only($paidPlanCodes)
            ->map(fn ($planId) => trim((string) $planId))
            ->filter(fn ($planId) => $planId !== '')
            ->all();
        $settings->save();
        AuditLog::record('billing.razorpay_settings_updated', ['outcome' => 'success', 'request_payload' => ['is_live' => $isLive, 'is_enabled' => $settings->is_enabled]]);
        return back()->with('status', 'Razorpay settings saved. Secret fields are encrypted at rest and are never shown again.');
    }
}
