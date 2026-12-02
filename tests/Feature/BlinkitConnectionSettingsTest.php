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

    public function test_production_key_is_not_sent_to_sandbox_when_live_url_is_unconfigured(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        config(['qcomos.blinkit.production_base' => null]);
        Http::fake();

        $this->actingAs($user)
            ->from(route('app.settings.index'))
            ->post(route('app.settings.connections.blinkit'), [
                'api_key' => 'correct-live-key-1234',
                'environment' => 'production',
                'workspace_id' => $workspace->id,
            ])
            ->assertRedirect(route('app.settings.index'))
            ->assertSessionHasErrors('api_key');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('platform_connections', ['workspace_id' => $workspace->id]);
    }

    public function test_production_key_uses_configured_live_url_and_saves_connected_status(): void
    {
        [$user, $workspace] = $this->ownerAndWorkspace();
        config(['qcomos.blinkit.production_base' => 'https://live.example.test/adservice/api/v1']);
        Http::fake(['*' => Http::response([
            'data' => [
                'campaigns' => [],
                'pagination' => ['total_entities' => 0],
            ],
        ], 200)]);

        $this->actingAs($user)->post(route('app.settings.connections.blinkit'), [
            'api_key' => 'correct-live-key-1234',
            'environment' => 'production',
            'workspace_id' => $workspace->id,
        ])->assertRedirect();

        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://live.example.test/adservice/api/v1/campaigns/search'
        ));

        $this->assertDatabaseHas('platform_connections', [
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'driver' => 'blinkit_api',
            'environment' => 'production',
            'base_url' => 'https://live.example.test/adservice/api/v1',
            'status' => 'connected',
        ]);
        $this->assertSame('correct-live-key-1234', PlatformConnection::withoutGlobalScopes()->first()->apiKey());
    }
}
