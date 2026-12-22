<?php

namespace Tests\Unit;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_lookup_falls_back_to_growth(): void
    {
        $org = new Organization(['plan_code' => 'nonexistent']);
        $this->assertSame(config('qcomos.plans.growth'), $org->plan());
    }

    public function test_has_product_reads_plan_and_overrides(): void
    {
        $org = new Organization(['plan_code' => 'growth', 'feature_overrides' => ['products' => ['reconpilot']]]);

        $this->assertTrue($org->hasProduct('adpilot'));       // in plan
        $this->assertTrue($org->hasProduct('reconpilot'));    // override
        $this->assertFalse($org->hasProduct('profitpilot'));  // neither
    }

    public function test_enterprise_plan_has_everything(): void
    {
        $org = new Organization(['plan_code' => 'enterprise']);
        $this->assertTrue($org->hasProduct('profitpilot'));
        $this->assertTrue($org->hasFeature('api'));
        $this->assertTrue($org->hasFeature('white_label'));
    }

    public function test_seat_limit(): void
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Seats Co', 'slug' => 'seats-co', 'plan_code' => 'incubator', 'status' => 'active', 'seats_limit' => 2,
        ]);

        foreach (['a@seats.in', 'b@seats.in'] as $email) {
            User::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'name' => 'U', 'email' => $email,
                'password' => bcrypt('Password123'), 'role' => 'analyst', 'is_active' => true,
            ]);
        }

        $this->assertSame(2, $org->seatsUsed());
        $this->assertTrue($org->seatLimitReached());

        // Inactive users don't consume seats.
        User::withoutGlobalScopes()->where('email', 'b@seats.in')->update(['is_active' => false]);
        $this->assertFalse($org->fresh()->seatLimitReached());
    }

    public function test_unique_slug(): void
    {
        Organization::withoutGlobalScopes()->create(['name' => 'Slug Co', 'slug' => 'slug-co', 'plan_code' => 'growth', 'status' => 'active']);
        $this->assertSame('slug-co-2', Organization::uniqueSlug('Slug Co'));
    }

    public function test_mrr_recalculation_matches_plan_price(): void
    {
        $org = Organization::withoutGlobalScopes()->create(['name' => 'MRR Co', 'slug' => 'mrr-co', 'plan_code' => 'scale', 'status' => 'active']);
        $org->recalculateMrr();
        $this->assertSame(59999, (int) $org->fresh()->mrr);
    }
}
