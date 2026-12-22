<?php

namespace Tests\Feature;

use App\Models\MetaWhatsAppConnection;
use App\Models\Organization;
use App\Models\User;
use App\Models\WhatsAppAutomationRun;
use App\Models\WhatsAppAutomationWorkflow;
use App\Services\Meta\WhatsAppAutomationRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppAutomationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_flow_dry_run_shows_matched_branch_without_sending_a_message_or_counting_a_live_run(): void
    {
        [, $owner] = $this->tenant('Dry Run Brand', 'dry-run-brand');
        $workflow = $this->workflow($owner, 'Order support', true);
        Http::fake();

        $this->actingAs($owner)->post(route('app.sales.whatsapp-automation.test'), [
            'workflow_id' => $workflow->id,
            'message' => 'My order is delayed',
        ])->assertRedirect()->assertSessionHas('flow_test_result', fn (array $result) =>
            $result['matched'] === true
            && $result['branches'][0]['result'] === 'matched'
            && $result['messages'] === ['We are checking your delayed order.']);

        Http::assertSentCount(0);
        $this->assertSame(0, WhatsAppAutomationRun::withoutGlobalScopes()->count());
    }

    public function test_dry_run_shows_the_else_branch_for_a_nonmatching_condition(): void
    {
        [, $owner] = $this->tenant('Else Branch Brand', 'else-branch-brand');
        $workflow = $this->workflow($owner, 'Order support', true);
        Http::fake();

        $this->actingAs($owner)->post(route('app.sales.whatsapp-automation.test'), [
            'workflow_id' => $workflow->id,
            'message' => 'Where is my order?',
        ])->assertRedirect()->assertSessionHas('flow_test_result', fn (array $result) =>
            $result['matched'] === true
            && $result['branches'][0]['result'] === 'not matched'
            && $result['messages'] === ['Please share your order number.']);

        Http::assertSentCount(0);
    }

    public function test_live_runner_sends_only_the_selected_conditional_branch(): void
    {
        [$organization, $owner] = $this->tenant('Live Branch Brand', 'live-branch-brand');
        $workflow = $this->workflow($owner, 'Order support', true);
        $connection = MetaWhatsAppConnection::create([
            'organization_id' => $organization->id,
            'access_token' => 'meta-test-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'display_phone_number' => '+91 12345 67890',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$owner->id],
            'is_enabled' => true,
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.flow-reply']]], 200)]);

        $status = app(WhatsAppAutomationRunner::class)->handle($connection, [
            'from' => '919000000100',
            'id' => 'wamid.flow-inbound',
            'type' => 'text',
            'text' => ['body' => 'The order is delayed'],
        ]);

        $this->assertSame('sent', $status);
        $this->assertSame('sent', WhatsAppAutomationRun::where('meta_message_id', 'wamid.flow-inbound')->value('status'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['to'] === '919000000100'
            && $request['text']['body'] === 'We are checking your delayed order.');
    }

    public function test_failed_delivery_is_recorded_for_the_run_report(): void
    {
        [$organization, $owner] = $this->tenant('Failed Delivery Brand', 'failed-delivery-brand');
        $this->workflow($owner, 'Order support', true);
        $connection = MetaWhatsAppConnection::create([
            'organization_id' => $organization->id,
            'access_token' => 'meta-test-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'display_phone_number' => '+91 12345 67890',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$owner->id],
            'is_enabled' => true,
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Temporary provider error']], 500)]);

        $status = app(WhatsAppAutomationRunner::class)->handle($connection, [
            'from' => '919000000101',
            'id' => 'wamid.flow-failed',
            'type' => 'text',
            'text' => ['body' => 'The order is delayed'],
        ]);

        $this->assertSame('failed', $status);
        $this->assertSame('failed', WhatsAppAutomationRun::where('meta_message_id', 'wamid.flow-failed')->value('status'));
        $this->assertSame('Temporary provider error', WhatsAppAutomationRun::where('meta_message_id', 'wamid.flow-failed')->value('error_message'));
    }

    public function test_run_report_exposes_unanswered_and_failure_metrics(): void
    {
        [$organization, $owner] = $this->tenant('Run Report Brand', 'run-report-brand');
        foreach (['sent', 'failed', 'unanswered'] as $status) {
            WhatsAppAutomationRun::withoutGlobalScopes()->create([
                'organization_id' => $organization->id,
                'meta_message_id' => 'wamid.report-'.$status,
                'recipient_phone' => '919000000102',
                'trigger_text' => 'Sample customer question',
                'status' => $status,
                'completed_at' => now(),
            ]);
        }

        $this->actingAs($owner)->get(route('app.sales.whatsapp-automation'))
            ->assertOk()->assertSee('Replies sent')->assertSee('Failed runs')->assertSee('Unanswered / handoff')
            ->assertSee('Unanswered')->assertSee('Failed');
    }

    public function test_tenant_cannot_dry_run_another_organizations_workflow(): void
    {
        [, $owner] = $this->tenant('Own Dry Run', 'own-dry-run');
        [$otherOrganization, $otherOwner] = $this->tenant('Foreign Dry Run', 'foreign-dry-run');
        $foreignWorkflow = $this->workflow($otherOwner, 'Private flow', true);

        $this->actingAs($owner)->post(route('app.sales.whatsapp-automation.test'), [
            'workflow_id' => $foreignWorkflow->id,
            'message' => 'delayed order',
        ])->assertNotFound();

        $this->assertSame($otherOrganization->id, $foreignWorkflow->organization_id);
    }

    private function workflow(User $owner, string $name, bool $enabled): WhatsAppAutomationWorkflow
    {
        return WhatsAppAutomationWorkflow::withoutGlobalScopes()->create([
            'organization_id' => $owner->organization_id,
            'created_by' => $owner->id,
            'name' => $name,
            'is_enabled' => $enabled,
            'definition' => [
                ['id' => 'trigger-1', 'type' => 'trigger', 'keyword' => 'order'],
                [
                    'id' => 'condition-1', 'type' => 'condition', 'condition' => 'delayed',
                    'true_text' => 'We are checking your delayed order.',
                    'false_text' => 'Please share your order number.',
                ],
            ],
        ]);
    }

    private function tenant(string $name, string $slug): array
    {
        $organization = Organization::withoutGlobalScopes()->create([
            'name' => $name,
            'slug' => $slug,
            'plan_code' => 'growth',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);
        $owner = User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Workflow Owner',
            'email' => $slug.'@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);
        return [$organization, $owner];
    }
}
