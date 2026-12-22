<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Services\Automation\AutomationEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function index(): View
    {
        return view('app.automation.index', [
            'rules' => AutomationRule::withCount('runs')->latest()->get(),
            'recentRuns' => AutomationRun::with('rule')->latest()->limit(12)->get(),
            'templates' => $this->templates(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRule($request);
        $rule = AutomationRule::create($data + [
            'organization_id' => app('currentOrganization')->id,
            'created_by' => auth()->id(),
        ]);

        AuditLog::record('automation.create', ['outcome' => 'success', 'auditable_type' => AutomationRule::class, 'auditable_id' => $rule->id]);
        return back()->with('status', 'Rule "'.$rule->name.'" created.');
    }

    public function toggle(AutomationRule $rule): RedirectResponse
    {
        $rule->update(['is_enabled' => ! $rule->is_enabled]);
        AuditLog::record('automation.toggle', [
            'outcome' => 'success',
            'auditable_type' => AutomationRule::class,
            'auditable_id' => $rule->id,
            'request_payload' => ['enabled' => $rule->is_enabled],
        ]);
        return back()->with('status', 'Rule '.($rule->is_enabled ? 'enabled' : 'disabled').'.');
    }

    public function destroy(AutomationRule $rule): RedirectResponse
    {
        $rule->delete();
        AuditLog::record('automation.delete', ['outcome' => 'success', 'auditable_type' => AutomationRule::class, 'auditable_id' => $rule->id]);
        return back()->with('status', 'Rule deleted.');
    }

    public function runNow(AutomationRule $rule, AutomationEngine $engine): RedirectResponse
    {
        if (! $rule->is_enabled) {
            return back()->withErrors(['run' => 'Enable the rule before running it.']);
        }

        $run = $engine->evaluate($rule);

        AuditLog::record('automation.run', [
            'outcome' => 'success',
            'auditable_type' => AutomationRule::class,
            'auditable_id' => $rule->id,
            'response_summary' => ['run_id' => $run->id, 'matched' => $run->matched],
        ]);

        return back()->with('status', "Run complete: {$run->scanned} scanned, {$run->matched} matched, {$run->actioned} actioned.");
    }

    private function validateRule(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'product' => ['required', 'string', 'max:30'],
            'platform' => ['nullable', 'string', 'max:40'],
            'scope' => ['required', 'array'],
            'scope.campaign_ids' => ['nullable', 'array'],
            'conditions' => ['required', 'array', 'min:1'],
            'conditions.*.metric' => ['required', 'string'],
            'conditions.*.operator' => ['required', 'in:gt,gte,lt,lte,eq'],
            'conditions.*.value' => ['required', 'numeric'],
            'actions' => ['required', 'array', 'min:1'],
            'actions.*.type' => ['required', 'in:set_max_cpc,add_budget,pause_keyword,alert,add_budget_pct'],
            'actions.*.value' => ['nullable', 'numeric'],
            'frequency' => ['required', 'in:hourly,daily,weekly'],
            'guardrails' => ['required', 'array'],
            'guardrails.max_bid' => ['nullable', 'numeric', 'min:1'],
            'guardrails.daily_budget_cap' => ['nullable', 'numeric', 'min:100'],
            'guardrails.min_stock_threshold' => ['nullable', 'numeric', 'min:0'],
            'approval_mode' => ['required', 'in:auto,approval'],
        ]);
    }

    private function templates(): array
    {
        return [
            ['name' => 'Budget Protector', 'description' => 'Pause keywords when stock cover drops below 2 days', 'conditions' => ['metric' => 'stock_cover_days', 'operator' => 'lt', 'value' => 2], 'actions' => ['type' => 'pause_keyword']],
            ['name' => 'Wasted Spend Guard', 'description' => 'Lower max CPC when spend has no sales in 7 days', 'conditions' => ['metric' => 'spend_7d_no_sales', 'operator' => 'gt', 'value' => 500], 'actions' => ['type' => 'set_max_cpc']],
            ['name' => 'Growth Scaler', 'description' => 'Raise budget 20% when ROAS > 4 and budget utilisation > 85%', 'conditions' => ['metric' => 'roas', 'operator' => 'gt', 'value' => 4], 'actions' => ['type' => 'add_budget_pct']],
            ['name' => 'Keyword Harvester', 'description' => 'Promote high-performing customer searches to exact targeting', 'conditions' => ['metric' => 'search_term_sales', 'operator' => 'gt', 'value' => 1000], 'actions' => ['type' => 'add_budget']],
        ];
    }
}
