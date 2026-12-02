<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\ReconException;
use App\Models\Settlement;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(): array
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Recon Co', 'slug' => 'recon-co', 'plan_code' => 'scale', 'status' => 'active',
        ]);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Main', 'slug' => 'recon-main', 'initials' => 'RC',
        ]);
        $user = User::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Fin', 'email' => 'fin@recon.in',
            'password' => bcrypt('Password123'), 'role' => 'finance_approver', 'is_active' => true,
        ]);

        return [$org, $workspace, $user];
    }

    public function test_csv_import_creates_settlement_lines_and_exceptions(): void
    {
        [$org, $workspace, $user] = $this->tenant();

        $csv = "order_ref,sku,expected,actual,fees\nORD-1,SKU-A,1000,1000,80\nORD-2,SKU-B,2000,1500,160\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('settlement.csv', $csv);

        $response = $this->actingAs($user)->post(route('app.reconciliation.import'), [
            'platform' => 'blinkit',
            'reference' => 'BLK-TEST-1',
            'period_from' => now()->subDays(7)->toDateString(),
            'period_to' => now()->toDateString(),
            'file' => $file,
        ]);

        $response->assertRedirect(route('app.reconciliation.settlements'));

        $settlement = Settlement::withoutGlobalScopes()->where('reference', 'BLK-TEST-1')->first();
        $this->assertNotNull($settlement);
        $this->assertSame(2, (int) $settlement->line_count);
        $this->assertSame(1, (int) $settlement->exception_count);
        $this->assertSame(-500.0, (float) $settlement->variance);

        // Every line carries the settlement id (FK integrity).
        $this->assertSame(2, $settlement->lines()->count());

        // Exception raised for the mismatched line.
        $this->assertDatabaseHas('recon_exceptions', ['settlement_id' => $settlement->id, 'status' => 'open']);
    }

    public function test_claim_lifecycle_advances_and_recovers(): void
    {
        [$org, $workspace, $user] = $this->tenant();

        $exception = ReconException::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'workspace_id' => $workspace->id, 'platform' => 'blinkit',
            'reference' => 'EXC-T1', 'type' => 'short_settlement', 'priority' => 'high',
            'title' => 'Short settlement', 'amount' => 5000, 'status' => 'open',
        ]);

        $this->actingAs($user)->post(route('app.reconciliation.exceptions.claim', $exception))
            ->assertRedirect(route('app.reconciliation.claims'));

        $claim = $exception->fresh()->claim;
        $this->assertNotNull($claim);
        $this->assertSame('evidence_ready', $claim->status);

        // Second raise is blocked.
        $this->actingAs($user)->post(route('app.reconciliation.exceptions.claim', $exception->fresh()))
            ->assertSessionHasErrors('claim');

        // Walk the lifecycle to recovered.
        foreach (['submitted', 'under_review', 'approved', 'recovered'] as $expected) {
            $this->actingAs($user)->post(route('app.reconciliation.claims.advance', $claim->fresh()))->assertRedirect();
            $claim = $claim->fresh();
            $this->assertSame($expected, $claim->status);
        }

        $this->assertSame(5000.0, (float) $claim->recovered_amount);
        $this->assertSame('recovered', $exception->fresh()->status);
        $this->assertNotNull($claim->portal_case_id); // assigned when submitted
        $this->assertSame(5, $claim->events()->count()); // raised + 4 advances
    }
}
