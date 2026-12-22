<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformConnection;
use App\Models\Workspace;
use App\Models\MetaWhatsAppConnection;
use App\Services\Blinkit\BlinkitClient;
use App\Services\Blinkit\BlinkitApiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $organization = app('currentOrganization')->load('workspaces');

        return view('app.settings.index', [
            'organization' => $organization,
            'connections' => PlatformConnection::get(),
            'platforms' => config('qcomos.platforms'),
            'plan' => $organization->plan(),
            'metaWhatsAppConnection' => MetaWhatsAppConnection::where('organization_id', $organization->id)->first(),
            'teamMembers' => $organization->users()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email', 'phone']),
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

        // Browser copy/paste commonly adds a trailing newline or spaces to an API
        // key. Never send that whitespace to Blinkit's authentication gateway.
        $data['api_key'] = trim($data['api_key']);
        if (strlen($data['api_key']) < 8) {
            return back()->withErrors(['api_key' => 'Enter the complete Blinkit API key without surrounding spaces.']);
        }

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
                $environmentHint = $data['environment'] === 'production'
                    ? 'Confirm this is the live API key and the exact live address Blinkit issued for your brand.'
                    : 'Confirm this is a sandbox/test API key; live keys do not work against the test server.';

                return back()->withErrors(['api_key' => 'Blinkit returned 401 (unauthorized). '.$environmentHint]);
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

            return back()->with('status', 'Blinkit connected. Advertiser configuration verified.');
        } catch (BlinkitApiException $e) {
            report($e);
            $connection->markError('Blinkit API request failed with HTTP '.$e->status.'.');
            $message = match ($e->status) {
                403 => 'Blinkit received the request, but this advertiser account is not active (HTTP 403). Contact your Blinkit account contact.',
                404 => 'Blinkit could not find the configuration endpoint (HTTP 404). Check the exact base URL and /adservice/api/v1 path supplied for this environment.',
                429 => 'Blinkit rate-limited the connection check (HTTP 429). Wait briefly and retry.',
                500, 502, 503, 504 => 'Blinkit is temporarily unavailable (HTTP '.$e->status.'). Retry shortly.',
                default => 'Blinkit returned HTTP '.$e->status.'. Check the selected environment and brand-issued base URL; the API key was sent in the documented x-api-key header.',
            };
            return back()->withErrors(['api_key' => $message]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            report($e);
            $connection->markError('Could not establish a network connection to Blinkit.');
            return back()->withErrors(['api_key' => 'Could not reach the Blinkit API (DNS, TLS, or timeout). Please retry or contact support with the connection timestamp.']);
        } catch (\Throwable $e) {
            report($e);
            $connection->markError('Blinkit account connection needs attention.');
            return back()->withErrors(['api_key' => 'Blinkit connection failed before a valid response was received. Contact support with the connection timestamp; do not send your API key.']);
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
            'razorpayEnabled' => \App\Models\RazorpayGatewaySetting::query()->where('is_enabled', true)->exists(),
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
        if (($data['plan_code'] !== 'enterprise') && (int) (config('qcomos.plans.'.$data['plan_code'].'.price') ?? 0) > 0) {
            return back()->withErrors(['plan_code' => 'Paid plan changes must be completed through secure Razorpay checkout.']);
        }
        if ($data['plan_code'] === 'enterprise') {
            return back()->withErrors(['plan_code' => 'Contact the QcomOS team for Enterprise plan setup.']);
        }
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
