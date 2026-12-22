@extends('layouts.app')

@section('title', 'Automation')
@section('crumb', 'Guarded rules that act on your campaigns')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h2>Rules</h2><span class="sub">{{ $rules->count() }} configured</span></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Rule</th><th>Type</th><th>Runs</th><th>Next run</th><th>Mode</th><th></th></tr></thead>
                <tbody>
                @forelse($rules as $rule)
                    <tr>
                        <td>
                            <div class="strong">{{ $rule->name }}</div>
                            <div class="dim" style="font-size:11.5px">{{ Str::limit($rule->description, 60) }}</div>
                        </td>
                        <td class="dim">{{ ucwords(str_replace('_', ' ', $rule->rule_type ?? 'custom')) }}</td>
                        <td class="num">{{ $rule->runs_count }}</td>
                        <td class="dim">{{ $rule->next_run_at?->diffForHumans() ?? '—' }}</td>
                        <td><x-status-badge :value="$rule->approval_mode" /></td>
                        <td>
                            <div class="btn-row">
                                <form method="POST" action="{{ route('app.automation.toggle', $rule) }}">@csrf @method('PATCH')
                                    <button class="btn sm" type="submit">{{ $rule->is_enabled ? 'Disable' : 'Enable' }}</button>
                                </form>
                                @if($rule->is_enabled)
                                    <form method="POST" action="{{ route('app.automation.run', $rule) }}">@csrf
                                        <button class="btn sm" type="submit">Run now</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('app.automation.destroy', $rule) }}" onsubmit="return confirm('Delete this rule?')">@csrf @method('DELETE')
                                    <button class="btn sm danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty"><div class="big">No automation rules</div>Create one from a template below.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Recent runs</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Rule</th><th class="num">Scanned</th><th class="num">Matched</th><th class="num">Actioned</th><th>When</th></tr></thead>
                <tbody>
                @forelse($recentRuns as $run)
                    <tr>
                        <td class="strong">{{ $run->rule?->name ?? '—' }}</td>
                        <td class="num">{{ $run->scanned }}</td>
                        <td class="num">{{ $run->matched }}</td>
                        <td class="num">{{ $run->actioned }}</td>
                        <td class="dim">{{ $run->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty"><div class="big">No runs yet</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Create rule</h2><span class="sub">Guardrails keep every action inside your limits</span></div>
    <div class="card-body">
        <form method="POST" action="{{ route('app.automation.store') }}">
            @csrf
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Rule name</label>
                    <input class="input" name="name" required maxlength="160" placeholder="e.g. Budget protector">
                </div>
                <div>
                    <label class="fl">Product</label>
                    <select class="input" name="product">
                        <option value="adpilot">AdPilot</option>
                        <option value="reconpilot">ReconPilot</option>
                        <option value="profitpilot">ProfitPilot</option>
                    </select>
                </div>
                <div>
                    <label class="fl">Platform</label>
                    <select class="input" name="platform">
                        <option value="blinkit">Blinkit</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label class="fl">Description</label>
                    <input class="input" name="description" maxlength="500" placeholder="What should this rule watch for?">
                </div>
            </div>
            <div class="form-row cols-3">
                <div>
                    <label class="fl">When metric</label>
                    <select class="input" name="conditions[0][metric]">
                        <option value="roas">Return on ad spend (ROAS)</option>
                        <option value="spend">Spend</option>
                        <option value="sales">Sales</option>
                        <option value="budget_utilisation">Budget utilisation %</option>
                    </select>
                </div>
                <div>
                    <label class="fl">Operator</label>
                    <select class="input" name="conditions[0][operator]">
                        <option value="gt">is above</option>
                        <option value="gte">is at least</option>
                        <option value="lt">is below</option>
                        <option value="lte">is at most</option>
                        <option value="eq">equals</option>
                    </select>
                </div>
                <div>
                    <label class="fl">Value</label>
                    <input class="input" type="number" step="0.01" name="conditions[0][value]" required>
                </div>
            </div>
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Action</label>
                    <select class="input" name="actions[0][type]">
                        <option value="set_max_cpc">Cap max CPC</option>
                        <option value="add_budget">Add budget (₹)</option>
                        <option value="add_budget_pct">Add budget (%)</option>
                        <option value="pause_keyword">Pause keyword</option>
                        <option value="alert">Alert only</option>
                    </select>
                </div>
                <div>
                    <label class="fl">Action value</label>
                    <input class="input" type="number" step="0.01" name="actions[0][value]" placeholder="e.g. 20">
                </div>
                <div>
                    <label class="fl">Frequency</label>
                    <select class="input" name="frequency">
                        <option value="hourly">Hourly</option>
                        <option value="daily" selected>Daily</option>
                        <option value="weekly">Weekly</option>
                    </select>
                </div>
            </div>
            <div class="form-row cols-3">
                <div>
                    <label class="fl">Max bid guardrail (₹)</label>
                    <input class="input" type="number" min="1" name="guardrails[max_bid]" placeholder="e.g. 150">
                </div>
                <div>
                    <label class="fl">Daily budget cap (₹)</label>
                    <input class="input" type="number" min="100" name="guardrails[daily_budget_cap]" placeholder="e.g. 5000">
                </div>
                <div>
                    <label class="fl">Approval mode</label>
                    <select class="input" name="approval_mode">
                        <option value="approval">Needs approval</option>
                        <option value="auto">Automatic</option>
                    </select>
                </div>
            </div>
            <input type="hidden" name="scope[_]" value="all">
            <button class="btn primary" type="submit">Create rule</button>
        </form>
    </div>
</div>

<div class="card mt-lg">
    <div class="card-head"><h2>Templates</h2><span class="sub">Start from a proven pattern</span></div>
    <div class="card-body grid grid-2">
        @foreach($templates as $tpl)
            <div style="border:1px solid var(--line);border-radius:12px;padding:16px">
                <div style="font-weight:700">{{ $tpl['name'] }}</div>
                <div style="color:var(--muted);font-size:12.5px;margin:6px 0 10px">{{ $tpl['description'] }}</div>
                <div class="dim" style="font-size:11.5px">When <span class="mono">{{ $tpl['conditions']['metric'] }} {{ $tpl['conditions']['operator'] }} {{ $tpl['conditions']['value'] }}</span> → <span class="mono">{{ $tpl['actions']['type'] }}</span></div>
            </div>
        @endforeach
    </div>
</div>
@endsection
