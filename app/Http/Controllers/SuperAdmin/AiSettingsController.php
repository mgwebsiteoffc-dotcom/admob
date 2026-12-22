<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\QcomosAiSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    public function edit(): View
    {
        return view('superadmin.ai-settings', ['settings' => QcomosAiSetting::query()->first()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $apiKey = trim((string) $request->input('api_key', ''));
        $request->request->remove('api_key');
        $data = $request->validate([
            'model' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);
        $settings = QcomosAiSetting::query()->first();
        if ($apiKey !== '' && strlen($apiKey) < 20) {
            return back()->withErrors(['api_key' => 'Enter a valid AI provider API key.']);
        }
        if (! $settings && $apiKey === '') {
            return back()->withErrors(['api_key' => 'Enter the API key to configure AI.']);
        }
        if ($settings && $apiKey === '' && $request->boolean('is_enabled') && ! $settings->api_key) {
            return back()->withErrors(['api_key' => 'A saved API key is required to enable AI.']);
        }

        $settings ??= new QcomosAiSetting();
        if ($apiKey !== '') $settings->api_key = $apiKey;
        $settings->model = $data['model'];
        $settings->is_enabled = $request->boolean('is_enabled');
        $settings->save();

        AuditLog::record('ai.customer_assistant_settings_updated', [
            'outcome' => 'success',
            'request_payload' => ['model' => $settings->model, 'is_enabled' => $settings->is_enabled],
        ]);
        return back()->with('status', $settings->is_enabled
            ? 'Customer WhatsApp AI enabled. The API key is encrypted and is not shown again.'
            : 'Customer WhatsApp AI settings saved and assistant disabled.');
    }
}
