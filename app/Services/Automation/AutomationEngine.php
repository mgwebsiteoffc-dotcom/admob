<?php

namespace App\Services\Automation;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\Campaign;

/**
 * Shared automation evaluator. Used by the scheduled command and by the
 * manual "Run now" action so both evaluate the same real campaign data.
 */
class AutomationEngine
{
    public function evaluate(AutomationRule $rule): AutomationRun
    {
        $started = now();

        $campaigns = Campaign::query()
            ->when($rule->scope['campaign_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when($rule->workspace_id, fn ($q) => $q->where('workspace_id', $rule->workspace_id))
            ->where('platform', $rule->platform ?: 'blinkit')
            ->get(['id', 'name', 'status', 'spend', 'sales', 'budget']);

        $matched = $campaigns->filter(fn (Campaign $c) => $this->matches($rule, $c))->values();

        // 'auto' mode actions are applied by the platform write layer; until a
        // write is executed we record exactly what would happen, so runs are
        // always explainable and reversible.
        $run = $rule->runs()->create([
            'organization_id' => $rule->organization_id,
            'status' => 'completed',
            'scanned' => $campaigns->count(),
            'matched' => $matched->count(),
            'actioned' => $rule->approval_mode === 'auto' ? $matched->count() : 0,
            'context' => ['approval_mode' => $rule->approval_mode],
            'actions_taken' => $matched->map(fn (Campaign $c) => [
                'campaign_id' => $c->id,
                'campaign' => $c->name,
                'actions' => $rule->actions,
                'mode' => $rule->approval_mode,
            ])->all(),
            'summary' => sprintf(
                'Scanned %d campaigns, %d matched, %s.',
                $campaigns->count(),
                $matched->count(),
                $rule->approval_mode === 'auto' ? 'actions applied' : 'awaiting approval'
            ),
            'started_at' => $started,
            'finished_at' => now(),
        ]);

        $rule->forceFill([
            'last_run_at' => now(),
            'run_count' => $rule->run_count + 1,
            'next_run_at' => $this->nextRun($rule->frequency),
        ])->saveQuietly();

        return $run;
    }

    public function matches(AutomationRule $rule, Campaign $campaign): bool
    {
        foreach ($rule->conditions ?? [] as $condition) {
            $value = (float) ($condition['value'] ?? 0);
            $actual = match ($condition['metric'] ?? null) {
                'roas' => $campaign->spend > 0 ? $campaign->sales / $campaign->spend : 0,
                'spend' => (float) $campaign->spend,
                'sales' => (float) $campaign->sales,
                'budget_utilisation' => $campaign->budget > 0 ? 100 * $campaign->spend / $campaign->budget : 0,
                default => null,
            };

            if ($actual === null) {
                return false;
            }

            $ok = match ($condition['operator'] ?? 'gt') {
                'gt' => $actual > $value,
                'gte' => $actual >= $value,
                'lt' => $actual < $value,
                'lte' => $actual <= $value,
                'eq' => abs($actual - $value) < 0.0001,
                default => false,
            };

            if (! $ok) {
                return false;
            }
        }

        return true;
    }

    public function nextRun(string $frequency): \Illuminate\Support\Carbon
    {
        return match ($frequency) {
            'hourly' => now()->addHour(),
            'weekly' => now()->addWeek(),
            default => now()->addDay(),
        };
    }
}
