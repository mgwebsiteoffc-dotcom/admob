<?php

namespace App\Console\Commands;

use App\Models\AutomationRule;
use App\Models\SystemJobMonitor;
use App\Services\Automation\AutomationEngine;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;

/**
 * Evaluate automation rules whose next_run_at has passed. Runs record what
 * matched and which actions were taken (auto) or proposed (approval).
 */
class RunAutomationRules extends Command
{
    protected $signature = 'qcomos:run-automation';

    protected $description = 'Run due automation rules for all tenants.';

    public function handle(TenantManager $tenants, AutomationEngine $engine): int
    {
        $due = AutomationRule::withoutGlobalScopes()
            ->where('is_enabled', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->get();

        $ran = 0;

        foreach ($due as $rule) {
            $org = $rule->organization;
            if (! $org || $org->isSuspended()) {
                continue;
            }

            $tenants->runFor($org, function () use ($rule, $engine, &$ran) {
                $monitor = SystemJobMonitor::begin('automation:'.$rule->rule_type, $rule->organization_id);

                try {
                    $engine->evaluate($rule);
                    $monitor->complete();
                    $ran++;
                } catch (\Throwable $e) {
                    $monitor->fail($e->getMessage());
                    $this->error('Rule '.$rule->id.' failed: '.$e->getMessage());
                }
            });
        }

        $this->info("Ran {$ran} automation rule(s).");

        return self::SUCCESS;
    }
}
