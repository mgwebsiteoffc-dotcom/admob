<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AuditPack;
use App\Models\Claim;
use App\Models\ClaimEvent;
use App\Models\ManagedServicePlan;
use App\Models\ReconException;
use App\Models\Settlement;
use App\Models\SettlementLine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function settlements(Request $request): View
    {
        $query = Settlement::query();
        if ($platform = $request->string('platform')->toString()) {
            if ($platform !== 'all') $query->where('platform', $platform);
        }
        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') $query->where('status', $status);
        }

        return view('app.reconciliation.settlements', [
            'settlements' => $query->orderByDesc('period_to')->paginate(20)->withQueryString(),
            'kpis' => [
                'expected' => Settlement::sum('expected_amount'),
                'actual' => Settlement::sum('actual_amount'),
                'variance' => Settlement::sum('variance'),
                'lines' => SettlementLine::count(),
                'matched' => SettlementLine::where('match_status', 'matched')->count(),
            ],
            'filters' => $request->only(['platform', 'status']),
        ]);
    }


    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order reference', 'Product code', 'Expected payout', 'Amount received', 'Fees charged', 'Advertising spend', 'Note']);
            fputcsv($out, ['ORDER-1001', 'SKU-001', '1000.00', '950.00', '30.00', '20.00', 'Example short payment']);
            fclose($out);
        }, 'qcomos-settlement-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'string', 'max:40'],
            'reference' => ['required', 'string', 'max:80'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'workspace_id' => ['nullable', 'integer'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'We could not read that file. Please download a fresh template and try again.']);
        }

        $rawHeader = fgetcsv($handle);
        if (! is_array($rawHeader) || $rawHeader === []) {
            fclose($handle);
            return back()->withErrors(['file' => 'That file is empty. Please add your settlement rows and try again.']);
        }

        $aliases = [
            'order_reference' => 'order_ref', 'order_id' => 'order_ref',
            'product_code' => 'sku', 'expected_payout' => 'expected', 'expected_amount' => 'expected',
            'amount_expected' => 'expected', 'amount_received' => 'actual', 'actual_amount' => 'actual',
            'fees_charged' => 'fees', 'advertising_spend' => 'ad_spend', 'note' => 'reason', 'notes' => 'reason',
        ];
        $header = array_map(function ($column) use ($aliases) {
            $name = strtolower(trim((string) $column, "\xEF\xBB\xBF \t\n\r\0\x0B"));
            $name = preg_replace('/[^a-z0-9]+/', '_', $name);
            return $aliases[$name] ?? $name;
        }, $rawHeader);

        if (! in_array('expected', $header, true) || ! in_array('actual', $header, true)) {
            fclose($handle);
            return back()->withErrors(['file' => 'The file needs “Expected payout” and “Amount received” columns. Use the ready-to-fill template below.']);
        }

        $rows = [];
        $rowNumber = 1;
        while (($line = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($line, fn ($value) => trim((string) $value) !== '')) === 0) continue;
            if (count($line) !== count($header)) {
                fclose($handle);
                return back()->withErrors(['file' => "Row {$rowNumber} has a different number of columns. Please check the template and try again."]);
            }

            $row = array_combine($header, $line);
            $expected = (float) ($row['expected'] ?? 0);
            $actual = (float) ($row['actual'] ?? 0);
            $variance = $actual - $expected;

            $rows[] = [
                'organization_id' => app('currentOrganization')->id,
                'workspace_id' => $data['workspace_id'] ?? null,
                'platform' => $data['platform'],
                'order_ref' => $row['order_ref'] ?? $row['order_reference'] ?? null,
                'sku' => $row['sku'] ?? null,
                'expected_amount' => $expected,
                'actual_amount' => $actual,
                'fees_charged' => (float) ($row['fees'] ?? 0),
                'ad_spend' => (float) ($row['ad_spend'] ?? 0),
                'variance' => $variance,
                'match_status' => abs($variance) < 0.01 ? 'matched' : 'exception',
                'reason' => $row['reason'] ?? ($variance < 0 ? 'short_settlement' : 'over_settlement'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        fclose($handle);

        if ($rows === []) {
            return back()->withErrors(['file' => 'No settlement rows were found. Add at least one order and try again.']);
        }

        $path = $request->file('file')->store('imports');

        $settlement = Settlement::create([
            'organization_id' => app('currentOrganization')->id,
            'workspace_id' => $data['workspace_id'] ?? app('currentOrganization')->workspaces()->value('id'),
            'platform' => $data['platform'],
            'reference' => $data['reference'],
            'period_from' => $data['period_from'],
            'period_to' => $data['period_to'],
            'file_path' => $path,
            'status' => 'processed',
            'line_count' => count($rows),
            'imported_by' => auth()->id(),
        ]);

        foreach ($rows as &$row) {
            $row['settlement_id'] = $settlement->id;
            $row['workspace_id'] = $row['workspace_id'] ?? $settlement->workspace_id;
        }
        unset($row);

        foreach (array_chunk($rows, 500) as $chunk) {
            SettlementLine::insert($chunk);
            // Exceptions for variances
            foreach ($chunk as $line) {
                if ($line['match_status'] === 'exception') {
                    ReconException::create([
                        'organization_id' => $line['organization_id'],
                        'workspace_id' => $settlement->workspace_id,
                        'platform' => $line['platform'],
                        'settlement_id' => $settlement->id,
                        'reference' => 'EXC-'.strtoupper(substr(md5($data['reference'].$line['order_ref']), 0, 8)),
                        'type' => $line['reason'],
                        'amount' => abs($line['variance']),
                        'status' => 'open',
                        'priority' => abs($line['variance']) > 5000 ? 'high' : 'medium',
                        'title' => ucwords(str_replace('_', ' ', $line['reason'])).' — '.($line['order_ref'] ?: 'order'),
                    ]);
                }
            }
        }

        $settlement->update([
            'expected_amount' => collect($rows)->sum('expected_amount'),
            'actual_amount' => collect($rows)->sum('actual_amount'),
            'variance' => collect($rows)->sum('variance'),
            'matched_count' => collect($rows)->where('match_status', 'matched')->count(),
            'exception_count' => collect($rows)->where('match_status', 'exception')->count(),
        ]);

        AuditLog::record('settlement.import', [
            'outcome' => 'success',
            'auditable_type' => Settlement::class,
            'auditable_id' => $settlement->id,
            'response_summary' => ['lines' => count($rows), 'reference' => $data['reference']],
        ]);

        return redirect()->route('app.reconciliation.settlements')
            ->with('status', 'Imported '.count($rows).' settlement lines from '.$data['platform'].'.');
    }

    public function exceptions(Request $request): View
    {
        $query = ReconException::query();
        $status = $request->string('status')->toString();
        if ($status && $status !== 'all') $query->where('status', $status);
        $platform = $request->string('platform')->toString();
        if ($platform && $platform !== 'all') $query->where('platform', $platform);

        return view('app.reconciliation.exceptions', [
            'exceptions' => $query->orderByDesc('amount')->paginate(25)->withQueryString(),
            'kpis' => [
                'open' => ReconException::where('status', 'open')->count(),
                'open_value' => ReconException::where('status', 'open')->sum('amount'),
                'investigating' => ReconException::where('status', 'investigating')->count(),
                'recovered' => ReconException::where('status', 'recovered')->sum('amount'),
            ],
            'filters' => $request->only(['status', 'platform']),
        ]);
    }

    public function raiseClaim(ReconException $exception): RedirectResponse
    {
        if ($exception->claim_id) {
            return back()->withErrors(['claim' => 'A claim already exists for this exception.']);
        }

        $claim = Claim::create([
            'organization_id' => $exception->organization_id,
            'workspace_id' => $exception->workspace_id,
            'platform' => $exception->platform,
            'recon_exception_id' => $exception->id,
            'reference' => 'CLM-'.strtoupper(substr(md5($exception->id.microtime()), 0, 8)),
            'status' => 'evidence_ready',
            'stage' => 'evidence_pack',
            'amount_claimed' => $exception->amount,
            'filed_on' => now()->toDateString(),
        ]);

        $exception->update(['claim_id' => $claim->id, 'status' => 'claim_raised']);

        ClaimEvent::create([
            'organization_id' => $exception->organization_id,
            'claim_id' => $claim->id,
            'actor_user_id' => auth()->id(),
            'event' => 'claim.raised',
            'to_status' => 'evidence_ready',
            'note' => 'Claim created from reconciliation exception.',
        ]);

        AuditLog::record('claim.raise', [
            'outcome' => 'success',
            'auditable_type' => Claim::class,
            'auditable_id' => $claim->id,
        ]);

        return redirect()->route('app.reconciliation.claims')->with('status', 'Claim '.$claim->reference.' created.');
    }

    public function claims(Request $request): View
    {
        $status = $request->string('status')->toString();
        $query = Claim::query();
        if ($status && $status !== 'all') $query->where('status', $status);

        return view('app.reconciliation.claims', [
            'claims' => $query->latest()->paginate(20)->withQueryString(),
            'kpis' => [
                'claimed' => Claim::sum('amount_claimed'),
                'recovered' => Claim::sum('recovered_amount'),
                'open' => Claim::whereNotIn('status', ['recovered', 'rejected'])->count(),
                'success_rate' => $this->successRate(),
            ],
            'filters' => $request->only(['status']),
        ]);
    }

    public function advanceClaim(Request $request, Claim $claim): RedirectResponse
    {
        $stages = ['raised' => 'evidence_ready', 'evidence_ready' => 'submitted', 'submitted' => 'under_review', 'under_review' => 'approved', 'approved' => 'recovered'];
        $next = $stages[$claim->status] ?? null;

        if (! $next) {
            return back()->withErrors(['claim' => 'This claim is already closed.']);
        }

        $from = $claim->status;
        $payload = ['status' => $next, 'stage' => $next];

        if ($next === 'submitted' && ! $claim->portal_case_id) {
            $payload['portal_case_id'] = 'BLK-'.random_int(70000, 79999).'-'.random_int(100, 999);
        }

        if ($next === 'recovered') {
            $payload['recovered_amount'] = $claim->amount_claimed;
            $payload['recovered_at'] = now();
            $payload['days_to_recover'] = (int) $claim->created_at->diffInDays(now());
            if ($claim->recon_exception_id) {
                ReconException::where('id', $claim->recon_exception_id)->update(['status' => 'recovered']);
            }
        }

        $claim->update($payload);

        ClaimEvent::create([
            'organization_id' => $claim->organization_id,
            'claim_id' => $claim->id,
            'actor_user_id' => auth()->id(),
            'event' => 'claim.advanced',
            'from_status' => $from,
            'to_status' => $next,
            'note' => $request->string('note')->toString() ?: null,
        ]);

        AuditLog::record('claim.advance', [
            'outcome' => 'success',
            'auditable_type' => Claim::class,
            'auditable_id' => $claim->id,
            'request_payload' => ['from' => $from, 'to' => $next],
        ]);

        return back()->with('status', 'Claim advanced to '.str_replace('_', ' ', $next).'.');
    }

    public function auditPacks(Request $request): View
    {
        return view('app.reconciliation.audit-packs', [
            'packs' => AuditPack::latest()->paginate(15),
        ]);
    }

    public function createAuditPack(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'period_label' => ['required', 'string', 'max:60'],
            'platform' => ['nullable', 'string', 'max:40'],
        ]);

        $org = app('currentOrganization');

        $pack = AuditPack::create([
            'organization_id' => $org->id,
            'workspace_id' => $org->workspaces()->value('id'),
            'name' => $data['name'],
            'period_label' => $data['period_label'],
            'platform' => $data['platform'] ?? null,
            'status' => 'queued',
            'generated_by' => auth()->id(),
            'expires_at' => now()->addDays(30),
        ]);

        // In production this dispatches a queued job. We mark ready with a
        // manifest immediately so the UI is functional without queue workers.
        $pack->update([
            'status' => 'ready',
            'manifest' => [
                'settlements' => Settlement::count(),
                'lines' => SettlementLine::count(),
                'exceptions' => ReconException::count(),
                'claims' => Claim::count(),
                'generated_at' => now()->toIso8601String(),
            ],
            'file_path' => 'audit-packs/'.$pack->id.'.zip',
        ]);

        AuditLog::record('audit_pack.generate', [
            'outcome' => 'success',
            'auditable_type' => AuditPack::class,
            'auditable_id' => $pack->id,
        ]);

        return back()->with('status', 'Audit pack "'.$pack->name.'" generated.');
    }

    public function managedService(): View
    {
        return view('app.reconciliation.managed-service', [
            'plans' => config('qcomos.plans'),
            'activePlan' => ManagedServicePlan::where('is_active', true)->first(),
            'engagements' => ManagedServicePlan::latest()->get(),
        ]);
    }

    private function successRate(): float
    {
        $closed = Claim::whereIn('status', ['recovered', 'rejected'])->count();
        if ($closed === 0) return 0.0;
        return round(100 * Claim::where('status', 'recovered')->count() / $closed, 1);
    }
}
