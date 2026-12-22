<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/app/dashboard')->assertRedirect(route('login'));
    }

    public function test_registration_onboards_organization_workspace_owner_and_subscription(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test Owner',
            'company' => 'Test Brands Pvt Ltd',
            'brand_name' => 'Test Brand',
            'email' => 'owner@testbrands.in',
            'phone' => null,
            'gstin' => null,
            'plan_code' => 'growth',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('app.products.index'));

        $org = Organization::withoutGlobalScopes()->where('billing_email', 'owner@testbrands.in')->first();
        $this->assertNotNull($org);
        $this->assertSame('growth', $org->plan_code);
        $this->assertSame('trialing', $org->status);

        $this->assertDatabaseHas('workspaces', ['organization_id' => $org->id, 'name' => 'Test Brand']);
        $this->assertDatabaseHas('subscriptions', ['organization_id' => $org->id, 'plan_code' => 'growth', 'status' => 'trialing']);

        $user = User::withoutGlobalScopes()->where('email', 'owner@testbrands.in')->first();
        $this->assertSame('owner', $user->role);
        $this->assertSame($org->id, $user->organization_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_weak_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test', 'company' => 'Co', 'email' => 'weak@example.com',
            'plan_code' => 'growth', 'password' => 'short', 'password_confirmation' => 'short', 'terms' => '1',
        ])->assertSessionHasErrors('password');
    }

    public function test_superadmin_login_redirects_to_control_panel(): void
    {
        User::withoutGlobalScopes()->create([
            'name' => 'Admin',
            'email' => 'admin@qcomos.in',
            'password' => bcrypt('AdminPass123'),
            'role' => 'superadmin',
            'is_superadmin' => true,
            'is_active' => true,
            'organization_id' => null,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'admin@qcomos.in',
            'password' => 'AdminPass123',
        ])->assertRedirect(route('superadmin.dashboard'));
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Inactive Co', 'slug' => 'inactive-co', 'plan_code' => 'growth', 'status' => 'active',
        ]);

        User::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Gone', 'email' => 'gone@example.com',
            'password' => bcrypt('SomePass123'), 'role' => 'analyst', 'is_active' => false,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'gone@example.com', 'password' => 'SomePass123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
