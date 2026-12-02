<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\Claim;
use App\Models\ReconException;
use App\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('app.reports.index', [
            'reports' => [
                ['slug' => 'campaigns', 'name' => 'Campaign performance', 'desc' => 'Spend, sales, ROAS, CPC and CTR by campaign'],
                ['slug' => 'spend-by-platform', 'name' => 'Spend by platform', 'desc' => 'Cross-platform spend allocation and efficiency'],
                ['slug' => 'settlement-variance', 'name' => 'Settlement variance', 'desc' => 'Expected vs received by platform and period'],
                ['slug' => 'claim-recovery', 'name' => 'Claim recovery', 'desc' => 'Claimed, recovered and ageing analysis'],
                ['slug' => 'exceptions', 'name' => 'Open exceptions', 'desc' => 'Unresolved leakage by reason and platform'],
            ],
        ]);
    }

    public function download(string $report): StreamedResponse
    {
        abort_unless(in_array($report, ['campaigns', 'spend-by-platform', 'settlement-variance', 'claim-recovery', 'exceptions'], true), 404);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            match ($report) {
                'campaigns' => $this->campaignsCsv($out),
                'spend-by-platform' => $this->platformCsv($out),
                'settlement-variance' => $this->varianceCsv($out),
                'claim-recovery' => $this->claimsCsv($out),
                'exceptions' => $this->exceptionsCsv($out),
            };
            fclose($out);
        }, $report.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function campaignsCsv($out): void
    {
        fputcsv($out, ['Campaign', 'Platform', 'Type', 'Status', 'Budget', 'Spend', 'Sales', 'ROAS', 'Impressions', 'Clicks', 'CTR', 'CPC']);
        Campaign::cursor()->each(fn ($c) => fputcsv($out, [
            $c->name, $c->platform, $c->asset_type, $c->status, $c->budget, $c->spend, $c->sales,
            $c->spend > 0 ? round($c->sales / $c->spend, 2) : 0,
            $c->impressions, $c->clicks,
            $c->impressions > 0 ? round(100 * $c->clicks / $c->impressions, 2) : 0,
            $c->clicks > 0 ? round($c->spend / $c->clicks, 2) : 0,
        ]));
    }

    private function platformCsv($out): void
    {
        fputcsv($out, ['Platform', 'Campaigns', 'Spend', 'Sales', 'ROAS']);
        Campaign::selectRaw('platform, COUNT(*) c, SUM(spend) spend, SUM(sales) sales')
            ->groupBy('platform')->get()->each(fn ($r) => fputcsv($out, [
                $r->platform, $r->c, $r->spend, $r->sales, $r->spend > 0 ? round($r->sales / $r->spend, 2) : 0,
            ]));
    }

    private function varianceCsv($out): void
    {
        fputcsv($out, ['Reference', 'Platform', 'Period from', 'Period to', 'Expected', 'Actual', 'Variance', 'Status']);
        Settlement::cursor()->each(fn ($s) => fputcsv($out, [
            $s->reference, $s->platform, $s->period_from?->toDateString(), $s->period_to?->toDateString(),
            $s->expected_amount, $s->actual_amount, $s->variance, $s->status,
        ]));
    }

    private function claimsCsv($out): void
    {
        fputcsv($out, ['Reference', 'Platform', 'Status', 'Claimed', 'Recovered', 'Created', 'Days to recover']);
        Claim::cursor()->each(fn ($c) => fputcsv($out, [
            $c->reference, $c->platform, $c->status, $c->amount_claimed, $c->recovered_amount,
            $c->created_at?->toDateString(), $c->days_to_recover,
        ]));
    }

    private function exceptionsCsv($out): void
    {
        fputcsv($out, ['Reference', 'Platform', 'Type', 'Amount', 'Status', 'Priority', 'Title']);
        ReconException::cursor()->each(fn ($e) => fputcsv($out, [
            $e->reference, $e->platform, $e->type, $e->amount, $e->status, $e->priority, $e->title,
        ]));
    }
}
