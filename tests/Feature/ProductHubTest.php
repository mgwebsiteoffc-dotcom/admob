<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductHubTest extends TestCase
{
    use RefreshDatabase;

    private function userForPlan(string $plan): User
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => 'Test Brand',
            'slug' => 'test-brand-'.$plan,
            'plan_code' => $plan,
            'status' => 'active',
        ]);

        return User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Brand Owner',
            'email' => 'owner-'.$plan.'@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    public function test_product_hub_only_shows_products_in_the_users_plan(): void
    {
        $user = $this->userForPlan('scale');

        $this->actingAs($user)
            ->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('AdPilot')
            ->assertSee('SalesPilot')
            ->assertSee('ShelfPilot')
            ->assertDontSee('ReconPilot')
            ->assertDontSee('ProfitPilot');
    }

    public function test_user_can_choose_the_product_hub_or_a_default_product(): void
    {
        $user = $this->userForPlan('scale');

        $this->actingAs($user)
            ->get(route('app.products.home'))
            ->assertRedirect(route('app.products.index'));

        $this->from(route('app.products.index'))
            ->post(route('app.products.default'), ['product' => 'salespilot'])
            ->assertRedirect(route('app.products.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'default_product' => 'salespilot',
        ]);

        $this->get(route('app.products.home'))
            ->assertRedirect(route('app.products.open', 'salespilot'));
    }

    public function test_user_cannot_open_or_select_a_product_outside_their_plan(): void
    {
        $user = $this->userForPlan('growth');

        $this->actingAs($user)
            ->get(route('app.products.open', 'salespilot'))
            ->assertForbidden();

        $this->from(route('app.products.index'))
            ->post(route('app.products.default'), ['product' => 'salespilot'])
            ->assertRedirect(route('app.products.index'))
            ->assertSessionHasErrors('product');
    }
}
