<?php

namespace App\Services\Meta;

use App\Models\MetaWhatsAppConnection;
use App\Models\WhatsAppAutomationRun;
use App\Models\WhatsAppAutomationWorkflow;
use Throwable;

class WhatsAppAutomationRunner
{
    /** Returns sent/failed when a workflow matched, otherwise null. */
    public function handle(MetaWhatsAppConnection $connection, array $message): ?string
    {
        $text = trim((string) data_get($message, 'text.body', ''));
        if ($text === '') return null;
        $workflows = WhatsAppAutomationWorkflow::withoutGlobalScopes()
            ->where('organization_id', $connection->organization_id)->where('is_enabled', true)->orderBy('id')->get();
        foreach ($workflows as $workflow) {
            $nodes = $workflow->definition ?? [];
            $trigger = collect($nodes)->firstWhere('type', 'trigger');
            $keyword = trim((string) ($trigger['keyword'] ?? ''));
            if ($keyword !== '' && ! str_contains(mb_strtolower($text), mb_strtolower($keyword))) continue;
            $phone = preg_replace('/\D+/', '', (string) ($message['from'] ?? ''));
            $run = WhatsAppAutomationRun::withoutGlobalScopes()->firstOrNew(['meta_message_id' => $message['id'] ?? null]);
            if ($run->exists && $run->status === 'sent') return 'sent';
            $run->forceFill([
                'organization_id' => $connection->organization_id, 'workflow_id' => $workflow->id,
                'meta_message_id' => $message['id'] ?? null, 'recipient_phone' => $phone, 'trigger_text' => mb_substr($text, 0, 1000), 'status' => 'running',
            ])->save();
            try {
                $client = new MetaWhatsAppClient($connection->access_token);
                foreach ($nodes as $node) {
                    if (($node['type'] ?? '') === 'reply') $client->sendText($connection->phone_number_id, $phone, (string) $node['text']);
                }
                $run->update(['status' => 'sent', 'completed_at' => now()]);
            } catch (Throwable $e) {
                report($e);
                $run->update(['status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 1000), 'completed_at' => now()]);
            }
            return $run->status;
        }
        return null;
    }
}
