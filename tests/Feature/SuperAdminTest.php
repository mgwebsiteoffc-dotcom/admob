<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::withoutGlobalScopes()->create([
            'name' => 'Root', 'email' => 'root@qcomos.in', 'password' => bcrypt('RootPass123'),
            'role' => 'superadmin', 'is_superadmin' => true, 'is_active' => true, 'organization_id' => null,
        ]);
    }

    private function client(): array
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Client Co', 'slug' => 'client-co', 'plan_code' => 'growth', 'status' => 'active',
            'billing_email' => 'billing@client.in',
        ]);
        $owner = User::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Owner', 'email' => 'owner@client.in',
            'password' => bcrypt('OwnerPass123'), 'role' => 'owner', 'is_active' => true,
        ]);

        return [$org, $owner];
    }

    public function test_tenant_user_cannot_access_superadmin(): void
    {
        [$org, $owner] = $this->client();

        $this->actingAs($owner)->get(route('superadmin.dashboard'))->assertForbidden();
    }

    public function test_superadmin_can_view_client_list(): void
    {
        [$org] = $this->client();

        $this->actingAs($this->superadmin())
            ->get(route('superadmin.clients.index'))
            ->assertOk()
            ->assertSee('Client Co');
    }

    public function test_superadmin_can_onboard_client(): void
    {
        $response = $this->actingAs($this->superadmin())->post(route('superadmin.clients.store'), [
            'name' => 'New Owner',
            'company' => 'New Brand Co',
            'brand_name' => 'New Brand',
            'email' => 'owner@newbrand.in',
            'plan_code' => 'scale',
            'password' => 'SecurePass123',
        ]);

        $org = Organization::withoutGlobalScopes()->where('billing_email', 'owner@newbrand.in')->first();
        $this->assertNotNull($org);
        $response->assertRedirect(route('superadmin.clients.show', $org));
        $this->assertDatabaseHas('users', ['email' => 'owner@newbrand.in', 'role' => 'owner']);
    }

    public function test_superadmin_can_open_a_brand_account_and_return_to_control_panel(): void
    {
        [$org, $owner] = $this->client();
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->get(route('superadmin.clients.show', $org))
            ->assertOk()
            ->assertSee('Open brand account');

        $this->actingAs($admin)
            ->post(route('superadmin.clients.impersonate', $org))
            ->assertRedirect(route('app.products.home'));
        $this->assertAuthenticatedAs($owner);
        $this->assertSame($admin->id, session('impersonator_id'));

        $this->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Superadmin support access is active')
            ->assertSee('Return to superadmin');

        $this->post(route('impersonation.stop'))
            ->assertRedirect(route('superadmin.clients.show', $org));
        $this->assertAuthenticatedAs($admin);
        $this->assertNull(session('impersonator_id'));
    }

    public function test_superadmin_suspend_locks_out_tenant(): void
    {
        [$org, $owner] = $this->client();
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('superadmin.clients.suspend', $org))->assertRedirect();
        $this->assertSame('suspended', $org->fresh()->status);

        $this->actingAs($owner)->get(route('app.dashboard'))->assertForbidden();
    }

    public function test_superadmin_entitlement_override_grants_product(): void
    {
        [$org] = $this->client();

        $this->actingAs($this->superadmin())->patch(route('superadmin.clients.entitlements', $org), [
            'products' => ['reconpilot'],
            'features' => ['api'],
        ])->assertRedirect();

        $this->assertTrue($org->fresh()->hasProduct('adpilot'));      // from the growth plan
        $this->assertTrue($org->fresh()->hasProduct('reconpilot'));   // from the override
        $this->assertTrue($org->fresh()->hasFeature('api'));
    }

    public function test_guest_cannot_reach_superadmin(): void
    {
        $this->get(route('superadmin.dashboard'))->assertRedirect(route('login'));
    }
}
