<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Claim;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\PlatformConnection;
use App\Models\ReconException;
use App\Models\Settlement;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\SystemJobMonitor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $orgs = Organization::withoutGlobalScopes();

        return view('superadmin.dashboard', [
            'kpis' => [
                'clients' => (clone $orgs)->count(),
                'active' => (clone $orgs)->where('status', 'active')->count(),
                'trialing' => (clone $orgs)->where('status', 'trialing')->count(),
                'suspended' => (clone $orgs)->where('status', 'suspended')->count(),
                'mrr' => (clone $orgs)->sum('mrr'),
                'seats' => User::withoutGlobalScopes()->count(),
                'users' => User::withoutGlobalScopes()->where('is_active', true)->count(),
                'campaigns' => Campaign::withoutGlobalScopes()->count(),
                'spend' => Campaign::withoutGlobalScopes()->sum('spend'),
                'sales' => Campaign::withoutGlobalScopes()->sum('sales'),
                'recoveries' => Claim::withoutGlobalScopes()->sum('recovered_amount'),
                'connections' => PlatformConnection::withoutGlobalScopes()->where('status', 'connected')->count(),
                'open_tickets' => SupportTicket::withoutGlobalScopes()->whereIn('status', ['open', 'pending'])->count(),
                'failed_jobs' => SystemJobMonitor::where('status', 'failed')->where('started_at', '>', now()->subDay())->count(),
                'unpaid_invoices' => Invoice::withoutGlobalScopes()->whereIn('status', ['open', 'overdue'])->sum('total'),
            ],
            'newClients' => Organization::withoutGlobalScopes()->latest()->limit(8)->get(),
            'atRisk' => Organization::withoutGlobalScopes()->whereIn('status', ['past_due', 'suspended'])->latest()->limit(8)->get(),
            'planDistribution' => Organization::withoutGlobalScopes()->selectRaw('plan_code, COUNT(*) as c, SUM(mrr) as mrr')->groupBy('plan_code')->get(),
            'platformHealth' => PlatformConnection::withoutGlobalScopes()->selectRaw('platform, status, COUNT(*) as c')->groupBy('platform', 'status')->get(),
            'recentAudit' => AuditLog::withoutGlobalScopes()->latest()->limit(12)->get(),
            'urgentTickets' => SupportTicket::withoutGlobalScopes()->whereIn('priority', ['high', 'urgent'])->whereIn('status', ['open', 'pending'])->latest()->limit(6)->get(),
            'serviceOps' => [
                'settlements' => Settlement::withoutGlobalScopes()->where('created_at', '>', now()->subDays(7))->count(),
                'exceptions_open' => ReconException::withoutGlobalScopes()->where('status', 'open')->count(),
                'claims_open' => Claim::withoutGlobalScopes()->whereNotIn('status', ['recovered', 'rejected'])->count(),
                'recovered_30d' => Claim::withoutGlobalScopes()->where('recovered_at', '>', now()->subDays(30))->sum('recovered_amount'),
            ],
            'usageByPlan' => User::withoutGlobalScopes()
                ->join('organizations', 'organizations.id', '=', 'users.organization_id')
                ->selectRaw('organizations.plan_code, COUNT(*) as seats')
                ->groupBy('organizations.plan_code')->pluck('seats', 'plan_code'),
        ]);
    }
}
