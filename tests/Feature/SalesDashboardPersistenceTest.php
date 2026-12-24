<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\SalesRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SalesDashboardPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function ownerFor(string $name): array
    {
        $slug = str($name)->slug()->toString();
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => $name,
            'slug' => $slug,
            'plan_code' => 'scale',
            'status' => 'active',
        ]);

        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => $name.' Owner',
            'email' => $slug.'-owner@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        return [$organization, $user];
    }

    public function test_imported_sales_are_database_backed_and_survive_a_new_dashboard_request(): void
    {
        [$organization, $owner] = $this->ownerFor('Persistent Brand');
        $csv = "item_name,city_name,category,date,qty_sold,mrp\nHerbal Cleanser,Ghaziabad,Personal Care,1/12/2026,8,2399.50\n";

        $this->actingAs($owner)
            ->post(route('app.sales.import'), [
                'file' => UploadedFile::fake()->createWithContent('sales.csv', $csv),
                'mode' => 'dates',
            ])
            ->assertRedirect(route('app.sales.dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('sales_records', [
            'organization_id' => $organization->id,
            'sale_date' => '2026-01-12',
            'item_name' => 'Herbal Cleanser',
            'city_name' => 'Ghaziabad',
            'qty_sold' => 8,
            'sales_value' => 2399.50,
        ]);

        // A separate GET must re-read the record from the tenant database.
        $this->get(route('app.sales.dashboard'))
            ->assertOk()
            ->assertSee('Herbal Cleanser')
            ->assertSee('Ghaziabad')
            ->assertSee('sales rows')
            ->assertSee('Quick intelligence')
            ->assertSee('href="#report-performance"', false)
            ->assertSee('id="cTableMix"', false)
            ->assertSee('Sales history')
            ->assertSee('Historical sales records')
            ->assertSee('id="historyOrder"', false);
    }

    public function test_sales_dashboard_never_displays_another_organizations_records(): void
    {
        [$organization, $owner] = $this->ownerFor('Visible Brand');
        [$otherOrganization] = $this->ownerFor('Private Brand');

        SalesRecord::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'sale_date' => '2026-01-12',
            'item_name' => 'Visible shampoo',
            'city_name' => 'Ghaziabad',
            'category' => 'Personal Care',
            'qty_sold' => 4,
            'sales_value' => 1200,
        ]);
        SalesRecord::withoutGlobalScopes()->create([
            'organization_id' => $otherOrganization->id,
            'sale_date' => '2026-01-12',
            'item_name' => 'Private product - do not expose',
            'city_name' => 'Delhi',
            'category' => 'Food',
            'qty_sold' => 9,
            'sales_value' => 9999,
        ]);

        $this->actingAs($owner)
            ->get(route('app.sales.dashboard'))
            ->assertOk()
            ->assertSee('Visible shampoo')
            ->assertDontSee('Private product - do not expose');
    }

    public function test_non_owner_cannot_use_replace_all_to_delete_saved_sales(): void
    {
        [$organization] = $this->ownerFor('Protected Brand');
        $analyst = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Sales Analyst',
            'email' => 'analyst-protected@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'analyst',
            'is_active' => true,
        ]);
        SalesRecord::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'sale_date' => '2026-01-12',
            'item_name' => 'Protected sales row',
            'city_name' => 'Ghaziabad',
            'category' => 'Personal Care',
            'qty_sold' => 5,
            'sales_value' => 1000,
        ]);

        $csv = "item_name,city_name,category,date,qty_sold,mrp\nReplacement,Delhi,Food,1/12/2026,1,100\n";
        $this->actingAs($analyst)
            ->post(route('app.sales.import'), [
                'file' => UploadedFile::fake()->createWithContent('replacement.csv', $csv),
                'mode' => 'replace',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('sales_records', [
            'organization_id' => $organization->id,
            'item_name' => 'Protected sales row',
        ]);
    }

    public function test_refresh_matching_dates_replaces_only_matching_days_and_keeps_other_saved_rows(): void
    {
        [$organization, $owner] = $this->ownerFor('Refresh Brand');
        SalesRecord::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'sale_date' => '2026-01-11',
            'item_name' => 'Keep this day',
            'city_name' => 'Ghaziabad',
            'category' => 'Care',
            'qty_sold' => 2,
            'sales_value' => 300,
        ]);
        SalesRecord::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'sale_date' => '2026-01-12',
            'item_name' => 'Old row for same day',
            'city_name' => 'Ghaziabad',
            'category' => 'Care',
            'qty_sold' => 1,
            'sales_value' => 100,
        ]);

        $csv = "item_name,city_name,category,date,qty_sold,mrp\nNew row for same day,Ghaziabad,Care,1/12/2026,3,450\n";
        $this->actingAs($owner)
            ->post(route('app.sales.import'), [
                'file' => UploadedFile::fake()->createWithContent('refresh.csv', $csv),
                'mode' => 'dates',
            ])
            ->assertRedirect(route('app.sales.dashboard'));

        $this->assertDatabaseHas('sales_records', ['organization_id' => $organization->id, 'item_name' => 'Keep this day']);
        $this->assertDatabaseHas('sales_records', ['organization_id' => $organization->id, 'item_name' => 'New row for same day']);
        $this->assertDatabaseMissing('sales_records', ['organization_id' => $organization->id, 'item_name' => 'Old row for same day']);
        $this->assertSame(2, SalesRecord::withoutGlobalScopes()->where('organization_id', $organization->id)->count());
    }
}
