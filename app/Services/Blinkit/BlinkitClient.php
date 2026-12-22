<?php

namespace App\Services\Blinkit;

use App\Models\PlatformConnection;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Blinkit Baelish External API v1.0.0 client.
 *
 * Safety contract (from the official reference, Nov 2026):
 *  - x-api-key on every request; never send advertiser_id.
 *  - 200 requests / clock minute / API key / method+path.
 *  - Dates are MM/DD/YYYY (IST).
 *  - Bulk writes are 1..10 rows; 200 means saved, not targeting-ready.
 *  - Never auto-retry writes. After 5xx/timeout, verify state with search/detail.
 *  - Retry reads with backoff only.
 *  - 409 means background work in progress: Retry-After: 5.
 *  - 429 / 503 may include Retry-After.
 */
class BlinkitClient
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;
    private BlinkitRateLimiter $limiter;
    private ?int $lastHttpStatus = null;

    public function __construct(private readonly PlatformConnection $connection)
    {
        $key = $connection->apiKey();
        if (! $key) {
            throw new BlinkitApiException('Blinkit connection has no API key configured.', 401);
        }

        $this->apiKey = $key;
        // Sandbox base URL is the default; production base URLs are issued per
        // brand during Blinkit onboarding and stored on the connection row.
        $this->baseUrl = rtrim(
            $connection->base_url ?: config('qcomos.blinkit.sandbox_base'),
            '/'
        );
        $this->timeout = (int) config('qcomos.blinkit.timeout', 30);
        $this->limiter = new BlinkitRateLimiter((int) config('qcomos.blinkit.rate_limit_per_minute', 200));
    }

    public static function for(PlatformConnection $connection): self
    {
        return new self($connection);
    }

    /* -------------------- public endpoint surface -------------------- */

    /**
     * Lightweight read-only probe used when a tenant connects a key.
     * Returns validity plus a couple of account hints for the UI.
     */
    public function validateKey(): array
    {
        try {
            // /config is the least-assumptive authenticated read. Campaign search
            // requires every requested type to be enabled for this advertiser;
            // probing with the global list rejects valid keys for many accounts.
            $config = $this->config();

            return [
                'valid' => true,
                'http_status' => $this->lastHttpStatus,
                'endpoint' => $this->configEndpoint(),
                'remote_name' => $config['brand_name'] ?? $config['account_name'] ?? null,
                'campaign_types' => $config['assets'] ?? [],
            ];
        } catch (BlinkitApiException $e) {
            if ($e->isUnauthorized()) {
                Log::channel('blinkit')->warning('credential probe unauthorized', [
                    'base_host' => parse_url($this->baseUrl, PHP_URL_HOST),
                    'path' => '/config',
                    'status' => 401,
                ]);
                return ['valid' => false, 'http_status' => 401, 'endpoint' => $this->configEndpoint(), 'remote_name' => null, 'campaign_types' => []];
            }

            throw $e;
        }
    }

    public function configEndpoint(): string
    {
        return $this->baseUrl.'/config';
    }

    public function config(): array
    {
        return $this->get('/config');
    }

    public function catalogue(): array
    {
        return $this->get('/advertiser/catalogue');
    }

    public function brands(): array
    {
        return $this->get('/advertiser/brands');
    }

    public function keywordSuggestions(array $productIds, array $cityIds = [], int $page = 1): array
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if (count($productIds) < 1 || count($productIds) > 50) {
            throw new BlinkitApiException('product_ids must contain 1–50 ids.', 400);
        }

        return $this->post('/targeting/suggestions/keywords', array_filter([
            'product_ids' => $productIds,
            'city_ids' => $cityIds ?: null,
            'campaign_type' => 'PRODUCT_LISTING',
            'page_number' => max(1, $page),
        ], fn ($v) => $v !== null));
    }

    public function keywordBidRanges(array $keywords, array $cityIds = [], string $campaignType = 'PRODUCT_LISTING'): array
    {
        $keywords = array_slice(array_values(array_unique($keywords)), 0, 10);
        if (! $keywords) {
            throw new BlinkitApiException('At least one keyword is required.', 400);
        }

        return $this->get('/targeting/suggestions/keywords', array_filter([
            'keywords' => implode(',', $keywords),
            'campaign_type' => $campaignType,
            'city_ids' => $cityIds ? implode(',', $cityIds) : null,
        ], fn ($v) => $v !== null));
    }

    public function recommendationBids(array $productIds, array $cityIds = []): array
    {
        return $this->post('/recommendation/bids', array_filter([
            'product_ids' => array_values(array_unique(array_map('intval', $productIds))),
            'city_ids' => $cityIds ?: null,
            'campaign_type' => 'PRODUCT_RECOMMENDATION',
        ], fn ($v) => $v !== null));
    }

    /**
     * POST /targeting/suggestions/categories — suggested categories for the
     * given products, paged 10 per page (SuggestedTargetingRequest shape).
     */
    public function categorySuggestions(array $productIds, array $cityIds = [], int $page = 1): array
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if (count($productIds) < 1 || count($productIds) > 50) {
            throw new BlinkitApiException('product_ids must contain 1–50 ids.', 400);
        }

        return $this->post('/targeting/suggestions/categories', array_filter([
            'product_ids' => $productIds,
            'city_ids' => $cityIds ?: null,
            'campaign_type' => 'PRODUCT_LISTING',
            'page_number' => max(1, $page),
        ], fn ($v) => $v !== null));
    }

    /**
     * GET /targeting/suggestions/categories — bid ranges, search volume and
     * names for up to 10 category ids you choose. No pagination.
     */
    public function categoryBidRanges(array $categoryIds, array $cityIds = [], string $campaignType = 'PRODUCT_LISTING'): array
    {
        $categoryIds = array_slice(array_values(array_unique(array_map('intval', $categoryIds))), 0, 10);
        if (! $categoryIds) {
            throw new BlinkitApiException('At least one category id is required.', 400);
        }

        return $this->get('/targeting/suggestions/categories', array_filter([
            'category_ids' => implode(',', $categoryIds),
            'campaign_type' => $campaignType,
            'city_ids' => $cityIds ? implode(',', $cityIds) : null,
        ], fn ($v) => $v !== null));
    }

    public function visualAttributes(string $campaignType, array $query = []): array
    {
        return $this->get('/targeting/visual/attributes', array_merge(['campaign_type' => $campaignType], $query), rawEnvelope: true);
    }

    public function budgetSuggestion(array $payload): array
    {
        return $this->post('/targeting/suggestions/budget', $payload);
    }

    public function retargetingOptions(string $period = 'PERIOD_3M'): array
    {
        return $this->get('/targeting/visual/retargeting-options', ['period' => $period]);
    }

    public function keyterms(int $page = 1): array
    {
        return $this->get('/targeting/keyterms', ['page_number' => max(1, $page)]);
    }

    public function keytermRelevance(array $keytermProducts): array
    {
        if (count($keytermProducts) < 1 || count($keytermProducts) > 10) {
            throw new BlinkitApiException('keyterm_products must contain 1–10 items.', 400);
        }
        return $this->post('/targeting/keyterms/relevance', ['keyterm_products' => $keytermProducts]);
    }

    public function searchCampaigns(array $body): array
    {
        if (empty($body['campaign_types'])) {
            throw new BlinkitApiException('campaign_types must be a non-empty list. Sending [] means every enabled type and can fail on unsupported types.', 400);
        }
        $body['page_number'] = max(1, (int) ($body['page_number'] ?? 1));

        return $this->post('/campaigns/search', $body, allowNoContent: true);
    }

    public function campaign(int $campaignId, string $fromDate, string $toDate, int $targetingPage = 1): ?array
    {
        return $this->get('/campaigns/'.$campaignId, [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'targeting_page_number' => max(1, $targetingPage),
        ], allowNoContent: true);
    }

    public function createCampaigns(array $rows): array
    {
        $this->assertBatch($rows);

        return $this->write('POST', '/campaigns', ['campaigns_data' => array_values($rows)]);
    }

    public function updateCampaigns(array $rows): array
    {
        $this->assertBatch($rows);

        $ids = [];
        foreach ($rows as $index => $row) {
            $id = $row['campaign_id'] ?? null;
            if (! $id) {
                throw new BlinkitApiException('Every PATCH row must include campaign_id.', 400);
            }
            if (isset($ids[$id])) {
                throw new BlinkitApiException("Duplicate campaign id {$id} in PATCH payload. Repeated ids fail the request.", 400);
            }
            $ids[$id] = true;
            unset($rows[$index]['campaign_start'], $rows[$index]['asset_type']);
        }

        return $this->write('PATCH', '/campaigns', ['campaigns_data' => array_values($rows)]);
    }

    public function stopCampaigns(array $campaignIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $campaignIds)));
        if (count($ids) < 1 || count($ids) > 10) {
            throw new BlinkitApiException('campaign_ids must contain 1–10 unique ids.', 400);
        }

        return $this->write('POST', '/campaigns/stop', ['campaign_ids' => $ids]);
    }

    public function mtdReport(string $reportDate): ?string
    {
        // Unlike the other read endpoints, data here is a signed URL string (or
        // null when today's report is not published), not an object/array.
        $reportUrl = $this->get('/campaigns/mtd-report', ['report_date' => $reportDate], allowNoContent: true);

        return is_string($reportUrl) ? $reportUrl : null;
    }

    public function uploadAsset(string $absolutePath, string $filename):
    array {
        $this->limiter->waitForSlot($this->apiKey, 'POST', '/assets');

        $response = Http::timeout($this->timeout)
            ->withHeaders(['x-api-key' => $this->apiKey, 'Accept' => 'application/json'])
            ->attach('image', file_get_contents($absolutePath), $filename)
            ->post($this->baseUrl.'/assets');

        return $this->handleWriteResponse($response, '/assets');
    }

    public function brandPages(): array
    {
        return $this->get('/brand-pages');
    }

    public function brandPage(int $id): array
    {
        return $this->get('/brand-pages/'.$id);
    }

    public function createBrandPage(array $payload): array
    {
        $hasProducts = ! empty($payload['product_ids']);
        $hasFilters = ! empty($payload['filters']);
        if ($hasProducts === $hasFilters) {
            throw new BlinkitApiException('Send exactly one of product_ids or filters.', 400);
        }
        if ($hasFilters && count($payload['filters']) !== 1) {
            throw new BlinkitApiException('A dynamic collection must have exactly one filter.', 400);
        }

        return $this->write('POST', '/brand-pages', $payload);
    }

    /* -------------------- internals -------------------- */

    private function assertBatch(array $rows): void
    {
        $max = (int) config('qcomos.blinkit.max_batch', 10);
        if (count($rows) < 1 || count($rows) > $max) {
            throw new BlinkitApiException("campaigns_data must contain between 1 and {$max} campaigns.", 400);
        }
    }

    private function request(): PendingRequest
    {
        return Http::timeout($this->timeout)
            ->withHeaders([
                // Blinkit's gateway contract requires this header on every request.
                'x-api-key' => trim($this->apiKey),
                'Accept' => 'application/json',
            ]);
    }

    private function get(string $path, array $query = [], bool $allowNoContent = false, bool $rawEnvelope = false, int $attempt = 1): mixed
    {
        $this->limiter->waitForSlot($this->apiKey, 'GET', $path);

        $response = $this->request()->get($this->baseUrl.$path, $query);
        $status = $response->status();
        $this->lastHttpStatus = $status;

        if ($status === 204) {
            return $allowNoContent ? ['data' => null, 'pagination' => null] : [];
        }

        if ($response->successful()) {
            $json = $response->json();
            if ($rawEnvelope && isset($json['status'])) {
                return $json['data'] ?? [];
            }
            return $json['data'] ?? [];
        }

        if ($this->shouldRetryRead($status) && $attempt <= 4) {
            $this->backoff($attempt, $response->header('Retry-After'));
            return $this->get($path, $query, $allowNoContent, $rawEnvelope, $attempt + 1);
        }

        throw $this->exceptionFrom($response, 'GET', $path, false);
    }

    private function post(string $path, array $body, bool $allowNoContent = false, int $attempt = 1): array
    {
        // Suggestion POSTs are reads; they are safe to retry.
        $this->limiter->waitForSlot($this->apiKey, 'POST', $path);

        $response = $this->request()->asJson()->post($this->baseUrl.$path, $body);
        $status = $response->status();

        if ($status === 204) {
            return $allowNoContent ? ['data' => null, 'pagination' => null] : [];
        }

        if ($response->successful()) {
            return $response->json()['data'] ?? [];
        }

        if ($this->shouldRetryRead($status) && $attempt <= 4) {
            $this->backoff($attempt, $response->header('Retry-After'));
            return $this->post($path, $body, $allowNoContent, $attempt + 1);
        }

        throw $this->exceptionFrom($response, 'POST', $path, false);
    }

    private function write(string $method, string $path, array $body): array
    {
        $this->limiter->waitForSlot($this->apiKey, $method, $path);

        try {
            $response = $this->request()->asJson()->send($method, $this->baseUrl.$path, ['json' => $body]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Unknown outcome: do NOT retry; caller must verify.
            throw new BlinkitWriteException(
                'Connection failed during write. The write may have been saved. Verify before retrying: '.$e->getMessage(),
                0,
                null,
                null,
                true
            );
        }

        if ($response->serverError() || $response->status() === 504) {
            throw new BlinkitWriteException(
                'Write returned '.$response->status().'. It may have been saved in full or in part. Verify before retrying.',
                $response->status(),
                $response->json()['data'] ?? null,
                null,
                true
            );
        }

        return $this->handleWriteResponse($response, $path);
    }

    private function handleWriteResponse(\Illuminate\Http\Client\Response $response, string $path): array
    {
        $status = $response->status();
        $json = $response->json() ?? [];

        if ($response->successful()) {
            Log::channel('blinkit')->info('write ok', ['path' => $path, 'status' => $status]);
            return $json['data'] ?? [];
        }

        $data = $json['data'] ?? null;
        $message = $json['message'] ?? 'Blinkit request failed.';
        if (is_array($message)) {
            $message = implode(' | ', $message);
        }

        throw new BlinkitWriteException(
            (string) $message,
            $status,
            is_array($data) ? $data : null,
            $response->header('Retry-After') ? (int) $response->header('Retry-After') : null,
            false,
            is_array($data) ? $this->extractRowErrors($data) : [],
            is_array($data) && isset($data['campaign_ids']) ? (array) $data['campaign_ids'] : [],
        );
    }

    private function extractRowErrors(array $data): array
    {
        unset($data['campaign_ids']);
        return $data;
    }

    private function shouldRetryRead(int $status): bool
    {
        return in_array($status, [429, 500, 502, 503, 504], true);
    }

    private function backoff(int $attempt, ?string $retryAfter):
    void {
        $seconds = $retryAfter !== null ? max(1, (int) $retryAfter) : min(30, 2 ** ($attempt - 1));
        sleep($seconds);
    }

    private function exceptionFrom(\Illuminate\Http\Client\Response $response, string $method, string $path, bool $write):
    BlinkitApiException {
        $json = $response->json() ?? [];
        $message = $json['message'] ?? ('Blinkit '.$method.' '.$path.' failed with HTTP '.$response->status());
        if (is_array($message)) {
            $message = implode(' | ', $message);
        }
        $data = isset($json['data']) && is_array($json['data']) ? $json['data'] : null;
        $retryAfter = $response->header('Retry-After') ? (int) $response->header('Retry-After') : null;

        Log::channel('blinkit')->warning('api error', [
            'method' => $method,
            'path' => $path,
            'status' => $response->status(),
            'message' => $message,
        ]);

        return $write
            ? new BlinkitWriteException((string) $message, $response->status(), $data, $retryAfter)
            : new BlinkitApiException((string) $message, $response->status(), $data, $retryAfter);
    }
}
