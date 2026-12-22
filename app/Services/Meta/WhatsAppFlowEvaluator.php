<?php

namespace App\Services\Meta;

/** Deterministic workflow interpreter shared by live delivery and dry runs. */
class WhatsAppFlowEvaluator
{
    /**
     * @return array{matches:bool,messages:array<int,string>,branches:array<int,array{condition:string,result:string}>}
     */
    public function evaluate(array $definition, string $inboundText): array
    {
        $text = mb_strtolower(trim($inboundText));
        $trigger = collect($definition)->firstWhere('type', 'trigger');
        $triggerKeyword = mb_strtolower(trim((string) ($trigger['keyword'] ?? '')));
        if ($triggerKeyword !== '' && ! str_contains($text, $triggerKeyword)) {
            return ['matches' => false, 'messages' => [], 'branches' => []];
        }

        $messages = [];
        $branches = [];
        foreach ($definition as $node) {
            if (($node['type'] ?? null) === 'reply') {
                $message = trim((string) ($node['text'] ?? ''));
                if ($message !== '') $messages[] = $message;
                continue;
            }
            if (($node['type'] ?? null) !== 'condition') continue;

            $condition = trim((string) ($node['condition'] ?? ''));
            $matchesCondition = $condition !== '' && str_contains($text, mb_strtolower($condition));
            $branches[] = [
                'condition' => $condition,
                'result' => $matchesCondition ? 'matched' : 'not matched',
            ];
            $message = trim((string) ($matchesCondition ? ($node['true_text'] ?? '') : ($node['false_text'] ?? '')));
            if ($message !== '') $messages[] = $message;
        }

        return ['matches' => true, 'messages' => $messages, 'branches' => $branches];
    }
}
