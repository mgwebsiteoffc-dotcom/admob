<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives Blinkit adservice webhooks. Events are stored verbatim first,
 * then processed — a bad payload can never be lost.
 */
class BlinkitWebhookController extends Controller
{
    public function receive(Request $request): JsonResponse
    {
        $payload = $request->all();

        $event = WebhookEvent::create([
            'organization_id' => null, // resolved during processing
            'source' => 'blinkit',
            'event_type' => $payload['event_type'] ?? $payload['type'] ?? null,
            'status' => 'received',
            'payload' => $payload,
        ]);

        // Campaign-state notifications are picked up by the next scheduled
        // sync; we only acknowledge receipt here.
        $event->markProcessed();

        return response()->json(['received' => true, 'id' => $event->id], 202);
    }
}
