<?php

namespace App\Services\Meta;

use App\Models\CatalogProduct;
use App\Models\InventorySnapshot;
use App\Models\MetaWhatsAppConnection;
use App\Models\User;
use App\Models\WhatsAppAutomationRun;
use Throwable;

/** Responds to customers using only active catalog prices and latest saved availability. */
class MetaCustomerInventoryResponder
{
    public function handle(MetaWhatsAppConnection $connection, array $message): ?string
    {
        $text = trim((string) data_get($message, 'text.body', ''));
        if ($text === '') return null;

        $phone = preg_replace('/\D+/', '', (string) ($message['from'] ?? ''));
        $messageId = (string) ($message['id'] ?? '');
        $run = WhatsAppAutomationRun::withoutGlobalScopes()->firstOrNew(['meta_message_id' => $messageId]);
        if ($run->exists && in_array($run->status, ['sent', 'unanswered'], true)) return 'sent';
        $run->forceFill([
            'organization_id' => $connection->organization_id,
            'workflow_id' => null,
            'meta_message_id' => $messageId,
            'recipient_phone' => $phone,
            'trigger_text' => mb_substr($text, 0, 1000),
            'status' => 'running',
            'error_message' => null,
        ])->save();

        try {
            $interpretation = app(CustomerMessageInterpreter::class)->interpret($text);
            [$answer, $needsHandoff] = $this->answer($interpretation, $text, (int) $connection->organization_id);
            $handoffDelivered = false;
            if ($needsHandoff) {
                $handoffDelivered = $this->notifyTeam($connection, $phone, $text, $interpretation['language'] ?? 'en');
                if ($handoffDelivered) {
                    $answer = $this->handoffReply($interpretation['language'] ?? 'en', true);
                } else {
                    $answer = $this->handoffReply($interpretation['language'] ?? 'en', false);
                }
            }

            (new MetaWhatsAppClient($connection->access_token))->sendText($connection->phone_number_id, $phone, $answer);
            $status = $needsHandoff ? 'unanswered' : 'sent';
            $run->update([
                'status' => $status,
                'error_message' => $needsHandoff && ! $handoffDelivered ? 'No selected support recipient could be notified; customer was asked to contact the store team.' : null,
                'completed_at' => now(),
            ]);
            return $status;
        } catch (Throwable $e) {
            report($e);
            $run->update(['status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 1000), 'completed_at' => now()]);
            return 'failed';
        }
    }

    /** @return array{0:string,1:bool} */
    private function answer(array $interpretation, string $text, int $organizationId): array
    {
        $language = $interpretation['language'] ?? 'en';
        $intent = $interpretation['intent'] ?? 'other';
        $productQuery = trim((string) ($interpretation['product_query'] ?? ''));

        if ($intent === 'price') {
            $product = $this->findCatalogProduct($productQuery !== '' ? $productQuery : $text, $organizationId);
            if (! $product || $product->price === null) {
                return [$language === 'hi'
                    ? 'मुझे इस उत्पाद की सत्यापित कीमत अभी नहीं मिली।'
                    : 'I couldn’t find a verified current price for that product.', true];
            }
            return [$language === 'hi'
                ? $product->name.' की सूची कीमत ₹'.number_format((float) $product->price, 2).' है।'
                : 'The listed price for '.$product->name.' is ₹'.number_format((float) $product->price, 2).'.', false];
        }

        if ($intent !== 'availability') {
            return [$this->nonAvailabilityReply($intent, $language), true];
        }

        $queryText = $productQuery !== '' ? $productQuery : $text;
        $needle = $this->normalize($queryText);
        if ($needle === '') {
            return [$language === 'hi'
                ? 'कृपया उत्पाद का नाम या SKU बताएं, मैं उपलब्धता जाँचता हूँ।'
                : 'Which product or SKU should I check for you?', true];
        }

        $latest = InventorySnapshot::withoutGlobalScopes()->where('organization_id', $organizationId)->max('snapshot_date');
        if (! $latest) {
            return [$language === 'hi'
                ? 'माफ़ कीजिए, अभी उत्पाद उपलब्धता का नया डेटा नहीं मिला।'
                : 'Sorry, I can’t find a current product availability update right now.', true];
        }

        $query = InventorySnapshot::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('snapshot_date', $latest);
        $city = trim((string) ($interpretation['city'] ?? ''));
        if ($city === '') $city = $this->findCityInText($text, $organizationId, (string) $latest);
        if ($city !== '') $query->where('city_name', 'like', '%'.$city.'%');

        $lines = [];
        foreach ($query->orderBy('product_name')->cursor(['sku_code', 'product_name', 'city_name', 'available_qty']) as $row) {
            $product = $this->normalize((string) $row->product_name);
            $sku = $this->normalize((string) $row->sku_code);
            $productMatches = $product !== '' && str_contains($product, $needle);
            $skuMatches = $sku !== '' && ($sku === $needle || str_contains($needle, $sku));
            if (! $productMatches && ! $skuMatches) continue;
            $quantity = (float) $row->available_qty;
            $availability = $language === 'hi'
                ? ($quantity > 0 ? 'उपलब्ध · '.$this->formatQuantity($quantity).' यूनिट' : 'अभी उपलब्ध नहीं')
                : ($quantity > 0 ? 'Available · '.$this->formatQuantity($quantity).' units' : 'Currently unavailable');
            $lines[] = $row->product_name.($row->city_name ? ' · '.$row->city_name : '').': '.$availability;
            if (count($lines) >= 5) break;
        }

        if ($lines === []) {
            return [$language === 'hi'
                ? 'मुझे इस उत्पाद की उपलब्धता का सत्यापित मिलान नहीं मिला।'
                : 'I couldn’t verify availability for that product in the latest snapshot.', true];
        }

        $heading = $language === 'hi' ? 'उपलब्धता ('.$latest.'):' : 'Product availability as of '.$latest.':';
        return [$heading."\n".implode("\n", $lines), false];
    }

    private function findCityInText(string $text, int $organizationId, string $snapshotDate): string
    {
        $normalizedText = $this->normalize($text);
        $cities = InventorySnapshot::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('snapshot_date', $snapshotDate)
            ->whereNotNull('city_name')
            ->distinct()
            ->pluck('city_name');

        foreach ($cities as $city) {
            $normalizedCity = $this->normalize((string) $city);
            if ($normalizedCity !== '' && str_contains($normalizedText, $normalizedCity)) return (string) $city;
        }
        return '';
    }

    private function findCatalogProduct(string $query, int $organizationId): ?CatalogProduct
    {
        $needle = $this->normalize($query);
        if ($needle === '') return null;

        $candidates = CatalogProduct::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->get(['id', 'name', 'price']);

        $exact = $candidates->filter(fn (CatalogProduct $item) => $this->normalize($item->name) === $needle);
        if ($exact->count() === 1) return $exact->first();
        if ($exact->count() > 1) return null;

        $matches = $candidates->filter(function (CatalogProduct $item) use ($needle): bool {
            $name = $this->normalize($item->name);
            return $name !== '' && str_contains($name, $needle);
        });

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function notifyTeam(MetaWhatsAppConnection $connection, string $customerPhone, string $question, string $language): bool
    {
        $ids = collect($connection->recipient_user_ids ?? [])->map(fn ($id) => (int) $id)->filter()->unique();
        if ($ids->isEmpty()) return false;

        $recipients = User::withoutGlobalScopes()
            ->where('organization_id', $connection->organization_id)
            ->where('is_active', true)
            ->whereIn('id', $ids)
            ->get(['id', 'phone']);
        $client = new MetaWhatsAppClient($connection->access_token);
        $notified = false;
        foreach ($recipients as $recipient) {
            $phone = preg_replace('/\D+/', '', (string) $recipient->phone);
            if (strlen($phone) < 8 || $phone === $customerPhone) continue;
            try {
                $body = ($language === 'hi' ? 'ग्राहक सहायता अनुरोध' : 'Customer support handoff')
                    ."\nFrom: +{$customerPhone}\nQuestion: ".mb_substr($question, 0, 700);
                $client->sendText($connection->phone_number_id, $phone, $body);
                $notified = true;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $notified;
    }

    private function handoffReply(string $language, bool $notified): string
    {
        if ($language === 'hi') {
            return $notified
                ? 'मैंने आपका सवाल हमारी स्टोर टीम को भेज दिया है। वे जल्द आपसे संपर्क करेंगे।'
                : 'मैं इस सवाल की पुष्टि अभी नहीं कर सकता। कृपया स्टोर टीम से संपर्क करें ताकि वे आपकी मदद कर सकें।';
        }
        return $notified
            ? 'I’ve passed your question to our store team. They’ll follow up with you soon.'
            : 'I can’t safely confirm that right now. Please contact our store team so they can help.';
    }

    private function nonAvailabilityReply(string $intent, string $language): string
    {
        if ($language === 'hi') {
            return match ($intent) {
                'delivery', 'order_status' => 'मैं समझता हूँ कि आप ऑर्डर या डिलीवरी की जानकारी चाहते हैं। मैं इसे स्टोर टीम से पुष्टि करवाता हूँ।',
                'returns' => 'मैं समझता हूँ कि आप रिटर्न के बारे में पूछ रहे हैं। मैं इसकी जानकारी स्टोर टीम से पुष्टि करवाता हूँ।',
                default => 'मैं इस सवाल की पुष्टि स्टोर टीम से करवाता हूँ।',
            };
        }
        return match ($intent) {
            'delivery', 'order_status' => 'I understand you’re checking an order or delivery. I’ll ask the store team to confirm the details.',
            'returns' => 'I understand you’re asking about a return. I’ll ask the store team to confirm the policy.',
            default => 'I’ll ask the store team to confirm that for you.',
        };
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value);
        $value = preg_replace('/[^\pL\pN]+/u', ' ', $value) ?? '';
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 3, '.', ','), '0'), '.');
    }
}
