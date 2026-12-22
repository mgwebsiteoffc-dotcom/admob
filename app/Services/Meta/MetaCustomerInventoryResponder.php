<?php

namespace App\Services\Meta;

use App\Models\InventorySnapshot;
use App\Models\MetaWhatsAppConnection;
use App\Models\WhatsAppAutomationRun;
use Throwable;

/** Customer-facing inventory answers are limited to a specifically requested SKU/product. */
class MetaCustomerInventoryResponder
{
    public function handle(MetaWhatsAppConnection $connection, array $message): ?string
    {
        $text = trim((string) data_get($message, 'text.body', ''));
        if ($text === '') return null;

        $phone = preg_replace('/\D+/', '', (string) ($message['from'] ?? ''));
        $messageId = (string) ($message['id'] ?? '');
        $run = WhatsAppAutomationRun::withoutGlobalScopes()->firstOrNew(['meta_message_id' => $messageId]);
        if ($run->exists && $run->status === 'sent') return 'sent';
        $run->forceFill([
            'organization_id' => $connection->organization_id,
            'workflow_id' => null,
            'meta_message_id' => $messageId,
            'recipient_phone' => $phone,
            'trigger_text' => mb_substr($text, 0, 1000),
            'status' => 'running',
        ])->save();

        try {
            $answer = $this->answer($text, (int) $connection->organization_id);
            (new MetaWhatsAppClient($connection->access_token))->sendText($connection->phone_number_id, $phone, $answer);
            $run->update(['status' => 'sent', 'completed_at' => now()]);
            return 'sent';
        } catch (Throwable $e) {
            report($e);
            $run->update(['status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 1000), 'completed_at' => now()]);
            return 'failed';
        }
    }

    private function answer(string $text, int $organizationId): string
    {
        $interpretation = app(CustomerMessageInterpreter::class)->interpret($text);
        $language = $interpretation['language'] ?? (preg_match('/\p{Devanagari}/u', $text) ? 'hi' : 'en');
        $intent = $interpretation['intent'] ?? 'availability';
        if ($intent !== 'availability') return $this->nonAvailabilityReply($intent, $language);

        $productQuery = trim((string) ($interpretation['product_query'] ?? $text));
        if ($productQuery === '') return $language === 'hi'
            ? 'कृपया उत्पाद का नाम या SKU बताएं, मैं उपलब्धता जाँचता हूँ।'
            : 'Which product or SKU should I check for you?';
        $needle = $this->normalize($productQuery);
        $latest = InventorySnapshot::withoutGlobalScopes()->where('organization_id', $organizationId)->max('snapshot_date');
        if (! $latest) return $language === 'hi'
            ? 'माफ़ कीजिए, अभी उत्पाद उपलब्धता का नया डेटा नहीं मिला।'
            : 'Sorry, I can’t find a current product availability update right now.';

        $query = InventorySnapshot::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('snapshot_date', $latest);
        $city = trim((string) ($interpretation['city'] ?? ''));
        if ($city !== '') $query->where('city_name', 'like', '%'.$city.'%');

        $lines = [];
        foreach ($query->orderBy('product_name')->cursor(['sku_code', 'product_name', 'city_name', 'available_qty']) as $row) {
            $product = $this->normalize((string) $row->product_name);
            $sku = $this->normalize((string) $row->sku_code);
            $productMatches = $product !== '' && (str_contains($needle, $product) || str_contains($product, $needle));
            $skuMatches = $sku !== '' && (str_contains($needle, $sku) || str_contains($sku, $needle));
            if (! $productMatches && ! $skuMatches) continue;
            $quantity = (float) $row->available_qty;
            if ($language === 'hi') {
                $availability = $quantity > 0 ? 'उपलब्ध · '.$this->formatQuantity($quantity).' यूनिट' : 'अभी उपलब्ध नहीं';
            } else {
                $availability = $quantity > 0 ? 'Available · '.$this->formatQuantity($quantity).' units' : 'Currently unavailable';
            }
            $lines[] = $row->product_name.($row->city_name ? ' · '.$row->city_name : '').': '.$availability;
            if (count($lines) >= 5) break;
        }

        if ($lines === []) {
            if ($city !== '') return $language === 'hi'
                ? 'माफ़ कीजिए, '.$city.' में '.$productQuery.' की उपलब्धता नहीं मिली। क्या आप दूसरा शहर या उत्पाद बता सकते हैं?'
                : 'Sorry, I couldn’t find '.$productQuery.' availability in '.$city.'. Would you like me to check another city or product?';
            return $language === 'hi'
                ? 'मुझे इस उत्पाद का मिलान नहीं मिला। कृपया उत्पाद का पूरा नाम या SKU भेजें।'
                : 'I couldn’t match that product yet. Please share its full name or SKU and I’ll check again.';
        }

        $heading = $language === 'hi' ? 'उपलब्धता ('.$latest.'):' : 'Product availability as of '.$latest.':';
        return $heading."\n".implode("\n", $lines);
    }

    private function nonAvailabilityReply(string $intent, string $language): string
    {
        if ($language === 'hi') {
            return match ($intent) {
                'delivery', 'order_status' => 'मैं समझता हूँ कि आप ऑर्डर या डिलीवरी की जानकारी चाहते हैं। इस चैट में अभी ऑर्डर स्टेटस उपलब्ध नहीं है; कृपया स्टोर टीम से संपर्क करें।',
                'returns' => 'मैं समझता हूँ कि आप रिटर्न के बारे में पूछ रहे हैं। इस चैट में अभी रिटर्न की जानकारी उपलब्ध नहीं है; कृपया स्टोर टीम से संपर्क करें।',
                'price' => 'मुझे इस समय कीमत की पुष्टि करने वाला डेटा नहीं मिला। कृपया स्टोर टीम से कीमत की पुष्टि करें।',
                default => 'मैं उत्पाद की उपलब्धता जाँच सकता हूँ। कृपया उत्पाद का नाम या SKU और शहर बताएं।',
            };
        }
        return match ($intent) {
            'delivery', 'order_status' => 'I understand you’re checking an order or delivery. Order status isn’t available in this chat yet; please contact the store team for an update.',
            'returns' => 'I understand you’re asking about a return. Return details aren’t available in this chat yet; please contact the store team.',
            'price' => 'I don’t have verified pricing data in the current inventory feed. Please confirm the price with the store team.',
            default => 'I can check product availability. Please share the product name or SKU and city.',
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
