<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_assign_owner_or_admin_roles(): void
    {
        [$organization, $admin] = $this->tenant('Admin', 'admin');
        $this->actingAs($admin)->from(route('app.team.index'))->post(route('app.team.store'), [
            'name' => 'Escalated Member',
            'email' => 'escalated@example.test',
            'role' => 'owner',
            'password' => 'StrongPassword123',
        ])->assertRedirect(route('app.team.index'))->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['organization_id' => $organization->id, 'email' => 'escalated@example.test']);
    }

    public function test_owner_can_assign_admin_role_to_member(): void
    {
        [$organization, $owner] = $this->tenant('Owner', 'owner');
        $this->actingAs($owner)->post(route('app.team.store'), [
            'name' => 'Organization Admin',
            'email' => 'org-admin@example.test',
            'role' => 'admin',
            'password' => 'StrongPassword123',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'organization_id' => $organization->id,
            'email' => 'org-admin@example.test',
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_remove_another_admin(): void
    {
        [$organization, $admin] = $this->tenant('First Admin', 'first-admin');
        $otherAdmin = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Second Admin',
            'email' => 'second-admin@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->delete(route('app.team.destroy', $otherAdmin))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'deleted_at' => null]);
    }

    private function tenant(string $name, string $role): array
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'plan_code' => 'growth',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);
        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => $name,
            'email' => $role.'@example.test',
            'password' => bcrypt('Password123'),
            'role' => $role,
            'is_active' => true,
        ]);

        return [$organization, $user];
    }
}
