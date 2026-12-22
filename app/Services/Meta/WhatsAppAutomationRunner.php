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
            $evaluation = app(WhatsAppFlowEvaluator::class)->evaluate($workflow->definition ?? [], $text);
            if (! $evaluation['matches']) continue;

            $phone = preg_replace('/\D+/', '', (string) ($message['from'] ?? ''));
            $run = WhatsAppAutomationRun::withoutGlobalScopes()->firstOrNew(['meta_message_id' => $message['id'] ?? null]);
            if ($run->exists && in_array($run->status, ['sent', 'unanswered'], true)) return $run->status;
            $run->forceFill([
                'organization_id' => $connection->organization_id,
                'workflow_id' => $workflow->id,
                'meta_message_id' => $message['id'] ?? null,
                'recipient_phone' => $phone,
                'trigger_text' => mb_substr($text, 0, 1000),
                'status' => 'running',
                'error_message' => null,
            ])->save();
            try {
                $client = new MetaWhatsAppClient($connection->access_token);
                foreach ($evaluation['messages'] as $reply) {
                    $client->sendText($connection->phone_number_id, $phone, $reply);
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
