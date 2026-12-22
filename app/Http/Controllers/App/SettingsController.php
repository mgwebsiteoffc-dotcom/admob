<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformConnection;
use App\Models\RazorpayGatewaySetting;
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
                $connection->markError('Blinkit /config returned HTTP 401.');
                return back()->withErrors(['api_key' => 'Blinkit returned 401 Unauthorized. The request used the documented x-api-key header. Ask Blinkit to verify that this credential is active for the selected environment and exact brand-issued API address. Do not send the key here.']);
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

    public function testBlinkitConnection(PlatformConnection $connection): RedirectResponse
    {
        abort_unless($connection->platform === 'blinkit', 404);
        $baseUrl = (string) ($connection->base_url ?: config('qcomos.blinkit.sandbox_base'));
        $endpoint = $this->safeBlinkitDiagnosticEndpoint($baseUrl);
        if ($endpoint === null) {
            return back()->with('blinkit_diagnostic', [
                'level' => 'error', 'endpoint' => 'Not shown: configured endpoint is invalid', 'http_status' => null,
                'message' => 'The saved Blinkit endpoint is not a valid HTTPS Blinkit API base URL. Reconnect using the brand-issued address.',
                'checked_at' => now()->toDateTimeString(),
            ]);
        }

        try {
            if (! $connection->apiKey()) {
                return back()->with('blinkit_diagnostic', [
                    'level' => 'error', 'endpoint' => $endpoint, 'http_status' => null,
                    'message' => 'No saved Blinkit key is available for this account. Reconnect the account to run a test.',
                    'checked_at' => now()->toDateTimeString(),
                ]);
            }
            $client = BlinkitClient::for($connection);
            $endpoint = $client->configEndpoint();
            $result = $client->validateKey();
            if (! $result['valid']) {
                $connection->markError('Blinkit /config returned HTTP 401.');
                return back()->with('blinkit_diagnostic', [
                    'level' => 'error', 'endpoint' => $endpoint, 'http_status' => 401,
                    'message' => 'Blinkit rejected the request. The documented x-api-key header was sent; verify environment access with Blinkit.',
                    'checked_at' => now()->toDateTimeString(),
                ]);
            }

            $connection->markSynced();
            return back()->with('blinkit_diagnostic', [
                'level' => 'success', 'endpoint' => $endpoint, 'http_status' => $result['http_status'] ?? 200,
                'message' => 'Blinkit configuration endpoint responded successfully.',
                'checked_at' => now()->toDateTimeString(),
            ]);
        } catch (BlinkitApiException $e) {
            report($e);
            $connection->markError('Blinkit API returned HTTP '.$e->status.'.');
            $message = match ($e->status) {
                403 => 'Blinkit says this advertiser account is not active.',
                404 => 'The configuration endpoint was not found. Check the brand-issued base URL and /adservice/api/v1 path.',
                429 => 'Blinkit rate-limited the check. Wait briefly and retry.',
                500, 502, 503, 504 => 'Blinkit is temporarily unavailable.',
                default => 'Blinkit returned an API error. Check the selected environment and brand-issued base URL.',
            };
            return back()->with('blinkit_diagnostic', [
                'level' => 'error', 'endpoint' => $endpoint, 'http_status' => $e->status,
                'message' => $message, 'checked_at' => now()->toDateTimeString(),
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            report($e);
            $connection->markError('Blinkit network connection failed.');
            return back()->with('blinkit_diagnostic', [
                'level' => 'error', 'endpoint' => $endpoint, 'http_status' => null,
                'message' => 'No HTTP response was received (network, DNS, TLS, or timeout).',
                'checked_at' => now()->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $connection->markError('Blinkit diagnostic failed before an HTTP response.');
            return back()->with('blinkit_diagnostic', [
                'level' => 'error', 'endpoint' => $endpoint, 'http_status' => null,
                'message' => 'The diagnostic failed before a valid HTTP response. Check the Laravel log using the timestamp below.',
                'checked_at' => now()->toDateTimeString(),
            ]);
        }
    }

    public function enableReportConnection(Request $request): RedirectResponse
    {
        $reportPlatforms = collect(config('qcomos.platforms', []))
            ->filter(fn (array $platform, string $key) => $key === 'blinkit' || in_array($platform['driver'] ?? '', ['report_ingest', 'shopify_api'], true))
            ->keys()->all();
        $data = $request->validate([
            'platform' => ['required', 'string', 'in:'.implode(',', $reportPlatforms)],
            'workspace_id' => ['required', 'integer'],
        ]);
        $organizationId = (int) app('currentOrganization')->id;
        $workspace = Workspace::query()->whereKey($data['workspace_id'])->firstOrFail();
        abort_unless((int) $workspace->organization_id === $organizationId, 404);
        $connection = PlatformConnection::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'workspace_id' => $workspace->id,
                'platform' => $data['platform'],
                'environment' => 'csv',
            ],
            [
                'driver' => 'report_ingest',
                'status' => 'connected',
                'settings' => ['ingest_mode' => 'csv'],
                'created_by' => auth()->id(),
                'last_error' => null,
            ],
        );

        AuditLog::record('platform.report_feed_enabled', [
            'outcome' => 'success', 'auditable_type' => PlatformConnection::class, 'auditable_id' => $connection->id,
            'request_payload' => ['platform' => $data['platform'], 'workspace_id' => $workspace->id, 'driver' => 'report_ingest'],
        ]);

        return back()->with('status', (config('qcomos.platforms.'.$data['platform'].'.name') ?? ucfirst($data['platform'])).' CSV report feed enabled for '.$workspace->name.'.');
    }

    private function safeBlinkitDiagnosticEndpoint(string $baseUrl): ?string
    {
        $parts = parse_url(rtrim($baseUrl, '/'));
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') return null;
        $host = strtolower((string) ($parts['host'] ?? ''));
        $hostAllowed = $host === 'sandbox-brands.blinkit.dev'
            || $host === 'blinkit.com'
            || str_ends_with($host, '.blinkit.com');
        if (! $hostAllowed
            || rtrim($parts['path'] ?? '', '/') !== '/adservice/api/v1'
            || ! empty($parts['user']) || ! empty($parts['pass'])
            || ! empty($parts['query']) || ! empty($parts['fragment'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            return null;
        }

        return 'https://'.$host.'/adservice/api/v1/config';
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
        $activeSubscription = $org->activeSubscription();
        $pendingSubscription = $org->subscriptions()->where('status', 'pending')->latest()->first();
        $recoverySubscription = $org->subscriptions()->where('status', 'past_due')->latest()->first();
        $subscription = $activeSubscription ?? $pendingSubscription ?? $recoverySubscription;
        $paymentRecoveryUrl = null;
        $candidateUrl = (string) ($pendingSubscription?->razorpay_subscription_url ?? $recoverySubscription?->razorpay_subscription_url ?? $subscription?->razorpay_subscription_url ?? '');
        $urlParts = parse_url($candidateUrl);
        $urlHost = strtolower((string) ($urlParts['host'] ?? ''));
        if (filter_var($candidateUrl, FILTER_VALIDATE_URL)
            && strtolower((string) ($urlParts['scheme'] ?? '')) === 'https'
            && ($urlHost === 'rzp.io' || $urlHost === 'razorpay.com' || str_ends_with($urlHost, '.razorpay.com'))
            && empty($urlParts['user']) && empty($urlParts['pass'])) {
            $paymentRecoveryUrl = $candidateUrl;
        }

        $razorpayGateway = RazorpayGatewaySetting::query()->where('is_enabled', true)->first();
        $renewalPlanCodes = $razorpayGateway && filled($razorpayGateway->webhook_secret)
            ? array_keys($razorpayGateway->subscription_plan_ids ?? [])
            : [];
        return view('app.settings.billing', [
            'organization' => $org,
            'plan' => $org->plan(),
            'plans' => config('qcomos.plans'),
            'invoices' => $org->invoices()->latest()->get(),
            'paymentEvents' => \App\Models\RazorpayPaymentEvent::where('organization_id', $org->id)->latest()->limit(50)->get(),
            'subscription' => $subscription,
            'pendingSubscription' => $pendingSubscription,
            'recoverySubscription' => $recoverySubscription,
            'paymentRecoveryUrl' => $paymentRecoveryUrl,
            'renewalPlanCodes' => $renewalPlanCodes,
            'razorpayEnabled' => (bool) $razorpayGateway,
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
