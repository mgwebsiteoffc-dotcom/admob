<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventorySnapshot;
use App\Models\MetaWhatsAppConnection;
use App\Models\MetaWhatsAppInboundEvent;
use App\Models\Organization;
use App\Models\SalesRecord;
use App\Models\User;
use App\Services\Meta\MetaWhatsAppClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class MetaWhatsAppWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $mode = $request->query('hub.mode', $request->query('hub_mode'));
        $verifyToken = $request->query('hub.verify_token', $request->query('hub_verify_token'));
        $challenge = $request->query('hub.challenge', $request->query('hub_challenge'));
        $expectedToken = (string) config('services.meta.whatsapp_verify_token');

        if ($expectedToken === '' || $mode !== 'subscribe' || ! is_string($verifyToken)
            || ! hash_equals($expectedToken, $verifyToken) || ! is_string($challenge)) {
            return response('Forbidden', 403);
        }

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request)
    {
        $appSecret = (string) config('services.meta.whatsapp_app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        if ($appSecret === '') {
            return response()->json(['error' => 'Webhook verification is not configured.'], 503);
        }

        $expectedSignature = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);
        if ($signature === '' || ! hash_equals($expectedSignature, $signature)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || ($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return response()->json(['error' => 'Invalid webhook payload.'], 400);
        }

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                $phoneNumberId = (string) data_get($value, 'metadata.phone_number_id', '');
                if ($phoneNumberId === '') {
                    continue;
                }

                $connection = MetaWhatsAppConnection::withoutGlobalScopes()->where('phone_number_id', $phoneNumberId)
                    ->where('is_enabled', true)
                    ->first();
                if (! $connection) {
                    continue;
                }

                foreach ($value['messages'] ?? [] as $message) {
                    $this->processMessage($connection, $message);
                }
            }
        }

        return response()->json(['status' => 'received'], 200);
    }

    private function processMessage(MetaWhatsAppConnection $connection, array $message): void
    {
        $messageId = (string) ($message['id'] ?? '');
        $senderPhone = preg_replace('/\D+/', '', (string) ($message['from'] ?? ''));
        if ($messageId === '' || $senderPhone === '') {
            return;
        }

        $created = DB::table('meta_whatsapp_inbound_events')->insertOrIgnore([
            'meta_whatsapp_connection_id' => $connection->id,
            'organization_id' => $connection->organization_id,
            'meta_message_id' => $messageId,
            'from_phone' => $senderPhone,
            'message_type' => (string) ($message['type'] ?? 'unknown'),
            'status' => 'received',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $event = MetaWhatsAppInboundEvent::withoutGlobalScopes()->where('meta_message_id', $messageId)->first();
        if (! $created) {
            if (! $event || $event->status !== 'failed') {
                return; // Successful and ignored Meta retries are idempotent.
            }
            $event->forceFill(['status' => 'received', 'handled_at' => null, 'last_error' => null])->save();
        }

        $organization = Organization::withoutGlobalScopes()->find($connection->organization_id);
        if (! $event || ! $organization) {
            return;
        }

        $recipientIds = collect($connection->recipient_user_ids ?? [])->map(fn ($id) => (int) $id)->all();
        $sender = User::withoutGlobalScopes()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->whereIn('id', $recipientIds)
            ->get()
            ->first(fn (User $user) => preg_replace('/\D+/', '', (string) $user->phone) === $senderPhone);

        if (! $sender) {
            $automationStatus = app(\App\Services\Meta\WhatsAppAutomationRunner::class)->handle($connection, $message);
            if ($automationStatus === null) {
                $automationStatus = app(\App\Services\Meta\MetaCustomerInventoryResponder::class)->handle($connection, $message);
            }
            if ($automationStatus !== null) {
                $run = \App\Models\WhatsAppAutomationRun::withoutGlobalScopes()->where('meta_message_id', $message['id'] ?? null)->first();
                $event->forceFill([
                    'status' => match ($automationStatus) {
                        'sent' => 'replied',
                        'unanswered' => 'unanswered',
                        default => 'failed',
                    },
                    'handled_at' => now(),
                    'last_error' => $run?->error_message,
                ])->save();
                return;
            }
            $event->forceFill(['status' => 'ignored', 'handled_at' => now()])->save();
            return;
        }

        $event->forceFill(['user_id' => $sender->id])->save();
        $text = (string) data_get($message, 'text.body', '');
        if (strtolower((string) ($message['type'] ?? '')) !== 'text' || trim($text) === '') {
            $text = 'Please send a text question such as “sales yesterday” or “inventory”.';
        } else {
            $text = $this->answerQuestion($text, $organization);
        }

        try {
            (new MetaWhatsAppClient($connection->access_token))->sendText(
                $connection->phone_number_id,
                $senderPhone,
                $text,
            );
            $event->forceFill(['status' => 'replied', 'handled_at' => now(), 'last_error' => null])->save();
        } catch (Throwable $e) {
            report($e);
            $event->forceFill([
                'status' => 'failed',
                'handled_at' => now(),
                'last_error' => mb_substr($e->getMessage(), 0, 1000),
            ])->save();
        }
    }

    private function answerQuestion(string $text, Organization $organization): string
    {
        $timezone = $organization->timezone ?: 'UTC';
        try {
            $localNow = CarbonImmutable::now($timezone);
        } catch (Throwable) {
            $localNow = CarbonImmutable::now('UTC');
        }

        if (preg_match('/\b(inventory|stock|availability)\b/i', $text)) {
            return $this->inventoryAnswer($text, (int) $organization->id);
        }

        if (preg_match('/\b(sales|sale|revenue|sold)\b/i', $text)) {
            $date = $this->requestedSalesDate($text, $localNow);
            $query = SalesRecord::withoutGlobalScopes()
                ->where('organization_id', $organization->id)
                ->whereDate('sale_date', $date->toDateString());
            $rows = (clone $query)->count();
            $value = (float) (clone $query)->sum('sales_value');
            $units = (float) (clone $query)->sum('qty_sold');
            $cities = (clone $query)->distinct()->count('city_name');

            return 'Sales for '.$date->format('d M Y').': ₹'.number_format($value, 2)
                .' across '.$rows.' records; '.$this->formatQuantity($units).' units in '.$cities.' cities.';
        }

        return 'I can answer from saved QcomOS data. Ask “sales yesterday”, “sales today”, “sales YYYY-MM-DD”, or “inventory”.';
    }

    private function requestedSalesDate(string $text, CarbonImmutable $localNow): CarbonImmutable
    {
        if (preg_match('/\b(today|current day)\b/i', $text)) {
            return $localNow->startOfDay();
        }
        if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $text, $match)) {
            try {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $match[1], $localNow->getTimezone());
                if ($date && $date->format('Y-m-d') === $match[1]) {
                    return $date;
                }
            } catch (Throwable) {
                // Use yesterday for an invalid or out-of-range date.
            }
        }

        return $localNow->subDay()->startOfDay();
    }

    private function inventoryAnswer(string $text, int $organizationId): string
    {
        $inventoryDate = InventorySnapshot::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->max('snapshot_date');
        if (! $inventoryDate) {
            return 'There is no saved inventory snapshot yet.';
        }

        $query = InventorySnapshot::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('snapshot_date', $inventoryDate);
        if (preg_match('/\b(?:sku|product)\s+([a-zA-Z0-9_-]+)/i', $text, $match)) {
            $needle = $match[1];
            $query->where(function ($builder) use ($needle) {
                $builder->where('sku_code', 'like', '%'.$needle.'%')
                    ->orWhere('product_name', 'like', '%'.$needle.'%');
            });
            $rows = $query->orderBy('product_name')->limit(8)->get(['sku_code', 'product_name', 'available_qty']);
            if ($rows->isEmpty()) {
                return 'No saved stock was found for “'.$needle.'” in the latest snapshot ('.$inventoryDate.').';
            }

            return $rows->map(fn ($row) => $row->product_name.' ('.$row->sku_code.'): '.$this->formatQuantity((float) $row->available_qty).' units')
                ->take(8)
                ->implode("\n");
        }

        $total = (float) (clone $query)->sum('available_qty');
        $skus = (clone $query)->distinct('sku_code')->count('sku_code');
        return 'Latest inventory ('.$inventoryDate.'): '.$this->formatQuantity($total).' units across '.$skus.' SKUs.';
    }

    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 3, '.', ','), '0'), '.');
    }
}
