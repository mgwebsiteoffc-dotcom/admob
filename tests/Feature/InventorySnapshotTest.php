<?php

namespace Tests\Feature;

use App\Models\InventorySnapshot;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InventorySnapshotTest extends TestCase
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
        $owner = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => $name.' Owner',
            'email' => $slug.'-owner@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        return [$organization, $owner];
    }

    public function test_inventory_migration_is_safe_to_resume_after_a_partial_create(): void
    {
        $migration = require database_path('migrations/2026_12_02_000002_create_inventory_snapshots_table.php');
        $migration->up();

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('inventory_snapshots'));
        $indexNames = collect(\Illuminate\Support\Facades\Schema::getIndexes('inventory_snapshots'))->pluck('name');
        $this->assertContains('inv_org_city_date_idx', $indexNames);
        $this->assertLessThanOrEqual(64, strlen('inv_org_city_date_idx'));
    }

    public function test_inventory_csv_is_saved_and_visible_to_the_organization_owner(): void
    {
        [$organization, $owner] = $this->ownerFor('Inventory Brand');
        $csv = "sku_code,product_name,city_name,available_qty,snapshot_date\nSKU-1001,Herbal Cleanser,Ghaziabad,42,2026-12-01\n";

        $this->actingAs($owner)
            ->post(route('app.sales.inventory.import'), [
                'file' => UploadedFile::fake()->createWithContent('stock.csv', $csv),
                'mode' => 'dates',
            ])
            ->assertRedirect(route('app.sales.inventory'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inventory_snapshots', [
            'organization_id' => $organization->id,
            'sku_code' => 'SKU-1001',
            'product_name' => 'Herbal Cleanser',
            'city_name' => 'Ghaziabad',
            'available_qty' => 42,
            'snapshot_date' => '2026-12-01',
        ]);

        $this->get(route('app.sales.inventory'))
            ->assertOk()
            ->assertSee('SKU-1001')
            ->assertSee('Herbal Cleanser')
            ->assertSee('Ghaziabad');
    }

    public function test_refresh_mode_replaces_only_uploaded_dates_and_keeps_other_organizations_isolated(): void
    {
        [$organization, $owner] = $this->ownerFor('Inventory Refresh Brand');
        [$otherOrganization] = $this->ownerFor('Other Inventory Brand');

        InventorySnapshot::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'snapshot_date' => '2026-11-30',
            'sku_code' => 'KEEP-1',
            'product_name' => 'Keep earlier snapshot',
            'city_name' => 'Ghaziabad',
            'available_qty' => 10,
        ]);
        InventorySnapshot::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'snapshot_date' => '2026-12-01',
            'sku_code' => 'SKU-1001',
            'product_name' => 'Old quantity',
            'city_name' => 'Ghaziabad',
            'available_qty' => 5,
        ]);
        InventorySnapshot::withoutGlobalScopes()->create([
            'organization_id' => $otherOrganization->id,
            'snapshot_date' => '2026-12-01',
            'sku_code' => 'OTHER-1',
            'product_name' => 'Private stock row',
            'city_name' => 'Delhi',
            'available_qty' => 99,
        ]);

        $csv = "sku_code,product_name,city_name,available_qty,snapshot_date\nSKU-1001,New quantity,Ghaziabad,20,2026-12-01\n";
        $this->actingAs($owner)
            ->post(route('app.sales.inventory.import'), [
                'file' => UploadedFile::fake()->createWithContent('refresh.csv', $csv),
                'mode' => 'dates',
            ])
            ->assertRedirect(route('app.sales.inventory'));

        $this->assertDatabaseHas('inventory_snapshots', ['organization_id' => $organization->id, 'sku_code' => 'KEEP-1']);
        $this->assertDatabaseHas('inventory_snapshots', ['organization_id' => $organization->id, 'product_name' => 'New quantity']);
        $this->assertDatabaseMissing('inventory_snapshots', ['organization_id' => $organization->id, 'product_name' => 'Old quantity']);

        $this->get(route('app.sales.inventory', ['snapshot_date' => 'all']))
            ->assertOk()
            ->assertSee('New quantity')
            ->assertDontSee('Private stock row');
    }
}
