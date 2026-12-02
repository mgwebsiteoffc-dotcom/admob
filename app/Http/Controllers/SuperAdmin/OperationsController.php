<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformAnnouncement;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\SystemJobMonitor;
use App\Models\WebhookEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function audit(Request $request): View
    {
        $query = AuditLog::withoutGlobalScopes()->with('user');
        if ($event = $request->string('action')->toString()) $query->where('action', 'like', '%'.$event.'%');
        if ($orgId = $request->integer('organization_id')) $query->where('organization_id', $orgId);
        if ($outcome = $request->string('outcome')->toString()) {
            if ($outcome !== 'all') $query->where('outcome', $outcome);
        }

        return view('superadmin.audit', [
            'logs' => $query->latest()->paginate(50)->withQueryString(),
            'filters' => $request->only(['action', 'organization_id', 'outcome']),
            'counts' => [
                'total' => AuditLog::withoutGlobalScopes()->count(),
                'today' => AuditLog::withoutGlobalScopes()->whereDate('created_at', today())->count(),
                'failed' => AuditLog::withoutGlobalScopes()->where('outcome', 'failed')->count(),
            ],
        ]);
    }

    public function support(Request $request): View
    {
        $status = $request->string('status')->toString();
        $query = SupportTicket::withoutGlobalScopes();
        if ($status && $status !== 'all') $query->where('status', $status);

        return view('superadmin.support.index', [
            'tickets' => tap($query->latest()->paginate(25)->withQueryString(), function ($paginator) {
                // Priority ordering within the page (FIELD() is MySQL-only).
                $paginator->setCollection(
                    $paginator->getCollection()
                        ->sortBy(fn ($t) => array_search($t->priority, ['urgent', 'high', 'normal', 'low']) ?: 99)
                        ->values()
                );
            }),
            'kpis' => [
                'open' => SupportTicket::withoutGlobalScopes()->where('status', 'open')->count(),
                'pending' => SupportTicket::withoutGlobalScopes()->where('status', 'pending')->count(),
                'urgent' => SupportTicket::withoutGlobalScopes()->where('priority', 'urgent')->whereIn('status', ['open', 'pending'])->count(),
                'resolved_7d' => SupportTicket::withoutGlobalScopes()->where('status', 'resolved')->where('updated_at', '>', now()->subDays(7))->count(),
            ],
            'filters' => $request->only(['status']),
        ]);
    }

    public function showTicket(SupportTicket $ticket): View
    {
        return view('superadmin.support.show', [
            'ticket' => $ticket->load(['replies.user', 'organization', 'user']),
        ]);
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
            'status' => ['required', 'in:open,pending,resolved,closed'],
        ]);

        SupportTicketReply::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'body' => $data['body'],
            'is_internal' => $request->boolean('is_internal'),
            'is_staff' => true,
        ]);

        $ticket->update([
            'status' => $data['status'],
            'assigned_to' => $ticket->assigned_to ?? auth()->id(),
            'last_reply_at' => now(),
            'resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        AuditLog::record('superadmin.support_reply', [
            'outcome' => 'success',
            'organization_id' => $ticket->organization_id,
            'auditable_type' => SupportTicket::class,
            'auditable_id' => $ticket->id,
            'request_payload' => ['status' => $data['status'], 'internal' => $request->boolean('is_internal')],
        ]);

        return back()->with('status', 'Reply added.');
    }

    public function announcements(): View
    {
        return view('superadmin.announcements', [
            'announcements' => PlatformAnnouncement::latest()->paginate(20),
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:3000'],
            'level' => ['required', 'in:info,success,warning,critical'],
            'audience' => ['required', 'in:all,trialing,active,enterprise'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $announcement = PlatformAnnouncement::create($data + [
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        AuditLog::record('superadmin.announcement_created', [
            'outcome' => 'success',
            'auditable_type' => PlatformAnnouncement::class,
            'auditable_id' => $announcement->id,
        ]);

        return back()->with('status', 'Announcement published.');
    }

    public function destroyAnnouncement(PlatformAnnouncement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => false]);
        return back()->with('status', 'Announcement deactivated.');
    }

    public function jobs(): View
    {
        return view('superadmin.jobs', [
            'jobs' => SystemJobMonitor::latest()->paginate(30),
            'webhooks' => WebhookEvent::latest()->limit(30)->get(),
            'kpis' => [
                'running' => SystemJobMonitor::where('status', 'running')->count(),
                'failed_24h' => SystemJobMonitor::where('status', 'failed')->where('started_at', '>', now()->subDay())->count(),
                'completed_24h' => SystemJobMonitor::where('status', 'completed')->where('started_at', '>', now()->subDay())->count(),
                'webhook_failures' => WebhookEvent::where('status', 'failed')->count(),
            ],
        ]);
    }

    public function retryJob(SystemJobMonitor $job): RedirectResponse
    {
        $job->update(['status' => 'queued', 'last_error' => null]);
        AuditLog::record('superadmin.job_retried', ['outcome' => 'success', 'auditable_type' => SystemJobMonitor::class, 'auditable_id' => $job->id]);
        return back()->with('status', 'Job queued for retry.');
    }

    public function featureFlags(): View
    {
        return view('superadmin.feature-flags', [
            'flags' => \App\Models\FeatureFlag::orderBy('key')->get(),
        ]);
    }

    public function toggleFlag(Request $request, \App\Models\FeatureFlag $flag): RedirectResponse
    {
        $flag->update(['is_enabled' => ! $flag->is_enabled]);
        AuditLog::record('superadmin.feature_flag_toggled', [
            'outcome' => 'success',
            'request_payload' => ['key' => $flag->key, 'enabled' => $flag->is_enabled],
        ]);
        return back()->with('status', 'Flag "'.$flag->key.'" '.($flag->is_enabled ? 'enabled' : 'disabled').'.');
    }
}
