<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AutomationRule;
use App\Models\Campaign;
use App\Models\Claim;
use App\Models\ReconException;
use App\Models\Settlement;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $active = Campaign::where('status', 'ACTIVE')->count();
        $spend = Campaign::sum('spend');
        $sales = Campaign::sum('sales');

        return view('app.dashboard', [
            'kpis' => [
                'spend' => $spend,
                'sales' => $sales,
                'roas' => $spend > 0 ? round($sales / $spend, 2) : 0,
                'active_campaigns' => $active,
                'open_exceptions' => ReconException::whereNotIn('status', ['recovered', 'written_off'])->count(),
                'open_claims' => Claim::whereNotIn('status', ['recovered', 'rejected'])->count(),
                'recovered' => Claim::sum('recovered_amount'),
                'open_variance' => abs((float) Settlement::where('variance', '<', 0)->sum('variance')),
                'active_rules' => AutomationRule::where('is_enabled', true)->count(),
            ],
            'topCampaigns' => Campaign::orderByDesc('sales')->limit(6)->get(),
            'recentSettlements' => Settlement::latest()->limit(5)->get(),
            'recentClaims' => Claim::latest()->limit(5)->get(),
            'activity' => AuditLog::latest()->limit(10)->get(),
            'attention' => $this->attentionItems(),
        ]);
    }

    private function attentionItems(): array
    {
        $items = [];

        Campaign::where('status', 'INVALID')->limit(3)->get()->each(function ($c) use (&$items) {
            $items[] = ['level' => 'red', 'title' => 'Campaign "'.$c->name.'" is INVALID', 'detail' => 'Targeting could not be built. Recreate after fixing keyword bids.'];
        });

        Campaign::where('status', 'UNDER_REVIEW')->where('updated_at', '<', now()->subDay())->limit(3)->get()->each(function ($c) use (&$items) {
            $items[] = ['level' => 'amber', 'title' => '"'.$c->name.'" under review > 24h', 'detail' => 'Visual campaigns can only be stopped once SCHEDULED.'];
        });

        ReconException::where('status', 'open')->orderByDesc('amount')->limit(3)->get()->each(function ($e) use (&$items) {
            $items[] = ['level' => 'blue', 'title' => $e->reference.': '.$e->title, 'detail' => '₹'.number_format((float) $e->amount).' · '.$e->platform];
        });

        return $items;
    }
}
