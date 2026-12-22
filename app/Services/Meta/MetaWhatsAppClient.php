<?php

namespace App\Services\Meta;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaWhatsAppClient
{
    public function __construct(private readonly string $accessToken)
    {
    }

    /** Verify the WABA and phone-number ID belong together and are visible to this token. */
    public function validatePhoneNumber(string $wabaId, string $phoneNumberId): array
    {
        $response = $this->request()->get('/'.$wabaId.'/phone_numbers', [
            'fields' => 'id,display_phone_number,verified_name,quality_rating',
            'limit' => 100,
        ]);
        $data = $this->decode($response);

        foreach ($data['data'] ?? [] as $phone) {
            if ((string) ($phone['id'] ?? '') === $phoneNumberId) {
                return $phone;
            }
        }

        throw new RuntimeException('This phone number ID is not available under the supplied WhatsApp Business Account and access token.');
    }

    /** Subscribe the Meta app to message webhooks for this WABA. */
    public function subscribeToMessages(string $wabaId): array
    {
        $response = $this->request()->post('/'.$wabaId.'/subscribed_apps');

        return $this->decode($response);
    }

    /** Validate an approved utility template and its exact positional variables. */
    public function validateDailyTemplate(string $wabaId, string $templateName, string $language): array
    {
        $response = $this->request()->get('/'.$wabaId.'/message_templates', [
            'name' => $templateName,
            'fields' => 'name,status,category,language,components',
            'limit' => 100,
        ]);
        $data = $this->decode($response);

        foreach ($data['data'] ?? [] as $template) {
            if (($template['name'] ?? null) !== $templateName
                || strtoupper((string) ($template['status'] ?? '')) !== 'APPROVED'
                || strtoupper((string) ($template['category'] ?? '')) !== 'UTILITY'
                || (string) ($template['language'] ?? '') !== $language) {
                continue;
            }

            $body = collect($template['components'] ?? [])->first(fn ($component) => strtoupper((string) ($component['type'] ?? '')) === 'BODY');
            preg_match_all('/\\{\\{\\s*(\\d+)\\s*\\}\\}/', (string) ($body['text'] ?? ''), $matches);
            $indexes = array_values(array_unique(array_map('intval', $matches[1] ?? [])));
            sort($indexes);
            if ($indexes !== [1, 2, 3, 4]) {
                throw new RuntimeException('The approved utility template must contain exactly four body placeholders: {{1}}, {{2}}, {{3}}, and {{4}}.');
            }

            return $template;
        }

        throw new RuntimeException('The template must be approved, categorized as utility, and match the selected language on this WABA.');
    }

    /** Send the configured approved template with Meta WhatsApp Cloud API. */
    public function sendTemplate(
        string $phoneNumberId,
        string $recipientPhone,
        string $templateName,
        string $language,
        array $bodyParams,
    ): array {
        $parameters = array_map(fn ($value) => [
            'type' => 'text',
            'text' => (string) $value,
        ], array_values($bodyParams));

        $response = $this->request()->post('/'.$phoneNumberId.'/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipientPhone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
                'components' => [[
                    'type' => 'body',
                    'parameters' => $parameters,
                ]],
            ],
        ]);

        return $this->decode($response);
    }

    /** Reply to an inbound question inside WhatsApp's customer service window. */
    public function sendText(string $phoneNumberId, string $recipientPhone, string $message): array
    {
        $response = $this->request()->post('/'.$phoneNumberId.'/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipientPhone,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => mb_substr($message, 0, 4096)],
        ]);

        return $this->decode($response);
    }

    private function request(): PendingRequest
    {
        $version = (string) config('services.meta.graph_api_version');
        if (! preg_match('/^v[0-9]+\\.[0-9]+$/', $version)) {
            throw new RuntimeException('Set META_GRAPH_API_VERSION to a currently supported Meta Graph API version (for example vNN.0).');
        }

        return Http::baseUrl('https://graph.facebook.com/'.$version)
            ->acceptJson()
            ->asJson()
            ->withToken($this->accessToken)
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function decode(\Illuminate\Http\Client\Response $response): array
    {
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || isset($data['error'])) {
            $message = (string) data_get($data, 'error.message', 'Meta WhatsApp Cloud API request failed.');
            throw new RuntimeException(mb_substr($message, 0, 500));
        }

        return $data;
    }
}
