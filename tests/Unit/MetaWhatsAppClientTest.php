<?php

namespace Tests\Unit;

use App\Services\Meta\MetaWhatsAppClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaWhatsAppClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.meta.graph_api_version' => 'v25.0']);
    }

    public function test_it_verifies_waba_phone_and_approved_utility_template_and_sends_directly_to_meta(): void
    {
        Http::fake([
            'graph.facebook.com/v25.0/123456789/phone_numbers*' => Http::response([
                'data' => [['id' => '987654321', 'display_phone_number' => '+1 555 0100']],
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
            'graph.facebook.com/v25.0/987654321/messages' => Http::response([
                'messages' => [['id' => 'wamid.test-123']],
            ]),
        ]);

        $client = new MetaWhatsAppClient('meta-test-token');
        $phone = $client->validatePhoneNumber('123456789', '987654321');
        $template = $client->validateDailyTemplate('123456789', 'qcomos_daily_summary', 'en_US');
        $client->subscribeToMessages('123456789');
        $response = $client->sendTemplate('987654321', '919876543210', $template['name'], 'en_US', [
            '01 Dec 2026', '₹1,250.00 across 2 records', '3 units across 1 city', '01 Dec 2026: 8 units',
        ]);

        $this->assertSame('+1 555 0100', $phone['display_phone_number']);
        $this->assertSame('APPROVED', $template['status']);
        $this->assertSame('wamid.test-123', $response['messages'][0]['id']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://graph.facebook.com/v25.0/987654321/messages'
            && $request->hasHeader('Authorization', 'Bearer meta-test-token')
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '919876543210'
            && $request['template']['name'] === 'qcomos_daily_summary'
            && count($request['template']['components'][0]['parameters']) === 4);
    }
}
