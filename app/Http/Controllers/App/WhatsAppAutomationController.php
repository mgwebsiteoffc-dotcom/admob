<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppAutomationRun;
use App\Models\WhatsAppAutomationWorkflow;
use App\Services\Meta\WhatsAppFlowEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppAutomationController extends Controller
{
    public function index(): View
    {
        $organizationId = app('currentOrganization')->id;
        return view('app.whatsapp-automation', [
            'workflows' => WhatsAppAutomationWorkflow::where('organization_id', $organizationId)->latest()->get(),
            'runs' => WhatsAppAutomationRun::where('organization_id', $organizationId)->latest()->limit(50)->get(),
            'aiEnabled' => \App\Models\QcomosAiSetting::query()->where('is_enabled', true)->exists(),
            'stats' => [
                'runs' => WhatsAppAutomationRun::where('organization_id', $organizationId)->whereDate('created_at', today())->count(),
                'sent' => WhatsAppAutomationRun::where('organization_id', $organizationId)->whereDate('created_at', today())->where('status', 'sent')->count(),
                'failed' => WhatsAppAutomationRun::where('organization_id', $organizationId)->whereDate('created_at', today())->where('status', 'failed')->count(),
                'unanswered' => WhatsAppAutomationRun::where('organization_id', $organizationId)->whereDate('created_at', today())->where('status', 'unanswered')->count(),
            ],
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'workflow_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'definition' => ['required', 'array', 'min:2', 'max:12'],
            'definition.*.id' => ['required', 'string', 'max:40'],
            'definition.*.type' => ['required', 'in:trigger,reply,condition'],
            'definition.*.keyword' => ['nullable', 'string', 'max:100'],
            'definition.*.text' => ['nullable', 'string', 'max:1000'],
            'definition.*.condition' => ['nullable', 'string', 'max:100'],
            'definition.*.true_text' => ['nullable', 'string', 'max:1000'],
            'definition.*.false_text' => ['nullable', 'string', 'max:1000'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);
        $nodes = collect($data['definition']);
        if ($nodes->first()['type'] !== 'trigger' || $nodes->where('type', 'trigger')->count() !== 1
            || ($nodes->where('type', 'reply')->isEmpty() && $nodes->where('type', 'condition')->isEmpty())) {
            return back()->withErrors(['definition' => 'A flow needs one trigger followed by at least one reply or condition block.']);
        }
        foreach ($nodes as $node) {
            if ($node['type'] === 'reply' && trim((string) ($node['text'] ?? '')) === '') {
                return back()->withErrors(['definition' => 'Every reply step needs message text.']);
            }
            if ($node['type'] === 'condition'
                && (trim((string) ($node['condition'] ?? '')) === ''
                    || trim((string) ($node['true_text'] ?? '')) === ''
                    || trim((string) ($node['false_text'] ?? '')) === '')) {
                return back()->withErrors(['definition' => 'Every condition needs a match phrase and replies for both branches.']);
            }
        }
        $organizationId = app('currentOrganization')->id;
        $workflow = isset($data['workflow_id']) ? WhatsAppAutomationWorkflow::where('organization_id', $organizationId)->findOrFail($data['workflow_id']) : new WhatsAppAutomationWorkflow();
        $workflow->forceFill([
            'organization_id' => $organizationId,
            'created_by' => $workflow->exists ? $workflow->created_by : $request->user()->id,
            'name' => $data['name'],
            'definition' => $data['definition'],
            'is_enabled' => $request->boolean('is_enabled'),
        ])->save();
        return back()->with('status', 'WhatsApp flow saved.'.($workflow->is_enabled ? ' Automation is active.' : ' Automation is paused.'));
    }

    public function simulate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'workflow_id' => ['required', 'integer'],
            'message' => ['required', 'string', 'max:1000'],
        ]);
        $workflow = WhatsAppAutomationWorkflow::where('organization_id', app('currentOrganization')->id)
            ->findOrFail($data['workflow_id']);
        $evaluation = app(WhatsAppFlowEvaluator::class)
            ->evaluate($workflow->definition ?? [], $data['message']);

        return back()->with('flow_test_result', [
            'workflow' => $workflow->name,
            'input' => mb_substr($data['message'], 0, 1000),
            'matched' => $evaluation['matches'],
            'branches' => $evaluation['branches'],
            'messages' => $evaluation['messages'],
        ])->with('status', 'Dry run complete. No WhatsApp messages were sent.');
    }

    public function toggle(WhatsAppAutomationWorkflow $workflow): RedirectResponse
    {
        abort_unless($workflow->organization_id === app('currentOrganization')->id, 404);
        $workflow->update(['is_enabled' => ! $workflow->is_enabled]);
        return back()->with('status', $workflow->is_enabled ? 'Flow activated.' : 'Flow paused.');
    }
}
