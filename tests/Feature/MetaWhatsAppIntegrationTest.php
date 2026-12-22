<?php

namespace Tests\Feature;

use App\Models\MetaWhatsAppConnection;
use App\Models\MetaWhatsAppInboundEvent;
use App\Models\CatalogProduct;
use App\Models\InventorySnapshot;
use App\Models\Organization;
use App\Models\SalesRecord;
use App\Models\User;
use App\Models\WhatsAppAutomationRun;
use App\Models\Workspace;
use App\Services\Meta\MetaCustomerInventoryResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaWhatsAppIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.meta.graph_api_version' => 'v25.0',
            'services.meta.whatsapp_app_secret' => 'test-meta-app-secret',
            'services.meta.whatsapp_verify_token' => 'test-verify-token',
        ]);
    }

    public function test_meta_whatsapp_migration_can_be_retried_after_a_partial_mysql_create(): void
    {
        $migration = require database_path('migrations/2026_12_02_000003_create_meta_whatsapp_tables.php');
        $migration->up();

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('meta_whatsapp_connections'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('meta_whatsapp_daily_deliveries'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('meta_whatsapp_inbound_events'));
        $foreignKeys = collect(\Illuminate\Support\Facades\Schema::getForeignKeys('meta_whatsapp_daily_deliveries'))->pluck('name');
        $this->assertContains('meta_wa_delivery_conn_fk', $foreignKeys);
    }

    public function test_admin_connects_official_meta_waba_and_access_token_is_encrypted(): void
    {
        [$organization, $owner] = $this->tenant('Meta Brand', 'meta-brand');
        $recipient = $this->recipient($organization, 'daily-recipient@example.test', '+919876543210');
        Http::fake([
            'graph.facebook.com/v25.0/123456789/phone_numbers*' => Http::response([
                'data' => [['id' => '987654321', 'display_phone_number' => '+91 98765 43210']],
            ]),
            'graph.facebook.com/v25.0/123456789/message_templates*' => Http::response([
                'data' => [[
                    'name' => 'qcomos_daily_summary',
                    'status' => 'APPROVED',
                    'category' => 'UTILITY',
                    'language' => 'en_US',
                    'components' => [['type' => 'BODY', 'text' => 'Date {{1}}, sales {{2}}, units {{3}}, stock {{4}}']],
                ]],
            ]),
            'graph.facebook.com/v25.0/123456789/subscribed_apps' => Http::response(['success' => true]),
        ]);

        $this->actingAs($owner)->post(route('app.settings.connections.meta-whatsapp'), [
            'access_token' => 'meta-system-user-access-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$recipient->id],
        ])->assertRedirect()->assertSessionHas('status');

        $connection = MetaWhatsAppConnection::withoutGlobalScopes()->firstOrFail();
        $this->assertNotSame('meta-system-user-access-token', $connection->getRawOriginal('access_token'));
        $this->assertSame('meta-system-user-access-token', $connection->access_token);
        $this->assertSame('123456789', $connection->waba_id);
        $this->assertSame('987654321', $connection->phone_number_id);
        $this->assertSame([$recipient->id], $connection->recipient_user_ids);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/subscribed_apps')
            && $request->hasHeader('Authorization', 'Bearer meta-system-user-access-token'));
    }

    public function test_meta_webhook_verification_and_signature_validation(): void
    {
        $this->get('/api/webhooks/meta/whatsapp?hub.mode=subscribe&hub.verify_token=test-verify-token&hub.challenge=abc123')
            ->assertOk()
            ->assertSeeText('abc123');

        $this->call('POST', '/api/webhooks/meta/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        ], '{"object":"whatsapp_business_account","entry":[]}')
            ->assertUnauthorized();
    }

    public function test_signed_inbound_sales_question_only_replies_to_selected_team_member_and_is_idempotent(): void
    {
        [$organization, $owner] = $this->tenant('Inbox Brand', 'inbox-brand');
        $owner->forceFill(['phone' => '+919876543210'])->save();
        $connection = MetaWhatsAppConnection::create([
            'organization_id' => $organization->id,
            'access_token' => 'meta-system-user-access-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'display_phone_number' => '+91 12345 67890',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$owner->id],
            'is_enabled' => true,
        ]);
        SalesRecord::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'sale_date' => '2026-12-01',
            'item_name' => 'Cleanser',
            'city_name' => 'Ghaziabad',
            'qty_sold' => 3,
            'sales_value' => 1250.50,
        ]);
        Http::fake([
            'graph.facebook.com/v25.0/987654321/messages' => Http::response([
                'messages' => [['id' => 'wamid.reply-1']],
            ]),
        ]);
        \Carbon\Carbon::setTestNow('2026-12-02 02:30:00 UTC');
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'metadata' => ['phone_number_id' => '987654321'],
                        'messages' => [[
                            'from' => '919876543210',
                            'id' => 'wamid.inbound-1',
                            'timestamp' => '1796178600',
                            'type' => 'text',
                            'text' => ['body' => 'sales yesterday'],
                        ]],
                    ],
                ]],
            ]],
        ];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'test-meta-app-secret');

        try {
            for ($i = 0; $i < 2; $i++) {
                $this->call('POST', '/api/webhooks/meta/whatsapp', [], [], [], [
                    'CONTENT_TYPE' => 'application/json',
                    'HTTP_X_HUB_SIGNATURE_256' => $signature,
                ], $body)->assertOk();
            }
        } finally {
            \Carbon\Carbon::setTestNow();
        }

        $event = MetaWhatsAppInboundEvent::where('meta_message_id', 'wamid.inbound-1')->firstOrFail();
        $this->assertSame('replied', $event->status);
        $this->assertSame($owner->id, $event->user_id);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v25.0/987654321/messages'
            && $request['to'] === '919876543210'
            && $request['type'] === 'text'
            && str_contains($request['text']['body'], '₹1,250.50'));
    }

    public function test_customer_price_answer_uses_only_active_catalog_price_and_keeps_internal_metrics_private(): void
    {
        [$organization, $owner] = $this->tenant('Catalog Brand', 'catalog-brand');
        $workspace = Workspace::create([
            'organization_id' => $organization->id,
            'name' => 'Primary Brand',
            'slug' => 'primary-brand',
        ]);
        CatalogProduct::create([
            'organization_id' => $organization->id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'external_id' => 501,
            'name' => 'Rose Face Wash',
            'price' => 249.00,
            'cogs' => 37.00,
            'margin_pct' => 85.14,
            'is_active' => true,
        ]);
        $connection = MetaWhatsAppConnection::create([
            'organization_id' => $organization->id,
            'access_token' => 'meta-system-user-access-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'display_phone_number' => '+91 12345 67890',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$owner->id],
            'is_enabled' => true,
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.reply-price']]], 200)]);

        $status = app(MetaCustomerInventoryResponder::class)->handle($connection, [
            'from' => '919000000001',
            'id' => 'wamid.customer-price',
            'type' => 'text',
            'text' => ['body' => 'How much is Rose Face Wash?'],
        ]);

        $this->assertSame('sent', $status);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['to'] === '919000000001'
            && str_contains($request['text']['body'], '₹249.00')
            && ! str_contains($request['text']['body'], '37.00')
            && ! str_contains($request['text']['body'], '85.14')
            && ! str_contains(mb_strtolower($request['text']['body']), 'sales')
            && ! str_contains(mb_strtolower($request['text']['body']), 'revenue'));
    }

    public function test_unanswered_customer_question_is_routed_to_selected_team_and_marked_for_follow_up(): void
    {
        [$organization, $owner] = $this->tenant('Handoff Brand', 'handoff-brand');
        $owner->forceFill(['phone' => '+919111111111'])->save();
        $connection = MetaWhatsAppConnection::create([
            'organization_id' => $organization->id,
            'access_token' => 'meta-system-user-access-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'display_phone_number' => '+91 12345 67890',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$owner->id],
            'is_enabled' => true,
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.reply-handoff']]], 200)]);

        $status = app(MetaCustomerInventoryResponder::class)->handle($connection, [
            'from' => '919000000002',
            'id' => 'wamid.customer-handoff',
            'type' => 'text',
            'text' => ['body' => 'Please help with my custom request'],
        ]);

        $this->assertSame('unanswered', $status);
        $this->assertSame('unanswered', WhatsAppAutomationRun::where('meta_message_id', 'wamid.customer-handoff')->value('status'));
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['to'] === '919111111111'
            && str_contains($request['text']['body'], 'Please help with my custom request'));
        Http::assertSent(fn ($request) => $request['to'] === '919000000002'
            && str_contains($request['text']['body'], 'passed your question to our store team'));
    }

    public function test_customer_availability_answer_uses_latest_snapshot_and_hindi_reply(): void
    {
        [$organization, $owner] = $this->tenant('Hindi Brand', 'hindi-brand');
        $connection = MetaWhatsAppConnection::create([
            'organization_id' => $organization->id,
            'access_token' => 'meta-system-user-access-token',
            'waba_id' => '123456789',
            'phone_number_id' => '987654321',
            'display_phone_number' => '+91 12345 67890',
            'template_name' => 'qcomos_daily_summary',
            'template_language' => 'en_US',
            'recipient_user_ids' => [$owner->id],
            'is_enabled' => true,
        ]);
        InventorySnapshot::create([
            'organization_id' => $organization->id,
            'snapshot_date' => '2026-12-01', 'sku_code' => 'RF-1', 'product_name' => 'Rose Face Wash',
            'city_name' => 'Ghaziabad', 'available_qty' => 12,
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.reply-stock']]], 200)]);

        $status = app(MetaCustomerInventoryResponder::class)->handle($connection, [
            'from' => '919000000003', 'id' => 'wamid.customer-stock', 'type' => 'text',
            'text' => ['body' => 'Rose Face Wash ka stock hai kya?'],
        ]);

        $this->assertSame('sent', $status);
        Http::assertSent(fn ($request) => $request['to'] === '919000000003'
            && str_contains($request['text']['body'], 'Rose Face Wash')
            && str_contains($request['text']['body'], '12 यूनिट'));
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
        $owner = $this->recipient($organization, $slug.'@example.test', '+919876543210', 'owner');
        return [$organization, $owner];
    }

    private function recipient(Organization $organization, string $email, string $phone, string $role = 'analyst'): User
    {
        return User::withoutGlobalScopes()->create([
            'organization_id' => $organization->id,
            'name' => 'Team Member',
            'email' => $email,
            'phone' => $phone,
            'password' => bcrypt('Password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
