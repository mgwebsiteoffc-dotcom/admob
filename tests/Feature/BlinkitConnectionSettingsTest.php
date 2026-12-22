<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlinkitConnectionSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function ownerAndWorkspace(): array
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => 'Connection Test',
            'slug' => 'connection-test',
            'plan_code' => 'growth',
            'status' => 'active',
        ]);
        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Connection Owner',
            'email' => 'connection-owner@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Connection Brand',
            'slug' => 'connection-brand',
            'initials' => 'CB',
            'is_active' => true,
        ]);

        return [$user, $workspace];
    }

    public function test_production_key_requires_the_brand_specific_live_url(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        Http::fake();

        $this->actingAs($user)
            ->from(route('app.settings.index'))
            ->post(route('app.settings.connections.blinkit'), [
                'api_key' => 'correct-live-key-1234',
                'environment' => 'production',
                'workspace_id' => $workspace->id,
            ])
            ->assertRedirect(route('app.settings.index'))
            ->assertSessionHasErrors('base_url');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('platform_connections', ['workspace_id' => $workspace->id]);
    }

    public function test_saved_blinkit_connection_can_be_diagnosed_without_resubmitting_its_key(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        $connection = PlatformConnection::withoutGlobalScopes()->create([
            'organization_id' => $user->organization_id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'environment' => 'sandbox',
            'base_url' => 'https://sandbox-brands.blinkit.dev/adservice/api/v1',
            'status' => 'error',
        ]);
        $connection->setApiKey('sandbox-test-key-1234');
        $connection->save();
        Http::fake(['*' => Http::response(['data' => ['assets' => ['PRODUCT_LISTING']]], 200)]);

        $this->actingAs($user)
            ->post(route('app.settings.connections.test', $connection))
            ->assertRedirect()
            ->assertSessionHas('blinkit_diagnostic.http_status', 200)
            ->assertSessionHas('blinkit_diagnostic.endpoint', 'https://sandbox-brands.blinkit.dev/adservice/api/v1/config');

        Http::assertSent(fn ($request) => $request->url() === 'https://sandbox-brands.blinkit.dev/adservice/api/v1/config'
            && $request->hasHeader('x-api-key', 'sandbox-test-key-1234'));
        $this->assertDatabaseHas('platform_connections', ['id' => $connection->id, 'status' => 'connected']);
    }

    public function test_diagnostic_hides_credentials_embedded_in_an_invalid_legacy_url(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        $connection = PlatformConnection::withoutGlobalScopes()->create([
            'organization_id' => $user->organization_id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'environment' => 'sandbox',
            'base_url' => 'https://user:secret@sandbox-brands.blinkit.dev/adservice/api/v1?token=do-not-show',
            'status' => 'error',
        ]);
        $connection->setApiKey('sandbox-test-key-1234');
        $connection->save();
        Http::fake();

        $this->actingAs($user)
            ->post(route('app.settings.connections.test', $connection))
            ->assertRedirect()
            ->assertSessionHas('blinkit_diagnostic.endpoint', 'Not shown: configured endpoint is invalid')
            ->assertSessionHas('blinkit_diagnostic.message', fn ($message) => ! str_contains($message, 'secret'));

        Http::assertNothingSent();
    }

    public function test_sandbox_probe_uses_documented_base_url_and_api_key_header(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        Http::fake(['*' => Http::response(['data' => ['assets' => ['PRODUCT_LISTING']]], 200)]);

        $this->actingAs($user)->post(route('app.settings.connections.blinkit'), [
            'api_key' => 'sandbox-test-key-1234',
            'environment' => 'sandbox',
            'workspace_id' => $workspace->id,
        ])->assertRedirect()->assertSessionHas('status');

        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && $request->url() === 'https://sandbox-brands.blinkit.dev/adservice/api/v1/config'
            && $request->hasHeader('x-api-key', 'sandbox-test-key-1234')
            && $request->hasHeader('Accept', 'application/json'));
    }

    public function test_unauthorized_response_does_not_assume_the_key_is_for_the_wrong_environment(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        Http::fake(['*' => Http::response(['message' => 'Unauthorized'], 401)]);

        $this->actingAs($user)
            ->from(route('app.settings.index'))
            ->post(route('app.settings.connections.blinkit'), [
                'api_key' => 'sandbox-test-key-1234',
                'environment' => 'sandbox',
                'workspace_id' => $workspace->id,
            ])
            ->assertRedirect(route('app.settings.index'))
            ->assertSessionHasErrors(['api_key' => 'Blinkit returned 401 Unauthorized. The request used the documented x-api-key header. Ask Blinkit to verify that this credential is active for the selected environment and exact brand-issued API address. Do not send the key here.']);

        Http::assertSent(fn ($request) => $request->url() === 'https://sandbox-brands.blinkit.dev/adservice/api/v1/config'
            && $request->hasHeader('x-api-key', 'sandbox-test-key-1234'));
    }

    public function test_connection_error_reports_an_inactive_blinkit_account_without_exposing_the_key(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        Http::fake(['*' => Http::response(['message' => 'Advertiser not active'], 403)]);

        $this->actingAs($user)
            ->from(route('app.settings.index'))
            ->post(route('app.settings.connections.blinkit'), [
                'api_key' => 'correct-live-key-1234',
                'environment' => 'production',
                'workspace_id' => $workspace->id,
                'base_url' => 'https://acme.brands.blinkit.com/adservice/api/v1',
            ])
            ->assertRedirect(route('app.settings.index'))
            ->assertSessionHasErrors(['api_key' => 'Blinkit received the request, but this advertiser account is not active (HTTP 403). Contact your Blinkit account contact.']);

        $this->assertDatabaseHas('platform_connections', ['workspace_id' => $workspace->id, 'status' => 'error']);
    }

    public function test_production_key_uses_the_brands_live_url_and_saves_connected_status(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        $baseUrl = 'https://acme.brands.blinkit.com/adservice/api/v1';
        Http::fake(['*' => Http::response([
            'data' => [
                'campaigns' => [],
                'pagination' => ['total_entities' => 0],
            ],
        ], 200)]);

        $this->actingAs($user)->post(route('app.settings.connections.blinkit'), [
            'api_key' => "  correct-live-key-1234\n",
            'environment' => 'production',
            'workspace_id' => $workspace->id,
            'base_url' => $baseUrl,
        ])->assertRedirect();

        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://acme.brands.blinkit.com/adservice/api/v1/config'
        ) && $request->hasHeader('x-api-key', 'correct-live-key-1234'));

        $this->assertDatabaseHas('platform_connections', [
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'driver' => 'blinkit_api',
            'environment' => 'production',
            'base_url' => 'https://acme.brands.blinkit.com/adservice/api/v1',
            'status' => 'connected',
        ]);
        $this->assertSame('correct-live-key-1234', PlatformConnection::withoutGlobalScopes()->first()->apiKey());
    }
}
