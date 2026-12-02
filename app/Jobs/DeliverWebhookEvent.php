<?php

namespace App\Jobs;

use App\Models\SystemJobMonitor;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

/**
 * Deliver a platform event to every subscribed tenant webhook endpoint,
 * signed with the endpoint secret (HMAC-SHA256).
 */
class DeliverWebhookEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $backoff = 60;

    public function __construct(
        public readonly int $webhookEventId,
        public readonly string $event,
        public readonly array $payload,
    ) {}

    public function handle(): void
    {
        $event = WebhookEvent::find($this->webhookEventId);
        $monitor = SystemJobMonitor::begin(self::class, $this->payload['organization_id'] ?? null);

        try {
            $endpoints = WebhookEndpoint::withoutGlobalScopes()
                ->where('organization_id', $this->payload['organization_id'] ?? 0)
                ->where('is_active', true)
                ->get()
                ->filter(fn (WebhookEndpoint $e) => in_array($this->event, $e->events ?? [], true) || in_array('*', $e->events ?? [], true));

            $body = json_encode([
                'event' => $this->event,
                'data' => $this->payload,
                'sent_at' => now()->toIso8601String(),
            ]);

            foreach ($endpoints as $endpoint) {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'X-QcomOS-Event' => $this->event,
                        'X-QcomOS-Signature' => hash_hmac('sha256', $body, $endpoint->secret),
                    ])
                    ->withBody($body, 'application/json')
                    ->post($endpoint->url);

                if ($response->successful()) {
                    $endpoint->forceFill(['last_delivered_at' => now()])->saveQuietly();
                } else {
                    throw new \RuntimeException('Webhook delivery failed: HTTP '.$response->status().' to '.$endpoint->url);
                }
            }

            $event?->markProcessed();
            $monitor->complete();
        } catch (\Throwable $e) {
            $event?->markFailed($e->getMessage());
            $monitor->fail($e->getMessage());
            throw $e;
        }
    }
}
