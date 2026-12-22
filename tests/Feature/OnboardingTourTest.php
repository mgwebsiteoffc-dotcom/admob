<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTourTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_team_member_sees_tour_and_can_complete_it(): void
    {
        [$organization, $user] = $this->tenant();

        $this->actingAs($user)
            ->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('guided-tour')
            ->assertSee('data-autostart="true"', false)
            ->assertSee('data-tour-open', false);

        $this->actingAs($user)
            ->postJson(route('onboarding.complete'), ['version' => 1])
            ->assertOk()
            ->assertJson(['saved' => true, 'version' => 1]);

        $this->assertSame(1, $user->fresh()->tour_completed_version);
        $this->assertNotNull($user->fresh()->tour_completed_at);
        $this->actingAs($user)
            ->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('data-autostart="false"', false);
    }

    private function tenant(): array
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => 'Tour Test',
            'slug' => 'tour-test',
            'plan_code' => 'growth',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);
        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'New Member',
            'email' => 'new-member@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        return [$organization, $user];
    }
}
