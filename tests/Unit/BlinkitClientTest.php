<?php

namespace Tests\Unit;

use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\Workspace;
use App\Services\Blinkit\BlinkitApiException;
use App\Services\Blinkit\BlinkitClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlinkitClientTest extends TestCase
{
    use RefreshDatabase;

    private function connection(): PlatformConnection
    {
        $org = Organization::withoutGlobalScopes()->create([
            'name' => 'Blinkit Co', 'slug' => 'blinkit-co', 'plan_code' => 'growth', 'status' => 'active',
        ]);
        $workspace = Workspace::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'name' => 'Main', 'slug' => 'blinkit-main', 'initials' => 'BC',
        ]);

        $connection = PlatformConnection::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'workspace_id' => $workspace->id,
            'platform' => 'blinkit',
            'environment' => 'sandbox',
            'status' => 'connected',
        ]);
        $connection->setApiKey('test-api-key-1234');
        $connection->save();

        return $connection;
    }

    public function test_api_key_is_encrypted_at_rest(): void
    {
        $connection = $this->connection();

        $this->assertNotSame('test-api-key-1234', $connection->api_key_encrypted);
        $this->assertSame('1234', $connection->api_key_last4);
        $this->assertSame('test-api-key-1234', $connection->apiKey());
    }

    public function test_disabled_advertiser_campaign_type_error_is_recognized(): void
    {
        $exception = new BlinkitApiException("['BANNER_LISTING'] are not enabled for given advertiser", 400);

        $this->assertTrue($exception->isCampaignTypeNotEnabled());
        $this->assertFalse((new BlinkitApiException('Invalid date range', 400))->isCampaignTypeNotEnabled());
    }

    public function test_search_campaigns_rejects_empty_campaign_types(): void
    {
        Http::fake();

        $client = BlinkitClient::for($this->connection());

        $this->expectException(BlinkitApiException::class);
        $client->searchCampaigns(['campaign_types' => []]);
    }

    public function test_create_campaigns_enforces_batch_limits(): void
    {
        Http::fake();

        $client = BlinkitClient::for($this->connection());

        $this->expectException(BlinkitApiException::class);
        $client->createCampaigns([]); // 0 rows
    }

    public function test_create_campaigns_rejects_more_than_ten(): void
    {
        Http::fake();

        $client = BlinkitClient::for($this->connection());

        $this->expectException(BlinkitApiException::class);
        $client->createCampaigns(array_fill(0, 11, ['campaign_name' => 'x']));
    }

    public function test_search_campaigns_sends_api_key_header_and_parses_envelope(): void
    {
        Http::fake([
            '*' => Http::response([
                'data' => [
                    'campaigns' => [['campaign_id' => 42, 'campaign_name' => 'Test']],
                    'pagination' => ['has_more_entities' => false],
                ],
            ], 200),
        ]);

        $result = BlinkitClient::for($this->connection())->searchCampaigns([
            'from_date' => '11/01/2026',
            'to_date' => '11/30/2026',
            'campaign_types' => ['PRODUCT_LISTING'],
            'status' => ['ACTIVE'],
            'page_number' => 1,
        ]);

        $this->assertSame(42, $result['campaigns'][0]['campaign_id']);

        Http::assertSent(fn ($request) => $request->hasHeader('x-api-key', 'test-api-key-1234'));
    }

    public function test_unauthorized_marks_key_invalid(): void
    {
        Http::fake(['*' => Http::response(['message' => 'invalid key'], 401)]);

        $result = BlinkitClient::for($this->connection())->validateKey();

        $this->assertFalse($result['valid']);
    }

    public function test_validate_key_uses_config_without_searching_disabled_campaign_types(): void
    {
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'data' => ['assets' => ['PRODUCT_LISTING'], 'cities' => []],
            ], 200),
        ]);

        $result = BlinkitClient::for($this->connection())->validateKey();

        $this->assertTrue($result['valid']);
        $this->assertSame(['PRODUCT_LISTING'], $result['campaign_types']);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && str_ends_with($request->url(), '/config')
            && $request->hasHeader('x-api-key', 'test-api-key-1234')
            && $request->hasHeader('Accept', 'application/json'));
    }

    public function test_update_campaigns_removes_create_only_fields_before_patch(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'data' => [991]], 200)]);

        BlinkitClient::for($this->connection())->updateCampaigns([[
            'campaign_id' => 991,
            'asset_type' => 'PRODUCT_LISTING',
            'campaign_start' => '12/10/2026',
            'campaign_name' => 'Updated campaign',
        ]]);

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && ! array_key_exists('asset_type', $request->data()['campaigns_data'][0])
            && ! array_key_exists('campaign_start', $request->data()['campaigns_data'][0]));
    }

    public function test_mtd_report_returns_the_signed_url_from_the_data_envelope(): void
    {
        $url = 'https://reports.blinkit.com/report.xlsx?X-Amz-Signature=redacted';
        Http::fake(['*' => Http::response(['success' => true, 'data' => $url], 200)]);

        $result = BlinkitClient::for($this->connection())->mtdReport('12/01/2026');

        $this->assertSame($url, $result);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/campaigns/mtd-report?report_date=12%2F01%2F2026'));
    }

    public function test_brand_page_requires_exactly_one_targeting_mode(): void
    {
        Http::fake();
        $client = BlinkitClient::for($this->connection());

        $this->expectException(BlinkitApiException::class);
        $client->createBrandPage(['product_ids' => [1], 'filters' => [['brand' => 'x']]]);
    }

    public function test_category_suggestions_enforces_product_limits(): void
    {
        Http::fake();
        $client = BlinkitClient::for($this->connection());

        $this->expectException(BlinkitApiException::class);
        $client->categorySuggestions([]);
    }

    public function test_category_bid_ranges_sends_ids_and_campaign_type(): void
    {
        Http::fake(['*' => Http::response(['data' => ['categories' => [['category_id' => 1014]]]], 200)]);

        $result = BlinkitClient::for($this->connection())->categoryBidRanges([1014, 1001], [1, 3]);

        $this->assertSame(1014, $result['categories'][0]['category_id']);
        Http::assertSent(fn ($request) =>
            str_contains($request->url(), 'category_ids=1014%2C1001')
            && str_contains($request->url(), 'campaign_type=PRODUCT_LISTING')
            && str_contains($request->url(), 'city_ids=1%2C3')
        );
    }

    public function test_category_bid_ranges_capped_at_ten_ids(): void
    {
        Http::fake(['*' => Http::response(['data' => ['categories' => []]], 200)]);

        BlinkitClient::for($this->connection())->categoryBidRanges(range(1, 15));

        Http::assertSent(fn ($request) => substr_count($request->url(), '%2C') === 9);
    }
}
