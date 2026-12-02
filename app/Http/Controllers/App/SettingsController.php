<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformConnection;
use App\Models\Workspace;
use App\Services\Blinkit\BlinkitClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('app.settings.index', [
            'organization' => app('currentOrganization')->load('workspaces'),
            'connections' => PlatformConnection::get(),
            'platforms' => config('qcomos.platforms'),
            'plan' => app('currentOrganization')->plan(),
        ]);
    }

    public function updateOrganization(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'billing_email' => ['nullable', 'email', 'max:160'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'timezone' => ['required', 'string', 'max:60'],
        ]);

        app('currentOrganization')->update($data);
        AuditLog::record('settings.organization_updated', ['outcome' => 'success', 'request_payload' => $data]);

        return back()->with('status', 'Organization settings saved.');
    }

    public function storeWorkspace(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'kind' => ['required', 'in:brand,client'],
            'external_code' => ['nullable', 'string', 'max:60'],
        ]);

        $workspace = Workspace::create([
            'organization_id' => app('currentOrganization')->id,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'initials' => strtoupper(substr($data['name'], 0, 2)),
            'is_active' => true,
            'settings' => ['kind' => $data['kind'], 'external_code' => $data['external_code'] ?? null],
        ]);

        AuditLog::record('workspace.created', ['outcome' => 'success', 'auditable_type' => Workspace::class, 'auditable_id' => $workspace->id]);
        return back()->with('status', 'Workspace "'.$workspace->name.'" created.');
    }

    public function connectBlinkit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'api_key' => ['required', 'string', 'min:8'],
            'environment' => ['required', 'in:sandbox,production'],
            'workspace_id' => ['required', 'integer', 'exists:workspaces,id'],
            'base_url' => ['nullable', 'required_if:environment,production', 'url', 'max:255'],
        ], [
            'base_url.required_if' => 'Enter the live Blinkit address supplied to your brand.',
            'base_url.url' => 'Enter a valid Blinkit live address.',
        ]);

        $baseUrl = $data['environment'] === 'production'
            ? rtrim($data['base_url'], '/')
            : config('qcomos.blinkit.sandbox_base');

        if ($data['environment'] === 'production' && ! $this->isBlinkitProductionUrl($baseUrl)) {
            return back()->withErrors([
                'base_url' => 'Enter the secure Blinkit live address provided specifically to your brand.',
            ]);
        }

        if (! $baseUrl) {
            return back()->withErrors([
                'api_key' => 'Blinkit test access is not configured yet. Please contact support.',
            ]);
        }

        $connection = PlatformConnection::updateOrCreate(
            ['workspace_id' => $data['workspace_id'], 'platform' => 'blinkit', 'environment' => $data['environment']],
            [
                'organization_id' => app('currentOrganization')->id,
                'driver' => config('qcomos.platforms.blinkit.driver', 'blinkit_api'),
                'environment' => $data['environment'],
                'base_url' => rtrim($baseUrl, '/'),
                'status' => 'pending',
                'created_by' => auth()->id(),
            ]
        );
        $connection->setApiKey($data['api_key']);
        $connection->save();

        try {
            $client = BlinkitClient::for($connection);
            $validation = $client->validateKey();

            if (! $validation['valid']) {
                $connection->markError('Blinkit access key could not be validated.');
                return back()->withErrors(['api_key' => 'Blinkit could not verify this access key. Check it in your Blinkit Brands account and try again.']);
            }

            $connection->forceFill([
                'status' => 'connected',
                'remote_account_name' => $validation['remote_name'],
                'last_synced_at' => now(),
                'last_error' => null,
            ])->save();

            AuditLog::record('platform.connected', [
                'outcome' => 'success',
                'auditable_type' => PlatformConnection::class,
                'auditable_id' => $connection->id,
                'request_payload' => ['platform' => 'blinkit', 'environment' => $data['environment']],
            ]);

            return back()->with('status', 'Blinkit connected ('.$validation['campaign_count'].' campaigns found).');
        } catch (\Throwable $e) {
            report($e);
            $connection->markError('Blinkit account connection needs attention.');
            return back()->withErrors(['api_key' => 'We could not connect to Blinkit right now. Please try again in a few minutes or contact support.']);
        }
    }

    public function disconnect(PlatformConnection $connection): RedirectResponse
    {
        $connection->update(['status' => 'disabled', 'api_key_encrypted' => null]);
        AuditLog::record('platform.disconnected', [
            'outcome' => 'success',
            'auditable_type' => PlatformConnection::class,
            'auditable_id' => $connection->id,
        ]);
        return back()->with('status', ucfirst($connection->platform).' disconnected.');
    }

    public function billing(): View
    {
        $org = app('currentOrganization');
        return view('app.settings.billing', [
            'organization' => $org,
            'plan' => $org->plan(),
            'plans' => config('qcomos.plans'),
            'invoices' => $org->invoices()->latest()->get(),
            'subscription' => $org->activeSubscription(),
        ]);
    }

    private function isBlinkitProductionUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        $isBlinkitHost = $host === 'blinkit.com' || str_ends_with($host, '.blinkit.com');
        $path = rtrim($parts['path'] ?? '', '/');

        return $isBlinkitHost
            && preg_match('~/adservice/api/v1$~', $path) === 1
            && empty($parts['user'])
            && empty($parts['pass'])
            && empty($parts['query'])
            && empty($parts['fragment'])
            && (! isset($parts['port']) || $parts['port'] === 443);
    }

    public function changePlan(Request $request): RedirectResponse
    {
        $data = $request->validate(['plan_code' => ['required', 'string', 'in:'.implode(',', array_keys(config('qcomos.plans')))]]);
        $org = app('currentOrganization');
        $org->update(['plan_code' => $data['plan_code']]);
        $org->recalculateMrr();

        AuditLog::record('billing.plan_changed', [
            'outcome' => 'success',
            'organization_id' => $org->id,
            'request_payload' => ['plan' => $data['plan_code']],
        ]);

        return back()->with('status', 'Plan changed to '.$org->plan()['name'].'.');
    }
}
